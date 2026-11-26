<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/NotificationService.php';
require_once '../controllers/EnterpriseTopicController.php';
require_once '../services/AITalentHunterService.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    http_response_code(403);
    header('Content-Type: application/json');
    exit(json_encode(['success' => false, 'error' => 'CSRF_REQUIRED']));
}

try {
    $entContext = (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))->resolve((int)currentUser());
    $enterpriseId = $entContext->enterpriseId;
} catch (DomainException $e) {
    http_response_code(403);
    header('Content-Type: application/json');
    exit(json_encode(['success' => false, 'error' => 'B2B_IDENTITY_MAPPING_REQUIRES_DOMAIN_DECISION']));
}

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

$aiService = new AITalentHunterService($conn);
$page_title = 'AI Talent Hunter';

// Xử lý gửi lời mời (Invite)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'invite') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('error', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect("talent-hunter.php?topic_id=" . ((int)($_POST['topic_id'] ?? 0)));
    }
    $studentId = (int)$_POST['student_id'];
    $topicId = (int)$_POST['topic_id'];
    
    try {
        $topicTitle = fetchOne("SELECT title FROM enterprise_topics WHERE id = ? AND enterprise_id = ?", [$topicId, $enterpriseId])['title'] ?? null;
        if (!$topicTitle) {
            throw new Exception("Bạn không có quyền gửi lời mời cho đề tài này.");
        }
        $optInSetting = fetchOne(
            "SELECT setting_value FROM system_settings WHERE setting_key = CONCAT('optin_b2b_candidate_', ?) AND setting_value = '1'",
            [$studentId]
        );
        $validStudent = fetchOne("SELECT id FROM users WHERE id = ? AND role = 'student' AND is_active = 1 AND account_status = 'active' AND deleted_at IS NULL AND is_deleted = 0", [$studentId]);
        if (!$optInSetting || !$validStudent) {
            throw new Exception("Sinh viên chưa bật Opt-in chia sẻ hồ sơ với Doanh nghiệp.");
        }
        $entRow = fetchOne("SELECT name FROM enterprises WHERE id = ?", [$enterpriseId]);
        $entName = (string)($entRow['name'] ?? 'Doanh nghiệp đối tác');
        
        $msg = "Doanh nghiệp $entName vừa xem hồ sơ năng lực của bạn thông qua AI Talent Hunter và gửi lời mời bạn xem xét ứng tuyển vào đề tài: $topicTitle";
        
        NotificationService::send($studentId, 'info', 'Doanh nghiệp gửi lời mời ứng tuyển đề tài!', $msg, "student/topics.php?source=b2b");
        
        setFlash('success', 'Đã gửi lời mời ứng tuyển đến sinh viên thành công!');
    } catch (Exception $e) {
        $error = 'Lỗi: ' . $e->getMessage();
        setFlash('error', $error);
    }
    redirect("talent-hunter.php?topic_id=$topicId");
}

