<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/CsrfManager.php';

checkRole(['admin', 'dean', 'secretary']);

$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!CsrfManager::validateToken($token)) {
        http_response_code(403);
        exit('CSRF_REQUIRED');
    }

    $action = (string)($_POST['action'] ?? 'bind');

    if ($action === 'bind') {
        $accountId = (int)($_POST['account_id'] ?? 0);
        $enterpriseId = (int)($_POST['enterprise_id'] ?? 0);

        try {
            (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))->bind(
                (int)currentUser(),
                $accountId,
                $enterpriseId
            );
            $message = 'Đã xác lập quan hệ doanh nghiệp thành công.';
            $messageType = 'success';
        } catch (\DomainException $e) {
            http_response_code(409);
            $reason = $e->getMessage();
            if ($reason === 'AMBIGUOUS_MEMBERSHIP_DENIED') {
                $message = 'Không thể xác lập: Tài khoản này đã được liên kết với một doanh nghiệp khác. Mỗi tài khoản chỉ thuộc một doanh nghiệp duy nhất.';
            } elseif ($reason === 'ENTERPRISE_ACCOUNT_REQUIRED') {
                $message = 'Không thể xác lập: Tài khoản được chọn không phải là tài khoản có vai trò Doanh nghiệp.';
            } elseif ($reason === 'ENTERPRISE_REQUIRED') {
                $message = 'Không thể xác lập: Doanh nghiệp được chọn không tồn tại hoặc không ở trạng thái hoạt động.';
            } elseif ($reason === 'BINDING_AUTHORITY_DENIED') {
                $message = 'Không thể xác lập: Bạn không có thẩm quyền giáo vụ / ban chủ nhiệm để thực hiện thao tác này.';
            } else {
                $message = 'Không thể xác lập quan hệ: kiểm tra quyền và tài khoản/doanh nghiệp đang hoạt động.';
            }
            $messageType = 'error';
        } catch (\Throwable $e) {
            http_response_code(409);
            $message = 'Không thể xác lập quan hệ: kiểm tra quyền và tài khoản/doanh nghiệp đang hoạt động.';
            $messageType = 'error';
        }
    } elseif ($action === 'toggle_status') {
        $membershipId = (int)($_POST['membership_id'] ?? 0);
        $targetStatus = ($_POST['target_status'] ?? '') === 'active' ? 'active' : 'inactive';
        $actorId = (int)currentUser();

        $roleStmt = $conn->prepare("SELECT role FROM users WHERE id=? AND is_active=1 AND account_status='active' AND deleted_at IS NULL AND is_deleted=0");
        $roleStmt->execute([$actorId]);
        $liveRole = $roleStmt->fetchColumn();

        if (!in_array($liveRole, ['admin', 'dean', 'secretary'], true)) {
            http_response_code(403);
            $message = 'Bạn không có thẩm quyền thay đổi trạng thái liên kết.';
            $messageType = 'error';
        } else {
            $mem = fetchOne("SELECT m.*, u.username, e.name as enterprise_name FROM enterprise_memberships m JOIN users u ON u.id=m.account_id JOIN enterprises e ON e.id=m.enterprise_id WHERE m.id = ?", [$membershipId]);
            if ($mem) {
                $conn->beginTransaction();
                try {
                    $lockedMemStmt = $conn->prepare("SELECT id, account_id, enterprise_id, status FROM enterprise_memberships WHERE id = ? FOR UPDATE");
                    $lockedMemStmt->execute([$membershipId]);
                    $lockedMem = $lockedMemStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$lockedMem) {
                        throw new \RuntimeException('Không tìm thấy liên kết doanh nghiệp.');
                    }
                    if ($targetStatus === 'active') {
                        $conflictStmt = $conn->prepare(
                            "SELECT id, enterprise_id FROM enterprise_memberships WHERE account_id = ? AND status = 'active' AND id <> ? LIMIT 1 FOR UPDATE"
                        );
                        $conflictStmt->execute([(int)$lockedMem['account_id'], $membershipId]);
                        $conflict = $conflictStmt->fetch(PDO::FETCH_ASSOC);
                        if ($conflict) {
                            throw new \RuntimeException('Tài khoản này đã có liên kết doanh nghiệp đang hoạt động (Enterprise #' . (int)$conflict['enterprise_id'] . ').');
                        }
                    }

                    $conn->prepare("UPDATE enterprise_memberships SET status = ? WHERE id = ?")->execute([$targetStatus, $membershipId]);
                    $conn->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_value, ip_address) VALUES (?, 'ENTERPRISE_MEMBERSHIP_STATUS', 'enterprise_memberships', ?, ?, ?)")
                         ->execute([$actorId, $membershipId, json_encode(['status' => $targetStatus, 'account_id' => (int)$lockedMem['account_id'], 'enterprise_id' => (int)$lockedMem['enterprise_id']]), 'LOCAL_OR_SERVER']);
                    $conn->commit();
                    $message = $targetStatus === 'active' ? 'Đã kích hoạt lại liên kết doanh nghiệp.' : 'Đã tạm ngưng liên kết doanh nghiệp.';
                    $messageType = 'success';
                } catch (\Throwable $ex) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    http_response_code(409);
                    $message = 'Lỗi cập nhật trạng thái: ' . $ex->getMessage();
                    $messageType = 'error';
                }
            } else {
                http_response_code(404);
                $message = 'Không tìm thấy liên kết cần thao tác.';
                $messageType = 'error';
            }
        }
    }
}

