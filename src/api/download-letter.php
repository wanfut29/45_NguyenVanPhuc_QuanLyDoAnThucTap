<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/DocumentGeneratorService.php';

use App\Services\DocumentGeneratorService;
use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    die('Unauthorized');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    die('Method Not Allowed');
}

if (!hasRole(['admin', 'secretary', 'dean', 'student', 'enterprise'])) {
    http_response_code(403);
    die('Forbidden');
}

$letterId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($letterId === false) {
    http_response_code(400);
    die('ID không hợp lệ');
}
$letterId = (int)$letterId;

$docParam = $_GET['doc'] ?? 'letter';
if (!is_string($docParam)) {
    http_response_code(400);
    die('Loại tài liệu không hợp lệ');
}
$docType = trim($docParam);
if ($docType === '') {
    $docType = 'letter';
}
if (!in_array($docType, ['letter', 'acceptance'], true)) {
    http_response_code(400);
    die('Loại tài liệu không hợp lệ');
}

$stmt = $conn->prepare("SELECT id, student_id, enterprise_id, status, onboarded_status, acceptance_form_pdf FROM introduction_letters WHERE id = ? LIMIT 1");
$stmt->execute([$letterId]);
$letter = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$letter) {
    http_response_code(404);
    die('Không tìm thấy giấy giới thiệu');
}

$role = (string)(currentRole() ?? '');
if ($role === 'student') {
    if ((int)$letter['student_id'] !== (int)currentUser()) {
        http_response_code(403);
        die('Bạn không có quyền xem thư này');
    }
} elseif ($role === 'enterprise') {
    try {
        $ctx = (new SqlEnterpriseAuthority($conn))->resolve((int)currentUser());
    } catch (DomainException $e) {
        http_response_code(403);
        die('Forbidden');
    }
    if ((int)$letter['enterprise_id'] !== $ctx->enterpriseId) {
        http_response_code(403);
        die('Bạn không có quyền xem thư này');
    }
}

$docGenerator = new DocumentGeneratorService($conn);

if ($docType === 'acceptance') {
    if (($letter['onboarded_status'] ?? '') !== 'onboarded') {
        http_response_code(403);
        die('Giấy giới thiệu chưa được xác nhận tiếp nhận thực tập.');
    }

    $pdfContent = '';
    $storedPdf = trim((string)($letter['acceptance_form_pdf'] ?? ''));
    if ($storedPdf !== '' && !preg_match('#^https?://#i', $storedPdf)) {
        $formsDir = realpath(__DIR__ . '/../uploads/acceptance_forms');
        $candidate = $formsDir !== false ? ($formsDir . DIRECTORY_SEPARATOR . basename($storedPdf)) : '';
        if ($formsDir !== false && $candidate !== '' && is_file($candidate)) {
            $realCandidate = realpath($candidate);
            if ($realCandidate !== false && str_starts_with($realCandidate, $formsDir . DIRECTORY_SEPARATOR)) {
                $readBytes = file_get_contents($realCandidate);
                if (is_string($readBytes) && str_starts_with($readBytes, '%PDF-')) {
                    $pdfContent = $readBytes;
                }
            }
        }
    }

    if ($pdfContent === '') {
        $pdfContent = $docGenerator->renderAcceptanceFormBytes($letterId);
    }

    if (!$pdfContent) {
        http_response_code(500);
        die("Không thể tạo PDF. Có thể dữ liệu chưa đầy đủ.");
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="Giay_xac_nhan_tiep_nhan_' . $letterId . '.pdf"');
    echo $pdfContent;
    exit;
}

if (in_array($role, ['student', 'enterprise'], true) && ($letter['status'] ?? '') !== 'issued') {
    http_response_code(403);
    die('Giấy giới thiệu chưa được cấp phát chính thức hoặc không còn hiệu lực.');
}

$pdfContent = $docGenerator->generateIntroductionLetter($letterId);

if (!$pdfContent) {
    http_response_code(500);
    die("Không thể tạo PDF. Có thể dữ liệu chưa đầy đủ.");
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="Giay_gioi_thieu_' . $letterId . '.pdf"');
echo $pdfContent;