$topics = fetchAll("
    SELECT id, title, skills_vector FROM enterprise_topics WHERE enterprise_id = ? ORDER BY id DESC
", [$enterpriseId]);
$selectedTopicId = isset($_GET['topic_id']) ? (int)$_GET['topic_id'] : ($topics[0]['id'] ?? 0);

$candidates = [];
$topicData = null;
$matchMeta = ['mode' => 'STANDBY', 'provider' => 'none', 'vector_synced' => false, 'degraded_reason' => null];
if ($selectedTopicId > 0) {
    try {
        $topicData = fetchOne("SELECT * FROM enterprise_topics WHERE id = ? AND enterprise_id = ?", [$selectedTopicId, $enterpriseId]);
        if ($topicData) {
            $candidates = $aiService->findMatchingStudents($selectedTopicId);
            $matchMeta = $aiService->getLastMatchMeta();
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
        <header class="flex flex-col md:items-end justify-between gap-4 pt-1 md:flex-row">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">psychology</span>
                    <span>Gợi ý ứng viên tham khảo · So khớp năng lực B2B</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white m-0">Gợi ý ứng viên B2B</h1>
                <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 mb-0">Đối chiếu hồ sơ sinh viên phù hợp dựa trên thuật toán so khớp kỹ năng (chỉ mang tính tham khảo).</p>
            </div>

            <div class="flex flex-wrap items-center gap-4 bg-white dark:bg-slate-900 px-4 py-3 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 max-w-full">
                <div class="text-right" data-ai-match-mode="<?= htmlE($matchMeta['mode']) ?>">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Chế độ so khớp (AI_SUGGESTED)</p>
                    <p class="text-xs font-semibold <?= $matchMeta['mode'] === 'SEMANTIC_EMBEDDING_COSINE' ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400' ?>">
                        <?= match($matchMeta['mode']) {
                            'SEMANTIC_EMBEDDING_COSINE' => 'Advisory Embedding Cosine (E5-384)',
                            'BM25_LEXICAL_FALLBACK'     => 'Dự phòng Từ khóa (BM25 Lexical)',
                            default                     => 'Chờ chọn đề tài',
                        } ?>
                    </p>
                </div>
                <div class="w-px h-8 bg-slate-200 dark:bg-slate-700 hidden sm:block"></div>
                <div class="text-right">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Nguồn ứng viên</p>
                    <p class="text-xs font-semibold text-slate-900 dark:text-white tabular-nums"><?= count($candidates) ?> ứng viên khớp</p>
                </div>
            </div>
        </header>

        <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đề tài đăng tuyển</span>
                    <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                        <span class="material-symbols-outlined" aria-hidden="true">work</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= count($topics) ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Đề tài doanh nghiệp dùng phân tích</p>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Ứng viên Opt-in</span>
                    <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                        <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= count($candidates) ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Sinh viên đồng ý chia sẻ hồ sơ B2B</p>
            </div>

            <div class="st-kpi-card bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đề tài đang chọn</span>
                    <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                        <span class="material-symbols-outlined" aria-hidden="true">analytics</span>
                    </span>
                </div>
                <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $selectedTopicId > 0 ? '#' . (int)$selectedTopicId : '—' ?></div>
                <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Mã vị trí thực tập đang đối sánh</p>
            </div>

            <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
                <div class="st-kpi-head">
                    <span class="st-kpi-label text-xs font-medium text-slate-400">Độ khớp cao nhất</span>
                    <span class="st-kpi-icon bg-white/10 text-blue-400">
                        <span class="material-symbols-outlined" aria-hidden="true">auto_awesome</span>
                    </span>
                </div>
                <div class="st-kpi-value text-white font-headline tabular-nums"><?= !empty($candidates) ? ((int)$candidates[0]['match_score']) . '%' : 'Chưa có dữ liệu' ?></div>
                <p class="st-kpi-sub text-slate-400">Chỉ số tham khảo (AI_SUGGESTED)</p>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-6">
            <!-- Left: Sidebar -->
            <div class="col-span-12 lg:col-span-4 space-y-6">
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-5">
                    <h2 class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-4">Chọn đề tài phân tích</h2>
                    <div class="space-y-2.5 max-h-[600px] overflow-y-auto pr-1 custom-scrollbar">
                        <?php foreach($topics as $topic): ?>
                            <a href="?topic_id=<?= $topic['id'] ?>" class="group block p-4 rounded-xl border transition-colors no-underline <?= $selectedTopicId == $topic['id'] ? 'bg-slate-900 border-slate-900 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 hover:border-slate-300' ?>">
                                <p class="font-semibold text-sm mb-1.5 leading-snug"><?= htmlE($topic['title']) ?></p>
                                <div class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[14px] <?= $selectedTopicId == $topic['id'] ? 'text-blue-400' : 'text-slate-400' ?>" aria-hidden="true">analytics</span>
                                    <span class="text-xs opacity-75">Sẵn sàng đối sánh</span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <?php if(empty($topics)): ?>
                            <div class="p-6 text-center bg-slate-50 dark:bg-slate-800 rounded-xl border border-dashed border-slate-300 dark:border-slate-700">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Chưa có đề tài nào</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($topicData): ?>
                    <div class="bg-blue-50 dark:bg-slate-900 rounded-xl p-5 border border-blue-200 dark:border-slate-800">
                        <h3 class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-2.5 m-0">Yêu cầu kỹ năng của đề tài</h3>
                        <p class="text-xs font-normal text-slate-700 dark:text-slate-300 leading-relaxed mb-4">Đề tài của bạn yêu cầu các kỹ năng:
                            <span class="font-semibold text-blue-700 dark:text-blue-400"><?= htmlE($topicData['skill_requirements']) ?></span>.
                            Hệ thống đang đối chiếu các sinh viên có độ tương đồng kỹ năng phù hợp.
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach(explode(',', (string)($topicData['skill_requirements'] ?? '')) as $sk): ?>
                                <?php if (trim($sk) !== ''): ?>
                                    <span class="px-2.5 py-0.5 bg-white dark:bg-slate-800 rounded-md text-xs font-medium text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700"><?= htmlE(trim($sk)) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Results -->
            <div class="col-span-12 lg:col-span-8">
                <?php if ($selectedTopicId == 0): ?>
                    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-12 text-center">
                        <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-xl flex items-center justify-center mx-auto mb-4 border border-slate-200 dark:border-slate-700">
                            <span class="material-symbols-outlined text-slate-400 text-3xl" aria-hidden="true">smart_toy</span>
                        </div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Chưa chọn đề tài đối sánh</h2>
                        <p class="text-slate-500 dark:text-slate-400 font-normal text-sm max-w-md mx-auto">Vui lòng chọn hoặc đăng tuyển đề tài để xem danh sách ứng viên phù hợp.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between px-1">
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-white m-0 tabular-nums tracking-normal" style="letter-spacing:0;word-spacing:0.04em">Kết quả phân tích (<?= count($candidates) ?>&nbsp;ứng viên)</h2>
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Hoạt động</span>
                            </div>
                        </div>

                        <?php if (empty($candidates)): ?>
                            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-12 text-center">
                                <span class="material-symbols-outlined text-5xl text-slate-300 dark:text-slate-600 mb-3" aria-hidden="true">sentiment_dissatisfied</span>
                                <p class="text-base font-medium text-slate-500 dark:text-slate-400">Không tìm thấy sinh viên phù hợp trong danh sách hiện tại.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($candidates as $index => $can):
                                $is_top = ($index === 0);
                            ?>
                            <div class="bg-white dark:bg-slate-900 p-6 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 relative overflow-hidden">
                                <?php if($is_top): ?>
                                    <div class="mb-3 inline-flex items-center px-2.5 py-0.5 bg-blue-700 text-white text-xs font-medium rounded-md">Phù hợp nhất</div>
                                <?php endif; ?>

                                <div class="flex flex-col gap-6 items-start md:flex-row">
                                    <div class="flex items-center gap-3 shrink-0">
                                        <div class="w-16 h-16 rounded-xl border border-slate-800 bg-slate-900 text-white shadow-sm flex items-center justify-center text-xl font-semibold font-headline">
                                            <?= htmlE(mb_strtoupper(mb_substr(trim((string)($can['full_name'] ?? 'S')), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                        </div>
                                        <div class="px-3 py-1.5 bg-blue-700 rounded-lg text-white text-center">
                                            <span class="block text-sm font-mono font-semibold leading-none tabular-nums"><?= $can['match_score'] ?>%</span>
                                            <span class="block text-[10px] opacity-80 mt-0.5">Match</span>
                                        </div>
                                    </div>

                                    <div class="flex-1 space-y-4 min-w-0 w-full">
                                        <div>
                                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-1.5"><?= htmlE($can['full_name']) ?></h3>
                                            <div class="flex flex-wrap items-center gap-2.5">
                                                <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400"><?= htmlE($can['student_code']) ?></span>
                                                <span class="px-2.5 py-0.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 rounded-md text-xs font-medium border border-emerald-200 dark:border-emerald-800 inline-flex items-center gap-1"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span> B2B Opt-in</span>
                                            </div>
                                        </div>

                                        <!-- Skills Breakdown -->
                                        <div class="space-y-2">
                                            <div class="flex justify-between text-xs font-medium text-slate-500 dark:text-slate-400">
                                                <span>Đánh giá tương đồng kỹ năng</span>
                                                <span class="font-mono tabular-nums">Similarity: <?= $can['raw_similarity'] ?>%</span>
                                            </div>
                                            <div class="h-1.5 w-full bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                                <div class="h-full bg-blue-700 transition-colors" style="width: <?= $can['match_score'] ?>%"></div>
                                            </div>
                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                <?php
                                                $studentSkills = explode(',', $can['skills'] ?? '');
                                                $count = 0;
                                                foreach($studentSkills as $skill): if(trim($skill) && $count++ < 5):
                                                ?>
                                                    <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-md text-xs font-medium border border-slate-200 dark:border-slate-700"><?= htmlE(trim($skill)) ?></span>
                                                <?php endif; endforeach; ?>
                                            </div>
                                        </div>

                                        <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-wrap gap-3 items-center">
                                            <form method="POST" class="flex-1 min-w-[190px]">
                                                <?= CsrfManager::getFieldHtml() ?>
                                                <input type="hidden" name="action" value="invite">
                                                <input type="hidden" name="student_id" value="<?= (int)$can['student_id'] ?>">
                                                <input type="hidden" name="topic_id" value="<?= (int)$selectedTopicId ?>">
                                                <button type="submit" class="w-full min-h-[2.5rem] px-5 py-2 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-medium text-xs transition-colors flex items-center justify-center gap-2 cursor-pointer border border-blue-700">
                                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">mail</span>
                                                    Mời ứng tuyển
                                                </button>
                                            </form>
                                            <button type="button" onclick='showQuickProfile(<?= htmlE(json_encode($can, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>)' class="min-h-[2.5rem] px-5 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-medium text-xs transition-colors cursor-pointer">
                                                Xem chi tiết
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
</div>

<script>
function showQuickProfile(can) {
    const skills = (can.skills || '').split(',').map(s => s.trim()).filter(Boolean).map(s => `<span class="px-2.5 py-1 bg-slate-100 rounded-md text-xs font-medium text-slate-700 border border-slate-200">${escapeHtml(s)}</span>`).join('');
    const initChar = escapeHtml(String(can.full_name || 'S').trim().charAt(0).toUpperCase());

    Swal.fire({
        title: null,
        html: `
            <div class="text-left p-2">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-16 h-16 rounded-xl bg-slate-900 text-white overflow-hidden border border-slate-800 shadow-sm flex items-center justify-center text-xl font-semibold">
                        ${initChar}
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-0.5">${escapeHtml(can.full_name || '')}</h3>
                        <p class="text-xs font-mono font-medium text-slate-500">${escapeHtml(can.student_code || '')}</p>
                        <div class="mt-2 flex gap-2">
                            <span class="px-2.5 py-0.5 bg-emerald-600 text-white rounded-md text-xs font-medium">B2B Opt-in</span>
                            <span class="px-2.5 py-0.5 bg-blue-700 text-white rounded-md text-xs font-mono font-medium tabular-nums">${escapeHtml(String(can.match_score ?? 0))}% Match</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <h4 class="text-xs font-medium text-slate-500 mb-2">Chuyên môn tự thuật</h4>
                        <p class="text-sm font-normal text-slate-700 leading-relaxed bg-slate-50 p-4 rounded-xl border border-slate-200">
                            ${escapeHtml(can.expertise || 'Chưa có thông tin giới thiệu chuyên môn.')}
                        </p>
                    </div>

                    <div>
                        <h4 class="text-xs font-medium text-slate-500 mb-2">Kỹ năng kỹ thuật</h4>
                        <div class="flex flex-wrap gap-1.5">
                            ${skills || '<p class="text-xs text-slate-400">Chưa cập nhật kỹ năng</p>'}
                        </div>
                    </div>
                </div>
            </div>
        `,
        showConfirmButton: true,
        confirmButtonText: 'Đóng',
        confirmButtonColor: '#0f172a',
        width: '600px',
        customClass: {
            container: 'rounded-2xl',
            popup: 'rounded-2xl p-6 border border-slate-200',
            confirmButton: 'rounded-lg px-6 py-2.5 font-medium text-xs'
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>
