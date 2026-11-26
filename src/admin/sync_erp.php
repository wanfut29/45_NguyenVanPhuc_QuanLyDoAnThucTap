<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/CoreApiGateway.php';
checkRoles(['it_admin', 'admin']);
$page_title = 'Cổng Giao tiếp Core API';

$gateway = new CoreApiGateway();
$erpMode = $gateway->getSourceMode();
$erpModeMeta = [
    'REAL_ERP' => [
        'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'icon' => 'verified',
        'title' => 'Nguồn dữ liệu: Edu/ERP Chính thức (ERP_API_URL)',
        'desc' => 'Đang kết nối tới cổng API chính thức qua biến môi trường ERP_API_URL.',
    ],
    'TEST_MOCK' => [
        'badge' => 'bg-amber-50 text-amber-800 border-amber-200',
        'icon' => 'science',
        'title' => 'Môi trường QA · Nguồn giả lập kiểm thử (ErpMockProvider)',
        'desc' => 'Biến môi trường ERP_API_URL chưa được thiết lập; trong chế độ kiểm thử (APP_ENV=test), hệ thống dùng bộ dữ liệu giả lập tổng hợp để thử luồng đồng bộ.',
    ],
    'UNCONFIGURED' => [
        'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
        'icon' => 'link_off',
        'title' => 'Chưa cấu hình cổng ERP chính thức (ERP_API_URL)',
        'desc' => 'Cổng đồng bộ vận hành đang khóa an toàn do chưa khai báo biến môi trường ERP_API_URL.',
    ],
][$erpMode];

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    
    <!-- Header -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">hub</span>
                <span>Quản trị hệ thống · Đồng bộ ERP</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Cổng giao tiếp Core API</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-xs sm:text-sm font-normal mb-0">Thiết lập luồng (Stream) lấy metadata sinh viên và khối lượng học tập từ máy chủ Edu.</p>
        </div>
    </header>

    <div id="syncStatusContainer" class="hidden mb-6 border border-slate-200 dark:border-slate-800 rounded-xl bg-white dark:bg-slate-900 overflow-hidden shadow-sm">
        <div class="p-5 sm:p-6">
            <div class="flex items-center justify-between gap-4 mb-6">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-lg bg-primary/10 flex items-center justify-center text-primary">
                        <span class="material-symbols-outlined text-[24px] animate-spin" aria-hidden="true">sync</span>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold font-headline text-slate-900 dark:text-white m-0">Tiến trình đồng bộ luồng</h2>
                        <p id="currentActionText" class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5 mb-0">Đang khởi tạo kết nối...</p>
                    </div>
                </div>
                <div class="text-right">
                    <div id="percentageText" class="text-3xl font-semibold font-headline text-primary tabular-nums">0%</div>
                    <p id="countStatusText" class="text-xs font-mono font-medium text-slate-500 mt-0.5 tabular-nums mb-0">0 / 0 bản ghi</p>
                </div>
            </div>

            <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-md h-3 mb-6 overflow-hidden">
                <div id="progressBar" class="bg-primary h-full rounded-md transition-all" style="width: 0%"></div>
            </div>

            <div id="syncLogs" class="bg-slate-900 rounded-xl p-4 sm:p-5 h-48 overflow-y-auto font-mono text-xs text-emerald-400 space-y-2 border border-slate-800">
                <div class="text-slate-400">[SYSTEM] Sẵn sàng thiết lập luồng dữ liệu...</div>
            </div>
        </div>
        <div id="completionNotice" class="hidden p-4 sm:p-5 bg-emerald-50 dark:bg-emerald-950/30 border-t border-emerald-200/70 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                <span class="material-symbols-outlined text-emerald-600 text-[20px]" aria-hidden="true">check_circle</span>
                Đã hoàn tất đồng bộ toàn bộ luồng dữ liệu từ Edu Server.
            </div>
            <button type="button" onclick="location.reload()" class="px-4 py-2 min-h-[2.5rem] bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-lg transition-colors cursor-pointer">Xác nhận</button>
        </div>
    </div>

    <!-- Main Container -->
    <div id="initialContainer" class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm rounded-xl overflow-hidden" data-kpi-card>
        <div class="p-6 sm:p-8 md:p-10 text-center">
            
            <div class="mb-6 inline-flex w-14 h-14 rounded-xl bg-slate-900 dark:bg-slate-800 text-white items-center justify-center border border-slate-800 dark:border-slate-700">
                <span class="material-symbols-outlined text-[28px]" aria-hidden="true">hub</span>
            </div>
            
            <h2 class="text-xl sm:text-2xl font-semibold font-headline mb-2.5 text-slate-900 dark:text-white tracking-tight">Cầu nối dữ liệu (Core Integration Hub)</h2>
            <p class="text-slate-500 dark:text-slate-400 font-normal text-sm max-w-2xl mx-auto leading-relaxed mb-6">
                Thiết lập luồng giao tiếp với máy chủ học vụ để cập nhật GPA và khối lượng học tập của sinh viên.
                Hệ thống sử dụng kỹ thuật <b class="font-semibold text-slate-700 dark:text-slate-200">Streaming</b> để đảm bảo không gây gián đoạn dịch vụ.
            </p>

            <div class="max-w-2xl mx-auto mb-6 p-4 rounded-lg border <?= $erpModeMeta['badge'] ?> text-left flex items-start gap-3">
                <span class="material-symbols-outlined text-[20px] mt-0.5 shrink-0" aria-hidden="true"><?= $erpModeMeta['icon'] ?></span>
                <div class="text-xs leading-relaxed">
                    <p class="font-semibold mb-0.5"><?= htmlE($erpModeMeta['title']) ?></p>
                    <p class="font-normal opacity-90 mb-0"><?= htmlE($erpModeMeta['desc']) ?></p>
                </div>
            </div>

            <button type="button" id="startSyncBtn" <?= $erpMode === 'UNCONFIGURED' ? 'disabled aria-disabled="true"' : '' ?> class="min-h-[44px] inline-flex items-center gap-2 px-6 py-2.5 <?= $erpMode === 'UNCONFIGURED' ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-primary text-white hover:bg-blue-700 cursor-pointer' ?> text-sm font-medium rounded-lg transition-colors outline-none">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">power</span>
                <?= $erpMode === 'TEST_MOCK' ? 'Chạy luồng đồng bộ mẫu (QA)' : ($erpMode === 'UNCONFIGURED' ? 'Chưa khả dụng (Thiếu ERP_API_URL)' : 'Thiết lập luồng dữ liệu') ?>
            </button>
            
            <!-- Info Card -->
            <div class="mt-10 mx-auto max-w-3xl bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 text-left">
                <h3 class="font-semibold text-slate-900 dark:text-white text-sm mb-5 flex items-center gap-2.5 m-0">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 inline-flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">network_check</span>
                    </span>
                    Thông số giao thức (Gateway Protocol)
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm">
                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 mb-1.5">Đồng bộ Metadata</p>
                        <p class="text-xs font-normal text-slate-600 dark:text-slate-400 leading-relaxed mb-0">Cập nhật tự động GPA (Thang 4) và Số tín chỉ tích lũy từ hồ sơ gốc tại Edu Server.</p>
                    </div>
                    <div class="p-4 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm">
                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 mb-1.5">Đồng bộ Thực thể</p>
                        <p class="text-xs font-normal text-slate-600 dark:text-slate-400 leading-relaxed mb-0">Tự động khởi tạo tài khoản cho sinh viên mới hoặc giảng viên mới chuyển công tác về khoa.</p>
                    </div>
                </div>

                <div class="mt-5 p-3.5 bg-amber-50 dark:bg-amber-950/30 rounded-lg border border-amber-200 flex items-center gap-3">
                    <span class="material-symbols-outlined text-amber-600 text-[18px]" aria-hidden="true">info</span>
                    <p class="text-xs font-medium text-amber-800 dark:text-amber-300 mb-0">Mật khẩu mặc định cho các tài khoản mới khởi tạo trên hệ thống là <code class="bg-amber-200/50 px-1.5 py-0.5 rounded font-mono">123456</code>.</p>
                </div>
            </div>
            
        </div>
    </div>
