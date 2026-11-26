(function () {
    'use strict';
    if (window.__stNotificationCenterInitialized) return;
    window.__stNotificationCenterInitialized = true;
    const notificationBaseUrl = new URL('../../', document.currentScript.src).pathname.replace(/\/$/, '');

/**
 * Smart-Thesis Notification Center (Executive Bento & Zero-Reload Edition)
 * - Semantic categorization (Supervision Support, Dean Inquiry, Progress Reports, Urgent Warning, Academic Topics, System)
 * - Offline Web Audio API Synthesized Chime (Zero external network dependencies)
 * - Optimistic UI Mutations (0ms instant visual response)
 * - Zero-reload tab filtering (CHƯA ĐỌC vs TẤT CẢ with live counts)
 * - Smart Polling with tab visibility awareness
 */
class NotificationManager {
    constructor() {
        this.unreadCount = 0;
        this.totalCount = 0;
        this.currentFilter = 'unread';
        this.csrfToken = null;
        this.isMuted = localStorage.getItem('smart_thesis_sound_muted') === '1';
        this.toastedIds = new Set();
        this.hasLoadedBefore = false;
        this.prevUnreadCount = 0;
        this.pollInterval = null;
        this.lastFetch = 0;
        
        this.init();
    }

    init() {
        this.updateSoundBtn();
        this.fetchData();

        // Smart polling: Poll every 25s only when tab is visible
        this.pollInterval = setInterval(() => {
            if (document.visibilityState === 'visible') {
                this.fetchData();
            }
        }, 25000);

        // Immediate refresh when switching back to tab
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && Date.now() - this.lastFetch > 20000) {
                this.fetchData();
            }
        });

        // Close on outside click
        document.addEventListener('click', (e) => {
            const panel = document.getElementById('notiPanel');
            const trigger = document.getElementById('notiBellBtn');
            if (panel && trigger && !trigger.contains(e.target) && !panel.contains(e.target) && !panel.classList.contains('hidden')) {
                this.togglePanel();
            }
        });
    }

    toggleSound() {
        this.isMuted = !this.isMuted;
        localStorage.setItem('smart_thesis_sound_muted', this.isMuted ? '1' : '0');
        this.updateSoundBtn();
        if (!this.isMuted) {
            this.playChime();
        }
    }

    updateSoundBtn() {
        const btn = document.getElementById('notiSoundBtn');
        if (btn) {
            btn.innerHTML = `<span class="material-symbols-outlined text-[18px]" aria-hidden="true">${this.isMuted ? 'volume_off' : 'volume_up'}</span>`;
            const lbl = this.isMuted ? 'Bật âm thanh thông báo' : 'Tắt âm thanh thông báo';
            btn.title = lbl;
            btn.setAttribute('aria-label', lbl);
            btn.className = `min-w-[44px] min-h-[44px] lg:min-w-0 lg:min-h-0 w-9 h-9 lg:w-8 lg:h-8 rounded-xl transition-all flex items-center justify-center border cursor-pointer ${
                this.isMuted 
                    ? 'text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 border-rose-200/60 dark:border-rose-800/60' 
                    : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-slate-800 border-transparent hover:border-indigo-100 dark:hover:border-slate-700'
            }`;
        }
    }

    playChime() {
        if (this.isMuted) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            if (ctx.state === 'suspended') {
                ctx.resume();
            }
            const now = ctx.currentTime;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(659.25, now); // E5
            osc.frequency.exponentialRampToValueAtTime(880, now + 0.12); // A5

            gain.gain.setValueAtTime(0.06, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);

            osc.connect(gain);
            gain.connect(ctx.destination);

            osc.start(now);
            osc.stop(now + 0.35);
        } catch (e) {
            // Audio policy restricted until user gesture
        }
    }

    async fetchData() {
        this.lastFetch = Date.now();
        try {
            const resp = await fetch(`${notificationBaseUrl}/api/notifications.php?action=list&tab=${this.currentFilter}`);
            const data = await resp.json();

            if (resp.ok && data.success) {
                this.csrfToken = data.csrf_token;
                const unreadCount = data.unread_count !== undefined ? Number(data.unread_count) : Number(data.count || 0);
                const totalCount = data.total_count !== undefined ? Number(data.total_count) : unreadCount;

                this.unreadCount = unreadCount;
                this.totalCount = totalCount;

                this.updateBadges(unreadCount, totalCount);
                this.renderList(data.notifications || []);

                // Detect new incoming notifications for micro-interaction & toast
                const isFirstLoad = !this.hasLoadedBefore;
                this.hasLoadedBefore = true;

                if (!isFirstLoad && unreadCount > this.prevUnreadCount) {
                    this.triggerMicroInteractions();
                    const newNotis = (data.notifications || []).filter(n => !n.is_read && !this.toastedIds.has(n.id));
                    newNotis.forEach(n => {
                        this.showToast(n);
                        this.toastedIds.add(n.id);
                    });
                } else if (isFirstLoad) {
                    (data.notifications || []).forEach(n => this.toastedIds.add(n.id));
                }
                this.prevUnreadCount = unreadCount;
            }
        } catch (err) {
            console.warn("Notification poll notice:", err);
        }
    }

    updateBadges(unreadCount, totalCount) {
        const badge = document.getElementById('desktopNotiBadge');
        const headerBadge = document.getElementById('headerNotiCount');
        const tabUnread = document.getElementById('tabUnreadCount');
        const tabAll = document.getElementById('tabAllCount');

        if (badge) {
            if (unreadCount > 0) {
                badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
        if (headerBadge) {
            if (unreadCount > 0) {
                headerBadge.innerText = unreadCount;
                headerBadge.classList.remove('hidden');
            } else {
                headerBadge.classList.add('hidden');
            }
        }
        if (tabUnread) {
            tabUnread.innerText = `(${unreadCount})`;
        }
        if (tabAll) {
            tabAll.innerText = `(${totalCount})`;
        }
    }

    triggerMicroInteractions() {
        const bell = document.getElementById('notiBellBtn');
        if (bell) {
            bell.classList.add('bell-shaking');
            setTimeout(() => bell.classList.remove('bell-shaking'), 1500);
        }
        if (document.visibilityState === 'visible') {
            this.playChime();
        }
    }

    categorize(n) {
        const text = ((n.title || '') + ' ' + (n.message || '')).toLowerCase();
        const type = n.type || 'info';

        // 1. Phản ánh & Bảo vệ quyền lợi / Thụ lý Hội đồng Khoa
        if (text.includes('hội đồng') || text.includes('giải trình') || text.includes('quyền lợi') || text.includes('thụ lý') || text.includes('ban chủ nhiệm') || text.includes('phản ánh') || text.includes('xác minh')) {
            return {
                icon: 'gavel',
                iconBg: 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border-amber-200/60 dark:border-amber-800/60',
                badge: 'Hội đồng Khoa'
            };
        }
        // 2. Yêu cầu hỗ trợ hướng dẫn & Trao đổi học vụ (Supervision Support)
        if (text.includes('hỗ trợ hướng dẫn') || text.includes('yêu cầu trao đổi') || text.includes('liên lạc') || text.includes('hướng dẫn')) {
            return {
                icon: 'support_agent',
                iconBg: 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border-indigo-200/60 dark:border-indigo-800/60',
                badge: 'Hỗ trợ hướng dẫn'
            };
        }
        // 3. Tiến độ & Báo cáo tuần / Sản phẩm
        if (text.includes('báo cáo') || text.includes('tiến độ') || text.includes('tuần') || text.includes('đạt') || text.includes('chỉnh sửa') || text.includes('nộp')) {
            return {
                icon: 'assignment_turned_in',
                iconBg: 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border-emerald-200/60 dark:border-emerald-800/60',
                badge: 'Tiến độ báo cáo'
            };
        }
        // 4. Cảnh báo / Hạn chót / Deadline / Nguy cơ
        if (type === 'warning' || type === 'error' || text.includes('cảnh báo') || text.includes('deadline') || text.includes('hạn') || text.includes('khóa')) {
            return {
                icon: 'warning',
                iconBg: 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border-rose-200/60 dark:border-rose-800/60',
                badge: 'Cảnh báo'
            };
        }
        // 5. Đề tài & Phân công
        if (text.includes('đề tài') || text.includes('đăng ký') || text.includes('phân công') || text.includes('đề cương')) {
            return {
                icon: 'menu_book',
                iconBg: 'bg-teal-50 dark:bg-teal-950/40 text-teal-600 dark:text-teal-400 border-teal-200/60 dark:border-teal-800/60',
                badge: 'Đề tài'
            };
        }
        // 6. Mặc định
        return {
            icon: type === 'success' ? 'verified' : (n.title.includes('📣') ? 'campaign' : 'notifications'),
            iconBg: type === 'success' 
                ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border-emerald-200/60 dark:border-emerald-800/60' 
                : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200/60 dark:border-slate-700',
            badge: 'Hệ thống'
        };
    }

    switchTab(tab) {
        this.currentFilter = tab;
        const unreadBtn = document.getElementById('tab-unread');
        const allBtn = document.getElementById('tab-all');

        if (tab === 'unread') {
            if (unreadBtn) {
                unreadBtn.className = "noti-tab active flex-1 text-[11px] font-black py-2 min-h-[44px] lg:min-h-0 lg:py-1.5 rounded-lg transition-all border-none outline-none bg-white dark:bg-slate-800 text-indigo-700 dark:text-indigo-300 shadow-sm flex items-center justify-center gap-1.5 cursor-pointer";
            }
            if (allBtn) {
                allBtn.className = "noti-tab flex-1 text-[11px] font-black py-2 min-h-[44px] lg:min-h-0 lg:py-1.5 rounded-lg transition-all border-none outline-none text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white flex items-center justify-center gap-1.5 cursor-pointer bg-transparent";
            }
        } else {
            if (allBtn) {
                allBtn.className = "noti-tab active flex-1 text-[11px] font-black py-2 min-h-[44px] lg:min-h-0 lg:py-1.5 rounded-lg transition-all border-none outline-none bg-white dark:bg-slate-800 text-indigo-700 dark:text-indigo-300 shadow-sm flex items-center justify-center gap-1.5 cursor-pointer";
            }
            if (unreadBtn) {
                unreadBtn.className = "noti-tab flex-1 text-[11px] font-black py-2 min-h-[44px] lg:min-h-0 lg:py-1.5 rounded-lg transition-all border-none outline-none text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white flex items-center justify-center gap-1.5 cursor-pointer bg-transparent";
            }
        }
        this.fetchData();
    }

    renderEmptyState() {
        const list = document.getElementById('notiList');
        if (!list) return;
        list.innerHTML = `
            <div class="px-8 py-16 text-center flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-3xl bg-slate-50 dark:bg-slate-800/60 flex items-center justify-center mb-4 border border-slate-100 dark:border-slate-800 text-slate-500 dark:text-slate-300">
                    <span class="material-symbols-outlined text-[32px]" aria-hidden="true">notifications_none</span>
                </div>
                <p class="text-xs font-black text-slate-800 dark:text-slate-100 uppercase tracking-widest mb-1 font-headline">Hộp thư trống</p>
                <p class="text-[11px] text-slate-600 dark:text-slate-300 font-medium max-w-[220px] leading-relaxed m-0">
                    Bạn không có thông báo nào ${this.currentFilter === 'unread' ? 'chưa đọc' : ''} tại thời điểm này.
                </p>
            </div>`;
    }

    renderList(notis) {
        const list = document.getElementById('notiList');
        if (!list) return;

        if (!notis || notis.length === 0) {
            this.renderEmptyState();
            return;
        }

        const batched = this.batchNotifications(notis);
        list.innerHTML = batched.map(n => this.createItemHTML(n)).join('');
    }

    batchNotifications(notis) {
        const result = [];
        const seen = new Map();

        notis.forEach(n => {
            const key = `${n.title}-${n.type}-${n.link}`;
            if (seen.has(key)) {
                const existing = seen.get(key);
                existing.count = (existing.count || 1) + 1;
                existing.ids = [...(existing.ids || [existing.id]), n.id];
            } else {
                seen.set(key, n);
                result.push(n);
            }
        });
        return result;
    }

    createItemHTML(n) {
        const relativeTime = this.timeAgo(n.created_at);
        const sem = this.categorize(n);
        const isUnread = !n.is_read;
        const msg = n.count > 1 ? `(Gộp ${n.count} thông báo) ${n.message}` : n.message;

        return `
        <div onclick="window.notiManager.markAndGo(${n.id}, '${this.escapeHtml(n.link || '')}')" 
             id="noti-item-${n.id}"
             class="group relative flex items-start gap-3.5 px-5 py-4 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-all cursor-pointer ${isUnread ? 'bg-indigo-50/20 dark:bg-indigo-950/10' : ''}">
            
            <!-- Semantic Icon Badge -->
            <div class="w-10 h-10 rounded-2xl ${sem.iconBg} flex items-center justify-center shrink-0 shadow-xs border transition-transform group-hover:scale-105">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">${sem.icon}</span>
            </div>

            <!-- Content Area -->
            <div class="flex-1 min-w-0 pr-6">
                <div class="flex items-center justify-between gap-2 mb-1">
                    <p class="text-xs font-black text-slate-900 dark:text-slate-100 line-clamp-1 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors tracking-tight m-0" title="${this.escapeHtml(n.title)}">
                        ${this.escapeHtml(n.title)}
                    </p>
                    <span class="text-[10px] tabular-nums font-bold text-slate-600 dark:text-slate-300 whitespace-nowrap">${relativeTime}</span>
                </div>
                <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-2 font-medium m-0">${this.escapeHtml(msg)}</p>
            </div>

            <!-- Unread Pulse Dot -->
            ${isUnread ? '<span class="noti-unread-dot absolute right-4 top-1/2 -translate-y-1/2 w-2 h-2 bg-indigo-600 dark:bg-indigo-400 rounded-full shadow-[0_0_8px_rgba(79,70,229,0.6)]" aria-hidden="true"></span>' : ''}
            
            <!-- Quick Actions on Hover / Focus -->
            <div class="absolute right-2 top-2 opacity-80 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity flex items-center gap-1 bg-white/95 dark:bg-slate-800/95 rounded-xl p-0.5 shadow-xs border border-slate-200/60 dark:border-slate-700">
                ${isUnread ? `<button onclick="event.stopPropagation(); window.notiManager.quickMarkRead(${n.id})" class="btn-quick-read w-7 h-7 flex items-center justify-center hover:bg-indigo-50 hover:text-indigo-600 dark:hover:bg-indigo-950/60 dark:hover:text-indigo-400 rounded-lg text-slate-600 dark:text-slate-300 transition-all border-none cursor-pointer bg-transparent" title="Đánh dấu đã đọc" aria-label="Đánh dấu đã đọc"><span class="material-symbols-outlined text-[15px]" aria-hidden="true">done</span></button>` : ''}
                <button onclick="event.stopPropagation(); window.notiManager.deleteNoti(${n.id})" class="w-7 h-7 flex items-center justify-center hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60 dark:hover:text-rose-400 rounded-lg text-slate-600 dark:text-slate-300 transition-all border-none cursor-pointer bg-transparent" title="Xóa thông báo" aria-label="Xóa thông báo"><span class="material-symbols-outlined text-[15px]" aria-hidden="true">delete</span></button>
            </div>
        </div>`;
    }

    timeAgo(dateString) {
        if (!dateString) return 'Vừa xong';
        const now = new Date();
        const past = new Date(dateString);
        const diffInMs = now - past;
        const diffInMins = Math.floor(diffInMs / 60000);

        if (diffInMins < 1) return 'Vừa xong';
        if (diffInMins < 60) return `${diffInMins}ph trước`;
        if (diffInMins < 1440) return `${Math.floor(diffInMins / 60)}h trước`;
        return `${Math.floor(diffInMins / 1440)}d trước`;
    }

    togglePanel() {
        const panel = document.getElementById('notiPanel');
        if (!panel) return;
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) {
            this.fetchData();
        }
    }

    async mutate(action, id = null) {
        if (!this.csrfToken) await this.fetchData();
        if (!this.csrfToken) throw new Error('Phiên thông báo chưa sẵn sàng. Vui lòng thử lại.');
        const body = new URLSearchParams({ action, csrf_token: this.csrfToken });
        if (id !== null) body.set('id', String(id));
        const response = await fetch(`${notificationBaseUrl}/api/notifications.php`, { method: 'POST', body });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error('Không thể cập nhật thông báo.');
        return data;
    }

    async quickMarkRead(id) {
        // Optimistic UI in 0ms
        const item = document.getElementById(`noti-item-${id}`);
        if (item) {
            item.classList.remove('bg-indigo-50/20', 'dark:bg-indigo-950/10');
            const dot = item.querySelector('.noti-unread-dot');
            if (dot) dot.remove();
            const btn = item.querySelector('.btn-quick-read');
            if (btn) btn.remove();
        }
        if (this.unreadCount > 0) {
            this.unreadCount--;
            this.updateBadges(this.unreadCount, this.totalCount);
        }
        if (this.currentFilter === 'unread' && this.unreadCount === 0) {
            this.renderEmptyState();
        }

        try {
            await this.mutate('mark_read', id);
        } catch (err) {
            console.warn('Quick mark read error:', err);
            this.fetchData();
        }
    }

    async markAllRead() {
        // Optimistic UI in 0ms
        this.unreadCount = 0;
        this.updateBadges(0, this.totalCount);

        const list = document.getElementById('notiList');
        if (list) {
            if (this.currentFilter === 'unread') {
                this.renderEmptyState();
            } else {
                list.querySelectorAll('.noti-unread-dot').forEach(d => d.remove());
                list.querySelectorAll('.btn-quick-read').forEach(b => b.remove());
                list.querySelectorAll('.bg-indigo-50\\/20').forEach(el => el.classList.remove('bg-indigo-50/20', 'dark:bg-indigo-950/10'));
            }
        }

        try {
            await this.mutate('mark_all_read');
        } catch (err) {
            console.warn('Mark all read error:', err);
            this.fetchData();
        }
    }

    async deleteNoti(id) {
        // Optimistic UI collapse in 0ms
        const item = document.getElementById(`noti-item-${id}`);
        if (item) {
            item.style.transition = 'all 0.25s ease';
            item.style.opacity = '0';
            item.style.transform = 'translateX(30px)';
            item.style.maxHeight = '0';
            item.style.paddingTop = '0';
            item.style.paddingBottom = '0';
            setTimeout(() => {
                item.remove();
                const list = document.getElementById('notiList');
                if (list && list.children.length === 0) {
                    this.renderEmptyState();
                }
            }, 260);
        }
        if (this.totalCount > 0) this.totalCount--;
        this.updateBadges(this.unreadCount, this.totalCount);

        try {
            await this.mutate('delete', id);
        } catch (err) {
            console.warn('Delete noti error:', err);
            this.fetchData();
        }
    }

    async markAndGo(id, link) {
        try {
            this.quickMarkRead(id);
            if (link && link !== 'null' && link !== '') {
                // Ensure proper routing with slash
                const cleanLink = link.startsWith('/') ? link.substring(1) : link;
                window.location.href = `${notificationBaseUrl}/${cleanLink}`;
            } else {
                this.fetchData();
            }
        } catch (err) {
            console.warn('Mark and go error:', err);
        }
    }

    showToast(noti) {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const sem = this.categorize(noti);
        const toast = document.createElement('div');
        toast.className = `toast-item flex items-start gap-3.5 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl p-4 rounded-2xl shadow-2xl border border-slate-200/80 dark:border-slate-800 min-w-[320px] max-w-[380px] pointer-events-auto transition-all duration-300 animate-entrance cursor-pointer group`;
        
        toast.innerHTML = `
            <div class="w-10 h-10 rounded-2xl ${sem.iconBg} flex items-center justify-center shrink-0 shadow-xs border">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">${sem.icon}</span>
            </div>
            <div class="flex-1 min-w-0 pr-2">
                <div class="flex items-center justify-between gap-1 mb-0.5">
                    <span class="text-xs font-black text-slate-900 dark:text-white line-clamp-1 group-hover:text-indigo-600 transition-colors">${this.escapeHtml(noti.title)}</span>
                    <span class="text-[9px] font-semibold text-slate-600 dark:text-slate-300">Vừa xong</span>
                </div>
                <div class="text-[11px] text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">${this.escapeHtml(noti.message)}</div>
            </div>
            <button type="button" aria-label="Đóng thông báo" class="text-slate-500 hover:text-slate-800 dark:text-slate-300 dark:hover:text-white transition-colors shrink-0 p-1 border-none bg-transparent cursor-pointer" onclick="event.stopPropagation(); this.closest('.toast-item').remove()">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
            </button>
        `;

        toast.onclick = () => {
            toast.remove();
            this.markAndGo(noti.id, noti.link);
        };

        while (container.children.length >= 3) {
            container.firstElementChild.remove();
        }

        container.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(40px)';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }

    escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
}

// Global initialization & backward compatibility
window.NotificationManager = NotificationManager;
window.notiManager = new NotificationManager();
window.toggleNotiPanel = function toggleNotiPanel() { window.notiManager.togglePanel(); };
window.switchNotiTab = function switchNotiTab(tab) { window.notiManager.switchTab(tab); };
window.markAllRead = function markAllRead() { window.notiManager.markAllRead(); };

window.markDashboardNoti = async function markDashboardNoti(id) {
    try {
        const data = await window.notiManager.mutate('mark_read', id);
        if (data.success) {
            const card = document.getElementById(`noti-card-${id}`);
            if (card) {
                card.classList.remove('bg-primary/5', 'border-primary/20');
                card.classList.add('border-transparent');
                
                const icon = card.querySelector('.material-symbols-outlined');
                if (icon) icon.innerText = 'newspaper';
                
                const iconContainer = icon.parentElement;
                iconContainer.classList.remove('bg-primary', 'text-white');
                iconContainer.classList.add('bg-secondary-container', 'text-on-secondary-container');
                
                const badge = card.querySelector('.badge-unread');
                if (badge) badge.remove();
                
                const btn = card.querySelector('button[onclick*="markDashboardNoti"]');
                if (btn) btn.remove();
            }
            if (window.notiManager) window.notiManager.fetchData();
        }
    } catch (err) {
        console.error("Dashboard Mark Read Error:", err);
    }
};
})();
