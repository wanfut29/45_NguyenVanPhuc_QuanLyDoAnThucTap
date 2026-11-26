<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/modules/Identity/Infrastructure/SessionManager.php';
\SmartThesis\Modules\Identity\Infrastructure\SessionManager::start();
require_once 'config/db.php';

use SmartThesis\Modules\Identity\Domain\LoginPortalPolicy;
use SmartThesis\Modules\Identity\Infrastructure\SessionManager;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;

$baseUrl = defined('BASE_URL') ? BASE_URL : '';
if (isset($_GET['return_to']) && is_string($_GET['return_to'])) {
    $safeReturn = LoginPortalPolicy::capturableRequestUri($_GET['return_to'], $baseUrl);
    if ($safeReturn !== null) {
        SessionManager::setRedirectAfterLogin($safeReturn);
    }
}

if (IdentityBridge::verifyActiveSession()) {
    IdentityBridge::redirectBasedOnRole();
}

require_once __DIR__ . '/services/RecaptchaService.php';
$recaptcha = RecaptchaService::fromEnvironment();
$error = '';
$submittedUsername = '';
$flashDanger = SessionManager::getFlash('danger');
if (is_string($flashDanger) && trim($flashDanger) !== '') {
    $error = trim($flashDanger);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedUsername = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $recaptchaToken = is_string($_POST['g-recaptcha-response'] ?? null) ? $_POST['g-recaptcha-response'] : '';
    if (!verifyRecaptcha($recaptchaToken)) {
        $error = 'Xác minh bảo mật thất bại hoặc chưa được cấu hình. Vui lòng thử lại.';
    } else {
        $clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
        // Unified auto-routing authentication across all active roles (Student, Lecturer, Dean, Secretary, Admin, Enterprise)
        $result = IdentityBridge::authenticate($submittedUsername, $password, null, $clientIp);
        if ($result->isSuccess()) {
            $identity = $result->getData();
            IdentityBridge::redirectBasedOnRole($identity->getRoleName());
        } else {
            if ($result->getErrorCode() === 'RATE_LIMITED') {
                http_response_code(429);
            }
            $error = (string)$result->getError();
        }
    }
}

function verifyRecaptcha(string $token): bool
{
    return RecaptchaService::fromEnvironment()->verify($token);
}

