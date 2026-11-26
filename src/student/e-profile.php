<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
if (file_exists(__DIR__ . '/../includes/error_page.php')) {
    require_once __DIR__ . '/../includes/error_page.php';
}
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;

checkRole('student');

$abortEProfile = static function (int $code, string $title, string $message): never {
    if (function_exists('render_error_page')) {
        render_error_page($code, $title, $message, BASE_URL . '/student/dashboard.php');
    }
    http_response_code($code);
    echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    exit;
};

if (array_key_exists('student_id', $_GET)) {
    $requested = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
    if (!$requested || $requested < 1) {
        $abortEProfile(400, 'Mã hồ sơ không hợp lệ', 'Cần cung cấp mã hồ sơ sinh viên hợp lệ.');
    }
    if ($requested !== (int)currentUser()) {
        $abortEProfile(403, 'Không đủ thẩm quyền', 'Bạn không thể truy cập hồ sơ học thuật điện tử của sinh viên khác.');
    }
}

$profileResult = ProfileBridge::getElectronicAcademicProfile((int)currentUser(), (string)currentRole(), (int)currentUser());
if ($profileResult->isFailure()) {
    $abortEProfile(403, 'Không thể truy cập hồ sơ', 'Không thể truy xuất dữ liệu hồ sơ học thuật điện tử.');
}

$credentials = \SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge::ownerCredentials((int)currentUser());
$page_title = 'Hồ sơ học thuật điện tử';
?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <?php include __DIR__ . '/../includes/student_header.php'; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/e-profile.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/e-profile.css') ?>">
</head>
<body class="text-slate-900 dark:text-slate-100 antialiased min-h-screen flex flex-col transition-colors duration-200 bg-slate-100 dark:bg-slate-950">

    <!-- Navbar Glassmorphism -->
    <?php include __DIR__ . '/../includes/student_navbar.php'; ?>

    <!-- Main Electronic Profile View -->
    <div class="ep-shell-canvas flex-1 w-full">
        <?= ElectronicProfileView::render($profileResult->getData(), false, $credentials); ?>
    </div>

    <!-- Unified System Footer -->
    <?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
