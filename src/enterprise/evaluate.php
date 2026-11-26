<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$realEntId = $enterpriseContext->enterpriseId;
if (isset($_GET['id'])) EnterpriseResourceAuthorization::ownedInternship($conn, (int)$_GET['id']);

$action = $_GET['action'] ?? 'list';

if ($action === 'submit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect('evaluate.php');
    }
    $internshipId = (int)($_POST['internship_id'] ?? 0);
    EnterpriseResourceAuthorization::ownedInternship($conn, $internshipId);
    $scores = [];
    for ($i = 1; $i <= 13; $i++) {
        $rawVal = $_POST["criteria_$i"] ?? null;
        if (!is_numeric($rawVal)) {
            setFlash('error', 'Vui lòng nhập đầy đủ 13 tiêu chí đánh giá hợp lệ (0 - 10).');
            redirect('evaluate.php?action=form&id=' . $internshipId);
        }
        $scores[$i] = round((float)$rawVal, 2);
    }
    $comment = trim((string)($_POST['comment'] ?? ''));
    
    try {
        (new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn))
            ->evaluate($enterpriseContext->accountId, $internshipId, $scores, $comment);
    } catch (\InvalidArgumentException $e) {
        setFlash('error', $e->getMessage());
        redirect('evaluate.php?action=form&id=' . $internshipId);
    } catch (\DomainException $e) {
        if ($e->getMessage() === 'EVALUATION_ALREADY_EXISTS') {
            setFlash('error', 'Hồ sơ thực tập này đã được đánh giá và khóa trước đó.');
            redirect('evaluate.php');
        }
        if ($e->getMessage() === 'EVALUATION_STAGE_REQUIRED') {
            setFlash('error', 'Hồ sơ chưa đủ điều kiện hoặc chưa ở giai đoạn đang thực tập / đã nộp báo cáo để chấm điểm.');
            redirect('evaluate.php?action=form&id=' . $internshipId);
        }
        EnterpriseResourceAuthorization::deny();
    }
    header("Location: evaluate.php?msg=success");
    exit;
}

