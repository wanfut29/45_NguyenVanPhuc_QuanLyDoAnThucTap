<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../config/db.php';

checkRole('enterprise');

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
EnterpriseResourceAuthorization::enforceRequest($conn);

$renderQrError = static function (int $statusCode, string $title, string $message): never {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page($statusCode, $title, $message, 'dashboard.php');
    }
    http_response_code($statusCode);
    exit($message);
};

try {
    $enterprise_id = (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))
        ->resolve((int)currentUser(), true)
        ->enterpriseId;
} catch (\DomainException $e) {
    $renderQrError(403, 'Chưa đủ quyền điểm danh', 'Doanh nghiệp chưa được xác thực hoặc tài khoản không có quyền đại diện.');
}

// C06: Giữ nguyên trạng thái fail-closed vì schema chuẩn không có bảng điểm danh check-in rời; dùng luồng QR onboarding chính thức.
$renderQrError(403, 'Chức năng check-in ngoại tuyến đã ngưng hỗ trợ', 'Vui lòng sử dụng luồng quét QR tiếp nhận sinh viên chính thức tại cổng Tiếp nhận thực tập.');

if (!isset($_GET['token'])) {
    $renderQrError(400, 'Thiếu mã QR điểm danh', 'Token điểm danh không hợp lệ hoặc đã bị thiếu.');
}

$token_raw = $_GET['token'];
$parts = explode('.', $token_raw);
if (count($parts) !== 2) {
    $renderQrError(400, 'Token không hợp lệ', 'Định dạng Token điểm danh không hợp lệ.');
}

list($payload_b64, $signature) = $parts;
$payload_json = base64_decode($payload_b64, true);
if ($payload_json === false || !preg_match('/^[a-f0-9]{64}$/', $signature)) {
    $renderQrError(400, 'Token không hợp lệ', 'Định dạng Token điểm danh không hợp lệ.');
}

$expected_sig = hash_hmac('sha256', $payload_json, SECRET_SALT);

if (!hash_equals($expected_sig, $signature)) {
    $renderQrError(403, 'Chữ ký Token không hợp lệ', 'Chữ ký Token không hợp lệ. Mã QR có thể bị giả mạo.');
}

$payload = json_decode($payload_json, true);

