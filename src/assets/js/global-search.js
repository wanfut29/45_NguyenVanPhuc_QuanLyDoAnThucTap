(function () {
    'use strict';
    if (window.__stGlobalSearchInitialized) return;
    window.__stGlobalSearchInitialized = true;
    const globalSearchBaseUrl = new URL('../../', document.currentScript.src).pathname.replace(/\/$/, '');
    /** Authorized global search; response data is text, never HTML. */
    function initGlobalSearch() {
        const input = document.getElementById('globalSearchInput');
        const overlay = document.getElementById('globalSearchOverlay');
        const results = document.getElementById('globalSearchResults');
        if (!input || !overlay || !results) return;
        let timer, controller, requestId = 0;
        results.setAttribute('aria-live', 'polite');
        function close() { overlay.classList.add('hidden'); }
        function notice(text) {
            results.replaceChildren();
            const p = document.createElement('p'); p.className = 'px-6 py-8 text-sm text-slate-600 dark:text-slate-300';
            p.setAttribute('role', 'status'); p.textContent = text; results.append(p);
            overlay.classList.remove('hidden');
        }
        document.addEventListener('keydown', e => {
            if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) { e.preventDefault(); input.focus(); }
            if (e.key === 'Escape') close();
        });
        document.addEventListener('click', e => { if (!input.contains(e.target) && !overlay.contains(e.target)) close(); });
        input.addEventListener('input', () => {
            clearTimeout(timer); controller?.abort();
            const id = ++requestId, query = input.value.trim();
            if (query.length < 2) { close(); return; }
            timer = setTimeout(() => search(query, id), 300);
        });
        async function search(query, id) {
            controller = new AbortController(); notice('Đang tìm kiếm…');
            try {
                const response = await fetch(`${globalSearchBaseUrl}/api/global_search.php?q=${encodeURIComponent(query)}`, { signal: controller.signal });
                const data = await response.json();
                if (id !== requestId) return;
                if (!response.ok || !Array.isArray(data.results)) throw new Error('SEARCH_UNAVAILABLE');
                results.replaceChildren();
                for (const item of data.results) {
                    let url;
                    try { url = new URL(String(item.url), window.location.origin); } catch { continue; }
                    const base = new URL(globalSearchBaseUrl || '/', window.location.origin);
                    const prefix = base.pathname.replace(/\/$/, '') + '/';
                    if (url.origin !== window.location.origin || !url.pathname.startsWith(prefix)) continue;
                    const link = document.createElement('a'); link.href = url.href;
                    link.className = 'flex items-center gap-4 p-4 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-800 no-underline';
                    const avatar = document.createElement('span'); avatar.className = 'w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold';
                    avatar.textContent = String(item.avatar_char || item.title || '?').charAt(0);
                    const body = document.createElement('div'); body.className = 'min-w-0 flex-1';
                    const title = document.createElement('p'); title.className = 'font-bold text-slate-900 dark:text-white truncate'; title.textContent = String(item.title || '');
                    const subtitle = document.createElement('p'); subtitle.className = 'text-xs text-slate-600 dark:text-slate-300 truncate'; subtitle.textContent = String(item.subtitle || '');
                    body.append(title, subtitle); link.append(avatar, body); results.append(link);
                }
                if (!results.childElementCount) notice('Không tìm thấy kết quả phù hợp.');
                if (data.unavailable_types?.announcement) {
                    const p = document.createElement('p'); p.className = 'px-4 py-2 text-xs text-slate-600 dark:text-slate-300';
                    p.textContent = 'Tìm kiếm thông báo chưa khả dụng do chưa xác định phạm vi hiển thị.'; results.append(p);
                }
                overlay.classList.remove('hidden');
            } catch (error) { if (error.name !== 'AbortError' && id === requestId) notice('Chưa thể tìm kiếm. Vui lòng thử lại.'); }
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGlobalSearch, { once: true });
    } else {
        initGlobalSearch();
    }
})();
