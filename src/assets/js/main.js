// assets/js/main.js
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
// XỬ LÝ ẨN/HIỆN SIDEBAR TRÊN ĐIỆN THOẠI
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('mobileMenuBtn');
    const toggleIcon = toggleBtn ? toggleBtn.querySelector('i') : null;

    if (toggleBtn && sidebar && overlay) {
        // Hàm chuyển đổi trạng thái (Mở / Đóng)
        function toggleMenu() {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            
            // Đổi icon từ 3 gạch sang dấu X
            if (sidebar.classList.contains('active')) {
                toggleIcon.classList.remove('bi-list');
                toggleIcon.classList.add('bi-x-lg');
            } else {
                toggleIcon.classList.remove('bi-x-lg');
                toggleIcon.classList.add('bi-list');
            }
        }

        // Bấm nút màu xanh góc dưới để mở
        toggleBtn.addEventListener('click', toggleMenu);

        // Bấm vào vùng đen (Overlay) để đóng menu
        overlay.addEventListener('click', toggleMenu);
    }
    // Form validation
    const forms = document.querySelectorAll('form.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Delete confirmation
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Bạn chắc chắn muốn xóa? Hành động này không thể hoàn tác!')) {
                e.preventDefault();
            }
        });
    });

    // Tooltip initialization
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
});

// Utility functions
function showSpinner() {
    const spinner = document.createElement('div');
    spinner.className = 'spinner';
    spinner.id = 'loading-spinner';
    document.body.appendChild(spinner);
}

function hideSpinner() {
    const spinner = document.getElementById('loading-spinner');
    if (spinner) spinner.remove();
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('vi-VN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        alert('Đã sao chép!');
    }).catch(err => console.error('Copy failed:', err));
}

// AJAX helpers
async function fetchAPI(url, options = {}) {
    try {
        const response = await fetch(url, {
            headers: { 'Content-Type': 'application/json' },
            ...options
        });
        return response.json();
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

if (!window.__stEpTabsDelegated) {
    window.__stEpTabsDelegated = true;
    const activateEpTab = (rootEl, tabKey) => {
        rootEl.setAttribute('data-ep-view', tabKey);
        rootEl.querySelectorAll('[data-ep-tab-btn]').forEach((b) => {
            const on = b.getAttribute('data-ep-tab-btn') === tabKey;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
    };
    document.addEventListener('click', (e) => {
        const tabBtn = e.target.closest('[data-ep-tab-btn]');
        if (!tabBtn) return;
        const epRoot = tabBtn.closest('.ep-portfolio');
        if (epRoot) activateEpTab(epRoot, tabBtn.getAttribute('data-ep-tab-btn') || 'all');
    });
    document.addEventListener('keydown', (e) => {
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