<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../services/GoogleDriveService.php';

use SmartThesis\Modules\Identity\Presentation\IdentityBridge;

// Bảo vệ đường dẫn: Chỉ cho phép người dùng có phiên hợp lệ trên DB tải file (BUG-REG-075)
if (!IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    die("Bạn không có quyền truy cập file này.");
}
checkLogin();

if (!isset($_GET['id']) || !is_string($_GET['id']) || trim($_GET['id']) === '') {
    http_response_code(400);
    die("Link tải tệp không hợp lệ.");
}

$fileId = trim($_GET['id']);

// Kiểm tra phân quyền truy cập và chống IDOR / Path Traversal [M6.1 - DEBT-M6-01 Fix]
$userId = (int)(currentUser() ?? 0);
$userRoles = $_SESSION['roles'] ?? [currentRole() ?? 'guest'];
$authResult = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::authorizeDownload(
    $userId,
    $userRoles,
    $fileId
);

if (!$authResult->isSuccess()) {
    http_response_code(403);
    die($authResult->getMessage());
}

// Only the canonical reference returned by the authorizer may reach storage.
$canonical = $authResult->getData()['file'];
if (str_starts_with($canonical, 'local://')) {
    $key = substr($canonical, 8);
    $resolved = \SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath::resolve($canonical);
    if (!$resolved) {
        http_response_code(403);
        exit('Không thể truy cập tệp.');
    }
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($key) . '"');
    readfile($resolved);
    exit;
}
$fileId = substr($canonical, 9);

try {
    $driveService = new GoogleDriveService();

    // Lấy metadata của file gốc (Tên thực, MimeType thực, webViewLink, webContentLink)
    $metadata = $driveService->getFileMetadata($fileId);
    $fileName = $metadata->name ?? 'Downloaded_File.pdf';
    $mimeType = $metadata->mimeType ?? 'application/octet-stream';

    // Xử lý cơ chế XEM TRƯỚC (Preview) thay vì tải về
    if (isset($_GET['action']) && $_GET['action'] === 'view') {
        if (!empty($metadata->webViewLink)) {
            // Tạm thời redirect sang trình xem của Drive
            header("Location: " . $metadata->webViewLink);
            exit;
        } else {
            die("Không tìm thấy đường dẫn xem trước cho file này. Hãy tải xuống.");
        }
    }

    // Yêu cầu load file dưới định dạng bytes stream để proxy tải 
    $streamResponse = $driveService->downloadFile($fileId);

    // Thiết lập HTTP Headers an toàn để ép tải xuống
    if (ob_get_level()) {
        ob_end_clean();
    }
    header('X-Content-Type-Options: nosniff');
    header('Pragma: public');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');

    header("Content-Type: " . $mimeType);

    $safeFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($fileName)) ?: 'download.bin';
    header('Content-Disposition: attachment; filename="' . $safeFileName . '"');

    while (!$streamResponse->eof()) {
        echo $streamResponse->read(8192);
        flush();
    }

    exit;
} catch (Exception $e) {
    error_log("[Proxy Error] " . $e->getMessage());
    http_response_code(500);
    die("Không thể xử lý tệp tải xuống lúc này.");
}
