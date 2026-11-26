<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRoles(['admin', 'dean', 'secretary', 'it_admin']);

$page_title = "Quản trị Đối tác B2B - Administrator";
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">
    <!-- Header: Trung tâm điều hành Mạng lưới Đối tác -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">handshake</span>
                <span>Hệ sinh thái Doanh nghiệp B2B</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Quản trị mạng lưới đối tác</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Quản lý vòng đời hợp tác, thông tin pháp nhân – người đại diện và thẩm định đối tác doanh nghiệp.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="window.exportToCSV()" class="px-4 py-2 min-h-[44px] bg-white border border-slate-200 text-slate-700 font-medium rounded-lg hover:bg-slate-50 transition-colors flex items-center gap-2 text-xs shadow-sm outline-none cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span> Xuất CSV
            </button>
            <a href="../register_enterprise.php" target="_blank" rel="noopener" class="px-4 py-2 min-h-[44px] bg-slate-900 text-white font-medium rounded-lg hover:bg-primary transition-colors flex items-center gap-2 text-xs shadow-sm no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_business</span> Thêm đối tác mới
            </a>
        </div>
    </header>

    <!-- Bento Stats: Thống kê thông minh -->
    <?php
    $stats = [
        'total' => (int)(fetchOne("SELECT COUNT(*) as c FROM enterprises WHERE status = 'active'")['c'] ?? 0),
        'verified' => (int)(fetchOne("SELECT COUNT(*) as c FROM enterprises WHERE status = 'active' AND is_verified = 1")['c'] ?? 0),
        'trust_avg' => (float)(fetchOne("SELECT AVG(trust_score) as a FROM enterprises WHERE status = 'active'")['a'] ?? 0),
        'topics' => (int)(fetchOne("SELECT COUNT(*) as c FROM enterprise_topics WHERE audit_status = 'approved'")['c'] ?? 0),
    ];
    $verifiedRate = $stats['total'] > 0 ? round(($stats['verified'] / $stats['total']) * 100) : 0;
    ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Stat 1: Tổng đối tác -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 border-l-4 border-l-primary shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-primary/10 text-primary rounded-lg flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">domain</span>
                </div>
                <p class="text-xs font-medium text-slate-500 mb-0">Tổng đối tác</p>
            </div>
            <p class="text-2xl sm:text-3xl font-semibold text-slate-900 tabular-nums mb-0"><?= (int)$stats['total'] ?></p>
        </div>

        <!-- Stat 2: Đã xác minh -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">verified</span>
                </div>
                <p class="text-xs font-medium text-slate-500 mb-0">Đã xác minh</p>
            </div>
            <div class="flex items-baseline gap-2">
                <p class="text-2xl sm:text-3xl font-semibold text-emerald-600 tabular-nums mb-0"><?= (int)$stats['verified'] ?></p>
                <span class="text-xs font-medium text-slate-500 tabular-nums">(<?= number_format($verifiedRate, 0) ?>%)</span>
            </div>
        </div>

        <!-- Stat 3: Điểm tin cậy TB -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">star</span>
                </div>
                <p class="text-xs font-medium text-slate-500 mb-0">Trust Score trung bình</p>
            </div>
            <p class="text-2xl sm:text-3xl font-semibold text-amber-600 tabular-nums mb-0"><?= number_format($stats['trust_avg'], 1) ?> <span class="text-sm text-slate-400 font-medium">/ 5.0</span></p>
        </div>

        <!-- Stat 4: North Star Dark Metric Card -->
        <div class="bg-slate-900 p-5 rounded-xl border border-slate-800 text-white shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-slate-400 mb-0">Đề tài B2B tiếp nhận</p>
                <span class="material-symbols-outlined text-blue-400 text-[20px]" aria-hidden="true">hub</span>
            </div>
            <p class="text-2xl sm:text-3xl font-semibold mb-1.5 tabular-nums"><?= (int)$stats['topics'] ?></p>
            <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span>Đã thẩm định sẵn sàng</span>
            </div>
        </div>
    </div>

    <!-- Toolbar: Bộ lọc & Tìm kiếm ghim nổi -->
    <div class="bg-white/95 backdrop-blur-sm border border-slate-200 p-3 rounded-xl shadow-sm flex flex-col xl:flex-row items-center justify-between gap-3 sticky top-4 z-40 min-w-0 max-w-full">
        <!-- Segmented Filter Pills -->
        <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-lg border border-slate-200 overflow-x-auto no-scrollbar w-full xl:w-auto xl:shrink-0 max-w-full">
            <button type="button" onclick="window.setFilter('all')" id="btn-all" class="filter-btn border-none bg-white px-3.5 py-1.5 rounded-md text-primary shadow-sm text-xs font-medium transition-colors outline-none whitespace-nowrap cursor-pointer">
                Tất cả <span id="count-all" class="opacity-70 tabular-nums"></span>
            </button>
            <button type="button" onclick="window.setFilter('pending')" id="btn-pending" class="filter-btn border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors outline-none whitespace-nowrap cursor-pointer">
                Chờ xác minh <span id="count-pending" class="opacity-70 tabular-nums"></span>
            </button>
            <button type="button" onclick="window.setFilter('verified')" id="btn-verified" class="filter-btn border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors outline-none whitespace-nowrap cursor-pointer">
                Đã xác minh <span id="count-verified" class="opacity-70 tabular-nums"></span>
            </button>
            <button type="button" onclick="window.setFilter('inactive')" id="btn-inactive" class="filter-btn border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors outline-none whitespace-nowrap cursor-pointer">
                Tạm ngưng <span id="count-inactive" class="opacity-70 tabular-nums"></span>
            </button>
        </div>

        <!-- Search Bar -->
        <div class="relative w-full xl:flex-1 xl:max-w-md min-w-0 group">
            <div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-colors pointer-events-none">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
            </div>
            <input type="search" id="searchInput" aria-label="Tìm kiếm đối tác doanh nghiệp" placeholder="Tìm tên đối tác, MST, đại diện, SĐT..."
                class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500/20 focus:border-primary focus:bg-white transition-colors outline-none">
        </div>
    </div>

    <!-- Partner Grid -->
    <div id="enterpriseGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 min-h-[300px]">
        <!-- Dynamic content via JS -->
    </div>

    <!-- Pagination -->
    <div id="paginationContainer" class="mt-6 flex justify-center items-center gap-3">
        <div id="paginationControls" class="flex gap-1.5 p-1.5 bg-white rounded-xl border border-slate-200 shadow-sm">
            <!-- Dynamic pagination buttons -->
        </div>
    </div>
