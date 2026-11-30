document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.querySelector('.vd-wrapper');
    const sidebar = document.getElementById('vdSidebar');
    const backdrop = document.getElementById('vdSidebarBackdrop');
    const toggleBtn = document.getElementById('vdSidebarToggle');
    const closeBtn = document.getElementById('vdSidebarClose');

    // Add native tooltips to sidebar links for icon-only collapsed mode
    document.querySelectorAll('.vd-nav-link').forEach(link => {
        if (!link.getAttribute('title')) {
            const label = link.querySelector('span');
            if (label && label.textContent.trim()) {
                link.setAttribute('title', label.textContent.trim());
            }
        }
    });

    // Restore desktop sidebar collapsed state
    if (wrapper && window.innerWidth >= 992 && localStorage.getItem('vd_sidebar_collapsed') === '1') {
        wrapper.classList.add('vd-sidebar-collapsed');
    }

    function closeMobileSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    }

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                sidebar.classList.toggle('show');
                if (backdrop) backdrop.classList.toggle('show');
            } else if (wrapper) {
                wrapper.classList.toggle('vd-sidebar-collapsed');
                localStorage.setItem('vd_sidebar_collapsed', wrapper.classList.contains('vd-sidebar-collapsed') ? '1' : '0');
            }
        });
    }
    if (closeBtn) closeBtn.addEventListener('click', closeMobileSidebar);
    if (backdrop) backdrop.addEventListener('click', closeMobileSidebar);

    // 4-Theme selector (Light Indigo, Midnight Dark, Ocean Blue, Emerald Mint)
    const themeLabels = {
        light: 'Light Indigo',
        dark: 'Midnight Dark',
        ocean: 'Ocean Blue',
        emerald: 'Emerald Mint'
    };
    const themeLabelEl = document.getElementById('vdThemeLabel');
    function applyTheme(t) {
        const val = themeLabels[t] ? t : 'light';
        document.documentElement.setAttribute('data-theme', val);
        localStorage.setItem('vd_theme', val);
        if (themeLabelEl) themeLabelEl.textContent = themeLabels[val];
    }
    applyTheme(localStorage.getItem('vd_theme') || 'light');

    document.querySelectorAll('.vd-theme-option').forEach(btn => {
        btn.addEventListener('click', function () {
            applyTheme(this.dataset.themeVal);
        });
    });

    // Global Modal Action Links (data-vd-modal="Title" href="...")
    const actionModalEl = document.getElementById('vdActionModal');
    const actionModalTitle = document.getElementById('vdActionModalTitle');
    const actionModalFrame = document.getElementById('vdActionModalFrame');
    if (actionModalEl && actionModalFrame) {
        document.addEventListener('click', function (ev) {
            const trigger = ev.target.closest('[data-vd-modal]');
            if (!trigger) return;
            ev.preventDefault();
            const url = trigger.getAttribute('href') || trigger.dataset.url;
            const sep = url.includes('?') ? '&' : '?';
            actionModalTitle.textContent = trigger.getAttribute('data-vd-modal') || 'Details';
            actionModalFrame.src = url + sep + 'modal=1';
            bootstrap.Modal.getOrCreateInstance(actionModalEl).show();
        });
        actionModalEl.addEventListener('hidden.bs.modal', function () {
            actionModalFrame.src = 'about:blank';
        });
    }

    // Global Confirm Delete / Action Forms (data-vd-confirm="Message")
    const confirmModalEl = document.getElementById('vdConfirmModal');
    const confirmModalMsg = document.getElementById('vdConfirmModalMsg');
    const confirmModalBtn = document.getElementById('vdConfirmModalBtn');
    let pendingForm = null;
    if (confirmModalEl && confirmModalBtn) {
        document.addEventListener('submit', function (ev) {
            const form = ev.target.closest('form[data-vd-confirm]');
            if (!form || form.dataset.vdConfirmed === '1') return;
            ev.preventDefault();
            pendingForm = form;
            confirmModalMsg.textContent = form.getAttribute('data-vd-confirm') || 'Are you sure?';
            bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
        });
        confirmModalBtn.addEventListener('click', function () {
            if (pendingForm) {
                pendingForm.dataset.vdConfirmed = '1';
                pendingForm.submit();
            }
        });
    }
});
