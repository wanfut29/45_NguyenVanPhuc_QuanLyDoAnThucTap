<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;

function renderVerifyQrError(int $statusCode, string $title, string $message): never
{
    http_response_code($statusCode);
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . $safeTitle . ' | Smart-Thesis</title>'
        . '<link rel="stylesheet" href="assets/css/fonts.css">'
        . '<link rel="stylesheet" href="assets/css/tailwind-compiled.css">'
        . '<link rel="stylesheet" href="assets/css/responsive.css"></head>'
        . '<body class="min-h-screen bg-slate-50 flex items-center justify-center p-4" style="background:#f8f9fb;font-family:\'Inter\',system-ui,sans-serif;">'
        . '<div class="max-w-md w-full bg-white rounded-2xl p-6 border border-slate-200 shadow-sm text-center space-y-4">'
        . '<div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 flex items-center justify-center mx-auto">'
        . '<span class="material-symbols-outlined text-2xl" aria-hidden="true">error</span>'
        . '</div>'
        . '<h1 class="text-xl font-semibold text-slate-900" style="font-family:\'Plus Jakarta Sans\',\'Inter\',sans-serif;">' . $safeTitle . '</h1>'
        . '<p class="text-sm text-slate-600">' . $safeMessage . '</p>'
        . '<div class="pt-2 flex justify-center gap-3">'
        . '<a href="enterprise_login.php" class="px-4 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-700 text-white text-xs font-semibold">Cổng doanh nghiệp</a>'
        . '<a href="index.php" class="px-4 py-2.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold border border-slate-200">Trang chủ</a>'
        . '</div></div></body></html>';
    exit;
}

function maskPersonName(string $fullName): string
{
    $parts = preg_split('/\s+/u', trim($fullName)) ?: [];
    $masked = [];
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $first = mb_substr($part, 0, 1, 'UTF-8');
        $len = max(1, mb_strlen($part, 'UTF-8') - 1);
        $masked[] = $first . str_repeat('*', min($len, 3));
    }
    return $masked !== [] ? implode(' ', $masked) : 'Đã ẩn';
}

function maskStudentCode(string $code): string
{
    $trimmed = trim($code);
    $len = strlen($trimmed);
    if ($len <= 3) {
        return str_repeat('*', max(3, $len));
    }
    return str_repeat('*', $len - 3) . substr($trimmed, -3);
}

$token = trim((string)($_GET['token'] ?? ''));
if ($token === '' || !preg_match('/^[a-f0-9]{32,128}$/i', $token)) {
    renderVerifyQrError(400, 'Liên kết QR không hợp lệ', 'Mã QR thiếu hoặc không đúng định dạng.');
}

$data = fetchOne(
    "SELECT il.*, u.full_name, u.username AS student_code, u.department, e.name AS enterprise_name
     FROM introduction_letters il
     JOIN users u ON il.student_id = u.id
     JOIN enterprises e ON il.enterprise_id = e.id
     WHERE il.qr_token = ?
     LIMIT 1",
    [$token]
);

if (!$data) {
    renderVerifyQrError(404, 'Không tìm thấy giấy giới thiệu', 'Mã QR không tồn tại hoặc giấy giới thiệu đã bị hủy.');
}

$isAuthenticated = IdentityBridge::verifyActiveSession();
$actorUserId = $isAuthenticated ? (int)(IdentityBridge::currentUser() ?? 0) : 0;
$actorRole = $isAuthenticated ? (string)(IdentityBridge::currentRole() ?? '') : '';

$canViewFullPii = false;
$canConfirmOnboard = false;

if ($isAuthenticated && $actorUserId > 0) {
    if (in_array($actorRole, ['admin', 'secretary', 'dean'], true)) {
        $canViewFullPii = true;
        $canConfirmOnboard = true;
    } elseif ($actorRole === 'student' && (int)$data['student_id'] === $actorUserId) {
        $canViewFullPii = true;
    } elseif ($actorRole === 'enterprise') {
        try {
            $context = (new SqlEnterpriseAuthority($conn))->resolve($actorUserId);
            if ($context->enterpriseId === (int)$data['enterprise_id']) {
                $canViewFullPii = true;
                $canConfirmOnboard = true;
            }
        } catch (Throwable $e) {
            // Enterprise membership not bound/active; fall back to masked view
        }
    }
}