function redirectBasedOnRole($role): void
{
    IdentityBridge::redirectBasedOnRole(is_string($role) ? $role : null);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập | Smart-Thesis CTUT</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('student-theme') || localStorage.getItem('st-theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                const isDark = saved === 'dark' || (!saved && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="assets/css/fonts.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <style>
        :root {
            color-scheme: light;
            --bg-page: #f8f9fb;
            --bg-surface: #ffffff;
            --bg-subtle: #f1f4f9;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --input-border: #cbd5e1;
            --accent: #1d4ed8;
            --accent-hover: #1e40af;
            --error-bg: #fff1f2;
            --error-border: #fecdd3;
            --error-text: #be123c;
            --shadow-card: 0 4px 24px rgba(15, 23, 42, 0.05);
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
        }

        html.dark {
            color-scheme: dark;
            --bg-page: #0f1117;
            --bg-surface: #151922;
            --bg-subtle: #1d2330;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --border: #262e3d;
            --input-border: #334155;
            --accent: #60a5fa;
            --accent-hover: #3b82f6;
            --error-bg: rgba(190, 18, 60, 0.14);
            --error-border: rgba(251, 113, 133, 0.32);
            --error-text: #fda4af;
            --shadow-card: none;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: var(--bg-page);
            color: var(--text-primary);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        h1 {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            margin: 0;
        }

        p { margin: 0; }
        button, input { font: inherit; }
        a { color: inherit; text-decoration: none; }

        .auth-canvas {
            position: fixed;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: -1;
            background: var(--bg-page);
        }

        @keyframes stCardReveal {
            from { opacity: 0; transform: translate3d(0, 6px, 0); }
            to { opacity: 1; transform: translate3d(0, 0, 0); }
        }

        .auth-card {
            width: 100%;
            max-width: 416px;
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow-card);
            padding: 32px;
            animation: stCardReveal 240ms var(--ease-out) both;
        }

        @media (prefers-reduced-motion: reduce) {
            .auth-card { animation: none; }
        }

        .card-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 24px;
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .brand-mark img {
            width: 34px;
            height: 34px;
            object-fit: contain;
        }

        .brand-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 600;
            color: var(--text-primary);
            display: block;
            line-height: 1.2;
        }

        .brand-sub {
            font-size: 11.5px;
            color: var(--text-muted);
            display: block;
        }

        .icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-subtle);
            color: var(--text-secondary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: border-color 140ms var(--ease-out), color 140ms var(--ease-out);
        }

        .icon-btn:hover {
            border-color: var(--accent);
            color: var(--text-primary);
        }

        .icon-btn .material-symbols-outlined {
            font-size: 17px;
        }

        .form-head {
            margin-bottom: 22px;
        }

        .form-head h1 {
            font-size: 22px;
            font-weight: 600;
            letter-spacing: -0.02em;
            line-height: 1.25;
            margin-bottom: 5px;
        }

        .form-head p {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .error-message {
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
            padding: 11px 13px;
            border-radius: 8px;
            margin-bottom: 18px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
        }

        .error-message .material-symbols-outlined {
            font-size: 18px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .input-group {
            margin-bottom: 15px;
        }

        .input-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 6px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper input {
            width: 100%;
            height: 42px;
            padding: 0 40px 0 38px;
            border-radius: 8px;
            border: 1px solid var(--input-border);
            background: var(--bg-surface);
            color: var(--text-primary);
            font-size: 14px;
            transition: border-color 140ms var(--ease-out), box-shadow 140ms var(--ease-out);
        }

        .input-wrapper input::placeholder {
            color: var(--text-muted);
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 16%, transparent);
        }

        .input-wrapper .field-icon {
            position: absolute;
            left: 12px;
            font-size: 18px;
            color: var(--text-muted);
            pointer-events: none;
        }

        .toggle-password {
            position: absolute;
            right: 6px;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 0;
            background: transparent;
            color: var(--text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 140ms var(--ease-out), color 140ms var(--ease-out);
        }

        .toggle-password:hover {
            background: var(--bg-subtle);
            color: var(--text-primary);
        }

        .toggle-password .material-symbols-outlined {
            font-size: 18px;
        }

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 14px 0 18px;
        }

        .remember-me {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--text-secondary);
            cursor: pointer;
        }

        .remember-me input {
            width: 15px;
            height: 15px;
            accent-color: #1d4ed8;
        }

        .forgot-password {
            font-size: 13px;
            font-weight: 500;
            color: var(--accent);
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .btn-submit {
            width: 100%;
            height: 42px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid #1d4ed8;
            background: #1d4ed8;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out);
        }

        .btn-submit:hover {
            background: #1e40af;
            border-color: #1e40af;
        }

        .btn-submit .material-symbols-outlined {
            font-size: 18px;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 18px 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .divider span {
            font-size: 12px;
            color: var(--text-muted);
        }

        .btn-google {
            width: 100%;
            height: 42px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-surface);
            color: var(--text-primary);
            font-size: 13.5px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out);
        }

        .btn-google:hover {
            background: var(--bg-subtle);
            border-color: var(--input-border);
        }

        .btn-google svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        .card-foot {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            font-size: 12.5px;
            color: var(--text-muted);
        }

        .card-foot a {
            color: var(--text-secondary);
            font-weight: 500;
            transition: color 140ms var(--ease-out);
        }

        .card-foot a:hover {
            color: var(--accent);
        }

        a:focus-visible,
        button:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .grecaptcha-badge {
            visibility: hidden;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-canvas" aria-hidden="true"></div>

    <main class="auth-card">
        <div class="card-topbar">
            <a href="index.php" class="brand-mark">
                <img src="assets/img/logo.png" alt="Logo CTUT">
                <span>
                    <span class="brand-title">Smart-Thesis</span>
                    <span class="brand-sub">Hệ thống học vụ CTUT</span>
                </span>
            </a>
            <button type="button" class="icon-btn" id="themeToggle" aria-label="Đổi giao diện sáng tối" title="Đổi giao diện sáng / tối">
                <span class="material-symbols-outlined" aria-hidden="true">contrast</span>
            </button>
        </div>

        <div class="form-head">
            <h1>Đăng nhập</h1>
            <p>Nhập mã tài khoản hoặc email để tự động vào đúng phân hệ</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error-message" role="alert">
                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div class="input-group">
                <label for="username">Tài khoản hoặc Email</label>
                <div class="input-wrapper">
                    <span class="material-symbols-outlined field-icon" aria-hidden="true">person</span>
                    <input type="text"
                           name="username"
                           id="username"
                           value="<?= htmlspecialchars($submittedUsername, ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="MSSV, MSGV, mã đơn vị hoặc email"
                           required
                           autofocus
                           autocomplete="username">
                </div>
            </div>

            <div class="input-group">
                <label for="password">Mật khẩu</label>
                <div class="input-wrapper">
                    <span class="material-symbols-outlined field-icon" aria-hidden="true">lock</span>
                    <input type="password"
                           name="password"
                           id="password"
                           placeholder="Nhập mật khẩu"
                           required
                           autocomplete="current-password">
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Hiển thị hoặc ẩn mật khẩu">
                        <span class="material-symbols-outlined" id="eyeIcon" aria-hidden="true">visibility_off</span>
                    </button>
                </div>
            </div>

            <input type="hidden" name="g-recaptcha-response" id="recaptchaToken">

            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember">
                    <span>Duy trì đăng nhập</span>
                </label>
                <a href="forgot-password.php" class="forgot-password">Quên mật khẩu?</a>
            </div>

            <button type="submit" name="login" value="1" class="btn-submit">
                <span>Đăng nhập</span>
                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </button>
        </form>

        <div class="divider">
            <span>Hoặc</span>
        </div>

        <a href="services/GoogleAuth.php" class="btn-google">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/>
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
            </svg>
            <span>Email trường (.edu.vn)</span>
        </a>

        <div class="card-foot">
            <a href="index.php">&larr; Trang chủ</a>
            <a href="verify-e-profile.php">Tra cứu văn bằng</a>
            <a href="register_enterprise.php">Đăng ký đối tác DN</a>
        </div>
    </main>

    <?php if ($recaptcha->usesRemoteScript()): ?>
    <script src="https://www.google.com/recaptcha/api.js?render=<?= htmlspecialchars(rawurlencode($recaptcha->siteKey()), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
    <script>
        (function () {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            if (togglePassword && passwordInput && eyeIcon) {
                togglePassword.addEventListener('click', function () {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    eyeIcon.textContent = type === 'password' ? 'visibility_off' : 'visibility';
                });
            }

            const themeBtn = document.getElementById('themeToggle');
            if (themeBtn) {
                themeBtn.addEventListener('click', function () {
                    const nextDark = !document.documentElement.classList.contains('dark');
                    document.documentElement.classList.toggle('dark', nextDark);
                    document.documentElement.style.colorScheme = nextDark ? 'dark' : 'light';
                    try {
                        localStorage.setItem('st-theme', nextDark ? 'dark' : 'light');
                        localStorage.setItem('student-theme', nextDark ? 'dark' : 'light');
                    } catch (e) {}
                });
            }

            <?php if (!$recaptcha->isIsolated()): ?>
            const loginForm = document.getElementById('loginForm');
            if (loginForm) {
                loginForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    if (typeof grecaptcha === 'undefined') {
                        alert('Xác minh bảo mật chưa sẵn sàng. Vui lòng thử lại.');
                        return;
                    }
                    grecaptcha.ready(function () {
                        grecaptcha.execute(<?= json_encode($recaptcha->siteKey(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, { action: 'login' })
                        .then(function (token) {
                            document.getElementById('recaptchaToken').value = token;
                            loginForm.submit();
                        }).catch(function () {
                            alert('Xác minh bảo mật thất bại. Vui lòng thử lại.');
                        });
                    });
                });
            }
            <?php endif; ?>
        })();
    </script>
</body>
</html>
