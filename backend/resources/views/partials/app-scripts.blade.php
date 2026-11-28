<script>
document.addEventListener('DOMContentLoaded', function() {
    var topLoader = document.getElementById('eaTopLoader');
    function showTopLoader() {
        if (topLoader) topLoader.classList.add('is-active');
    }

    // 1. Persisted Light/Dark Theme Switcher
    function syncThemeButtons(theme) {
        var isDark = theme === 'dark';
        document.querySelectorAll('[data-ea-theme-toggle]').forEach(function(btn) {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
            btn.setAttribute('title', isDark ? 'Mode Terang' : 'Mode Gelap');
            var icon = btn.querySelector('[data-ea-theme-icon]');
            if (icon) {
                icon.className = isDark ? 'fas fa-sun text-warning' : 'fas fa-moon';
            }
        });
    }

    var currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
    syncThemeButtons(currentTheme);

    document.addEventListener('click', function(e) {
        var toggle = e.target.closest('[data-ea-theme-toggle]');
        if (!toggle) return;
        var current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
        var next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        try { localStorage.setItem('ea-theme', next); } catch (err) {}
        syncThemeButtons(next);
        window.dispatchEvent(new CustomEvent('ea-theme-change', { detail: { theme: next } }));
    });

    // 2. Responsive Sidebar Drawer + ESC Key Close
    var mobileToggle = document.getElementById('mobileToggle');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');

    function setSidebarOpen(open) {
        if (!sidebar || !backdrop || !mobileToggle) return;
        sidebar.classList.toggle('show', open);
        backdrop.classList.toggle('show', open);
        mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            setSidebarOpen(!sidebar.classList.contains('show'));
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function() {
            setSidebarOpen(false);
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
            setSidebarOpen(false);
        }
    });

    // 3. Auto-dismiss Success Alerts
    document.querySelectorAll('.alert-auto-dismiss').forEach(function(alertEl) {
        setTimeout(function() {
            if (document.body.contains(alertEl) && typeof bootstrap !== 'undefined') {
                bootstrap.Alert.getOrCreateInstance(alertEl).close();
            }
        }, 5000);
    });

    // 4. Page Navigation Top Loader for Normal Links
    document.addEventListener('click', function(e) {
        var link = e.target.closest('a[href]');
        if (!link) return;
        var href = link.getAttribute('href') || '';
        if (
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            link.hasAttribute('download') ||
            link.target === '_blank' ||
            link.dataset.bsToggle ||
            href.indexOf('export') !== -1 ||
            href.indexOf('download') !== -1 ||
            e.ctrlKey || e.metaKey || e.shiftKey
        ) {
            return;
        }
        showTopLoader();
    });

    // 5. SweetAlert Confirmations + Global Submit Button Loading Feedback
    function applyButtonLoadingState(form, submitter) {
        var targetBtn = submitter || form.querySelector('button[type="submit"]:not([disabled]), input[type="submit"]:not([disabled])');
        if (!targetBtn || targetBtn.dataset.loadingApplied === 'true') return;
        targetBtn.dataset.loadingApplied = 'true';
        var label = targetBtn.dataset.loadingText || 'Memproses...';
        if (targetBtn.tagName === 'BUTTON') {
            targetBtn.dataset.originalHtml = targetBtn.innerHTML;
            targetBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>' + label + '</span>';
        }
        targetBtn.disabled = true;
        targetBtn.setAttribute('aria-busy', 'true');
        showTopLoader();

        // Guard against file-download POST endpoints so button restores cleanly.
        if (form.action && (form.action.indexOf('export') !== -1 || form.action.indexOf('download') !== -1)) {
            setTimeout(function() {
                if (targetBtn.dataset.originalHtml) {
                    targetBtn.innerHTML = targetBtn.dataset.originalHtml;
                }
                targetBtn.disabled = false;
                targetBtn.removeAttribute('aria-busy');
                delete targetBtn.dataset.loadingApplied;
                if (topLoader) topLoader.classList.remove('is-active');
            }, 3500);
        }
    }

    document.addEventListener('submit', function(e) {
        var form = e.target;
        if (!form) return;

        if (!form.noValidate && typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }

        if (form.matches('form[data-confirm]') && form.dataset.confirmed !== 'true') {
            e.preventDefault();
            var message = form.dataset.confirm || 'Lanjutkan tindakan ini?';
            if (typeof Swal === 'undefined') {
                if (window.confirm(message)) {
                    form.dataset.confirmed = 'true';
                    applyButtonLoadingState(form, e.submitter);
                    form.submit();
                }
                return;
            }
            Swal.fire({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                text: message,
                icon: form.dataset.confirmIcon || 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#64748B',
                confirmButtonText: form.dataset.confirmButton || 'Ya, lanjutkan',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    applyButtonLoadingState(form, e.submitter);
                    form.submit();
                }
            });
            return;
        }

        var method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'GET') {
            applyButtonLoadingState(form, e.submitter);
        } else {
            showTopLoader();
        }
    });
});
</script>
