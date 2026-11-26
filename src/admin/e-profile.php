<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
checkRole('admin');
$studentId=filter_input(INPUT_GET,'student_id',FILTER_VALIDATE_INT);
if (!$studentId || $studentId<1) {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page(400, 'Thiếu mã hồ sơ', 'Cần mã hồ sơ sinh viên hợp lệ để xem e-Profile.', 'dashboard.php');
    }
    http_response_code(400); echo 'Cần mã hồ sơ hợp lệ.'; exit;
}
$profileResult=ProfileBridge::getElectronicAcademicProfile((int)currentUser(),(string)currentRole(),$studentId);
if ($profileResult->isFailure()) {
    $errStatus = $profileResult->getErrorCode()==='NOT_FOUND' ? 404 : 403;
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page($errStatus, 'Không thể truy cập hồ sơ', 'Hồ sơ không tồn tại hoặc ngoài phạm vi được cấp quyền.', 'dashboard.php');
    }
    http_response_code($errStatus); echo 'Không thể truy cập hồ sơ.'; exit;
}
$page_title='Hồ sơ học thuật — nội bộ';
include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/sidebar.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/e-profile.css?v=<?= (int)@filemtime(__DIR__.'/../assets/css/e-profile.css') ?>">
<div class="ep-shell-canvas max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Hồ sơ học thuật điện tử · Phạm vi nội bộ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hồ sơ Học thuật — Phạm vi Nội bộ Được cấp quyền</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Bản ghi học thuật chính thức chỉ đọc (SCHOOL_AUTHORITATIVE) và xác minh hậu kiểm.</p>
        </div>
    </header>
    <?= ElectronicProfileView::render($profileResult->getData(),false,null,'admin') ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
