<?php
/**
 * includes/student_header.php - Unified Premium Header for Student Module
 * Standardizes fonts, pre-compiled Tailwind CSS, and meta tags (offline-first).
 */
if (!isset($page_title)) {
    $page_title = 'Smart-Thesis';
}
$stStuCsrfToken = class_exists(\CsrfManager::class) ? \CsrfManager::generateToken() : '';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= htmlE($stStuCsrfToken) ?>">
<title><?= htmlE($page_title) ?> | Smart-Thesis</title>

<script>
    (function () {
        const root = document.documentElement;
        let preference = null;
        try {
            const savedShared = localStorage.getItem('st-theme');
            const savedStudent = localStorage.getItem('student-theme');
            const saved = (savedStudent === 'light' || savedStudent === 'dark')
                ? savedStudent
                : ((savedShared === 'light' || savedShared === 'dark') ? savedShared : null);
            if (saved === 'light' || saved === 'dark') {
                preference = saved;
                if (savedShared !== saved) localStorage.setItem('st-theme', saved);
                if (savedStudent !== saved) localStorage.setItem('student-theme', saved);
            }
        } catch (error) {
            console.warn('Student theme preference could not be read.', error);
        }
        const theme = preference || (
            window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
                ? 'dark'
                : 'light'
        );
        root.dataset.themePreference = preference || '';
        root.classList.toggle('dark', theme === 'dark');
        root.style.colorScheme = theme;

        try {
            const prefersReduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
            const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection || null;
            const saveData = !!(conn && conn.saveData);
            const netType = conn && typeof conn.effectiveType === 'string' ? conn.effectiveType : '';
            const slowNet = netType === '2g' || netType === 'slow-2g' || netType === '3g';
            const cores = Number(navigator.hardwareConcurrency || 0);
            const mem = Number(navigator.deviceMemory || 0);
            const weakHw = cores > 0 && cores <= 4 && mem > 0 && mem <= 4;
            root.classList.toggle('perf-constrained', prefersReduced || saveData || slowNet || weakHw);
        } catch (perfErr) {
            // Keep default motion profile when navigator hints are unavailable
        }
    })();
</script>

<!-- Local Self-Hosted Resources (Zero Mandatory External CDN) -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/fonts.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/fonts.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tailwind-student.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/tailwind-student.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/responsive.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student-theme.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/student-theme.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/compact-ui.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/compact-ui.css') ?>" />
<script>document.documentElement.classList.add('st-compact-scope');</script>
<script src="<?= BASE_URL ?>/assets/js/student-theme.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/student-theme.js') ?>" defer></script>
<script src="<?= BASE_URL ?>/assets/js/student-header.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/student-header.js') ?>" defer></script>

<style>
    :root {
        --apple-blue: #1d4ed8;
        --apple-gray: #f8f9fb;
        --font-sans: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        --font-headline: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
        --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', monospace;
    }

    body {
        font-family: var(--font-sans);
        font-size-adjust: from-font;
        line-height: 1.6;
        background-color: var(--apple-gray);
        color: #0f172a;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    h1, h2, h3, h4, .font-headline, .font-jakarta {
        font-family: var(--font-headline);
        font-size-adjust: from-font;
    }

    /* Institutional Ink & Crisp Slate Card Surface (Design System v3) */
    .bento-card {
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        border-radius: 12px;
        transition: border-color 160ms cubic-bezier(0.22, 1, 0.36, 1), background-color 160ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .bento-card:not([class*="bg-"]) {
        background: #ffffff;
    }

    .bento-card:hover {
        transform: none;
        border-color: #cbd5e1;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .bento-card:not([class*="bg-"]):hover {
        background: #ffffff;
    }

</style>
