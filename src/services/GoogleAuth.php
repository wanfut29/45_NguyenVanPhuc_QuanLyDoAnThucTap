<?php
// ============================================================
//  Google OAuth 2.0 Authorization Code Flow Handler
//  Bước 1 (không có ?code): tạo URL đồng ý → redirect Google
//  Bước 2 (callback ?code=…): đổi code → token → userinfo → session
// ============================================================

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php';
\SmartThesis\Modules\Identity\Infrastructure\SessionManager::start();
require_once __DIR__ . '/GoogleIntegrationHttp.php';
require_once __DIR__ . '/GoogleOAuthPolicy.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/google_oauth.php';
require_once __DIR__ . '/../services/AuditService.php';

use SmartThesis\Modules\Identity\Domain\LoginPortalPolicy;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Infrastructure\SessionManager;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;

if (!defined('BASE_URL')) {
    $envBase = env('BASE_URL', null);
    define('BASE_URL', $envBase !== null ? rtrim((string)$envBase, '/') : '');
}

// ─── Nếu đã đăng nhập hợp lệ thì điều hướng thẳng theo Role ───
if (IdentityBridge::verifyActiveSession()) {
    IdentityBridge::redirectBasedOnRole();
}

// ─── Kiểm tra cấu hình Google OAuth (Fail-Closed: M7.1A P0-02) ───
if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET)) {
    showError(
        'Dịch vụ Google OAuth chưa được cấu hình',
        'Hệ thống chưa được thiết lập GOOGLE_CLIENT_ID hoặc GOOGLE_CLIENT_SECRET trong biến môi trường.',
        'Vui lòng liên hệ Quản trị viên hệ thống để kích hoạt tính năng đăng nhập Google.'
    );
    exit;
}

if (!GoogleOAuthPolicy::callbackValid(GOOGLE_REDIRECT_URI, (string)env('APP_URL', ''), (string)env('APP_ENV', 'production'))) {
    showError('Cấu hình callback không hợp lệ', 'Google callback phải khớp APP_URL của runtime.', 'Liên hệ quản trị viên.');
}

// ─── BƯỚC 1: Khởi tạo luồng OAuth (chưa có ?code) ──────────
if (!isset($_GET['code']) && !isset($_GET['error'])) {
    // Tạo CSRF state token & lưu vào session
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;

    $params = http_build_query([
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'access_type'   => 'online',
        'prompt'        => 'select_account',   // Luôn hiện màn chọn tài khoản
        'hd'            => GOOGLE_ALLOWED_DOMAIN, // Gợi ý Google Workspace domain
        'state'         => $state,
    ]);

    header('Location: ' . GOOGLE_AUTH_URL . '?' . $params);
    exit;
}

// ─── BƯỚC 2: Google callback — xử lý code ───────────────────

// 2a. Kiểm tra lỗi từ phía Google
if (isset($_GET['error'])) {
    GoogleOAuthPolicy::consumeState($_SESSION, $_GET['state'] ?? null);
    $errorCode = htmlspecialchars($_GET['error']);
    showError(
        'Xác thực bị từ chối',
        'Google đã từ chối yêu cầu đăng nhập: <strong>' . $errorCode . '</strong>.',
        'Vui lòng thử lại hoặc liên hệ IT Support.'
    );
}

// 2b. Xác minh CSRF state token
if (!GoogleOAuthPolicy::consumeState($_SESSION, $_GET['state'] ?? null)) {
    showError('Yêu cầu không hợp lệ', 'Token bảo mật (state) không khớp.', 'Vui lòng thử đăng nhập lại.');
}
unset($_SESSION['oauth_state']); // Dùng một lần xong hủy

$authCode = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
if ($authCode === '') { showError('Yêu cầu không hợp lệ', 'Thiếu authorization code.', 'Vui lòng thử lại.'); }

// ─── 2c. Đổi Authorization Code lấy Access Token ────────────
$tokenResponse = httpPost(GOOGLE_TOKEN_URL, [
    'code'          => $authCode,
    'client_id'     => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'grant_type'    => 'authorization_code',
]);

if (!$tokenResponse || empty($tokenResponse['access_token'])) {
    showError(
        'Lỗi lấy Token',
        'Không thể đổi authorization code thành access token.',
        'Token có thể đã hết hạn. Vui lòng thử lại.'
    );
}

$accessToken = $tokenResponse['access_token'];

// ─── 2d. Lấy thông tin User Profile từ Google ────────────────
$profile = httpGet(GOOGLE_USERINFO_URL, $accessToken);