$displayName = $canViewFullPii ? (string)($data['full_name'] ?? '') : maskPersonName((string)($data['full_name'] ?? ''));
$displayCode = $canViewFullPii ? (string)($data['student_code'] ?? '') : maskStudentCode((string)($data['student_code'] ?? ''));
$displayDept = $canViewFullPii ? (string)($data['department'] ?? '') : 'Đã ẩn (yêu cầu đăng nhập đúng vai trò)';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác nhận tiếp nhận thực tập | Smart-Thesis</title>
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
    <link rel="stylesheet" href="assets/css/tailwind-compiled.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <style>
        :root {
            color-scheme: light;
            --qr-bg: #f8f9fb;
            --qr-sheet: #ffffff;
            --qr-subtle: #f1f4f9;
            --qr-border: #e2e8f0;
            --qr-text: #0f172a;
            --qr-secondary: #475569;
            --qr-muted: #64748b;
        }
        html.dark {
            color-scheme: dark;
            --qr-bg: #0f1117;
            --qr-sheet: #151922;
            --qr-subtle: #1d2330;
            --qr-border: #262e3d;
            --qr-text: #f1f5f9;
            --qr-secondary: #94a3b8;
            --qr-muted: #64748b;
        }
        body {
            margin: 0;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--qr-bg);
            color: var(--qr-text);
        }
        h1, h2, h3, h4, .font-headline {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
        }
        .qr-sheet {
            background: var(--qr-sheet);
            border: 1px solid var(--qr-border);
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.05);
        }
        html.dark .qr-sheet { box-shadow: none; }
        .qr-subcard {
            background: var(--qr-subtle);
            border: 1px solid var(--qr-border);
            border-radius: 12px;
        }
        .qr-btn-primary {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            height: 44px;
            border-radius: 8px;
            border: 1px solid #1d4ed8;
            background: #1d4ed8;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 140ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .qr-btn-primary:hover {
            background: #1e40af;
            border-color: #1e40af;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <main class="qr-sheet max-w-md w-full p-6 sm:p-7">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center mx-auto mb-4 bg-blue-50 text-blue-700 border border-blue-200">
                <span class="material-symbols-outlined text-2xl" aria-hidden="true">verified_user</span>
            </div>
            <h1 class="font-headline text-2xl font-semibold tracking-tight" style="color: var(--qr-text);">
                Xác thực giấy giới thiệu
            </h1>
            <p class="text-sm mt-1" style="color: var(--qr-secondary);">
                Hệ thống quản lý thực tập Smart-Thesis · CTUT
            </p>
        </div>

        <div class="space-y-3 mb-6">
            <div class="qr-subcard p-4">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <span class="text-xs font-medium" style="color: var(--qr-muted);">Sinh viên thực tập</span>
                    <?php if (!$canViewFullPii): ?>
                        <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200">PII đã che</span>
                    <?php endif; ?>
                </div>
                <p class="text-base font-semibold" style="color: var(--qr-text);"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-xs mt-1" style="color: var(--qr-secondary);">
                    MSSV: <span class="font-mono font-medium tabular-nums" style="color: var(--qr-text);"><?= htmlspecialchars($displayCode, ENT_QUOTES, 'UTF-8') ?></span>
                </p>
                <p class="text-xs mt-0.5" style="color: var(--qr-secondary);">Khoa: <?= htmlspecialchars($displayDept, ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="qr-subcard p-4">
                <span class="block text-xs font-medium mb-1" style="color: var(--qr-muted);">Đơn vị tiếp nhận</span>
                <p class="text-base font-semibold" style="color: var(--qr-text);"><?= htmlspecialchars((string)$data['enterprise_name'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <?php if (($data['status'] ?? '') !== 'issued'): ?>
            <div class="bg-rose-50 text-rose-700 p-5 rounded-xl border border-rose-200 flex flex-col items-center text-center gap-1.5">
                <span class="material-symbols-outlined text-2xl" aria-hidden="true">block</span>
                <p class="font-semibold text-sm">Giấy giới thiệu không còn hiệu lực</p>
                <p class="text-xs font-mono">Trạng thái: <?= htmlspecialchars((string)($data['status'] ?? 'unknown'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php elseif (($data['onboarded_status'] ?? '') !== 'pending'): ?>
            <div class="bg-emerald-50 text-emerald-700 p-5 rounded-xl border border-emerald-200 flex flex-col items-center text-center gap-1.5">
                <span class="material-symbols-outlined text-2xl" aria-hidden="true">task_alt</span>
                <p class="font-semibold text-sm">Đã hoàn tất tiếp nhận</p>
                <?php if (!empty($data['onboarded_at'])): ?>
                    <p class="text-xs font-mono tabular-nums"><?= date('H:i d/m/Y', strtotime((string)$data['onboarded_at'])) ?></p>
                <?php endif; ?>
            </div>
        <?php elseif ($canConfirmOnboard): ?>
            <button id="onboardBtn" type="button" class="qr-btn-primary">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">check_circle</span>
                <span>Xác nhận tiếp nhận</span>
            </button>
            <p class="text-center text-xs mt-3 leading-relaxed" style="color: var(--qr-muted);">
                Xác nhận sinh viên trên đã bắt đầu thực tập tại đơn vị tiếp nhận.
            </p>
        <?php else: ?>
            <div class="bg-blue-50 text-slate-900 p-4 rounded-xl border border-blue-200 text-center space-y-3">
                <p class="text-xs font-semibold text-blue-700">Giấy giới thiệu hợp lệ và đang chờ đơn vị tiếp nhận xác nhận.</p>
                <?php if (!$isAuthenticated): ?>
                    <p class="text-xs text-slate-600">Đăng nhập tài khoản doanh nghiệp tiếp nhận hoặc giáo vụ để xem thông tin đầy đủ và xác nhận.</p>
                    <a href="enterprise_login.php" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-700 text-white text-xs font-semibold">
                        Đăng nhập cổng doanh nghiệp
                    </a>
                <?php else: ?>
                    <p class="text-xs text-slate-600">Tài khoản hiện tại không thuộc đơn vị tiếp nhận trên giấy giới thiệu này.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php if ($canConfirmOnboard && ($data['status'] ?? '') === 'issued' && ($data['onboarded_status'] ?? '') === 'pending'): ?>
    <script>
        document.getElementById('onboardBtn')?.addEventListener('click', async function() {
            const btn = this;
            btn.disabled = true;
            btn.textContent = 'Đang xử lý...';

            try {
                const response = await fetch('api/onboard_student.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: <?= json_encode($token, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    location.reload();
                } else {
                    alert(result.message || 'Có lỗi xảy ra');
                    btn.disabled = false;
                    btn.innerHTML = '<span class="material-symbols-outlined text-lg" aria-hidden="true">check_circle</span><span>Xác nhận tiếp nhận</span>';
                }
            } catch (e) {
                alert('Lỗi kết nối máy chủ');
                btn.disabled = false;
                btn.innerHTML = '<span class="material-symbols-outlined text-lg" aria-hidden="true">check_circle</span><span>Xác nhận tiếp nhận</span>';
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
