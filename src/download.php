<?php

declare(strict_types=1);

/**
 * download.php - Secure File Proxy with Strict Resource Authorization (P0-04 IDOR Remediation)
 * 
 * SECURITY REMEDIATION (M7.1A - P0-04):
 * - Enforces checkLogin() session authentication.
 * - Extracts and decodes token via unmask().
 * - Authorizes actor-to-resource ownership via Canonical Module Authorizers:
 *     1. SubmissionBridge::authorizeDownload (outlines, weekly_reports, final_submissions)
 *     2. DefenseBridge::authorizeDownload (defense resolution artifacts)
 *     3. authorizeEnterpriseDownload (enterprise licenses & weekly reports)
 * - Strict Fail-Closed: Denies access (HTTP 403) for unknown tokens, unauthorized students/lecturers,
 *   or cross-module mismatches.
 * - Redirect/Stream Safety: Authorizes BEFORE any redirect to webViewLink or byte streaming.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/services/GoogleDriveService.php';

use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Defense\Presentation\DefenseBridge;

// 1. Xác thực đăng nhập người dùng
checkLogin();

$actorUserId = currentUser();
$actorRole   = currentRole() ?? 'guest';
$actorRoles  = $_SESSION['roles'] ?? [$actorRole];

// An enterprise account must have an approved company binding before file resolution.
if ($actorRole === 'enterprise' || in_array('enterprise', $actorRoles, true)) {
    require_once __DIR__ . '/services/EnterpriseResourceAuthorization.php';
    EnterpriseResourceAuthorization::context($conn);
}

// 2. Nhận Token truy cập từ request
$token = $_GET['token'] ?? '';

if (!is_string($token) || trim($token) === '') {
    http_response_code(400);
    die("⛔ Mã truy cập tệp tin không hợp lệ.");
}

// 3. Giải mã Token lấy File ID / Artifact Reference
$fileId = unmask(trim($token));
$canonicalRef = is_string($fileId)
    ? \SmartThesis\Modules\Submission\Domain\ArtifactReference::canonical($fileId)
    : null;

if (empty($fileId) || !is_string($fileId) || $canonicalRef === null) {
    http_response_code(400);
    die("⛔ Liên kết đã hết hạn hoặc không hợp lệ.");
}

// 4. Xác thực quyền tài nguyên (Resource Authorization — Fail Closed)
$isAuthorized = false;

// 4a. Phân hệ Submission (đề cương, nhật ký tuần, khóa luận hoàn chỉnh)
$subResult = SubmissionBridge::authorizeDownload($actorUserId, $actorRoles, $canonicalRef);
if ($subResult->isSuccess()) {
    $isAuthorized = true;
} else {
    // 4b. Phân hệ Defense (tệp quyết định bảo vệ hội đồng)
    $defResult = DefenseBridge::authorizeDownload($actorUserId, $actorRoles, $fileId);
    if ($defResult->isSuccess()) {
        $isAuthorized = true;
    } else {
        $defResultCanonical = DefenseBridge::authorizeDownload($actorUserId, $actorRoles, $canonicalRef);
        if ($defResultCanonical->isSuccess()) {
            $isAuthorized = true;
        } else {
            // 4c. Tài liệu Doanh nghiệp B2B (giấy phép kinh doanh, nhật ký thực tập doanh nghiệp)
            $isAuthorized = authorizeEnterpriseDownload($actorUserId, $actorRoles, $canonicalRef);
        }
    }
}

// FAIL CLOSED: Từ chối truy cập nếu không chứng minh được quyền sở hữu tài nguyên
if (!$isAuthorized) {
    http_response_code(403);
    die("⛔ Truy cập bị từ chối: Tệp tin không tồn tại hoặc bạn không có quyền truy cập.");
}

// 5. Thực hiện tải hoặc xem trực tuyến (CHỈ SAU KHI ĐÃ ĐƯỢC ỦY QUYỀN)
if (str_starts_with($canonicalRef, 'local://')) {
    $localPath = \SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath::resolve($canonicalRef);
    if ($localPath === null || !is_file($localPath) || !is_readable($localPath)) {
        http_response_code(404);
        die("⛔ Tệp tin cục bộ không tồn tại hoặc không thể đọc.");
    }

    if (ob_get_level()) {
        ob_end_clean();
    }

    $finfo = class_exists(\finfo::class) ? new \finfo(FILEINFO_MIME_TYPE) : null;
    $mimeType = $finfo ? (string)($finfo->file($localPath) ?: 'application/octet-stream') : 'application/octet-stream';
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($localPath)) ?: 'document.bin';

    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
    $fileSize = @filesize($localPath);
    if ($fileSize !== false) {
        header('Content-Length: ' . (string)$fileSize);
    }
    header('Pragma: public');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');

    readfile($localPath);
    exit;
}

$driveFileId = str_starts_with($canonicalRef, 'gdrive://')
    ? substr($canonicalRef, strlen('gdrive://'))
    : $fileId;

try {
    $driveService = new GoogleDriveService();
    
    // Lấy Metadata để biết tên file và kiểu tệp
    $metadata = $driveService->getFileMetadata($driveFileId);
    $fileName = $metadata->name ?? 'document.pdf';
    $mimeType = $metadata->mimeType ?? 'application/octet-stream';

    // Xử lý Xem trực tuyến (Online Preview)
    if (isset($_GET['action']) && $_GET['action'] === 'view') {
        if (!empty($metadata->webViewLink)) {
            header("Location: " . $metadata->webViewLink);
            exit;
        }
    }

    // Proxy Download: Đọc stream từ Google Drive và đẩy về trình duyệt
    $streamResponse = $driveService->downloadFile($driveFileId);

    // Xóa bộ đệm đầu ra để tránh lỗi file bị hỏng
    if (ob_get_level()) {
        ob_end_clean();
    }

    // Thiết lập HTTP Headers an toàn
    header('X-Content-Type-Options: nosniff');
    header("Content-Type: $mimeType");
    header('Content-Disposition: attachment; filename="' . basename($fileName) . '"');
    header('Pragma: public');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');

    // Streaming dữ liệu theo từng Chunk
    while (!$streamResponse->eof()) {
        echo $streamResponse->read(8192);
        flush();
    }
    
    exit;

} catch (Exception $e) {
    error_log("[Secure Download Error] " . $e->getMessage());
    http_response_code(500);
    die("❌ Lỗi hệ thống: Không thể kết nối tới máy chủ lưu trữ Cloud.");
}

/**
 * Tra cứu và xác thực quyền đối với tài liệu Doanh nghiệp B2B (Zero Non-Existent Columns — MAP-ERR-01 Remediation)
 */