</div>

<script>
const CONFIG = {
    CHUNK_SIZE: 500,
    ENDPOINTS: {
        SYNC: '<?= BASE_URL ?>/api/sync_erp_chunk.php'
    }
};

let isRunning = false;

document.getElementById('startSyncBtn').addEventListener('click', async () => {
    if (isRunning) return;
    isRunning = true;
    
    document.getElementById('initialContainer').classList.add('hidden');
    document.getElementById('syncStatusContainer').classList.remove('hidden');
    
    addLog('Khởi tạo kết nối tới Edu Gateway...', 'system');
    
    try {
        // Luồng 1: Giảng viên
        addLog('Bắt đầu luồng: Giảng viên (Lecturers)...', 'info');
        await runSyncLoop('lecturers', 100);
        
        // Luồng 2: Sinh viên
        addLog('Bắt đầu luồng: Sinh viên (Students)...', 'info');
        await runSyncLoop('students', 500);
        
        addLog('Tất cả luồng dữ liệu đã được nạp thành công.', 'success');
        document.getElementById('completionNotice').classList.remove('hidden');
        document.getElementById('currentActionText').innerText = 'Đã hoàn tất';
        
    } catch (e) {
        addLog('LỖI LUỒNG: ' + e.message, 'error');
        isRunning = false;
        document.getElementById('currentActionText').innerText = 'Bị gián đoạn';
        document.getElementById('currentActionText').classList.add('text-rose-600');
    }
});

