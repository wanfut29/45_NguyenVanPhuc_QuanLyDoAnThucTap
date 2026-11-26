(function () {
    'use strict';

    const root = document.documentElement;

    function applyTheme(theme) {
        const isDark = theme === 'dark';
        root.classList.add('st-theme-switching');
        root.classList.toggle('dark', isDark);
        root.style.colorScheme = isDark ? 'dark' : 'light';

        const toggle = document.getElementById('themeToggle');
        if (toggle) {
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

        document.dispatchEvent(new CustomEvent('student:themechange', {
            detail: { theme: isDark ? 'dark' : 'light' }
        }));
        window.requestAnimationFrame(function () {
            root.classList.remove('st-theme-switching');
        });
    }

    function savePreference(theme) {
        try {
            localStorage.setItem('student-theme', theme);
            localStorage.setItem('st-theme', theme);
        } catch (error) {
            console.warn('Student theme preference could not be saved.', error);
        }
    }

    function initialize() {
        const mainEl = document.querySelector('main');
        if (mainEl) {
            if (!mainEl.id) mainEl.id = 'mainContent';
            if (!mainEl.hasAttribute('tabindex')) mainEl.setAttribute('tabindex', '-1');
            const skipLink = document.querySelector('.st-skip-link');
            if (skipLink && mainEl.id !== 'mainContent') {
                skipLink.setAttribute('href', '#' + mainEl.id);
            }
        }

        const toggle = document.getElementById('themeToggle');
        if (toggle) {
            applyTheme(root.classList.contains('dark') ? 'dark' : 'light');
            toggle.addEventListener('click', function () {
                const theme = root.classList.contains('dark') ? 'light' : 'dark';
                root.dataset.themePreference = theme;
                savePreference(theme);
                applyTheme(theme);
            });
        }

        if (window.matchMedia) {
            const colorScheme = window.matchMedia('(prefers-color-scheme: dark)');
            const updateFromSystem = function (event) {
                if (!root.dataset.themePreference) {
                    applyTheme(event.matches ? 'dark' : 'light');
                }
            };
            if (colorScheme.addEventListener) {
                colorScheme.addEventListener('change', updateFromSystem);
            } else if (colorScheme.addListener) {
                colorScheme.addListener(updateFromSystem);
            }
        }

        const navbar = document.getElementById('studentNavbar');
        if (navbar) {
            let scheduled = false;
            const updateNavbar = function () {
                if (scheduled) return;
                scheduled = true;
                window.requestAnimationFrame(function () {
                    navbar.classList.toggle('is-scrolled', window.scrollY > 20);
                    scheduled = false;
                });
            };
            updateNavbar();
            window.addEventListener('scroll', updateNavbar, { passive: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})();
