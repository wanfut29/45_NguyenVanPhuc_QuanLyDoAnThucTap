<?php
/**
 * recommendations.php - Gợi ý đề tài Interface (Next-Gen AI Edition)
 * Modernized with Apple Design Language & Immersive Dark Mode
 */
require_once '../includes/auth.php';
require_once '../config/db.php';
checkRole('student');
checkDefensePhaseLock();

?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <?php 
    $page_title = 'Tư vấn Đề tài AI Pro';
    include '../includes/student_header.php'; 
    ?>
    <style>
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(155, 155, 155, 0.25); border-radius: 8px; }

        /* Mobile Smooth Scroll Utilities */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        @media (max-width: 768px) {
            .mobile-snap-container {
                display: flex !important;
                overflow-x: auto !important;
                scroll-snap-type: x mandatory !important;
                scroll-behavior: smooth !important;
                -webkit-overflow-scrolling: touch !important;
                padding-bottom: 1.5rem !important;
                margin-left: -1rem !important;
                margin-right: -1rem !important;
                padding-left: 1rem !important;
                padding-right: 1rem !important;
                grid-template-columns: none !important;
                gap: 0 !important;
            }
            .mobile-snap-card {
                scroll-snap-align: center !important;
                flex-shrink: 0 !important;
                width: 85vw !important;
                margin-right: 1rem !important;
            }
        }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 antialiased min-h-screen transition-colors duration-200">

    <?php include '../includes/student_navbar.php'; ?>

    <main class="max-w-[1440px] mx-auto px-4 sm:px-6 md:px-10 py-8 pb-28 md:pb-12">
        
        <!-- Header: AI Advisory Section -->
        <header class="st-page-head">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400 flex items-center gap-1.5 mb-1.5">
                    <span class="w-2 h-2 rounded-full bg-blue-600 dark:bg-blue-400" aria-hidden="true"></span>
                    <span>Hỗ trợ quyết định học thuật (Advisory Only)</span>
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 dark:text-white m-0">
                    Tư vấn đề tài theo kỹ năng &amp; Từ khóa học thuật
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 mb-0 max-w-3xl leading-relaxed">
                    Tra cứu đề tài phù hợp dựa trên Kỹ năng tự khai (<code class="text-xs bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-blue-700 dark:text-blue-400 font-mono">SELF_DECLARED</code>) và Từ khóa học thuật (<code class="text-xs bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-blue-700 dark:text-blue-400 font-mono">BM25 / Vector Search</code>).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="topics.php?source=ai" class="px-4 py-2.5 min-h-[44px] inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg shadow-sm transition-colors no-underline">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">explore</span>
                    <span>Kho đề tài AI</span>
                </a>
                <a href="profile.php" class="px-4 py-2.5 min-h-[44px] inline-flex items-center gap-1.5 bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors no-underline">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">tune</span>
                    <span>Cập nhật kỹ năng</span>
                </a>
            </div>
        </header>

        <div class="mb-8 p-4 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs leading-relaxed flex items-start gap-3">
            <span class="material-symbols-outlined text-amber-600 dark:text-amber-400 text-base shrink-0 mt-0.5" aria-hidden="true">info</span>
            <span><strong>Lưu ý:</strong> Kết quả gợi ý mang tính chất tham khảo, hỗ trợ quyết định học thuật (Advisory Only). Quyết định giao đề tài và phân công giảng viên hướng dẫn hoàn toàn thuộc thẩm quyền của Hội đồng Khoa và Giảng viên.</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- Sidebar: Matrix Config -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bento-card bento-card-preserve-palette p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm sticky top-24">
                    <div class="flex items-center gap-3.5 mb-6">
                        <div class="w-10 h-10 bg-blue-700 rounded-lg flex items-center justify-center text-white shadow-sm">
                            <span class="material-symbols-outlined text-[20px]">psychology</span>
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white leading-none">Cấu hình phân tích</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-1">Thông số tìm kiếm</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2">Mục tiêu xử lý</label>
                            <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700">
                                <button onclick="setSearchType('topics', this)" class="type-btn py-2.5 rounded-md text-xs font-semibold transition-colors bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-400 shadow-sm" id="type-topics">
                                    Đề tài
                                </button>
                                <button disabled aria-disabled="true" title="Chưa được cho phép xử lý profile giảng viên" class="type-btn py-2.5 rounded-md text-xs font-semibold transition-colors text-slate-500" id="type-lecturers">
                                    Giảng viên (chưa mở)
                                </button>
                                <input type="hidden" id="searchType" value="topics">
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <label for="aiInput" class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Nhu cầu tìm đề tài</label>
                            <div class="relative">
                                <p class="text-xs text-slate-500 dark:text-slate-400 mb-2">Kỹ năng SELF_DECLARED là dữ liệu tự khai; không tự điền hồ sơ vào truy vấn gửi dịch vụ. Không nhập thông tin riêng tư.</p>
                                <textarea aria-label="Nhu cầu tìm đề tài" id="aiInput"
                                    class="st-stu-control resize-none custom-scrollbar" 
                                    rows="7" placeholder="VD: Ứng dụng thị giác máy tính trong nông nghiệp…"></textarea>
                            </div>
                        </div>

                        <button type="button" id="btnAnalyze" onclick="callAiApi()" class="w-full min-h-[44px] py-3 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-sm transition-colors shadow-sm flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">rocket_launch</span>
                            Bắt đầu phân tích
                        </button>
                    </div>
                </div>
            </div>

            <!-- Content: Console Results -->
            <div class="lg:col-span-8">
                <div class="bento-card bento-card-preserve-palette min-h-[500px] flex flex-col relative bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                    <div id="radarLine" class="hidden" aria-hidden="true"></div>

                    <!-- Console Header -->
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2.5 h-2.5 rounded-full bg-emerald-600"></div>
                            <h4 class="text-xs font-semibold text-slate-700 dark:text-slate-300">Gợi ý đề tài tham khảo</h4>
                        </div>
                        <p id="ai-mode-label" role="status" aria-live="polite" class="text-xs text-slate-500 dark:text-slate-400">Chế độ chưa được xác minh</p>
                        <div id="matchLabel" class="hidden px-3 py-1 bg-blue-700 text-white text-xs font-semibold rounded-md shadow-sm">
                            <!-- JS Inject -->
                        </div>
                    </div>

                    <div class="p-6 flex-1 relative">
                        <!-- Loading: Deep AI Mapping -->
                        <div id="loading" class="hidden absolute inset-0 bg-white/90 dark:bg-slate-900/90 backdrop-blur-sm z-40 flex flex-col items-center justify-center">
                            <div class="relative w-20 h-20 mb-6">
                                <div class="absolute inset-0 border-4 border-blue-200 dark:border-blue-800 rounded-full"></div>
                                <div class="absolute inset-0 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                                <div class="absolute inset-0 flex items-center justify-center text-blue-600 dark:text-blue-400">
                                    <span class="material-symbols-outlined text-2xl">auto_awesome</span>
                                </div>
                            </div>
                            <h4 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">Đang tìm kiếm đề tài phù hợp...</h4>
                            <p class="text-slate-500 dark:text-slate-400 font-medium text-center max-w-xs text-xs">Chế độ thực tế sẽ được hiển thị khi có kết quả</p>
                        </div>

                        <!-- Empty State -->
                        <div id="emptyState" class="st-empty-dashed mt-4 mb-4 flex flex-col items-center justify-center py-16">
                            <div class="w-12 h-12 bg-white dark:bg-slate-900 rounded-xl flex items-center justify-center mb-4 border border-slate-200 dark:border-slate-700">
                                <span class="material-symbols-outlined text-slate-400 text-2xl" aria-hidden="true">model_training</span>
                            </div>
                            <h4 class="text-base font-semibold text-slate-900 dark:text-white mb-1.5">Chưa có dữ liệu xử lý</h4>
                            <p class="text-slate-500 dark:text-slate-400 text-sm max-w-sm mx-auto font-normal leading-relaxed m-0">Hãy nhập nhu cầu tìm đề tài ở bảng điều khiển bên trái để bắt đầu tra cứu.</p>
                        </div>

                        <!-- Results Container -->
                        <div id="resultsList" class="grid grid-cols-1 md:grid-cols-2 gap-5 mobile-snap-container no-scrollbar">
                            <!-- Cards will be injected here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick-View Detail Modal -->
        <div id="detailModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4 md:p-6 transition-all duration-200">
            <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-md transition-opacity" onclick="closeDetailModal()"></div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 w-full max-w-2xl rounded-2xl shadow-md relative z-10 overflow-hidden transform scale-90 opacity-0 transition-all duration-200" id="detailModalContent">
                <div class="p-6 md:p-8 overflow-y-auto max-h-[85vh] custom-scrollbar">
                    <button type="button" onclick="closeDetailModal()" aria-label="Đóng chi tiết gợi ý" class="absolute top-4 right-4 w-11 h-11 min-w-[44px] min-h-[44px] rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center hover:bg-rose-600 hover:text-white transition-colors">
                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </button>
                    <div id="detailBody">
                        <!-- Dynamic Content -->
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, c => map[c]);
    }
        let currentResults = [];

        function setSearchType(type, btn) {
            document.getElementById('searchType').value = type;
            document.querySelectorAll('.type-btn').forEach(b => {
                b.classList.remove('bg-white', 'dark:bg-slate-700', 'text-blue-700', 'dark:text-blue-400', 'shadow-sm');
                b.classList.add('text-slate-500');
            });
            btn.classList.remove('text-slate-500');
            btn.classList.add('bg-white', 'dark:bg-slate-700', 'text-blue-700', 'dark:text-blue-400', 'shadow-sm');
        }

        async function callAiApi() {
            const text = document.getElementById('aiInput').value.trim();
            const type = document.getElementById('searchType').value;
            const resultsList = document.getElementById('resultsList');
            const loading = document.getElementById('loading');
            const radarLine = document.getElementById('radarLine');
            const emptyState = document.getElementById('emptyState');
            const matchLabel = document.getElementById('matchLabel');
            const btnAnalyze = document.getElementById('btnAnalyze');

            if (!text) { 
                Swal.fire({
                    icon: 'warning',
                    title: 'Thiếu thông tin',
                    text: 'Vui lòng nhập nhu cầu tìm đề tài. Không nhập thông tin cá nhân.',
                    confirmButtonColor: '#1d4ed8',
                });
                return; 
            }

            document.getElementById('ai-mode-label').textContent = 'Đang kiểm tra chế độ…';
            btnAnalyze.disabled = true;
            btnAnalyze.innerHTML = '<span class="material-symbols-outlined animate-spin text-lg">autorenew</span> Đang tìm kiếm...';
            
            loading.classList.remove('hidden');
            radarLine.style.display = 'none';
            emptyState.classList.add('hidden');
            resultsList.innerHTML = '';
            matchLabel.classList.add('hidden');

            try {
                const res = await fetch('../api/ai_suggest.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode(CsrfManager::generateToken()) ?> },
                    body: JSON.stringify({ text: text, type: type })
                });

                const result = await res.json();
                const labels = {LEXICAL:'Tìm kiếm từ khóa BM25',SEMANTIC:'Tìm kiếm ngữ nghĩa Gemini',HYBRID:'Kết hợp BM25 + Gemini',UNAVAILABLE:'Gợi ý hiện chưa khả dụng'};
                const actualMode = String(result.provenance?.actual_mode || '').toUpperCase();
                document.getElementById('ai-mode-label').textContent = (labels[actualMode] || 'Chế độ chưa được xác minh') + (result.provenance?.fallback_reason ? ' — chế độ dự phòng' : '');
                currentResults = result.data || [];
                btnAnalyze.disabled = false;
                btnAnalyze.innerHTML = '<span class="material-symbols-outlined text-[18px]">rocket_launch</span> Bắt đầu phân tích';
                loading.classList.add('hidden');
                radarLine.style.display = 'none';

                if (result.provenance?.fallback_reason) { matchLabel.innerText = 'Gemini chưa khả dụng; đang dùng BM25.'; matchLabel.classList.remove('hidden'); }
                if (result.status === 'success') {
                    if (result.data.length === 0) {
                        emptyState.classList.remove('hidden');
                    } else {
                        matchLabel.innerText = result.provenance?.fallback_reason ? `BM25: ${result.data.length} kết quả (Gemini chưa khả dụng)` : `Tìm thấy ${result.data.length} kết quả phù hợp`;
                        matchLabel.classList.remove('hidden');
                        
                        let html = '';
                        result.data.forEach((item, index) => {
                            const score = Number.isFinite(item.score) ? item.score : null;
                            const badgeClasses = (score !== null && score >= 0.9)
                                ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'
                                : 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800';
                            const escTitle = escapeHtml(item.title || item.full_name || 'Không có tiêu đề');
                            const escReason = escapeHtml(item.reason || 'Chưa có lý do gợi ý.');
                            const escLecturer = escapeHtml(item.lecturer || item.full_name || 'G');
                            html += `
                            <div onclick="showDetail(${index})" class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-5 hover:shadow-md transition-shadow group flex flex-col cursor-pointer mobile-snap-card">
                                <div class="flex flex-col justify-between items-start gap-4 mb-5 flex-1">
                                    <div class="w-full">
                                        <div class="flex items-center justify-between mb-3">
                                            <div class="px-2.5 py-1 ${badgeClasses} text-xs font-semibold rounded-md border tabular-nums">
                                                Điểm liên quan ${score === null ? 'N/A' : score.toFixed(3)}
                                            </div>
                                            <span class="text-xs font-mono tabular-nums font-medium text-slate-500 dark:text-slate-400">#${index + 1}</span>
                                        </div>
                                        <h4 class="text-base font-semibold text-slate-900 dark:text-white leading-snug mb-3 group-hover:text-blue-600 transition-colors line-clamp-2">${escTitle}</h4>
                                        <div class="p-3 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-700">
                                            <p class="text-xs font-medium text-slate-600 dark:text-slate-300 leading-relaxed flex gap-2">
                                                <span class="material-symbols-outlined text-blue-600 dark:text-blue-400 text-[16px] shrink-0">auto_awesome</span>
                                                <span>${escReason}</span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="pt-4 border-t border-slate-200 dark:border-slate-700">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-2.5 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700">
                                            <div class="w-7 h-7 rounded-md bg-blue-50 dark:bg-blue-950/40 flex items-center justify-center text-blue-700 dark:text-blue-400 font-semibold text-xs">
                                                ${escLecturer.charAt(0)}
                                            </div>
                                            <div>
                                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 leading-none mb-0.5">${type === 'topics' ? 'Giảng viên' : 'Học hàm'}</p>
                                                <p class="text-xs font-semibold text-slate-900 dark:text-white leading-none">${escLecturer}</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <button type="button" onclick="sendFeedback(this, ${item.id}, 1)" aria-label="Đánh giá gợi ý phù hợp" class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-lg bg-white dark:bg-slate-900 text-slate-500 hover:bg-emerald-600 hover:text-white transition-colors flex items-center justify-center border border-slate-200 dark:border-slate-700" title="Phù hợp">
                                                <span class="material-symbols-outlined text-lg" aria-hidden="true">recommend</span>
                                            </button>
                                            <button type="button" onclick="sendFeedback(this, ${item.id}, 0)" aria-label="Bỏ qua gợi ý này" class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-lg bg-white dark:bg-slate-900 text-slate-500 hover:bg-rose-600 hover:text-white transition-colors flex items-center justify-center border border-slate-200 dark:border-slate-700" title="Bỏ qua">
                                                <span class="material-symbols-outlined text-lg" aria-hidden="true">block</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>`;
                        });
                        resultsList.innerHTML = html;
                    }
                } else {
                    Swal.fire('Lỗi AI', result.message, 'error');
                    emptyState.classList.remove('hidden');
                }
            } catch (error) {
                currentResults = [];
                resultsList.innerHTML = '';
                emptyState.classList.remove('hidden');
                document.getElementById('ai-mode-label').textContent = 'Gợi ý hiện chưa khả dụng';
                console.error(error);
                btnAnalyze.disabled = false;
                btnAnalyze.innerHTML = '<span class="material-symbols-outlined text-[18px]">rocket_launch</span> Bắt đầu phân tích';
                loading.classList.add('hidden');
                radarLine.style.display = 'none';
                Swal.fire('Lỗi kết nối', 'Mạng không ổn định hoặc Server API đang bận.', 'error');
            }
        }

        async function sendFeedback(btn, topicId, isRelevant) {
            const container = btn.closest('.flex');
            const allBtns = container.querySelectorAll('button');
            allBtns.forEach(b => b.disabled = true);
            
            if (isRelevant) {
                btn.className = 'w-11 h-11 rounded-lg bg-emerald-600 text-white flex items-center justify-center shadow-sm';
                btn.innerHTML = '<span class="material-symbols-outlined text-lg">check</span>';
            } else {
                btn.className = 'w-11 h-11 rounded-lg bg-rose-600 text-white flex items-center justify-center shadow-sm';
                btn.innerHTML = '<span class="material-symbols-outlined text-lg">close</span>';
            }

            try {
                await fetch('../api/submit_ai_feedback.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode(CsrfManager::generateToken()) ?> },
                    body: JSON.stringify({ topic_id: topicId, is_relevant: isRelevant })
                });
            } catch(e) {}
        }

        function showDetail(index) {
            const item = currentResults[index];
            const type = document.getElementById('searchType').value;
            const modal = document.getElementById('detailModal');
            const content = document.getElementById('detailModalContent');
            const body = document.getElementById('detailBody');

            const escItemTitle = escapeHtml(item.title || item.full_name || 'Không có tiêu đề');
            const escItemDesc = escapeHtml(item.desc || item.expertise || 'Đang cập nhật nội dung chi tiết...');
            const escItemLecturer = escapeHtml(item.lecturer || item.expertise || 'N/A');
            const escItemId = escapeHtml(String(item.id));

            let html = `
                <div>
                    <div class="flex items-center gap-2.5 mb-4">
                        <span class="px-3 py-1 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 text-xs font-semibold rounded-md border border-blue-200 dark:border-blue-800">
                            ${type === 'topics' ? 'Chi tiết đề tài' : 'Hồ sơ giảng viên'}
                        </span>
                        <div class="w-2 h-2 rounded-full bg-emerald-600"></div>
                    </div>
                    
                    <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-white leading-snug mb-6 pr-8">
                        ${escItemTitle}
                    </h2>

                    <div class="space-y-6">
                        <section>
                            <h4 class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">Thông tin chuyên sâu</h4>
                            <div class="max-w-none">
                                <p class="text-slate-600 dark:text-slate-300 leading-relaxed text-sm font-medium">
                                    ${escItemDesc}
                                </p>
                            </div>
                        </section>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">${type === 'topics' ? 'Giảng viên hướng dẫn' : 'Lĩnh vực chuyên môn'}</p>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">${escItemLecturer}</p>
                            </div>
                            <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Điểm liên quan</p>
                                <p class="text-sm font-semibold font-mono tabular-nums text-blue-700 dark:text-blue-400">${Number.isFinite(item.score) ? item.score.toFixed(3) : 'N/A'}</p>
                            </div>
                        </div>

                        ${type === 'topics' ? `
                            <div class="pt-4 flex gap-3">
                                <form action="my-registration.php" method="POST" class="flex-1">
                                    <?= CsrfManager::getFieldHtml() ?>
                                    <input type="hidden" name="topic_id" value="${escItemId}">
                                    <button type="submit" ${item.is_actionable === false ? 'disabled aria-disabled="true"' : ''} class="w-full min-h-[44px] py-3 bg-blue-700 hover:bg-blue-600 text-white rounded-lg font-semibold text-sm shadow-sm transition-colors">
                                        Đăng ký đề tài này
                                    </button>
                                </form>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;

            body.innerHTML = html;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                content.classList.remove('scale-90', 'opacity-0');
                content.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeDetailModal() {
            const modal = document.getElementById('detailModal');
            const content = document.getElementById('detailModalContent');
            content.classList.add('scale-90', 'opacity-0');
            content.classList.remove('scale-100', 'opacity-100');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 300);
        }
    </script>
    <script src="<?= BASE_URL ?>/assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