async function runSyncLoop(type, step) {
    let offset = 0;
    let total = 0;
    let isFirstBatch = true;

    while (isFirstBatch || offset < total) {
        const response = await fetch(CONFIG.ENDPOINTS.SYNC, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': <?= json_encode(CsrfManager::generateToken()) ?>
            },
            body: JSON.stringify({ type, limit: step, offset })
        });
        const result = await response.json();
        
        if (!result.success) throw new Error(result.message);
        
        if (isFirstBatch) {
            total = result.total || 0;
            isFirstBatch = false;
            if (total === 0) {
                addLog(`! Không tìm thấy bản ghi ${type} nào.`, 'info');
                break;
            }
            addLog(`> Tổng số bản ghi ${type}: ${total}`, 'system');
        }

        offset = result.next_offset;
        document.getElementById('currentActionText').innerText = `Đang nạp ${type}... (${offset} / ${total})`;
        
        updateProgress(offset, total);
        addLog(`+ Đã đồng bộ: ${result.message}`, 'data');
        
        if (offset >= total || result.count === 0) break;
    }
}

function updateProgress(current, total) {
    const pct = total > 0 ? Math.round((current / total) * 100) : 0;
    document.getElementById('progressBar').style.width = pct + '%';
    document.getElementById('percentageText').innerText = pct + '%';
    document.getElementById('countStatusText').innerText = `${current} / ${total} bản ghi`;
}

function addLog(msg, type = 'data') {
    const container = document.getElementById('syncLogs');
    const div = document.createElement('div');
    const time = new Date().toLocaleTimeString();
    
    let color = 'text-emerald-400/80';
    if (type === 'system') color = 'text-blue-400';
    if (type === 'info') color = 'text-amber-400';
    if (type === 'error') color = 'text-red-400';
    if (type === 'success') color = 'text-emerald-400 font-bold';
    
    div.className = `${color} leading-loose`;
    div.innerHTML = `<span class="opacity-30">[${escapeHtml(String(time))}]</span> ${escapeHtml(msg)}`;
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}
</script>

<?php include '../includes/footer.php'; ?>
