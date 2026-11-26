<?php
declare(strict_types=1);

require_once 'includes/auth.php';

if (isLoggedIn()) {
    \SmartThesis\Modules\Identity\Presentation\IdentityBridge::redirectBasedOnRole();
}

/**
 * Read-only operational metrics from canonical SCHEMA-CANON-V4 tables.
 * Enforces Anti-Fake-Zero: null when DB is unreachable, exact integer when measured.
 */
$liveStats = [
    'topics' => null,
    'registrations' => null,
    'lecturers' => null,
    'credentials' => null,
];
$dbStatsMeasured = false;

if (isset($conn) && $conn instanceof PDO) {
    try {
        $liveStats['topics'] = (int)$conn->query('SELECT COUNT(*) FROM topics WHERE deleted_at IS NULL')->fetchColumn();
        $liveStats['registrations'] = (int)$conn->query('SELECT COUNT(*) FROM registrations')->fetchColumn();
        $liveStats['lecturers'] = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role = 'lecturer' AND deleted_at IS NULL")->fetchColumn();
        $liveStats['credentials'] = (int)$conn->query("SELECT COUNT(*) FROM academic_credentials WHERE status = 'ACTIVE'")->fetchColumn();
        $dbStatsMeasured = true;
    } catch (Throwable $e) {
        $dbStatsMeasured = false;
    }
}

