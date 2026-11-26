<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
checkRole('lecturer');
$renderProfileError = static function (int $code, string $title, string $message): never {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        if (function_exists('render_error_page')) {
            render_error_page($code, $title, $message, 'students.php');
        }
    }
    http_response_code($code);
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMsg = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $safeTitle . '</title>'
        . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;color:#e2e8f0;font-family:system-ui,-apple-system,sans-serif;padding:1.5rem}.card{max-width:32rem;width:100%;background:#1e293b;border:1px solid #334155;border-radius:1.5rem;padding:2rem;box-shadow:0 20px 50px rgba(0,0,0,.35)}.code{font-size:.75rem;font-weight:800;letter-spacing:.15em;color:#f87171;text-transform:uppercase}.title{margin:.5rem 0 .75rem;font-size:1.35rem;font-weight:800;color:#fff}.msg{margin:0 0 1.5rem;color:#cbd5e1;line-height:1.6}.btn{display:inline-flex;align-items:center;padding:.7rem 1.25rem;border-radius:.85rem;background:#4f46e5;color:#fff;font-weight:700;text-decoration:none;font-size:.875rem}</style>'
        . '</head><body><main class="card"><div class="code">HTTP ' . $code . '</div><h1 class="title">' . $safeTitle . '</h1><p class="msg">' . $safeMsg . '</p><a class="btn" href="students.php">Quay lại Danh sách Sinh viên</a></main></body></html>';
    exit;
};

$studentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
if (!$studentId || $studentId < 1) {
    $renderProfileError(400, 'Mã hồ sơ không hợp lệ', 'Cần cung cấp mã định danh sinh viên hợp lệ để xem hồ sơ học thuật.');
}
$profileResult = ProfileBridge::getElectronicAcademicProfile((int)currentUser(), (string)currentRole(), $studentId);
if ($profileResult->isFailure()) {
    $errCode = $profileResult->getErrorCode() === 'NOT_FOUND' ? 404 : 403;
    $errTitle = $errCode === 404 ? 'Không tìm thấy hồ sơ' : 'Không có quyền truy cập hồ sơ';
    $renderProfileError($errCode, $errTitle, 'Không thể truy cập hồ sơ. Bạn chỉ có thể xem hồ sơ sinh viên do mình hướng dẫn.');
}
$page_title = 'Hồ sơ học thuật — Cán bộ hướng dẫn';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/e-profile.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/e-profile.css') ?>">

<div class="ep-shell-canvas max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Hồ sơ học thuật điện tử — Cán bộ hướng dẫn (chỉ xem)</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hồ sơ học thuật — Cán bộ hướng dẫn</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Hồ sơ học thuật chính thức của sinh viên thuộc phạm vi hướng dẫn, chỉ hiển thị dữ liệu đã hoàn tất và xác thực nguồn gốc.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="<?= BASE_URL ?>/lecturer/students.php" class="px-4 py-2 min-h-[2.5rem] bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 font-medium rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors inline-flex items-center gap-2 text-xs shadow-sm no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                <span>Quay lại danh sách sinh viên</span>
            </a>
        </div>
    </header>

    <?php echo ElectronicProfileView::render($profileResult->getData(), false, null, 'lecturer'); ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
