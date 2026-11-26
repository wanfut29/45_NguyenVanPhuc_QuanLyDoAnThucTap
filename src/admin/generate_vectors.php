<?php
declare(strict_types=1);
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/AiExternalProcessingPolicy.php';
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\DefaultSemanticProvider;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
checkRoles(['it_admin','admin']);
$page_title='Gemini Embedding — Vector đề tài'; $messages=[]; $errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403); $errors[]='CSRF_REQUIRED';
    } elseif (AiExternalProcessingPolicy::decision('batch_embedding')!==AiExternalProcessingPolicy::PROCESSING_ALLOWED) {
        http_response_code(403); $errors[]='EXTERNAL_PROCESSING_NOT_AUTHORIZED';
    } elseif (isset($_POST['generate_lecturers'])) {
        http_response_code(403); $errors[]='LECTURER_EMBEDDING_NOT_ENABLED';
    } else {
        $semantic=new DefaultSemanticProvider(pdo:$conn);
        // Existing writer: bounded academic-only projection, same client and envelope as retrieval.
        $rows=fetchAll("SELECT id,title,description,type,lecturer_id,description_vector FROM topics WHERE status='open' AND approval_status='approved' AND deleted_at IS NULL AND is_deleted=0 ORDER BY id LIMIT 50");
        $count=0;
        foreach ($rows as $row) {
            try {
                $semantic->embedTopic(new TopicIntelligenceView((int)$row['id'],$row['title'],$row['description'],$row['type'],null,1,$row['description_vector'],(int)$row['lecturer_id']));
                $count++;
            } catch (Throwable $e) { $errors[]='GEMINI_UNAVAILABLE'; break; }
        }
        $messages[]='Đã kiểm tra/tạo vector Gemini cho '.$count.' đề tài.';
    }
}
$eligibleTopicsCount = (int)(fetchOne("SELECT COUNT(*) AS c FROM topics WHERE status='open' AND approval_status='approved' AND deleted_at IS NULL AND is_deleted=0")['c'] ?? 0);
$policyDecision = AiExternalProcessingPolicy::decision('batch_embedding');
include '../includes/header.php'; include '../includes/sidebar.php';
?>
<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">model_training</span>
                <span>Hạ tầng AI &amp; Truy xuất ngữ nghĩa · Gemini Embedding</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Gemini Embedding — Vector đề tài</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Model gemini-embedding-2; dimension 768 (DESIGN_DECISION). Vector cũ thiếu provenance được tạo lại; không trộn vector E5.</p>
        </div>
    </header>

    <div class="st-kpi-grid st-kpi-grid-4">
        <div class="st-kpi-card relative overflow-hidden bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Không gian vector</span>
                <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300">
                    <span class="material-symbols-outlined" aria-hidden="true">hub</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline font-mono tabular-nums">768-D</div>
            <p class="st-kpi-sub text-slate-400">Chuẩn gemini-embedding-2 có gắn nhãn nguồn gốc</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Đề tài đủ điều kiện</span>
                <span class="st-kpi-icon rounded-lg bg-primary/10 text-primary dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">library_books</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $eligibleTopicsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Đề tài đang mở và đã được phê duyệt học vụ</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Giới hạn lô xử lý</span>
                <span class="st-kpi-icon rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">speed</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums">50</div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Số lượng đề tài tối đa trên mỗi yêu cầu đồng bộ</p>
        </div>

        <div class="st-kpi-card min-w-0 overflow-hidden bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500">Chính sách xử lý ngoài</span>
                <span class="st-kpi-icon rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400">
                    <span class="material-symbols-outlined" aria-hidden="true">policy</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline font-mono break-all !text-sm sm:!text-base"><?= htmlE($policyDecision) ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Batch processing cần quyền riêng; API key không cấp quyền xử lý dữ liệu.</p>
        </div>
    </div>

    <?php foreach ($messages as $message): ?>
        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-medium flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
            <p class="m-0"><?= htmlE($message) ?></p>
        </div>
    <?php endforeach; ?>
    <?php foreach ($errors as $error): ?>
        <div role="alert" class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-xs font-medium flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">error</span>
            <p class="m-0"><?= htmlE($error) ?></p>
        </div>
    <?php endforeach; ?>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm p-5 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white font-headline m-0">Khởi chạy đồng bộ chỉ mục vector</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Chỉ trích xuất trường học thuật công khai (tiêu đề, mô tả, loại đề tài); không gửi dữ liệu định danh cá nhân (PII).</p>
        </div>
        <form method="POST" class="shrink-0">
            <?= CsrfManager::getFieldHtml() ?>
            <button type="submit" name="generate_topics" value="1" class="px-4 py-2.5 min-h-[44px] bg-slate-900 dark:bg-primary-600 text-white font-medium rounded-lg hover:bg-primary transition-colors inline-flex items-center gap-2 text-xs shadow-sm border-none cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">auto_awesome</span>
                <span>Kiểm tra/tạo vector đề tài (tối đa 50)</span>
            </button>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
