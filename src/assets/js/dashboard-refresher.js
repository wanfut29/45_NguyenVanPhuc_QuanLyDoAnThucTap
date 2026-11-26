/**
 * Dashboard Refresher (AJAX Polling)
 * Cập nhật dữ liệu thời gian thực cho Bảng điều khiển
 * Senior UI/UX Frontend Developer
 */

(function () {
    'use strict';
    if (typeof window.DashboardRefresher !== 'undefined') {
        return;
    }

class DashboardRefresher {
    constructor(interval = 45000) {
        this.interval = interval;
        this.isRefreshing = false;
        this.timerId = null;
        this.init();
    }

    init() {
        if (!this.timerId) {
            this.timerId = setInterval(() => this.refresh(), this.interval);
        }
        
        // Cấu hình ban đầu cho các chỉ báo
        this.addIndicators();
    }

    addIndicators() {
        if (document.getElementById('refreshIndicator')) return;
        // Chỉ báo "TRỰC TUYẾN" cố định ở góc màn hình khi đang cập nhật
        const indicator = document.createElement('div');
        indicator.id = 'refreshIndicator';
        indicator.className = 'fixed bottom-8 right-8 z-[100] flex items-center gap-3 bg-slate-900/90 backdrop-blur-xl px-5 py-3 rounded-full border border-white/10 text-[10px] font-black text-slate-300 uppercase tracking-[0.2em] shadow-2xl opacity-0 transition-all duration-700 translate-y-10 group pointer-events-none';
        indicator.innerHTML = `
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span> 
            Đang đồng bộ dữ liệu...
        `;
        document.body.appendChild(indicator);
    }

    async refresh() {
        if (this.isRefreshing || document.hidden) return;
        this.isRefreshing = true;

        const indicator = document.getElementById('refreshIndicator');
        if (indicator) {
            indicator.classList.remove('opacity-0', 'translate-y-10');
            indicator.classList.add('opacity-100', 'translate-y-0');
        }

        try {
            const resp = await fetch(`${BASE_URL}/api/dashboard_data.php`);
            
            if (!resp.ok) throw new Error("API Connection Failed");
            
            const data = await resp.json();

            if (data.success) {
                // Cập nhật các con số thống kê
                this.updateStats(data.stats);
                
                // Cập nhật danh sách (Feed/Logs)
                this.updateLists(data.lists, data.role);
                
                // Đồng bộ tổng số chờ xử lý và tải trọng cho Giảng viên (nếu có)
                if (data.role === 'lecturer') {
                    const sum = (Number(data.stats.pending) || 0) + (Number(data.stats.pending_outlines) || 0);
                    ['stat-pending-sum', 'stat-pending-hero'].forEach(id => {
                        const el = document.getElementById(id);
                        if (el) el.innerText = sum;
                    });
                    const coordEl = document.getElementById('stat-coordination-active');
                    const active = Number(data.stats.active) || 0;
                    if (coordEl && coordEl.textContent !== String(active)) {
                        coordEl.textContent = active;
                        const status = document.getElementById('coordination-status');
                        if (status) status.textContent = `Số sinh viên đang hướng dẫn: ${active}`;
                    }
                    const barEl = document.getElementById('stat-coordination-bar');
                    if (barEl) barEl.style.width = Math.min(100, (((data.stats.active || 0) / 15) * 100)) + '%';
                }
            }
        } catch (err) {
            console.warn("Lỗi đồng bộ Dashboard:", err);
        } finally {
            // Giữ chỉ báo hiển thị thêm 2 giây để người dùng nhận biết
            setTimeout(() => {
                if (indicator) {
                    indicator.classList.add('opacity-0', 'translate-y-10');
                    indicator.classList.remove('opacity-100', 'translate-y-0');
                }
                this.isRefreshing = false;
            }, 2500);
        }
    }

    updateStats(stats) {
        for (const [key, value] of Object.entries(stats)) {
            const el = document.getElementById(`stat-${key}`);
            if (el) {
                const currentVal = parseInt(el.innerText.replace(/,/g, '')) || 0;
                if (currentVal !== value) {
                    this.animateValue(el, currentVal, value, 1000);
                    // Hiệu ứng highlight khi giá trị thay đổi
                    el.classList.add('text-primary', 'scale-110');
                    setTimeout(() => el.classList.remove('text-primary', 'scale-110'), 3000);
                }
            }
        }
    }

    animateValue(obj, start, end, duration) {
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            const val = Math.floor(progress * (end - start) + start);
            obj.textContent = val.toLocaleString();
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }

    updateLists(lists, role) {
        if (role === 'secretary') {
            this.updateActivityFeed(lists.activities);
        } else if (role === 'it_admin' || role === 'admin') {
            this.updateAuditLogs(lists.audit_logs);
        } else if (role === 'lecturer') {
            this.updateModernCards('pendingListContainer', lists.pending_regs, this.createLecturerPendingCard, 'Hộp thư đang trống');
            this.updateModernCards('outlineListContainer', lists.new_outlines, this.createLecturerOutlineCard, 'Chưa có bài mới');
        }
    }

    escapeText(value) {
        const entities = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(value ?? '').replace(/[&<>"']/g, char => entities[char]);
    }

    updateActivityFeed(activities) {
        const container = document.getElementById('activityFeedContainer');
        if (!container || !activities) return;

        const html = activities.map(act => `
            <div class="p-6 rounded-[2rem] bg-surface-container-low border border-outline-variant/5 hover:border-primary/20 transition-all hover:shadow-xl hover:-translate-y-1 group bg-white animate-in fade-in duration-500">
                <div class="flex items-start gap-5">
                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 ${act.type == 'reg' ? 'bg-blue-50 text-primary border border-blue-100' : 'bg-emerald-50 text-emerald-600 border border-emerald-100'}">
                        <span class="material-symbols-outlined text-[24px]">${act.type == 'reg' ? 'assignment_ind' : 'cloud_upload'}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between mb-2">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-[0.1em]">${this.formatTime(act.time)}</p>
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        </div>
                        <p class="text-sm font-black text-on-surface truncate group-hover:text-primary transition-colors">${this.escapeText(act.user)}</p>
                        <p class="text-[11px] font-medium text-on-surface-variant line-clamp-2 mt-1 leading-relaxed">${act.type == 'reg' ? 'Đã gửi đơn đăng ký cho đề tài: ' : 'Đã nộp báo cáo tiến độ cho tệp: '}<b class="text-slate-700">${this.escapeText(act.content)}</b></p>
                    </div>
                </div>
            </div>
        `).join('');

        if (container.innerHTML !== html) {
            container.innerHTML = html;
        }
    }

    updateAuditLogs(logs) {
        const container = document.getElementById('it_logs_container');
        if (!container || !logs) return;

        const html = logs.map(log => `
            <tr class="group hover:bg-slate-50 transition-all animate-in fade-in slide-in-from-left-2 duration-300">
                <td class="py-6 px-6">
                    <div class="flex flex-col">
                        <span class="text-sm font-black text-slate-800 leading-none">${this.formatDatePart(log.created_at, 'time')}</span>
                        <span class="text-[9px] font-bold text-slate-400 mt-1 uppercase">${this.formatDatePart(log.created_at, 'date')}</span>
                    </div>
                </td>
                <td class="py-6 px-6">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-2xl bg-slate-100 flex items-center justify-center font-black text-xs text-slate-500 border border-slate-200 group-hover:bg-primary group-hover:text-white transition-all transform group-hover:rotate-6">
                            ${this.escapeText((log.actor_name || 'G').charAt(0).toUpperCase())}
                        </div>
                        <div>
                            <p class="text-sm font-black text-on-surface leading-none group-hover:text-primary transition-colors">${this.escapeText(log.actor_name || 'Khách hệ thống')}</p>
                            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-1">${this.escapeText(log.actor_role || 'VÔ DANH')}</p>
                        </div>
                    </div>
                </td>
                <td class="py-6 px-6">
                    <div class="flex items-center gap-3">
                        <span class="w-2 h-2 rounded-full bg-primary opacity-30 shadow-sm"></span>
                        <span class="text-sm font-bold text-slate-600">${this.escapeText(log.action)}</span>
                    </div>
                </td>
                <td class="py-6 px-6 text-right">
                    <span class="text-[10px] font-mono bg-slate-100 px-3 py-1.5 rounded-xl text-slate-500 group-hover:bg-primary/10 group-hover:text-primary transition-all border border-slate-200">${this.escapeText(log.ip_address)}</span>
                </td>
            </tr>
        `).join('');

        if (container.innerHTML !== html) {
            container.innerHTML = html;
        }
    }

    updateModernCards(containerId, data, cardCreator, emptyMessage) {
        const container = document.getElementById(containerId);
        if (!container) return;
        if (!Array.isArray(data)) return;
        if (data.length === 0) {
            if (container.querySelector('a')) container.textContent = emptyMessage;
            return;
        }

        const html = data.map(item => cardCreator.call(this, item)).join('');
        if (container.innerHTML !== html) {
            container.innerHTML = html;
        }
    }

    createLecturerPendingCard(p) {
        return `
            <a href="registrations.php" class="flex items-center gap-6 p-6 rounded-[2.5rem] hover:bg-slate-50 transition-all border border-transparent hover:border-slate-100 group relative overflow-hidden">
                <div class="absolute left-0 top-0 bottom-0 w-1 bg-primary transform -translate-x-full group-hover:translate-x-0 transition-transform duration-300"></div>
                <div class="w-14 h-14 rounded-2xl bg-white shadow-sm border border-slate-100 flex items-center justify-center font-black text-primary group-hover:scale-105 transition-all">
                    ${this.escapeText(p.full_name.charAt(0).toUpperCase())}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        <h4 class="text-sm font-black text-slate-800 truncate">${this.escapeText(p.full_name)}</h4>
                        ${p.reg_type === 'b2b'
                            ? '<span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 text-[8px] font-black rounded-lg uppercase">Thực tập B2B</span>'
                            : '<span class="px-2 py-0.5 bg-blue-100 text-blue-700 text-[8px] font-black rounded-lg uppercase">Đồ án TN</span>'}
                    </div>
                    <p class="text-[11px] text-slate-400 font-medium line-clamp-1 italic">${this.escapeText(p.title)}</p>
                </div>
                <span class="material-symbols-outlined text-slate-200 group-hover:text-primary transition-all group-hover:translate-x-1">chevron_right</span>
            </a>`;
    }

    createLecturerOutlineCard(o) {
        return `
            <a href="students.php" class="flex items-center gap-6 p-6 rounded-[2.5rem] bg-white hover:bg-violet-600 transition-all duration-500 border border-transparent shadow-[0_4px_10px_-5px_rgba(0,0,0,0.02)] hover:shadow-2xl hover:shadow-violet-200 group">
                <div class="w-14 h-14 rounded-2xl bg-violet-50 group-hover:bg-white/20 flex items-center justify-center font-black text-violet-600 group-hover:text-white transition-colors duration-500">
                    ${this.escapeText(o.full_name.charAt(0).toUpperCase())}
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-sm font-black text-slate-800 mb-1 truncate group-hover:text-white transition-colors">${this.escapeText(o.full_name)}</h4>
                    <div class="flex items-center gap-3">
                         <span class="px-2 py-0.5 bg-violet-100 group-hover:bg-white/20 text-violet-700 group-hover:text-white text-[8px] font-black rounded-lg uppercase transition-colors">${this.escapeText(o.submission_type || 'Chờ duyệt')}</span>
                         <span class="text-[9px] font-bold text-slate-400 group-hover:text-white/60 uppercase tracking-widest transition-colors">${this.formatDateAlt(o.registration_date)}</span>
                    </div>
                </div>
                <span class="material-symbols-outlined text-slate-200 group-hover:text-white transition-all group-hover:translate-x-2">arrow_right_alt</span>
            </a>`;
    }

    formatDatePart(timeStr, part) {
        const d = new Date(timeStr);
        if (part === 'time') return d.getHours().toString().padStart(2, '0') + ':' + d.getMinutes().toString().padStart(2, '0') + ':' + d.getSeconds().toString().padStart(2, '0');
        return d.getDate().toString().padStart(2, '0') + '/' + (d.getMonth() + 1).toString().padStart(2, '0') + '/' + d.getFullYear();
    }

    formatTime(timeStr) {
        const date = new Date(timeStr);
        return date.getHours().toString().padStart(2, '0') + ':' + 
               date.getMinutes().toString().padStart(2, '0') + ' • ' + 
               date.getDate().toString().padStart(2, '0') + '/' + 
               (date.getMonth() + 1).toString().padStart(2, '0');
    }

    formatDateAlt(dateStr) {
        const d = new Date(dateStr);
        return d.getDate().toString().padStart(2, '0') + '/' + (d.getMonth() + 1).toString().padStart(2, '0') + '/' + d.getFullYear();
    }
}

window.DashboardRefresher = DashboardRefresher;

function bootDashboardRefresher() {
    if (!window.dashboardRefresher) {
        window.dashboardRefresher = new DashboardRefresher();
    } else {
        window.dashboardRefresher.refresh();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootDashboardRefresher, { once: true });
} else {
    bootDashboardRefresher();
}
document.addEventListener('smartthesis:page-loaded', () => {
    if (document.getElementById('it_logs_container') || document.getElementById('activityFeedContainer') || document.getElementById('pendingListContainer')) {
        bootDashboardRefresher();
    }
});
})();
