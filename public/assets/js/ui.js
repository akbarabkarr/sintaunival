(function () {
    'use strict';

    function ready(callback) {
        if (document.readyState !== 'loading') {
            callback();
            return;
        }

        document.addEventListener('DOMContentLoaded', callback);
    }

    function refreshIcons() {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    ready(function () {
        refreshIcons();

        /* ------------------------------------------------------------------
         * Overlay sidebar + floating edge navigation
         * ---------------------------------------------------------------- */
        var sidebar = document.getElementById('app-sidebar');
        var backdrop = document.getElementById('sidebar-backdrop');
        var sidebarCloseTimer = null;

        function sidebarOpen() {
            return sidebar !== null && !sidebar.classList.contains('-translate-x-full');
        }

        function setSidebar(open) {
            if (!sidebar) {
                return;
            }

            if (sidebarCloseTimer !== null) {
                window.clearTimeout(sidebarCloseTimer);
                sidebarCloseTimer = null;
            }

            sidebar.classList.toggle('-translate-x-full', !open);
            sidebar.setAttribute('aria-hidden', open ? 'false' : 'true');
            document.body.classList.toggle('overflow-hidden', open);

            document.querySelectorAll('[data-sidebar-toggle]').forEach(function (button) {
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            if (backdrop) {
                if (open) {
                    backdrop.classList.remove('hidden');
                    window.requestAnimationFrame(function () {
                        backdrop.classList.add('opacity-100');
                    });
                } else {
                    backdrop.classList.remove('opacity-100');
                    sidebarCloseTimer = window.setTimeout(function () {
                        backdrop.classList.add('hidden');
                    }, 220);
                }
            }

            if (open) {
                var closeButton = sidebar.querySelector('[data-sidebar-close]');

                if (closeButton) {
                    closeButton.focus({ preventScroll: true });
                }
            }
        }

        document.addEventListener('click', function (event) {
            if (event.target.closest('[data-sidebar-toggle]')) {
                event.preventDefault();
                setSidebar(true);
                return;
            }

            if (event.target.closest('[data-sidebar-close]')) {
                event.preventDefault();
                setSidebar(false);
            }
        });

        /* ------------------------------------------------------------------
         * Dropdown (profile, notifikasi)
         * ---------------------------------------------------------------- */
        function closeDropdowns() {
            document.querySelectorAll('[data-dropdown-menu]').forEach(function (menu) {
                menu.classList.add('hidden');
                var root = menu.closest('[data-dropdown]');
                var toggle = root ? root.querySelector('[data-dropdown-toggle]') : null;

                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        document.querySelectorAll('[data-dropdown]').forEach(function (dropdown) {
            var toggle = dropdown.querySelector('[data-dropdown-toggle]');
            var menu = dropdown.querySelector('[data-dropdown-menu]');

            if (!toggle || !menu) {
                return;
            }

            toggle.addEventListener('click', function (event) {
                event.stopPropagation();

                var willOpen = menu.classList.contains('hidden');

                closeDropdowns();

                if (willOpen) {
                    menu.classList.remove('hidden');
                    toggle.setAttribute('aria-expanded', 'true');
                }
            });

            menu.addEventListener('click', function (event) {
                event.stopPropagation();
            });
        });

        document.addEventListener('click', closeDropdowns);

        /* ------------------------------------------------------------------
         * Modal <dialog> generik
         * ---------------------------------------------------------------- */
        function openModal(id) {
            var dialog = document.getElementById(id);

            if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            }
        }

        document.addEventListener('click', function (event) {
            var opener = event.target.closest('[data-modal-open]');

            if (opener) {
                event.preventDefault();
                openModal(opener.getAttribute('data-modal-open'));
                return;
            }

            var closer = event.target.closest('[data-modal-close]');

            if (closer) {
                var dialog = closer.closest('dialog');

                if (dialog) {
                    dialog.close();
                }
            }
        });

        document.querySelectorAll('dialog').forEach(function (dialog) {
            if (dialog.id === 'confirm-dialog') {
                return;
            }

            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    dialog.close();
                }
            });

            if (dialog.getAttribute('data-open-on-load') === '1' && !dialog.open) {
                dialog.showModal();
            }
        });

        /* ------------------------------------------------------------------
         * Toast notification
         * ---------------------------------------------------------------- */
        var toastStyles = {
            success: { class: 'toast-success', icon: 'circle-check', label: 'Berhasil' },
            error: { class: 'toast-error', icon: 'circle-alert', label: 'Kesalahan' },
            warning: { class: 'toast-warning', icon: 'triangle-alert', label: 'Perhatian' },
            info: { class: 'toast-info', icon: 'info', label: 'Informasi' }
        };

        function showToast(type, message) {
            var root = document.getElementById('toast-root');
            var style = toastStyles[type] || toastStyles.info;

            if (!root || !message) {
                return;
            }

            var toast = document.createElement('div');
            toast.className = 'toast ' + style.class;
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

            var icon = document.createElement('i');
            icon.setAttribute('data-lucide', style.icon);
            icon.className = 'mt-0.5 h-5 w-5 flex-none';

            var text = document.createElement('p');
            text.className = 'flex-1 text-sm font-medium leading-relaxed';
            text.textContent = message;

            var close = document.createElement('button');
            close.type = 'button';
            close.className = 'text-white/65 transition hover:text-white';
            close.setAttribute('aria-label', 'Tutup notifikasi');
            close.innerHTML = '<i data-lucide="x" class="h-4 w-4"></i>';

            toast.appendChild(icon);
            toast.appendChild(text);
            toast.appendChild(close);
            root.appendChild(toast);
            refreshIcons();

            var dismissed = false;

            function dismiss() {
                if (dismissed) {
                    return;
                }

                dismissed = true;
                toast.classList.add('toast-exit');
                window.setTimeout(function () {
                    toast.remove();
                }, 180);
            }

            close.addEventListener('click', dismiss);
            window.setTimeout(dismiss, type === 'error' ? 6500 : 5000);
        }

        window.SintaToast = {
            show: showToast,
            success: function (message) { showToast('success', message); },
            error: function (message) { showToast('error', message); },
            warning: function (message) { showToast('warning', message); },
            info: function (message) { showToast('info', message); }
        };

        /* ------------------------------------------------------------------
         * Confirmation dialog
         * ---------------------------------------------------------------- */
        var confirmDialog = document.getElementById('confirm-dialog');
        var confirmResolve = null;

        function confirmFinish(value) {
            var resolve = confirmResolve;
            confirmResolve = null;

            if (confirmDialog && confirmDialog.open) {
                confirmDialog.close();
            }

            if (resolve) {
                resolve(value);
            }
        }

        function askConfirmation(options) {
            options = options || {};

            if (!confirmDialog) {
                return Promise.resolve(window.confirm(options.message || 'Lanjutkan aksi ini?'));
            }

            var title = document.getElementById('confirm-title');
            var message = document.getElementById('confirm-message');
            var accept = document.getElementById('confirm-accept');

            if (title) {
                title.textContent = options.title || 'Konfirmasi';
            }

            if (message) {
                message.textContent = options.message || 'Apakah Anda yakin ingin melanjutkan?';
            }

            if (accept) {
                accept.textContent = options.confirmLabel || 'Ya, lanjutkan';
                accept.className = 'ui-btn ' + (options.variant === 'primary' ? 'ui-btn-primary' : 'ui-btn-danger');
            }

            if (confirmDialog.open) {
                confirmDialog.close();
            }

            confirmDialog.showModal();

            return new Promise(function (resolve) {
                confirmResolve = resolve;
            });
        }

        if (confirmDialog) {
            var acceptButton = confirmDialog.querySelector('[data-confirm-accept]');
            var cancelButton = confirmDialog.querySelector('[data-confirm-cancel]');

            if (acceptButton) {
                acceptButton.addEventListener('click', function () {
                    confirmFinish(true);
                });
            }

            if (cancelButton) {
                cancelButton.addEventListener('click', function () {
                    confirmFinish(false);
                });
            }

            confirmDialog.addEventListener('cancel', function (event) {
                event.preventDefault();
                confirmFinish(false);
            });

            confirmDialog.addEventListener('click', function (event) {
                if (event.target === confirmDialog) {
                    confirmFinish(false);
                }
            });
        }

        window.SintaConfirm = { ask: askConfirmation };

        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === '1') {
                    return;
                }

                event.preventDefault();

                askConfirmation({
                    title: form.getAttribute('data-confirm-title') || 'Konfirmasi',
                    message: form.getAttribute('data-confirm') || 'Lanjutkan aksi ini?',
                    confirmLabel: form.getAttribute('data-confirm-label') || 'Ya, lanjutkan',
                    variant: form.getAttribute('data-confirm-variant') || 'danger'
                }).then(function (confirmed) {
                    if (!confirmed) {
                        return;
                    }

                    form.dataset.confirmed = '1';
                    form.submit();
                });
            });
        });

        /* ------------------------------------------------------------------
         * Password show/hide
         * ---------------------------------------------------------------- */
        document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.getAttribute('data-toggle-password'));

                if (!input) {
                    return;
                }

                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.innerHTML = '<i data-lucide="' + (show ? 'eye-off' : 'eye') + '" class="h-4 w-4"></i>';
                refreshIcons();
            });
        });

        /* ------------------------------------------------------------------
         * Alert legacy + keyboard
         * ---------------------------------------------------------------- */
        document.querySelectorAll('[data-dismiss-alert]').forEach(function (button) {
            button.addEventListener('click', function () {
                var alert = button.closest('[data-alert]');

                if (alert) {
                    alert.remove();
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }

            closeDropdowns();

            if (sidebarOpen()) {
                setSidebar(false);
            }
        });
    });
})();
