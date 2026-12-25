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
        if (window.SintaTheme) {
            window.SintaTheme.apply(window.SintaTheme.current());
        }

        refreshIcons();

        /* Flash messages -> toast */
        var toastRoot = document.getElementById('toast-root');

        if (toastRoot && window.SintaToast) {
            [
                ['success', 'data-flash-success'],
                ['error', 'data-flash-error'],
                ['warning', 'data-flash-warning'],
                ['info', 'data-flash-info']
            ].forEach(function (pair) {
                var message = toastRoot.getAttribute(pair[1]);

                if (message) {
                    window.SintaToast.show(pair[0], message);
                }
            });
        }

        /* Panel form berdasarkan role (tambah pengguna) */
        var roleSelect = document.querySelector('[data-role-select]');

        function updateRolePanels() {
            var role = roleSelect ? roleSelect.value : '';

            document.querySelectorAll('[data-role-panel]').forEach(function (panel) {
                var roles = (panel.getAttribute('data-role-panel') || '').split(',');
                var visible = roles.indexOf(role) !== -1;

                panel.classList.toggle('hidden', !visible);
            });
        }

        if (roleSelect) {
            roleSelect.addEventListener('change', updateRolePanels);
            updateRolePanels();
        }

        /* Slider Inspirational Quotes pada panel kiri halaman login */
        var quoteRoot = document.querySelector('[data-inspirational-quotes]');

        if (quoteRoot) {
            var quoteSlides = quoteRoot.querySelectorAll('[data-quote-slide]');
            var quoteDots = quoteRoot.querySelectorAll('[data-quote-dot]');
            var quoteIndex = 0;
            var quoteTimer = null;

            if (quoteSlides.length > 1) {
                var showQuote = function (nextIndex) {
                    quoteIndex = (nextIndex + quoteSlides.length) % quoteSlides.length;

                    quoteSlides.forEach(function (slide, i) {
                        slide.classList.toggle('insp-quote-active', i === quoteIndex);
                        slide.setAttribute('aria-hidden', i === quoteIndex ? 'false' : 'true');
                    });

                    quoteDots.forEach(function (dot, i) {
                        dot.setAttribute('aria-current', i === quoteIndex ? 'true' : 'false');
                    });
                };

                var restartQuoteTimer = function () {
                    if (quoteTimer !== null) {
                        window.clearInterval(quoteTimer);
                    }

                    quoteTimer = window.setInterval(function () {
                        showQuote(quoteIndex + 1);
                    }, 10000);
                };

                var prevButton = quoteRoot.querySelector('[data-quote-prev]');
                var nextButton = quoteRoot.querySelector('[data-quote-next]');

                if (prevButton) {
                    prevButton.addEventListener('click', function () {
                        showQuote(quoteIndex - 1);
                        restartQuoteTimer();
                    });
                }

                if (nextButton) {
                    nextButton.addEventListener('click', function () {
                        showQuote(quoteIndex + 1);
                        restartQuoteTimer();
                    });
                }

                quoteDots.forEach(function (dot, i) {
                    dot.addEventListener('click', function () {
                        showQuote(i);
                        restartQuoteTimer();
                    });
                });

                quoteRoot.addEventListener('mouseenter', function () {
                    if (quoteTimer !== null) {
                        window.clearInterval(quoteTimer);
                        quoteTimer = null;
                    }
                });

                quoteRoot.addEventListener('mouseleave', restartQuoteTimer);

                showQuote(0);
                restartQuoteTimer();
            }
        }

        /* Sinkronkan warna browser saat tema berubah */
        document.addEventListener('sinta:theme-changed', function (event) {
            if (event.detail && event.detail.dark) {
                document.documentElement.style.colorScheme = 'dark';
            } else {
                document.documentElement.style.colorScheme = 'light';
            }
        });
    });
})();
