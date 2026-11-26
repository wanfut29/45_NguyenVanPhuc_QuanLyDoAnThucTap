<?php
require_once __DIR__ . '/bootstrap.php';
\SmartThesis\Modules\Identity\Infrastructure\SessionManager::start();
require_once 'config/db.php';
require_once 'includes/security.php';
require_once 'services/MailService.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $browserKey = session_id() !== '' ? session_id() : 'no-session';
    $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
    $recovery = new \SmartThesis\Modules\Identity\Application\PasswordRecoveryService(
        new \SmartThesis\Modules\Identity\Infrastructure\SqlPasswordResetRepository($db),
        new \SmartThesis\Shared\Infrastructure\Security\RateLimiter(dirname(__DIR__) . '/storage/framework/rate_limits'),
        new \SmartThesis\Shared\Infrastructure\Security\PasswordHasherAdapter()
    );

    try {
        $message = $recovery->requestReset(
            $email,
            $ipAddress,
            $browserKey,
            static function (string $rawToken, array $user) use ($email): void {
                $appUrl = rtrim(\SmartThesis\Shared\Infrastructure\Configuration\Env::getString('APP_URL', 'http://localhost:8080'), '/');
                $resetLink = $appUrl . '/reset-password.php?token=' . rawurlencode($rawToken);
                $safeName = htmlspecialchars((string)($user['full_name'] ?? 'bạn'), ENT_QUOTES, 'UTF-8');
                $safeToken = htmlspecialchars($rawToken, ENT_QUOTES, 'UTF-8');
                $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');
                $body = "
                    <div style='font-family: sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 16px;'>
                        <h2 style='color: #1e293b; text-align: center;'>Yêu cầu Khôi phục Mật khẩu</h2>
                        <p>Xin chào <strong>{$safeName}</strong>,</p>
                        <p>Hệ thống nhận được yêu cầu khôi phục mật khẩu cho tài khoản liên kết với email này.</p>
                        <div style='background: #f8fafc; padding: 20px; border-radius: 12px; margin: 25px 0; text-align: center;'>
                            <p style='margin: 0 0 10px 0; color: #64748b; font-size: 14px;'>Mã khôi phục của bạn là:</p>
                            <div style='font-size: 16px; font-weight: 800; word-break: break-all; color: #2563eb;'>{$safeToken}</div>
                            <p style='margin: 10px 0 0 0; color: #94a3b8; font-size: 11px;'>Mã này sẽ hết hạn sau 30 phút.</p>
                        </div>
                        <div style='text-align: center; margin: 30px 0;'>
                            <a href='{$safeLink}' style='display: inline-block; padding: 14px 30px; background: #2563eb; color: white; text-decoration: none; border-radius: 10px; font-weight: bold;'>ĐẶT LẠI MẬT KHẨU</a>
                        </div>
                    </div>
                ";

                if (!MailService::send($email, 'Khôi phục mật khẩu - CTUT Thesis', $body)) {
                    throw new RuntimeException('EMAIL_DELIVERY_UNAVAILABLE');
                }
            }
        );
    } catch (Throwable $e) {
        error_log('Password recovery request failed.');
        $message = \SmartThesis\Modules\Identity\Application\PasswordRecoveryService::GENERIC_REQUEST_MESSAGE;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khôi phục mật khẩu | Smart-Thesis</title>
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

        .status-banner {
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13px;
            font-weight: 500;
        }

        .status-banner--error {
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
        }

        .status-banner--success {
            background: var(--success-bg);
            border: 1px solid var(--success-border);
            color: var(--success-text);
        }

        .status-banner .material-symbols-outlined {
            font-size: 18px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .input-group {
            margin-bottom: 20px;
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
        <a href="login.php" class="back-link">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            <span>Quay lại đăng nhập</span>
        </a>

        <div class="header">
            <div class="icon-box">
                <span class="material-symbols-outlined" aria-hidden="true">lock_reset</span>
            </div>
            <h1>Khôi phục mật khẩu</h1>
            <p>Nhập địa chỉ email đã đăng ký để nhận mã và liên kết đặt lại mật khẩu</p>
        </div>

        <?php if ($message): ?>
            <div class="status-banner status-banner--success" role="status">
                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                <span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="status-banner status-banner--error" role="alert">
                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$message || $error): ?>
            <form method="POST">
                <div class="input-group">
                    <label for="email">Địa chỉ email đăng ký</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined field-icon" aria-hidden="true">alternate_email</span>
                        <input type="email" name="email" id="email" placeholder="example@ctuet.edu.vn" required autofocus autocomplete="email">
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <span>Gửi yêu cầu</span>
                    <span class="material-symbols-outlined" aria-hidden="true">send</span>
                </button>
            </form>
        <?php endif; ?>

        <div class="footer">
            Cần hỗ trợ thêm? <a href="mailto:support@ctuet.edu.vn?subject=Ho%20tro%20khoi%20phuc%20mat%20khau%20Smart-Thesis">Liên hệ bộ phận hỗ trợ (support@ctuet.edu.vn)</a>
        </div>
    </main>
</body>
</html>
