<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/TrustScoreManager.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);
$enterpriseId = $enterpriseContext->enterpriseId;

$trustManager = new TrustScoreManager($conn);
$page_title = 'Phản hồi & Trust Score';

$reviews = [];
$trust_score = null;
$error_msg = null;

try {
    // Lấy thông tin Trust Score
    $ent = fetchOne("SELECT * FROM enterprises WHERE id = ?", [$enterpriseId]);
    $trust_score = (isset($ent['trust_score']) && $ent['trust_score'] !== null) ? (float)$ent['trust_score'] : null;

    // Lấy danh sách đánh giá ẩn danh
    $reviews = fetchAll("
        SELECT * FROM enterprise_reviews 
        WHERE enterprise_id = ? 
        ORDER BY created_at DESC
    ", [$enterpriseId]);
} catch (Exception $e) {
    $error_msg = "Hệ thống đánh giá đang được khởi tạo. Vui lòng chạy cập nhật cơ sở dữ liệu.";
}

$totalReviews = count($reviews);
$ratingSum = 0;
$ratedCount = 0;
$positiveRatingCount = 0;
$goodExperienceCount = 0;
foreach ($reviews as $rv) {
    if (isset($rv['rating']) && $rv['rating'] !== null) {
        $rVal = (int)$rv['rating'];
        $ratingSum += $rVal;
        $ratedCount++;
        if ($rVal >= 4) {
            $positiveRatingCount++;
        }
    }
    if (($rv['reason_type'] ?? '') === 'GOOD_EXPERIENCE') {
        $goodExperienceCount++;
    }
}
$positivePct = $ratedCount > 0 ? round(($positiveRatingCount / $ratedCount) * 100) : null;
$goodExpPct = $totalReviews > 0 ? round(($goodExperienceCount / $totalReviews) * 100) : null;
$avgReviewScore = $ratedCount > 0 ? round($ratingSum / $ratedCount, 2) : null;
$reasonLabels = [
    'NOT_MATCH_MAJOR' => 'Chưa phù hợp chuyên ngành',
    'TOXIC_ENVIRONMENT' => 'Môi trường chưa phù hợp',
    'PERSONAL' => 'Lý do cá nhân',
    'GOOD_EXPERIENCE' => 'Trải nghiệm tích cực',
];
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
<header class="flex flex-col lg:items-center justify-between gap-4 pt-1 lg:flex-row">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">reviews</span>
            <span>Uy tín doanh nghiệp và phản hồi</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white m-0">Phản hồi và chỉ số tín nhiệm</h1>
        <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 mb-0">Theo dõi độ uy tín của doanh nghiệp dựa trên trải nghiệm thực tế của sinh viên thực tập.</p>
    </div>
</header>

<div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng phản hồi</span>
            <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                <span class="material-symbols-outlined" aria-hidden="true">forum</span>
            </span>
        </div>
        <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalReviews ?></div>
        <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Đánh giá ẩn danh từ thực tập sinh</p>
    </div>

    <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Điểm trung bình</span>
            <span class="st-kpi-icon bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
                <span class="material-symbols-outlined" aria-hidden="true">star</span>
            </span>
        </div>
        <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $avgReviewScore !== null ? number_format($avgReviewScore, 2) : 'Chưa có dữ liệu' ?></div>
        <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Trung bình các lượt chấm sao</p>
    </div>

    <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tích cực (4–5 sao)</span>
            <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                <span class="material-symbols-outlined" aria-hidden="true">thumb_up</span>
            </span>
        </div>
        <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$positiveRatingCount ?></div>
        <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Số phản hồi đánh giá từ 4 sao trở lên</p>
    </div>

    <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
        <div class="st-kpi-head">
            <span class="st-kpi-label text-xs font-medium text-slate-400">Chỉ số tín nhiệm</span>
            <span class="st-kpi-icon bg-white/10 text-blue-400">
                <span class="material-symbols-outlined" aria-hidden="true">workspace_premium</span>
            </span>
        </div>
        <div class="st-kpi-value text-white font-headline tabular-nums"><?= $trust_score !== null ? number_format($trust_score, 1) . ' / 5.0' : 'Chưa đánh giá' ?></div>
        <p class="st-kpi-sub text-slate-400">Chỉ số tín nhiệm doanh nghiệp hiện hành</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 min-w-0">
    <!-- Trust Score Breakdown -->
    <div class="lg:col-span-4 space-y-5 min-w-0">
        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 text-center">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-4">Chỉ số tín nhiệm hiện tại</p>
            <div class="relative inline-block mb-4">
                <?php $arcProgress = $trust_score !== null ? max(0, min(1, $trust_score / 5)) : 0; ?>
                <svg class="w-36 h-36 transform -rotate-90" viewBox="0 0 160 160">
                    <circle cx="80" cy="80" r="66" stroke="currentColor" stroke-width="12" fill="transparent" class="text-slate-100 dark:text-slate-700" />
                    <circle cx="80" cy="80" r="66" stroke="currentColor" stroke-width="12" fill="transparent" stroke-dasharray="<?= round(2 * pi() * 66, 2) ?>" stroke-dashoffset="<?= round((2 * pi() * 66) * (1 - $arcProgress), 2) ?>" class="<?= $trust_score !== null ? 'text-blue-700 dark:text-blue-400' : 'text-slate-200 dark:text-slate-700' ?>" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <?php if ($trust_score !== null): ?>
                        <span class="text-3xl font-semibold text-slate-900 dark:text-white font-mono tabular-nums"><?= number_format($trust_score, 1) ?></span>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">/ 5.0</span>
                    <?php else: ?>
                        <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 px-3">Chưa đánh giá</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex justify-center gap-1.5">
                <?php for($i=1; $i<=5; $i++): ?>
                    <span class="material-symbols-outlined text-[20px] <?= ($trust_score !== null && $i <= round($trust_score)) ? 'text-amber-500' : 'text-slate-200 dark:text-slate-700' ?>" aria-hidden="true">star</span>
                <?php endfor; ?>
            </div>
            <p class="mt-4 text-xs text-slate-500 dark:text-slate-400 font-normal leading-relaxed px-2">
                <?= $totalReviews > 0
                    ? ('Tổng hợp từ ' . $totalReviews . ' phản hồi thực tế của sinh viên' . ($avgReviewScore !== null ? (' (TB phản hồi: ' . number_format($avgReviewScore, 1) . '/5.0).') : '.'))
                    : 'Chưa có phản hồi sinh viên trong bảng enterprise_reviews; điểm hiển thị là mức khởi tạo mặc định trên hồ sơ doanh nghiệp.' ?>
            </p>
        </div>

        <div class="bg-slate-900 rounded-xl p-6 text-white border border-slate-800 shadow-sm">
            <h2 class="text-xs font-medium text-slate-400 mb-4">Tổng hợp phản hồi thực tế</h2>
            <?php if ($totalReviews > 0): ?>
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between text-xs font-medium mb-1.5">
                            <span>Đánh giá 4–5 sao</span>
                            <span class="font-mono tabular-nums"><?= $positivePct !== null ? ($positivePct . '%') : 'Chưa có dữ liệu' ?></span>
                        </div>
                        <div class="h-1.5 w-full bg-white/10 rounded-full overflow-hidden">
                            <div class="h-full bg-blue-600" style="width: <?= $positivePct !== null ? (int)$positivePct : 0 ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs font-medium mb-1.5">
                            <span>Phản hồi trải nghiệm tốt</span>
                            <span class="font-mono tabular-nums"><?= $goodExpPct !== null ? ($goodExpPct . '%') : 'Chưa có dữ liệu' ?></span>
                        </div>
                        <div class="h-1.5 w-full bg-white/10 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-400" style="width: <?= $goodExpPct !== null ? (int)$goodExpPct : 0 ?>%"></div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-4 rounded-lg bg-white/5 border border-white/10 text-xs text-slate-300 leading-relaxed">
                    Chưa có đủ đánh giá từ sinh viên trong bảng <code class="text-emerald-300">enterprise_reviews</code> để tổng hợp phân tích môi trường.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Anonymous Reviews List -->
    <div class="lg:col-span-8 min-w-0">
        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white m-0">Danh sách đánh giá ẩn danh</h2>
            </div>
            <div class="p-6 space-y-4">
                <?php if ($error_msg): ?>
                    <div class="p-6 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-xl text-center">
                        <span class="material-symbols-outlined text-amber-600 text-3xl mb-3" aria-hidden="true">database_off</span>
                        <p class="text-amber-800 dark:text-amber-300 font-semibold text-sm"><?= htmlE($error_msg) ?></p>
                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1.5">Vui lòng chạy script: <code>php scratch/migrate_reviews.php</code></p>
                    </div>
                <?php elseif (empty($reviews)): ?>
                    <div class="text-center py-14">
                        <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-5xl mb-3" aria-hidden="true">chat_bubble</span>
                        <p class="text-slate-500 dark:text-slate-400 font-medium text-sm">Chưa có đánh giá nào từ sinh viên.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($reviews as $review): ?>
                        <div class="p-5 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 transition-colors">
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex gap-1">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                        <span class="material-symbols-outlined text-sm <?= $i <= $review['rating'] ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600' ?>" aria-hidden="true">star</span>
                                    <?php endfor; ?>
                                </div>
                                <span class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400"><?= date('d/m/Y', strtotime($review['created_at'])) ?></span>
                            </div>
                            <div class="mb-2.5">
                                <?php $rKey = (string)($review['reason_type'] ?? ''); ?>
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-medium <?= $rKey === 'TOXIC_ENVIRONMENT' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800' : 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700' ?>">
                                    <?= htmlE($reasonLabels[$rKey] ?? str_replace('_', ' ', $rKey)) ?>
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-200 leading-relaxed font-normal">"<?= htmlE($review['comment']) ?>"</p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>
