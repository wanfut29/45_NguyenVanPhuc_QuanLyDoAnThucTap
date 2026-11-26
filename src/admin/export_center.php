<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRoles(['secretary', 'admin', 'dean']);
$page_title = 'Trung tâm Xuất dữ liệu (Export Center)';

// Lấy danh sách đợt (Rounds) và hồ sơ (BM22) để lọc
$rounds = fetchAll("SELECT id, semester, academic_year FROM registration_rounds ORDER BY created_at DESC");
$bm22Registrations = fetchAll("
    SELECT r.id, u.username as student_code, u.full_name as student_name, t.title
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    JOIN topics t ON r.topic_id = t.id
    WHERE r.status IN ('approved', 'in_progress', 'completed')
    ORDER BY r.id DESC
    LIMIT 50
");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="border-b border-slate-200 dark:border-slate-800 pb-4 pt-1">
        <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">package_2</span>
            <span>Trung tâm xuất dữ liệu &amp; biểu mẫu học vụ</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Trung tâm Xuất Dữ liệu (Export Center)</h1>
        <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm max-w-2xl font-normal mt-1 mb-0">Đóng gói và tải xuống hàng loạt các tài liệu học thuật theo đợt hoặc theo hội đồng.</p>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <!-- Export: Introduction Letters -->
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
            <div>
                <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">print</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 m-0">Giấy giới thiệu (BM 1.1)</h2>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-5">Tải xuống toàn bộ Giấy giới thiệu đã được phê duyệt theo mẫu CTUT (BM 1.1) dưới dạng file ZIP (PDF).</p>
            </div>
            
            <form action="../api/export_bulk.php" method="POST">
                <?= CsrfManager::getFieldHtml() ?>
                <input type="hidden" name="type" value="letters">
                <div class="mb-4">
                    <label for="exp-letters-round" class="block text-xs font-medium text-slate-600 mb-1.5">Chọn đợt đăng ký</label>
                    <select id="exp-letters-round" name="round_id" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-xs font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                        <?php foreach($rounds as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlE(formatSemesterLabel($r['semester'] ?? '')) ?> (<?= htmlE($r['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="w-full min-h-[44px] py-2.5 bg-slate-900 text-white rounded-lg font-medium text-xs hover:bg-primary transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span> Tải ZIP (PDF)
                </button>
            </form>
        </div>

        <!-- Export: Topic List -->
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
            <div>
                <div class="w-11 h-11 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">list_alt</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 m-0">Danh mục Đề tài (BM 1.2)</h2>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-5">Xuất danh sách đề tài đã được Hội đồng Khoa học phê duyệt (Bản in PDF + Bản dữ liệu Excel).</p>
            </div>
            
            <form action="../api/export_bulk.php" method="POST">
                <?= CsrfManager::getFieldHtml() ?>
                <input type="hidden" name="type" value="topics">
                <div class="mb-4">
                    <label for="exp-topics-round" class="block text-xs font-medium text-slate-600 mb-1.5">Chọn đợt đăng ký</label>
                    <select id="exp-topics-round" name="round_id" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-xs font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                        <?php foreach($rounds as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlE(formatSemesterLabel($r['semester'] ?? '')) ?> (<?= htmlE($r['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="submit" name="format" value="pdf" class="min-h-[44px] py-2.5 bg-white border border-slate-200 text-slate-800 rounded-lg font-medium text-xs hover:bg-slate-50 transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                         PDF
                    </button>
                    <button type="submit" name="format" value="excel" class="min-h-[44px] py-2.5 bg-emerald-600 text-white rounded-lg font-medium text-xs hover:bg-emerald-700 transition-colors shadow-sm flex items-center justify-center gap-1.5 cursor-pointer">
                         Excel
                    </button>
                </div>
            </form>
        </div>

        <!-- Export: Final Grades -->
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
            <div>
                <div class="w-11 h-11 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">history_edu</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 m-0">Phiếu điểm Tổng hợp</h2>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-5">Kết xuất bảng điểm tổng hợp (BM 2.6.a) cho toàn bộ sinh viên đã hoàn thành bảo vệ trong học kỳ.</p>
            </div>
            
            <form action="../api/export_bulk.php" method="POST">
                <?= CsrfManager::getFieldHtml() ?>
                <input type="hidden" name="type" value="evaluations">
                <div class="mb-4">
                    <label for="exp-evals-round" class="block text-xs font-medium text-slate-600 mb-1.5">Chọn đợt đăng ký</label>
                    <select id="exp-evals-round" name="round_id" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-xs font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                        <?php foreach($rounds as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlE(formatSemesterLabel($r['semester'] ?? '')) ?> (<?= htmlE($r['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="submit" name="format" value="pdf_summary" class="min-h-[44px] py-2.5 bg-white border border-slate-200 text-slate-800 rounded-lg font-medium text-xs hover:bg-slate-50 transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                         Bảng tổng hợp
                    </button>
                    <button type="submit" name="format" value="zip_details" class="min-h-[44px] py-2.5 bg-amber-600 text-white rounded-lg font-medium text-xs hover:bg-amber-700 transition-colors shadow-sm flex items-center justify-center gap-1.5 cursor-pointer">
                         Tải ZIP chi tiết
                    </button>
                </div>
            </form>
        </div>

        <!-- Export: Council List BM 2.1 -->
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
            <div>
                <div class="w-11 h-11 rounded-lg bg-primary/10 text-primary flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">gavel</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 m-0">Danh sách Ban chấm (BM 2.1)</h2>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-5">Xuất Danh sách Ban chấm ĐATN/KLTN và phân công Phản biện TTTN chuẩn QĐ 369/QĐ-ĐHKTCN (PDF).</p>
            </div>

            <form action="../api/export_bulk.php" method="POST" class="space-y-3">
                <?= CsrfManager::getFieldHtml() ?>
                <input type="hidden" name="type" value="councils">
                <input type="hidden" name="format" value="pdf">
                <div>
                    <label for="exp-councils-round" class="block text-xs font-medium text-slate-600 mb-1.5">Chọn đợt đăng ký</label>
                    <select id="exp-councils-round" name="round_id" required class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-xs font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                        <?php foreach($rounds as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlE(formatSemesterLabel($r['semester'] ?? '')) ?> (<?= htmlE($r['academic_year']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="exp-decision-number" class="sr-only">Số quyết định</label>
                        <input id="exp-decision-number" type="text" name="decision_number" maxlength="120" aria-label="Số quyết định (VD: 412)" placeholder="Số QĐ (VD: 412)" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-medium outline-none focus:border-primary">
                    </div>
                    <div>
                        <label for="exp-faculty-name" class="sr-only">Tên khoa</label>
                        <input id="exp-faculty-name" type="text" name="faculty_name" maxlength="120" aria-label="Tên khoa (VD: CNTT)" placeholder="Khoa (VD: CNTT)" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-medium outline-none focus:border-primary">
                    </div>
                </div>
                <button type="submit" class="w-full min-h-[44px] py-2.5 bg-primary text-white rounded-lg font-medium text-xs hover:bg-blue-700 transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span> Tải BM 2.1 (PDF)
                </button>
                <a href="defense.php" class="block text-center text-xs text-primary font-medium pt-0.5">Xem lịch và phân công hiện hành</a>
            </form>
        </div>

        <!-- Export: Assessor Form BM 2.2 -->
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
            <div>
                <div class="w-11 h-11 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">grading</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 m-0">Phiếu Nhận xét GVHD (BM 2.2)</h2>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-5">Xuất bản PDF phiếu nhận xét/đánh giá của Giảng viên hướng dẫn đã lưu cho từng hồ sơ.</p>
            </div>

            <form action="../api/export_bm22.php" method="GET" class="space-y-3">
                <div>
                    <label for="exp-bm22-reg" class="block text-xs font-medium text-slate-600 mb-1.5">Chọn hồ sơ sinh viên</label>
                    <select id="exp-bm22-reg" name="reg_id" required class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-xs font-medium focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none transition-colors">
                        <?php if (empty($bm22Registrations)): ?>
                            <option value="">-- Chưa có hồ sơ đủ điều kiện --</option>
                        <?php else: ?>
                            <?php foreach ($bm22Registrations as $regOpt): ?>
                                <option value="<?= (int)$regOpt['id'] ?>">#<?= (int)$regOpt['id'] ?> · <?= htmlE($regOpt['student_code']) ?> — <?= htmlE($regOpt['student_name']) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <button type="submit" <?= empty($bm22Registrations) ? 'disabled' : '' ?> class="w-full min-h-[44px] py-2.5 bg-slate-900 text-white rounded-lg font-medium text-xs hover:bg-primary transition-colors shadow-sm flex items-center justify-center gap-2 disabled:opacity-40 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span> Tải BM 2.2 (PDF)
                </button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
