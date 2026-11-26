<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
checkRole('dean');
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
        render_error_page($errStatus, 'Không thể truy cập hồ sơ', 'Hồ sơ không tồn tại hoặc nằm ngoài phạm vi quản lý của Ban Chủ nhiệm.', 'dashboard.php');
    }
    http_response_code($errStatus); echo 'Không thể truy cập hồ sơ.'; exit;
}
$page_title='Hồ sơ học thuật — Ban Chủ nhiệm';
include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/sidebar.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/e-profile.css?v=<?= (int)@filemtime(__DIR__.'/../assets/css/e-profile.css') ?>">
<div class="ep-shell-canvas max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <nav class="ep-internal-nav"><span>Hồ sơ học thuật — Phạm vi quản lý hiện hành · chỉ đọc</span><button id="themeToggle" type="button" aria-label="Chuyển giao diện" aria-pressed="false" class="ep-button">Sáng / Tối</button></nav>
    <?= ElectronicProfileView::render($profileResult->getData(),false,null,'dean') ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
