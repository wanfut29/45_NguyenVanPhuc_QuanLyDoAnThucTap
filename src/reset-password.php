<?php
require_once __DIR__ . '/bootstrap.php';
\SmartThesis\Modules\Identity\Infrastructure\SessionManager::start();
require_once 'config/db.php';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$success = false;
$invalidTokenMessage = 'Mã khôi phục đã hết hạn, không chính xác hoặc đã được sử dụng.';
$ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$browserKey = session_id() !== '' ? session_id() : 'no-session';

function getPasswordRecoveryService(): \SmartThesis\Modules\Identity\Application\PasswordRecoveryService {
    $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
    $repo = new \SmartThesis\Modules\Identity\Infrastructure\SqlPasswordResetRepository($db);
    $limiter = new \SmartThesis\Shared\Infrastructure\Security\RateLimiter(dirname(__DIR__) . '/storage/framework/rate_limits');
    $hasher = new \SmartThesis\Shared\Infrastructure\Security\PasswordHasherAdapter();
    return new \SmartThesis\Modules\Identity\Application\PasswordRecoveryService($repo, $limiter, $hasher);
}

if ($token === '') {
    // Nếu không có token, Render form nhập token thủ công
    $step = 'input_token';
} else {
    try {
        $recovery = getPasswordRecoveryService();
        $allowedAttempt = $recovery->allowTokenAttempt($token, $ipAddress, $browserKey);
        $reset = $allowedAttempt ? $recovery->inspectToken($token) : null;

        if ($reset === null) {
            $error = $invalidTokenMessage;
            $step = 'input_token';
        } else {
            $step = 'set_password';
        }
    } catch (Throwable $e) {
        $error = $invalidTokenMessage;
        $step = 'input_token';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && $step === 'set_password'
    && array_key_exists('password', $_POST)
) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        try {
            $recovery ??= getPasswordRecoveryService();
            $success = $recovery->consumeToken($token, $password);
            if (!$success) {
                $error = $invalidTokenMessage;
                $step = 'input_token';
            }
        } catch (Throwable $e) {
            error_log('Password recovery consumption failed.');
            $error = 'Không thể cập nhật mật khẩu lúc này. Vui lòng thử lại sau.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu | Smart-Thesis</title>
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
            --success-bg: #f0fdf4;
            --success-border: #bbf7d0;
            --success-text: #15803d;
            --error-bg: #fff1f2;
            --error-border: #fecdd3;
            --error-text: #be123c;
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
            --success-bg: rgba(21, 128, 61, 0.16);
            --success-border: rgba(74, 222, 128, 0.28);
            --success-text: #4ade80;
            --error-bg: rgba(190, 18, 60, 0.14);
            --error-border: rgba(251, 113, 133, 0.32);
            --error-text: #fda4af;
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

        h1, h2, h3, h4 {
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

        .auth-card {
            width: 100%;
            max-width: 460px;
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06);
        }

        html.dark .auth-card {
            box-shadow: none;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 24px;
            transition: color 140ms var(--ease-out);
        }

        .back-link:hover {
            color: var(--text-primary);
        }

        .back-link .material-symbols-outlined {
            font-size: 18px;
        }

        .header {
            margin-bottom: 24px;
        }

        .icon-box {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: var(--bg-subtle);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            color: var(--accent);
        }

        .icon-box--success {
            background: var(--success-bg);
            border-color: var(--success-border);
            color: var(--success-text);
        }

        .icon-box .material-symbols-outlined {
            font-size: 22px;
        }

        .header h1 {
            font-size: 24px;
            font-weight: 600;
            line-height: 1.25;
            letter-spacing: -0.015em;
            color: var(--text-primary);
            margin-bottom: 6px;
        }

        .header p {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .error-message {
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13px;
            font-weight: 500;
        }

        .error-message .material-symbols-outlined {
            font-size: 18px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .input-group {
            margin-bottom: 16px;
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
            padding: 0 12px 0 38px;
            border-radius: 8px;
            border: 1px solid var(--input-border);
            background: var(--bg-surface);
            color: var(--text-primary);
            font-size: 14px;
            transition: border-color 140ms var(--ease-out), box-shadow 140ms var(--ease-out);
        }

        .input-wrapper input.mono-input {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 13px;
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
            margin-top: 8px;
            transition: background-color 140ms var(--ease-out);
        }

        .btn-submit:hover {
            background: #1e40af;
            border-color: #1e40af;
        }

        .btn-submit .material-symbols-outlined {
            font-size: 18px;
        }

        .footer {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            font-size: 13px;
            color: var(--text-secondary);
        }

        .footer a {
            color: var(--accent);
            font-weight: 500;
            margin-left: 4px;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        a:focus-visible,
        button:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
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
        <?php if ($success): ?>
            <div class="header" style="margin-bottom: 20px;">
                <div class="icon-box icon-box--success">
                    <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                </div>
                <h1>Đặt lại mật khẩu thành công</h1>
                <p>Mật khẩu mới đã được cập nhật. Bạn có thể sử dụng mật khẩu mới để đăng nhập vào hệ thống.</p>
            </div>
            <a href="login.php" class="btn-submit">
                <span>Đăng nhập ngay</span>
                <span class="material-symbols-outlined" aria-hidden="true">login</span>
            </a>
        <?php else: ?>
            <a href="login.php" class="back-link">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                <span>Quay lại đăng nhập</span>
            </a>

            <div class="header">
                <div class="icon-box">
                    <span class="material-symbols-outlined" aria-hidden="true"><?= $step === 'input_token' ? 'key' : 'lock_reset' ?></span>
                </div>
                <h1><?= $step === 'input_token' ? 'Xác thực mã khôi phục' : 'Đặt mật khẩu mới' ?></h1>
                <p><?= $step === 'input_token' ? 'Nhập mã khôi phục đã được gửi đến địa chỉ email của bạn' : 'Thiết lập mật khẩu mới có độ dài tối thiểu 6 ký tự' ?></p>
            </div>

            <?php if ($error): ?>
                <div class="error-message" role="alert">
                    <span class="material-symbols-outlined" aria-hidden="true">error</span>
                    <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <?php if ($step === 'input_token'): ?>
                    <div class="input-group">
                        <label for="token">Mã khôi phục (Token)</label>
                        <div class="input-wrapper">
                            <span class="material-symbols-outlined field-icon" aria-hidden="true">key</span>
                            <input type="text" name="token" id="token" class="mono-input" placeholder="Nhập mã khôi phục trong email" required autofocus>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">
                        <span>Tiếp tục</span>
                        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                    </button>
                <?php else: ?>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="input-group">
                        <label for="password">Mật khẩu mới</label>
                        <div class="input-wrapper">
                            <span class="material-symbols-outlined field-icon" aria-hidden="true">lock</span>
                            <input type="password" name="password" id="password" placeholder="Tối thiểu 6 ký tự" required minlength="6" autofocus autocomplete="new-password">
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="confirm_password">Xác nhận mật khẩu</label>
                        <div class="input-wrapper">
                            <span class="material-symbols-outlined field-icon" aria-hidden="true">verified</span>
                            <input type="password" name="confirm_password" id="confirm_password" placeholder="Nhập lại mật khẩu mới" required autocomplete="new-password">
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        <span>Cập nhật mật khẩu</span>
                        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                    </button>
                <?php endif; ?>
            </form>

            <div class="footer">
                Không nhận được mã? <a href="forgot-password.php">Gửi lại yêu cầu</a>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
