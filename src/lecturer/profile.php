<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/AiService.php';
require_once '../services/DataRedactionService.php';
checkRole('lecturer');
$lid = currentUser();
$page_title = 'Hồ sơ Cán bộ';

// Lấy thông tin giảng viên hiện tại
$user = fetchOne("SELECT * FROM users WHERE id = ?", [$lid]);

// Xử lý cập nhật hồ sơ (PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật: Phiên làm việc không hợp lệ.');
    }

    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $rank = trim($_POST['academic_rank']);
    $dept = trim($_POST['department']);
    $expertise = trim($_POST['expertise']);

    execute(
        "UPDATE users SET email=?, phone=?, academic_rank=?, department=?, expertise=? WHERE id=?",
        [$email, $phone, $rank, $dept, $expertise, $lid]
    );

    // Cập nhật Vector chuyên môn khi nội dung thay đổi hoặc vector chưa được tạo
    if ($expertise !== '' && ($expertise !== (string)($user['expertise'] ?? '') || empty($user['expertise_vector']))) {
        $vectorSynced = false;
        try {
            $context = "Khoa " . $dept . ". Chuyên môn: " . $expertise;
            $redactor = new DataRedactionService();
            $safeContext = $redactor->redact($context);

            $vector = null;
            try {
                $localAdapter = new \SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter(timeoutMs: 5000);
                $vector = $localAdapter->generatePassageEmbedding(
                    $safeContext,
                    \SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter::DEFAULT_DIMENSION
                )->getValues();
            } catch (\Throwable $localErr) {
                error_log("Local embedding fallback notice for lecturer profile: " . $localErr->getMessage());
                if (AiExternalProcessingPolicy::decision('lecturer_profile_embedding') === AiExternalProcessingPolicy::PROCESSING_ALLOWED) {
                    $ai = new AiService();
                    $vector = $ai->getEmbedding($safeContext);
                }
            }

            if (is_array($vector) && !empty($vector)) {
                $vec_json = json_encode($vector);
                execute("UPDATE users SET expertise_vector = ? WHERE id = ?", [$vec_json, $lid]);
                $vectorSynced = true;
            }
        } catch (\Throwable $e) {
            error_log("Lỗi tạo vector profile GV: " . $e->getMessage());
        }

        if ($vectorSynced) {
            setFlash('success', 'Đã cập nhật hồ sơ và đồng bộ Vector AI thành công!');
        } else {
            setFlash('success', 'Đã lưu thông tin hồ sơ cán bộ (dịch vụ tạo Vector AI hiện tạm ngưng).');
        }
    } elseif ($expertise === '') {
        execute("UPDATE users SET expertise_vector = NULL WHERE id = ?", [$lid]);
        setFlash('success', 'Đã cập nhật thông tin hồ sơ cán bộ.');
    } else {
        setFlash('success', 'Đã cập nhật thông tin hồ sơ cán bộ.');
    }
    redirect('profile.php');
}

// Xử lý đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật: Phiên làm việc không hợp lệ.');
    }
    $current_pass = (string)($_POST['current_password'] ?? '');
    $new_pass = (string)($_POST['new_password'] ?? '');
    $confirm_pass = (string)($_POST['confirm_password'] ?? '');
    if ($current_pass === '' || !password_verify($current_pass, (string)($user['password'] ?? ''))) {
        setFlash('danger', 'Mật khẩu hiện tại không chính xác.');
        redirect('profile.php');
    }
    if (strlen($new_pass) < 8) {
        setFlash('danger', 'Mật khẩu mới phải có ít nhất 8 ký tự.');
        redirect('profile.php');
    }
    if ($new_pass !== $confirm_pass) {
        setFlash('danger', 'Mật khẩu xác nhận không khớp.');
        redirect('profile.php');
    }
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
    execute("UPDATE users SET password = ? WHERE id = ?", [$hash, $lid]);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    setFlash('success', 'Mật khẩu đã được thay đổi an toàn.');
    redirect('profile.php');
}
?>


