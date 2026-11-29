/**
 * AcPair Admin — Presentation & Interaction Utilities
 * Zero dependency vanilla JS for clean, beginner-friendly UX:
 * - Mobile sidebar drawer
 * - Global confirmation modal (for destructive / sensitive actions)
 * - Global image lightbox (for document / photo zoom)
 * - Password visibility toggle
 * - Submit loading feedback & anti double-submit
 * - Dismissible alerts & copy-to-clipboard
 */
(function () {
    'use strict';

    var pendingConfirmCallback = null;

    function initSidebarDrawer() {
        var sidebar = document.getElementById('acSidebar');
        var backdrop = document.getElementById('acSidebarBackdrop');
        if (!sidebar || !backdrop) return;

        function openDrawer() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
            var closeBtn = sidebar.querySelector('[data-drawer-close]');
            if (closeBtn) closeBtn.focus();
        }

        function closeDrawer() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
        }

        document.querySelectorAll('[data-drawer-open]').forEach(function (btn) {
            btn.addEventListener('click', openDrawer);
        });

        document.querySelectorAll('[data-drawer-close]').forEach(function (btn) {
            btn.addEventListener('click', closeDrawer);
        });

        backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !backdrop.classList.contains('hidden')) {
                closeDrawer();
            }
        });
    }

    function initConfirmModal() {
        var modal = document.getElementById('acConfirmModal');
        if (!modal) return;

        var titleEl = document.getElementById('acConfirmTitle');
        var msgEl = document.getElementById('acConfirmMessage');
        var noteEl = document.getElementById('acConfirmNote');
        var okBtn = document.getElementById('acConfirmOk');
        var cancelBtns = modal.querySelectorAll('[data-confirm-cancel]');

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            pendingConfirmCallback = null;
        }

        function openModal(options) {
            if (titleEl) titleEl.textContent = options.title || 'Konfirmasi Tindakan';
            if (msgEl) msgEl.textContent = options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';

            if (noteEl) {
                if (options.note) {
                    noteEl.textContent = options.note;
                    noteEl.classList.remove('hidden');
                } else {
                    noteEl.textContent = '';
                    noteEl.classList.add('hidden');
                }
            }

            if (okBtn) {
                okBtn.textContent = options.confirmText || 'Ya, Lanjutkan';
                okBtn.className = options.tone === 'danger'
                    ? 'ac-btn-danger-solid'
                    : 'ac-btn-primary';
            }

            pendingConfirmCallback = typeof options.onConfirm === 'function' ? options.onConfirm : null;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (okBtn) okBtn.focus();
        }

        if (okBtn) {
            okBtn.addEventListener('click', function () {
                var cb = pendingConfirmCallback;
                closeModal();
                if (cb) cb();
            });
        }

        cancelBtns.forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });

        // Wire declarative form confirmation: <form data-confirm-title="..." data-confirm-message="...">
        document.querySelectorAll('form[data-confirm-message]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === 'true') return;
                event.preventDefault();

                openModal({
                    title: form.getAttribute('data-confirm-title') || 'Konfirmasi',
                    message: form.getAttribute('data-confirm-message') || 'Lanjutkan tindakan ini?',
                    note: form.getAttribute('data-confirm-note') || '',
                    confirmText: form.getAttribute('data-confirm-button') || 'Ya, Lanjutkan',
                    tone: form.getAttribute('data-confirm-tone') || 'primary',
                    onConfirm: function () {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    }
                });
            });
        });

        window.AcPairUI = window.AcPairUI || {};
        window.AcPairUI.confirm = openModal;
    }

    function initLightbox() {
        var modal = document.getElementById('acLightboxModal');
        if (!modal) return;

        var imgEl = document.getElementById('acLightboxImage');
        var captionEl = document.getElementById('acLightboxCaption');
        var openNewTabEl = document.getElementById('acLightboxNewTab');
        var closeBtns = modal.querySelectorAll('[data-lightbox-close]');

        function closeLightbox() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            if (imgEl) imgEl.src = '';
        }

        function openLightbox(src, caption) {
            if (!src || !imgEl) return;
            imgEl.src = src;
            imgEl.alt = caption || 'Pratinjau gambar';
            if (captionEl) captionEl.textContent = caption || 'Pratinjau Dokumen';
            if (openNewTabEl) openNewTabEl.href = src;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        closeBtns.forEach(function (btn) {
            btn.addEventListener('click', closeLightbox);
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeLightbox();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeLightbox();
            }
        });

        document.querySelectorAll('[data-lightbox-src]').forEach(function (trigger) {
            trigger.addEventListener('click', function (event) {
                event.preventDefault();
                openLightbox(
                    trigger.getAttribute('data-lightbox-src'),
                    trigger.getAttribute('data-lightbox-caption') || ''
                );
            });
        });

        window.AcPairUI = window.AcPairUI || {};
        window.AcPairUI.openLightbox = openLightbox;
    }

    function initPasswordToggles() {
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            var targetId = btn.getAttribute('data-toggle-password');
            var input = document.getElementById(targetId);
            if (!input) return;

            btn.addEventListener('click', function () {
                var isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

                var iconShow = btn.querySelector('[data-icon-show]');
                var iconHide = btn.querySelector('[data-icon-hide]');
                if (iconShow && iconHide) {
                    iconShow.classList.toggle('hidden', isPassword);
                    iconHide.classList.toggle('hidden', !isPassword);
                }

                var textLabel = btn.querySelector('[data-password-label]');
                if (textLabel) {
                    textLabel.textContent = isPassword ? 'Sembunyikan' : 'Lihat';
                }

                input.focus();
            });
        });
    }

    function initSubmitLoading() {
        document.querySelectorAll('form[data-submit-loading]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) return;
                if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;

                var submitter = event.submitter || form.querySelector('button[type="submit"]');
                if (!submitter || submitter.dataset.submitting === 'true') return;

                submitter.dataset.submitting = 'true';
                submitter.disabled = true;
                submitter.setAttribute('aria-busy', 'true');

                var defaultSlot = submitter.querySelector('[data-btn-default]');
                var loadingSlot = submitter.querySelector('[data-btn-loading]');
                if (defaultSlot && loadingSlot) {
                    defaultSlot.classList.add('hidden');
                    loadingSlot.classList.remove('hidden');
                    loadingSlot.classList.add('inline-flex');
                }
            });
        });
    }

    function initDismissibleAlerts() {
        document.querySelectorAll('[data-dismiss-alert]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var alertEl = btn.closest('[data-alert-box]');
                if (!alertEl) return;
                alertEl.style.opacity = '0';
                alertEl.style.transform = 'translateY(-4px)';
                alertEl.style.transition = 'opacity 160ms ease, transform 160ms ease';
                window.setTimeout(function () {
                    alertEl.remove();
                }, 170);
            });
        });

        document.querySelectorAll('[data-alert-box][data-auto-dismiss]').forEach(function (alertEl) {
            var delay = parseInt(alertEl.getAttribute('data-auto-dismiss'), 10);
            if (!delay || delay < 1000) return;
            window.setTimeout(function () {
                if (!document.body.contains(alertEl)) return;
                alertEl.style.opacity = '0';
                alertEl.style.transition = 'opacity 220ms ease';
                window.setTimeout(function () {
                    alertEl.remove();
                }, 230);
            }, delay);
        });
    }

    function initAutoFocusInvalid() {
        var firstInvalid = document.querySelector('[aria-invalid="true"]');
        if (firstInvalid && typeof firstInvalid.focus === 'function') {
            firstInvalid.focus();
        }
    }

    function initCopyButtons() {
        document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var text = btn.getAttribute('data-copy-text');
                if (!text || !navigator.clipboard) return;
                navigator.clipboard.writeText(text).then(function () {
                    var label = btn.querySelector('[data-copy-label]');
                    var original = label ? label.textContent : null;
                    btn.setAttribute('data-copied', 'true');
                    if (label) label.textContent = 'Tersalin';
                    window.setTimeout(function () {
                        btn.removeAttribute('data-copied');
                        if (label && original !== null) label.textContent = original;
                    }, 1500);
                });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSidebarDrawer();
        initConfirmModal();
        initLightbox();
        initPasswordToggles();
        initSubmitLoading();
        initDismissibleAlerts();
        initAutoFocusInvalid();
        initCopyButtons();
    });
})();
