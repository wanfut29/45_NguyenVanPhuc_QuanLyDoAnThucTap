<?php
/**
 * api/proctoring/scan_code.php
 * 
 * Thực hiện quét đạo văn cấu trúc mã nguồn.
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';
require_once '../../services/CodePlagiarismScanner.php';

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    die(json_encode(['status' => 'error', 'message' => 'Unauthorized']));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    die(json_encode(['status' => 'error', 'message' => 'Method Not Allowed.']));
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = [];
    }

    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $input['csrf_token'] ?? '';
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        die(json_encode(['status' => 'error', 'message' => 'CSRF token validation failed.']));
    }

    $actorId = (int)(currentUser() ?? 0);
    $actorRole = (string)(currentRole() ?? '');
    $allowedRoles = ['student', 'lecturer', 'enterprise', 'admin', 'secretary', 'dean'];
    if ($actorId <= 0 || !in_array($actorRole, $allowedRoles, true)) {
        http_response_code(403);
        die(json_encode(['status' => 'error', 'message' => 'Forbidden: Bạn không có quyền thực hiện quét mã.']));
    }

    $enterpriseContextId = 0;
    if ($actorRole === 'enterprise') {
        try {
            $enterpriseContextId = (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))->resolve($actorId)->enterpriseId;
        } catch (DomainException $e) {
            http_response_code(403);
            die(json_encode(['status' => 'error', 'message' => 'Forbidden: Tài khoản doanh nghiệp chưa được liên kết hợp lệ.']));
        }
    }

    $reportId = filter_var($input['report_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $filePath = trim((string)($input['file_path'] ?? ''));

    if ($reportId === false || $filePath === '') {
        http_response_code(422);
        die(json_encode(['status' => 'error', 'message' => 'Thiếu hoặc sai định dạng dữ liệu báo cáo để quét.']));
    }
    $reportId = (int)$reportId;

    // 1. Xác định loại báo cáo (Truyền thống hay B2B) để chọn bảng & kiểm tra phạm vi chính quy (section_id IS NULL)
    $report = fetchOne("SELECT id, registration_id, file_path FROM weekly_reports WHERE id = ?", [$reportId]);
    $table = 'weekly_reports';
    $parent_id = 0;
    $b2bMeta = null;
    $regScopeRow = null;

    if (!$report) {
        $report = fetchOne("SELECT id, internship_id, file_path FROM enterprise_weekly_reports WHERE id = ?", [$reportId]);
        $table = 'enterprise_weekly_reports';
        if ($report) {
            $parent_id = (int)$report['internship_id'];
            $b2bMeta = fetchOne(
                "SELECT ei.id, ei.enterprise_id, ei.student_id, ei.registration_id, r.section_id AS reg_section_id
                 FROM enterprise_internships ei
                 LEFT JOIN registrations r ON r.id = ei.registration_id
                 WHERE ei.id = ?",
                [$parent_id]
            );
        }
    } else {
        $parent_id = (int)$report['registration_id'];
        $regScopeRow = fetchOne("SELECT id, student_id, section_id FROM registrations WHERE id = ?", [$parent_id]);
    }

    if (!$report) {
        http_response_code(404);
        die(json_encode(['status' => 'error', 'message' => "Không tìm thấy báo cáo ID: $reportId"]));
    }

    if ($table === 'weekly_reports') {
        if (!$regScopeRow || $regScopeRow['section_id'] !== null) {
            http_response_code(403);
            die(json_encode(['status' => 'error', 'message' => 'Forbidden: API quét mã chỉ áp dụng cho hồ sơ ĐATN/Thực tập chính quy (section_id IS NULL).']));
        }
    } elseif (!$b2bMeta || (!empty($b2bMeta['registration_id']) && $b2bMeta['reg_section_id'] !== null)) {
        http_response_code(403);
        die(json_encode(['status' => 'error', 'message' => 'Forbidden: Hồ sơ thực tập liên kết không thuộc luồng chính quy hợp lệ.']));
    }

    // 2. Kiểm tra quyền sở hữu / thẩm quyền theo vai trò trước khi đọc hay cập nhật dữ liệu
    $authorized = in_array($actorRole, ['admin', 'secretary', 'dean'], true);
    $linkedRegId = ($table === 'weekly_reports') ? $parent_id : (int)($b2bMeta['registration_id'] ?? 0);

    if (!$authorized && $actorRole === 'student') {
        if ($table === 'weekly_reports') {
            $authorized = $regScopeRow && (int)$regScopeRow['student_id'] === $actorId;
        } else {
            $authorized = $b2bMeta && (int)$b2bMeta['student_id'] === $actorId;
        }
    } elseif (!$authorized && $actorRole === 'enterprise') {
        $authorized = ($table === 'enterprise_weekly_reports')
            && $b2bMeta
            && (int)$b2bMeta['enterprise_id'] === $enterpriseContextId;
    } elseif (!$authorized && $actorRole === 'lecturer') {
        if ($linkedRegId > 0) {
            $lecAuth = fetchOne("
                SELECT 1 FROM registrations r
                LEFT JOIN topics t ON t.id = r.topic_id
                WHERE r.id = ?
                  AND r.section_id IS NULL
                  AND (
                      r.lecturer_id = ?
                      OR t.lecturer_id = ?
                      OR EXISTS (
                          SELECT 1 FROM defenses d
                          JOIN defense_council_members dcm ON dcm.defense_id = d.id
                          WHERE d.registration_id = r.id
                            AND d.deleted_at IS NULL
                            AND dcm.lecturer_id = ?
                      )
                  )
                LIMIT 1
            ", [$linkedRegId, $actorId, $actorId, $actorId]);
            $authorized = (bool)$lecAuth;
        } elseif ($table === 'enterprise_weekly_reports') {
            $lecB2bAuth = fetchOne("
                SELECT 1 FROM enterprise_internships ei
                JOIN topic_applications ta ON (ei.application_id IS NOT NULL AND ta.id = ei.application_id)
                    OR (ei.application_id IS NULL AND ta.student_id = ei.student_id AND ta.topic_id = ei.topic_id)
                WHERE ei.id = ? AND ta.status = 'accepted' AND ta.lecturer_id = ?
                LIMIT 1
            ", [$parent_id, $actorId]);
            $authorized = (bool)$lecB2bAuth;
        }
    }

    if (!$authorized) {
        http_response_code(403);
        die(json_encode(['status' => 'error', 'message' => 'Forbidden: Bạn không có quyền truy cập báo cáo này.']));
    }

    // 3. Xác thực đường dẫn tệp ZIP an toàn (chống Path Traversal / đọc tệp ngoài thư mục lưu trữ)
    $resolveSafeZipPath = static function (string $candidatePath): ?string {
        $candidate = trim($candidatePath);
        if ($candidate === '' || str_contains($candidate, "\0") || str_contains($candidate, '\\')) {
            return null;
        }
        if (str_starts_with($candidate, 'local://')) {
            $resolved = \SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath::resolve($candidate);
            if ($resolved === null || strtolower(pathinfo($resolved, PATHINFO_EXTENSION)) !== 'zip') {
                return null;
            }
            return $resolved;
        }
        if (str_contains($candidate, '://') || preg_match('/(?:^|[\\/])\.\.(?:[\\/]|$)/', $candidate) === 1) {
            return null;
        }
        if (strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) !== 'zip') {
            return null;
        }
        $normalizedRel = ltrim($candidate, '/');
        if ($normalizedRel === '') {
            return null;
        }
        $safeRoots = array_values(array_filter([
            realpath(\SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath::root()),
            realpath(__DIR__ . '/../../uploads'),
            realpath(dirname(__DIR__, 3) . '/uploads'),
        ]));
        foreach ($safeRoots as $root) {
            $joined = $root . DIRECTORY_SEPARATOR . $normalizedRel;
            $realTarget = realpath($joined);
            if ($realTarget !== false && is_file($realTarget) && str_starts_with($realTarget, $root . DIRECTORY_SEPARATOR)) {
                return $realTarget;
            }
        }
        return null;
    };

    $resolvedZipPath = $resolveSafeZipPath($filePath);
    if ($resolvedZipPath === null) {
        http_response_code(422);
        die(json_encode(['status' => 'error', 'message' => 'Đường dẫn tệp ZIP không hợp lệ hoặc nằm ngoài vùng lưu trữ an toàn.']));
    }

    $storedReportPath = trim((string)($report['file_path'] ?? ''));
    if ($storedReportPath === '') {
        http_response_code(422);
        die(json_encode(['status' => 'error', 'message' => 'Báo cáo tuần chưa có tệp minh chứng được lưu trữ để đối chiếu.']));
    }
    $resolvedStoredPath = $resolveSafeZipPath($storedReportPath);
    if ($resolvedStoredPath === null || !hash_equals($resolvedStoredPath, $resolvedZipPath)) {
        http_response_code(403);
        die(json_encode(['status' => 'error', 'message' => 'Forbidden: Tệp yêu cầu quét không khớp với tệp minh chứng của báo cáo tuần.']));
    }

    // 4. Trích xuất và quét mã nguồn thực tế từ tệp ZIP đã xác thực bằng CodePlagiarismScanner (chống Zip Bomb)
    $sourceByExt = ['php' => '', 'js' => '', 'py' => '', 'java' => '', 'c' => '', 'cpp' => '', 'cs' => '', 'sql' => '', 'html' => '', 'css' => ''];
    $extractedFiles = 0;
    $cumulativeUncompressed = 0;
    $maxEntries = 1000;
    $maxEntryBytes = 2 * 1024 * 1024;
    $maxTotalBytes = 15 * 1024 * 1024;

    $zip = new ZipArchive();
    if ($zip->open($resolvedZipPath) !== true) {
        http_response_code(422);
        die(json_encode(['status' => 'error', 'message' => 'Không thể mở tệp .ZIP để quét cấu trúc mã nguồn.']));
    }
    try {
        if ($zip->numFiles > $maxEntries) {
            http_response_code(422);
            die(json_encode(['status' => 'error', 'message' => 'Tệp .ZIP vượt quá số lượng thành phần cho phép.']));
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (!$stat) {
                continue;
            }
            $entryName = (string)($stat['name'] ?? '');
            if ($entryName === '' || str_ends_with($entryName, '/') || str_contains($entryName, '__MACOSX')) {
                continue;
            }
            if (preg_match('/(?:^|[\\/])\.\.(?:[\\/]|$)/', $entryName) === 1 || str_contains($entryName, "\0")) {
                http_response_code(422);
                die(json_encode(['status' => 'error', 'message' => 'Tệp .ZIP chứa đường dẫn không an toàn.']));
            }
            $entrySize = (int)($stat['size'] ?? -1);
            if ($entrySize < 0 || $entrySize > $maxEntryBytes || ($cumulativeUncompressed + $entrySize) > $maxTotalBytes) {
                http_response_code(422);
                die(json_encode(['status' => 'error', 'message' => 'Dung lượng giải nén trong .ZIP vượt quá giới hạn an toàn (2MB/tệp, 15MB tổng).']));
            }
            $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
            if (!array_key_exists($ext, $sourceByExt)) {
                continue;
            }
            $cumulativeUncompressed += $entrySize;
            $entryContent = $zip->getFromIndex($i);
            if (is_string($entryContent) && trim($entryContent) !== '') {
                $sourceByExt[$ext] .= "\n" . $entryContent;
                $extractedFiles++;
            }
        }
    } finally {
        $zip->close();
    }

    $dominantLang = 'php';
    $combinedSource = '';
    foreach ($sourceByExt as $lang => $codeChunk) {
        if (strlen($codeChunk) > strlen($combinedSource)) {
            $combinedSource = $codeChunk;
            $dominantLang = $lang;
        }
    }

    $scanner = new CodePlagiarismScanner();
    $scanResult = $combinedSource !== ''
        ? $scanner->scan($linkedRegId, $combinedSource, $dominantLang)
        : ['score' => 0.0, 'status' => 'evidence', 'info' => 'No analyzable source files found in ZIP.'];

    // 5. Tra cứu trạng thái liêm chính thực tế từ CSDL (AUD-BE-03 Remediation — Zero Mock String Fabrication)
    $regState = null;
    $fingerprintCount = 0;
    if ($table === 'weekly_reports' && $parent_id > 0) {
        $regState = fetchOne(
            "SELECT outline_status, plagiarism_status, outline_content_hash, plagiarism_score FROM registrations WHERE id = ?",
            [$parent_id]
        );
        $fpRow = fetchOne(
            "SELECT COUNT(*) AS cnt FROM code_fingerprints cf JOIN submissions s ON s.id = cf.submission_id WHERE s.registration_id = ?",
            [$parent_id]
        );
        $fingerprintCount = (int)($fpRow['cnt'] ?? 0);
    } elseif ($table === 'enterprise_weekly_reports' && $parent_id > 0) {
        $regIdForB2b = (int)($b2bMeta['registration_id'] ?? 0);
        if ($regIdForB2b > 0) {
            $regState = fetchOne(
                "SELECT outline_status, plagiarism_status, outline_content_hash, plagiarism_score FROM registrations WHERE id = ?",
                [$regIdForB2b]
            );
        }
        $fpRow = fetchOne(
            "SELECT COUNT(*) AS cnt FROM code_fingerprints cf JOIN submissions s ON s.id = cf.submission_id WHERE s.internship_id = ?",
            [$parent_id]
        );
        $fingerprintCount = (int)($fpRow['cnt'] ?? 0);
    }

    $existingReport = fetchOne("SELECT plagiarism_score, integrity_report_url FROM {$table} WHERE id = ?", [$reportId]);
    $score = isset($scanResult['score']) && $scanResult['score'] !== null
        ? (float)$scanResult['score']
        : (isset($existingReport['plagiarism_score']) && $existingReport['plagiarism_score'] !== null
            ? (float)$existingReport['plagiarism_score']
            : (isset($regState['plagiarism_score']) && $regState['plagiarism_score'] !== null ? (float)$regState['plagiarism_score'] : 0.0));
    $reportUrl = !empty($existingReport['integrity_report_url'])
        ? (string)$existingReport['integrity_report_url']
        : ("integrity_report.php?id=" . $reportId . "&type=" . ($table === 'weekly_reports' ? 'traditional' : 'b2b'));

    execute("UPDATE {$table} SET plagiarism_score = ?, integrity_report_url = ? WHERE id = ?", [
        $score,
        $reportUrl,
        $reportId
    ]);

    echo json_encode([
        'status' => 'success',
        'authority' => 'ADVISORY',
        'mode' => 'OUTLINE_INTEGRITY_STATE',
        'data' => [
            'score' => $score,
            'peer_similarity_score' => $scanResult['peer_similarity_score'] ?? $score,
            'self_lineage_overlap_score' => $scanResult['self_lineage_overlap_score'] ?? 0.0,
            'files_scanned' => $extractedFiles,
            'status' => (string)($scanResult['status'] ?? ($regState['plagiarism_status'] ?? ($fingerprintCount > 0 ? 'evidence_recorded' : 'pending_scan'))),
            'outline_status' => (string)($regState['outline_status'] ?? 'none'),
            'outline_content_hash' => $regState['outline_content_hash'] ?? null,
            'fingerprint_count' => $fingerprintCount,
        ],
        'scanned_at' => date('Y-m-d H:i:s')
    ]);

} catch (Throwable $e) {
    error_log("[Proctoring Scan Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi quét mã bảo vệ thi.']);
}
