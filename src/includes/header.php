<?php
// Note: Deadline notifications run via dedicated cron container (BUG-REG-067)
$stCsrfToken = class_exists(\CsrfManager::class) ? \CsrfManager::generateToken() : '';
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlE($stCsrfToken) ?>">
  <title><?= htmlE($page_title ?? 'CTUT Thesis Management System') ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/logo.png">

  <!-- Self-hosted Fonts & Material Symbols (Plus Jakarta Sans + Inter + Material Symbols Outlined) -->
  <link href="<?= BASE_URL ?>/assets/css/fonts.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/fonts.css') ?>" rel="stylesheet" />

  <!-- Bootstrap CSS (Self-hosted local bundle, loaded before compiled Tailwind utilities) -->
  <link href="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.min.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/vendor/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet">

  <!-- Pre-compiled Tailwind CSS (Offline-first, zero runtime CDN compiler) -->
  <link href="<?= BASE_URL ?>/assets/css/tailwind-portal.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/tailwind-portal.css') ?>" rel="stylesheet" />

  <style>
    /* Base Styling */
    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }

    /* Subtle Thin Neutral Scrollbar */
    html {
      scrollbar-width: thin;
      scrollbar-color: #cbd5e1 transparent;
    }

    html.dark {
      scrollbar-color: #334155 transparent;
    }

    ::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }

    ::-webkit-scrollbar-track {
      background: transparent;
    }

    ::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 9999px;
    }

    html.dark ::-webkit-scrollbar-thumb {
      background: #334155;
    }

    .font-jakarta,
    .font-headline {
      font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
      font-synthesis-weight: none;
    }

    .material-symbols-outlined {
      font-family: 'Material Symbols Outlined';
      font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }
  </style>

  <!-- SweetAlert2 (Self-hosted local bundle) -->
  <script src="<?= BASE_URL ?>/assets/vendor/sweetalert2/sweetalert2.all.min.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
  <script>
    const Toast = Swal.mixin({
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true,
      didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer)
        toast.addEventListener('mouseleave', Swal.resumeTimer)
      }
    });

    // Global Base URL for JS
    const BASE_URL = '<?= BASE_URL ?>';

    // XSS-safe HTML escaping for dynamic DOM insertion
    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, c => map[c]);
    }
  </script>

  <link href="<?= BASE_URL ?>/assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/responsive.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/responsive.css') ?>" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/compact-ui.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/compact-ui.css') ?>" rel="stylesheet">

</head>

<body class="st-compact-scope bg-surface text-on-surface font-body leading-relaxed antialiased">
<a href="#sharedContent" class="st-skip-link">Chuyển đến nội dung chính</a>
