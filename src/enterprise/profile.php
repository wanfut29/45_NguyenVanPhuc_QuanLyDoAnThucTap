<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../classes/CsrfManager.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);

$enterpriseId = $enterpriseContext->enterpriseId;
$accountId = (int)($_SESSION['user_id'] ?? 0);
$page_title = 'Thông tin Công ty';

$ent = fetchOne("SELECT * FROM enterprises WHERE id = ?", [$enterpriseId]);
$repUser = fetchOne("SELECT id, username, full_name, email, phone FROM users WHERE id = ?", [$accountId]);

// Fallback if profile is missing
if (!$ent) {
    $ent = [
        'name' => $_SESSION['full_name'] ?? 'Chưa cập nhật',
        'full_name_vn' => '',
        'tax_code' => 'N/A',
        'website_url' => '',
        'email' => $repUser['email'] ?? '',
        'representative_name' => '',
        'rep_position' => '',
        'rep_phone' => '',
        'is_verified' => 0,
        'max_letters' => 5,
        'trust_score' => 5.00,
        'created_at' => date('Y-m-d H:i:s'),
        'address' => '',
        'license_path' => null,
    ];
}

$repNameDisplay = trim((string)($ent['representative_name'] ?? ''));
$repNamePrefill = $repNameDisplay !== '' ? $repNameDisplay : trim((string)($repUser['full_name'] ?? ''));
$repPhonePrefill = trim((string)($ent['rep_phone'] ?? '')) !== '' ? trim((string)$ent['rep_phone']) : trim((string)($repUser['phone'] ?? ''));
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
<header class="flex flex-col lg:items-center justify-between gap-4 pt-1 lg:flex-row">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">business</span>
            <span>Hồ sơ pháp nhân doanh nghiệp</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline tracking-tight text-slate-900 dark:text-white m-0">Hồ sơ pháp nhân doanh nghiệp</h1>
        <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-normal mt-1 mb-0">Quản lý thông tin pháp nhân, người đại diện hợp tác và hồ sơ năng lực của công ty.</p>
    </div>
</header>

