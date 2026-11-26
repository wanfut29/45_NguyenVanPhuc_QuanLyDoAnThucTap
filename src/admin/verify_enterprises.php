<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

checkRoles(['admin', 'dean', 'secretary']);
header('Location: enterprises.php');
exit;
$page_title = 'Xác minh Doanh nghiệp';

// Lấy danh sách doanh nghiệp (Ưu tiên những đơn vị chưa xác minh)
$enterprises = fetchAll("
    SELECT * FROM enterprises 
    ORDER BY is_verified ASC, created_at DESC
");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
<header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
    <div class="min-w-0">
        <div class="flex items-center gap-2 text-xs font-medium text-primary mb-1.5">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">domain_verification</span>
            <span>Hợp tác doanh nghiệp · Thẩm định pháp lý</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-semibold font-headline tracking-tight text-slate-900 m-0">Quản lý Mạng lưới Doanh nghiệp</h1>
        <p class="text-slate-500 text-xs sm:text-sm mt-1 mb-0">Thẩm định hồ sơ pháp lý và cấp quyền hoạt động cho các đối tác B2B.</p>
    </div>
</header>

<?php
$entTotal = count($enterprises);
$entVerified = 0;
$entPending = 0;
foreach ($enterprises as $eItem) {
    if (!empty($eItem['is_verified'])) {
        $entVerified++;
    } else {
        $entPending++;
    }
}
$entRate = $entTotal > 0 ? round(($entVerified / $entTotal) * 100, 1) : null;
?>
<div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="st-kpi-card bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5" data-kpi-card>
        <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">business</span>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500 mb-0.5">Tổng đối tác</p>
            <div class="text-2xl font-semibold font-headline text-slate-900 tabular-nums"><?= $entTotal ?></div>
        </div>
    </div>
    <div class="st-kpi-card bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5" data-kpi-card>
        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">verified</span>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500 mb-0.5">Đã xác minh</p>
            <div class="text-2xl font-semibold font-headline text-emerald-600 tabular-nums"><?= $entVerified ?></div>
        </div>
    </div>
    <div class="st-kpi-card bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5" data-kpi-card>
        <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">pending_actions</span>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500 mb-0.5">Chờ thẩm định</p>
            <div class="text-2xl font-semibold font-headline text-amber-600 tabular-nums"><?= $entPending ?></div>
        </div>
    </div>
    <div class="st-kpi-card bg-slate-900 p-5 rounded-xl border border-slate-800 text-white shadow-sm flex items-center gap-3.5" data-kpi-card>
        <div class="w-10 h-10 rounded-lg bg-white/10 text-emerald-400 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">handshake</span>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-400 mb-0.5">Tỷ lệ hợp lệ</p>
            <div class="text-2xl font-semibold font-headline text-white tabular-nums"><?= $entRate !== null ? ($entRate . '%') : 'Chưa có dữ liệu' ?></div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden min-w-0">
    <div class="p-0 table-responsive overflow-x-auto no-scrollbar">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 text-xs font-medium text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3.5 text-center">Biểu trưng</th>
                    <th class="px-5 py-3.5">Doanh nghiệp</th>
                    <th class="px-5 py-3.5">Mã số thuế</th>
                    <th class="px-5 py-3.5">Giấy phép</th>
                    <th class="px-5 py-3.5 text-center">Trạng thái</th>
                    <th class="px-5 py-3.5 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach($enterprises as $ent): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-5 py-4 text-center">
                        <div class="w-10 h-10 mx-auto rounded-lg bg-slate-900 text-white flex items-center justify-center font-semibold text-sm">
                            <?= htmlE(mb_substr((string)($ent['name'] ?? 'E'), 0, 1, 'UTF-8')) ?>
                        </div>
                    </td>
                    <td class="px-5 py-4">
                        <p class="font-semibold text-slate-900 mb-0.5 text-sm"><?= htmlE($ent['name']) ?></p>
                        <p class="text-xs text-slate-500 font-normal mb-0"><?= htmlE($ent['address']) ?></p>
                    </td>
                    <td class="px-5 py-4 font-mono tabular-nums text-xs text-slate-700 font-medium">
                        <?= htmlE($ent['tax_code'] ?? 'Chưa cập nhật') ?>
                    </td>
                    <td class="px-5 py-4">
                        <?php if(!empty($ent['license_path'])): ?>
                            <a href="<?= BASE_URL ?>/uploads/licenses/<?= htmlE($ent['license_path']) ?>" target="_blank" class="flex items-center gap-1.5 text-primary font-medium text-xs hover:underline">
                                <span class="material-symbols-outlined text-sm" aria-hidden="true">attachment</span> Xem GPKD
                            </a>
                        <?php else: ?>
                            <span class="text-slate-500 text-xs font-normal">Chưa tải lên</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <?php if ($ent['is_verified']): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-md text-xs font-medium">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span> Đã xác minh
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 rounded-md text-xs font-medium">
                                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">pending</span> Chờ xác minh
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-right">
                        <?php if (!$ent['is_verified']): ?>
                            <button type="button" onclick="verifyEnterprise(<?= (int)$ent['id'] ?>, 1)" class="px-4 py-2 bg-slate-900 text-white rounded-lg font-medium text-xs hover:bg-primary transition-colors cursor-pointer">
                                Xác minh ngay
                            </button>
                        <?php else: ?>
                            <button type="button" onclick="verifyEnterprise(<?= (int)$ent['id'] ?>, 0)" class="px-4 py-2 bg-white border border-rose-200 text-rose-600 rounded-lg font-medium text-xs hover:bg-rose-50 transition-colors cursor-pointer">
                                Hủy xác minh
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<script>
async function verifyEnterprise(id, status) {
    const { value: confirm } = await Swal.fire({
        title: status === 1 ? 'Xác minh doanh nghiệp?' : 'Hủy xác minh?',
        text: status === 1 ? "Doanh nghiệp sẽ được phép đăng đề tài và tiếp nhận sinh viên." : "Doanh nghiệp sẽ bị đình chỉ các hoạt động trên sàn Marketplace.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: status === 1 ? '#004ac6' : '#ef4444',
        confirmButtonText: status === 1 ? 'Xác nhận' : 'Hủy quyền',
        cancelButtonText: 'Đóng'
    });

    if (confirm) {
        try {
            const formData = new FormData();
            formData.append('csrf_token', <?= json_encode(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::generateToken()) ?>);
            formData.append('enterprise_id', id);
            formData.append('is_verified', status);

            const response = await fetch('../api/admin/verify_enterprise.php', {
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
    }
}
</script>

<?php include '../includes/footer.php'; ?>