if (!$profile || empty($profile['email'])) {
    showError(
        'Lỗi lấy thông tin',
        'Không thể lấy hồ sơ người dùng từ Google.',
        'Vui lòng thử lại.'
    );
}

$googleId  = $profile['id']             ?? '';
$email     = strtolower(trim($profile['email']   ?? ''));
$name      = $profile['name']           ?? '';
$avatar    = $profile['picture']        ?? '';
$verified  = $profile['verified_email'] ?? false;
$hostedDomain = $profile['hd']         ?? ''; // Google Workspace domain

// ─── 2e. Kiểm tra domain nội bộ ─────────────────────────────
// 1. Lấy đuôi tên miền từ email (VD: student.ctuet.edu.vn)
$emailDomain = substr(strrchr($email, "@"), 1);

// 2. Khai báo danh sách các tên miền hợp lệ
$allowed_domains = [
    'ctuet.edu.vn',         // Dành cho Cán bộ / Giảng viên
    'student.ctuet.edu.vn'  // Dành cho Sinh viên
];

// 3. Kiểm tra logic: Nếu domain KHÔNG NẰM TRONG danh sách hoặc email chưa xác minh
if (!in_array($emailDomain, $allowed_domains, true) || $verified !== true || !is_string($googleId) || $googleId === '') {
    showError(
        'Tài khoản không được phép',
        'Chỉ tài khoản email <strong>@ctuet.edu.vn</strong> hoặc <strong>@student.ctuet.edu.vn</strong> mới được phép đăng nhập.',
        'Bạn đã đăng nhập bằng: <code>' . htmlspecialchars($email) . '</code>. '
            . 'Nếu bạn là sinh viên/giảng viên CTUET, hãy dùng đúng tài khoản Email do trường cấp.'
    );
}

// ─── 2f. Tra cứu user trong Database ────────────────────────
// Ưu tiên khớp google_id → fallback khớp email (lần đầu liên kết)
$matches = fetchAll(
    "SELECT id, username, role, full_name, account_status, google_id, avatar_url, is_active, is_deleted
       FROM users WHERE google_id = ? OR email = ? LIMIT 2", [$googleId, $email]
);
$user = count($matches) === 1 ? $matches[0] : null;

// Tài khoản chưa được Admin cấp quyền
if (!$user) {
    showError(
        'Tài khoản chưa được cấp quyền',
        'Email <strong>' . htmlspecialchars($email) . '</strong> chưa tồn tại trong hệ thống.',
        'Vui lòng liên hệ Giáo vụ khoa hoặc IT Admin để được cấp quyền truy cập.'
    );
}

// Tài khoản bị vô hiệu hóa
if (!GoogleOAuthPolicy::accountAllowed($user, $googleId)) {
    showError(
        'Tài khoản bị vô hiệu hóa',
        'Tài khoản của bạn đã bị khóa hoặc tạm ngưng bởi quản trị viên.',
        'Vui lòng liên hệ IT Admin để được hỗ trợ.'
    );
}

if (($user['role'] ?? '') === Role::ENTERPRISE) {
    showError(
        'Sai cổng xác thực',
        'Tài khoản Đối tác Doanh nghiệp không sử dụng Google SSO nội bộ trường.',
        'Vui lòng đăng nhập bằng email công việc tại enterprise_login.php hoặc login.php.',
        '../enterprise_login.php'
    );
}

