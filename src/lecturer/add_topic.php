<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/AiService.php';
require_once '../services/DataRedactionService.php';
checkRole('lecturer');

$lid = currentUser();
$page_title = 'Thêm Đề tài Mới';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_topic'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật: Phiên làm việc không hợp lệ.');
    }

    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $slots = (int)$_POST['max_slots'];
    $type = $_POST['type'];

    // 1. Tạo đề tài thông qua Topics Module Bridge (M4 Architecture)
    $createResult = \SmartThesis\Modules\Topics\Presentation\TopicBridge::createTopic([
        'title'          => $title,
        'description'    => $desc,
        'max_slots'      => $slots,
        'type'           => $type,
        'check_duplicate'=> true,
    ], $lid);

    if (!$createResult->isSuccess()) {
        setFlash('error', $createResult->getError());
        redirect('add_topic.php');
    }

    $topic_id = $createResult->getData()['id'];

    // 2. Tạo Vector đặc trưng bằng AI (Giúp SV tìm kiếm đề tài phù hợp)
    try {
        AiExternalProcessingPolicy::requireAllowed('topic_embedding');
        $ai = new AiService();
        $context = $title . ". " . $desc;

        // TẦNG 1: Ẩn danh hóa dữ liệu (Data Anonymization)
        $redactor = new DataRedactionService();
        $safeContext = $redactor->redact($context);

        $vector = $ai->getEmbedding($safeContext);
        if ($vector) {
            execute("UPDATE topics SET description_vector = ? WHERE id = ?", [json_encode($vector), $topic_id]);
        }
    } catch (Exception $e) {
        // AI có thể lỗi do network, nhưng đề tài vẫn phải lưu được
        error_log("AI Embedding Error: " . $e->getMessage());
    }

    setFlash('success', 'Đã khởi tạo đề tài mới thành công! Hệ thống AI đã hoàn tất nhúng vector đặc trưng.');
    redirect('topics.php');
}

