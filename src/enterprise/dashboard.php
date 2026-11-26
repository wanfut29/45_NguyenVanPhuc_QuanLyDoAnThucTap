<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../controllers/EnterpriseTopicController.php';
require_once '../services/AITalentHunterService.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext=EnterpriseResourceAuthorization::context($conn);
$enterpriseId=$enterpriseContext->enterpriseId;
$page_title='Bảng điều khiển Doanh nghiệp';
$view=(new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))->dashboard($enterpriseContext->accountId);
$stats=$view['stats'];$topics=$view['topics'];$activities=$view['activities'];
$ent=$view['company'];$trust_score=$ent['trust_score']===null?null:(float)$ent['trust_score'];$is_verified=(bool)$ent['is_verified'];
// AI candidate discovery remains fail-closed and is not enabled by membership.
$aiService=new AITalentHunterService($conn);
// Fetch AI Recommendations for the latest topic
$recommendations = [];
if (!empty($topics)) {
    try {
        $recommendations = $aiService->findMatchingStudents((int)$topics[0]['id']);
    } catch (Exception $e) {
        $recommendations = [];
    }
}

$activeInternHealths = [];
$assignedInterns = fetchAll("
    SELECT i.id AS internship_id, i.student_id, u.full_name, u.username, et.title AS topic_title
    FROM enterprise_internships i
    JOIN users u ON i.student_id = u.id
    JOIN enterprise_topics et ON i.topic_id = et.id
    WHERE i.enterprise_id = ? AND i.status = 'ongoing'
    ORDER BY i.created_at DESC
    LIMIT 6
", [$enterpriseId]);
$enterpriseLetters = fetchAll("
    SELECT il.id, il.qr_token, il.batch_number, il.status, il.issued_at,
           il.onboarded_status, il.onboarded_at, il.acceptance_form_pdf,
           u.full_name AS student_name, u.username AS student_code, u.class_name,
           COALESCE(t.title, et.title) AS topic_title
    FROM introduction_letters il
    JOIN users u ON il.student_id = u.id
    LEFT JOIN registrations r ON il.registration_id = r.id
    LEFT JOIN topics t ON r.topic_id = t.id
    LEFT JOIN topic_applications ta ON il.topic_application_id = ta.id
    LEFT JOIN enterprise_topics et ON ta.topic_id = et.id
    WHERE il.enterprise_id = ? AND il.status = 'issued'
    ORDER BY (il.onboarded_status = 'pending') DESC, il.issued_at DESC, il.id DESC
    LIMIT 20
", [$enterpriseId]);
if (!empty($assignedInterns)) {
    try {
        $healthBridge = new \SmartThesis\Modules\Intelligence\Presentation\ProjectHealthBridge(null, null, $conn);
        $entIdentity = new \SmartThesis\Modules\Identity\Domain\UserIdentity(
            (int)$enterpriseContext->accountId,
            (string)($_SESSION['username'] ?? ''),
            \SmartThesis\Modules\Identity\Domain\Role::fromString('enterprise'),
            (string)($_SESSION['full_name'] ?? 'Doanh nghiệp')
        );
        foreach ($assignedInterns as $internRow) {
            $res = $healthBridge->analyzeProjectHealth(
                $entIdentity,
                (int)$internRow['student_id'],
                \SmartThesis\Modules\Intelligence\Domain\Model\ProjectHealthAssessment::TRACK_INTERNSHIP
            );
            $activeInternHealths[] = [
                'intern' => $internRow,
                'result' => $res,
            ];
        }
    } catch (\Throwable $e) {
        $activeInternHealths = [];
    }
}
$healthStatusLabels = [
    'ON_TRACK' => 'Đúng tiến độ',
    'ATTENTION' => 'Cần lưu ý',
    'AT_RISK' => 'Chậm tiến độ',
    'INSUFFICIENT_DATA' => 'Chưa đủ dữ liệu',
];
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
        <!-- Context Header -->
        <header class="flex flex-col md:items-end justify-between gap-4 pt-1 md:flex-row">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">domain</span>
                    <span>Cổng đối tác doanh nghiệp · Tổng quan B2B</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white m-0 flex items-center gap-2.5">
                    <?= htmlE($ent['name']) ?>
                    <?php if ($is_verified): ?>
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-xl" aria-label="Đã xác thực">verified</span>
                    <?php endif; ?>
                </h1>
                <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 mb-0">Tài khoản <span class="text-slate-900 dark:text-white font-medium"><?= htmlE((string)($_SESSION['full_name'] ?? $ent['name'] ?? 'Đối tác doanh nghiệp')) ?></span> đang quản lý đề tài và thực tập sinh.</p>
            </div>
            <div class="flex flex-wrap gap-2.5 shrink-0">
                <a href="intern-logbooks.php" class="px-4 py-2 min-h-[2.5rem] bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-medium rounded-lg shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-2 border border-slate-200 dark:border-slate-700 text-xs no-underline">
                    <span class="material-symbols-outlined text-[18px] text-blue-700 dark:text-blue-400" aria-hidden="true">monitoring</span>
                    Giám sát nhật ký
                </a>
                <a href="topics.php" class="px-4 py-2 min-h-[2.5rem] bg-blue-700 hover:bg-blue-600 text-white font-medium rounded-lg shadow-sm transition-colors flex items-center gap-2 border border-blue-700 text-xs no-underline">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                    Đăng đề tài mới
                </a>
            </div>
        </header>

        <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Trust Score Card -->
            <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Chỉ số tín nhiệm</span>
                    <span class="st-kpi-icon bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
                        <span class="material-symbols-outlined" aria-hidden="true">stars</span>
                    </span>
                </div>
                <div class="flex items-baseline gap-1">
                    <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $trust_score !== null ? number_format($trust_score, 1) : '—' ?></div>
                    <span class="text-slate-500 dark:text-slate-400 font-medium text-xs tabular-nums">/ 5.0</span>
                </div>
                <div class="mt-3 h-1.5 w-full bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                    <?php $trustPct = $trust_score !== null ? max(0, min(100, ($trust_score / 5) * 100)) : 0; ?>
                    <div class="h-full bg-blue-700 transition-colors" style="width: <?= $trustPct ?>%"></div>
                </div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Dựa trên phản hồi từ khoa và sinh viên</p>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đề tài thực tập</span>
                    <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                        <span class="material-symbols-outlined" aria-hidden="true">work</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$stats['total_topics'] ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Tổng số đề tài đã đăng</p>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Thực tập sinh</span>
                    <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                        <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$stats['active_interns'] ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Sinh viên đang thực tập</p>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Chờ duyệt</span>
                    <span class="st-kpi-icon bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400">
                        <span class="material-symbols-outlined" aria-hidden="true">pending_actions</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$stats['pending_applications'] ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hồ sơ ứng tuyển mới</p>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-6">
            <!-- Left Column: Introduction Letters, Topics & Activities -->
            <div class="col-span-12 lg:col-span-8 space-y-6">
                <!-- Introduction Letters & Onboarding -->
                <section class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden" aria-labelledby="entLettersHeading">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-3 bg-slate-50 dark:bg-slate-800">
                        <h2 id="entLettersHeading" class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5 m-0">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 p-1.5 bg-blue-50 dark:bg-blue-950/40 rounded-lg text-[20px]" aria-hidden="true">badge</span>
                            Giấy giới thiệu &amp; Tiếp nhận thực tập
                        </h2>
                        <span class="st-stamp"><?= count($enterpriseLetters) ?> đã phát hành</span>
                    </div>
                    <?php if (empty($enterpriseLetters)): ?>
                        <div class="px-6 py-10 text-center text-slate-500 dark:text-slate-400">
                            <span class="material-symbols-outlined text-3xl mb-2 text-slate-400" aria-hidden="true">mark_email_unread</span>
                            <p class="text-sm font-medium m-0">Chưa có giấy giới thiệu nào được phát hành cho doanh nghiệp.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[640px] text-left table-auto border-collapse">
                                <thead class="bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-500 dark:text-slate-400">
                                    <tr>
                                        <th class="px-6 py-3.5">Sinh viên</th>
                                        <th class="px-4 py-3.5">Số hiệu / Đợt</th>
                                        <th class="px-4 py-3.5">Tiếp nhận</th>
                                        <th class="px-6 py-3.5 text-right">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    <?php foreach ($enterpriseLetters as $entLetter):
                                        $isLetterOnboarded = (($entLetter['onboarded_status'] ?? 'pending') === 'onboarded');
                                    ?>
                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                            <td class="px-6 py-4">
                                                <p class="font-semibold text-sm text-slate-900 dark:text-white m-0"><?= htmlE($entLetter['student_name']) ?></p>
                                                <p class="text-xs font-mono text-slate-500 dark:text-slate-400 tabular-nums mt-0.5 mb-0">
                                                    <?= htmlE($entLetter['student_code']) ?><?= !empty($entLetter['class_name']) ? ' · ' . htmlE($entLetter['class_name']) : '' ?>
                                                </p>
                                            </td>
                                            <td class="px-4 py-4">
                                                <span class="st-stamp">#L-<?= str_pad((string)(int)$entLetter['id'], 5, '0', STR_PAD_LEFT) ?></span>
                                                <?php if (!empty($entLetter['batch_number'])): ?>
                                                    <p class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-1 mb-0"><?= htmlE($entLetter['batch_number']) ?></p>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-4">
                                                <?php if ($isLetterOnboarded): ?>
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                                        Đã tiếp nhận<?= !empty($entLetter['onboarded_at']) ? ' · ' . date('d/m/Y', strtotime((string)$entLetter['onboarded_at'])) : '' ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                        Chờ xác nhận
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                                    <a href="../api/download-letter.php?id=<?= (int)$entLetter['id'] ?>" target="_blank" class="px-3 py-2 min-h-[2.5rem] rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-medium inline-flex items-center gap-1.5 no-underline">
                                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">picture_as_pdf</span>
                                                        Xem GGT
                                                    </a>
                                                    <?php if ($isLetterOnboarded): ?>
                                                        <a href="../api/download-letter.php?id=<?= (int)$entLetter['id'] ?>&amp;doc=acceptance" target="_blank" class="px-3 py-2 min-h-[2.5rem] rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 text-xs font-semibold inline-flex items-center gap-1.5 no-underline">
                                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">assignment_turned_in</span>
                                                            Tải BM12
                                                        </a>
                                                    <?php elseif (!empty($entLetter['qr_token'])): ?>
                                                        <button type="button" data-onboard-token="<?= htmlE((string)$entLetter['qr_token']) ?>" data-student-name="<?= htmlE((string)$entLetter['student_name']) ?>" class="js-ent-onboard-btn px-3.5 py-2 min-h-[2.5rem] rounded-lg bg-blue-700 hover:bg-blue-600 text-white border-0 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check_circle</span>
                                                            Xác nhận tiếp nhận
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
                <!-- Topics Table -->
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-3 bg-slate-50 dark:bg-slate-800">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5 m-0">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 p-1.5 bg-blue-50 dark:bg-blue-950/40 rounded-lg text-[20px]" aria-hidden="true">campaign</span>
                            Đề tài đang triển khai
                        </h2>
                        <a href="topics.php" class="text-xs font-medium text-blue-700 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-slate-700 px-3 py-2 min-h-[2.5rem] inline-flex items-center rounded-lg transition-colors no-underline">Quản lý kho đề tài</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] text-left table-auto">
                            <thead class="bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-500 dark:text-slate-400">
                                <tr>
                                    <th class="px-6 py-3.5">Đề tài và yêu cầu</th>
                                    <th class="px-6 py-3.5 text-center">Ứng tuyển</th>
                                    <th class="px-6 py-3.5">Trạng thái</th>
                                    <th class="px-6 py-3.5 text-right">Chi tiết</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <?php if(empty($topics)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                                            <div class="flex flex-col items-center">
                                                <span class="material-symbols-outlined text-4xl mb-2 text-slate-400" aria-hidden="true">post_add</span>
                                                <p class="text-sm font-medium">Bạn chưa đăng đề tài nào</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach(array_slice($topics, 0, 5) as $topic): ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                        <td class="px-6 py-4">
                                            <p class="font-semibold text-sm text-slate-900 dark:text-white mb-1.5"><?= htmlE($topic['title']) ?></p>
                                            <div class="flex flex-wrap gap-1.5">
                                                <?php
                                                $skills = explode(',', $topic['skill_requirements'] ?? '');
                                                foreach(array_slice($skills, 0, 3) as $s): if(trim($s)):
                                                ?>
                                                    <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-md text-xs font-medium"><?= htmlE(trim($s)) ?></span>
                                                <?php endif; endforeach; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="inline-flex items-center justify-center px-3 py-1 bg-slate-100 dark:bg-slate-800 rounded-md font-semibold text-sm text-slate-700 dark:text-slate-200 tabular-nums">
                                                <?= $topic['applicant_count'] ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium <?= $topic['status'] === 'active' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' ?>">
                                                <span class="w-1.5 h-1.5 rounded-full <?= $topic['status'] === 'active' ? 'bg-emerald-600' : 'bg-slate-400' ?>"></span>
                                                <?= $topic['status'] === 'active' ? 'Đang mở' : ($topic['status'] === 'pending' ? 'Chờ duyệt' : 'Đã đóng') ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <a href="applications.php?topic_id=<?= (int)$topic['id'] ?>" aria-label="<?= htmlE('Xem ứng tuyển cho đề tài ' . $topic['title']) ?>" title="Xem ứng tuyển" class="st-btn-icon w-10 min-h-[2.5rem] rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-blue-700 hover:text-white transition-colors inline-flex items-center justify-center">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Activity Feed -->
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5 m-0">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 p-1.5 bg-blue-50 dark:bg-blue-950/40 rounded-lg text-[20px]" aria-hidden="true">history</span>
                            Nhật ký hoạt động
                        </h2>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <?php foreach($activities as $act): ?>
                            <div class="flex items-start gap-4 pb-4 last:pb-0 border-b last:border-0 border-slate-100 dark:border-slate-800">
                                <div class="w-10 h-10 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px] <?= $act['type'] === 'application' ? 'text-blue-700 dark:text-blue-400' : ($act['type'] === 'logbook' ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400') ?>" aria-hidden="true">
                                        <?php
                                            if($act['type'] === 'application') echo 'person_add';
                                            elseif($act['type'] === 'logbook') echo 'history_edu';
                                            else echo 'check_circle';
                                        ?>
                                    </span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-start gap-2 mb-0.5">
                                        <p class="text-sm font-semibold text-slate-900 dark:text-white truncate"><?= htmlE($act['subject']) ?></p>
                                        <span class="text-xs font-mono tabular-nums text-slate-500 dark:text-slate-400 shrink-0"><?= date('H:i · d/m', strtotime($act['event_date'])) ?></span>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                                        <?php
                                            if($act['type'] === 'application') echo 'Đã nộp đơn ứng tuyển cho';
                                            elseif($act['type'] === 'logbook') echo 'Vừa gửi báo cáo thực tập';
                                            else echo 'Bắt đầu quá trình thực tập';
                                        ?>
                                        <span class="font-medium text-slate-800 dark:text-slate-200"><?= htmlE($act['context']) ?></span>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if(empty($activities)): ?>
                                <p class="text-center text-slate-500 dark:text-slate-400 font-medium text-sm py-6">Chưa có hoạt động nào được ghi nhận</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: AI Hunter & Tips -->
            <div class="col-span-12 lg:col-span-4 space-y-6">
                <div class="bg-white dark:bg-slate-900 rounded-xl p-6 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-3 mb-5">
                        <div class="p-2.5 bg-blue-50 dark:bg-blue-950/40 rounded-lg border border-blue-200 dark:border-blue-800">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-2xl" aria-hidden="true">psychology</span>
                        </div>
                        <div>
                            <h2 class="text-base font-semibold font-headline tracking-tight m-0 text-slate-900 dark:text-white">Gợi ý ứng viên (AI)</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5 mb-0">Đối chiếu kỹ năng tham khảo</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <?php if(empty($recommendations)): ?>
                            <div class="p-4 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-center">
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium m-0">Hãy đăng đề tài để hệ thống gợi ý ứng viên</p>
                            </div>
                        <?php else: ?>
                            <?php foreach(array_slice($recommendations, 0, 3) as $rec): ?>
                            <div class="p-4 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg">
                                <div class="flex justify-between items-start mb-2.5">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-800 flex items-center justify-center font-semibold text-sm shrink-0">
                                            <?= htmlE(mb_strtoupper(mb_substr((string)$rec['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 dark:text-white text-sm truncate m-0"><?= htmlE($rec['full_name']) ?></p>
                                            <p class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-0.5 mb-0"><?= htmlE($rec['student_code']) ?></p>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-blue-700 dark:text-blue-400 font-semibold text-sm tabular-nums"><?= (int)$rec['match_score'] ?>%</span>
                                    </div>
                                </div>
                                <div class="h-1.5 w-full bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                                    <div class="h-full bg-blue-700 dark:bg-blue-500" style="width: <?= (int)$rec['match_score'] ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <a href="talent-hunter.php" class="mt-5 w-full min-h-[2.5rem] flex items-center justify-center gap-2 py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-medium text-xs transition-colors no-underline">
                        Xem toàn bộ danh sách
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                    </a>
                </div>

                <!-- Strategic Tips -->
                <div class="bg-slate-50 dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800">
                    <h3 class="font-semibold text-slate-900 dark:text-white text-sm mb-4 flex items-center gap-2.5 m-0">
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 p-1.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-[18px]" aria-hidden="true">tips_and_updates</span>
                        Hướng dẫn phối hợp
                    </h3>
                    <div class="space-y-3">
                        <div class="flex gap-3">
                            <span class="text-blue-700 dark:text-blue-400 font-mono font-semibold text-sm tabular-nums">01.</span>
                            <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">Phản hồi đơn ứng tuyển kịp thời để bảo đảm tiến độ tiếp nhận thực tập sinh.</p>
                        </div>
                        <div class="flex gap-3">
                            <span class="text-blue-700 dark:text-blue-400 font-mono font-semibold text-sm tabular-nums">02.</span>
                            <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">Cập nhật đầy đủ kỹ năng yêu cầu giúp hệ thống đối chiếu hồ sơ ứng viên phù hợp hơn.</p>
                        </div>
                        <div class="flex gap-3">
                            <span class="text-blue-700 dark:text-blue-400 font-mono font-semibold text-sm tabular-nums">03.</span>
                            <p class="text-xs text-slate-600 dark:text-slate-400 font-normal leading-relaxed">Thường xuyên trao đổi với giảng viên hướng dẫn để theo sát tiến độ sinh viên.</p>
                        </div>
                    </div>
                </div>

                <!-- Read-Only AI04 Project Health Advisory for Assigned Interns -->
                <div class="bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <h3 class="font-semibold text-slate-900 dark:text-white text-sm flex items-center gap-2 m-0">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[18px]" aria-hidden="true">monitoring</span>
                            Tiến độ thực tập sinh (AI04)
                        </h3>
                        <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700 rounded-md text-xs font-medium">AI_SUGGESTED</span>
                    </div>
                    <?php if (empty($activeInternHealths)): ?>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 py-4 text-center">Chưa có thực tập sinh đang hoạt động hoặc tín hiệu chưa khả dụng.</p>
                    <?php else: ?>
                        <div class="space-y-2.5">
                            <?php foreach ($activeInternHealths as $item):
                                $intern = $item['intern'];
                                $hRes = $item['result'];
                                $stCode = !empty($hRes['success']) && !empty($hRes['assessment'])
                                    ? (string)($hRes['assessment']['overall_status'] ?? 'INSUFFICIENT_DATA')
                                    : 'UNAVAILABLE';
                                $stLabel = $stCode === 'UNAVAILABLE' ? 'Chưa đủ liên kết' : ($healthStatusLabels[$stCode] ?? $stCode);
                                $stBadge = $stCode === 'ON_TRACK'
                                    ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800'
                                    : ($stCode === 'AT_RISK'
                                        ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800'
                                        : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700');
                            ?>
                                <div class="p-3.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-900 dark:text-white truncate"><?= htmlE($intern['full_name']) ?></p>
                                        <p class="text-xs font-mono text-slate-500 dark:text-slate-400"><?= htmlE($intern['username']) ?></p>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium border shrink-0 <?= $stBadge ?>">
                                        <?= htmlE($stLabel) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Chỉ mang tính tham khảo theo nhật ký báo cáo; không dùng chấm điểm.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<script>
document.querySelectorAll('.js-ent-onboard-btn').forEach(function (btn) {
    btn.addEventListener('click', async function () {
        const token = btn.getAttribute('data-onboard-token') || '';
        const studentName = btn.getAttribute('data-student-name') || 'sinh viên';
        if (!token) return;
        const confirmed = await Swal.fire({
            title: 'Xác nhận tiếp nhận thực tập',
            text: `Xác nhận sinh viên ${studentName} đã bắt đầu thực tập tại đơn vị?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Xác nhận',
            cancelButtonText: 'Hủy'
        });
        if (!confirmed.isConfirmed) return;

        btn.disabled = true;
        const originalText = btn.textContent;
        btn.textContent = 'Đang xử lý...';
        try {
            const resp = await fetch('../api/onboard_student.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ token: token })
            });
            const data = await resp.json();
            if (data.status === 'success') {
                await Swal.fire('Thành công', data.message || 'Xác nhận tiếp nhận thành công.', 'success');
                location.reload();
            } else {
                throw new Error(data.message || 'Không thể xác nhận tiếp nhận.');
            }
        } catch (err) {
            Swal.fire('Lỗi', err.message || 'Lỗi kết nối máy chủ.', 'error');
            btn.disabled = false;
            btn.textContent = originalText;
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
