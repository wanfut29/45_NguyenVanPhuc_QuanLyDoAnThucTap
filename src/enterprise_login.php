<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once 'config/db.php';

use SmartThesis\Modules\Identity\Domain\LoginPortalPolicy;
use SmartThesis\Modules\Identity\Infrastructure\SessionManager;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;

SessionManager::start();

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

    if (!verifyEnterpriseRecaptcha($recaptchaToken)) {
        $error = 'Xác minh bảo mật thất bại hoặc chưa được cấu hình. Vui lòng thử lại.';
    } else {
        $clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $result = IdentityBridge::authenticate($submittedUsername, $password, ['enterprise'], $clientIp);
        if ($result->isSuccess()) {
            IdentityBridge::redirectBasedOnRole('enterprise');
        } else {
            if ($result->getErrorCode() === 'RATE_LIMITED') {
                http_response_code(429);
            }
            $error = (string)$result->getError();
        }
    }
}

function verifyEnterpriseRecaptcha(string $token): bool
{
    return RecaptchaService::fromEnvironment()->verify($token);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập Doanh nghiệp | Smart-Thesis CTUT</title>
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

        *, *::before, *::after { box-sizing: border-box; }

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

        h1 { font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif; margin: 0; }
        p { margin: 0; }
        button, input { font: inherit; }
        a { color: inherit; text-decoration: none; }

        .auth-card {
            width: 100%;
            max-width: 416px;
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow-card);
            padding: 32px;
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

        .brand-mark img { width: 34px; height: 34px; object-fit: contain; }
        .brand-title { font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; font-size: 15px; font-weight: 600; display: block; line-height: 1.2; }
        .brand-sub { font-size: 11.5px; color: var(--text-muted); display: block; }

        .icon-btn {
            width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border);
            background: var(--bg-subtle); color: var(--text-secondary);
            display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
        }

        .form-head { margin-bottom: 22px; }
        .form-head h1 { font-size: 22px; font-weight: 600; letter-spacing: -0.02em; line-height: 1.25; margin-bottom: 5px; }
        .form-head p { font-size: 13px; color: var(--text-secondary); }

        .error-message {
            background: var(--error-bg); border: 1px solid var(--error-border); color: var(--error-text);
            padding: 11px 13px; border-radius: 8px; margin-bottom: 18px;
            display: flex; align-items: flex-start; gap: 8px; font-size: 13px; font-weight: 500;
        }
        .error-message .material-symbols-outlined { font-size: 18px; flex-shrink: 0; margin-top: 1px; }

        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; font-size: 13px; font-weight: 500; margin-bottom: 6px; }
        .input-wrapper { position: relative; display: flex; align-items: center; }
        .input-wrapper input {
            width: 100%; height: 42px; padding: 0 40px 0 38px; border-radius: 8px;
            border: 1px solid var(--input-border); background: var(--bg-surface); color: var(--text-primary); font-size: 14px;
        }
        .input-wrapper input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent) 16%, transparent); }
        .input-wrapper .field-icon { position: absolute; left: 12px; font-size: 18px; color: var(--text-muted); pointer-events: none; }
        .toggle-password {
            position: absolute; right: 6px; width: 32px; height: 32px; border-radius: 6px; border: 0;
            background: transparent; color: var(--text-muted); display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
        }
        .toggle-password .material-symbols-outlined { font-size: 18px; }

        .form-options { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 14px 0 18px; }
        .remember-me { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-secondary); cursor: pointer; }
        .remember-me input { width: 15px; height: 15px; accent-color: #1d4ed8; }
        .forgot-password { font-size: 13px; font-weight: 500; color: var(--accent); }
        .forgot-password:hover { text-decoration: underline; }

        .btn-submit {
            width: 100%; height: 42px; padding: 0 16px; border-radius: 8px; border: 1px solid #1d4ed8;
            background: #1d4ed8; color: #ffffff; font-size: 14px; font-weight: 600;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer;
        }
        .btn-submit:hover { background: #1e40af; border-color: #1e40af; }

        .card-foot {
            margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
            font-size: 12.5px; color: var(--text-muted);
        }
        .card-foot a { color: var(--text-secondary); font-weight: 500; }
        .card-foot a:hover { color: var(--accent); }
        .grecaptcha-badge { visibility: hidden; }
        @media (max-width: 480px) { .auth-card { padding: 24px 20px; } }
    </style>
</head>
<body>
    <main class="auth-card">
        <div class="card-topbar">
            <a href="index.php" class="brand-mark">
                <img src="assets/img/logo.png" alt="Logo CTUT">
                <span>
                    <span class="brand-title">Smart-Thesis</span>
                    <span class="brand-sub">Đối tác Doanh nghiệp B2B</span>
                </span>
            </a>
            <button type="button" class="icon-btn" id="themeToggle" aria-label="Đổi giao diện sáng tối">
                <span class="material-symbols-outlined" aria-hidden="true">contrast</span>
            </button>
        </div>

        <div class="form-head">
            <h1>Đăng nhập đối tác</h1>
            <p>Sử dụng email công việc hoặc mã tài khoản doanh nghiệp đã xác minh</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error-message" role="alert">
                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" id="enterpriseLoginForm">
            <div class="input-group">
                <label for="ent_username">Email hoặc Tên đăng nhập</label>
                <div class="input-wrapper">
                    <span class="material-symbols-outlined field-icon" aria-hidden="true">corporate_fare</span>
                    <input type="text"
                           name="username"
                           id="ent_username"
                           value="<?= htmlspecialchars($submittedUsername, ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="DN26001 hoặc hr@company.vn"
                           required
                           autofocus
                           autocomplete="username">
                </div>
            </div>

            <div class="input-group">
                <label for="ent_password">Mật khẩu</label>
                <div class="input-wrapper">
                    <span class="material-symbols-outlined field-icon" aria-hidden="true">lock</span>
                    <input type="password"
                           name="password"
                           id="ent_password"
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

            <button type="submit" class="btn-submit">
                <span>Đăng nhập</span>
                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </button>
        </form>

        <div class="card-foot">
            <a href="login.php">&larr; Cổng đăng nhập chung</a>
            <a href="register_enterprise.php" style="color: var(--accent); font-weight: 600;">Đăng ký đối tác mới</a>
        </div>
    </main>

    <?php if ($recaptcha->usesRemoteScript()): ?>
    <script src="https://www.google.com/recaptcha/api.js?render=<?= htmlspecialchars(rawurlencode($recaptcha->siteKey()), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
    <script>
        (function () {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('ent_password');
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
            const enterpriseLoginForm = document.getElementById('enterpriseLoginForm');
            if (enterpriseLoginForm) {
                enterpriseLoginForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    if (typeof grecaptcha === 'undefined') {
                        alert('Xác minh bảo mật chưa sẵn sàng. Vui lòng thử lại.');
                        return;
                    }
                    grecaptcha.ready(function() {
                        grecaptcha.execute(<?= json_encode($recaptcha->siteKey(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, { action: 'enterprise_login' })
                        .then(function(token) {
                            document.getElementById('recaptchaToken').value = token;
                            enterpriseLoginForm.submit();
                        }).catch(function() {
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