$statCards = [
    [
        'key' => 'topics',
        'value' => $liveStats['topics'],
        'label' => 'Đề tài học thuật & đồ án',
        'sub' => 'Danh mục đề tài khóa luận, đồ án và thực tập',
    ],
    [
        'key' => 'registrations',
        'value' => $liveStats['registrations'],
        'label' => 'Hồ sơ đăng ký học vụ',
        'sub' => 'Bản ghi phân công và theo dõi tiến độ chính thức',
    ],
    [
        'key' => 'lecturers',
        'value' => $liveStats['lecturers'],
        'label' => 'Giảng viên hướng dẫn & hội đồng',
        'sub' => 'Tham gia phản biện, chấm điểm và ký số biểu mẫu',
    ],
    [
        'key' => 'credentials',
        'value' => $liveStats['credentials'],
        'label' => 'Chứng nhận hậu kiểm hiệu lực',
        'sub' => 'Đã phát hành chuẩn W3C VC 2.0 & chữ ký Ed25519',
    ],
];
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart-Thesis — Quản trị học vụ và xác thực văn bằng CTUT</title>
    <meta name="description" content="Smart-Thesis quản trị đồ án học phần, khóa luận tốt nghiệp, thực tập doanh nghiệp và chứng thực hậu kiểm tại Trường Đại học Kỹ thuật – Công nghệ Cần Thơ (CTUT).">
    <meta name="theme-color" content="#f8f9fb">
    <meta property="og:title" content="Smart-Thesis — Quản trị học vụ CTUT">
    <meta property="og:description" content="Từ đồ án học phần theo lớp tín chỉ đến khóa luận tốt nghiệp, thực tập doanh nghiệp và chứng thực hậu kiểm.">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('student-theme') || localStorage.getItem('st-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = saved === 'dark' || (!saved && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (e) {}

            try {
                var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (reduced || sessionStorage.getItem('st_intro_seen') === '1') {
                    document.documentElement.classList.add('st-skip-intro');
                }
            } catch (e) {
                document.documentElement.classList.add('st-skip-intro');
            }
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
            --bg-subtle-hover: #e8eef6;
            --ink-deep: #0b0e14;
            --ink-card: #151922;
            --ink-raised: #1d2330;
            --ink-border: #262e3d;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --border-hairline: rgba(15, 23, 42, 0.08);
            --accent: #1d4ed8;
            --accent-hover: #1e40af;
            --accent-soft: #eff6ff;
            --accent-border: #bfdbfe;
            --status-success: #15803d;
            --status-success-bg: #f0fdf4;
            --status-success-border: #bbf7d0;
            --shadow-card: 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-elevated: 0 10px 30px rgba(15, 23, 42, 0.07);
            --radius-tag: 6px;
            --radius-control: 8px;
            --radius-card: 12px;
            --radius-panel: 16px;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
        }

        html.dark {
            color-scheme: dark;
            --bg-page: #0f1117;
            --bg-surface: #151922;
            --bg-subtle: #1d2330;
            --bg-subtle-hover: #252d3d;
            --ink-deep: #0b0e14;
            --ink-card: #151922;
            --ink-raised: #1d2330;
            --ink-border: #262e3d;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --border: #262e3d;
            --border-hairline: rgba(241, 245, 249, 0.08);
            --accent: #60a5fa;
            --accent-hover: #3b82f6;
            --accent-soft: rgba(29, 78, 216, 0.18);
            --accent-border: rgba(96, 165, 250, 0.32);
            --status-success: #4ade80;
            --status-success-bg: rgba(21, 128, 61, 0.16);
            --status-success-border: rgba(74, 222, 128, 0.28);
            --shadow-card: none;
            --shadow-elevated: none;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 76px;
        }

        body {
            margin: 0;
            background: var(--bg-page);
            color: var(--text-primary);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4 {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            margin: 0;
        }

        p, ul {
            margin: 0;
            padding: 0;
        }

        ul {
            list-style: none;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button, input {
            font: inherit;
            color: inherit;
        }

        button {
            background: none;
            border: none;
            cursor: pointer;
        }

        img, svg {
            display: block;
            flex-shrink: 0;
        }

        a:focus-visible,
        button:focus-visible,
        input:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .skip-link {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .skip-link:focus,
        .skip-link:focus-visible {
            position: fixed;
            left: 16px;
            top: 14px;
            z-index: 90;
            width: auto;
            height: auto;
            margin: 0;
            clip: auto;
            overflow: visible;
            border-radius: var(--radius-control);
            background: var(--ink-deep);
            color: #f8f9fb;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 500;
            border: 1px solid var(--ink-border);
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }

        .tabular {
            font-variant-numeric: tabular-nums;
        }

        .st-shell {
            width: min(1280px, calc(100% - 48px));
            margin-inline: auto;
        }

        /* Shared Eyebrow & Buttons */
        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.35;
            color: var(--text-secondary);
        }

        .eyebrow-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: var(--accent);
            flex-shrink: 0;
        }

        .eyebrow--pill {
            padding: 5px 12px;
            border-radius: var(--radius-tag);
            border: 1px solid var(--border);
            background: var(--bg-surface);
        }

        .eyebrow--ink {
            color: #94a3b8;
        }

        .eyebrow--ink .eyebrow-dot {
            background: #60a5fa;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            height: 38px;
            padding: 0 14px;
            border-radius: var(--radius-control);
            font-size: 13px;
            font-weight: 500;
            border: 1px solid transparent;
            white-space: nowrap;
            cursor: pointer;
            transition: background-color 150ms var(--ease-out), border-color 150ms var(--ease-out), color 150ms var(--ease-out);
        }

        .btn-lg {
            height: 44px;
            padding: 0 16px;
            font-size: 14px;
        }

        .btn-primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #1e40af;
            border-color: #1e40af;
        }

        html.dark .btn-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        html.dark .btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }

        .btn-secondary {
            background: var(--bg-surface);
            border-color: var(--border);
            color: var(--text-primary);
        }

        .btn-secondary:hover {
            background: var(--bg-subtle);
            border-color: var(--accent-border);
        }

        .btn-ink-light {
            background: #f8f9fb;
            border-color: #f8f9fb;
            color: #0f172a;
        }

        .btn-ink-light:hover {
            background: #ffffff;
        }

        .btn-ink-outline {
            background: rgba(255, 255, 255, 0.04);
            border-color: #262e3d;
            color: #f1f5f9;
        }

        .btn-ink-outline:hover {
            background: rgba(255, 255, 255, 0.09);
            border-color: rgba(148, 163, 184, 0.4);
        }

        .btn-arrow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            will-change: transform;
        }

        /* Text Reveal Primitives */
        .reveal-line-mask {
            display: block;
            overflow: hidden;
            padding-top: 0.14em;
            margin-top: -0.14em;
            padding-bottom: 0.12em;
            margin-bottom: -0.12em;
        }

        .reveal-line-inner {
            display: block;
            transform: translateY(105%);
            opacity: 0;
            will-change: transform, opacity;
        }

        .reveal-line-inner.is-revealed {
            transform: translateY(0%);
            opacity: 1;
            transition:
                transform 780ms var(--ease-out),
                opacity 780ms var(--ease-out);
        }

        .reveal-word {
            display: inline-block;
            transform: translateY(18px);
            opacity: 0;
            will-change: transform, opacity;
        }

        .reveal-word.is-revealed {
            transform: translateY(0);
            opacity: 1;
            transition:
                transform 620ms var(--ease-out),
                opacity 620ms var(--ease-out);
        }

        /* 0) Session-Once PageLoader (000 -> 100) */
        html.st-skip-intro #pageLoader {
            display: none !important;
        }

        .page-loader {
            position: fixed;
            inset: 0;
            z-index: 120;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 28px;
            background: #0b0e14;
            color: #f1f5f9;
            border-bottom: 1px solid #262e3d;
            border-radius: 0 0 var(--radius-panel) var(--radius-panel);
            will-change: transform;
        }

        .loader-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
            text-align: center;
            padding: 0 24px;
            will-change: transform, opacity;
        }

        .loader-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 24px;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: #f8f9fb;
        }

        .loader-brand img {
            width: 36px;
            height: 36px;
            object-fit: contain;
        }

        .loader-org-tag {
            padding: 3px 8px;
            border-radius: var(--radius-tag);
            border: 1px solid #262e3d;
            background: #151922;
            font-size: 12px;
            font-weight: 500;
            color: #60a5fa;
        }

        .loader-tagline {
            max-width: 34ch;
            font-size: 13px;
            color: #94a3b8;
        }

        .loader-progress-block {
            width: min(340px, 76vw);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .loader-track {
            width: 100%;
            height: 2px;
            border-radius: 999px;
            background: rgba(241, 245, 249, 0.12);
            overflow: hidden;
        }

        .loader-fill {
            height: 100%;
            width: 0%;
            background: #3b82f6;
            transition: width 90ms linear;
        }

        .loader-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
        }

        .loader-counter {
            color: #f1f5f9;
            font-weight: 500;
        }

        /* 1) Sticky Header */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 50;
            height: 64px;
            border-bottom: 1px solid var(--border);
            background: color-mix(in srgb, var(--bg-surface) 88%, transparent);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            will-change: transform, opacity;
        }

        .header-row {
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .brand img {
            width: 32px;
            height: 32px;
            object-fit: contain;
        }

        .brand-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: -0.015em;
            color: var(--text-primary);
            white-space: nowrap;
        }

        .brand-badge {
            padding: 2px 7px;
            border-radius: var(--radius-tag);
            background: var(--bg-subtle);
            border: 1px solid var(--border);
            font-size: 11px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .primary-nav {
            display: none;
            align-items: center;
            gap: 16px;
        }

        .nav-link-btn {
            display: inline-flex;
            align-items: center;
            padding: 6px 2px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
            white-space: nowrap;
            transition: color 140ms var(--ease-out);
        }

        .nav-link-btn:hover {
            color: var(--text-primary);
        }

        .nav-link-inner {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            will-change: transform;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .clock-chip {
            display: none;
            align-items: center;
            gap: 8px;
            height: 36px;
            padding: 0 11px;
            border-radius: var(--radius-control);
            border: 1px solid var(--border);
            background: color-mix(in srgb, var(--bg-subtle) 75%, transparent);
            font-size: 12px;
            color: var(--text-secondary);
        }

        .clock-loc {
            color: var(--text-muted);
        }

        .clock-time {
            color: var(--text-primary);
            font-weight: 500;
            min-width: 42px;
        }

        .clock-sep,
        #clockDate {
            display: none;
        }

        @media (min-width: 1380px) {
            .clock-sep,
            #clockDate {
                display: inline;
            }
        }

        .icon-control-btn {
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-control);
            border: 1px solid var(--border);
            background: var(--bg-surface);
            color: var(--text-secondary);
            transition: background-color 140ms var(--ease-out), color 140ms var(--ease-out), border-color 140ms var(--ease-out);
        }

        .icon-control-btn:hover {
            background: var(--bg-subtle);
            color: var(--text-primary);
        }

        .theme-icon-sun,
        html.dark .theme-icon-moon {
            display: none;
        }

        html.dark .theme-icon-sun {
            display: block;
        }

        .menu-trigger-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 36px;
            padding: 0 12px;
            border-radius: var(--radius-control);
            border: 1px solid var(--border);
            background: var(--bg-surface);
            color: var(--text-primary);
            font-size: 12px;
            font-weight: 500;
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out);
        }

        .menu-trigger-btn:hover {
            background: var(--bg-subtle);
        }

        .menu-trigger-label {
            display: none;
        }

        @media (min-width: 640px) {
            .menu-trigger-label {
                display: inline;
            }
        }

        @media (min-width: 900px) {
            .clock-chip {
                display: inline-flex;
            }
        }

        @media (min-width: 1120px) {
            .primary-nav {
                display: flex;
            }
        }

        /* 2) Hero (.hero overflow: hidden required by UX-0) */
        .hero {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            border-bottom: 1px solid var(--border);
            background: var(--bg-page);
        }

        .hero-liquid-layer {
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
        }

        .hero-base-photo {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: grayscale(100%) contrast(0.95);
            opacity: 0.08;
        }

        html.dark .hero-base-photo {
            filter: grayscale(100%) brightness(0.5) contrast(1.1);
            opacity: 0.12;
        }

        .hero-liquid-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0.34;
            pointer-events: none;
        }

        html.dark .hero-liquid-canvas {
            opacity: 0.26;
        }

        .hero-vignette {
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background: linear-gradient(
                to bottom,
                var(--bg-page) 0%,
                transparent 24%,
                transparent 74%,
                var(--bg-page) 100%
            );
        }

        .hero-watermark {
            position: absolute;
            inset-inline: 0;
            bottom: 52px;
            z-index: 1;
            display: flex;
            justify-content: center;
            pointer-events: none;
            user-select: none;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-weight: 600;
            font-size: clamp(4rem, 11vw, 9.5rem);
            line-height: 1;
            letter-spacing: -0.04em;
            color: var(--text-primary);
            opacity: 0;
            white-space: nowrap;
            will-change: transform, opacity;
        }

        .hero-main-grid {
            position: relative;
            z-index: 10;
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
            padding: 44px 0 40px;
            align-items: start;
        }

        .hero-left {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 20px;
            min-width: 0;
        }

        .hero-h1 {
            font-size: clamp(30px, 3.5vw, 44px);
            font-weight: 600;
            line-height: 1.14;
            letter-spacing: -0.025em;
            color: var(--text-primary);
            max-width: 19ch;
        }

        .hero-subhead {
            font-size: 15px;
            line-height: 1.65;
            color: var(--text-secondary);
            max-width: 52ch;
        }

        .hero-stamp-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .gov-stamp {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 9px;
            border-radius: var(--radius-tag);
            border: 1px solid var(--border);
            background: color-mix(in srgb, var(--bg-surface) 88%, transparent);
            font-size: 12px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .gov-stamp-dot {
            width: 5px;
            height: 5px;
            border-radius: 999px;
            background: var(--accent);
        }

        .hero-ctas {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            padding-top: 4px;
        }

        .quiet-portal-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 44px;
            padding: 0 10px;
            border-radius: var(--radius-control);
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
            transition: color 140ms var(--ease-out);
        }

        .quiet-portal-link:hover {
            color: var(--accent);
        }

        .hero-right {
            display: flex;
            flex-direction: column;
            gap: 14px;
            min-width: 0;
        }

        /* Dossier Preview Sheet */
        .dossier-window {
            background: color-mix(in srgb, var(--bg-surface) 95%, transparent);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: var(--radius-panel);
            box-shadow: var(--shadow-elevated);
            overflow: hidden;
        }

        .dossier-topbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px 12px;
            padding: 12px 16px;
            background: var(--bg-subtle);
            border-bottom: 1px solid var(--border);
        }

        .dossier-title-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .dossier-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .dossier-code {
            font-size: 12px;
            color: var(--text-muted);
        }

        .status-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 9px;
            border-radius: var(--radius-tag);
            font-size: 12px;
            font-weight: 500;
            background: var(--status-success-bg);
            color: var(--status-success);
            border: 1px solid var(--status-success-border);
        }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: var(--status-success);
        }

        .dossier-body {
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .lineage-row {
            display: grid;
            grid-template-columns: 90px minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
            padding: 9px 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-surface);
        }

        .lineage-row--capstone {
            background: var(--accent-soft);
            border-color: var(--accent-border);
        }

        .course-stamp {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px 8px;
            border-radius: var(--radius-tag);
            background: var(--bg-subtle);
            border: 1px solid var(--border);
            font-size: 12px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .lineage-row--capstone .course-stamp {
            background: var(--bg-surface);
            color: var(--accent);
            border-color: var(--accent-border);
        }

        .lineage-name {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .lineage-sub {
            display: block;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .lineage-score {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-primary);
            white-space: nowrap;
        }

        .lineage-row--capstone .lineage-score {
            color: var(--accent);
        }

        .dossier-ledger {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            padding: 12px 16px;
            background: var(--bg-subtle);
            border-top: 1px solid var(--border);
        }

        .ledger-cell {
            padding: 8px 11px;
            border-radius: var(--radius-control);
            background: var(--bg-surface);
            border: 1px solid var(--border);
            min-width: 0;
        }

        .ledger-label {
            display: block;
            font-size: 11px;
            color: var(--text-muted);
        }

        .ledger-value {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-primary);
            overflow-wrap: anywhere;
        }

        /* Lumora-style Interactive Pillar Switcher Card */
        .pillar-card {
            display: flex;
            align-items: stretch;
            gap: 10px;
            padding: 8px;
            border-radius: var(--radius-card);
            background: color-mix(in srgb, var(--bg-surface) 92%, transparent);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-card);
            cursor: pointer;
            user-select: none;
        }

        .pillar-card-emblem {
            width: 72px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: var(--radius-control);
            background: var(--ink-deep);
            border: 1px solid var(--ink-border);
            color: #60a5fa;
        }

        .pillar-card-body {
            flex: 1;
            min-width: 0;
            padding: 8px 10px;
            border-radius: var(--radius-control);
            background: var(--bg-subtle);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 8px;
        }

        .pillar-slot {
            position: relative;
            min-height: 44px;
            overflow: hidden;
        }

        .pillar-slide {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            gap: 2px;
            will-change: transform, opacity;
        }

        .pillar-kicker {
            font-size: 11px;
            font-weight: 500;
            color: var(--accent);
        }

        .pillar-title {
            font-size: 13px;
            font-weight: 500;
            line-height: 1.35;
            color: var(--text-primary);
        }

        .pillar-controls {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .pillar-dots {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .pillar-dot {
            height: 4px;
            width: 6px;
            border-radius: 999px;
            background: color-mix(in srgb, var(--text-muted) 35%, transparent);
            transition: width 220ms var(--ease-out), background-color 220ms var(--ease-out);
        }

        .pillar-dot.is-active {
            width: 18px;
            background: var(--accent);
        }

        .pillar-nav-btns {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .pillar-nav-btn {
            width: 26px;
            height: 26px;
            display: grid;
            place-items: center;
            border-radius: var(--radius-tag);
            background: var(--bg-surface);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            transition: color 140ms var(--ease-out), border-color 140ms var(--ease-out);
        }

        .pillar-nav-btn:hover {
            color: var(--text-primary);
            border-color: var(--accent-border);
        }

        /* Hero Bottom Status Bar */
        .hero-status-bar {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-top: 1px solid var(--border);
            padding: 14px 0;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-muted);
        }

        .hero-status-mid {
            display: none;
        }

        @media (min-width: 768px) {
            .hero-status-mid {
                display: inline;
            }
        }

        @media (min-width: 1024px) {
            .hero-main-grid {
                grid-template-columns: minmax(0, 6fr) minmax(0, 6fr);
                gap: 44px;
                padding: 60px 0 52px;
                align-items: center;
            }
        }

        /* 3) About & Authority Boundary Statement */
        .about-section {
            position: relative;
            overflow: hidden;
            background: var(--bg-surface);
            border-bottom: 1px solid var(--border);
            padding: 68px 0;
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 36px;
            align-items: center;
        }

        .about-seal-col {
            position: relative;
            min-height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: flex-start;
            padding: 8px 0;
        }

        .about-bg-globe {
            position: absolute;
            left: -18px;
            top: 50%;
            transform: translateY(-50%);
            width: 240px;
            height: 240px;
            color: var(--text-primary);
            opacity: 0.055;
            pointer-events: none;
        }

        .about-seal-caption {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            max-width: 320px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .about-seal-icon {
            width: 34px;
            height: 34px;
            border-radius: var(--radius-control);
            border: 1px solid var(--border);
            background: var(--bg-subtle);
            color: var(--accent);
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .about-statement-col {
            display: flex;
            flex-direction: column;
            gap: 28px;
        }

        .about-statement {
            font-size: clamp(22px, 2.3vw, 30px);
            font-weight: 500;
            line-height: 1.38;
            letter-spacing: 0;
            word-spacing: 0.04em;
            color: var(--text-primary);
        }

        .about-statement-muted {
            color: var(--text-muted);
        }

        .about-footer-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        .authority-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .authority-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: var(--radius-tag);
            background: var(--bg-subtle);
            border: 1px solid var(--border);
            font-size: 12px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        @media (min-width: 1024px) {
            .about-grid {
                grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
                gap: 48px;
            }

            .about-seal-col {
                min-height: 260px;
            }

            .about-bg-globe {
                width: 300px;
                height: 300px;
            }
        }

        /* 4) 4-Stage Lineage Rhythm Band */
        .rhythm-section {
            background: var(--bg-page);
            padding: 36px 0 20px;
        }

        .rhythm-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .rhythm-tile {
            min-height: 108px;
            padding: 20px;
            border-radius: var(--radius-panel);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 8px;
            border: 1px solid transparent;
            will-change: transform;
        }

        .rhythm-tile--subtle {
            background: var(--bg-surface);
            border-color: var(--border);
            color: var(--text-primary);
        }

        .rhythm-tile--accent {
            background: #1d4ed8;
            border-color: #1e40af;
            color: #ffffff;
        }

        .rhythm-tile--ink {
            background: var(--ink-deep);
            border-color: var(--ink-border);
            color: #f8f9fb;
            align-items: center;
            justify-content: center;
        }

        .rhythm-tile--ghost {
            background: var(--bg-subtle);
            border-color: var(--border);
            color: var(--text-secondary);
        }

        .rhythm-step {
            font-size: 12px;
            opacity: 0.72;
        }

        .rhythm-label {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 20px;
            font-weight: 600;
            letter-spacing: -0.015em;
        }

        @media (min-width: 640px) {
            .rhythm-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .rhythm-grid {
                grid-template-columns: 1.25fr 1.35fr 0.7fr 1.25fr;
                gap: 14px;
            }

            .rhythm-tile {
                min-height: 132px;
            }
        }

        /* 5) Core Subsystems (4 Institutional Ink Cards) */
        .modules-section {
            background: var(--bg-page);
            padding: 44px 0 72px;
            border-bottom: 1px solid var(--border);
        }

        .section-center-head {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 12px;
            margin-bottom: 36px;
        }

        .section-h2 {
            font-size: clamp(26px, 2.8vw, 36px);
            font-weight: 600;
            line-height: 1.15;
            letter-spacing: -0.02em;
            color: var(--text-primary);
        }

        .section-lead {
            max-width: 56ch;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .subsystem-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .subsystem-link {
            display: block;
            border-radius: var(--radius-panel);
        }

        .subsystem-card {
            position: relative;
            min-height: 310px;
            padding: 24px;
            border-radius: var(--radius-panel);
            background: #0b0e14;
            border: 1px solid #262e3d;
            color: #f1f5f9;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            will-change: transform, border-color;
        }

        html.dark .subsystem-card {
            background: #151922;
        }

        .subsystem-top {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            color: #94a3b8;
        }

        .subsystem-badge {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: var(--radius-control);
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #f8f9fb;
            will-change: transform;
        }

        .subsystem-watermark {
            position: absolute;
            right: 24px;
            top: 50%;
            transform: translateY(-56%);
            pointer-events: none;
            color: rgba(96, 165, 250, 0.11);
        }

        .subsystem-bottom {
            position: relative;
            z-index: 2;
            padding-top: 56px;
        }

        .subsystem-title {
            font-size: 22px;
            font-weight: 600;
            letter-spacing: -0.015em;
            color: #f8f9fb;
            margin-bottom: 8px;
        }

        .subsystem-desc {
            max-width: 44ch;
            font-size: 13px;
            line-height: 1.6;
            color: #94a3b8;
            margin-bottom: 16px;
        }

        .subsystem-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .subsystem-tag {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: var(--radius-tag);
            border: 1px solid rgba(241, 245, 249, 0.16);
            background: rgba(255, 255, 255, 0.03);
            font-size: 12px;
            color: #e2e8f0;
        }

        @media (min-width: 768px) {
            .subsystem-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 20px;
            }

            .subsystem-card {
                min-height: 330px;
                padding: 28px;
            }
        }

        /* 6) Role Portals (Lumora Hover-Fill Service Rows) */
        .roles-section {
            background: var(--bg-surface);
            padding: 72px 0;
            border-bottom: 1px solid var(--border);
        }

        .roles-head {
            max-width: 44rem;
            margin-bottom: 32px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }

        .role-list-item + .role-list-item {
            border-top: 1px solid var(--border);
        }

        .role-row-link {
            display: block;
            border-radius: var(--radius-card);
            margin-block: 4px;
        }

        .role-row {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px 18px;
            border-radius: var(--radius-card);
            background: transparent;
            will-change: background-color, padding;
        }

        .role-idx {
            width: 34px;
            flex-shrink: 0;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-muted);
        }

        .role-title-wrap {
            flex: 1;
            min-width: 0;
        }

        .role-title {
            font-size: clamp(18px, 2vw, 24px);
            font-weight: 600;
            letter-spacing: -0.015em;
            color: var(--text-primary);
        }

        .role-mobile-sub {
            display: block;
            margin-top: 4px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .role-desc {
            display: none;
            max-width: 340px;
            font-size: 13px;
            line-height: 1.55;
            color: var(--text-secondary);
        }

        .role-badge {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: var(--radius-control);
            background: var(--ink-deep);
            border: 1px solid var(--ink-border);
            color: #f8f9fb;
            will-change: transform;
        }

        html.dark .role-badge {
            background: var(--accent-soft);
            border-color: var(--accent-border);
            color: #93c5fd;
        }

        @media (min-width: 960px) {
            .role-row {
                gap: 24px;
                padding: 24px 20px;
            }

            .role-mobile-sub {
                display: none;
            }

            .role-desc {
                display: block;
            }
        }

        /* 7) Live Stats Panel & Post-Fact Verification */
        .trust-section {
            background: var(--bg-page);
            padding: 72px 0;
        }

        .stats-panel {
            border-radius: var(--radius-panel);
            background: #0b0e14;
            border: 1px solid #262e3d;
            padding: 36px 24px;
            color: #f1f5f9;
            margin-bottom: 28px;
            will-change: transform, opacity;
        }

        html.dark .stats-panel {
            background: #151922;
        }

        .stats-head-row {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
        }

        .stats-h2 {
            margin-top: 10px;
            max-width: 24ch;
            font-size: clamp(22px, 2.4vw, 30px);
            font-weight: 600;
            letter-spacing: -0.015em;
            color: #f8f9fb;
        }

        .stats-provenance-note {
            font-size: 12px;
            color: #94a3b8;
            padding: 5px 10px;
            border-radius: var(--radius-tag);
            border: 1px solid #262e3d;
            background: rgba(255, 255, 255, 0.03);
        }

        .stats-grid {
            margin-top: 36px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .stat-item {
            padding-top: 16px;
            border-top: 1px solid rgba(241, 245, 249, 0.1);
        }

        .stat-number {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(32px, 3.8vw, 48px);
            font-weight: 600;
            line-height: 1;
            letter-spacing: -0.025em;
            color: #f8f9fb;
            font-variant-numeric: tabular-nums;
        }

        .stat-number--text {
            font-size: 18px;
            color: #94a3b8;
            line-height: 1.4;
        }

        .stat-label {
            margin-top: 10px;
            font-size: 14px;
            font-weight: 500;
            color: #e2e8f0;
        }

        .stat-sub {
            margin-top: 4px;
            font-size: 12px;
            color: #64748b;
        }

        .trust-split {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .surface-card {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-panel);
            padding: 24px;
            box-shadow: var(--shadow-card);
        }

        .surface-card h3 {
            font-size: 20px;
            font-weight: 600;
            letter-spacing: -0.015em;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .verify-form {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 16px;
        }

        .verify-input {
            flex: 1 1 220px;
            min-width: 0;
            height: 42px;
            padding: 0 12px;
            border-radius: var(--radius-control);
            border: 1px solid var(--border);
            background: var(--bg-page);
            color: var(--text-primary);
            font-size: 13px;
        }

        .verify-input::placeholder {
            color: var(--text-muted);
        }

        .verify-links-row {
            margin-top: 14px;
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            font-size: 13px;
        }

        .accent-inline-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
            color: var(--accent);
        }

        .accent-inline-link:hover {
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .trust-layers {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 14px;
        }

        .trust-layer-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px;
            border-radius: var(--radius-control);
            border: 1px solid var(--border);
            background: var(--bg-page);
            font-size: 13px;
            color: var(--text-primary);
        }

        .trust-layer-stamp {
            padding: 2px 7px;
            border-radius: var(--radius-tag);
            background: var(--accent-soft);
            border: 1px solid var(--accent-border);
            color: var(--accent);
            font-size: 11px;
            font-weight: 500;
            white-space: nowrap;
        }

        @media (min-width: 768px) {
            .stats-panel {
                padding: 44px 40px;
            }
        }

        @media (min-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }

            .trust-split {
                grid-template-columns: 1.1fr 0.9fr;
            }
        }

        /* 8) Institutional Ink Footer */
        .site-footer {
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-panel) var(--radius-panel) 0 0;
            background: #0b0e14;
            border-top: 1px solid #262e3d;
            color: #f1f5f9;
        }

        .footer-inner {
            position: relative;
            z-index: 2;
            padding: 60px 0 32px;
        }

        .footer-cta-bar {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 44px;
            border-bottom: 1px solid rgba(241, 245, 249, 0.1);
        }

        .footer-cta-h2 {
            max-width: 20ch;
            font-size: clamp(26px, 3vw, 38px);
            font-weight: 600;
            line-height: 1.12;
            letter-spacing: -0.02em;
            color: #f8f9fb;
        }

        .footer-cta-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .footer-cols {
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
            padding: 40px 0;
        }

        .footer-brand-col {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .footer-brand-head {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 17px;
            font-weight: 600;
            color: #f8f9fb;
        }

        .footer-brand-head img {
            width: 30px;
            height: 30px;
            object-fit: contain;
        }

        .footer-tagline {
            max-width: 34ch;
            font-size: 13px;
            line-height: 1.6;
            color: #94a3b8;
        }

        .footer-col-title {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 12px;
        }

        .footer-link-list {
            display: flex;
            flex-direction: column;
            gap: 9px;
            font-size: 13px;
        }

        .footer-anim-link {
            display: inline-flex;
            width: fit-content;
            color: #cbd5e1;
        }

        .footer-anim-link-inner {
            display: inline-block;
            will-change: transform, opacity;
        }

        .footer-legal-bar {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding-top: 24px;
            border-top: 1px solid rgba(241, 245, 249, 0.1);
            font-size: 12px;
            color: #64748b;
        }

        .footer-watermark {
            position: absolute;
            inset-inline: 0;
            bottom: -18px;
            z-index: 0;
            display: flex;
            justify-content: center;
            pointer-events: none;
            user-select: none;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-weight: 700;
            font-size: clamp(4rem, 12vw, 10rem);
            line-height: 1;
            letter-spacing: -0.04em;
            color: rgba(255, 255, 255, 0.035);
            white-space: nowrap;
        }

        @media (min-width: 640px) {
            .footer-cols {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .footer-legal-bar {
                flex-direction: row;
                align-items: center;
            }
        }

        @media (min-width: 1024px) {
            .footer-cta-bar {
                flex-direction: row;
                align-items: flex-end;
                justify-content: space-between;
            }

            .footer-cols {
                grid-template-columns: 1.4fr 1fr 1fr 1fr;
            }
        }

        /* 9) Full-Screen NavOverlay (Mounted on Open) */
        .nav-overlay {
            position: fixed;
            inset: 0;
            z-index: 115;
            display: flex;
            flex-direction: column;
            background: #0b0e14;
            color: #f1f5f9;
            opacity: 0;
            overflow-y: auto;
            will-change: opacity;
        }

        .nav-overlay-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
            border-bottom: 1px solid rgba(241, 245, 249, 0.1);
        }

        .nav-overlay-close {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 36px;
            padding: 0 12px;
            border-radius: var(--radius-control);
            border: 1px solid #262e3d;
            background: #151922;
            color: #cbd5e1;
            font-size: 12px;
            font-weight: 500;
            transition: border-color 150ms var(--ease-out), color 150ms var(--ease-out);
        }

        .nav-overlay-close:hover {
            border-color: #60a5fa;
            color: #ffffff;
        }

        .nav-overlay-body {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
            align-content: center;
            padding: 32px 0;
        }

        .nav-overlay-list {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .nav-overlay-item {
            width: 100%;
            display: flex;
            align-items: baseline;
            gap: 14px;
            padding: 8px 0;
            text-align: left;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(24px, 3.2vw, 38px);
            font-weight: 600;
            letter-spacing: -0.02em;
            transform: translateY(14px);
            opacity: 0;
            transition: transform 420ms var(--ease-out), opacity 420ms var(--ease-out);
        }

        .nav-overlay-item.is-entered {
            transform: translateY(0);
            opacity: 1;
        }

        .nav-overlay-idx {
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            transition: color 180ms var(--ease-out);
        }

        .nav-overlay-lbl {
            color: #cbd5e1;
            transition: color 180ms var(--ease-out);
        }

        .nav-overlay-item:hover .nav-overlay-idx {
            color: #60a5fa;
        }

        .nav-overlay-item:hover .nav-overlay-lbl {
            color: #ffffff;
        }

        .nav-overlay-portals {
            display: flex;
            flex-direction: column;
            gap: 10px;
            justify-content: center;
        }

        .nav-overlay-portal-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-radius: var(--radius-card);
            border: 1px solid #262e3d;
            background: #151922;
            transition: border-color 150ms var(--ease-out), background-color 150ms var(--ease-out);
        }

        .nav-overlay-portal-card:hover {
            border-color: rgba(96, 165, 250, 0.45);
            background: #1d2330;
        }

        .nav-overlay-portal-card strong {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #f8f9fb;
        }

        .nav-overlay-portal-card span {
            display: block;
            font-size: 12px;
            color: #94a3b8;
            margin-top: 2px;
        }

        .nav-overlay-bottom {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 0;
            border-top: 1px solid rgba(241, 245, 249, 0.1);
            font-size: 12px;
            color: #64748b;
        }

        @media (min-width: 960px) {
            .nav-overlay-body {
                grid-template-columns: 1.2fr 0.8fr;
                gap: 48px;
            }
        }

        /* 10) Quick Verify Modal (Mounted on Open) */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 110;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding: 16px;
            background: rgba(11, 14, 20, 0.52);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            opacity: 0;
            will-change: opacity;
        }

        .modal-panel {
            position: relative;
            width: 100%;
            max-width: 500px;
            border-radius: var(--radius-panel);
            background: var(--bg-surface);
            border: 1px solid var(--border);
            color: var(--text-primary);
            padding: 24px;
            box-shadow: 0 24px 48px rgba(11, 14, 20, 0.28);
            opacity: 0;
            transform: translateY(24px);
            will-change: transform, opacity;
        }

        .modal-close-btn {
            position: absolute;
            right: 16px;
            top: 16px;
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: var(--radius-control);
            background: var(--bg-subtle);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            transition: background-color 140ms var(--ease-out), color 140ms var(--ease-out);
        }

        .modal-close-btn:hover {
            background: var(--bg-subtle-hover);
            color: var(--text-primary);
        }

        .modal-title {
            margin-top: 6px;
            font-size: 22px;
            font-weight: 600;
            letter-spacing: -0.015em;
            padding-right: 36px;
        }

        .modal-desc {
            margin-top: 6px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .modal-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-top: 18px;
        }

        .modal-field-label {
            font-size: 12px;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .modal-input {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border-radius: var(--radius-control);
            border: 1px solid var(--border);
            background: var(--bg-page);
            color: var(--text-primary);
            font-size: 13px;
        }

        .modal-shortcuts {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .modal-shortcut-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 13px;
            border-radius: var(--radius-control);
            border: 1px solid var(--border);
            background: var(--bg-subtle);
            font-size: 13px;
            font-weight: 500;
            color: var(--text-primary);
            transition: border-color 140ms var(--ease-out), background-color 140ms var(--ease-out);
        }

        .modal-shortcut-link:hover {
            border-color: var(--accent-border);
            background: var(--bg-surface);
        }

        @media (min-width: 640px) {
            .modal-backdrop {
                align-items: center;
            }

            .modal-panel {
                padding: 28px;
            }
        }

        @media (max-width: 767.98px) {
            .st-shell {
                width: calc(100% - 32px);
            }

            .brand-badge,
            .header-login-btn {
                display: none;
            }

            .lineage-row {
                grid-template-columns: 82px minmax(0, 1fr);
            }

            .lineage-score {
                grid-column: 2;
            }

            .dossier-ledger,
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>

<body id="top">
    <a href="#main" class="skip-link">Chuyển đến nội dung chính</a>

    <!-- 0) Session-Once PageLoader -->
    <div id="pageLoader" class="page-loader" aria-live="polite">
        <div id="loaderCenter" class="loader-center">
            <div class="loader-brand">
                <img src="assets/img/logo.png" alt="Logo CTUT">
                <span>Smart-Thesis</span>
                <span class="loader-org-tag mono">CTUT</span>
            </div>
            <p class="loader-tagline">Quản trị học vụ chuẩn xác, chứng thực hậu kiểm minh bạch.</p>
            <div class="loader-progress-block">
                <div class="loader-track">
                    <div id="loaderFill" class="loader-fill"></div>
                </div>
                <div class="loader-meta">
                    <span>Khởi tạo không gian học vụ</span>
                    <span id="loaderCounter" class="loader-counter mono">000</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 1) Sticky Header -->
    <header id="siteHeader" class="site-header">
        <div class="st-shell header-row">
            <a class="brand" href="index.php" aria-label="Smart-Thesis trang chủ">
                <img src="assets/img/logo.png" alt="Logo CTUT">
                <span class="brand-title">Smart-Thesis</span>
                <span class="brand-badge mono">CTUT</span>
            </a>

            <nav class="primary-nav" aria-label="Điều hướng chính">
                <a href="#about" class="nav-link-btn" data-scroll-to="about"><span class="nav-link-inner" data-nav-lift>Nguyên tắc</span></a>
                <a href="#lineage" class="nav-link-btn" data-scroll-to="lineage"><span class="nav-link-inner" data-nav-lift>Chuỗi liên thông</span></a>
                <a href="#modules" class="nav-link-btn" data-scroll-to="modules"><span class="nav-link-inner" data-nav-lift>Phân hệ</span></a>
                <a href="#roles" class="nav-link-btn" data-scroll-to="roles"><span class="nav-link-inner" data-nav-lift>Cổng vai trò</span></a>
                <a href="#trust" class="nav-link-btn" data-scroll-to="trust"><span class="nav-link-inner" data-nav-lift>Hậu kiểm số</span></a>
                <button type="button" class="nav-link-btn" data-open-verify><span class="nav-link-inner" data-nav-lift>Tra cứu chứng nhận</span></button>
            </nav>

            <div class="header-actions">
                <div class="clock-chip" aria-label="Giờ địa phương Cần Thơ">
                    <span class="clock-loc">Cần Thơ</span>
                    <span id="clockTime" class="clock-time mono">08:00</span>
                    <span class="clock-sep" aria-hidden="true">•</span>
                    <span id="clockDate" class="mono"><?= date('d/m/Y') ?></span>
                </div>

                <button type="button" id="themeToggle" class="icon-control-btn" aria-label="Đổi chế độ giao diện" title="Đổi chế độ Sáng / Tối">
                    <svg class="theme-icon-moon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                    <svg class="theme-icon-sun" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4.5"/>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                    </svg>
                </button>

                <a class="btn btn-primary header-login-btn" href="login.php" data-btn-spring="right">
                    <span>Đăng nhập</span>
                    <span class="btn-arrow" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </span>
                </a>

                <button type="button" id="openMenuBtn" class="menu-trigger-btn" aria-label="Mở bảng điều hướng" aria-haspopup="dialog" aria-expanded="false">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span class="menu-trigger-label">Menu</span>
                </button>
            </div>
        </div>
    </header>

    <main id="main">
        <!-- 2) Hero Section -->
        <section id="home" class="hero">
            <div id="heroLiquidLayer" class="hero-liquid-layer" aria-hidden="true">
                <img src="assets/img/background.jpg" alt="" class="hero-base-photo" fetchpriority="high">
                <canvas id="heroLiquidCanvas" class="hero-liquid-canvas"></canvas>
            </div>
            <div class="hero-vignette" aria-hidden="true"></div>
            <div id="heroWatermark" class="hero-watermark" aria-hidden="true">SMART-THESIS</div>

            <div class="st-shell hero-main-grid">
                <div class="hero-left">
                    <div data-hero-reveal data-from-y="10" data-delay="120">
                        <span class="eyebrow">
                            <span class="eyebrow-dot" aria-hidden="true"></span>
                            <span>Trường Đại học Kỹ thuật – Công nghệ Cần Thơ (CTUT)</span>
                        </span>
                    </div>

                    <h1 class="hero-h1" aria-label="Quản trị đồ án tín chỉ, khóa luận tốt nghiệp và chứng thực hậu kiểm">
                        <span class="reveal-line-mask" aria-hidden="true"><span class="reveal-line-inner" data-hero-line="0">Quản trị đồ án tín chỉ,</span></span>
                        <span class="reveal-line-mask" aria-hidden="true"><span class="reveal-line-inner" data-hero-line="1">khóa luận tốt nghiệp</span></span>
                        <span class="reveal-line-mask" aria-hidden="true"><span class="reveal-line-inner" data-hero-line="2">và chứng thực hậu kiểm</span></span>
                    </h1>

                    <p class="hero-subhead" data-hero-reveal data-from-y="12" data-delay="360">
                        Kết nối xuyên suốt từ lớp học phần đồ án theo nhóm đến hội đồng bảo vệ khóa luận, thực tập doanh nghiệp B2B và hồ sơ xác thực mật mã độc lập sau khi hoàn tất.
                    </p>

                    <div class="hero-stamp-row" data-hero-reveal data-from-y="12" data-delay="460">
                        <span class="gov-stamp mono"><span class="gov-stamp-dot" aria-hidden="true"></span>QĐ 369/QĐ-ĐHKTCN</span>
                        <span class="gov-stamp mono"><span class="gov-stamp-dot" aria-hidden="true"></span>SCHEMA-CANON-V4</span>
                        <span class="gov-stamp mono"><span class="gov-stamp-dot" aria-hidden="true"></span>RFC 3161 + W3C VC 2.0</span>
                    </div>

                    <div class="hero-ctas" data-hero-reveal data-from-y="14" data-delay="560">
                        <a class="btn btn-lg btn-primary" href="login.php" data-btn-spring="right">
                            <span>Đăng nhập cổng học vụ</span>
                            <span class="btn-arrow" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </span>
                        </a>
                        <button type="button" class="btn btn-lg btn-secondary" data-open-verify data-btn-spring="up-right">
                            <span>Tra cứu chứng nhận</span>
                            <span class="btn-arrow" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                            </span>
                        </button>
                        <a class="quiet-portal-link" href="enterprise_login.php">
                            <span>Cổng doanh nghiệp</span>
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </div>
                </div>

                <div class="hero-right">
                    <aside class="dossier-window" data-hero-reveal data-from-y="18" data-from-scale="0.985" data-delay="280" aria-label="Xem trước chuỗi hồ sơ học vụ liên thông và chứng thực hậu kiểm CTUT">
                        <div class="dossier-topbar">
                            <div class="dossier-title-group">
                                <span class="dossier-title">Hồ sơ học vụ liên thông &amp; chứng thực hậu kiểm</span>
                                <span class="dossier-code mono">CTUT · KTPM</span>
                            </div>
                            <span class="status-chip">
                                <span class="status-dot" aria-hidden="true"></span>
                                <span>Hợp lệ hậu kiểm</span>
                            </span>
                        </div>

                        <div class="dossier-body">
                            <div class="lineage-row">
                                <span class="course-stamp mono">KTPM3101</span>
                                <div>
                                    <span class="lineage-name">Đồ án cơ sở ngành</span>
                                    <span class="lineage-sub">Nhóm học phần tín chỉ · Dấu thời gian RFC 3161</span>
                                </div>
                                <span class="lineage-score mono">Đạt</span>
                            </div>

                            <div class="lineage-row">
                                <span class="course-stamp mono">KTPM3202</span>
                                <div>
                                    <span class="lineage-name">Đồ án chuyên ngành</span>
                                    <span class="lineage-sub">Kế thừa đề tài liên kỳ · Biểu mẫu đánh giá CTUT</span>
                                </div>
                                <span class="lineage-score mono">Đạt</span>
                            </div>

                            <div class="lineage-row">
                                <span class="course-stamp mono">KTPM3303</span>
                                <div>
                                    <span class="lineage-name">Đồ án thực tế &amp; thực tập doanh nghiệp</span>
                                    <span class="lineage-sub">Giấy giới thiệu QR · Đánh giá B2B BM26A</span>
                                </div>
                                <span class="lineage-score mono">Đạt</span>
                            </div>

                            <div class="lineage-row lineage-row--capstone">
                                <span class="course-stamp mono">KLTN</span>
                                <div>
                                    <span class="lineage-name">Khóa luận Tốt nghiệp</span>
                                    <span class="lineage-sub">Bảo vệ hội đồng · Quy chuẩn điểm QĐ 369 CTUT</span>
                                </div>
                                <span class="lineage-score mono">9.30/10</span>
                            </div>
                        </div>

                        <div class="dossier-ledger">
                            <div class="ledger-cell">
                                <span class="ledger-label">Biên bản hội đồng</span>
                                <span class="ledger-value mono">BM25 Hội đồng đã ký</span>
                            </div>
                            <div class="ledger-cell">
                                <span class="ledger-label">Dấu thời gian &amp; neo chuỗi</span>
                                <span class="ledger-value mono">RFC 3161 FreeTSA · Sepolia</span>
                            </div>
                        </div>
                    </aside>

                    <!-- Interactive 3-Pillar Carousel Card -->
                    <div id="pillarCard" class="pillar-card" data-hero-reveal data-from-y="14" data-delay="420" role="region" aria-label="Ba nguyên tắc kiến trúc Smart-Thesis">
                        <div class="pillar-card-emblem" aria-hidden="true">
                            <svg viewBox="0 0 48 48" width="26" height="26" fill="currentColor">
                                <path d="M24 4L40 12v11c0 10.4-6.8 19.8-16 22-9.2-2.2-16-11.6-16-22V12L24 4zm0 6.4L13 15.9v7.1c0 7.4 4.7 14.3 11 16.3 6.3-2 11-8.9 11-16.3v-7.1L24 10.4z"/>
                            </svg>
                        </div>
                        <div class="pillar-card-body">
                            <div id="pillarSlot" class="pillar-slot" aria-live="polite">
                                <div class="pillar-slide">
                                    <span class="pillar-kicker mono">01 · Academic Core · Chính thức</span>
                                    <span class="pillar-title">Quyết định học vụ và bảng điểm thuộc thẩm quyền Khoa &amp; Nhà trường.</span>
                                </div>
                            </div>
                            <div class="pillar-controls">
                                <div class="pillar-dots" aria-hidden="true">
                                    <span class="pillar-dot is-active"></span>
                                    <span class="pillar-dot"></span>
                                    <span class="pillar-dot"></span>
                                </div>
                                <div class="pillar-nav-btns">
                                    <button type="button" id="pillarPrev" class="pillar-nav-btn" aria-label="Nguyên tắc trước">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="transform:rotate(180deg)"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </button>
                                    <button type="button" id="pillarNext" class="pillar-nav-btn" aria-label="Nguyên tắc tiếp theo">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="st-shell">
                <div id="heroStatusBar" class="hero-status-bar">
                    <span>Quyết định học vụ chính thức · AI chỉ hỗ trợ tham khảo</span>
                    <span class="hero-status-mid mono">Zero-PII On-Chain · RBAC Server-Side</span>
                    <a href="#about" data-scroll-to="about" style="display:inline-flex;align-items:center;gap:6px;">
                        <span>Cuộn để xem chi tiết</span>
                        <span aria-hidden="true">↓</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- 3) About & Governance Boundary Statement -->
        <section id="about" class="about-section">
            <div class="st-shell about-grid">
                <div class="about-seal-col">
                    <svg class="about-bg-globe" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9.25"/>
                        <path d="M12 2.75c2.6 2.3 4 5.8 4 9.25s-1.4 6.95-4 9.25c-2.6-2.3-4-5.8-4-9.25s1.4-6.95 4-9.25zM2.75 12h18.5"/>
                    </svg>

                    <div data-scroll-reveal data-from-y="10">
                        <span class="eyebrow">
                            <span class="eyebrow-dot" aria-hidden="true"></span>
                            <span>Nguyên tắc kiến trúc &amp; thẩm quyền</span>
                        </span>
                    </div>

                    <div class="about-seal-caption" data-scroll-reveal data-from-y="12">
                        <span class="about-seal-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3l8 4v5c0 5.25-3.4 9.75-8 11-4.6-1.25-8-5.75-8-11V7l8-4z"/>
                            </svg>
                        </span>
                        <span>Tách biệt rạch ròi giữa hồ sơ cá nhân tự khai báo, dữ liệu học vụ chính thức của Khoa và bằng chứng mật mã hậu kiểm.</span>
                    </div>
                </div>

                <div class="about-statement-col">
                    <h2 class="about-statement" data-word-reveal>
                        <span data-word-seg="primary">Smart-Thesis hợp nhất quản trị học vụ từ đồ án học phần đến khóa luận tốt nghiệp, </span><span class="about-statement-muted" data-word-seg="muted">kết hợp gợi ý đề tài ngữ nghĩa có ẩn danh dữ liệu cá nhân và cơ chế kiểm chứng văn bằng độc lập sau khi chốt điểm.</span>
                    </h2>

                    <div class="about-footer-bar" data-scroll-reveal data-from-y="12" data-delay="160">
                        <div class="authority-pills">
                            <span class="authority-pill mono">Academic Core: Authoritative</span>
                            <span class="authority-pill mono">AI: Advisory Only</span>
                            <span class="authority-pill mono">Trust: Post-Fact</span>
                        </div>

                        <a class="btn btn-secondary" href="verify-e-profile.php" data-btn-spring="right">
                            <span>Kiểm chứng Merkle độc lập</span>
                            <span class="btn-arrow" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4) 4-Stage Lineage Rhythm Band -->
        <section id="lineage" class="rhythm-section" aria-label="Chuỗi liên thông học vụ">
            <ul class="st-shell rhythm-grid">
                <li data-scroll-reveal data-from-y="22" data-delay="0">
                    <div class="rhythm-tile rhythm-tile--subtle" data-tile-hover>
                        <span class="rhythm-step mono">01 · Lớp tín chỉ</span>
                        <span class="rhythm-label">Đồ án học phần</span>
                    </div>
                </li>
                <li data-scroll-reveal data-from-y="22" data-delay="100">
                    <div class="rhythm-tile rhythm-tile--accent" data-tile-hover>
                        <span class="rhythm-step mono">02 · Hội đồng QĐ 369</span>
                        <span class="rhythm-label">Khóa luận &amp; Thực tập</span>
                    </div>
                </li>
                <li data-scroll-reveal data-from-y="22" data-delay="200">
                    <div class="rhythm-tile rhythm-tile--ink" data-tile-hover aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </div>
                </li>
                <li data-scroll-reveal data-from-y="22" data-delay="300">
                    <div class="rhythm-tile rhythm-tile--ghost" data-tile-hover>
                        <span class="rhythm-step mono">03 · W3C VC 2.0 · Sepolia</span>
                        <span class="rhythm-label">Hậu kiểm mật mã</span>
                    </div>
                </li>
            </ul>
        </section>

        <!-- 5) Core Subsystems (4 Dark Ink Cards) -->
        <section id="modules" class="modules-section">
            <div class="st-shell">
                <div class="section-center-head">
                    <div data-scroll-reveal data-from-y="10">
                        <span class="eyebrow eyebrow--pill">
                            <span class="eyebrow-dot" aria-hidden="true"></span>
                            <span>Phân hệ trọng tâm</span>
                        </span>
                    </div>
                    <h2 class="section-h2" data-line-reveal data-line-delay="80">Bốn trụ cột trên một sổ cái học vụ</h2>
                    <p class="section-lead">Mỗi phân hệ vận hành theo điều kiện tiên quyết được kiểm tra tại máy chủ, giữ nguyên tính toàn vẹn cho dữ liệu học tập và văn bằng.</p>
                </div>

                <ul class="subsystem-grid">
                    <li data-scroll-reveal data-from-y="32" data-delay="0">
                        <a href="login.php" class="subsystem-link" data-subsystem-card>
                            <article class="subsystem-card">
                                <div class="subsystem-top">
                                    <span class="mono">ACADEMIC CORE — QĐ 369</span>
                                    <span class="subsystem-badge" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                    </span>
                                </div>
                                <div class="subsystem-watermark" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="84" height="84" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                </div>
                                <div class="subsystem-bottom">
                                    <h3 class="subsystem-title">Đồ án học phần &amp; Khóa luận</h3>
                                    <p class="subsystem-desc">Quản lý đợt học vụ, lớp đồ án tín chỉ, lập nhóm sinh viên, kế thừa đề tài liên kỳ và chấm điểm hội đồng theo quy chuẩn điểm của trường.</p>
                                    <div class="subsystem-tags">
                                        <span class="subsystem-tag mono">Lớp tín chỉ</span>
                                        <span class="subsystem-tag mono">Định mức GV</span>
                                        <span class="subsystem-tag mono">BM11–BM32</span>
                                    </div>
                                </div>
                            </article>
                        </a>
                    </li>

                    <li data-scroll-reveal data-from-y="32" data-delay="80">
                        <a href="enterprise_login.php" class="subsystem-link" data-subsystem-card>
                            <article class="subsystem-card">
                                <div class="subsystem-top">
                                    <span class="mono">ENTERPRISE B2B — QR VERIFY</span>
                                    <span class="subsystem-badge" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                    </span>
                                </div>
                                <div class="subsystem-watermark" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="84" height="84" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h7v7h-7z"/></svg>
                                </div>
                                <div class="subsystem-bottom">
                                    <h3 class="subsystem-title">Thực tập doanh nghiệp B2B</h3>
                                    <p class="subsystem-desc">Phát hành giấy giới thiệu kèm mã xác thực một chiều, hỗ trợ doanh nghiệp tiếp nhận trực tiếp, theo dõi nhật ký và gửi phiếu đánh giá BM26A.</p>
                                    <div class="subsystem-tags">
                                        <span class="subsystem-tag mono">Giấy giới thiệu QR</span>
                                        <span class="subsystem-tag mono">Nhật ký thực tập</span>
                                        <span class="subsystem-tag mono">BM26A</span>
                                    </div>
                                </div>
                            </article>
                        </a>
                    </li>

                    <li id="technology" data-scroll-reveal data-from-y="32" data-delay="160">
                        <a href="login.php" class="subsystem-link" data-subsystem-card>
                            <article class="subsystem-card">
                                <div class="subsystem-top">
                                    <span class="mono">ADVISORY AI — PII REDACTED</span>
                                    <span class="subsystem-badge" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                    </span>
                                </div>
                                <div class="subsystem-watermark" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="84" height="84" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
                                </div>
                                <div class="subsystem-bottom">
                                    <h3 class="subsystem-title">Trí tuệ học thuật &amp; Cảnh báo DDSS</h3>
                                    <p class="subsystem-desc">Kết hợp tìm kiếm vector ngữ nghĩa Qdrant và chỉ mục từ khóa Okapi BM25 có ẩn danh dữ liệu cá nhân, cung cấp chỉ báo tiến độ tham khảo cho Khoa.</p>
                                    <div class="subsystem-tags">
                                        <span class="subsystem-tag mono">Qdrant + BM25</span>
                                        <span class="subsystem-tag mono">Ẩn danh PII</span>
                                        <span class="subsystem-tag mono">DDSS tham khảo</span>
                                    </div>
                                </div>
                            </article>
                        </a>
                    </li>

                    <li data-scroll-reveal data-from-y="32" data-delay="240">
                        <a href="verify-e-profile.php" class="subsystem-link" data-subsystem-card>
                            <article class="subsystem-card">
                                <div class="subsystem-top">
                                    <span class="mono">POST-FACT TRUST — ZERO PII</span>
                                    <span class="subsystem-badge" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                    </span>
                                </div>
                                <div class="subsystem-watermark" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="84" height="84" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                </div>
                                <div class="subsystem-bottom">
                                    <h3 class="subsystem-title">Hồ sơ e-Profile &amp; Bảo chứng số</h3>
                                    <p class="subsystem-desc">Đóng băng bản ghi chuẩn hóa RFC 8785 sau khi chốt điểm, ký Ed25519, đóng dấu thời gian RFC 3161 và neo gốc Merkle ẩn danh lên Ethereum Sepolia.</p>
                                    <div class="subsystem-tags">
                                        <span class="subsystem-tag mono">e-Profile</span>
                                        <span class="subsystem-tag mono">Ed25519</span>
                                        <span class="subsystem-tag mono">Sepolia Merkle</span>
                                    </div>
                                </div>
                            </article>
                        </a>
                    </li>
                </ul>
            </div>
        </section>

        <!-- 6) Role Portals (Hover-Fill Interactive Rows) -->
        <section id="roles" class="roles-section">
            <div class="st-shell">
                <div class="roles-head">
                    <div data-scroll-reveal data-from-y="10">
                        <span class="eyebrow">
                            <span class="eyebrow-dot" aria-hidden="true"></span>
                            <span>Phân quyền theo vai trò</span>
                        </span>
                    </div>
                    <h2 class="section-h2" data-line-reveal data-line-delay="80">Không gian làm việc chuyên biệt cho từng đối tượng</h2>
                    <p class="section-lead">Mọi yêu cầu truy cập và thao tác dữ liệu đều được xác thực phạm vi sở hữu và vai trò trực tiếp tại máy chủ.</p>
                </div>

                <ul>
                    <li class="role-list-item" data-scroll-reveal data-from-y="18" data-delay="0">
                        <a href="login.php" class="role-row-link" data-role-row>
                            <div class="role-row">
                                <span class="role-idx mono">01</span>
                                <div class="role-title-wrap">
                                    <h3 class="role-title">Cổng Sinh viên</h3>
                                    <span class="role-mobile-sub">Đồ án học phần, lập nhóm, khóa luận, thực tập &amp; e-Profile</span>
                                </div>
                                <p class="role-desc">Theo dõi lớp đồ án tín chỉ, lập nhóm, đăng ký khóa luận, nộp báo cáo và quản lý hồ sơ cá nhân tự khai báo.</p>
                                <span class="role-badge" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                </span>
                            </div>
                        </a>
                    </li>

                    <li class="role-list-item" data-scroll-reveal data-from-y="18" data-delay="65">
                        <a href="login.php" class="role-row-link" data-role-row>
                            <div class="role-row">
                                <span class="role-idx mono">02</span>
                                <div class="role-title-wrap">
                                    <h3 class="role-title">Cổng Giảng viên &amp; Ban Chủ nhiệm Khoa</h3>
                                    <span class="role-mobile-sub">Hướng dẫn đề tài, chấm điểm QĐ 369, ký BM25 &amp; bảng điều hành Khoa</span>
                                </div>
                                <p class="role-desc">Đề xuất đề tài, duyệt đề cương, chấm điểm thành phần, ký số biên bản hội đồng và theo dõi cảnh báo DDSS.</p>
                                <span class="role-badge" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                </span>
                            </div>
                        </a>
                    </li>

                    <li class="role-list-item" data-scroll-reveal data-from-y="18" data-delay="130">
                        <a href="login.php" class="role-row-link" data-role-row>
                            <div class="role-row">
                                <span class="role-idx mono">03</span>
                                <div class="role-title-wrap">
                                    <h3 class="role-title">Cổng Giáo vụ &amp; Quản trị hệ thống</h3>
                                    <span class="role-mobile-sub">Điều phối đợt học vụ, xếp lịch hội đồng, đồng bộ ERP &amp; nhật ký kiểm toán</span>
                                </div>
                                <p class="role-desc">Quản lý đợt đăng ký, phân bổ hội đồng, phát hành giấy giới thiệu và giám sát cấu hình vận hành toàn trường.</p>
                                <span class="role-badge" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                </span>
                            </div>
                        </a>
                    </li>

                    <li class="role-list-item" data-scroll-reveal data-from-y="18" data-delay="195">
                        <a href="enterprise_login.php" class="role-row-link" data-role-row>
                            <div class="role-row">
                                <span class="role-idx mono">04</span>
                                <div class="role-title-wrap">
                                    <h3 class="role-title">Cổng Doanh nghiệp đối tác B2B</h3>
                                    <span class="role-mobile-sub">Tiếp nhận thực tập sinh qua QR, duyệt nhật ký tuần &amp; đánh giá BM26A</span>
                                </div>
                                <p class="role-desc">Đăng nhu cầu tuyển thực tập, xác nhận tiếp nhận trực tuyến và gửi kết quả đánh giá doanh nghiệp chuẩn hóa.</p>
                                <span class="role-badge" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                </span>
                            </div>
                        </a>
                    </li>

                    <li class="role-list-item" data-scroll-reveal data-from-y="18" data-delay="260">
                        <a href="verify-e-profile.php" class="role-row-link" data-role-row data-open-verify>
                            <div class="role-row">
                                <span class="role-idx mono">05</span>
                                <div class="role-title-wrap">
                                    <h3 class="role-title">Cổng Xác thực văn bằng &amp; Hồ sơ công khai</h3>
                                    <span class="role-mobile-sub">Tra cứu token chứng nhận, kiểm tra chữ ký Ed25519 &amp; bằng chứng Merkle</span>
                                </div>
                                <p class="role-desc">Dành cho đơn vị tuyển dụng và cơ quan đối tác kiểm chứng độc lập chứng nhận học thuật không cần tài khoản.</p>
                                <span class="role-badge" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                </span>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
        </section>

        <!-- 7) Live Operational Stats & Post-Fact Verification -->
        <section id="trust" class="trust-section">
            <div class="st-shell">
                <div class="stats-panel" data-scroll-reveal data-from-y="28" data-from-scale="0.992">
                    <div class="stats-head-row">
                        <div>
                            <span class="eyebrow eyebrow--ink">
                                <span class="eyebrow-dot" aria-hidden="true"></span>
                                <span>Quy mô vận hành thực tế</span>
                            </span>
                            <h2 class="stats-h2" data-line-reveal data-line-delay="80">Minh chứng từ dữ liệu học vụ đang vận hành</h2>
                        </div>
                        <span class="stats-provenance-note mono">
                            <?= $dbStatsMeasured ? 'Nguồn: CSDL học vụ trực tiếp (SCHEMA-CANON-V4)' : 'Trạng thái: Đang đồng bộ kết nối CSDL' ?>
                        </span>
                    </div>

                    <ul class="stats-grid">
                        <?php foreach ($statCards as $idx => $sc): ?>
                            <li class="stat-item" data-scroll-reveal data-from-y="16" data-delay="<?= $idx * 80 ?>">
                                <?php if ($sc['value'] === null): ?>
                                    <div class="stat-number stat-number--text">Đang cập nhật</div>
                                <?php elseif ($sc['value'] === 0): ?>
                                    <div class="stat-number stat-number--text">Chưa phát sinh</div>
                                <?php else: ?>
                                    <div class="stat-number" data-stat-count="<?= (int)$sc['value'] ?>"><?= (int)$sc['value'] ?></div>
                                <?php endif; ?>
                                <p class="stat-label"><?= htmlspecialchars($sc['label'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="stat-sub"><?= htmlspecialchars($sc['sub'], ENT_QUOTES, 'UTF-8') ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div id="workflow" class="trust-split">
                    <div class="surface-card" data-scroll-reveal data-from-y="18">
                        <span class="eyebrow" style="margin-bottom:8px;">
                            <span class="eyebrow-dot" aria-hidden="true"></span>
                            <span>Post-fact verification</span>
                        </span>
                        <h3>Kiểm chứng chứng nhận công khai không lộ dữ liệu cá nhân</h3>
                        <p style="color:var(--text-secondary);font-size:13px;">
                            Nhập mã tra cứu chứng nhận (<span class="mono">verification token</span>) để kiểm tra chữ ký số Ed25519, trạng thái thu hồi Bitstring và bằng chứng Merkle trên mạng Ethereum Sepolia.
                        </p>

                        <form class="verify-form" action="verify-academic-credential.php" method="get">
                            <label for="tokenLookup" class="sr-only">Mã xác minh chứng nhận</label>
                            <input id="tokenLookup" class="verify-input mono" type="text" name="token" placeholder="Nhập mã verification token (64 ký tự hex)" required>
                            <button class="btn btn-primary" style="height:42px;padding:0 18px;" type="submit">Tra cứu</button>
                        </form>

                        <div class="verify-links-row">
                            <a class="accent-inline-link" href="verify-e-profile.php">
                                <span>Kiểm tra bằng chứng Merkle JSON độc lập</span>
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                            <a class="accent-inline-link" href="verify-letter.php">
                                <span>Xác minh giấy giới thiệu thực tập</span>
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        </div>
                    </div>

                    <div class="surface-card" data-scroll-reveal data-from-y="18" data-delay="90">
                        <h3>Kiến trúc bảo chứng hậu kiểm 3 lớp</h3>
                        <p style="color:var(--text-secondary);font-size:13px;">
                            Hoạt động độc lập ở hạ nguồn sau khi quyết định học vụ đã được Khoa và Nhà trường phê duyệt chính thức.
                        </p>
                        <div class="trust-layers">
                            <div class="trust-layer-row">
                                <span class="trust-layer-stamp mono">Lớp 01</span>
                                <span>Chuẩn hóa bản ghi chính tắc <strong>RFC 8785 (JCS)</strong> và ký số <strong>Ed25519</strong> chuẩn W3C VC 2.0.</span>
                            </div>
                            <div class="trust-layer-row">
                                <span class="trust-layer-stamp mono">Lớp 02</span>
                                <span>Đóng dấu thời gian mật mã <strong>RFC 3161 TSA</strong> cho sản phẩm đồ án học phần và biên bản đã chốt.</span>
                            </div>
                            <div class="trust-layer-row">
                                <span class="trust-layer-stamp mono">Lớp 03</span>
                                <span>Gộp lô cây băm và neo <strong>Merkle Root</strong> lên Ethereum Sepolia — cam kết <strong>Zero-PII</strong> trên chuỗi.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- 8) Institutional Ink Footer -->
    <footer class="site-footer">
        <div class="st-shell footer-inner">
            <div class="footer-cta-bar">
                <h2 class="footer-cta-h2" data-line-reveal data-line-delay="0">Sẵn sàng làm việc trên cổng học vụ Smart-Thesis?</h2>
                <div class="footer-cta-btns">
                    <a class="btn btn-lg btn-ink-light" href="login.php" data-btn-spring="right">
                        <span>Đăng nhập hệ thống</span>
                        <span class="btn-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </span>
                    </a>
                    <button type="button" class="btn btn-lg btn-ink-outline" data-open-verify data-btn-spring="up-right">
                        <span>Tra cứu chứng nhận</span>
                        <span class="btn-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg>
                        </span>
                    </button>
                </div>
            </div>

            <div class="footer-cols">
                <div class="footer-brand-col">
                    <a href="index.php" class="footer-brand-head">
                        <img src="assets/img/logo.png" alt="Logo CTUT">
                        <span>Smart-Thesis · CTUT</span>
                    </a>
                    <p class="footer-tagline">
                        Nền tảng quản trị đồ án tín chỉ, khóa luận tốt nghiệp, thực tập doanh nghiệp và xác thực văn bằng hậu kiểm tại Trường Đại học Kỹ thuật – Công nghệ Cần Thơ.
                    </p>
                </div>

                <div>
                    <h3 class="footer-col-title">Truy cập &amp; Đối tác</h3>
                    <ul class="footer-link-list">
                        <li><a href="login.php" class="footer-anim-link" data-footer-link><span class="footer-anim-link-inner">Đăng nhập hệ thống</span></a></li>
                        <li><a href="enterprise_login.php" class="footer-anim-link" data-footer-link><span class="footer-anim-link-inner">Cổng Doanh nghiệp B2B</span></a></li>
                        <li><a href="register_enterprise.php" class="footer-anim-link" data-footer-link><span class="footer-anim-link-inner">Đăng ký đối tác thực tập</span></a></li>
                        <li><a href="forgot-password.php" class="footer-anim-link" data-footer-link><span class="footer-anim-link-inner">Khôi phục mật khẩu</span></a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="footer-col-title">Xác thực công khai</h3>
                    <ul class="footer-link-list">
                        <li><button type="button" class="footer-anim-link" data-open-verify data-footer-link><span class="footer-anim-link-inner">Tra cứu mã chứng nhận</span></button></li>
                        <li><a href="verify-e-profile.php" class="footer-anim-link" data-footer-link><span class="footer-anim-link-inner">Kiểm chứng Merkle e-Profile</span></a></li>
                        <li><a href="verify-letter.php" class="footer-anim-link" data-footer-link><span class="footer-anim-link-inner">Xác minh giấy giới thiệu</span></a></li>
                        <li><a href="api/trust/did.php" class="footer-anim-link" data-footer-link><span class="footer-anim-link-inner">Định danh khóa công khai DID</span></a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="footer-col-title">Kiến trúc học vụ</h3>
                    <ul class="footer-link-list">
                        <li><a href="#about" class="footer-anim-link" data-scroll-to="about" data-footer-link><span class="footer-anim-link-inner">Nguyên tắc thẩm quyền</span></a></li>
                        <li><a href="#lineage" class="footer-anim-link" data-scroll-to="lineage" data-footer-link><span class="footer-anim-link-inner">Chuỗi đồ án liên thông</span></a></li>
                        <li><a href="#modules" class="footer-anim-link" data-scroll-to="modules" data-footer-link><span class="footer-anim-link-inner">Bốn phân hệ trọng tâm</span></a></li>
                        <li><a href="#trust" class="footer-anim-link" data-scroll-to="trust" data-footer-link><span class="footer-anim-link-inner">Bảo chứng hậu kiểm 3 lớp</span></a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-legal-bar">
                <span>© <?= date('Y') ?> Smart-Thesis · Trường Đại học Kỹ thuật – Công nghệ Cần Thơ (CTUT)</span>
                <span class="mono">SCHEMA-CANON-V4 · Zero-PII On-Chain</span>
            </div>
        </div>

        <div class="footer-watermark" aria-hidden="true">SMART-THESIS</div>
    </footer>

    <script>
        (function () {
            'use strict';

            var reducedMotion = function () {
                return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            };
            var canHover = function () {
                return window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
            };

            /* ----------------------------------------------------------
               Scroll Lock State (Loader, NavOverlay, VerifyModal)
            ---------------------------------------------------------- */
            var loaderActive = !document.documentElement.classList.contains('st-skip-intro');
            var navOpen = false;
            var modalOpen = false;
            var ready = !loaderActive;

            function syncScrollLock() {
                var locked = loaderActive || navOpen || modalOpen;
                var root = document.documentElement;
                if (locked) {
                    root.style.overflow = 'hidden';
                } else {
                    root.style.removeProperty('overflow');
                }
            }

            function scrollToSection(id) {
                var target = document.getElementById(id);
                if (!target) return;
                setTimeout(function () {
                    var headerOffset = 68;
                    var top = target.getBoundingClientRect().top + window.pageYOffset - headerOffset;
                    window.scrollTo({
                        top: Math.max(0, top),
                        behavior: reducedMotion() ? 'auto' : 'smooth'
                    });
                }, 30);
            }

            /* ----------------------------------------------------------
               Sub-stepped rAF Spring Engine (mass = 1)
            ---------------------------------------------------------- */
            var activeSprings = new Set();
            var springRunning = false;
            var lastSpringTs = 0;

            function stepSprings(now) {
                var rawDt = lastSpringTs ? Math.min((now - lastSpringTs) / 1000, 0.064) : (1 / 60);
                lastSpringTs = now;

                activeSprings.forEach(function (s) {
                    var rem = rawDt;
                    var maxStep = 1 / 90;
                    var settled = true;

                    while (rem > 0) {
                        var dt = Math.min(rem, maxStep);
                        rem -= dt;
                        settled = true;

                        for (var i = 0; i < s.keys.length; i++) {
                            var k = s.keys[i];
                            var target = s.to[k];
                            var x = s.val[k];
                            var v = s.vel[k];
                            var accel = s.tension * (target - x) - s.friction * v;
                            v += accel * dt;
                            x += v * dt;
                            if (Math.abs(target - x) < 0.001 && Math.abs(v) < 0.001) {
                                x = target;
                                v = 0;
                            } else {
                                settled = false;
                            }
                            s.val[k] = x;
                            s.vel[k] = v;
                        }
                        if (settled) break;
                    }

                    s.onUpdate(s.val);
                    if (settled) {
                        activeSprings.delete(s);
                        if (s.onRest) {
                            var cb = s.onRest;
                            s.onRest = null;
                            cb();
                        }
                    }
                });

                if (activeSprings.size > 0) {
                    requestAnimationFrame(stepSprings);
                } else {
                    springRunning = false;
                    lastSpringTs = 0;
                }
            }

            function createSpring(initial, config, onUpdate) {
                var keys = Object.keys(initial);
                var val = {};
                var to = {};
                var vel = {};
                for (var i = 0; i < keys.length; i++) {
                    var k = keys[i];
                    val[k] = initial[k];
                    to[k] = initial[k];
                    vel[k] = 0;
                }

                var inst = {
                    keys: keys,
                    val: val,
                    to: to,
                    vel: vel,
                    tension: config.tension || 210,
                    friction: config.friction || 26,
                    onUpdate: onUpdate,
                    onRest: null,
                    start: function (nextTo, opts) {
                        opts = opts || {};
                        inst.onRest = opts.onRest || null;
                        var nKeys = Object.keys(nextTo);
                        for (var j = 0; j < nKeys.length; j++) {
                            inst.to[nKeys[j]] = nextTo[nKeys[j]];
                        }
                        if (reducedMotion() || opts.immediate) {
                            for (var m = 0; m < keys.length; m++) {
                                inst.val[keys[m]] = inst.to[keys[m]];
                                inst.vel[keys[m]] = 0;
                            }
                            activeSprings.delete(inst);
                            inst.onUpdate(inst.val);
                            if (inst.onRest) {
                                var done = inst.onRest;
                                inst.onRest = null;
                                done();
                            }
                            return;
                        }
                        activeSprings.add(inst);
                        if (!springRunning) {
                            springRunning = true;
                            lastSpringTs = 0;
                            requestAnimationFrame(stepSprings);
                        }
                    }
                };
                onUpdate(val);
                return inst;
            }

            /* ----------------------------------------------------------
               Theme Toggle & Live Local Clock
            ---------------------------------------------------------- */
            var themeToggle = document.getElementById('themeToggle');
            var themeMeta = document.querySelector('meta[name="theme-color"]');

            function syncThemeMeta() {
                var isDark = document.documentElement.classList.contains('dark');
                if (themeToggle) {
                    themeToggle.setAttribute('aria-label', isDark ? 'Bật chế độ sáng' : 'Bật chế độ tối');
                    themeToggle.setAttribute('aria-pressed', String(isDark));
                }
                if (themeMeta) {
                    themeMeta.setAttribute('content', isDark ? '#0f1117' : '#f8f9fb');
                }
            }
            syncThemeMeta();

            if (themeToggle) {
                themeToggle.addEventListener('click', function () {
                    var isDark = document.documentElement.classList.toggle('dark');
                    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                    try {
                        localStorage.setItem('student-theme', isDark ? 'dark' : 'light');
                        localStorage.setItem('st-theme', isDark ? 'dark' : 'light');
                    } catch (e) {}
                    syncThemeMeta();
                });
            }

            var clockTimeEl = document.getElementById('clockTime');
            var clockDateEl = document.getElementById('clockDate');
            var currentClockStr = '08:00';

            function tickClock() {
                var now = new Date();
                var hh = String(now.getHours()).padStart(2, '0');
                var mm = String(now.getMinutes()).padStart(2, '0');
                var dd = String(now.getDate()).padStart(2, '0');
                var mo = String(now.getMonth() + 1).padStart(2, '0');
                var yyyy = now.getFullYear();
                currentClockStr = hh + ':' + mm;
                if (clockTimeEl) clockTimeEl.textContent = currentClockStr;
                if (clockDateEl) clockDateEl.textContent = dd + '/' + mo + '/' + yyyy;
                var overlayClock = document.getElementById('navOverlayClock');
                if (overlayClock) overlayClock.textContent = 'Cần Thơ · Giờ địa phương — ' + currentClockStr;
            }
            tickClock();
            setInterval(tickClock, 1000);

            /* ----------------------------------------------------------
               Line & Word Reveal Splitters
            ---------------------------------------------------------- */
            function splitLines(el) {
                if (el.dataset.lineDone === '1') return;
                var text = el.dataset.rawText || el.textContent.trim().replace(/\s+/g, ' ');
                el.dataset.rawText = text;
                el.setAttribute('aria-label', text);
                var words = text.split(' ');
                el.textContent = '';

                var spans = words.map(function (w, idx) {
                    var s = document.createElement('span');
                    s.textContent = w + (idx < words.length - 1 ? ' ' : '');
                    el.appendChild(s);
                    return s;
                });

                var lines = [];
                var curTop = null;
                var curWords = [];
                spans.forEach(function (s) {
                    var top = Math.round(s.offsetTop);
                    if (curTop === null || Math.abs(top - curTop) <= 4) {
                        curTop = curTop === null ? top : curTop;
                        curWords.push(s.textContent);
                    } else {
                        lines.push(curWords.join('').trimEnd());
                        curTop = top;
                        curWords = [s.textContent];
                    }
                });
                if (curWords.length) lines.push(curWords.join('').trimEnd());

                el.textContent = '';
                lines.forEach(function (lineStr) {
                    var mask = document.createElement('span');
                    mask.className = 'reveal-line-mask';
                    mask.setAttribute('aria-hidden', 'true');
                    var inner = document.createElement('span');
                    inner.className = 'reveal-line-inner';
                    inner.textContent = lineStr;
                    mask.appendChild(inner);
                    el.appendChild(mask);
                });
            }

            function prepareLineReveals() {
                document.querySelectorAll('[data-line-reveal]').forEach(splitLines);
            }

            function prepareWordReveals() {
                document.querySelectorAll('[data-word-reveal]').forEach(function (el) {
                    var fullText = el.textContent.trim().replace(/\s+/g, ' ');
                    el.setAttribute('aria-label', fullText);
                    var segs = Array.prototype.slice.call(el.querySelectorAll('[data-word-seg]'));
                    if (!segs.length) return;
                    el.textContent = '';
                    segs.forEach(function (seg) {
                        var isMuted = seg.getAttribute('data-word-seg') === 'muted';
                        var raw = seg.textContent;
                        var trailing = /\s$/.test(raw);
                        var words = raw.trim().split(/\s+/).filter(Boolean);
                        words.forEach(function (w, idx) {
                            var sp = document.createElement('span');
                            sp.className = 'reveal-word' + (isMuted ? ' about-statement-muted' : '');
                            sp.setAttribute('aria-hidden', 'true');
                            sp.textContent = w;
                            el.appendChild(sp);
                            if (idx < words.length - 1 || trailing) {
                                el.appendChild(document.createTextNode(' '));
                            }
                        });
                    });
                });
            }

            prepareLineReveals();
            prepareWordReveals();
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(prepareLineReveals);
            }
            window.addEventListener('resize', prepareLineReveals);

            /* ----------------------------------------------------------
               Entrance Reveals & PageLoader Choreography
            ---------------------------------------------------------- */
            var heroRevealFns = [];
            document.querySelectorAll('[data-hero-reveal]').forEach(function (el) {
                var fromY = parseFloat(el.dataset.fromY || '12');
                var fromScale = parseFloat(el.dataset.fromScale || '1');
                var delay = parseInt(el.dataset.delay || '0', 10);
                var sp = createSpring(
                    { opacity: 0, y: fromY, scale: fromScale },
                    { tension: 210, friction: 26 },
                    function (v) {
                        el.style.opacity = String(v.opacity);
                        el.style.transform = fromScale !== 1
                            ? 'translateY(' + v.y + 'px) scale(' + v.scale + ')'
                            : 'translateY(' + v.y + 'px)';
                    }
                );
                heroRevealFns.push(function () {
                    setTimeout(function () {
                        sp.start({ opacity: 1, y: 0, scale: 1 });
                    }, delay);
                });
            });

            var heroWatermarkEl = document.getElementById('heroWatermark');
            var watermarkSp = createSpring(
                { opacity: 0, y: 18 },
                { tension: 130, friction: 28 },
                function (v) {
                    if (!heroWatermarkEl) return;
                    heroWatermarkEl.style.opacity = String(v.opacity);
                    heroWatermarkEl.style.transform = 'translateY(' + v.y + 'px)';
                }
            );

            var pendingScrollFns = [];
            (function setupScrollObserver() {
                var revealMap = new Map();
                document.querySelectorAll('[data-scroll-reveal]').forEach(function (el) {
                    var fromY = parseFloat(el.dataset.fromY || '18');
                    var fromScale = parseFloat(el.dataset.fromScale || '1');
                    var delay = parseInt(el.dataset.delay || '0', 10);
                    var sp = createSpring(
                        { opacity: 0, y: fromY, scale: fromScale },
                        { tension: 200, friction: 25 },
                        function (v) {
                            el.style.opacity = String(v.opacity);
                            el.style.transform = fromScale !== 1
                                ? 'translateY(' + v.y + 'px) scale(' + v.scale + ')'
                                : 'translateY(' + v.y + 'px)';
                        }
                    );
                    revealMap.set(el, function () {
                        setTimeout(function () {
                            sp.start({ opacity: 1, y: 0, scale: 1 });
                        }, delay);
                    });
                });

                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) return;
                        var target = entry.target;
                        io.unobserve(target);

                        var run = function () {
                            if (revealMap.has(target)) {
                                revealMap.get(target)();
                            } else if (target.hasAttribute('data-line-reveal')) {
                                target.dataset.lineDone = '1';
                                var baseDelay = parseInt(target.dataset.lineDelay || '0', 10);
                                var inners = target.querySelectorAll('.reveal-line-inner');
                                inners.forEach(function (inn, idx) {
                                    inn.style.transitionDelay = (baseDelay + idx * 95) + 'ms';
                                    inn.classList.add('is-revealed');
                                });
                                var totalMs = baseDelay + Math.max(0, inners.length - 1) * 95 + 840;
                                setTimeout(function () {
                                    if (target.dataset.rawText) {
                                        target.textContent = target.dataset.rawText;
                                        target.removeAttribute('aria-label');
                                    }
                                }, totalMs);
                            } else if (target.hasAttribute('data-word-reveal')) {
                                target.querySelectorAll('.reveal-word').forEach(function (w, idx) {
                                    w.style.transitionDelay = (idx * 28) + 'ms';
                                    w.classList.add('is-revealed');
                                });
                            }
                        };

                        if (ready) run();
                        else pendingScrollFns.push(run);
                    });
                }, { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });

                revealMap.forEach(function (_, el) { io.observe(el); });
                document.querySelectorAll('[data-line-reveal], [data-word-reveal]').forEach(function (el) {
                    io.observe(el);
                });
            })();

            function fireAboveFoldReveals() {
                ready = true;
                setTimeout(function () {
                    watermarkSp.start({ opacity: 0.045, y: 0 });
                }, 220);

                document.querySelectorAll('[data-hero-line]').forEach(function (lineEl) {
                    var idx = parseInt(lineEl.getAttribute('data-hero-line') || '0', 10);
                    lineEl.style.transitionDelay = (160 + idx * 105) + 'ms';
                    lineEl.classList.add('is-revealed');
                });

                heroRevealFns.forEach(function (fn) { fn(); });
                while (pendingScrollFns.length) {
                    pendingScrollFns.shift()();
                }
            }

            (function initLoader() {
                var loaderEl = document.getElementById('pageLoader');
                var centerEl = document.getElementById('loaderCenter');
                var fillEl = document.getElementById('loaderFill');
                var counterEl = document.getElementById('loaderCounter');

                if (!loaderActive || !loaderEl || reducedMotion()) {
                    loaderActive = false;
                    if (loaderEl && loaderEl.parentNode) loaderEl.remove();
                    syncScrollLock();
                    fireAboveFoldReveals();
                    return;
                }

                syncScrollLock();
                var FILL_MS = 1150;

                var panelSp = createSpring(
                    { yPct: 0 },
                    { tension: 220, friction: 30 },
                    function (v) {
                        loaderEl.style.transform = 'translateY(' + v.yPct + '%)';
                    }
                );
                var centerSp = createSpring(
                    { opacity: 1, y: 0 },
                    { tension: 260, friction: 26 },
                    function (v) {
                        centerEl.style.opacity = String(v.opacity);
                        centerEl.style.transform = 'translateY(' + v.y + 'px)';
                    }
                );

                function easeInOutCubic(t) {
                    return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
                }

                var startTs = null;
                function step(ts) {
                    if (startTs === null) startTs = ts;
                    var t = Math.min((ts - startTs) / FILL_MS, 1);
                    var pct = Math.round(easeInOutCubic(t) * 100);
                    fillEl.style.width = pct + '%';
                    counterEl.textContent = String(pct).padStart(3, '0');

                    if (t < 1) {
                        requestAnimationFrame(step);
                    } else {
                        try { sessionStorage.setItem('st_intro_seen', '1'); } catch (e) {}
                        centerSp.start({ opacity: 0, y: -12 });
                        panelSp.start({ yPct: -100 }, {
                            onRest: function () {
                                loaderActive = false;
                                if (loaderEl.parentNode) loaderEl.remove();
                                syncScrollLock();
                                fireAboveFoldReveals();
                            }
                        });
                    }
                }
                requestAnimationFrame(step);
            })();

            /* ----------------------------------------------------------
               Hero LiquidReveal (CTUT Campus Brush Trail)
            ---------------------------------------------------------- */
            (function initHeroLiquidReveal() {
                var container = document.getElementById('heroLiquidLayer');
                var canvas = document.getElementById('heroLiquidCanvas');
                if (!container || !canvas || reducedMotion()) {
                    if (canvas && reducedMotion()) canvas.remove();
                    return;
                }

                var ctx = canvas.getContext('2d');
                var cover = document.createElement('canvas');
                var coverCtx = cover.getContext('2d');
                var brush = document.createElement('canvas');
                var brushCtx = brush.getContext('2d');

                var brushRadius = 143;
                var decay = 0.016;
                var dpr = Math.min(window.devicePixelRatio || 1, 2);
                var radius = brushRadius * dpr;
                var diam = Math.ceil(radius * 2);

                var campusImg = new Image();
                var imgLoaded = false;
                var coverReady = false;

                function rebuildCover() {
                    if (!imgLoaded || cover.width === 0 || cover.height === 0) return;
                    var iw = campusImg.naturalWidth || 1;
                    var ih = campusImg.naturalHeight || 1;
                    var cw = cover.width;
                    var ch = cover.height;
                    var scale = Math.max(cw / iw, ch / ih);
                    var dw = iw * scale;
                    var dh = ih * scale;
                    var dx = (cw - dw) / 2;
                    var dy = (ch - dh) / 2;
                    coverCtx.clearRect(0, 0, cw, ch);
                    coverCtx.drawImage(campusImg, dx, dy, dw, dh);
                    coverReady = true;
                }

                function measure() {
                    dpr = Math.min(window.devicePixelRatio || 1, 2);
                    var rect = container.getBoundingClientRect();
                    var w = Math.max(1, Math.round(rect.width * dpr));
                    var h = Math.max(1, Math.round(rect.height * dpr));
                    if (canvas.width !== w || canvas.height !== h) {
                        canvas.width = w;
                        canvas.height = h;
                        cover.width = w;
                        cover.height = h;
                        radius = brushRadius * dpr;
                        diam = Math.ceil(radius * 2);
                        brush.width = diam;
                        brush.height = diam;
                        rebuildCover();
                    }
                }

                campusImg.onload = function () {
                    imgLoaded = true;
                    rebuildCover();
                };
                campusImg.src = 'assets/img/background.jpg';

                measure();
                if (typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(measure).observe(container);
                } else {
                    window.addEventListener('resize', measure);
                }

                var points = [];
                var last = null;
                var idle = 0;
                var loopActive = false;

                function stamp(x, y) {
                    var c = diam / 2;
                    brushCtx.clearRect(0, 0, diam, diam);
                    brushCtx.globalCompositeOperation = 'source-over';
                    var grad = brushCtx.createRadialGradient(c, c, 0, c, c, radius);
                    grad.addColorStop(0, 'rgba(255,255,255,1)');
                    grad.addColorStop(0.55, 'rgba(255,255,255,0.82)');
                    grad.addColorStop(1, 'rgba(255,255,255,0)');
                    brushCtx.fillStyle = grad;
                    brushCtx.fillRect(0, 0, diam, diam);

                    brushCtx.globalCompositeOperation = 'source-in';
                    brushCtx.drawImage(cover, c - x, c - y);

                    ctx.globalCompositeOperation = 'source-over';
                    ctx.drawImage(brush, x - c, y - c);
                }

                function tick() {
                    var drawing = points.length > 0;
                    if (drawing) {
                        idle = 0;
                    } else {
                        idle += 1;
                        if (idle > 120) {
                            loopActive = false;
                            return;
                        }
                    }

                    var fade = drawing ? decay : Math.min(decay + idle * 0.004, 0.5);
                    ctx.globalCompositeOperation = 'destination-out';
                    ctx.fillStyle = 'rgba(0,0,0,' + fade + ')';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);

                    if (drawing) {
                        if (coverReady) {
                            for (var i = 0; i < points.length; i++) {
                                stamp(points[i].x, points[i].y);
                            }
                        }
                        points.length = 0;
                    } else if (idle === 120) {
                        ctx.clearRect(0, 0, canvas.width, canvas.height);
                    }

                    requestAnimationFrame(tick);
                }

                window.addEventListener('pointermove', function (e) {
                    if (reducedMotion()) return;
                    var rect = container.getBoundingClientRect();
                    var x = (e.clientX - rect.left) * dpr;
                    var y = (e.clientY - rect.top) * dpr;

                    if (x < -radius || y < -radius || x > canvas.width + radius || y > canvas.height + radius) {
                        last = null;
                        return;
                    }

                    if (last) {
                        var dx = x - last.x;
                        var dy = y - last.y;
                        var dist = Math.hypot(dx, dy);
                        var stepPx = Math.max(radius * 0.3, 1);
                        var n = Math.min(Math.ceil(dist / stepPx), 60);
                        for (var i = 1; i <= n; i++) {
                            points.push({
                                x: last.x + (dx * i) / n,
                                y: last.y + (dy * i) / n
                            });
                        }
                    } else {
                        points.push({ x: x, y: y });
                    }

                    last = { x: x, y: y };
                    if (!loopActive) {
                        loopActive = true;
                        idle = 0;
                        requestAnimationFrame(tick);
                    }
                }, { passive: true });
            })();

            /* ----------------------------------------------------------
               3-Pillar Interactive Carousel Card
            ---------------------------------------------------------- */
            (function initPillarCarousel() {
                var PILLARS = [
                    {
                        kicker: '01 · Academic Core · Chính thức',
                        title: 'Quyết định học vụ và bảng điểm thuộc thẩm quyền Khoa & Nhà trường.'
                    },
                    {
                        kicker: '02 · Academic Intelligence · Tham khảo',
                        title: 'Gợi ý đề tài Qdrant + Okapi BM25 có ẩn danh PII, không tự chấm điểm.'
                    },
                    {
                        kicker: '03 · Post-fact Trust · Hậu kiểm',
                        title: 'Chữ ký Ed25519, dấu thời gian RFC 3161 và bằng chứng Merkle độc lập.'
                    }
                ];
                var cardEl = document.getElementById('pillarCard');
                var slotEl = document.getElementById('pillarSlot');
                var prevBtn = document.getElementById('pillarPrev');
                var nextBtn = document.getElementById('pillarNext');
                var dots = Array.prototype.slice.call(document.querySelectorAll('.pillar-dot'));
                if (!cardEl || !slotEl) return;

                var index = 0;
                var currentSlide = slotEl.querySelector('.pillar-slide');

                function stepSlide(delta) {
                    var n = PILLARS.length;
                    var nextIdx = (index + delta + n) % n;
                    if (nextIdx === index) return;
                    index = nextIdx;

                    dots.forEach(function (d, idx) {
                        d.classList.toggle('is-active', idx === index);
                    });

                    var outgoing = currentSlide;
                    if (outgoing) {
                        var outSp = createSpring(
                            { opacity: 1, y: 0 },
                            { tension: 300, friction: 28 },
                            function (v) {
                                outgoing.style.opacity = String(v.opacity);
                                outgoing.style.transform = 'translateY(' + v.y + 'px)';
                            }
                        );
                        outSp.start(
                            { opacity: 0, y: delta > 0 ? -14 : 14 },
                            { onRest: function () { if (outgoing.parentNode) outgoing.remove(); } }
                        );
                    }

                    var item = PILLARS[index];
                    var incoming = document.createElement('div');
                    incoming.className = 'pillar-slide';
                    var kSpan = document.createElement('span');
                    kSpan.className = 'pillar-kicker mono';
                    kSpan.textContent = item.kicker;
                    var tSpan = document.createElement('span');
                    tSpan.className = 'pillar-title';
                    tSpan.textContent = item.title;
                    incoming.appendChild(kSpan);
                    incoming.appendChild(tSpan);
                    slotEl.appendChild(incoming);
                    currentSlide = incoming;

                    var inSp = createSpring(
                        { opacity: 0, y: delta > 0 ? 14 : -14 },
                        { tension: 300, friction: 28 },
                        function (v) {
                            incoming.style.opacity = String(v.opacity);
                            incoming.style.transform = 'translateY(' + v.y + 'px)';
                        }
                    );
                    inSp.start({ opacity: 1, y: 0 });
                }

                cardEl.addEventListener('click', function () { stepSlide(1); });
                if (prevBtn) {
                    prevBtn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        stepSlide(-1);
                    });
                }
                if (nextBtn) {
                    nextBtn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        stepSlide(1);
                    });
                }
            })();

            /* ----------------------------------------------------------
               Pointer Hover Springs (Buttons, Subsystems, Role Rows, Links)
            ---------------------------------------------------------- */
            document.querySelectorAll('[data-btn-spring]').forEach(function (btn) {
                var dir = btn.getAttribute('data-btn-spring') || 'right';
                var arrow = btn.querySelector('.btn-arrow');
                if (!arrow) return;
                var sp = createSpring(
                    { x: 0, y: 0 },
                    { tension: 320, friction: 18 },
                    function (v) {
                        arrow.style.transform = 'translate(' + v.x + 'px, ' + v.y + 'px)';
                    }
                );
                btn.addEventListener('mouseenter', function () {
                    if (!canHover()) return;
                    sp.start({ x: dir === 'up-right' ? 2 : 3, y: dir === 'up-right' ? -2 : 0 });
                });
                btn.addEventListener('mouseleave', function () {
                    if (!canHover()) return;
                    sp.start({ x: 0, y: 0 });
                });
            });

            document.querySelectorAll('[data-nav-lift]').forEach(function (el) {
                var trigger = el.parentElement || el;
                var sp = createSpring(
                    { y: 0 },
                    { tension: 320, friction: 22 },
                    function (v) {
                        el.style.transform = 'translateY(' + v.y + 'px)';
                    }
                );
                trigger.addEventListener('mouseenter', function () {
                    if (!canHover()) return;
                    sp.start({ y: -1.5 });
                });
                trigger.addEventListener('mouseleave', function () {
                    if (!canHover()) return;
                    sp.start({ y: 0 });
                });
            });

            document.querySelectorAll('[data-subsystem-card]').forEach(function (linkEl) {
                var cardEl = linkEl.querySelector('.subsystem-card');
                var badgeEl = linkEl.querySelector('.subsystem-badge');
                if (!cardEl || !badgeEl) return;

                var sp = createSpring(
                    { y: 0, rot: 0 },
                    { tension: 280, friction: 20 },
                    function (v) {
                        cardEl.style.transform = 'translateY(' + v.y + 'px)';
                        badgeEl.style.transform = 'rotate(' + v.rot + 'deg)';
                    }
                );
                linkEl.addEventListener('mouseenter', function () {
                    if (!canHover()) return;
                    cardEl.style.borderColor = 'rgba(96, 165, 250, 0.4)';
                    sp.start({ y: -4, rot: 45 });
                });
                linkEl.addEventListener('mouseleave', function () {
                    if (!canHover()) return;
                    cardEl.style.borderColor = '#262e3d';
                    sp.start({ y: 0, rot: 0 });
                });
            });

            document.querySelectorAll('[data-role-row]').forEach(function (linkEl) {
                var rowEl = linkEl.querySelector('.role-row');
                var badgeEl = linkEl.querySelector('.role-badge');
                if (!rowEl || !badgeEl) return;

                var sp = createSpring(
                    { alpha: 0, pl: 20, pr: 20, bx: 0 },
                    { tension: 250, friction: 25 },
                    function (v) {
                        var isDark = document.documentElement.classList.contains('dark');
                        var rgb = isDark ? '29, 35, 48' : '241, 244, 249';
                        rowEl.style.backgroundColor = 'rgba(' + rgb + ', ' + Math.max(0, Math.min(1, v.alpha)) + ')';
                        rowEl.style.paddingLeft = v.pl + 'px';
                        rowEl.style.paddingRight = v.pr + 'px';
                        badgeEl.style.transform = 'translateX(' + v.bx + 'px)';
                    }
                );
                linkEl.addEventListener('mouseenter', function () {
                    if (!canHover()) return;
                    sp.start({ alpha: 1, pl: 28, pr: 16, bx: 4 });
                });
                linkEl.addEventListener('mouseleave', function () {
                    if (!canHover()) return;
                    sp.start({ alpha: 0, pl: 20, pr: 20, bx: 0 });
                });
            });

            document.querySelectorAll('[data-footer-link]').forEach(function (linkEl) {
                var inner = linkEl.querySelector('.footer-anim-link-inner');
                if (!inner) return;
                var sp = createSpring(
                    { x: 0, opacity: 0.72 },
                    { tension: 320, friction: 22 },
                    function (v) {
                        inner.style.transform = 'translateX(' + v.x + 'px)';
                        inner.style.opacity = String(v.opacity);
                    }
                );
                linkEl.addEventListener('mouseenter', function () {
                    if (!canHover()) return;
                    sp.start({ x: 4, opacity: 1 });
                });
                linkEl.addEventListener('mouseleave', function () {
                    if (!canHover()) return;
                    sp.start({ x: 0, opacity: 0.72 });
                });
            });

            /* ----------------------------------------------------------
               Scroll-Driven Stats Count-Up (Real Measured DB Counts)
            ---------------------------------------------------------- */
            (function initStatsCountUp() {
                var items = Array.prototype.slice.call(document.querySelectorAll('[data-stat-count]')).map(function (el) {
                    return {
                        el: el,
                        target: parseInt(el.getAttribute('data-stat-count') || '0', 10)
                    };
                });
                if (!items.length) return;

                function updateCounts() {
                    var vh = window.innerHeight || 1;
                    for (var i = 0; i < items.length; i++) {
                        var item = items[i];
                        if (reducedMotion()) {
                            item.el.textContent = String(item.target);
                            continue;
                        }
                        var rect = item.el.getBoundingClientRect();
                        var startTop = vh;
                        var endTop = vh / 2 - rect.height / 2;
                        var denom = (startTop - endTop) || 1;
                        var progress = Math.max(0, Math.min(1, (startTop - rect.top) / denom));
                        item.el.textContent = String(Math.round(progress * item.target));
                    }
                }

                var lastRun = 0;
                var timer = null;
                function throttled() {
                    var now = performance.now();
                    var rem = 30 - (now - lastRun);
                    if (rem <= 0) {
                        if (timer) { clearTimeout(timer); timer = null; }
                        lastRun = now;
                        updateCounts();
                    } else if (!timer) {
                        timer = setTimeout(function () {
                            timer = null;
                            lastRun = performance.now();
                            updateCounts();
                        }, rem);
                    }
                }

                window.addEventListener('scroll', throttled, { passive: true });
                window.addEventListener('resize', throttled);
                updateCounts();
            })();

            /* ----------------------------------------------------------
               Full-Screen NavOverlay (Lumora NavMenu Pattern)
            ---------------------------------------------------------- */
            var openMenuBtn = document.getElementById('openMenuBtn');
            var navOverlayEl = null;
            var navOverlaySp = null;

            var OVERLAY_SECTIONS = [
                { idx: '01', label: 'Nguyên tắc thẩm quyền', target: 'about' },
                { idx: '02', label: 'Chuỗi đồ án liên thông', target: 'lineage' },
                { idx: '03', label: 'Bốn phân hệ trọng tâm', target: 'modules' },
                { idx: '04', label: 'Cổng phân quyền vai trò', target: 'roles' },
                { idx: '05', label: 'Thống kê & Hậu kiểm số', target: 'trust' },
                { idx: '06', label: 'Tra cứu nhanh chứng nhận', verify: true }
            ];

            function onNavKeydown(e) {
                if (e.key === 'Escape' && navOpen) closeNavOverlay();
            }

            function openNavOverlay() {
                if (navOpen) return;
                navOpen = true;
                if (openMenuBtn) openMenuBtn.setAttribute('aria-expanded', 'true');
                syncScrollLock();
                window.addEventListener('keydown', onNavKeydown);

                if (navOverlayEl) navOverlayEl.remove();

                var overlay = document.createElement('div');
                overlay.id = 'navOverlay';
                overlay.className = 'nav-overlay';
                overlay.setAttribute('role', 'dialog');
                overlay.setAttribute('aria-modal', 'true');
                overlay.setAttribute('aria-label', 'Bảng điều hướng Smart-Thesis');

                overlay.innerHTML =
                    '<div class="st-shell nav-overlay-top">' +
                        '<div class="footer-brand-head">' +
                            '<img src="assets/img/logo.png" alt="Logo CTUT">' +
                            '<span>Smart-Thesis · CTUT</span>' +
                        '</div>' +
                        '<button type="button" id="closeNavOverlayBtn" class="nav-overlay-close">' +
                            '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16M20 4 4 20"/></svg>' +
                            '<span>Đóng</span>' +
                        '</button>' +
                    '</div>' +
                    '<div class="st-shell nav-overlay-body">' +
                        '<nav aria-label="Điều hướng phân mục">' +
                            '<ul class="nav-overlay-list">' +
                                OVERLAY_SECTIONS.map(function (it, idx) {
                                    return '<li><button type="button" class="nav-overlay-item" style="transition-delay:' + (idx * 42 + 60) + 'ms" data-ov-idx="' + idx + '">' +
                                        '<span class="nav-overlay-idx mono">' + it.idx + '</span>' +
                                        '<span class="nav-overlay-lbl">' + it.label + '</span>' +
                                    '</button></li>';
                                }).join('') +
                            '</ul>' +
                        '</nav>' +
                        '<div class="nav-overlay-portals" aria-label="Truy cập trực tiếp hệ thống">' +
                            '<a href="login.php" class="nav-overlay-portal-card">' +
                                '<div><strong>Đăng nhập hệ thống</strong><span>Tự động nhận diện Sinh viên, Giảng viên, Khoa &amp; Giáo vụ</span></div>' +
                                '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#60a5fa" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>' +
                            '</a>' +
                            '<a href="enterprise_login.php" class="nav-overlay-portal-card">' +
                                '<div><strong>Cổng Doanh nghiệp B2B</strong><span>Tiếp nhận thực tập QR &amp; phiếu đánh giá BM26A</span></div>' +
                                '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#60a5fa" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>' +
                            '</a>' +
                            '<a href="register_enterprise.php" class="nav-overlay-portal-card">' +
                                '<div><strong>Đăng ký đối tác thực tập</strong><span>Kết nối tuyển dụng &amp; đặt hàng đề tài thực tập CTUT</span></div>' +
                                '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#60a5fa" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>' +
                            '</a>' +
                            '<a href="verify-e-profile.php" class="nav-overlay-portal-card">' +
                                '<div><strong>Cổng xác thực công khai</strong><span>Kiểm tra chữ ký Ed25519, giấy giới thiệu &amp; Merkle Sepolia</span></div>' +
                                '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#60a5fa" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>' +
                            '</a>' +
                        '</div>' +
                    '</div>' +
                    '<div class="st-shell nav-overlay-bottom">' +
                        '<span id="navOverlayClock" class="mono">Cần Thơ · Giờ địa phương — ' + currentClockStr + '</span>' +
                        '<a href="forgot-password.php" style="color:#93c5fd;font-weight:500;">Khôi phục mật khẩu →</a>' +
                    '</div>';

                document.body.appendChild(overlay);
                navOverlayEl = overlay;

                var closeBtn = overlay.querySelector('#closeNavOverlayBtn');
                closeBtn.addEventListener('click', closeNavOverlay);

                overlay.querySelectorAll('[data-ov-idx]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var item = OVERLAY_SECTIONS[parseInt(btn.getAttribute('data-ov-idx'), 10)];
                        closeNavOverlay();
                        if (item.verify) {
                            openVerifyModal();
                        } else if (item.target) {
                            scrollToSection(item.target);
                        }
                    });
                });

                navOverlaySp = createSpring(
                    { opacity: 0 },
                    { tension: 280, friction: 32 },
                    function (v) {
                        overlay.style.opacity = String(v.opacity);
                    }
                );
                navOverlaySp.start({ opacity: 1 });

                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        overlay.querySelectorAll('.nav-overlay-item').forEach(function (b) {
                            b.classList.add('is-entered');
                        });
                        closeBtn.focus();
                    });
                });
            }

            function closeNavOverlay() {
                if (!navOpen) return;
                navOpen = false;
                if (openMenuBtn) openMenuBtn.setAttribute('aria-expanded', 'false');
                window.removeEventListener('keydown', onNavKeydown);
                syncScrollLock();

                var closing = navOverlayEl;
                if (!closing) return;
                closing.style.pointerEvents = 'none';

                if (navOverlaySp) {
                    navOverlaySp.start({ opacity: 0 }, {
                        onRest: function () {
                            if (closing.parentNode) closing.remove();
                            if (navOverlayEl === closing) navOverlayEl = null;
                        }
                    });
                } else {
                    closing.remove();
                    navOverlayEl = null;
                }
            }

            if (openMenuBtn) openMenuBtn.addEventListener('click', openNavOverlay);

            /* ----------------------------------------------------------
               Quick Verify Modal (Real Verification Routing)
            ---------------------------------------------------------- */
            var modalBackdropEl = null;
            var modalSp = null;

            function onModalKeydown(e) {
                if (e.key === 'Escape' && modalOpen) closeVerifyModal();
            }

            function openVerifyModal(initialMode) {
                if (modalOpen) return;
                modalOpen = true;
                syncScrollLock();
                window.addEventListener('keydown', onModalKeydown);

                if (modalBackdropEl) modalBackdropEl.remove();

                var backdrop = document.createElement('div');
                backdrop.id = 'verifyModal';
                backdrop.className = 'modal-backdrop';
                backdrop.setAttribute('role', 'dialog');
                backdrop.setAttribute('aria-modal', 'true');
                backdrop.setAttribute('aria-labelledby', 'verifyModalTitle');

                var panel = document.createElement('div');
                panel.className = 'modal-panel';
                panel.addEventListener('click', function (e) { e.stopPropagation(); });
                backdrop.addEventListener('click', closeVerifyModal);

                panel.innerHTML =
                    '<button type="button" class="modal-close-btn" id="closeVerifyModalBtn" aria-label="Đóng hộp thoại">' +
                        '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4l16 16M20 4 4 20"/></svg>' +
                    '</button>' +
                    '<span class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><span>Post-fact verification · CTUT</span></span>' +
                    '<h2 id="verifyModalTitle" class="modal-title">Tra cứu chứng nhận &amp; hồ sơ hậu kiểm</h2>' +
                    '<p id="verifyModalDesc" class="modal-desc">Xác minh công khai chữ ký số Ed25519, trạng thái hiệu lực và bằng chứng Merkle trên Ethereum Sepolia mà không làm lộ dữ liệu cá nhân.</p>' +
                    '<div role="tablist" aria-label="Loại tài liệu tra cứu" style="display:grid;grid-template-columns:1fr 1fr;gap:6px;padding:4px;margin-bottom:14px;border-radius:10px;background:var(--bg-subtle);border:1px solid var(--border);">' +
                        '<button type="button" role="tab" id="verifyTabCredential" aria-selected="true" style="height:34px;border-radius:7px;border:1px solid var(--border);background:var(--bg-surface);color:var(--text-primary);font-size:12px;font-weight:600;cursor:pointer;">Chứng nhận học thuật</button>' +
                        '<button type="button" role="tab" id="verifyTabLetter" aria-selected="false" style="height:34px;border-radius:7px;border:1px solid transparent;background:transparent;color:var(--text-secondary);font-size:12px;font-weight:600;cursor:pointer;">Giấy giới thiệu thực tập</button>' +
                    '</div>' +
                    '<form id="verifyModalForm" action="verify-academic-credential.php" method="get">' +
                        '<label class="modal-field">' +
                            '<span id="verifyModalFieldLabel" class="modal-field-label">Mã xác minh chứng nhận (Verification token)</span>' +
                            '<input type="text" name="token" class="modal-input mono" placeholder="Nhập chuỗi token 64 ký tự hex..." required>' +
                        '</label>' +
                        '<div style="margin-top:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">' +
                            '<span id="verifyModalHint" class="mono" style="font-size:11px;color:var(--text-muted);">W3C VC 2.0 · Zero-PII</span>' +
                            '<button id="verifyModalSubmit" type="submit" class="btn btn-primary" style="height:40px;padding:0 18px;">Tra cứu chứng nhận →</button>' +
                        '</div>' +
                    '</form>' +
                    '<div class="modal-shortcuts">' +
                        '<a href="verify-e-profile.php" class="modal-shortcut-link">' +
                            '<span>Kiểm tra gói bằng chứng Merkle JSON (e-Profile)</span>' +
                            '<span class="mono" style="font-size:12px;color:var(--accent);white-space:nowrap;flex-shrink:0;">Mở trình kiểm tra →</span>' +
                        '</a>' +
                        '<a href="verify-letter.php" class="modal-shortcut-link">' +
                            '<span>Cổng tra cứu độc lập giấy giới thiệu thực tập</span>' +
                            '<span class="mono" style="font-size:12px;color:var(--accent);white-space:nowrap;flex-shrink:0;">Mở trang tra cứu →</span>' +
                        '</a>' +
                    '</div>';

                backdrop.appendChild(panel);
                document.body.appendChild(backdrop);
                modalBackdropEl = backdrop;

                var formEl = panel.querySelector('#verifyModalForm');
                var descEl = panel.querySelector('#verifyModalDesc');
                var labelEl = panel.querySelector('#verifyModalFieldLabel');
                var hintEl = panel.querySelector('#verifyModalHint');
                var submitEl = panel.querySelector('#verifyModalSubmit');
                var input = panel.querySelector('input[name="token"]');
                var tabCred = panel.querySelector('#verifyTabCredential');
                var tabLet = panel.querySelector('#verifyTabLetter');

                function setVerifyMode(mode) {
                    var isLetter = mode === 'letter';
                    formEl.setAttribute('action', isLetter ? 'verify-letter.php' : 'verify-academic-credential.php');
                    descEl.textContent = isLetter
                        ? 'Đối chiếu trực tiếp trạng thái phát hành hành chính của giấy giới thiệu thực tập từ cơ sở dữ liệu Khoa CNTT (không lộ dữ liệu cá nhân).'
                        : 'Xác minh công khai chữ ký số Ed25519, trạng thái hiệu lực và bằng chứng Merkle trên Ethereum Sepolia mà không làm lộ dữ liệu cá nhân.';
                    labelEl.textContent = isLetter
                        ? 'Mã tham chiếu công khai giấy giới thiệu (64 ký tự hex)'
                        : 'Mã xác minh chứng nhận (Verification token)';
                    input.setAttribute('placeholder', isLetter
                        ? 'Nhập mã SHA-256 64 ký tự hex hoặc liên kết QR...'
                        : 'Nhập chuỗi token 64 ký tự hex...');
                    hintEl.textContent = isLetter ? 'SHA-256 Public Digest · Zero-PII' : 'W3C VC 2.0 · Zero-PII';
                    submitEl.textContent = isLetter ? 'Tra cứu giấy giới thiệu →' : 'Tra cứu chứng nhận →';

                    tabCred.setAttribute('aria-selected', isLetter ? 'false' : 'true');
                    tabLet.setAttribute('aria-selected', isLetter ? 'true' : 'false');
                    tabCred.style.background = isLetter ? 'transparent' : 'var(--bg-surface)';
                    tabCred.style.borderColor = isLetter ? 'transparent' : 'var(--border)';
                    tabCred.style.color = isLetter ? 'var(--text-secondary)' : 'var(--text-primary)';
                    tabLet.style.background = isLetter ? 'var(--bg-surface)' : 'transparent';
                    tabLet.style.borderColor = isLetter ? 'var(--border)' : 'transparent';
                    tabLet.style.color = isLetter ? 'var(--text-primary)' : 'var(--text-secondary)';
                }

                tabCred.addEventListener('click', function () { setVerifyMode('credential'); input.focus(); });
                tabLet.addEventListener('click', function () { setVerifyMode('letter'); input.focus(); });
                setVerifyMode(initialMode === 'letter' ? 'letter' : 'credential');

                panel.querySelector('#closeVerifyModalBtn').addEventListener('click', closeVerifyModal);

                modalSp = createSpring(
                    { opacity: 0, y: 24 },
                    { tension: 260, friction: 30 },
                    function (v) {
                        backdrop.style.opacity = String(v.opacity);
                        panel.style.opacity = String(v.opacity);
                        panel.style.transform = 'translateY(' + v.y + 'px)';
                    }
                );
                modalSp.start({ opacity: 1, y: 0 });

                if (input) setTimeout(function () { input.focus(); }, 40);
            }

            function closeVerifyModal() {
                if (!modalOpen) return;
                modalOpen = false;
                window.removeEventListener('keydown', onModalKeydown);
                syncScrollLock();

                var closing = modalBackdropEl;
                if (!closing) return;
                closing.style.pointerEvents = 'none';
                var panel = closing.querySelector('.modal-panel');

                if (modalSp) {
                    modalSp.start({ opacity: 0, y: 16 }, {
                        onRest: function () {
                            if (closing.parentNode) closing.remove();
                            if (modalBackdropEl === closing) modalBackdropEl = null;
                        }
                    });
                } else {
                    closing.remove();
                    modalBackdropEl = null;
                }
                void panel;
            }

            /* ----------------------------------------------------------
               Global Delegated Click Routing
            ---------------------------------------------------------- */
            document.querySelectorAll('[data-scroll-to]').forEach(function (el) {
                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    var id = el.getAttribute('data-scroll-to');
                    if (id) scrollToSection(id);
                });
            });

            document.querySelectorAll('[data-open-verify]').forEach(function (el) {
                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    var mode = el.getAttribute('data-open-verify');
                    openVerifyModal(mode === 'letter' ? 'letter' : 'credential');
                });
            });
        })();
    </script>
</body>

</html>
