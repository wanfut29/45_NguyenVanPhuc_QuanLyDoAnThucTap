/**
 * Smart-Thesis SPA Navigation Engine
 * 
 * Giữ nguyên Sidebar và Topbar vĩnh viễn trong DOM khi chuyển trang.
 * Tải và hoán đổi mượt mà nội dung #sharedContent (Zero-Reload).
 * 
 * Tuân thủ Authoritative Architecture:
 * - Bảo toàn 100% DOM state, scroll position của #mainSidebar
 * - Chuyển trang tức thì 0ms visual feedback qua thanh tiến trình mỏng
 * - Đồng bộ HTML5 History API (Back/Forward) tự nhiên
 * - Tự động tái thực thi an toàn các inline script và đồng bộ link active
 */

(() => {
    'use strict';

    // 1. Khởi tạo thanh tiến trình Top Progress Bar
    let progressBar = document.getElementById('spa-progressbar');
    if (!progressBar) {
        progressBar = document.createElement('div');
        progressBar.id = 'spa-progressbar';
        progressBar.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: #4f46e5;
            box-shadow: 0 0 10px rgba(79, 70, 229, 0.7), 0 0 5px #6366f1;
            z-index: 9999999;
            pointer-events: none;
            opacity: 0;
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.2s ease;
        `;
        document.body.appendChild(progressBar);
    }

    let progressTimer = null;
    function startProgress() {
        if (progressTimer) clearTimeout(progressTimer);
        progressBar.style.opacity = '1';
        progressBar.style.width = '30%';
        progressTimer = setTimeout(() => {
            progressBar.style.width = '70%';
            progressTimer = setTimeout(() => {
                progressBar.style.width = '90%';
            }, 250);
        }, 120);
    }

    function finishProgress() {
        if (progressTimer) clearTimeout(progressTimer);
        progressBar.style.width = '100%';
        setTimeout(() => {
            progressBar.style.opacity = '0';
            setTimeout(() => {
                progressBar.style.width = '0%';
            }, 200);
        }, 150);
    }

    // 2. Cập nhật trạng thái Active trên Sidebar (Zero-Reload)
    function updateSidebarActive(url) {
        try {
            const targetUrl = new URL(url, window.location.origin);
            const targetPath = targetUrl.pathname;
            const menu = document.getElementById('sidebarScrollArea');
            if (!menu) return;

            const links = menu.querySelectorAll('a[href]');
            let matchedLink = null;

            links.forEach(link => {
                link.classList.remove('sidebar-current');
                link.removeAttribute('aria-current');
                if (link.pathname === targetPath) {
                    matchedLink = link;
                }
            });

            if (matchedLink) {
                matchedLink.classList.add('sidebar-current');
                matchedLink.setAttribute('aria-current', 'page');

                // Cuộn nhẹ nếu mục đang bị khuất khỏi tầm nhìn, không giật màn hình
                const menuBounds = menu.getBoundingClientRect();
                const linkBounds = matchedLink.getBoundingClientRect();
                if (linkBounds.top < menuBounds.top || linkBounds.bottom > menuBounds.bottom) {
                    matchedLink.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }
        } catch (e) {
            console.warn('[SPA] updateSidebarActive error:', e);
        }
    }

    // Theo dõi các external scripts đã nạp (chuẩn hóa theo origin+pathname để không nạp trùng kể cả khác ?v=)
    function normalizeScriptKey(rawUrl) {
        try {
            const u = new URL(rawUrl, window.location.href);
            return u.origin + u.pathname;
        } catch {
            return rawUrl;
        }
    }

    const loadedScripts = new Set(
        Array.from(document.scripts)
            .map(s => s.getAttribute('src'))
            .filter(Boolean)
            .map(normalizeScriptKey)
    );

    // 3. Thực thi an toàn các thẻ <script> của trang mới được nạp
    async function executeScripts(container) {
        if (!container) return;
        const scripts = Array.from(container.querySelectorAll('script'));

        for (const oldScript of scripts) {
            const type = (oldScript.getAttribute('type') || '').toLowerCase();
            // Bỏ qua các script dữ liệu phi JavaScript (JSON payload)
            if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
                continue;
            }

            const rawSrc = oldScript.getAttribute('src');
            if (rawSrc) {
                const absKey = normalizeScriptKey(rawSrc);
                if (!loadedScripts.has(absKey)) {
                    loadedScripts.add(absKey);
                    await new Promise((resolve) => {
                        const newScript = document.createElement('script');
                        for (const attr of oldScript.attributes) {
                            newScript.setAttribute(attr.name, attr.value);
                        }
                        newScript.async = false;
                        newScript.addEventListener('load', resolve, { once: true });
                        newScript.addEventListener('error', resolve, { once: true });
                        document.body.appendChild(newScript);
                    });
                }
            } else {
                // Đối với inline script:
                // Bọc vào IIFE để tránh redeclare const/let/class ở global scope khi bấm Back/Forward (BUG-REG-029),
                // đồng thời gắn lại các top-level function declaration lên window để giữ nguyên onclick="..." handlers.
                const code = oldScript.textContent || '';
                const newScript = document.createElement('script');
                if (type === 'module') {
                    newScript.type = 'module';
                    newScript.textContent = code;
                } else {
                    const funcNames = [];
                    const funcDeclRegex = /(?:^|[\r\n;{}])\s*(?:async\s+)?function\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*\(/g;
                    let match;
                    while ((match = funcDeclRegex.exec(code)) !== null) {
                        if (!funcNames.includes(match[1])) {
                            funcNames.push(match[1]);
                        }
                    }
                    const exportCode = funcNames
                        .map(fn => `try{if(typeof ${fn}==='function')window['${fn}']=${fn};}catch(_stErr){}`)
                        .join('');
                    newScript.textContent = `(function(){\n${code}\n${exportCode}\n})();`;
                }
                document.body.appendChild(newScript);
                // Dọn dẹp DOM sau khi trình duyệt đã thực thi xong
                newScript.remove();
            }
        }
    }

    // 4. Hàm điều hướng chính qua SPA
    let activeController = null;
    async function spaNavigate(url, pushState = true) {
        const currentShared = document.getElementById('sharedContent');
        if (!currentShared) {
            window.location.href = url;
            return;
        }

        // Hủy yêu cầu nạp trang trước nếu đang dở
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        startProgress();
        updateSidebarActive(url);

        // Hiệu ứng chuyển cảnh nhẹ cho vùng nội dung
        currentShared.style.transition = 'opacity 0.12s ease';
        currentShared.style.opacity = '0.35';

        try {
            const res = await fetch(url, {
                signal: activeController.signal,
                headers: {
                    'X-Requested-With': 'SmartThesis-SPA',
                    'X-SPA-Request': 'true'
                }
            });

            // Nếu server redirect về trang login hoặc trang bên ngoài, điều hướng trình duyệt thật
            if (res.redirected && (res.url.includes('login.php') || res.url.includes('logout.php'))) {
                window.location.href = res.url;
                return;
            }

            if (!res.ok) {
                window.location.href = url;
                return;
            }

            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const newShared = doc.getElementById('sharedContent');
            if (!newShared) {
                // Nếu trang đích không dùng chuẩn layout Smart-Thesis (#sharedContent)
                window.location.href = url;
                return;
            }

            // 1. Cập nhật tiêu đề trang & CSRF meta token
            if (doc.title) {
                document.title = doc.title;
            }
            const nextCsrf = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (nextCsrf) {
                let csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (!csrfMeta) {
                    csrfMeta = document.createElement('meta');
                    csrfMeta.setAttribute('name', 'csrf-token');
                    document.head.appendChild(csrfMeta);
                }
                csrfMeta.setAttribute('content', nextCsrf);
            }

            // 2. Đồng bộ History API
            if (pushState) {
                window.history.pushState({ spa: true, url }, '', url);
            }

            // 3. Bổ sung CSS mới nếu trang đích có stylesheet bổ sung
            const existingStyles = new Set(
                Array.from(document.querySelectorAll('link[rel="stylesheet"], style'))
                    .map(el => el.href || el.textContent)
            );
            doc.querySelectorAll('head link[rel="stylesheet"], head style').forEach(tag => {
                const key = tag.href || tag.textContent;
                if (!existingStyles.has(key)) {
                    document.head.appendChild(tag.cloneNode(true));
                }
            });

            // 4. Hoán đổi nội dung duy nhất của #sharedContent (Sidebar giữ nguyên hoàn toàn)
            currentShared.innerHTML = newShared.innerHTML;
            currentShared.className = newShared.className;

            // 5. Cuộn trang lên đầu
            window.scrollTo({ top: 0, behavior: 'instant' });

            // 6. Khôi phục độ mờ
            currentShared.style.opacity = '1';

            // 7. Thực thi các script đi kèm trang mới (cô lập DOMContentLoaded & load để không rò rỉ sang trang sau)
            const pageReadyCallbacks = [];
            const origDocAddEventListener = document.addEventListener.bind(document);
            const origWinAddEventListener = window.addEventListener.bind(window);
            document.addEventListener = function(type, listener, options) {
                if ((type === 'DOMContentLoaded' || type === 'load') && (typeof listener === 'function' || (listener && typeof listener.handleEvent === 'function'))) {
                    pageReadyCallbacks.push(listener);
                    return;
                }
                return origDocAddEventListener(type, listener, options);
            };
            window.addEventListener = function(type, listener, options) {
                if ((type === 'DOMContentLoaded' || type === 'load') && (typeof listener === 'function' || (listener && typeof listener.handleEvent === 'function'))) {
                    pageReadyCallbacks.push(listener);
                    return;
                }
                return origWinAddEventListener(type, listener, options);
            };
            try {
                await executeScripts(currentShared);
            } finally {
                document.addEventListener = origDocAddEventListener;
                window.addEventListener = origWinAddEventListener;
            }

            // 8. Đảm bảo highlight sidebar đúng URL cuối cùng
            updateSidebarActive(url);

            finishProgress();

            // 9. Chạy các callback khởi tạo của trang vừa nạp đúng một lần sau khi script ngoài tải xong
            for (const cb of pageReadyCallbacks) {
                try {
                    const readyEvent = new Event('DOMContentLoaded');
                    if (typeof cb === 'function') {
                        cb.call(document, readyEvent);
                    } else if (cb && typeof cb.handleEvent === 'function') {
                        cb.handleEvent(readyEvent);
                    }
                } catch (cbErr) {
                    console.error('[SPA Page Ready Error]', cbErr);
                }
            }
            window.dispatchEvent(new Event('load'));
            document.dispatchEvent(new CustomEvent('smartthesis:page-loaded', { detail: { url } }));

        } catch (err) {
            if (err.name === 'AbortError') {
                return; // Bị hủy do người dùng click nhanh link khác
            }
            console.error('[SPA Navigation Error]', err);
            finishProgress();
            // Fallback an toàn về điều hướng truyền thống nếu có lỗi bất ngờ
            window.location.href = url;
        }
    }

    // 5. Bắt sự kiện Click trên toàn document
    document.addEventListener('click', (e) => {
        // Chỉ xử lý click trên thẻ <a>
        const link = e.target.closest('a');
        if (!link) return;

        const href = link.getAttribute('href');
        if (!href) return;

        // Bỏ qua các liên kết không phù hợp cho SPA
        if (
            link.origin !== window.location.origin ||
            (link.target && link.target !== '_self') ||
            e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0 ||
            link.hasAttribute('download') ||
            link.hasAttribute('data-no-spa') ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            link.pathname.endsWith('/logout.php') ||
            /\.(pdf|docx?|xlsx?|csv|zip|rar|png|jpe?g|gif|svg)$/i.test(link.pathname)
        ) {
            return;
        }

        // Nếu click vào chính trang hiện tại
        if (link.pathname === window.location.pathname && link.search === window.location.search) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        // Nếu đang ở giao diện mobile và click trong sidebar, tự động đóng menu drawer
        if (window.innerWidth < 1024 && link.closest('#mainSidebar')) {
            window.closeSidebar?.();
        }

        e.preventDefault();
        spaNavigate(link.href, true);
    });

    // 6. Xử lý nút Back / Forward của trình duyệt (PopState)
    window.addEventListener('popstate', () => {
        spaNavigate(window.location.href, false);
    });

    // Xuất hàm toàn cục cho trường hợp muốn điều hướng bằng JS
    window.smartThesisNavigate = function(url) {
        spaNavigate(url, true);
    };

    console.info('[Smart-Thesis] Zero-Reload SPA Navigation Engine initialized.');
})();