</div>

<!-- Side-Drawer: Chi tiết Đối tác B2B (Off-Canvas Timeline Pattern) -->
<div id="panelOverlay" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] hidden opacity-0 transition-opacity duration-300" onclick="window.closeSidePanel()"></div>
<div id="sidePanel" role="dialog" aria-modal="true" aria-labelledby="panelCompanyName" class="fixed top-4 bottom-4 inset-x-3 sm:left-auto sm:right-4 w-auto sm:w-[calc(100vw-2rem)] max-w-2xl bg-white rounded-2xl shadow-md z-[101] translate-x-[110%] transition-transform flex flex-col overflow-hidden border border-slate-200">
    <div class="p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-4">
        <div class="min-w-0">
            <h2 class="text-lg sm:text-xl font-semibold text-slate-900 font-headline truncate m-0" id="panelCompanyName">Hồ sơ Doanh nghiệp</h2>
            <p class="text-xs font-medium text-slate-500 mt-0.5 mb-0">Thông tin chi tiết, pháp nhân &amp; người đại diện</p>
        </div>
        <button type="button" onclick="window.closeSidePanel()" aria-label="Đóng chi tiết doanh nghiệp" title="Đóng chi tiết doanh nghiệp" class="st-btn-icon min-w-[44px] min-h-[44px] rounded-lg hover:bg-white transition-colors text-slate-500 flex items-center justify-center border border-slate-200 shadow-sm bg-transparent outline-none cursor-pointer shrink-0">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
    </div>
    <div id="panelContent" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 no-scrollbar">
        <!-- Dynamic content via JS -->
    </div>
    <div id="panelActions" class="p-4 sm:p-5 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center gap-2.5">
        <!-- Dynamic actions via JS -->
    </div>
</div>

