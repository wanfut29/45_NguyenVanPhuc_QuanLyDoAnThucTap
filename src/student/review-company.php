<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../classes/CsrfManager.php';
require_once '../services/TrustScoreManager.php';
if (file_exists(__DIR__ . '/../includes/error_page.php')) {
    require_once __DIR__ . '/../includes/error_page.php';
}

checkRole(['student']);
$studentId = (int)$_SESSION['user_id'];
$page_title = 'Đánh giá doanh nghiệp';

// Lấy danh sách doanh nghiệp sinh viên đang/đã thực tập hợp lệ (không bị revoked/suspended)
$eligibleEnterprises = fetchAll("
    SELECT e.id AS enterprise_id, e.name AS enterprise_name
    FROM enterprises e
    WHERE (
        EXISTS (
            SELECT 1 FROM enterprise_internships ei
            WHERE ei.enterprise_id = e.id
              AND ei.student_id = ?
              AND ei.status IN ('approved', 'ongoing', 'completed')
        )
        OR EXISTS (
            SELECT 1 FROM introduction_letters il
            WHERE il.enterprise_id = e.id
              AND il.student_id = ?
              AND il.status = 'issued'
              AND il.onboarded_status = 'onboarded'
              AND NOT EXISTS (
                  SELECT 1 FROM enterprise_internships ei_rev
                  WHERE ei_rev.enterprise_id = il.enterprise_id
                    AND ei_rev.student_id = il.student_id
                    AND ei_rev.status IN ('revoked', 'suspended')
              )
        )
    )
    ORDER BY e.id DESC
", [$studentId, $studentId]);

$requestedEntId = isset($_GET['enterprise_id']) ? (int)$_GET['enterprise_id'] : 0;
$internship = null;
foreach ($eligibleEnterprises as $entOpt) {
    if ($requestedEntId > 0 && (int)$entOpt['enterprise_id'] === $requestedEntId) {
        $internship = $entOpt;
        break;
    }
}
if (!$internship && !empty($eligibleEnterprises)) {
    $internship = $eligibleEnterprises[0];
}

if (!$internship) {
    if (function_exists('render_error_page')) {
        render_error_page(
            403,
            'Chưa có hồ sơ thực tập doanh nghiệp',
            'Bạn cần có đợt thực tập hợp lệ (hoặc giấy giới thiệu đã cấp và tiếp nhận) trước khi gửi đánh giá ẩn danh.',
            BASE_URL . '/student/dashboard.php'
        );
    }
    http_response_code(403);
    exit('Bạn chưa có thông tin thực tập để thực hiện đánh giá.');
}

$trustManager = new TrustScoreManager($conn);
$alreadyReviewed = $trustManager->hasStudentReviewed($studentId, (int)$internship['enterprise_id']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = 'Đánh giá doanh nghiệp';
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col">
    <?php include '../includes/student_navbar.php'; ?>


<main class="flex-1 max-w-[800px] w-full mx-auto px-4 md:px-8 mt-10 pb-28 md:pb-12">
    <header class="st-page-head">
        <div class="min-w-0">
            <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">rate_review</span>
                <span>Phản hồi thực tập B2B</span>
            </p>
            <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 dark:text-white m-0">Đánh giá doanh nghiệp ẩn danh</h1>
            <p class="text-slate-500 dark:text-slate-400 font-normal text-sm mt-1.5 mb-0">Chia sẻ trải nghiệm thực tập của bạn để hỗ trợ cộng đồng sinh viên và nâng cao chất lượng kết nối.</p>
        </div>
        <div class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 rounded-lg border border-emerald-200 dark:border-emerald-800 text-xs font-medium shrink-0">
            <span class="material-symbols-outlined text-sm" aria-hidden="true">visibility_off</span> Danh tính của bạn được bảo mật
        </div>
    </header>

    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-4 p-5 bg-slate-50 dark:bg-slate-800/70 rounded-xl border border-slate-200 dark:border-slate-700">
                <div class="w-11 h-11 bg-white dark:bg-slate-900 rounded-lg flex items-center justify-center text-blue-700 dark:text-blue-400 shadow-sm border border-slate-200 dark:border-slate-700 shrink-0">
                    <span class="material-symbols-outlined" aria-hidden="true">apartment</span>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Doanh nghiệp đánh giá</p>
                    <p class="text-base font-semibold text-slate-900 dark:text-white m-0"><?= htmlE($internship['enterprise_name']) ?></p>
                </div>
            </div>

            <?php if ($alreadyReviewed): ?>
                <div class="p-5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-sm font-medium">
                    Bạn đã gửi đánh giá ẩn danh cho doanh nghiệp này rồi. Mỗi sinh viên chỉ được gửi tối đa một đánh giá cho mỗi đơn vị thực tập.
                </div>
            <?php else: ?>
            <form id="reviewForm" class="space-y-6">
                <?= CsrfManager::getFieldHtml() ?>
                <input type="hidden" name="enterprise_id" value="<?= (int)$internship['enterprise_id'] ?>">
                
                <!-- Star Rating -->
                <div class="text-center space-y-3">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">Mức độ hài lòng tổng quát</p>
                    <div class="flex justify-center gap-3 sm:gap-4" role="group" aria-label="Chọn số sao hài lòng từ 1 đến 5">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <button type="button" onclick="setRating(<?= $i ?>)" aria-label="Đánh giá <?= $i ?> sao" class="rating-star group min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400">
                                <span class="material-symbols-outlined text-[40px] text-slate-200 dark:text-slate-700 transition-colors group-hover:text-amber-400" id="star-<?= $i ?>" aria-hidden="true">star</span>
                            </button>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating" id="ratingInput" value="0">
                </div>

                <!-- Reason Type -->
                <div class="space-y-3">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">Chủ đề đánh giá chính</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <?php 
                        $reasons = [
                            'GOOD_EXPERIENCE' => 'Trải nghiệm thực tập tốt',
                            'PERSONAL' => 'Lý do cá nhân / Góp ý khác',
                            'NOT_MATCH_MAJOR' => 'Không phù hợp chuyên ngành',
                            'TOXIC_ENVIRONMENT' => 'Môi trường làm việc độc hại'
                        ];
                        foreach($reasons as $val => $label):
                            $radioId = 'reason_' . strtolower($val);
                        ?>
                            <label for="<?= $radioId ?>" class="relative flex items-center min-h-[44px] p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors focus-within:ring-2 focus-within:ring-indigo-500 has-[:checked]:bg-indigo-50 dark:has-[:checked]:bg-indigo-950/40 has-[:checked]:border-indigo-500">
                                <input id="<?= $radioId ?>" type="radio" name="reason_type" value="<?= $val ?>" class="sr-only peer" <?= $val === 'GOOD_EXPERIENCE' ? 'checked' : '' ?>>
                                <div class="w-4 h-4 rounded-full border-2 border-slate-300 dark:border-slate-600 mr-3 shrink-0 peer-checked:border-indigo-500 peer-checked:bg-blue-500 transition-colors"></div>
                                <span class="text-sm font-semibold text-slate-700 dark:text-slate-300 peer-checked:text-slate-900 dark:peer-checked:text-white"><?= $label ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Comment -->
                <div class="space-y-3">
                    <label for="reviewComment" class="block text-sm font-semibold text-slate-900 dark:text-white">Chi tiết trải nghiệm (tùy chọn)</label>
                    <textarea id="reviewComment" name="comment" rows="4" class="st-stu-control placeholder:text-slate-400" placeholder="Mô tả chi tiết hơn về trải nghiệm thực tập tại doanh nghiệp..."></textarea>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full min-h-[44px] py-3.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-sm flex items-center justify-center gap-2 transition-colors shadow-sm">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span> Gửi đánh giá ẩn danh
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script>
let currentRating = 0;

function setRating(n) {
    currentRating = n;
    document.getElementById('ratingInput').value = n;
    for(let i=1; i<=5; i++) {
        const star = document.getElementById('star-' + i);
        if(i <= n) {
            star.classList.remove('text-slate-200', 'dark:text-slate-700');
            star.classList.add('text-amber-400', 'font-fill');
            star.style.fontVariationSettings = "'FILL' 1";
        } else {
            star.classList.add('text-slate-200', 'dark:text-slate-700');
            star.classList.remove('text-amber-400');
            star.style.fontVariationSettings = "'FILL' 0";
        }
    }
}

const reviewFormEl = document.getElementById('reviewForm');
if (reviewFormEl) {
    reviewFormEl.onsubmit = async (e) => {
        e.preventDefault();
        if (currentRating === 0) {
            Swal.fire('Chú ý', 'Vui lòng chọn mức độ hài lòng bằng số sao.', 'warning');
            return;
        }

        Swal.fire({
            title: 'Đang gửi...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const formData = new FormData(e.target);
            const response = await fetch('../api/student/submit_review.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                Swal.fire('Thành công!', result.message, 'success').then(() => {
                    location.href = 'dashboard.php';
                });
            } else {
                Swal.fire('Lỗi!', result.message, 'error');
            }
        } catch (error) {
            Swal.fire('Lỗi!', 'Lỗi kết nối hệ thống.', 'error');
        }
    };
}
</script>

<?php include '../includes/student_footer.php'; ?>
</body>
</html>
