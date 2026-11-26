<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not Found');
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/google_oauth.php';

session_start();

if (!class_exists('\Google_Client')) {
    die("Thư viện google/apiclient chưa được cài đặt. Vui lòng chạy 'composer require google/apiclient'.");
}

$client = new \Google_Client();
$client->setApplicationName('CTUT Thesis Manager');
$client->setScopes([\Google_Service_Drive::DRIVE]);
$client->setClientId(GOOGLE_CLIENT_ID);
$client->setClientSecret(GOOGLE_CLIENT_SECRET);
$client->setAccessType('offline');
$client->setPrompt('select_account consent');

// Đặt URI để quay lại sau khi xác thực
$redirect_uri = 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];
$client->setRedirectUri($redirect_uri);

if (isset($_GET['code'])) {
    // Đổi authorization code để lấy access token và refresh token
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    
    if (isset($token['error'])) {
        die('Lỗi lấy token: ' . $token['error_description']);
    }
    
    echo "<h3>Xác thực thành công!</h3>";
    echo "<p>Vui lòng copy <strong>Refresh Token</strong> bên dưới và dán vào file <code>services/GoogleDriveService.php</code> (ở dòng 29):</p>";
    
    if (isset($token['refresh_token'])) {
        echo "<textarea style='width: 100%; height: 100px;' readonly>" . htmlspecialchars($token['refresh_token']) . "</textarea>";
    } else {
        echo "<p style='color: red;'>Không nhận được Refresh Token. Lỗi này thường xảy ra khi bạn đã cấp quyền trước đó. Hãy thử vào <a href='https://myaccount.google.com/permissions' target='_blank'>Tài khoản Google</a>, xóa quyền của ứng dụng này, và chạy lại trang này.</p>";
    }
    
    echo "<h4>Toàn bộ thông tin Token:</h4>";
    echo "<pre>" . print_r($token, true) . "</pre>";
    exit;
} else {
    $authUrl = $client->createAuthUrl();
    echo "<h2>Công cụ tạo Refresh Token cho Google Drive API</h2>";
    echo "<p>Do Refresh Token trong hệ thống đã hết hạn hoặc bị thu hồi (expired or revoked), bạn cần cấp lại quyền để lấy token mới.</p>";
    echo "<p>Nhấn vào nút bên dưới, đăng nhập bằng tài khoản Google lưu trữ của bạn (tài khoản Drive), và cấp quyền.</p>";
    echo "<a href='" . filter_var($authUrl, FILTER_SANITIZE_URL) . "' style='display:inline-block; padding: 10px 20px; background-color: #4285F4; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;'>Đăng nhập Google và Lấy Token</a>";
    echo "<p style='color:red; margin-top: 20px;'><strong>Lưu ý quan trọng:</strong> Đường dẫn <code>" . $redirect_uri . "</code> <strong>phải được thêm vào</strong> mục <em>Authorized redirect URIs</em> trong màn hình cấu hình OAuth của <a href='https://console.cloud.google.com/' target='_blank'>Google Cloud Console</a>. Nếu không bạn sẽ gặp lỗi <em>redirect_uri_mismatch</em>.</p>";
}