<?php
$normalizedRank = rtrim((string)($user['academic_rank'] ?? ''), '.');
$hasVector = !empty($user['expertise_vector']);
$maxStudentsQuota = (int)($user['max_students_quota'] ?? $user['max_students'] ?? 15);
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">manage_accounts</span>
                <span>Cá nhân và bảo mật · Hồ sơ giảng viên</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Hồ sơ cán bộ</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Cập nhật dữ liệu cá nhân, học hàm/học vị và định hướng nghiên cứu cho hệ thống gợi ý.</p>
        </div>
    </header>

    <!-- 4-Column KPI Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Học hàm / Học vị</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">school</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= htmlE($user['academic_rank'] ?: 'Chưa cập nhật') ?></div>
            <p class="st-kpi-sub text-slate-400 font-mono">Mã cán bộ: <?= htmlE($user['username']) ?></p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Định mức hướng dẫn</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $maxStudentsQuota ?> SV</div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Chỉ tiêu tối đa trong đợt học vụ</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Vector chuyên môn AI</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">psychology</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $hasVector ? 'Đã đồng bộ' : 'Chưa tạo' ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Phục vụ gợi ý ghép cặp đề tài</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Trạng thái tài khoản</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums">Hoạt động</div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400"><?= htmlE($user['department'] ?: 'Khoa chuyên môn') ?></p>
        </div>
    </div>

    <?php if (hasFlash('danger')): ?>
        <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-400 rounded-lg p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-rose-600" aria-hidden="true">error</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('danger')) ?></span>
        </div>
    <?php endif; ?>
    <?php if (hasFlash('success')): ?>
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 rounded-lg p-4 flex items-center gap-3 shadow-sm">
            <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
            <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
        </div>
    <?php endif; ?>

    <div class="flex flex-col xl:flex-row gap-6 items-start">

        <div class="w-full xl:w-4/12 shrink-0">
            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                <div class="h-24 bg-slate-900 border-b border-slate-800"></div>

                <div class="px-6 pb-6 text-center -mt-10 relative z-10">
                    <div class="w-24 h-24 mx-auto rounded-xl border-4 border-white dark:border-slate-900 shadow-sm flex items-center justify-center overflow-hidden mb-4 bg-blue-700 text-white text-3xl font-semibold font-headline">
                        <?= htmlE(mb_strtoupper(mb_substr((string)($user['full_name'] ?? 'G'), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                    </div>

                    <h2 class="text-lg font-semibold font-headline text-slate-900 dark:text-white mb-1">
                        <?= htmlE(formatAcademicName($user['academic_rank'] ?? null, $user['full_name'] ?? '')) ?>
                    </h2>
                    <p class="text-slate-500 dark:text-slate-400 font-normal flex items-center justify-center gap-1.5 text-sm mb-5">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">badge</span> Định danh: <strong class="font-mono text-slate-800 dark:text-slate-200"><?= htmlE($user['username']) ?></strong>
                    </p>

                    <div class="bg-slate-50 dark:bg-slate-800 rounded-xl p-4 text-left border border-slate-200 dark:border-slate-700 mb-5">
                        <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-700 pb-2.5 mb-2.5">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1"><span class="material-symbols-outlined text-[15px]" aria-hidden="true">account_balance</span> Khoa/Bộ môn</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200 text-xs truncate max-w-[160px]" title="<?= htmlE($user['department']) ?>"><?= htmlE($user['department'] ?? 'Chưa cập nhật') ?></span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-700 pb-2.5 mb-2.5">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1"><span class="material-symbols-outlined text-[15px]" aria-hidden="true">mail</span> Email</span>
                            <span class="font-medium text-blue-700 dark:text-blue-400 text-xs truncate max-w-[160px]"><?= htmlE($user['email'] ?? 'Chưa cập nhật') ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1"><span class="material-symbols-outlined text-[15px]" aria-hidden="true">call</span> SĐT</span>
                            <span class="font-mono font-medium text-slate-800 dark:text-slate-200 text-xs tabular-nums"><?= htmlE($user['phone'] ?? 'Chưa cập nhật') ?></span>
                        </div>
                    </div>

                    <div class="p-4 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-400 rounded-lg flex items-start gap-2 border border-blue-200 dark:border-slate-700">
                        <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5" aria-hidden="true">verified_user</span>
                        <span class="text-xs font-normal text-left leading-relaxed">Hồ sơ cán bộ được quản lý bảo mật. Các thông tin liên hệ sẽ được chia sẻ cho sinh viên hướng dẫn.</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full xl:w-8/12 flex flex-col gap-6">

            <form method="POST" class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>

                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800">
                    <h3 class="font-semibold font-headline text-slate-900 dark:text-white flex items-center gap-2 m-0 text-base">
                        <span class="material-symbols-outlined text-slate-500 text-[20px]" aria-hidden="true">manage_accounts</span> Dữ liệu hệ thống
                    </h3>
                </div>

                <div class="p-6 border-b border-slate-200 dark:border-slate-800">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="lec-academic-rank" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Học hàm / Học vị</label>
                            <select id="lec-academic-rank" name="academic_rank" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors cursor-pointer">
                                <option value="">-- Chọn --</option>
                                <option value="ThS." <?= $normalizedRank === 'ThS' ? 'selected' : '' ?>>Thạc sĩ (ThS.)</option>
                                <option value="TS." <?= $normalizedRank === 'TS' ? 'selected' : '' ?>>Tiến sĩ (TS.)</option>
                                <option value="PGS.TS." <?= $normalizedRank === 'PGS.TS' ? 'selected' : '' ?>>Phó Giáo sư (PGS.TS.)</option>
                                <option value="GS.TS." <?= $normalizedRank === 'GS.TS' ? 'selected' : '' ?>>Giáo sư (GS.TS.)</option>
                            </select>
                        </div>
                        <div>
                            <label for="lec-department" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Khoa / Bộ môn</label>
                            <input id="lec-department" type="text" name="department" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors placeholder:text-slate-400" value="<?= htmlE($user['department']) ?>" placeholder="VD: Công nghệ phần mềm">
                        </div>
                        <div>
                            <label for="lec-email" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Email liên hệ</label>
                            <input id="lec-email" type="email" name="email" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" value="<?= htmlE($user['email']) ?>" required>
                        </div>
                        <div>
                            <label for="lec-phone" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Số điện thoại</label>
                            <input id="lec-phone" type="text" name="phone" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" value="<?= htmlE($user['phone']) ?>">
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 flex justify-between items-center">
                    <h3 class="font-semibold font-headline text-slate-900 dark:text-white flex items-center gap-2 m-0 text-base">
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-[20px]" aria-hidden="true">psychology</span> Hồ sơ chuyên môn
                    </h3>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 text-xs font-medium border border-blue-200 dark:border-slate-700">
                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">auto_awesome</span> Hỗ trợ AI
                    </span>
                </div>

                <div class="p-6">
                    <div class="bg-blue-50 dark:bg-slate-800 border border-blue-200 dark:border-slate-700 rounded-lg p-4 mb-5 flex gap-3 text-sm text-slate-700 dark:text-slate-300">
                        <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 shrink-0 text-[22px]" aria-hidden="true">tips_and_updates</span>
                        <p class="leading-relaxed m-0 text-xs sm:text-sm">Hệ thống sẽ dùng thông tin này để <strong class="text-blue-700 dark:text-blue-400 font-semibold">gợi ý kết nối</strong> cho sinh viên có cùng định hướng. Khuyến nghị liệt kê chi tiết các công nghệ, ngôn ngữ lập trình hoặc chủ đề nghiên cứu.</p>
                    </div>

                    <label for="lec-expertise" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Lĩnh vực và hướng nghiên cứu chuyên môn</label>
                    <textarea id="lec-expertise" name="expertise" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-sm font-normal text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors placeholder:text-slate-400 font-body resize-y" rows="5" placeholder="VD: Trí tuệ nhân tạo, Deep Learning, Computer Vision, Python, Tensorflow, Microservices..."><?= htmlE($user['expertise']) ?></textarea>

                    <div class="text-right mt-5 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <input type="hidden" name="save_profile" value="1">
                        <button type="submit" class="min-h-[2.5rem] px-5 py-2 bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium rounded-lg shadow-sm transition-colors outline-none inline-flex items-center justify-center gap-2 border border-blue-700 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">memory</span> Lưu bản ghi và tái tạo vector
                        </button>
                    </div>
                </div>
            </form>

            <!-- Passwords -->
            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800">
                     <h3 class="font-semibold font-headline text-rose-700 dark:text-rose-400 flex items-center gap-2 m-0 text-base">
                        <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 text-[20px]" aria-hidden="true">lock_reset</span> Bảo mật tài khoản
                    </h3>
                </div>

                <div class="p-6">
                    <form method="POST" onsubmit="return validatePassword()">
                        <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
                            <div>
                                <label for="current_password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mật khẩu hiện tại</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">lock</span>
                                    <input id="current_password" type="password" name="current_password" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg pl-10 pr-3 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" placeholder="Nhập mật khẩu hiện tại..." required>
                                </div>
                            </div>
                            <div>
                                <label for="new_password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mật khẩu mới (tối thiểu 8 ký tự)</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">key</span>
                                    <input type="password" name="new_password" id="new_password" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg pl-10 pr-3 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" minlength="8" placeholder="Tối thiểu 8 ký tự..." required>
                                </div>
                            </div>
                            <div>
                                <label for="confirm_password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Xác nhận mật khẩu</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">shield_lock</span>
                                    <input type="password" name="confirm_password" id="confirm_password" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg pl-10 pr-3 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors" minlength="8" placeholder="Nhập lại mật khẩu..." required>
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <input type="hidden" name="change_password" value="1">
                            <button type="submit" class="min-h-[2.5rem] px-5 py-2 bg-rose-600 text-white text-xs font-medium rounded-lg shadow-sm hover:bg-rose-700 transition-colors outline-none border-none cursor-pointer">
                                Cập nhật mật khẩu mới
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                function validatePassword() {
                    const pass = document.getElementById('new_password').value;
                    const confirm = document.getElementById('confirm_password').value;
                    if (pass !== confirm) {
                        alert('Mật khẩu xác nhận không khớp. Vui lòng kiểm tra lại!');
                        return false;
                    }
                    return true;
                }
            </script>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