// 1. Fetch Stats
$stats = [
    'total' => (int)(fetchOne("SELECT COUNT(*) as c FROM enterprise_memberships")['c'] ?? 0),
    'active' => (int)(fetchOne("SELECT COUNT(*) as c FROM enterprise_memberships WHERE status = 'active'")['c'] ?? 0),
    'enterprises' => (int)(fetchOne("SELECT COUNT(DISTINCT enterprise_id) as c FROM enterprise_memberships WHERE status = 'active'")['c'] ?? 0),
    'accounts' => (int)(fetchOne("SELECT COUNT(*) as c FROM users WHERE role = 'enterprise' AND is_active = 1 AND is_deleted = 0 AND account_status = 'active'")['c'] ?? 0),
];

// 2. Fetch Enterprise Accounts for Binding dropdown
$enterpriseAccounts = $conn->query("
    SELECT u.id, u.username, u.full_name, u.email,
           m.id AS current_membership_id,
           m.enterprise_id AS bound_enterprise_id,
           e.name AS bound_enterprise_name
    FROM users u
    LEFT JOIN enterprise_memberships m ON m.account_id = u.id AND m.status = 'active'
    LEFT JOIN enterprises e ON e.id = m.enterprise_id
    WHERE u.role = 'enterprise' AND u.is_active = 1 AND u.is_deleted = 0 AND u.account_status = 'active'
    ORDER BY u.username ASC
")->fetchAll(PDO::FETCH_ASSOC);

// 3. Fetch Active Enterprises for Binding dropdown
$activeEnterprises = $conn->query("
    SELECT id, name, tax_code, is_verified, trust_score
    FROM enterprises
    WHERE status = 'active'
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch All Memberships for Data Table
$memberships = $conn->query("
    SELECT m.id, m.account_id, m.enterprise_id, m.membership_role, m.status, m.created_at,
           u.username, u.full_name, u.email,
           e.name AS enterprise_name, e.tax_code, e.is_verified, e.trust_score,
           c.full_name AS creator_name, c.username AS creator_username
    FROM enterprise_memberships m
    JOIN users u ON u.id = m.account_id
    JOIN enterprises e ON e.id = m.enterprise_id
    LEFT JOIN users c ON c.id = m.created_by
    ORDER BY m.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Quan hệ Tài khoản Doanh nghiệp - Administrator";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Breadcrumb & Top Banner -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">handshake</span>
                <span>Hệ sinh thái B2B · Quản trị định danh</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Quan hệ Tài khoản Doanh nghiệp
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-3xl mb-0">
                Xác lập và kiểm soát liên kết pháp lý giữa tài khoản đại diện và hồ sơ doanh nghiệp. Tuân thủ nguyên tắc giáo vụ xác nhận minh bạch, không suy đoán tự động.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="exportToCSV()" class="flex items-center gap-2 px-4 py-2 min-h-[44px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-lg font-medium text-xs hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors shadow-sm cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                Xuất danh sách
            </button>
            <button type="button" onclick="openBindModal()" class="flex items-center gap-2 px-4 py-2 min-h-[44px] bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-xs shadow-sm transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_link</span>
                Xác lập liên kết mới
            </button>
        </div>
    </div>

    <!-- Alert / Toast Banner -->
    <?php if ($message !== ''): ?>
        <div class="mb-6 p-4 rounded-xl border flex items-start gap-3 transition-colors shadow-sm <?= $messageType === 'success' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300' : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300' ?>">
            <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5" aria-hidden="true"><?= $messageType === 'success' ? 'check_circle' : 'error' ?></span>
            <div class="flex-1 text-sm font-medium leading-relaxed">
                <?= htmlE($message) ?>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Đóng thông báo" class="min-w-[44px] min-h-[2.5rem] flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-lg">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
            </button>
        </div>
    <?php endif; ?>

    <!-- Bento Stats Grid (4 Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- Card 1: Tổng liên kết -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center mb-3">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">link</span>
            </div>
            <div class="text-xs font-medium text-slate-500 mb-1">Tổng số liên kết</div>
            <div class="text-2xl font-semibold text-slate-900 dark:text-white leading-none tabular-nums"><?= $stats['total'] ?></div>
        </div>

        <!-- Card 2: Đang hoạt động -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">verified_user</span>
            </div>
            <div class="text-xs font-medium text-slate-500 mb-1">Đang hoạt động</div>
            <div class="text-2xl font-semibold text-emerald-600 dark:text-emerald-400 leading-none tabular-nums"><?= $stats['active'] ?></div>
        </div>

        <!-- Card 3: Doanh nghiệp đã gán -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">domain</span>
            </div>
            <div class="text-xs font-medium text-slate-500 mb-1">Doanh nghiệp đã kết nối</div>
            <div class="text-2xl font-semibold text-blue-600 dark:text-blue-400 leading-none tabular-nums"><?= $stats['enterprises'] ?></div>
        </div>

        <!-- Card 4: Tổng tài khoản DN -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center mb-3">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">badge</span>
            </div>
            <div class="text-xs font-medium text-slate-500 mb-1">Tài khoản đại diện</div>
            <div class="text-2xl font-semibold text-slate-900 dark:text-white leading-none tabular-nums"><?= $stats['accounts'] ?></div>
        </div>
    </div>

    <!-- Toolbar: Filters & Real-time Search -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm mb-6 flex flex-col md:flex-row items-center justify-between gap-3">
        <!-- Status Filter Tabs -->
        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 w-full md:w-auto overflow-x-auto">
            <button type="button" onclick="setTableFilter('all')" id="tab-all" class="tab-btn px-4 py-2 rounded-md text-xs font-medium transition-colors bg-white dark:bg-slate-700 text-primary dark:text-blue-400 shadow-sm cursor-pointer">
                Tất cả (<?= count($memberships) ?>)
            </button>
            <button type="button" onclick="setTableFilter('active')" id="tab-active" class="tab-btn px-4 py-2 rounded-md text-xs font-medium transition-colors text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white cursor-pointer">
                Đang hoạt động (<?= $stats['active'] ?>)
            </button>
            <button type="button" onclick="setTableFilter('inactive')" id="tab-inactive" class="tab-btn px-4 py-2 rounded-md text-xs font-medium transition-colors text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white cursor-pointer">
                Tạm ngưng (<?= $stats['total'] - $stats['active'] ?>)
            </button>
        </div>

        <!-- Search Input -->
        <div class="relative w-full md:w-96">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]" aria-hidden="true">search</span>
            <input type="text" id="tableSearch" aria-label="Tìm theo tên đại diện, tài khoản hoặc doanh nghiệp" onkeyup="filterTable()" placeholder="Tìm theo tên đại diện, username, doanh nghiệp..."
                   class="w-full min-h-[44px] pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs sm:text-sm font-normal text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
        </div>
    </div>

    <!-- Data Table Container -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden mb-10">
        <div class="overflow-x-auto table-responsive">
            <table class="w-full text-left border-collapse min-w-[950px]" id="membershipsTable">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 text-xs font-medium text-slate-500 bg-slate-50 dark:bg-slate-800/40">
                        <th class="py-3.5 px-5 whitespace-nowrap">Mã LK</th>
                        <th class="py-3.5 px-5 whitespace-nowrap">Đại diện doanh nghiệp</th>
                        <th class="py-3.5 px-5 whitespace-nowrap">Pháp nhân doanh nghiệp</th>
                        <th class="py-3.5 px-5 whitespace-nowrap">Vai trò</th>
                        <th class="py-3.5 px-5 whitespace-nowrap">Trạng thái</th>
                        <th class="py-3.5 px-5 whitespace-nowrap">Xác lập bởi</th>
                        <th class="py-3.5 px-5 whitespace-nowrap text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm font-normal text-slate-700 dark:text-slate-300">
                    <?php if (empty($memberships)): ?>
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-500 font-normal">
                                <span class="material-symbols-outlined text-4xl mb-2 text-slate-300" aria-hidden="true">link_off</span>
                                <p class="mb-0">Chưa có quan hệ tài khoản doanh nghiệp nào được xác lập.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($memberships as $row): ?>
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors membership-row"
                                data-status="<?= htmlE($row['status']) ?>"
                                data-search="<?= strtolower(htmlE($row['username'] . ' ' . $row['full_name'] . ' ' . $row['email'] . ' ' . $row['enterprise_name'] . ' ' . $row['tax_code'])) ?>">
                                
                                <!-- ID -->
                                <td class="py-3.5 px-5 tabular-nums font-mono text-xs text-slate-500 font-medium whitespace-nowrap">
                                    #<?= (int)$row['id'] ?>
                                </td>

                                <!-- User Info -->
                                <td class="py-3.5 px-5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-primary/10 border border-primary/20 text-primary dark:text-blue-400 flex items-center justify-center font-semibold text-xs shrink-0">
                                            <?= htmlE(mb_substr(trim($row['full_name']), 0, 1, 'UTF-8')) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-900 dark:text-white truncate">
                                                <?= htmlE($row['full_name']) ?>
                                            </div>
                                            <div class="text-xs text-slate-500 flex items-center gap-2 mt-0.5 whitespace-nowrap">
                                                <span class="font-mono font-medium bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-[11px]"><?= htmlE($row['username']) ?></span>
                                                <span class="truncate"><?= htmlE($row['email']) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Enterprise Info -->
                                <td class="py-3.5 px-5">
                                    <div class="font-semibold text-slate-900 dark:text-white flex items-center gap-1.5">
                                        <span class="truncate"><?= htmlE($row['enterprise_name']) ?></span>
                                        <?php if ((int)$row['is_verified'] === 1): ?>
                                            <span class="material-symbols-outlined text-emerald-500 text-[18px] shrink-0" title="Doanh nghiệp đã xác minh" aria-hidden="true">verified</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-xs text-slate-500 flex items-center gap-2 mt-0.5 whitespace-nowrap">
                                        <span>MST: <strong class="font-mono text-slate-700 dark:text-slate-300 tabular-nums font-medium"><?= htmlE($row['tax_code'] ?: 'N/A') ?></strong></span>
                                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                        <span class="text-amber-600 font-medium flex items-center gap-0.5 text-xs tabular-nums">
                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">star</span>
                                            <?= number_format((float)$row['trust_score'], 1) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Role -->
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-primary/10 text-primary dark:text-blue-300 border border-primary/20">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">badge</span>
                                        Đại diện
                                    </span>
                                </td>

                                <!-- Status -->
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <?php if ($row['status'] === 'active'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/80">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Hoạt động
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            Tạm ngưng
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Created By & Date -->
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <div class="text-xs text-slate-700 dark:text-slate-300 font-medium">
                                        <?= htmlE($row['creator_name'] ?: 'Quản trị viên') ?>
                                    </div>
                                    <div class="text-xs font-mono text-slate-500 mt-0.5 tabular-nums">
                                        <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                    </div>
                                </td>

                                <!-- Actions -->
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Toggle Status Button -->
                                        <form method="post" class="inline" onsubmit="return confirm('Bạn có chắc muốn <?= $row['status'] === 'active' ? 'tạm ngưng' : 'kích hoạt lại' ?> liên kết này?')">
                                            <?= CsrfManager::getFieldHtml() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="membership_id" value="<?= (int)$row['id'] ?>">
                                            <input type="hidden" name="target_status" value="<?= $row['status'] === 'active' ? 'inactive' : 'active' ?>">
                                            <button type="submit" aria-label="<?= $row['status'] === 'active' ? 'Tạm ngưng liên kết của ' . htmlE($row['full_name']) : 'Kích hoạt lại liên kết của ' . htmlE($row['full_name']) ?>" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center p-2 rounded-lg transition-colors cursor-pointer <?= $row['status'] === 'active' ? 'text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/40' : 'text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' ?>" title="<?= $row['status'] === 'active' ? 'Tạm ngưng liên kết' : 'Kích hoạt lại' ?>">
                                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?= $row['status'] === 'active' ? 'pause_circle' : 'play_circle' ?></span>
                                            </button>
                                        </form>

                                        <!-- View Partner -->
                                        <a href="enterprises.php?search=<?= htmlE(urlencode($row['tax_code'] ?: $row['enterprise_name'])) ?>" aria-label="Xem hồ sơ doanh nghiệp <?= htmlE($row['enterprise_name']) ?>" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center p-2 rounded-lg text-primary dark:text-blue-400 hover:bg-primary/10 dark:hover:bg-slate-800 transition-colors" title="Xem hồ sơ doanh nghiệp">
                                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Table Footer / Count -->
        <div class="p-4 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs font-medium text-slate-500">
            <div>
                Đang hiển thị <span id="visibleCount" class="text-primary dark:text-blue-400 font-semibold tabular-nums"><?= count($memberships) ?></span> trên tổng số <?= count($memberships) ?> liên kết.
            </div>
            <div class="flex items-center gap-1.5 text-slate-500">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">info</span>
                <span>Chỉ cán bộ có thẩm quyền Giáo vụ/Khoa mới được phép xác lập hoặc thay đổi liên kết.</span>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Xác lập Liên kết Doanh nghiệp mới -->
<div id="bindModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 sm:p-6 overflow-y-auto">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeBindModal()"></div>

    <!-- Modal Card -->
    <div class="relative w-full max-w-xl bg-white dark:bg-slate-900 rounded-2xl shadow-md border border-slate-200 dark:border-slate-800 p-5 sm:p-6 z-10">
        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-4 border-b border-slate-200 dark:border-slate-800 mb-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-primary text-white flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add_link</span>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white font-headline m-0">
                        Xác lập liên kết doanh nghiệp
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5 mb-0">
                        Gắn tài khoản đại diện với doanh nghiệp đối tác theo quyết định chính thức.
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeBindModal()" aria-label="Đóng hộp thoại xác lập liên kết" class="min-w-[44px] min-h-[2.5rem] rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
            </button>
        </div>

        <!-- Governance Invariant Notice -->
        <div class="mb-5 p-3.5 rounded-xl bg-primary/5 border border-primary/20 flex items-start gap-2.5">
            <span class="material-symbols-outlined text-primary text-[18px] shrink-0 mt-0.5" aria-hidden="true">policy</span>
            <div class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed font-normal">
                <strong class="font-semibold text-slate-900 dark:text-white">Nguyên tắc định danh:</strong> Giáo vụ/Khoa chỉ xác lập khi có hợp đồng hoặc thỏa thuận hợp tác đã được phê duyệt. Hệ thống nghiêm cấm tự suy diễn từ username hay email.
            </div>
        </div>

        <!-- Binding Form -->
        <form method="post" action="enterprise-memberships.php">
            <?= CsrfManager::getFieldHtml() ?>
            <input type="hidden" name="action" value="bind">

            <!-- Field 1: Select Enterprise Account -->
            <div class="mb-4">
                <label for="modalAccountId" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                    Tài khoản đại diện doanh nghiệp <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <select name="account_id" id="modalAccountId" required
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="">-- Chọn tài khoản người dùng doanh nghiệp --</option>
                        <?php foreach ($enterpriseAccounts as $acc): ?>
                            <option value="<?= (int)$acc['id'] ?>">
                                <?= htmlE($acc['username']) ?> — <?= htmlE($acc['full_name']) ?> (<?= htmlE($acc['email']) ?>)
                                <?php if ($acc['bound_enterprise_name']): ?>
                                    [Hiện tại: <?= htmlE($acc['bound_enterprise_name']) ?>]
                                <?php else: ?>
                                    [Chưa gán]
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="text-xs text-slate-500 mt-1 mb-0">
                    Chỉ hiển thị các tài khoản mang vai trò <code>enterprise</code> đang hoạt động trong hệ thống.
                </p>
            </div>

            <!-- Field 2: Select Enterprise -->
            <div class="mb-6">
                <label for="modalEnterpriseId" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                    Doanh nghiệp đối tác <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <select name="enterprise_id" id="modalEnterpriseId" required
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="">-- Chọn doanh nghiệp đối tác --</option>
                        <?php foreach ($activeEnterprises as $ent): ?>
                            <option value="<?= (int)$ent['id'] ?>">
                                <?= htmlE($ent['name']) ?> <?= $ent['tax_code'] ? '(MST: ' . htmlE($ent['tax_code']) . ')' : '' ?> <?= (int)$ent['is_verified'] === 1 ? '✓ Đã xác minh' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="text-xs text-slate-500 mt-1 mb-0">
                    Chỉ hiển thị các hồ sơ doanh nghiệp đối tác có trạng thái <code>active</code>.
                </p>
            </div>

            <!-- Modal Action Buttons -->
            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="closeBindModal()" class="px-4 py-2 min-h-[2.5rem] rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-medium text-xs hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                    Hủy bỏ
                </button>
                <button type="submit" class="flex items-center gap-2 px-5 py-2 min-h-[2.5rem] rounded-lg bg-primary hover:bg-blue-700 text-white font-medium text-xs shadow-sm transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check</span>
                    Xác lập liên kết
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // 1. Modal control
    function openBindModal() {
        document.getElementById('bindModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeBindModal() {
        document.getElementById('bindModal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    // 2. Table filtering & Realtime search
    let currentStatusFilter = 'all';

    function setTableFilter(status) {
        currentStatusFilter = status;
        
        // Update tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('bg-white', 'dark:bg-slate-700', 'text-primary', 'dark:text-blue-400', 'shadow-sm');
            btn.classList.add('text-slate-500', 'dark:text-slate-400');
        });

        const activeBtn = document.getElementById('tab-' + status);
        if (activeBtn) {
            activeBtn.classList.add('bg-white', 'dark:bg-slate-700', 'text-primary', 'dark:text-blue-400', 'shadow-sm');
            activeBtn.classList.remove('text-slate-500', 'dark:text-slate-400');
        }

        filterTable();
    }

    function filterTable() {
        const query = (document.getElementById('tableSearch').value || '').trim().toLowerCase();
        const rows = document.querySelectorAll('.membership-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const rowStatus = row.getAttribute('data-status');
            const rowSearch = row.getAttribute('data-search') || '';

            const statusMatch = (currentStatusFilter === 'all') || (rowStatus === currentStatusFilter);
            const searchMatch = query === '' || rowSearch.includes(query);

            if (statusMatch && searchMatch) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const counterEl = document.getElementById('visibleCount');
        if (counterEl) {
            counterEl.textContent = visibleCount;
        }
    }

    // 3. Export to CSV
    function exportToCSV() {
        const rows = document.querySelectorAll('#membershipsTable tr');
        let csvContent = "\uFEFF"; // UTF-8 BOM for Excel

        rows.forEach((row, rowIndex) => {
            if (row.style.display === 'none') return;
            const cols = row.querySelectorAll('th, td');
            let rowData = [];
            
            // Skip the last column (Actions)
            for (let i = 0; i < cols.length - 1; i++) {
                let text = cols[i].innerText.replace(/(\r\n|\n|\r)/gm, " ").trim();
                text = text.replace(/"/g, '""');
                rowData.push('"' + text + '"');
            }
            csvContent += rowData.join(',') + "\r\n";
        });

        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement("a");
        const url = URL.createObjectURL(blob);
        link.setAttribute("href", url);
        link.setAttribute("download", `QuanHe_TaiKhoan_DoanhNghiep_${new Date().toISOString().split('T')[0]}.csv`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
