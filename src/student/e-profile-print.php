<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
if (file_exists(__DIR__.'/../includes/error_page.php')) {
    require_once __DIR__.'/../includes/error_page.php';
}
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
checkRole('student');
$abortPrintError = static function (int $code, string $title, string $message): never {
    if (function_exists('render_error_page')) {
        render_error_page($code, $title, $message, BASE_URL . '/student/e-profile.php');
    }
    http_response_code($code);
    echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    exit;
};
if (array_key_exists('student_id',$_GET)) {
    $requested=filter_input(INPUT_GET,'student_id',FILTER_VALIDATE_INT);
    if (!$requested || $requested<1) { $abortPrintError(400, 'Tham số không hợp lệ', 'Cần mã hồ sơ sinh viên hợp lệ.'); }
    if ($requested!==(int)currentUser()) { $abortPrintError(403, 'Không đủ thẩm quyền', 'Bạn không thể truy cập bản in hồ sơ học thuật của sinh viên khác.'); }
}

$profileResult=ProfileBridge::getElectronicAcademicProfile((int)currentUser(),(string)currentRole(),(int)currentUser());
if ($profileResult->isFailure()) { $abortPrintError(403, 'Không thể truy cập hồ sơ', 'Không thể truy xuất dữ liệu hồ sơ học thuật điện tử.'); }
$credentials=\SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge::ownerCredentials((int)currentUser());
$page_title='Bản in hồ sơ học thuật';
?>
<!doctype html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= htmlE($page_title) ?></title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/fonts.css"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student-theme.css"><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/e-profile.css"></head><body>
<?= ElectronicProfileView::render($profileResult->getData(),true,$credentials) ?>
</body></html>
