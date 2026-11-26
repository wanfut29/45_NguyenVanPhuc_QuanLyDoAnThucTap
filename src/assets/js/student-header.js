(function () {
    'use strict';

    if (window.__stStudentHeaderInitialized) {
        return;
    }
    window.__stStudentHeaderInitialized = true;

    const root = document.documentElement;
    let progressTimer = null;
    let activeAbortController = null;
    let switchingLock = false;

    const MODE_ACCENTS = {
        course_project: '#4f46e5',
        course_project_completed: '#4f46e5',
        internship: '#047857',
        alumni: '#047857',
        thesis: '#2563eb'
    };

    function getProgressBar() {
        let bar = document.getElementById('st-header-progressbar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'st-header-progressbar';
            bar.setAttribute('aria-hidden', 'true');
            document.body.appendChild(bar);
        }
        const nav = document.getElementById('studentNavbar');
        const mode = nav ? (nav.getAttribute('data-nav-mode') || 'thesis') : 'thesis';
        bar.style.setProperty('--st-prog-accent', MODE_ACCENTS[mode] || '#2563eb');
        return bar;
    }

    function startProgress() {
        const bar = getProgressBar();
        if (progressTimer) clearTimeout(progressTimer);
        bar.style.opacity = '1';
        bar.style.width = '32%';
        progressTimer = setTimeout(function () {
            bar.style.width = '68%';
            progressTimer = setTimeout(function () {
                bar.style.width = '88%';
            }, 220);
        }, 100);
    }

    function finishProgress() {
        const bar = getProgressBar();
        if (progressTimer) clearTimeout(progressTimer);
        bar.style.width = '100%';
        setTimeout(function () {
            bar.style.opacity = '0';
            setTimeout(function () {
                bar.style.width = '0%';
            }, 180);
        }, 130);
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }
        const nav = document.getElementById('studentNavbar');
        return nav ? (nav.getAttribute('data-csrf') || '') : '';
    }

    const PILL_STORAGE_KEYS = {
        nav: 'st:navPillRect',
        mob: 'st:mobPillRect'
    };

    function isConstrainedMotion() {
        return !!(
            (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) ||
            root.classList.contains('perf-constrained')
        );
    }

    function positionWormPill(container, pill, activeEl, storageKey, instant) {
        if (!container || !pill) return;
        if (!activeEl || container.offsetWidth === 0 || container.offsetParent === null) {
            pill.removeAttribute('data-ready');
            pill.style.opacity = '0';
            container.removeAttribute('data-worm-ready');
            return;
        }

        const cRect = container.getBoundingClientRect();
        const aRect = activeEl.getBoundingClientRect();
        if (aRect.width <= 0 || cRect.width <= 0) return;

        const is2D = container.hasAttribute('data-st-worm-tabs');
        const targetX = aRect.left - cRect.left + container.scrollLeft - container.clientLeft;
        const targetY = aRect.top - cRect.top + container.scrollTop - container.clientTop;
        const targetW = aRect.width;
        const targetH = aRect.height;

        let prev = null;
        if (storageKey) {
            try {
                const raw = sessionStorage.getItem(storageKey);
                if (raw) prev = JSON.parse(raw);
            } catch (_) {}
        }

        container.setAttribute('data-worm-ready', 'true');
        pill.setAttribute('data-ready', 'true');
        pill.style.opacity = '1';

        const noMotion = !!instant || isConstrainedMotion() || typeof pill.animate !== 'function';
        const prevY = prev && typeof prev.y === 'number' ? prev.y : targetY;
        const moved = prev && typeof prev.x === 'number' && typeof prev.w === 'number' &&
            (Math.abs(prev.x - targetX) > 1 || Math.abs(prev.w - targetW) > 1 || (is2D && Math.abs(prevY - targetY) > 1));

        if (!noMotion && moved) {
            const stretchX = Math.min(prev.x, targetX);
            const stretchEnd = Math.max(prev.x + prev.w, targetX + targetW);
            const stretchW = Math.max(targetW, prev.w + (stretchEnd - Math.min(prev.x + prev.w, targetX + targetW)) * 0.45);
            try {
                pill.getAnimations().forEach(function (anim) { anim.cancel(); });
                if (is2D) {
                    const sameRow = Math.abs(prevY - targetY) <= 4;
                    pill.animate(
                        sameRow
                            ? [
                                { transform: 'translate(' + prev.x + 'px, ' + prevY + 'px)', width: prev.w + 'px', height: (prev.h || targetH) + 'px' },
                                { transform: 'translate(' + stretchX + 'px, ' + targetY + 'px)', width: stretchW + 'px', height: targetH + 'px', offset: 0.45 },
                                { transform: 'translate(' + targetX + 'px, ' + targetY + 'px)', width: targetW + 'px', height: targetH + 'px' }
                            ]
                            : [
                                { transform: 'translate(' + prev.x + 'px, ' + prevY + 'px)', width: prev.w + 'px', height: (prev.h || targetH) + 'px' },
                                { transform: 'translate(' + targetX + 'px, ' + targetY + 'px)', width: targetW + 'px', height: targetH + 'px' }
                            ],
                        { duration: 280, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' }
                    );
                } else {
                    pill.animate(
                        [
                            { transform: 'translateX(' + prev.x + 'px)', width: prev.w + 'px' },
                            { transform: 'translateX(' + stretchX + 'px)', width: stretchW + 'px', offset: 0.45 },
                            { transform: 'translateX(' + targetX + 'px)', width: targetW + 'px' }
                        ],
                        { duration: 280, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' }
                    );
                }
            } catch (_) {}
        }

        if (is2D) {
            pill.style.transform = 'translate(' + targetX + 'px, ' + targetY + 'px)';
            pill.style.width = targetW + 'px';
            pill.style.height = targetH + 'px';
        } else {
            pill.style.transform = 'translateX(' + targetX + 'px)';
            pill.style.width = targetW + 'px';
        }

        if (storageKey) {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify({ x: targetX, y: targetY, w: targetW, h: targetH }));
            } catch (_) {}
        }
    }

    function updateNavWormPill(instant) {
        const capsule = document.querySelector('#studentNavbar .st-nav-capsule');
        const pill = document.getElementById('stNavWormPill');
        if (!capsule || !pill) return;
        const activeLink = capsule.querySelector('.st-nav-link.is-active');
        positionWormPill(capsule, pill, activeLink, PILL_STORAGE_KEYS.nav, instant);
    }

    function updateMobWormPill(instant) {
        const mobNav = document.getElementById('studentMobileNav');
        const pill = document.getElementById('stMobWormPill');
        if (!mobNav || !pill) return;
        const activeItem = mobNav.querySelector('.st-mob-link.is-active');
        positionWormPill(mobNav, pill, activeItem, PILL_STORAGE_KEYS.mob, instant);
    }

    function getWormTabStorageKey(tabBar, idx) {
        const explicit = tabBar.getAttribute('data-worm-key');
        if (explicit) return 'st:wormTab:' + explicit;
        return 'st:wormTab:' + window.location.pathname + ':' + idx;
    }

    function updateWormTabBar(tabBar, idx, instant) {
        if (!tabBar) return;
        const pill = tabBar.querySelector('.st-worm-tab-pill');
        if (!pill) return;
        const activeBtn = tabBar.querySelector('.st-worm-tab-btn.is-active');
        positionWormPill(tabBar, pill, activeBtn, getWormTabStorageKey(tabBar, idx), instant);
    }

    let wormResizeObserver = null;
    function observeWormContainer(el) {
        if (!el || typeof ResizeObserver !== 'function') return;
        if (!wormResizeObserver) {
            wormResizeObserver = new ResizeObserver(function () {
                updateNavWormPill(true);
                updateMobWormPill(true);
                document.querySelectorAll('[data-st-worm-tabs]').forEach(function (bar, i) {
                    updateWormTabBar(bar, i, true);
                });
            });
        }
        if (el.dataset.stWormObserved !== '1') {
            el.dataset.stWormObserved = '1';
            wormResizeObserver.observe(el);
        }
    }

    function initWormTabBars(scopeRoot) {
        const rootNode = scopeRoot && scopeRoot.querySelectorAll ? scopeRoot : document;
        const navCapsule = document.querySelector('#studentNavbar .st-nav-capsule');
        const mobNav = document.getElementById('studentMobileNav');
        observeWormContainer(navCapsule);
        observeWormContainer(mobNav);

        rootNode.querySelectorAll('[data-st-worm-tabs]').forEach(function (bar, idx) {
            observeWormContainer(bar);
            if (!bar.querySelector('.st-worm-tab-pill')) {
                const pillEl = document.createElement('div');
                pillEl.className = 'st-worm-tab-pill';
                pillEl.setAttribute('aria-hidden', 'true');
                bar.insertBefore(pillEl, bar.firstChild);
            }
            if (bar.dataset.stWormBound !== '1') {
                bar.dataset.stWormBound = '1';
                bar.addEventListener('click', function (ev) {
                    const btn = ev.target.closest('.st-worm-tab-btn');
                    if (!btn || !bar.contains(btn)) return;
                    if (btn.tagName === 'BUTTON' || btn.hasAttribute('data-worm-client-tab')) {
                        bar.querySelectorAll('.st-worm-tab-btn').forEach(function (item) {
                            const on = item === btn;
                            item.classList.toggle('is-active', on);
                            if (item.hasAttribute('aria-selected')) {
                                item.setAttribute('aria-selected', on ? 'true' : 'false');
                            }
                        });
                        updateWormTabBar(bar, idx, false);
                        bar.dispatchEvent(new CustomEvent('st:worm-tab-change', {
                            bubbles: true,
                            detail: {
                                button: btn,
                                value: btn.getAttribute('data-worm-value') || btn.textContent.trim()
                            }
                        }));
                    }
                });
            }
            updateWormTabBar(bar, idx, false);
        });
    }

    let lastThemeWaveOrigin = null;
    function triggerStudentThemeWave(originEl, nextTheme) {
        if (isConstrainedMotion() || typeof Element.prototype.animate !== 'function') return;
        let cx = window.innerWidth / 2;
        let cy = window.innerHeight / 2;
        if (originEl && typeof originEl.getBoundingClientRect === 'function') {
            const rect = originEl.getBoundingClientRect();
            if (rect.width > 0 || rect.height > 0) {
                cx = rect.left + rect.width / 2;
                cy = rect.top + rect.height / 2;
            }
        }
        const endRadius = Math.hypot(
            Math.max(cx, window.innerWidth - cx),
            Math.max(cy, window.innerHeight - cy)
        );
        const wave = document.createElement('div');
        wave.className = 'st-theme-wave';
        wave.setAttribute('aria-hidden', 'true');
        wave.style.background = nextTheme === 'dark'
            ? 'rgba(15, 17, 23, 0.24)'
            : 'rgba(248, 249, 251, 0.30)';
        document.body.appendChild(wave);
        try {
            const anim = wave.animate(
                [
                    { clipPath: 'circle(0px at ' + cx + 'px ' + cy + 'px)', opacity: 0.95 },
                    { clipPath: 'circle(' + endRadius + 'px at ' + cx + 'px ' + cy + 'px)', opacity: 0 }
                ],
                { duration: 420, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
            );
            anim.onfinish = function () { wave.remove(); };
            anim.oncancel = function () { wave.remove(); };
        } catch (_) {
            wave.remove();
        }
    }

    function syncSheetThemeButtonUi() {
        const isDark = root.classList.contains('dark');
        const btn = document.getElementById('stSheetThemeBtn');
        if (!btn) return;
        const label = btn.querySelector('[data-st-sheet-theme-label]');
        const icon = btn.querySelector('[data-st-sheet-theme-icon]');
        if (label) {
            label.textContent = isDark ? 'Giao diện: Tối' : 'Giao diện: Sáng';
        }
        if (icon) {
            icon.textContent = isDark ? 'dark_mode' : 'light_mode';
        }
        btn.setAttribute('aria-pressed', String(isDark));
    }

    function applyStudentTheme(nextTheme, originEl) {
        if (nextTheme !== 'light' && nextTheme !== 'dark') return;
        lastThemeWaveOrigin = originEl || null;
        root.classList.add('st-theme-switching');
        root.dataset.themePreference = nextTheme;
        root.classList.toggle('dark', nextTheme === 'dark');
        root.style.colorScheme = nextTheme;
        try {
            localStorage.setItem('student-theme', nextTheme);
            localStorage.setItem('st-theme', nextTheme);
        } catch (_) {}
        syncThemeButtonUi();
        syncSheetThemeButtonUi();
        document.dispatchEvent(new CustomEvent('student:themechange', {
            detail: { theme: nextTheme }
        }));
        window.requestAnimationFrame(function () {
            root.classList.remove('st-theme-switching');
        });
    }

    function closeAllDropdowns(exceptEl) {
        document.querySelectorAll('[data-st-dropdown]').forEach(function (dd) {
            if (exceptEl && dd === exceptEl) return;
            dd.removeAttribute('data-dropdown-open');
            const trigger = dd.querySelector('[data-st-dropdown-trigger]');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
    }

    function syncBodyScrollLock() {
        const wsOpen = !!document.querySelector('#stWorkspaceSheet.is-open');
        const moreOpen = !!document.querySelector('#stStudentMoreSheet.is-open');
        document.body.style.overflow = (wsOpen || moreOpen) ? 'hidden' : '';
    }

    function setMobileSheetOpen(open) {
        const sheet = document.getElementById('stWorkspaceSheet');
        const backdrop = document.getElementById('stWorkspaceBackdrop');
        const trigger = document.getElementById('stWorkspaceMobileBtn');
        if (!sheet || !backdrop) return;

        if (open) setMoreSheetOpen(false);
        sheet.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        sheet.setAttribute('aria-hidden', open ? 'false' : 'true');
        if (trigger) {
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        syncBodyScrollLock();

        if (open) {
            const focusTarget = sheet.querySelector('.st-ws-card.is-current, .st-ws-card, #stWorkspaceSheetClose');
            if (focusTarget && typeof focusTarget.focus === 'function') {
                setTimeout(function () { focusTarget.focus(); }, 40);
            }
        }
    }

    function setMoreSheetOpen(open) {
        const sheet = document.getElementById('stStudentMoreSheet');
        const backdrop = document.getElementById('stMoreBackdrop');
        const trigger = document.getElementById('stMoreSheetBtn');
        if (!sheet || !backdrop) return;

        if (open) {
            const wsSheet = document.getElementById('stWorkspaceSheet');
            const wsBackdrop = document.getElementById('stWorkspaceBackdrop');
            const wsBtn = document.getElementById('stWorkspaceMobileBtn');
            if (wsSheet) {
                wsSheet.classList.remove('is-open');
                wsSheet.setAttribute('aria-hidden', 'true');
            }
            if (wsBackdrop) wsBackdrop.classList.remove('is-open');
            if (wsBtn) wsBtn.setAttribute('aria-expanded', 'false');
            syncSheetThemeButtonUi();
        }

        sheet.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        sheet.setAttribute('aria-hidden', open ? 'false' : 'true');
        if (trigger) {
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        syncBodyScrollLock();

        if (open) {
            const focusTarget = sheet.querySelector('#stMoreSheetClose, .st-sheet-tile');
            if (focusTarget && typeof focusTarget.focus === 'function') {
                setTimeout(function () { focusTarget.focus(); }, 40);
            }
        }
    }

    function syncThemeButtonUi() {
        const isDark = root.classList.contains('dark');
        const toggle = document.getElementById('themeToggle');
        if (!toggle) return;
        toggle.setAttribute('aria-pressed', String(isDark));
        toggle.setAttribute(
            'aria-label',
            isDark ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối'
        );
        const sunIcon = toggle.querySelector('.sun-icon');
        const moonIcon = toggle.querySelector('.moon-icon');
        if (sunIcon && moonIcon) {
            sunIcon.classList.toggle('hidden', isDark);
            moonIcon.classList.toggle('hidden', !isDark);
        }
    }

    function bindDynamicThemeToggle() {
        const toggle = document.getElementById('themeToggle');
        syncSheetThemeButtonUi();
        if (!toggle || toggle.dataset.stThemeSpaBound === '1') return;
        toggle.dataset.stThemeSpaBound = '1';
        syncThemeButtonUi();
        toggle.addEventListener('click', function () {
            const nextTheme = root.classList.contains('dark') ? 'light' : 'dark';
            applyStudentTheme(nextTheme, toggle);
        });
    }

    function ensureSkipLinkTarget() {
        const mainEl = document.querySelector('main');
        if (mainEl) {
            if (!mainEl.id) mainEl.id = 'mainContent';
            if (!mainEl.hasAttribute('tabindex')) mainEl.setAttribute('tabindex', '-1');
            const skipLink = document.querySelector('.st-skip-link');
            if (skipLink) {
                skipLink.setAttribute('href', '#' + mainEl.id);
            }
        }
    }

    function ensureContentHost() {
        let host = document.getElementById('stStudentContent');
        if (host) return host;

        const nav = document.getElementById('studentNavbar');
        const mobileNav = document.getElementById('studentMobileNav');
        const sheet = document.getElementById('stWorkspaceSheet');
        const backdrop = document.getElementById('stWorkspaceBackdrop');
        const moreBackdrop = document.getElementById('stMoreBackdrop');
        const moreSheet = document.getElementById('stStudentMoreSheet');
        const skipLink = document.querySelector('.st-skip-link');
        const bar = getProgressBar();

        // Preserve any page wrapper like dashboard.php's .min-h-screen by normalizing shell layout once on SPA swap
        const navParent = nav ? nav.parentElement : null;
        if (navParent && navParent !== document.body) {
            const innerNodes = Array.from(navParent.childNodes);
            const frag = document.createDocumentFragment();
            innerNodes.forEach(function (node) {
                frag.appendChild(node);
            });
            document.body.insertBefore(frag, navParent);
            navParent.remove();
        }

        // Move persistent chrome to canonical top/bottom slots cleanly
        if (bar && bar.parentElement === document.body) {
            document.body.insertBefore(bar, document.body.firstChild);
        }
        if (skipLink && nav && skipLink.nextElementSibling !== nav) {
            document.body.insertBefore(skipLink, nav);
        }

        host = document.createElement('div');
        host.id = 'stStudentContent';
        host.className = 'st-student-content-shell flex-1 flex flex-col w-full';

        const shellIds = new Set([
            'st-header-progressbar',
            'studentNavbar',
            'studentMobileNav',
            'stWorkspaceBackdrop',
            'stWorkspaceSheet',
            'stMoreBackdrop',
            'stStudentMoreSheet',
            'stStudentContent'
        ]);

        const bodyNodes = Array.from(document.body.childNodes);
        bodyNodes.forEach(function (node) {
            if (node === skipLink) return;
            if (node.nodeType === 1 && shellIds.has(node.id)) return;
            host.appendChild(node);
        });

        if (nav && nav.parentElement === document.body) {
            nav.insertAdjacentElement('afterend', host);
        } else {
            document.body.appendChild(host);
        }

        if (mobileNav) document.body.appendChild(mobileNav);
        if (backdrop) document.body.appendChild(backdrop);
        if (sheet) document.body.appendChild(sheet);
        if (moreBackdrop) document.body.appendChild(moreBackdrop);
        if (moreSheet) document.body.appendChild(moreSheet);

        return host;
    }

    function normalizeScriptKey(rawUrl) {
        try {
            const u = new URL(rawUrl, window.location.href);
            return u.origin + u.pathname;
        } catch (_) {
            return String(rawUrl || '');
        }
    }

    const loadedScripts = new Set(
        Array.from(document.scripts)
            .map(function (s) { return s.getAttribute('src'); })
            .filter(Boolean)
            .map(normalizeScriptKey)
    );

    async function executeScripts(container) {
        if (!container) return;
        const scripts = Array.from(container.querySelectorAll('script'));

        for (const oldScript of scripts) {
            const type = (oldScript.getAttribute('type') || '').toLowerCase();
            if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
                continue;
            }

            const rawSrc = oldScript.getAttribute('src');
            if (rawSrc) {
                const absKey = normalizeScriptKey(rawSrc);
                if (!loadedScripts.has(absKey)) {
                    loadedScripts.add(absKey);
                    await new Promise(function (resolve) {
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
                oldScript.remove();
            } else {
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
                        .map(function (fn) { return "try{if(typeof " + fn + "==='function')window['" + fn + "']=" + fn + ";}catch(_stE){}"; })
                        .join('');
                    newScript.textContent = '(function(){\n' + code + '\n' + exportCode + '\n})();';
                }
                document.body.appendChild(newScript);
                newScript.remove();
                oldScript.remove();
            }
        }
    }

    function extractBodyContentNodes(doc) {
        morphShellChrome(doc);

        // Strip all shell chrome anywhere inside fetched doc.body (even if nested inside .min-h-screen)
        doc.body.querySelectorAll(
            '.st-skip-link, #st-header-progressbar, #studentNavbar, #studentMobileNav, #stWorkspaceBackdrop, #stWorkspaceSheet, #stMoreBackdrop, #stStudentMoreSheet'
        ).forEach(function (chromeEl) {
            chromeEl.remove();
        });

        const frag = document.createDocumentFragment();
        Array.from(doc.body.childNodes).forEach(function (node) {
            frag.appendChild(document.importNode(node, true));
        });
        return frag;
    }

    function morphShellChrome(doc) {
        const curNav = document.getElementById('studentNavbar');
        const newNav = doc.getElementById('studentNavbar');
        if (curNav && newNav) {
            for (const attr of Array.from(curNav.attributes)) {
                if (attr.name === 'id') continue;
                if (!newNav.hasAttribute(attr.name)) {
                    curNav.removeAttribute(attr.name);
                }
            }
            for (const attr of Array.from(newNav.attributes)) {
                if (attr.name === 'id') continue;
                curNav.setAttribute(attr.name, attr.value);
            }
            curNav.innerHTML = newNav.innerHTML;
            curNav.classList.toggle('is-scrolled', window.scrollY > 12);
        }

        ['studentMobileNav', 'stWorkspaceBackdrop', 'stWorkspaceSheet', 'stMoreBackdrop', 'stStudentMoreSheet'].forEach(function (id) {
            const curEl = document.getElementById(id);
            const newEl = doc.getElementById(id);
            if (curEl && newEl) {
                curEl.className = newEl.className;
                const nextMode = newEl.getAttribute('data-nav-mode');
                if (nextMode !== null) {
                    curEl.setAttribute('data-nav-mode', nextMode);
                } else {
                    curEl.removeAttribute('data-nav-mode');
                }
                curEl.innerHTML = newEl.innerHTML;
            }
        });

        bindDynamicThemeToggle();
        const navCapsule = document.querySelector('#studentNavbar .st-nav-capsule');
        const mobNav = document.getElementById('studentMobileNav');
        observeWormContainer(navCapsule);
        observeWormContainer(mobNav);
        window.requestAnimationFrame(function () {
            updateNavWormPill(false);
            updateMobWormPill(false);
        });
    }

    async function syncHeadAssets(doc) {
        const existingHrefs = new Set(
            Array.from(document.querySelectorAll('head link[rel="stylesheet"]'))
                .map(function (el) { return normalizeScriptKey(el.getAttribute('href') || ''); })
        );
        doc.querySelectorAll('head link[rel="stylesheet"]').forEach(function (tag) {
            const key = normalizeScriptKey(tag.getAttribute('href') || '');
            if (key && !existingHrefs.has(key)) {
                existingHrefs.add(key);
                document.head.appendChild(document.importNode(tag, true));
            }
        });

        const existingInlineStyles = new Set(
            Array.from(document.querySelectorAll('head style')).map(function (s) { return (s.textContent || '').trim(); })
        );
        doc.querySelectorAll('head style').forEach(function (tag) {
            const css = (tag.textContent || '').trim();
            if (css && !existingInlineStyles.has(css)) {
                existingInlineStyles.add(css);
                document.head.appendChild(document.importNode(tag, true));
            }
        });

        const headScripts = Array.from(doc.querySelectorAll('head script[src]'));
        for (const oldScript of headScripts) {
            const type = (oldScript.getAttribute('type') || '').toLowerCase();
            if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
                continue;
            }
            const rawSrc = oldScript.getAttribute('src');
            if (!rawSrc) continue;
            const absKey = normalizeScriptKey(rawSrc);
            if (!loadedScripts.has(absKey)) {
                loadedScripts.add(absKey);
                await new Promise(function (resolve) {
                    const newScript = document.createElement('script');
                    for (const attr of oldScript.attributes) {
                        newScript.setAttribute(attr.name, attr.value);
                    }
                    newScript.async = false;
                    newScript.addEventListener('load', resolve, { once: true });
                    newScript.addEventListener('error', resolve, { once: true });
                    document.head.appendChild(newScript);
                });
            }
        }
    }

    async function stStudentSpaNavigate(url, options) {
        const opts = options || {};
        const pushState = opts.pushState !== false;
        const hashIndex = url.indexOf('#');
        const hashFragment = hashIndex >= 0 ? url.slice(hashIndex) : '';

        if (activeAbortController) {
            activeAbortController.abort();
        }
        activeAbortController = new AbortController();

        closeAllDropdowns();
        setMobileSheetOpen(false);
        startProgress();

        const nav = document.getElementById('studentNavbar');
        if (nav) nav.classList.add('is-switching');

        const host = ensureContentHost();
        host.classList.add('is-transitioning');

        try {
            const response = await fetch(url, {
                signal: activeAbortController.signal,
                headers: {
                    'X-Requested-With': 'SmartThesis-SPA',
                    'X-SPA-Request': 'true'
                },
                cache: 'no-store'
            });

            if (response.redirected && (
                response.url.includes('login.php') ||
                response.url.includes('logout.php') ||
                response.url.includes('enterprise_login.php')
            )) {
                window.location.assign(response.url);
                return;
            }

            if (!response.ok) {
                window.location.assign(url);
                return;
            }

            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newNav = doc.getElementById('studentNavbar');

            if (!newNav) {
                window.location.assign(url);
                return;
            }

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

            if (pushState) {
                const finalUrl = response.url && response.url.startsWith(window.location.origin)
                    ? (response.url + (hashFragment && !response.url.includes('#') ? hashFragment : ''))
                    : url;
                window.history.pushState({ stStudentSpa: true, url: finalUrl }, '', finalUrl);
            }

            await syncHeadAssets(doc);

            if (doc.body && doc.body.className) {
                document.body.className = doc.body.className;
            }

            const contentFrag = extractBodyContentNodes(doc);
            host.innerHTML = '';
            host.appendChild(contentFrag);
            ensureSkipLinkTarget();

            if (hashFragment && hashFragment.length > 1) {
                const targetAnchor = document.getElementById(hashFragment.slice(1));
                if (targetAnchor) {
                    targetAnchor.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else {
                    window.scrollTo({ top: 0, behavior: 'instant' });
                }
            } else {
                window.scrollTo({ top: 0, behavior: 'instant' });
            }

            const pageReadyCallbacks = [];
            const origDocAdd = document.addEventListener.bind(document);
            const origWinAdd = window.addEventListener.bind(window);
            document.addEventListener = function (type, listener, opt) {
                if ((type === 'DOMContentLoaded' || type === 'load') && (typeof listener === 'function' || (listener && typeof listener.handleEvent === 'function'))) {
                    pageReadyCallbacks.push(listener);
                    return;
                }
                return origDocAdd(type, listener, opt);
            };
            window.addEventListener = function (type, listener, opt) {
                if ((type === 'DOMContentLoaded' || type === 'load') && (typeof listener === 'function' || (listener && typeof listener.handleEvent === 'function'))) {
                    pageReadyCallbacks.push(listener);
                    return;
                }
                return origWinAdd(type, listener, opt);
            };

            try {
                await executeScripts(host);
            } finally {
                document.addEventListener = origDocAdd;
                window.addEventListener = origWinAdd;
            }

            host.classList.remove('is-transitioning');
            if (nav) nav.classList.remove('is-switching');
            finishProgress();

            for (const cb of pageReadyCallbacks) {
                try {
                    const ev = new Event('DOMContentLoaded');
                    if (typeof cb === 'function') {
                        cb.call(document, ev);
                    } else if (cb && typeof cb.handleEvent === 'function') {
                        cb.handleEvent(ev);
                    }
                } catch (cbErr) {
                    console.error('[Student Header SPA] page init error:', cbErr);
                }
            }
            window.dispatchEvent(new Event('load'));
            document.dispatchEvent(new CustomEvent('smartthesis:student-page-loaded', { detail: { url } }));
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            console.error('[Student Header SPA] fallback redirect:', err);
            finishProgress();
            window.location.assign(url);
        }
    }

    function computeTargetUrlForWorkspace(ws) {
        const u = new URL(window.location.href);
        const path = u.pathname;
        const page = path.substring(path.lastIndexOf('/') + 1);
        const track = (ws && ws.track_type) ? String(ws.track_type) : '';
        const isCourse = track === 'course_project';
        const isIntern = track === 'internship' || track === 'b2b';
        const isCompleted = ws && (ws.status === 'completed' || ws.grading_status === 'finalized');

        // Clear stale explicit workspace query params that would override the newly switched session
        u.searchParams.delete('reg_id');
        u.searchParams.delete('section_id');
        u.searchParams.delete('ws_key');

        if (isCourse) {
            if (page === 'course-projects.php' && ws.section_id) {
                u.searchParams.set('section_id', String(ws.section_id));
                return u.toString();
            }
            if ([
                'logbook.php',
                'internship-letter.php',
                'internship-final-submission.php',
                'change_company.php',
                'review-company.php',
                'completion-certificate.php',
                'defense-schedule.php',
                'topics.php',
                'final-submission.php'
            ].includes(page)) {
                const target = new URL('course-projects.php', u);
                if (ws.section_id) target.searchParams.set('section_id', String(ws.section_id));
                return target.toString();
            }
            return u.toString();
        }

        // Switching to KLTN / TTTN / B2B
        if (page === 'course-projects.php') {
            return new URL('dashboard.php', u).toString();
        }
        if (isIntern) {
            if (page === 'submissions.php') return new URL('logbook.php', u).toString();
            if (page === 'final-submission.php') return new URL('internship-final-submission.php', u).toString();
        } else {
            if (['logbook.php', 'internship-letter.php', 'change_company.php', 'review-company.php'].includes(page)) {
                return new URL('my-registration.php', u).toString();
            }
            if (page === 'internship-final-submission.php') {
                return new URL('final-submission.php', u).toString();
            }
        }
        if (!isCompleted && page === 'completion-certificate.php') {
            return new URL('dashboard.php', u).toString();
        }
        return u.toString();
    }

    async function stSwitchStudentWorkspace(options) {
        if (switchingLock) return false;
        const opts = options || {};
        const btn = opts.button || null;
        const wsKey = (opts.workspaceKey || '').trim();
        const regId = parseInt(opts.registrationId || '0', 10) || 0;
        const sectionId = parseInt(opts.sectionId || '0', 10) || 0;

        if (!wsKey && regId <= 0 && sectionId <= 0) {
            return false;
        }

        switchingLock = true;
        const nav = document.getElementById('studentNavbar');
        const switchUrl = nav ? (nav.getAttribute('data-switch-url') || '../api/student/workspace_switch.php') : '../api/student/workspace_switch.php';

        if (nav) nav.classList.add('is-switching');
        if (btn) {
            btn.classList.add('is-loading');
            btn.setAttribute('aria-busy', 'true');
            const spinnerSlot = btn.querySelector('.st-ws-action-slot');
            if (spinnerSlot) {
                spinnerSlot.innerHTML = '<span class="material-symbols-outlined text-[16px] animate-spin" aria-hidden="true">progress_activity</span>';
            }
        }
        startProgress();

        const body = new URLSearchParams();
        body.append('csrf_token', getCsrfToken());
        if (wsKey) body.append('workspace_key', wsKey);
        if (regId > 0) body.append('registration_id', String(regId));
        if (sectionId > 0) body.append('section_id', String(sectionId));

        try {
            const res = await fetch(switchUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const data = await res.json();
            if (!res.ok || !data || !data.success) {
                throw new Error((data && data.message) ? data.message : 'Switch failed');
            }

            const targetUrl = computeTargetUrlForWorkspace(data.workspace);
            await stStudentSpaNavigate(targetUrl, {
                pushState: targetUrl !== window.location.href
            });
            return true;
        } catch (err) {
            console.error('[Workspace Switch Error]', err);
            finishProgress();
            if (nav) nav.classList.remove('is-switching');
            if (btn) {
                btn.classList.remove('is-loading');
                btn.removeAttribute('aria-busy');
            }
            return false;
        } finally {
            switchingLock = false;
        }
    }

    window.stSwitchStudentWorkspace = stSwitchStudentWorkspace;
    window.stStudentSpaNavigate = stStudentSpaNavigate;

    // Global Event Delegation inside Student Shell (survives navbar swaps cleanly)
    document.addEventListener('click', function (e) {
        // 0. Capture wave origin when initial-load #themeToggle (bound by student-theme.js) is clicked
        const rawThemeBtn = e.target.closest('#themeToggle');
        if (rawThemeBtn && rawThemeBtn.dataset.stThemeSpaBound !== '1') {
            lastThemeWaveOrigin = rawThemeBtn;
        }

        // 0b. Mobile "More" Sheet open / close / workspace switch / theme flip
        if (e.target.closest('#stMoreSheetBtn')) {
            e.preventDefault();
            closeAllDropdowns();
            setMoreSheetOpen(true);
            return;
        }

        if (e.target.closest('#stMoreSheetClose') || e.target.id === 'stMoreBackdrop') {
            e.preventDefault();
            setMoreSheetOpen(false);
            return;
        }

        if (e.target.closest('#stMoreSwitchWsBtn')) {
            e.preventDefault();
            setMoreSheetOpen(false);
            setMobileSheetOpen(true);
            return;
        }

        const sheetThemeBtn = e.target.closest('#stSheetThemeBtn');
        if (sheetThemeBtn) {
            e.preventDefault();
            const nextTheme = root.classList.contains('dark') ? 'light' : 'dark';
            applyStudentTheme(nextTheme, sheetThemeBtn);
            return;
        }

        // 1. Mobile Workspace Sheet open / close
        const mobOpenBtn = e.target.closest('#stWorkspaceMobileBtn');
        if (mobOpenBtn) {
            e.preventDefault();
            closeAllDropdowns();
            setMobileSheetOpen(true);
            return;
        }

        if (e.target.closest('#stWorkspaceSheetClose') || e.target.id === 'stWorkspaceBackdrop') {
            e.preventDefault();
            setMobileSheetOpen(false);
            return;
        }

        // 2. Desktop / Mobile Workspace Option Button
        const wsBtn = e.target.closest('.st-ws-switch-btn');
        if (wsBtn) {
            e.preventDefault();
            if (wsBtn.classList.contains('is-current')) {
                closeAllDropdowns();
                setMobileSheetOpen(false);
                setMoreSheetOpen(false);
                return;
            }
            stSwitchStudentWorkspace({
                button: wsBtn,
                workspaceKey: wsBtn.getAttribute('data-ws-key') || '',
                registrationId: wsBtn.getAttribute('data-reg-id') || '0',
                sectionId: wsBtn.getAttribute('data-section-id') || '0'
            });
            return;
        }

        // 3. Click-to-Toggle Dropdown Triggers (for touch devices & explicit clicks)
        const ddTrigger = e.target.closest('[data-st-dropdown-trigger]');
        if (ddTrigger) {
            const parentDd = ddTrigger.closest('[data-st-dropdown]');
            if (parentDd) {
                e.preventDefault();
                const isOpen = parentDd.getAttribute('data-dropdown-open') === 'true';
                closeAllDropdowns(isOpen ? null : parentDd);
                if (!isOpen) {
                    parentDd.setAttribute('data-dropdown-open', 'true');
                    ddTrigger.setAttribute('aria-expanded', 'true');
                    if (parentDd.getAttribute('data-st-dropdown') === 'notifications' && !isConstrainedMotion()) {
                        ddTrigger.classList.remove('is-bell-ringing');
                        void ddTrigger.offsetWidth;
                        ddTrigger.classList.add('is-bell-ringing');
                    }
                }
                return;
            }
        }

        // Close open dropdowns when clicking outside
        if (!e.target.closest('[data-st-dropdown]')) {
            closeAllDropdowns();
        }

        // 4. Smooth Zero-Jank SPA Navigation on internal Student links inside Header/MobileNav/Sheets
        const link = e.target.closest('#studentNavbar a[href], #studentMobileNav a[href], #stWorkspaceSheet a[href], #stStudentMoreSheet a[href]');
        if (!link) return;

        const rawHref = link.getAttribute('href') || '';
        if (
            !rawHref ||
            link.origin !== window.location.origin ||
            (link.target && link.target !== '_self') ||
            e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0 ||
            link.hasAttribute('download') ||
            link.hasAttribute('data-no-spa') ||
            rawHref.startsWith('#') ||
            rawHref.startsWith('javascript:') ||
            link.pathname.endsWith('/logout.php') ||
            link.pathname.endsWith('/e-profile-print.php') ||
            link.pathname.endsWith('/copyright-certificate.php') ||
            link.pathname.endsWith('/completion-certificate.php') ||
            /\.(pdf|docx?|xlsx?|csv|zip|rar|png|jpe?g|gif|svg)$/i.test(link.pathname)
        ) {
            closeAllDropdowns();
            setMobileSheetOpen(false);
            setMoreSheetOpen(false);
            return;
        }

        if (link.pathname === window.location.pathname && link.search === window.location.search) {
            if (link.hash && link.hash.length > 1) {
                const anchor = document.getElementById(link.hash.slice(1));
                if (anchor) {
                    e.preventDefault();
                    closeAllDropdowns();
                    setMobileSheetOpen(false);
                    setMoreSheetOpen(false);
                    anchor.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }
            }
            e.preventDefault();
            closeAllDropdowns();
            setMobileSheetOpen(false);
            setMoreSheetOpen(false);
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        e.preventDefault();
        setMoreSheetOpen(false);
        stStudentSpaNavigate(link.href, { pushState: true });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllDropdowns();
            setMobileSheetOpen(false);
            setMoreSheetOpen(false);
        }
    });

    window.addEventListener('popstate', function () {
        if (document.getElementById('studentNavbar')) {
            setMobileSheetOpen(false);
            setMoreSheetOpen(false);
            stStudentSpaNavigate(window.location.href, { pushState: false });
        }
    });

    document.addEventListener('student:themechange', function (e) {
        const nextTheme = (e && e.detail && e.detail.theme) ? e.detail.theme : (root.classList.contains('dark') ? 'dark' : 'light');
        triggerStudentThemeWave(lastThemeWaveOrigin, nextTheme);
        lastThemeWaveOrigin = null;
        syncSheetThemeButtonUi();
        window.requestAnimationFrame(function () {
            updateNavWormPill(true);
            updateMobWormPill(true);
            document.querySelectorAll('[data-st-worm-tabs]').forEach(function (bar, idx) {
                updateWormTabBar(bar, idx, true);
            });
        });
    });

    document.addEventListener('smartthesis:student-page-loaded', function () {
        setMobileSheetOpen(false);
        setMoreSheetOpen(false);
        initWormTabBars(document);
        window.requestAnimationFrame(function () {
            updateNavWormPill(true);
            updateMobWormPill(true);
        });
    });

    let navScrollRaf = 0;
    function syncNavbarScrolled() {
        const nav = document.getElementById('studentNavbar');
        if (nav) {
            nav.classList.toggle('is-scrolled', window.scrollY > 12);
        }
    }

    window.addEventListener('scroll', function () {
        if (navScrollRaf) return;
        navScrollRaf = window.requestAnimationFrame(function () {
            navScrollRaf = 0;
            syncNavbarScrolled();
        });
    }, { passive: true });

    function initStudentShellEnhancements() {
        syncNavbarScrolled();
        syncSheetThemeButtonUi();
        initWormTabBars(document);
        updateNavWormPill(false);
        updateMobWormPill(false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initStudentShellEnhancements, { once: true });
    } else {
        initStudentShellEnhancements();
    }

    window.addEventListener('load', function () {
        updateNavWormPill(true);
        updateMobWormPill(true);
        initWormTabBars(document);
    }, { once: true });

    window.addEventListener('resize', function () {
        updateNavWormPill(true);
        updateMobWormPill(true);
        document.querySelectorAll('[data-st-worm-tabs]').forEach(function (bar, idx) {
            updateWormTabBar(bar, idx, true);
        });
    });

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(function () {
            updateNavWormPill(true);
            updateMobWormPill(true);
            document.querySelectorAll('[data-st-worm-tabs]').forEach(function (bar, idx) {
                updateWormTabBar(bar, idx, true);
            });
        });
    }

    window.stUpdateNavWormPill = updateNavWormPill;
    window.stUpdateMobWormPill = updateMobWormPill;
    window.stInitWormTabBars = initWormTabBars;
    window.stSetMoreSheetOpen = setMoreSheetOpen;

    if (!window.__stEpTabsDelegated) {
        window.__stEpTabsDelegated = true;
        function activateEpTab(rootEl, tabKey) {
            rootEl.setAttribute('data-ep-view', tabKey);
            rootEl.querySelectorAll('[data-ep-tab-btn]').forEach(function (b) {
                const on = b.getAttribute('data-ep-tab-btn') === tabKey;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-selected', on ? 'true' : 'false');
            });
        }
        document.addEventListener('click', function (e) {
            const tabBtn = e.target.closest('[data-ep-tab-btn]');
            if (!tabBtn) return;
            const epRoot = tabBtn.closest('.ep-portfolio');
            if (!epRoot) return;
            activateEpTab(epRoot, tabBtn.getAttribute('data-ep-tab-btn') || 'all');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            const tabBtn = e.target.closest('[data-ep-tab-btn]');
            if (!tabBtn) return;
            const epRoot = tabBtn.closest('.ep-portfolio');
            if (!epRoot) return;
            const btns = Array.from(epRoot.querySelectorAll('[data-ep-tab-btn]'));
            const idx = btns.indexOf(tabBtn);
            if (idx < 0 || btns.length < 2) return;
            e.preventDefault();
            const nextBtn = btns[(idx + (e.key === 'ArrowRight' ? 1 : -1) + btns.length) % btns.length];
            nextBtn.focus();
            activateEpTab(epRoot, nextBtn.getAttribute('data-ep-tab-btn') || 'all');
        });
    }
})();