if (!is_array($payload)
    || !isset($payload['reg_id'], $payload['student_id'], $payload['target_type'], $payload['exp'])
    || !in_array($payload['target_type'], ['traditional', 'b2b'], true)
    || filter_var($payload['reg_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
    || filter_var($payload['student_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
    || filter_var($payload['exp'], FILTER_VALIDATE_INT) === false
) {
    $renderQrError(400, 'Dữ liệu Token không hợp lệ', 'Nội dung mã QR điểm danh không đúng cấu trúc.');
}

if (time() > $payload['exp']) {
    $expired = true;
} else {
    $expired = false;
}

$reg_id = (int)$payload['reg_id'];
$student_id = (int)$payload['student_id'];
$target_type = (string)$payload['target_type'];

$enterprise = fetchOne(
    "SELECT id FROM enterprises WHERE id = ? AND status = 'active' AND is_verified = 1",
    [$enterprise_id]
);
if (!$enterprise) {
    $renderQrError(403, 'Chưa đủ quyền điểm danh', 'Doanh nghiệp chưa được phép thực hiện điểm danh.');
}

if ($target_type === 'b2b') {
    $ownedTarget = fetchOne(
        "SELECT id FROM enterprise_internships
         WHERE id = ? AND student_id = ? AND enterprise_id = ?
           AND status IN ('ongoing', 'approved')",
        [$reg_id, $student_id, $enterprise_id]
    );
} else {
    $ownedTarget = fetchOne(
        "SELECT registration_id AS id FROM introduction_letters
         WHERE registration_id = ? AND student_id = ? AND enterprise_id = ?
           AND status IN ('pending', 'issued')
         LIMIT 1",
        [$reg_id, $student_id, $enterprise_id]
    );
}

if (!$ownedTarget) {
    $renderQrError(403, 'Không thuộc phạm vi doanh nghiệp', 'Hồ sơ thực tập không thuộc doanh nghiệp hiện tại.');
}

// Lấy thông tin sinh viên
$student = fetchOne("SELECT full_name, class_name FROM users WHERE id = ?", [$student_id]);
if ($target_type === 'b2b') {
    $reg_info = fetchOne("
        SELECT t.title, 'internship' AS type
        FROM enterprise_internships i
        JOIN enterprise_topics t ON i.topic_id = t.id
        WHERE i.id = ?
    ", [$reg_id]);
} else {
    $reg_info = fetchOne("
        SELECT t.title, t.type
        FROM registrations r
        JOIN topics t ON r.topic_id = t.id
        WHERE r.id = ?
    ", [$reg_id]);
}

if (!$student || !$reg_info) {
    $renderQrError(404, 'Không tìm thấy hồ sơ', 'Không tìm thấy thông tin đăng ký thực tập.');
}

$page_title = 'Xác nhận Điểm danh Thực tập';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:items-center justify-between gap-4 pt-1 lg:flex-row">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">qr_code_scanner</span>
                <span>Điểm danh thực tập tại đơn vị</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Xác nhận điểm danh thực tập</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Xác nhận vị trí GPS và thời gian có mặt của thực tập sinh tại doanh nghiệp.</p>
        </div>
    </header>

    <div class="bg-white dark:bg-slate-900 max-w-md mx-auto w-full rounded-xl shadow-sm overflow-hidden border border-slate-200 dark:border-slate-800">
        <div class="bg-slate-900 p-6 text-center text-white border-b border-slate-800">
            <span class="material-symbols-outlined text-3xl mb-2 text-blue-400" aria-hidden="true">how_to_reg</span>
            <h2 class="text-lg font-semibold tracking-tight m-0 text-white">Phiếu điểm danh QR</h2>
            <p class="text-slate-400 text-xs mt-1">Đối chiếu chữ ký HMAC-SHA256 hợp lệ</p>
        </div>

        <div class="p-6">
            <?php if ($expired): ?>
                <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-400 p-4 rounded-lg flex items-start gap-3">
                    <span class="material-symbols-outlined" aria-hidden="true">error</span>
                    <div>
                        <p class="font-semibold text-sm">Mã QR đã hết hạn</p>
                        <p class="text-xs mt-1">Mã chỉ có hiệu lực trong 15 phút. Vui lòng yêu cầu sinh viên tạo mã mới.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="space-y-4 mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-slate-500" aria-hidden="true">person</span>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sinh viên</p>
                            <p class="font-semibold text-slate-900 dark:text-white"><?= htmlspecialchars($student['full_name']) ?> <span class="text-xs font-normal text-slate-500">(<?= htmlspecialchars($student['class_name']) ?>)</span></p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-slate-500" aria-hidden="true">work</span>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Đề tài / Vị trí</p>
                            <p class="font-medium text-sm text-slate-800 dark:text-slate-200 line-clamp-2"><?= htmlspecialchars($reg_info['title']) ?></p>
                        </div>
                    </div>
                </div>

                <div id="location-status" class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 rounded-lg mb-6 text-amber-800 dark:text-amber-300 text-sm flex items-center gap-3">
                    <span class="material-symbols-outlined animate-spin" aria-hidden="true">sync</span>
                    <span>Đang lấy vị trí GPS của bạn...</span>
                </div>

                <form id="checkin-form" method="POST" action="api_process_checkin.php" class="hidden">
                    <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token_raw) ?>">
                    <input type="hidden" name="latitude" id="lat" value="">
                    <input type="hidden" name="longitude" id="lng" value="">

                    <button type="submit" id="btn-confirm" class="w-full min-h-[44px] py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-medium text-sm transition-colors shadow-sm flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span> Xác nhận sinh viên có mặt
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!$expired): ?>
            const statusDiv = document.getElementById('location-status');
            const form = document.getElementById('checkin-form');
            const latInput = document.getElementById('lat');
            const lngInput = document.getElementById('lng');

            if ("geolocation" in navigator) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        latInput.value = position.coords.latitude;
                        lngInput.value = position.coords.longitude;
                        statusDiv.className = "bg-emerald-50 border border-emerald-200 p-4 rounded-xl mb-6 text-emerald-800 text-sm flex items-center gap-3";
                        statusDiv.innerHTML = '<span class="material-symbols-outlined">location_on</span><span>Đã lấy được vị trí GPS. Bạn có thể xác nhận.</span>';
                        form.classList.remove('hidden');
                    },
                    function(error) {
                        statusDiv.className = "bg-red-50 border border-red-200 p-4 rounded-xl mb-6 text-red-800 text-sm flex items-start gap-3";
                        let msg = "Không thể lấy vị trí.";
                        if (error.code === error.PERMISSION_DENIED) {
                            msg = "Bạn đã từ chối quyền truy cập vị trí. Hệ thống bắt buộc phải có GPS để xác nhận điểm danh.";
                        }
                        statusDiv.innerHTML = '<span class="material-symbols-outlined">location_disabled</span><div><p class="font-bold">Lỗi GPS</p><p class="text-xs mt-1">'+msg+'</p></div>';
                        
                        // Cho phép submit nhưng không có tọa độ (sẽ đánh dấu suspicious)
                        form.classList.remove('hidden');
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            } else {
                statusDiv.innerHTML = "Trình duyệt của bạn không hỗ trợ định vị GPS.";
                form.classList.remove('hidden');
            }

            form.addEventListener('submit', function(e) {
                const btn = document.getElementById('btn-confirm');
                btn.innerHTML = '<span class="material-symbols-outlined animate-spin">sync</span> Đang xử lý...';
                btn.classList.add('opacity-75', 'cursor-not-allowed');
            });
            <?php endif; ?>
        });
    </script>
</div>
<?php include '../includes/footer.php'; ?>