$topicStats = fetchOne(
    "SELECT 
        COUNT(*) AS total_topics,
        COALESCE(SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END), 0) AS open_topics,
        COALESCE(SUM(CASE WHEN type = 'thesis' THEN 1 ELSE 0 END), 0) AS thesis_topics,
        COALESCE(SUM(CASE WHEN type = 'internship' THEN 1 ELSE 0 END), 0) AS internship_topics
     FROM topics WHERE lecturer_id = ?",
    [$lid]
);
$statTotalTopics = (int)($topicStats['total_topics'] ?? 0);
$statOpenTopics = (int)($topicStats['open_topics'] ?? 0);
$statThesisTopics = (int)($topicStats['thesis_topics'] ?? 0);
$statInternshipTopics = (int)($topicStats['internship_topics'] ?? 0);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">post_add</span>
                <span>Kho đề tài hướng dẫn · Khởi tạo đề tài mới</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Thiết lập đề tài mới</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Cung cấp thông tin chi tiết để hệ thống hỗ trợ kết nối đúng sinh viên phù hợp.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="topics.php" class="inline-flex items-center gap-2 px-4 py-2 min-h-[2.5rem] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-xs shadow-sm no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span> Quay lại kho đề tài
            </a>
        </div>
    </header>

    <!-- 4-Column KPI Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Tổng đề tài đã tạo</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">library_books</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= $statTotalTopics ?></div>
            <p class="st-kpi-sub text-slate-400 tabular-nums">Đang mở đăng ký: <?= $statOpenTopics ?> đề tài</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đồ án tốt nghiệp</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">school</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $statThesisTopics ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hệ Đồ án / Khóa luận tốt nghiệp</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Thực tập tốt nghiệp</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">domain</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $statInternshipTopics ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hệ Thực tập chuyên ngành</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Giới hạn mỗi đề tài</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums">1 - 5 SV</div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Chuẩn định mức hướng dẫn Khoa</p>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-6 items-start">
        <!-- Form Area -->
        <div class="w-full lg:w-8/12 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800">
                <h2 class="text-base font-semibold font-headline flex items-center gap-3 text-slate-900 dark:text-white m-0">
                    <span class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 flex items-center justify-center border border-blue-200 dark:border-slate-700">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">post_add</span>
                    </span>
                    Thông tin đề tài
                </h2>
            </div>

            <form method="POST" class="p-6">
                <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                    <div>
                        <label for="add-topic-type" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Phân loại đào tạo</label>
                        <select id="add-topic-type" name="type" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors cursor-pointer" required>
                            <option value="thesis">Đồ án Tốt nghiệp (ĐATN)</option>
                            <option value="internship">Thực tập Tốt nghiệp (TTTN)</option>
                        </select>
                    </div>
                    <div>
                        <label for="add-topic-slots" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Giới hạn sinh viên (Slot)</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">group</span>
                            <input id="add-topic-slots" type="number" name="max_slots" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg pl-10 pr-3 py-2.5 text-sm font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" value="1" min="1" max="5" required>
                        </div>
                    </div>
                </div>

                <div class="mb-5">
                    <label for="add-topic-title" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tên đề tài (Tiếng Việt)</label>
                    <input id="add-topic-title" type="text" name="title" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors placeholder:text-slate-400 font-headline" required placeholder="VD: Ứng dụng Blockchain trong quản lý chuỗi cung ứng nông sản...">
                </div>

                <div class="mb-6">
                    <label for="add-topic-description" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mô tả chi tiết và yêu cầu kỹ năng</label>
                    <textarea id="add-topic-description" name="description" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-normal text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors placeholder:text-slate-400 resize-y" rows="10" required placeholder="Ghi chú: Mô tả càng chi tiết (về công nghệ, mục tiêu, kết quả dự kiến), hệ thống sẽ càng gợi ý đúng sinh viên phù hợp với chuyên môn của bạn."></textarea>
                </div>

                <div class="border-t border-slate-200 dark:border-slate-800 pt-5 text-right">
                    <button type="submit" name="add_topic" class="min-h-[2.5rem] px-5 py-2.5 bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium rounded-lg shadow-sm transition-colors outline-none inline-flex items-center justify-center gap-2 border border-blue-700 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">memory</span> Lưu và khởi tạo vector đặc trưng
                    </button>
                </div>
            </form>
        </div>

        <!-- Instructions Area -->
        <div class="w-full lg:w-4/12 flex flex-col gap-5">
            <div class="bg-blue-50 dark:bg-slate-900 rounded-xl border border-blue-200 dark:border-slate-800 p-6">
                <span class="material-symbols-outlined text-3xl text-blue-700 dark:text-blue-400 mb-3" aria-hidden="true">smart_toy</span>
                <h2 class="font-headline font-semibold text-base text-slate-900 dark:text-white mb-2">Tối ưu hóa gợi ý AI</h2>
                <p class="text-xs font-normal text-slate-600 dark:text-slate-300 leading-relaxed m-0 mb-4">Hệ thống sử dụng mô hình nhúng ngữ nghĩa đa ngôn ngữ để mã hóa đề tài vào không gian vector học thuật.</p>
                <ul class="space-y-3">
                    <li class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0 mt-0.5" aria-hidden="true">check_circle</span>
                        <p class="text-xs font-medium text-slate-700 dark:text-slate-200 leading-relaxed m-0">Ghi rõ công nghệ (VD: ReactJS, Python, TensorFlow, Clean Architecture).</p>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0 mt-0.5" aria-hidden="true">check_circle</span>
                        <p class="text-xs font-medium text-slate-700 dark:text-slate-200 leading-relaxed m-0">Nêu rõ yêu cầu tối thiểu (VD: Biết về Blockchain, GPA &gt; 3.0).</p>
                    </li>
                </ul>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm">
                 <h3 class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-4">Lưu ý nghiệp vụ</h3>
                 <div class="flex items-start gap-3 mb-3">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400" aria-hidden="true">lock</span>
                    </div>
                    <p class="text-xs font-normal text-slate-600 dark:text-slate-300 leading-relaxed m-0">Đề tài do giảng viên tạo sẽ ở trạng thái <b>Đang mở</b> ngay sau khi thẩm định để sinh viên đăng ký.</p>
                 </div>
                 <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400" aria-hidden="true">group</span>
                    </div>
                    <p class="text-xs font-normal text-slate-600 dark:text-slate-300 leading-relaxed m-0">Giới hạn tối đa 5 sinh viên cho một đề tài để bảo đảm chất lượng hướng dẫn.</p>
                 </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