// ─── 2g. Liên kết google_id lần đầu + cập nhật avatar ───────
// Nếu user chưa có google_id (lần đầu dùng Google SSO), lưu lại
if (empty($user['google_id'])) {
    execute(
        "UPDATE users SET google_id = ?, avatar_url = ?, last_login_at = NOW() WHERE id = ?",
        [$googleId, $avatar, $user['id']]
    );
} else {
    if ($user['avatar_url'] !== $avatar && !empty($avatar)) {
        execute("UPDATE users SET avatar_url = ?, last_login_at = NOW() WHERE id = ?", [$avatar, $user['id']]);
    } else {
        execute("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$user['id']]);
    }
}

// ─── 2h. Thiết lập Session chuẩn qua SessionManager ─────────
SessionManager::regenerate(true);
$_SESSION['user_id']                = (int)$user['id'];
$_SESSION['username']               = $user['username'];
$_SESSION['role']                   = $user['role'];
$_SESSION['full_name']              = $user['full_name'];
$_SESSION['avatar']                 = $avatar;
$_SESSION['auth_method']            = 'google_sso';
$_SESSION['account_status_checked'] = time();

// ─── 2i. Ghi Audit Log ──────────────────────────────────────
try {
    AuditService::log(
        'GOOGLE_SSO_LOGIN',
        'users',
        $user['id'],
        null,
        json_encode([
            'email'  => $email,
            'method' => 'google_oauth2',
            'ip'     => $_SERVER['REMOTE_ADDR'] ?? '?',
        ], JSON_UNESCAPED_UNICODE)
    );
} catch (Exception $e) {
    // Audit log lỗi không được chặn đăng nhập
    error_log('GoogleAuth AuditLog Error: ' . $e->getMessage());
}

// ─── 2j. Điều hướng theo Role ────────────────────────────────
redirectBasedOnRole($user['role']);


// ════════════════════════════════════════════════════════════
//  HELPER FUNCTIONS
// ════════════════════════════════════════════════════════════

/**
 * POST request (hỗ trợ sandbox fixture khi APP_ENV=test & GOOGLE_OAUTH_TEST_FIXTURE được cấu hình)
 */
function httpPost(string $url, array $data): ?array
{
    $rawFixture = getenv('GOOGLE_OAUTH_TEST_FIXTURE');
    if (getenv('APP_ENV') === 'test' && is_string($rawFixture) && $rawFixture !== '' && $url === GOOGLE_TOKEN_URL) {
        $decoded = json_decode($rawFixture, true);
        if (is_array($decoded)) {
            return $decoded['token'] ?? ['access_token' => 'test_oauth_access_token'];
        }
    }
    return GoogleIntegrationHttp::request($url, 'POST', $data);
}

/**
 * GET request với Bearer token (hỗ trợ sandbox fixture khi APP_ENV=test)
 */
function httpGet(string $url, string $accessToken): ?array
{
    $rawFixture = getenv('GOOGLE_OAUTH_TEST_FIXTURE');
    if (getenv('APP_ENV') === 'test' && is_string($rawFixture) && $rawFixture !== '' && $url === GOOGLE_USERINFO_URL) {
        $decoded = json_decode($rawFixture, true);
        if (is_array($decoded) && isset($decoded['profile']) && is_array($decoded['profile'])) {
            return $decoded['profile'];
        }
    }
    return GoogleIntegrationHttp::request($url, 'GET', [], $accessToken);
}

/**
 * Điều hướng về dashboard đúng Role (copy từ login.php)
 */
function redirectBasedOnRole(string $role): void
{
    $base = defined('BASE_URL') ? BASE_URL : '';
    $rawReturn = SessionManager::getRedirectAfterLogin();
    $safeReturn = LoginPortalPolicy::sanitizeReturnPath($rawReturn, $role, $base);
    if ($safeReturn !== null) {
        header('Location: ' . $safeReturn);
        exit;
    }

    $dashboard = LoginPortalPolicy::defaultDashboardForRole($role, $base);
    if ($dashboard !== null) {
        header('Location: ' . ($base !== '' ? $dashboard : ('..' . $dashboard)));
        exit;
    }

    SessionManager::logout();
    header('Location: ../login.php');
    exit;
}

/**
 * Hiển thị trang lỗi thân thiện rồi dừng
 */
function showError(string $title, string $body, string $hint = '', string $loginUrl = '../login.php'): void
{
    http_response_code(403);
    $safeLoginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Lỗi xác thực — Smart-Thesis CTUT</title>
        <link rel="stylesheet" href="../assets/css/fonts.css">
        <link rel="stylesheet" href="../assets/css/tailwind-compiled.css">
        <style>body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: #f8f9fb; color: #0f172a; } h1, h2, h3 { font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif; }</style>
    </head>
    <body class="min-h-screen flex items-center justify-center p-4">
        <div class="max-w-md w-full bg-white rounded-2xl shadow-sm border border-slate-200 p-8 text-center">
            <div class="w-12 h-12 bg-rose-50 border border-rose-200 rounded-xl flex items-center justify-center mx-auto mb-5">
                <svg class="w-6 h-6 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856C18.448 19 19 18.105 19 17L12 4 5 17c0 1.105.552 2 1.082 2z"/>
                </svg>
            </div>
            <h1 class="text-lg font-semibold text-slate-900 mb-2">$title</h1>
            <p class="text-slate-600 text-sm leading-relaxed mb-3">$body</p>
    HTML;
    if ($hint) {
        echo <<<HTML
            <p class="text-slate-500 text-xs leading-relaxed mb-6 bg-slate-50 border border-slate-200 rounded-lg p-3">$hint</p>
        HTML;
    }
    echo <<<HTML
            <a href="{$safeLoginUrl}"
               class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-700 text-white text-xs font-semibold rounded-lg
                      hover:bg-blue-800 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Quay lại cổng đăng nhập
            </a>
        </div>
    </body>
    </html>
    HTML;
    exit;
}
