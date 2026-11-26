<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
checkRole('secretary');
$studentId=filter_input(INPUT_GET,'student_id',FILTER_VALIDATE_INT);
if (!$studentId || $studentId<1) { http_response_code(400); echo 'Cần mã hồ sơ hợp lệ.'; exit; }
$profileResult=ProfileBridge::getElectronicAcademicProfile((int)currentUser(),(string)currentRole(),$studentId);
if ($profileResult->isFailure()) { http_response_code($profileResult->getErrorCode()==='NOT_FOUND'?404:403); echo 'Không thể truy cập hồ sơ.'; exit; }
$page_title='Hồ sơ học thuật — Giáo vụ';
?>
<!doctype html><html lang="vi"><head><?php include __DIR__.'/../includes/student_header.php'; ?><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/e-profile.css"></head><body>
<nav class="ep-internal-nav"><span>Hồ sơ học thuật — Phạm vi giáo vụ hiện hành · chỉ đọc</span><button id="themeToggle" type="button" aria-label="Chuyển giao diện" aria-pressed="false" class="ep-button">Sáng / Tối</button></nav>
<?= ElectronicProfileView::render($profileResult->getData(),false,null,'secretary') ?>
</body></html>