// List students (including both linked registrations and pure-B2B internships)
$students = $conn->prepare("
    SELECT ei.id as internship_id, u.full_name as student_name, u.username as student_code,
           COALESCE(et.title, t.title, 'Thực tập doanh nghiệp') as topic_title, ee.total_score
    FROM enterprise_internships ei
    JOIN users u ON ei.student_id = u.id
    LEFT JOIN enterprise_topics et ON et.id = ei.topic_id
    LEFT JOIN registrations r ON r.id = ei.registration_id
    LEFT JOIN topics t ON r.topic_id = t.id
    LEFT JOIN enterprise_evaluations ee ON ee.id = (
        SELECT MAX(id) FROM enterprise_evaluations WHERE internship_id = ei.id
    )
    WHERE ei.enterprise_id = ?
    ORDER BY ei.id DESC
");
$students->execute([$realEntId]);
$studentList = $students->fetchAll(PDO::FETCH_ASSOC);

$totalInternsCount = count($studentList);
$evaluatedCount = 0;
$scoreSum = 0.0;
foreach ($studentList as $stRow) {
    if ($stRow['total_score'] !== null && $stRow['total_score'] !== '') {
        $evaluatedCount++;
        $scoreSum += (float)$stRow['total_score'];
    }
}
$pendingEvalCount = max(0, $totalInternsCount - $evaluatedCount);
$avgEvalScore = $evaluatedCount > 0 ? round($scoreSum / $evaluatedCount, 2) : null;

$page_title = 'Đánh giá Sinh viên Thực tập (BM 2.6.a)';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <!-- 1. Page Header Command Deck -->
    <header class="flex flex-col lg:items-center justify-between gap-4 pt-1 lg:flex-row">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">fact_check</span>
                <span>Đánh giá thực tập doanh nghiệp · BM 2.6.a</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Đánh giá sinh viên thực tập (BM 2.6.a)</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Chấm điểm 13 tiêu chí thực tập doanh nghiệp theo biểu mẫu quy chuẩn QĐ-369.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="evaluations.php" class="px-4 py-2 min-h-[2.5rem] bg-blue-700 hover:bg-blue-600 text-white font-medium rounded-lg transition-colors inline-flex items-center gap-2 text-xs shadow-sm no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span>
                <span>Chấm điểm và ký số PKI</span>
            </a>
        </div>
    </header>

    <!-- 2. 4-Column KPI Row -->
    <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tổng thực tập sinh</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalInternsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hồ sơ liên kết đề tài học thuật</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã đánh giá</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$evaluatedCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Phiếu BM 2.6.a đã ghi nhận điểm</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Chờ chấm điểm</span>
                <span class="st-kpi-icon bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
                    <span class="material-symbols-outlined" aria-hidden="true">pending_actions</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$pendingEvalCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hồ sơ đang chờ doanh nghiệp chấm</p>
        </div>

        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Điểm TB đánh giá</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">workspace_premium</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= $avgEvalScore !== null ? number_format($avgEvalScore, 2) : 'Chưa có dữ liệu' ?></div>
            <p class="st-kpi-sub text-slate-400">Điểm quy đổi trọng số 13 tiêu chí BM 2.6.b</p>
        </div>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'success'): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 rounded-lg p-4 flex items-center gap-3 shadow-sm text-xs font-medium">
            <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
            <span>Đã lưu phiếu đánh giá sinh viên thực tập thành công.</span>
        </div>
    <?php endif; ?>

    <!-- 3. Main Content / Table Envelope or Evaluation Form -->
    <?php if ($action === 'list'): ?>
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden p-5">
            <div class="table-responsive overflow-x-auto no-scrollbar">
                <table class="w-full min-w-[680px] text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-500 dark:text-slate-400">
                            <th class="py-3 px-4">Sinh viên</th>
                            <th class="py-3 px-4">MSSV</th>
                            <th class="py-3 px-4">Đề tài</th>
                            <th class="py-3 px-4">Điểm đánh giá</th>
                            <th class="py-3 px-4 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <?php if (empty($studentList)): ?>
                            <tr>
                                <td colspan="5" class="py-12 px-4 text-center text-slate-500 dark:text-slate-400 font-medium">
                                    Chưa có sinh viên thực tập trong danh sách đánh giá.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($studentList as $s): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                <td class="py-3.5 px-4 font-semibold text-slate-900 dark:text-white"><?= htmlspecialchars((string)$s['student_name']) ?></td>
                                <td class="py-3.5 px-4 font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums"><?= htmlspecialchars((string)$s['student_code']) ?></td>
                                <td class="py-3.5 px-4 text-slate-700 dark:text-slate-200"><?= htmlspecialchars((string)$s['topic_title']) ?></td>
                                <td class="py-3.5 px-4">
                                    <?php if ($s['total_score'] !== null && $s['total_score'] !== ''): ?>
                                        <span class="rounded-md px-2.5 py-0.5 text-xs font-mono font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 tabular-nums">
                                            <?= number_format((float)$s['total_score'], 2) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="rounded-md px-2.5 py-0.5 text-xs font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                            Chưa chấm
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="evaluate.php?action=form&id=<?= (int)$s['internship_id'] ?>" class="min-h-[2.5rem] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-700 hover:bg-blue-600 text-white transition-colors text-xs font-medium no-underline">
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit_note</span>
                                        <span>Đánh giá</span>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php elseif ($action === 'form'):
        $id = (int)$_GET['id'];
        $criteria = \SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::CRITERIA_LABELS;
    ?>
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden p-6">
            <form method="POST" action="evaluate.php?action=submit" class="space-y-6">
                <?= CsrfManager::getFieldHtml() ?>
                <input type="hidden" name="internship_id" value="<?= (int)$id ?>">
                <div class="border-b border-slate-200 dark:border-slate-800 pb-4 flex items-center justify-between gap-3 flex-wrap">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline m-0">Bảng tiêu chí đánh giá (13 tiêu chí BM 2.6.a/b)</h2>
                    <span class="rounded-md px-2.5 py-0.5 text-xs font-mono font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700">Hồ sơ #<?= (int)$id ?></span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <?php foreach ($criteria as $num => $label): ?>
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex flex-col justify-between gap-2.5">
                            <label for="eval-criteria-<?= (int)$num ?>" class="text-xs font-medium text-slate-800 dark:text-slate-200"><?= (int)$num ?>. <?= htmlspecialchars($label) ?></label>
                            <select id="eval-criteria-<?= (int)$num ?>" name="criteria_<?= (int)$num ?>" class="w-full px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none" required>
                                <option value="10">Giỏi (8.5 - 10)</option>
                                <option value="8.4">Khá (7.0 - 8.4)</option>
                                <option value="6.9">Trung bình (4.0 - 6.9)</option>
                                <option value="3.9">Kém (&lt; 4.0)</option>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div>
                    <label for="eval-comment-text" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-2">Nhận xét chung của đơn vị thực tập</label>
                    <textarea id="eval-comment-text" name="comment" rows="4" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-normal text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none" placeholder="Nhập nhận xét về năng lực, kỷ luật và kết quả công việc..."></textarea>
                </div>
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button type="submit" class="min-h-[2.5rem] px-5 py-2 rounded-lg bg-blue-700 hover:bg-blue-600 text-white transition-colors text-xs font-medium border border-blue-700 cursor-pointer inline-flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
                        <span>Gửi đánh giá</span>
                    </button>
                    <a href="evaluate.php" class="min-h-[2.5rem] px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 transition-colors text-xs font-medium no-underline inline-flex items-center gap-1.5 border border-slate-200 dark:border-slate-700">
                        <span>Hủy</span>
                    </a>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
