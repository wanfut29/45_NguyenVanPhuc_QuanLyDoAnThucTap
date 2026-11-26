(() => {
    const root = document.documentElement;
    const themeKey = 'st-theme';
    const studentThemeKey = 'student-theme';

    // 1. Initialize Light/Dark Theme Synchronously Before Topbar & Content Paint
    function readSavedTheme() {
        try {
            const savedShared = localStorage.getItem(themeKey);
            const savedStudent = localStorage.getItem(studentThemeKey);
            const saved = (savedShared === 'dark' || savedShared === 'light')
                ? savedShared
                : ((savedStudent === 'dark' || savedStudent === 'light') ? savedStudent : null);
            if (saved) {
                if (savedShared !== saved) localStorage.setItem(themeKey, saved);
                if (savedStudent !== saved) localStorage.setItem(studentThemeKey, saved);
                return saved;
            }
        } catch {
            // Storage unavailable
        }
        return root.classList.contains('dark') ? 'dark' : 'light';
    }

    function syncThemeButtons() {
        const isDark = root.classList.contains('dark');
        const label = isDark ? 'Chuyển sang giao diện Sáng' : 'Chuyển sang giao diện Tối';
        for (const btn of document.querySelectorAll('#themeToggle, [data-st-theme-toggle]')) {
            btn.setAttribute('aria-pressed', String(isDark));
            btn.setAttribute('aria-label', label);
            btn.title = label;
            const icon = btn.querySelector('.material-symbols-outlined');
            if (icon) {
                icon.textContent = isDark ? 'light_mode' : 'dark_mode';
            }
        }
    }

    function applyTheme(theme, persist = false) {
        const isDark = theme === 'dark';
        root.classList.add('st-theme-switching');
        root.classList.toggle('dark', isDark);
        root.style.colorScheme = isDark ? 'dark' : 'light';
        if (persist) {
            const val = isDark ? 'dark' : 'light';
            try {
                localStorage.setItem(themeKey, val);
                localStorage.setItem(studentThemeKey, val);
            } catch {
                // Theme still toggles for the active session
            }
        }
        syncThemeButtons();
        window.requestAnimationFrame(() => {
            root.classList.remove('st-theme-switching');
        });
    }

    applyTheme(readSavedTheme(), false);

    const sidebar = document.getElementById('mainSidebar');
    const menu = document.getElementById('sidebarScrollArea');
    if (!sidebar || !menu) {
        document.addEventListener('DOMContentLoaded', syncThemeButtons);
        return;
    }

    const overlay = document.getElementById('sidebarOverlay');
    const close = sidebar.querySelector('[data-sidebar-close]');
    const mobile = matchMedia('(width < 1024px)');
    const key = `smart-thesis:sidebar-scroll:${sidebar.dataset.sidebarRole || 'default'}`;
    const densityKey = 'smart-thesis:sidebar-density';
    let trigger;

    try {
        root.classList.toggle('sidebar-compact', localStorage.getItem(densityKey) === 'compact');
    } catch {
        // Compact mode still works for the current page.
    }

    // 2. Floating Fixed Tooltip for Collapsed (sidebar-compact) Mode
    let tooltipEl = document.getElementById('stSidebarTooltip');
    if (!tooltipEl) {
        tooltipEl = document.createElement('div');
        tooltipEl.id = 'stSidebarTooltip';
        tooltipEl.setAttribute('role', 'tooltip');
        tooltipEl.setAttribute('aria-hidden', 'true');
        document.body.appendChild(tooltipEl);
    }

    function hideTooltip() {
        if (!tooltipEl) return;
        tooltipEl.classList.remove('is-visible');
        tooltipEl.setAttribute('aria-hidden', 'true');
    }

    function showTooltip(link) {
        if (!tooltipEl || mobile.matches || !root.classList.contains('sidebar-compact')) {
            hideTooltip();
            return;
        }
        const text = link.dataset.sbTooltip || link.getAttribute('title') || '';
        if (!text) {
            hideTooltip();
            return;
        }
        tooltipEl.textContent = text;
        const linkRect = link.getBoundingClientRect();
        const sidebarRect = sidebar.getBoundingClientRect();
        const centerY = Math.min(Math.max(linkRect.top + linkRect.height / 2, 24), window.innerHeight - 24);
        tooltipEl.style.top = `${Math.round(centerY)}px`;
        tooltipEl.style.left = `${Math.round(sidebarRect.right + 10)}px`;
        tooltipEl.classList.add('is-visible');
        tooltipEl.setAttribute('aria-hidden', 'false');
    }

    function updateDensity(button) {
        if (!button) return;
        const compact = root.classList.contains('sidebar-compact');
        const label = compact ? 'Mở rộng sidebar' : 'Thu gọn sidebar';
        button.setAttribute('aria-pressed', String(compact));
        button.setAttribute('aria-label', label);
        button.title = label;
        if (button.firstElementChild) {
            button.firstElementChild.textContent = compact ? 'left_panel_open' : 'left_panel_close';
        }
        if (!compact) hideTooltip();
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncThemeButtons();
        const button = document.querySelector('[data-sidebar-density]');
        if (button) updateDensity(button);
    });

    // 3. Hydrate Link Labels, Accessible Titles & Icons (supports grouped .st-sb-link & flat <a>)
    for (const link of sidebar.querySelectorAll('#sidebarScrollArea a[href], .sidebar-actions a[href]')) {
        const labelNode = link.querySelector('.st-sb-label') || link.lastElementChild;
        const labelText = labelNode ? labelNode.textContent.trim() : '';
        if (labelText) {
            if (!link.getAttribute('title')) link.title = labelText;
            link.dataset.sbTooltip = labelText;
        }
        link.querySelector('.material-symbols-outlined')?.setAttribute('aria-hidden', 'true');

        link.addEventListener('pointerenter', () => showTooltip(link));
        link.addEventListener('pointerleave', hideTooltip);
        link.addEventListener('focus', () => showTooltip(link));
        link.addEventListener('blur', hideTooltip);
    }

    const candidates = [...menu.querySelectorAll('a.sidebar-current')];
    const current = candidates.find(link => link.pathname === location.pathname) ?? candidates[0];
    for (const link of candidates) {
        const isCurrent = link === current;
        link.classList.toggle('sidebar-current', isCurrent);
        if (isCurrent) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    }

    function saveScroll() {
        try {
            sessionStorage.setItem(key, String(menu.scrollTop));
        } catch {
            // Navigation still works when session storage is unavailable.
        }
    }

    function restoreScroll() {
        let saved = null;
        try {
            saved = sessionStorage.getItem(key);
        } catch {
            // Fall back to the active destination on a fresh page.
        }
        if (saved !== null && Number.isFinite(Number(saved))) {
            menu.scrollTop = Number(saved);
        } else if (current) {
            const menuBounds = menu.getBoundingClientRect();
            const currentBounds = current.getBoundingClientRect();
            if (currentBounds.bottom > menuBounds.bottom || currentBounds.top < menuBounds.top) {
                menu.scrollTop += currentBounds.top - menuBounds.top - 24;
            }
        }
    }

    function setOpen(open) {
        root.classList.toggle('sidebar-drawer-open', open);
        sidebar.inert = mobile.matches && !open;
        trigger?.setAttribute('aria-expanded', String(open));
        if (open) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            close?.focus({ preventScroll: true });
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
        }
    }

    function dismiss() {
        setOpen(false);
        if (mobile.matches) trigger?.focus({ preventScroll: true });
    }

    document.addEventListener('click', event => {
        const themeBtn = event.target.closest('#themeToggle, [data-st-theme-toggle]');
        if (themeBtn) {
            const nextTheme = root.classList.contains('dark') ? 'light' : 'dark';
            applyTheme(nextTheme, true);
            return;
        }

        const density = event.target.closest('[data-sidebar-density]');
        if (density) {
            const compact = root.classList.toggle('sidebar-compact');
            updateDensity(density);
            try {
                localStorage.setItem(densityKey, compact ? 'compact' : 'expanded');
            } catch {
                // The control remains usable without persistence.
            }
            return;
        }

        const opener = event.target.closest('[data-sidebar-open]');
        if (opener && mobile.matches) {
            trigger = opener;
            setOpen(true);
        } else if (event.target === overlay || (close && close.contains(event.target))) {
            dismiss();
        }

        const searchToggle = event.target.closest('#mobileSearchToggle');
        const topbar = document.getElementById('sharedTopbar');
        const searchBox = document.getElementById('globalSearchBox');
        const searchInput = document.getElementById('globalSearchInput');
        if (searchToggle && topbar) {
            const isOpen = topbar.classList.toggle('mobile-search-open');
            searchToggle.setAttribute('aria-expanded', String(isOpen));
            if (isOpen && searchInput) {
                searchInput.focus();
            }
        } else if (topbar && topbar.classList.contains('mobile-search-open')) {
            if (searchBox && !searchBox.contains(event.target)) {
                topbar.classList.remove('mobile-search-open');
                document.getElementById('mobileSearchToggle')?.setAttribute('aria-expanded', 'false');
            }
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) {
            const topbar = document.getElementById('sharedTopbar');
            const searchInput = document.getElementById('globalSearchInput');
            if (topbar && window.innerWidth < 640) {
                topbar.classList.add('mobile-search-open');
                document.getElementById('mobileSearchToggle')?.setAttribute('aria-expanded', 'true');
                searchInput?.focus();
            }
        } else if (event.key === 'Escape') {
            const topbar = document.getElementById('sharedTopbar');
            if (topbar && topbar.classList.contains('mobile-search-open')) {
                topbar.classList.remove('mobile-search-open');
                document.getElementById('mobileSearchToggle')?.setAttribute('aria-expanded', 'false');
            }
        }
        if (!root.classList.contains('sidebar-drawer-open')) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            dismiss();
        } else if (event.key === 'Tab') {
            const items = sidebar.querySelectorAll('a[href], button:not([disabled])');
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        }
    });

    menu.addEventListener('scroll', hideTooltip, { passive: true });
    menu.addEventListener('click', event => {
        hideTooltip();
        if (event.target.closest('a[href]')) {
            saveScroll();
            if (mobile.matches) setOpen(false);
        }
    });
    window.addEventListener('pagehide', saveScroll);
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            setOpen(false);
            restoreScroll();
        }
    });
    mobile.addEventListener('change', () => {
        hideTooltip();
        setOpen(false);
    });

    window.toggleSidebar = function () {
        setOpen(!root.classList.contains('sidebar-drawer-open'));
    };

    window.closeSidebar = function () {
        dismiss();
    };

    setOpen(false);
    restoreScroll();
})();