function authorizeEnterpriseDownload(int $actorUserId, array $actorRoles, string $fileId): bool
{
    $isAdmin = (bool)array_intersect($actorRoles, ['admin', 'dean', 'secretary']);
    $canonicalTarget = \SmartThesis\Modules\Submission\Domain\ArtifactReference::canonical($fileId) ?? $fileId;

    $bareDriveId = str_starts_with($canonicalTarget, 'gdrive://') ? substr($canonicalTarget, 9) : null;
    $candidates = array_values(array_unique(array_filter(
        [$fileId, $canonicalTarget, $bareDriveId],
        static fn($val): bool => is_string($val) && $val !== ''
    )));

    if ($candidates === []) {
        return false;
    }

    $placeholders = implode(', ', array_fill(0, count($candidates), '?'));
    $rows = fetchAll(
        "SELECT ewr.id, ewr.file_path, ei.student_id, ei.enterprise_id,
                COALESCE(r.lecturer_id, ta.lecturer_id, 0) AS lecturer_id
         FROM enterprise_weekly_reports ewr
         JOIN enterprise_internships ei ON ei.id = ewr.internship_id
         LEFT JOIN registrations r ON r.id = ei.registration_id
         LEFT JOIN topic_applications ta ON ta.id = ei.application_id
         WHERE ewr.file_path IN ({$placeholders})",
        $candidates
    );

    if ($rows === [] && $bareDriveId !== null) {
        $rows = fetchAll(
            "SELECT ewr.id, ewr.file_path, ei.student_id, ei.enterprise_id,
                    COALESCE(r.lecturer_id, ta.lecturer_id, 0) AS lecturer_id
             FROM enterprise_weekly_reports ewr
             JOIN enterprise_internships ei ON ei.id = ewr.internship_id
             LEFT JOIN registrations r ON r.id = ei.registration_id
             LEFT JOIN topic_applications ta ON ta.id = ei.application_id
             WHERE ewr.file_path LIKE ?",
            ['%' . addcslashes($bareDriveId, '%_\\') . '%']
        );
    }

    $matched = [];
    foreach ($rows as $row) {
        $ptr = (string)($row['file_path'] ?? '');
        if ($ptr === $fileId || $ptr === $canonicalTarget || \SmartThesis\Modules\Submission\Domain\ArtifactReference::canonical($ptr) === $canonicalTarget) {
            $matched[] = $row;
        }
    }

    if (empty($matched)) {
        return false;
    }

    foreach ($matched as $ewr) {
        if ($isAdmin) {
            continue;
        }
        if (in_array('student', $actorRoles, true) && (int)$ewr['student_id'] === $actorUserId) {
            continue;
        }
        if (in_array('lecturer', $actorRoles, true) && (int)$ewr['lecturer_id'] === $actorUserId && (int)$ewr['lecturer_id'] > 0) {
            continue;
        }
        if (in_array('enterprise', $actorRoles, true)) {
            $entMember = fetchOne(
                "SELECT em.id
                 FROM enterprise_memberships em
                 JOIN enterprises e ON e.id = em.enterprise_id
                 WHERE em.enterprise_id = ? AND em.account_id = ? AND em.status = 'active' AND e.is_verified = 1
                 LIMIT 1",
                [(int)$ewr['enterprise_id'], $actorUserId]
            );
            if ($entMember) {
                continue;
            }
        }
        return false;
    }

    return true;
}