<div class="grid grid-cols-12 gap-6 min-w-0">
    <!-- Profile Card -->
    <div class="col-span-12 lg:col-span-4 space-y-6 min-w-0">
        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 text-center">
            <div class="w-20 h-20 bg-slate-900 text-white rounded-xl mx-auto mb-4 flex items-center justify-center overflow-hidden border border-slate-800 shadow-sm text-2xl font-semibold font-headline">
                <?= htmlE(mb_strtoupper(mb_substr(trim((string)($ent['name'] ?? 'DN')), 0, 2, 'UTF-8'), 'UTF-8')) ?>
            </div>
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white mb-1"><?= htmlE($ent['name'] ?? 'Doanh nghiệp') ?></h2>
            <?php if (!empty($ent['full_name_vn'])): ?>
                <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mb-1.5"><?= htmlE($ent['full_name_vn']) ?></p>
            <?php endif; ?>
            <p class="text-xs font-mono text-slate-500 dark:text-slate-400 mb-5 tabular-nums">MST: <?= htmlE($ent['tax_code'] ?? 'N/A') ?></p>

            <div class="flex flex-col gap-2 text-left">
                <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Trạng thái</span>
                    <?php if (!empty($ent['is_verified'])): ?>
                        <span class="px-2.5 py-0.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 rounded-md text-xs font-medium">Đã xác minh</span>
                    <?php else: ?>
                        <span class="px-2.5 py-0.5 bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800 rounded-md text-xs font-medium">Chờ xác minh</span>
                    <?php endif; ?>
                </div>
                <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Người đại diện</span>
                    <span class="text-xs font-semibold text-slate-900 dark:text-white text-right truncate max-w-[180px]"><?= htmlE($repNamePrefill !== '' ? $repNamePrefill : 'Chưa cập nhật') ?></span>
                </div>
                <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Tài khoản liên kết</span>
                    <span class="text-xs font-mono font-medium text-blue-700 dark:text-blue-400">@<?= htmlE($repUser['username'] ?? '') ?></span>
                </div>
                <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Hạn mức Giấy GT</span>
                    <span class="text-xs font-semibold text-slate-900 dark:text-white tabular-nums"><?= (int)($ent['max_letters'] ?? 5) ?> giấy/đợt</span>
                </div>
                <div class="p-3 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Ngày gia nhập</span>
                    <span class="text-xs font-mono font-semibold text-slate-900 dark:text-white tabular-nums"><?= !empty($ent['created_at']) ? date('d/m/Y', strtotime((string)$ent['created_at'])) : 'N/A' ?></span>
                </div>
            </div>
        </div>

        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Chỉ số tín nhiệm</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= isset($ent['trust_score']) && $ent['trust_score'] !== null ? number_format((float)$ent['trust_score'], 1) . ' / 5.0' : 'Chưa đánh giá' ?></div>
            <p class="st-kpi-sub text-slate-400">Độ uy tín hợp tác đào tạo với Khoa CNTT</p>
        </div>
    </div>

    <!-- Edit Form -->
    <div class="col-span-12 lg:col-span-8 min-w-0">
        <div class="space-y-6">
            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                <form id="profileForm" class="p-0">
                    <?= CsrfManager::getFieldHtml() ?>
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-3">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white m-0">Thông tin liên hệ và pháp nhân</h2>
                        <button type="submit" class="min-h-[2.5rem] px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-medium text-xs transition-colors border-none cursor-pointer shadow-sm">
                            Lưu thay đổi
                        </button>
                    </div>
                    <div class="p-6 space-y-6">
                        <div class="space-y-4">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">1. Thông tin pháp nhân doanh nghiệp</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="ent_name" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tên công ty (*)</label>
                                    <input id="ent_name" type="text" name="name" required value="<?= htmlE($ent['name'] ?? '') ?>" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                                </div>
                                <div>
                                    <label for="ent_tax_code" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Mã số thuế (*)</label>
                                    <input id="ent_tax_code" type="text" name="tax_code" required value="<?= htmlE($ent['tax_code'] ?? '') ?>" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100">
                                </div>
                                <div class="md:col-span-2">
                                    <label for="ent_full_name_vn" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tên đầy đủ theo Giấy ĐKKD</label>
                                    <input id="ent_full_name_vn" type="text" name="full_name_vn" value="<?= htmlE($ent['full_name_vn'] ?? '') ?>" placeholder="Công ty TNHH / Cổ phần..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                                </div>
                                <div class="md:col-span-2">
                                    <label for="ent_website" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Website doanh nghiệp</label>
                                    <input id="ent_website" type="url" name="website_url" value="<?= htmlE($ent['website_url'] ?? '') ?>" placeholder="https://example.vn" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                                </div>
                            </div>

                            <div>
                                <label for="ent_address" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Địa chỉ trụ sở</label>
                                <textarea id="ent_address" name="address" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-normal text-slate-900 dark:text-slate-100"><?= htmlE($ent['address'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-slate-200 dark:border-slate-800 space-y-4">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">2. Người đại diện hợp tác và liên hệ</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="ent_rep_name" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Họ tên người đại diện</label>
                                    <input id="ent_rep_name" type="text" name="representative_name" value="<?= htmlE($repNamePrefill) ?>" placeholder="Nguyễn Văn A" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                                </div>
                                <div>
                                    <label for="ent_rep_position" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Chức vụ</label>
                                    <input id="ent_rep_position" type="text" name="rep_position" value="<?= htmlE($ent['rep_position'] ?? '') ?>" placeholder="Giám đốc / Trưởng phòng Tuyển dụng" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                                </div>
                                <div>
                                    <label for="ent_rep_phone" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Số điện thoại liên hệ</label>
                                    <input id="ent_rep_phone" type="text" name="rep_phone" value="<?= htmlE($repPhonePrefill) ?>" placeholder="09xx xxx xxx" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-mono font-medium tabular-nums text-slate-900 dark:text-slate-100">
                                </div>
                                <div>
                                    <label for="ent_email" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Email liên hệ (*)</label>
                                    <input id="ent_email" type="email" name="email" required value="<?= htmlE($ent['email'] ?? '') ?>" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100">
                                </div>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-slate-200 dark:border-slate-800">
                            <div class="space-y-2.5">
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Giấy phép kinh doanh</label>
                                <div class="p-5 bg-slate-50 dark:bg-slate-800 border border-dashed border-slate-300 dark:border-slate-700 rounded-xl text-center group hover:border-slate-300 dark:hover:border-slate-600 transition-colors">
                                    <input type="file" name="license" id="licenseInput" class="hidden">
                                    <label for="licenseInput" class="cursor-pointer block">
                                        <span class="material-symbols-outlined text-3xl text-slate-400 group-hover:text-blue-600 transition-colors mb-1.5" aria-hidden="true">cloud_upload</span>
                                        <p class="text-xs font-medium text-slate-600 dark:text-slate-300" id="fileName">
                                            <?php
                                            if (!empty($ent['license_path'])) {
                                                require_once '../services/DocumentService.php';
                                                $docService = new DocumentService();
                                                $downloadUrl = $docService->getCdnUrl($ent['license_path']);
                                                echo '<a href="'.htmlE($downloadUrl).'" target="_blank" class="text-blue-700 dark:text-blue-400 hover:underline">Tải xuống GPKD hiện tại</a>';
                                            } else {
                                                echo 'Kéo thả hoặc chọn tệp để tải lên GPKD (.pdf, .jpg)';
                                            }
                                            ?>
                                        </p>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Password Section -->
            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-rose-50/30 dark:bg-rose-950/30 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-rose-600 text-white flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">lock_reset</span>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white m-0">Bảo mật tài khoản</h2>
                        <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-0.5">Thay đổi mật khẩu đăng nhập</p>
                    </div>
                </div>
                <div class="p-6">
                    <form id="passwordForm" class="space-y-4">
                    <?= CsrfManager::getFieldHtml() ?>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label for="ent_current_password" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Mật khẩu hiện tại</label>
                                <input id="ent_current_password" type="password" name="current_password" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100" placeholder="Mật khẩu hiện tại..." required>
                            </div>
                            <div class="space-y-1.5">
                                <label for="ent_new_password" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Mật khẩu mới (từ 8 ký tự)</label>
                                <input id="ent_new_password" type="password" name="new_password" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100" placeholder="Nhập ít nhất 8 ký tự..." required minlength="8">
                            </div>
                            <div class="space-y-1.5">
                                <label for="ent_confirm_password" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Xác nhận mật khẩu</label>
                                <input id="ent_confirm_password" type="password" name="confirm_password" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-sm font-medium text-slate-900 dark:text-slate-100" placeholder="Nhập lại mật khẩu mới..." required minlength="8">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="min-h-[2.5rem] px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-medium text-xs transition-colors shadow-sm border-none cursor-pointer">
                                Cập nhật mật khẩu
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
(() => {
    const licInput = document.getElementById('licenseInput');
    if (licInput) {
        licInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                const fn = document.getElementById('fileName');
                if (fn) fn.textContent = "Đã chọn: " + this.files[0].name;
            }
        });
    }

    const profForm = document.getElementById('profileForm');
    if (profForm) {
        profForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'update_profile');

            Swal.fire({ title: 'Đang lưu...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            try {
                const response = await fetch('../api/enterprise/profile.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    Swal.fire('Thành công!', result.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Lỗi!', result.message, 'error');
                }
            } catch (error) {
                Swal.fire('Lỗi!', 'Lỗi kết nối máy chủ.', 'error');
            }
        });
    }

    const passForm = document.getElementById('passwordForm');
    if (passForm) {
        passForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'change_password');

            Swal.fire({ title: 'Đang xử lý...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            try {
                const response = await fetch('../api/enterprise/profile.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    Swal.fire('Thành công!', 'Mật khẩu đã được cập nhật.', 'success').then(() => this.reset());
                } else {
                    Swal.fire('Lỗi!', result.message, 'error');
                }
            } catch (error) {
                Swal.fire('Lỗi!', 'Lỗi kết nối máy chủ.', 'error');
            }
        });
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
