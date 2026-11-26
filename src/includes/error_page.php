<?php
declare(strict_types=1);

if (!function_exists('render_error_page')) {
    /**
     * Render a styled, accessible, offline-ready Executive Bento error/guard page.
     *
     * @param int         $httpCode HTTP status code (e.g. 400, 401, 403, 404, 422, 500)
     * @param string      $title    Human-readable error headline
     * @param string      $message  Actionable explanation for the user
     * @param string|null $backUrl  Optional explicit return URL
     */
    function render_error_page(int $httpCode, string $title, string $message, ?string $backUrl = null): never
    {
        if (!headers_sent()) {
            http_response_code($httpCode >= 400 && $httpCode <= 599 ? $httpCode : 400);
            header('Content-Type: text/html; charset=UTF-8');
        }

        $baseUrl = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
        $role = function_exists('currentRole')
            ? (string)(currentRole() ?? '')
            : (string)($_SESSION['role'] ?? '');

        $defaultBack = match ($role) {
            'student' => $baseUrl . '/student/dashboard.php',
            'lecturer' => $baseUrl . '/lecturer/dashboard.php',
            'dean' => $baseUrl . '/dean/dashboard.php',
            'enterprise' => $baseUrl . '/enterprise/dashboard.php',
            'admin', 'secretary', 'it_admin' => $baseUrl . '/admin/dashboard.php',
            default => $baseUrl . '/index.php',
        };

        $resolvedBack = $backUrl !== null && trim($backUrl) !== '' ? trim($backUrl) : $defaultBack;
        if (preg_match('/^\s*(javascript|data|vbscript):/i', $resolvedBack) === 1) {
            $resolvedBack = $defaultBack;
        }

        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeBack = htmlspecialchars($resolvedBack, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $badgeLabel = match (true) {
            $httpCode === 401 => 'Yêu cầu xác thực',
            $httpCode === 403 => 'Không đủ thẩm quyền',
            $httpCode === 404 => 'Không tìm thấy tài nguyên',
            $httpCode === 400 || $httpCode === 422 => 'Thiếu hoặc sai tham số',
            $httpCode >= 500 => 'Gián đoạn dịch vụ',
            default => 'Thông báo hệ thống',
        };

        $iconName = match (true) {
            $httpCode === 401 || $httpCode === 403 => 'lock',
            $httpCode === 404 => 'search_off',
            $httpCode >= 500 => 'cloud_off',
            default => 'info',
        };

        $fontsCss = $baseUrl . '/assets/css/fonts.css';
        $twCss = $baseUrl . '/assets/css/tailwind-compiled.css';
        $themeCss = $baseUrl . '/assets/css/student-theme.css';
        $logoUrl = $baseUrl . '/assets/img/logo.png';
        ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $safeTitle ?> | Smart-Thesis</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars($logoUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <script>
        (function () {
            var root = document.documentElement;
            var pref = null;
            try {
                var a = localStorage.getItem('st-theme');
                var b = localStorage.getItem('student-theme');
                pref = (a === 'dark' || a === 'light') ? a : ((b === 'dark' || b === 'light') ? b : null);
            } catch (e) {}
            var theme = pref || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            root.classList.toggle('dark', theme === 'dark');
            root.style.colorScheme = theme;
        })();
    </script>
    <link rel="stylesheet" href="<?= htmlspecialchars($fontsCss, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($twCss, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($themeCss, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
</head>
<body class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-sans antialiased flex flex-col">
    <a href="#mainContent" class="st-skip-link">
        Chuyển đến nội dung chính
    </a>

    <header class="w-full max-w-3xl mx-auto px-4 pt-6">
        <nav aria-label="Điều hướng nhanh" class="flex items-center justify-between">
            <a href="<?= $safeBack ?>" class="inline-flex items-center gap-2.5 px-3 py-2 min-h-[44px] rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 text-xs font-semibold no-underline shadow-sm hover:border-slate-300 dark:hover:border-slate-700 transition-colors">
                <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="Logo CTUT" class="w-6 h-6 object-contain rounded-md bg-white p-0.5">
                <span>Smart-Thesis</span>
            </a>
            <span class="st-stamp">
                HTTP <?= (int)$httpCode ?>
            </span>
        </nav>
    </header>

    <main id="mainContent" tabindex="-1" class="flex-1 flex items-center justify-center px-4 py-10">
        <section class="w-full max-w-xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-slate-900 dark:bg-slate-800 text-white flex items-center justify-center shrink-0 border border-slate-800 dark:border-slate-700">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true"><?= $iconName ?></span>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-blue-700 dark:text-blue-400 m-0">
                        <?= htmlspecialchars($badgeLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </p>
                    <h1 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline mt-1 mb-0">
                        <?= $safeTitle ?>
                    </h1>
                </div>
            </div>

            <div class="p-4 sm:p-5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm text-slate-700 dark:text-slate-200 leading-relaxed">
                <?= $safeMessage ?>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
                <a href="<?= $safeBack ?>" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-lg bg-blue-700 hover:bg-blue-700 text-white text-xs font-semibold no-underline transition-colors shadow-sm">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">home</span>
                    <span>Quay lại trang chính</span>
                </a>
                <button type="button" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = <?= json_encode($resolvedBack, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>; }" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                    <span>Trang trước</span>
                </button>
            </div>
        </section>
    </main>
</body>
</html>
<?php
        exit;
    }
}