<script>
(() => {
    const csrfToken = <?= json_encode(CsrfManager::generateToken(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    let currentPage = 1;
    let currentSearch = '';
    let currentFilter = 'all';
    let allDataForExport = [];
    const enterpriseDataMap = {};

    function safeHttpUrl(raw) {
        if (typeof raw !== 'string') return '';
        const trimmed = raw.trim();
        return /^https?:\/\/[^\s]+$/i.test(trimmed) ? trimmed : '';
    }

    function safeLicenseHref(raw) {
        if (typeof raw !== 'string') return '';
        const trimmed = raw.trim();
        return /^(\.\.\/|\/)[A-Za-z0-9_.\-\/?=&%]+$/.test(trimmed) ? trimmed : '';
    }

    function formatDateVi(raw) {
        if (!raw) return 'Chưa rõ';
        const d = new Date(raw);
        return Number.isNaN(d.getTime()) ? String(raw) : d.toLocaleDateString('vi-VN');
    }

    function updateTabCounts(counts) {
        if (!counts) return;
        ['all', 'pending', 'verified', 'inactive'].forEach(key => {
            const el = document.getElementById('count-' + key);
            if (el && typeof counts[key] === 'number') {
                el.textContent = `(${counts[key]})`;
            }
        });
    }

    async function fetchEnterprises() {
        const grid = document.getElementById('enterpriseGrid');
        if (!grid) return;
        grid.style.opacity = '0.5';

        const url = `../api/admin/enterprises.php?action=list&page=${currentPage}&q=${encodeURIComponent(currentSearch)}&filter=${encodeURIComponent(currentFilter)}`;
        try {
            const res = await fetch(url);
            const data = await res.json();

            grid.innerHTML = '';
            grid.style.opacity = '1';
            allDataForExport = data.enterprises || [];
            updateTabCounts(data.counts);

            if (!data.enterprises || data.enterprises.length === 0) {
                grid.innerHTML = `<div class="col-span-full py-14 text-center bg-white rounded-xl border border-dashed border-slate-200 shadow-sm">
                    <div class="w-12 h-12 bg-slate-50 rounded-lg border border-slate-200 flex items-center justify-center mx-auto mb-3 text-slate-400">
                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">business_center</span>
                    </div>
                    <p class="text-slate-700 font-semibold text-sm mb-1">Không tìm thấy dữ liệu đối tác</p>
                    <p class="text-slate-500 text-xs mb-0">Thử thay đổi từ khóa hoặc bộ lọc trạng thái</p>
                </div>`;
                const pg = document.getElementById('paginationContainer');
                if (pg) pg.classList.add('hidden');
                return;
            }

            const pg = document.getElementById('paginationContainer');
            if (pg) pg.classList.remove('hidden');

            data.enterprises.forEach((ent, index) => {
                enterpriseDataMap[ent.id] = ent;
                const entId = Number(ent.id);
                const trustScore = parseFloat(ent.trust_score || 0);
                const trustPercent = Math.min(100, Math.max(0, (trustScore / 5) * 100));
                const initialLetter = ent.name ? String(ent.name).trim().charAt(0).toUpperCase() : 'B';
                const repName = ent.effective_representative_name || '';
                const repPos = ent.rep_position ? ` · ${ent.rep_position}` : '';
                const isInactive = ent.status === 'inactive';
                const isVerified = Number(ent.is_verified) === 1;

                const card = document.createElement('div');
                card.className = "enterprise-card bg-white p-5 rounded-xl border border-slate-200 shadow-sm relative overflow-hidden flex flex-col justify-between animate-entrance";
                card.style.animationDelay = `${index * 20}ms`;

                card.innerHTML = `
                    <div>
                        <!-- Top Header Row -->
                        <div class="flex items-start gap-3 mb-4">
                            <div class="w-11 h-11 rounded-lg bg-slate-900 text-white flex items-center justify-center font-semibold text-base flex-shrink-0">
                                ${escapeHtml(initialLetter)}
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-base font-semibold text-slate-900 mb-1 leading-snug line-clamp-2 m-0" title="${escapeHtml(ent.name)}">
                                    ${escapeHtml(ent.name)}
                                </h3>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 bg-slate-100 text-slate-600 border border-slate-200 rounded-md text-xs font-mono font-medium tabular-nums">
                                        #${escapeHtml(String(entId).padStart(4, '0'))}
                                    </span>
                                    ${isInactive ? `
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 rounded-md text-xs font-medium">
                                            <span class="material-symbols-outlined text-[13px]" aria-hidden="true">pause_circle</span>
                                            Tạm ngưng
                                        </span>
                                    ` : isVerified ? `
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-md text-xs font-medium">
                                            <span class="material-symbols-outlined text-[13px]" aria-hidden="true">check_circle</span>
                                            Đã xác minh
                                        </span>
                                    ` : `
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 rounded-md text-xs font-medium">
                                            <span class="material-symbols-outlined text-[13px]" aria-hidden="true">schedule</span>
                                            Chờ duyệt
                                        </span>
                                    `}
                                </div>
                            </div>
                        </div>

                        <!-- Representative & Contact Preview -->
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-lg border border-slate-200 text-slate-700">
                                <span class="material-symbols-outlined text-primary text-[17px] shrink-0" aria-hidden="true">person</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold truncate mb-0 ${repName ? 'text-slate-900' : 'text-amber-700'}">
                                        ${escapeHtml(repName ? (repName + repPos) : 'Chưa cập nhật đại diện')}
                                    </p>
                                    ${ent.representative_source === 'REPRESENTATIVE_ACCOUNT' ? `<p class="text-[11px] text-slate-500 truncate mb-0">Theo tài khoản @${escapeHtml(ent.rep_account_username || '')}</p>` : ''}
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div class="flex items-center gap-1.5 p-2 bg-slate-50 rounded-lg border border-slate-200 text-slate-600 min-w-0">
                                    <span class="material-symbols-outlined text-primary text-[15px] shrink-0" aria-hidden="true">mail</span>
                                    <span class="text-xs font-medium truncate" title="${escapeHtml(ent.email || '')}">${escapeHtml(ent.email || 'Chưa có email')}</span>
                                </div>
                                <div class="flex items-center gap-1.5 p-2 bg-slate-50 rounded-lg border border-slate-200 text-slate-600 min-w-0">
                                    <span class="material-symbols-outlined text-slate-400 text-[15px] shrink-0" aria-hidden="true">receipt_long</span>
                                    <span class="text-xs font-mono font-medium truncate tabular-nums">MST: ${escapeHtml(ent.tax_code || 'N/A')}</span>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-1 text-xs">
                                    <span class="font-medium text-slate-500">Tin cậy: <strong class="text-slate-900 tabular-nums font-semibold">${trustScore.toFixed(1)}/5.0</strong></span>
                                    <span class="font-medium text-slate-500 tabular-nums">${Number(ent.approved_topics_count || 0)} đề tài · ${Number(ent.active_interns_count || 0)} SV</span>
                                </div>
                                <div class="w-full bg-slate-100 h-1.5 rounded-md overflow-hidden">
                                    <div class="bg-primary h-full rounded-md transition-all" style="width: ${trustPercent}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-2 pt-3 border-t border-slate-200">
                        <button type="button" onclick="window.openSidePanel(${entId})" class="flex-1 min-h-[2.5rem] px-3 py-2 bg-slate-900 text-white rounded-lg font-medium text-xs hover:bg-primary shadow-sm transition-colors flex items-center justify-center gap-1.5 border-none outline-none cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">visibility</span>
                            Chi tiết &amp; Sửa
                        </button>
                        <button type="button" onclick="window.openEditEnterprise(${entId})" aria-label="Chỉnh sửa hồ sơ đối tác" title="Chỉnh sửa hồ sơ" class="min-w-[44px] min-h-[2.5rem] rounded-lg bg-primary/10 text-primary border border-primary/20 hover:bg-primary hover:text-white flex items-center justify-center transition-colors outline-none cursor-pointer shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                        </button>
                        ${isInactive ? `
                            ${!isVerified ? `
                                <button type="button" onclick="window.toggleVerify(${entId}, 1)"
                                    aria-label="Xác minh và kích hoạt đối tác"
                                    title="Xác minh và kích hoạt ngay"
                                    class="min-w-[44px] min-h-[2.5rem] rounded-lg flex items-center justify-center transition-colors border outline-none cursor-pointer shrink-0 bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-600 hover:text-white">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                                </button>
                            ` : ''}
                            <button type="button" onclick="window.restoreEnterprise(${entId})" aria-label="Kích hoạt lại đối tác" title="Kích hoạt lại đối tác" class="min-w-[44px] min-h-[2.5rem] rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200 hover:bg-emerald-600 hover:text-white flex items-center justify-center transition-colors outline-none cursor-pointer shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">settings_backup_restore</span>
                            </button>
                        ` : `
                            <button type="button" onclick="window.toggleVerify(${entId}, ${isVerified ? 0 : 1})"
                                aria-label="${isVerified ? 'Thu hồi xác minh' : 'Xác minh đối tác'}"
                                title="${isVerified ? 'Thu hồi xác minh' : 'Xác minh ngay'}"
                                class="min-w-[44px] min-h-[2.5rem] rounded-lg flex items-center justify-center transition-colors border outline-none cursor-pointer shrink-0 ${isVerified ? 'bg-amber-50 text-amber-600 border-amber-200 hover:bg-amber-500 hover:text-white' : 'bg-emerald-50 text-emerald-600 border-emerald-200 hover:bg-emerald-600 hover:text-white'}">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">${isVerified ? 'verified' : 'check_circle'}</span>
                            </button>
                            <button type="button" onclick="window.deleteEnterprise(${entId})" aria-label="Đình chỉ đối tác" title="Đình chỉ đối tác" class="min-w-[44px] min-h-[2.5rem] rounded-lg bg-white border border-slate-200 text-slate-500 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 flex items-center justify-center transition-colors outline-none cursor-pointer shrink-0">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">block</span>
                            </button>
                        `}
                    </div>
                `;
                grid.appendChild(card);
            });

            renderPagination(data.total_pages || 1);
        } catch (e) {
            grid.style.opacity = '1';
            grid.innerHTML = '<p class="text-rose-600 font-medium text-center col-span-full py-12">Lỗi tải dữ liệu đối tác. Vui lòng thử lại.</p>';
        }
    }

    function renderPagination(totalPages) {
        const container = document.getElementById('paginationControls');
        if (!container) return;
        container.innerHTML = '';
        if (totalPages <= 1) return;

        for (let i = 1; i <= totalPages; i++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.innerText = i;
            btn.className = `w-9 h-9 rounded-lg text-xs font-medium transition-colors border-none outline-none cursor-pointer ${i === currentPage ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 hover:text-primary'}`;
            btn.onclick = () => {
                currentPage = i;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                fetchEnterprises();
            };
            container.appendChild(btn);
        }
    }

    function setFilter(status) {
        currentFilter = status;
        currentPage = 1;

        document.querySelectorAll('.filter-btn').forEach(b => {
            b.className = "filter-btn border-none bg-transparent px-3.5 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors outline-none whitespace-nowrap cursor-pointer";
        });

        const activeBtn = document.getElementById('btn-' + status);
        if (activeBtn) {
            activeBtn.className = "filter-btn border-none bg-white px-3.5 py-1.5 rounded-md text-primary shadow-sm text-xs font-medium transition-colors outline-none whitespace-nowrap cursor-pointer";
        }

        fetchEnterprises();
    }

    function showDrawer() {
        const panel = document.getElementById('sidePanel');
        const overlay = document.getElementById('panelOverlay');
        if (!panel || !overlay) return;
        overlay.classList.remove('hidden');
        setTimeout(() => {
            overlay.classList.remove('opacity-0');
            panel.classList.remove('translate-x-[110%]');
        }, 10);
    }

    function renderSidePanelView(ent) {
        const content = document.getElementById('panelContent');
        const actions = document.getElementById('panelActions');
        const companyHeader = document.getElementById('panelCompanyName');
        if (!content || !actions || !companyHeader) return;

        const entId = Number(ent.id);
        const initialLetter = ent.name ? String(ent.name).trim().charAt(0).toUpperCase() : 'B';
        const isInactive = ent.status === 'inactive';
        const isVerified = Number(ent.is_verified) === 1;
        const websiteUrl = safeHttpUrl(ent.website_url || '');
        const licenseHref = safeLicenseHref(ent.license_url || '');
        const repName = ent.effective_representative_name || '';
        const repPhone = ent.effective_rep_phone || '';

        companyHeader.innerText = ent.name || 'Hồ sơ Doanh nghiệp';

        content.innerHTML = `
            <!-- Top Hero Card in Drawer -->
            <div class="p-5 bg-slate-900 text-white rounded-xl border border-slate-800 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-12 h-12 rounded-lg bg-white/10 text-white flex items-center justify-center font-semibold text-xl border border-white/10 shrink-0">
                            ${escapeHtml(initialLetter)}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-mono font-medium text-slate-400 mb-0.5">Mã đối tác: #${escapeHtml(String(entId).padStart(4, '0'))}</p>
                            <h2 class="text-base sm:text-lg font-semibold text-white leading-tight break-words m-0">${escapeHtml(ent.name)}</h2>
                            ${ent.full_name_vn ? `<p class="text-xs text-slate-300 mt-0.5 break-words mb-0">${escapeHtml(ent.full_name_vn)}</p>` : ''}
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 ${isInactive ? 'bg-rose-500/20 text-rose-200 border border-rose-500/30' : isVerified ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30'} rounded-md text-xs font-medium shrink-0">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">${isInactive ? 'pause_circle' : isVerified ? 'verified' : 'schedule'}</span>
                        ${isInactive ? 'Tạm ngưng' : isVerified ? 'Đã xác minh' : 'Chờ duyệt'}
                    </span>
                </div>
            </div>

            <!-- 3-Col Stat Boxes -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                    <p class="text-xs font-medium text-slate-500 mb-1">Mã số thuế</p>
                    <p class="text-sm font-mono font-semibold text-slate-900 tabular-nums break-all mb-0">${escapeHtml(ent.tax_code || 'Chưa cập nhật')}</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                    <p class="text-xs font-medium text-slate-500 mb-1">Điểm tin cậy</p>
                    <p class="text-sm font-mono font-semibold text-amber-600 tabular-nums mb-0">${parseFloat(ent.trust_score || 0).toFixed(1)} <span class="text-xs text-slate-400 font-medium">/ 5.0</span></p>
                </div>
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                    <p class="text-xs font-medium text-slate-500 mb-1">Hạn mức Giấy GT</p>
                    <p class="text-sm font-mono font-semibold text-primary tabular-nums mb-0">${Number(ent.max_letters || 5)} <span class="text-xs text-slate-500 font-normal">giấy/đợt</span></p>
                </div>
            </div>

            <!-- Contact & Legal Info -->
            <div class="p-5 bg-white border border-slate-200 rounded-xl shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <h3 class="text-xs font-semibold text-slate-900 m-0">Thông tin liên hệ &amp; Pháp nhân</h3>
                    <button type="button" onclick="window.openEditEnterprise(${entId})" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary/10 text-primary hover:bg-primary hover:text-white text-xs font-medium transition-colors border border-primary/20 cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">edit</span>
                        Bổ sung / Chỉnh sửa
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="flex items-start gap-3 sm:col-span-2 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-primary shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">corporate_fare</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 mb-0">Tên đầy đủ theo ĐKKD</p>
                            <p class="font-semibold text-slate-900 text-sm mt-0.5 break-words mb-0">${escapeHtml(ent.full_name_vn || 'Chưa bổ sung tên pháp nhân đầy đủ')}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 sm:col-span-2 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-primary shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="text-xs font-medium text-slate-500 mb-0">Người đại diện hợp tác</p>
                                ${ent.representative_source === 'REPRESENTATIVE_ACCOUNT' ? `<span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-medium">Theo tài khoản đại diện (@${escapeHtml(ent.rep_account_username || '')})</span>` : ''}
                            </div>
                            <p class="font-semibold text-slate-900 text-sm mt-0.5 break-words mb-0">
                                ${escapeHtml(repName || 'Chưa cập nhật')}
                                ${ent.rep_position ? `<span class="text-xs font-normal text-slate-500"> — ${escapeHtml(ent.rep_position)}</span>` : ''}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-primary shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">call</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 mb-0">Số điện thoại liên hệ</p>
                            <p class="font-mono font-semibold text-slate-900 text-sm mt-0.5 tabular-nums mb-0">${escapeHtml(repPhone || 'Chưa cập nhật')}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-primary shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">mail</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 mb-0">Email doanh nghiệp</p>
                            <p class="font-medium text-slate-900 text-sm mt-0.5 break-all mb-0">${escapeHtml(ent.email || 'Chưa cập nhật')}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-primary shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">language</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 mb-0">Website doanh nghiệp</p>
                            ${websiteUrl
                                ? `<a href="${escapeHtml(websiteUrl)}" target="_blank" rel="noopener noreferrer" class="font-medium text-primary hover:underline text-sm mt-0.5 block truncate">${escapeHtml(websiteUrl)}</a>`
                                : `<p class="font-normal text-slate-500 text-sm mt-0.5 mb-0">Chưa cập nhật</p>`
                            }
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-primary shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">badge</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 mb-0">Tài khoản đăng nhập đại diện</p>
                            <p class="font-medium text-slate-900 text-sm mt-0.5 break-words mb-0">
                                ${ent.rep_account_username ? `@${escapeHtml(ent.rep_account_username)} (${escapeHtml(ent.rep_account_email || '')})` : 'Chưa liên kết tài khoản'}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 sm:col-span-2 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-primary shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">location_on</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 mb-0">Địa chỉ trụ sở</p>
                            <p class="font-medium text-slate-900 text-sm leading-relaxed mt-0.5 break-words mb-0">${escapeHtml(ent.address || 'Chưa cập nhật')}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 sm:col-span-2 p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-primary shrink-0">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-slate-500 mb-0">Giấy phép kinh doanh (ĐKKD)</p>
                            ${licenseHref
                                ? `<a href="${escapeHtml(licenseHref)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-medium text-primary hover:underline text-sm mt-0.5">Tải xuống hồ sơ ĐKKD <span class="material-symbols-outlined text-[15px]" aria-hidden="true">open_in_new</span></a>`
                                : `<p class="font-normal text-slate-500 text-sm mt-0.5 mb-0">Doanh nghiệp chưa tải lên tệp GPKD</p>`
                            }
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Audit Notice -->
            <div class="p-4 bg-primary/5 rounded-xl border border-primary/20">
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="material-symbols-outlined text-primary text-[18px]" aria-hidden="true">verified_user</span>
                    <h4 class="font-semibold text-primary text-xs m-0">Ghi chú quản trị &amp; Tuân thủ</h4>
                </div>
                <p class="text-xs font-normal text-slate-600 leading-relaxed mb-0">
                    Tham gia mạng lưới ngày <strong class="font-mono">${escapeHtml(formatDateVi(ent.created_at))}</strong>. Đang có <strong class="tabular-nums">${Number(ent.approved_topics_count || 0)}</strong> đề tài được duyệt và <strong class="tabular-nums">${Number(ent.active_interns_count || 0)}</strong> sinh viên thực tập/phân công.
                </p>
            </div>
        `;

        actions.innerHTML = `
            <button type="button" onclick="window.closeSidePanel()" class="px-4 py-2 min-h-[44px] text-xs font-medium text-slate-700 border border-slate-200 rounded-lg bg-white hover:bg-slate-50 cursor-pointer transition-colors">
                Đóng
            </button>
            <button type="button" onclick="window.openEditEnterprise(${entId})" class="px-4 py-2 min-h-[44px] bg-primary/10 text-primary border border-primary/20 rounded-lg font-medium text-xs hover:bg-primary hover:text-white transition-colors cursor-pointer flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">edit</span> Chỉnh sửa
            </button>
            ${isInactive ? `
                <button type="button" onclick="window.restoreEnterprise(${entId})" class="flex-1 px-4 py-2 min-h-[44px] bg-emerald-600 text-white rounded-lg font-medium text-xs hover:bg-emerald-700 shadow-sm transition-colors cursor-pointer">
                    Kích hoạt lại
                </button>
            ` : `
                <button type="button" onclick="window.toggleVerify(${entId}, ${isVerified ? 0 : 1})"
                    class="flex-1 px-4 py-2 min-h-[44px] rounded-lg font-medium text-xs shadow-sm transition-colors border-none outline-none cursor-pointer ${isVerified ? 'bg-amber-500 text-white hover:bg-amber-600' : 'bg-slate-900 text-white hover:bg-primary'}">
                    ${isVerified ? 'Thu hồi xác minh' : 'Xác minh đối tác'}
                </button>
                <button type="button" onclick="window.deleteEnterprise(${entId})" class="px-4 py-2 min-h-[44px] bg-rose-50 text-rose-600 rounded-lg font-medium text-xs hover:bg-rose-600 hover:text-white transition-colors border border-rose-200 outline-none cursor-pointer">
                    Đình chỉ
                </button>
            `}
        `;
    }

    function openSidePanel(entId) {
        const ent = enterpriseDataMap[entId];
        if (!ent) return;
        renderSidePanelView(ent);
        showDrawer();
    }

    function openEditEnterprise(entId) {
        const ent = enterpriseDataMap[entId];
        if (!ent) return;
        const content = document.getElementById('panelContent');
        const actions = document.getElementById('panelActions');
        const companyHeader = document.getElementById('panelCompanyName');
        if (!content || !actions || !companyHeader) return;

        const prefillRepName = ent.representative_name || ent.rep_account_name || '';
        const fromAccountHint = !ent.representative_name && ent.rep_account_name;

        companyHeader.innerText = `Chỉnh sửa: ${ent.name || 'Doanh nghiệp'}`;

        content.innerHTML = `
            <form id="enterpriseEditForm" class="space-y-4" onsubmit="event.preventDefault(); window.saveEnterpriseEdit(${Number(ent.id)}); return false;">
                <div id="editEntError" class="hidden p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium"></div>

                <div class="p-4 sm:p-5 bg-slate-50 rounded-xl border border-slate-200 space-y-3.5">
                    <h5 class="text-xs font-semibold text-slate-900 m-0">1. Thông tin pháp nhân</h5>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="edit_ent_name" class="block text-xs font-medium text-slate-600 mb-1">Tên viết tắt / Thương hiệu (*)</label>
                            <input id="edit_ent_name" name="name" type="text" required value="${escapeHtml(ent.name || '')}" class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                        <div>
                            <label for="edit_ent_tax" class="block text-xs font-medium text-slate-600 mb-1">Mã số thuế (*)</label>
                            <input id="edit_ent_tax" name="tax_code" type="text" required value="${escapeHtml(ent.tax_code || '')}" class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-mono font-medium text-slate-900 tabular-nums focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="edit_ent_full_vn" class="block text-xs font-medium text-slate-600 mb-1">Tên đầy đủ theo Giấy ĐKKD</label>
                            <input id="edit_ent_full_vn" name="full_name_vn" type="text" value="${escapeHtml(ent.full_name_vn || '')}" placeholder="Ví dụ: Công ty TNHH Công nghệ..." class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                        <div>
                            <label for="edit_ent_website" class="block text-xs font-medium text-slate-600 mb-1">Website</label>
                            <input id="edit_ent_website" name="website_url" type="url" value="${escapeHtml(ent.website_url || '')}" placeholder="https://example.vn" class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                        <div>
                            <label for="edit_ent_max_letters" class="block text-xs font-medium text-slate-600 mb-1">Hạn mức Giấy giới thiệu</label>
                            <input id="edit_ent_max_letters" name="max_letters" type="number" min="1" max="100" required value="${Number(ent.max_letters || 5)}" class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-mono font-medium text-slate-900 tabular-nums focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="edit_ent_address" class="block text-xs font-medium text-slate-600 mb-1">Địa chỉ trụ sở</label>
                            <textarea id="edit_ent_address" name="address" rows="2" placeholder="Số nhà, đường, phường/xã, tỉnh/thành phố..." class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-normal text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">${escapeHtml(ent.address || '')}</textarea>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-5 bg-slate-50 rounded-xl border border-slate-200 space-y-3.5">
                    <h5 class="text-xs font-semibold text-slate-900 m-0">2. Người đại diện hợp tác &amp; Liên hệ</h5>
                    ${fromAccountHint ? `
                        <p class="text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded-lg px-3 py-2 mb-0">
                            Tên người đại diện đang gợi ý từ tài khoản liên kết (@${escapeHtml(ent.rep_account_username || '')}). Nhấn Lưu để xác nhận chính thức vào hồ sơ doanh nghiệp.
                        </p>
                    ` : ''}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="edit_ent_rep_name" class="block text-xs font-medium text-slate-600 mb-1">Họ tên người đại diện</label>
                            <input id="edit_ent_rep_name" name="representative_name" type="text" value="${escapeHtml(prefillRepName)}" placeholder="Nguyễn Văn A" class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                        <div>
                            <label for="edit_ent_rep_pos" class="block text-xs font-medium text-slate-600 mb-1">Chức vụ</label>
                            <input id="edit_ent_rep_pos" name="rep_position" type="text" value="${escapeHtml(ent.rep_position || '')}" placeholder="Giám đốc / Trưởng phòng HR" class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                        <div>
                            <label for="edit_ent_rep_phone" class="block text-xs font-medium text-slate-600 mb-1">Số điện thoại liên hệ</label>
                            <input id="edit_ent_rep_phone" name="rep_phone" type="text" value="${escapeHtml(ent.effective_rep_phone || '')}" placeholder="09xx xxx xxx" class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-mono font-medium text-slate-900 tabular-nums focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                        <div>
                            <label for="edit_ent_email" class="block text-xs font-medium text-slate-600 mb-1">Email doanh nghiệp (*)</label>
                            <input id="edit_ent_email" name="email" type="email" required value="${escapeHtml(ent.email || '')}" class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-primary outline-none">
                        </div>
                    </div>
                </div>
            </form>
        `;

        actions.innerHTML = `
            <button type="button" onclick="window.openSidePanel(${Number(ent.id)})" class="flex-1 py-2.5 min-h-[44px] text-xs font-medium text-slate-700 border border-slate-200 rounded-lg bg-white hover:bg-slate-50 cursor-pointer transition-colors">
                Hủy chỉnh sửa
            </button>
            <button type="button" id="saveEditEntBtn" onclick="window.saveEnterpriseEdit(${Number(ent.id)})" class="flex-[2] py-2.5 min-h-[44px] bg-slate-900 text-white rounded-lg font-medium text-xs hover:bg-primary shadow-sm transition-colors cursor-pointer flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">save</span> Lưu hồ sơ pháp nhân
            </button>
        `;

        showDrawer();
    }

    async function saveEnterpriseEdit(entId) {
        const form = document.getElementById('enterpriseEditForm');
        const errBox = document.getElementById('editEntError');
        const btn = document.getElementById('saveEditEntBtn');
        if (!form) return;

        if (!form.reportValidity()) return;
        if (errBox) errBox.classList.add('hidden');
        if (btn) btn.disabled = true;

        try {
            const fd = new FormData(form);
            fd.append('csrf_token', csrfToken);
            fd.append('action', 'edit');
            fd.append('id', String(entId));

            const res = await fetch('../api/admin/enterprises.php', { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success && data.enterprise) {
                enterpriseDataMap[entId] = data.enterprise;
                Toast.fire({ icon: 'success', title: data.message });
                renderSidePanelView(data.enterprise);
                fetchEnterprises();
            } else {
                if (errBox) {
                    errBox.textContent = data.message || 'Không thể lưu thông tin.';
                    errBox.classList.remove('hidden');
                }
                Toast.fire({ icon: 'error', title: data.message || 'Lỗi cập nhật' });
            }
        } catch (err) {
            if (errBox) {
                errBox.textContent = 'Lỗi kết nối máy chủ khi lưu hồ sơ.';
                errBox.classList.remove('hidden');
            }
            Toast.fire({ icon: 'error', title: 'Lỗi kết nối máy chủ' });
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function closeSidePanel() {
        const panel = document.getElementById('sidePanel');
        const overlay = document.getElementById('panelOverlay');
        if (!panel || !overlay) return;

        panel.classList.add('translate-x-[110%]');
        overlay.classList.add('opacity-0');
        setTimeout(() => {
            overlay.classList.add('hidden');
        }, 400);
    }

    async function toggleVerify(id, status) {
        const { isConfirmed } = await Swal.fire({
            title: status === 1 ? 'Xác minh doanh nghiệp?' : 'Hủy xác minh?',
            text: 'Doanh nghiệp sẽ nhận được thông báo về thay đổi trạng thái hoạt động này.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Xác nhận ngay',
            cancelButtonText: 'Hủy',
            confirmButtonColor: status === 1 ? '#0f172a' : '#ef4444',
            customClass: {
                popup: 'rounded-2xl p-6',
                confirmButton: 'rounded-lg px-5 py-2.5 text-xs font-medium',
                cancelButton: 'rounded-lg px-5 py-2.5 text-xs font-medium'
            }
        });

        if (isConfirmed) {
            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('action', 'toggle_verify');
            fd.append('id', id);
            fd.append('is_verified', status);

            const res = await fetch('../api/admin/enterprises.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                Toast.fire({ icon: 'success', title: data.message });
                fetchEnterprises();
                closeSidePanel();
            } else {
                Toast.fire({ icon: 'error', title: data.message || 'Lỗi thao tác' });
            }
        }
    }

    async function deleteEnterprise(id) {
        const { isConfirmed } = await Swal.fire({
            title: 'Đình chỉ doanh nghiệp?',
            text: 'Hành động này sẽ tạm ngưng hiển thị đối tác ở danh sách hoạt động chính.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Đình chỉ ngay',
            cancelButtonText: 'Hủy',
            confirmButtonColor: '#ef4444',
            customClass: {
                popup: 'rounded-2xl p-6',
                confirmButton: 'rounded-lg px-5 py-2.5 text-xs font-medium',
                cancelButton: 'rounded-lg px-5 py-2.5 text-xs font-medium'
            }
        });

        if (isConfirmed) {
            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('action', 'delete');
            fd.append('id', id);
            const res = await fetch('../api/admin/enterprises.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                Toast.fire({ icon: 'success', title: data.message || 'Đã đình chỉ hoạt động đối tác' });
                fetchEnterprises();
                closeSidePanel();
            } else {
                Toast.fire({ icon: 'error', title: data.message || 'Lỗi đình chỉ đối tác' });
            }
        }
    }

    async function restoreEnterprise(id) {
        const { isConfirmed } = await Swal.fire({
            title: 'Kích hoạt lại doanh nghiệp?',
            text: 'Đối tác sẽ được chuyển lại danh sách hoạt động.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Kích hoạt ngay',
            cancelButtonText: 'Hủy',
            confirmButtonColor: '#059669',
            customClass: {
                popup: 'rounded-2xl p-6',
                confirmButton: 'rounded-lg px-5 py-2.5 text-xs font-medium',
                cancelButton: 'rounded-lg px-5 py-2.5 text-xs font-medium'
            }
        });

        if (isConfirmed) {
            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('action', 'restore');
            fd.append('id', id);
            const res = await fetch('../api/admin/enterprises.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                Toast.fire({ icon: 'success', title: data.message });
                fetchEnterprises();
                closeSidePanel();
            } else {
                Toast.fire({ icon: 'error', title: data.message || 'Lỗi kích hoạt đối tác' });
            }
        }
    }

    function exportToCSV() {
        if (allDataForExport.length === 0) {
            Toast.fire({ icon: 'info', title: 'Không có dữ liệu đối tác để xuất' });
            return;
        }
        const csvSafe = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
        let csv = "\uFEFF";
        csv += "Tên Doanh nghiệp,Tên đầy đủ ĐKKD,Mã số thuế,Email,Người đại diện,Chức vụ,Điện thoại,Website,Địa chỉ,Hạn mức GGT,Trạng thái xác minh,Trạng thái hoạt động\n";
        allDataForExport.forEach(ent => {
            csv += [
                csvSafe(ent.name),
                csvSafe(ent.full_name_vn),
                csvSafe(ent.tax_code),
                csvSafe(ent.email),
                csvSafe(ent.effective_representative_name),
                csvSafe(ent.rep_position),
                csvSafe(ent.effective_rep_phone),
                csvSafe(ent.website_url),
                csvSafe(ent.address),
                csvSafe(ent.max_letters || 5),
                csvSafe(Number(ent.is_verified) === 1 ? 'Đã xác minh' : 'Chờ xác minh'),
                csvSafe(ent.status === 'active' ? 'Hoạt động' : 'Tạm ngưng')
            ].join(',') + "\n";
        });
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement("a");
        const url = URL.createObjectURL(blob);
        link.setAttribute("href", url);
        link.setAttribute("download", `B2B_Partners_${new Date().toISOString().split('T')[0]}.csv`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        Toast.fire({ icon: 'success', title: 'Đã xuất danh sách đối tác B2B thành công' });
    }

    window.setFilter = setFilter;
    window.openSidePanel = openSidePanel;
    window.openEditEnterprise = openEditEnterprise;
    window.saveEnterpriseEdit = saveEnterpriseEdit;
    window.closeSidePanel = closeSidePanel;
    window.toggleVerify = toggleVerify;
    window.deleteEnterprise = deleteEnterprise;
    window.restoreEnterprise = restoreEnterprise;
    window.exportToCSV = exportToCSV;

    if (!window._enterprisesEscBound) {
        window._enterprisesEscBound = true;
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeSidePanel();
        });
    }

    const searchInputEl = document.getElementById('searchInput');
    if (searchInputEl) {
        let searchTimeout;
        searchInputEl.oninput = (e) => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentSearch = e.target.value;
                currentPage = 1;
                fetchEnterprises();
            }, 250);
        };
    }

    fetchEnterprises();
})();
</script>

<style>
    .animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    @keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>

<?php include '../includes/footer.php'; ?>
