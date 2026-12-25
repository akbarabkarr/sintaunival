(function () {
    'use strict';

    var STORAGE_KEY = 'sinta-theme';
    var root = document.documentElement;
    var allowed = ['light', 'dark', 'system'];

    function mediaQuery() {
        return window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    }

    function normalize(theme) {
        return allowed.indexOf(theme) !== -1 ? theme : 'system';
    }

    function stored() {
        try {
            return normalize(localStorage.getItem(STORAGE_KEY) || 'system');
        } catch (error) {
            return 'system';
        }
    }

    function apply(theme) {
        theme = normalize(theme);

        var query = mediaQuery();
        var dark = theme === 'dark' || (theme === 'system' && query !== null && query.matches);

        root.classList.toggle('dark', dark);
        root.dataset.theme = theme;

        document.querySelectorAll('[data-theme-switcher]').forEach(function (switcher) {
            switcher.querySelectorAll('[data-theme-option]').forEach(function (button) {
                var active = button.getAttribute('data-theme-option') === theme;
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });

        document.dispatchEvent(new CustomEvent('sinta:theme-changed', {
            detail: { theme: theme, dark: dark }
        }));
    }

    function set(theme) {
        theme = normalize(theme);

        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch (error) {
            /* Preferensi tetap berlaku untuk sesi ini. */
        }

        apply(theme);
    }

    // Capture phase agar tombol tema di dalam dropdown tetap bekerja
    // walau dropdown menghentikan propagasi klik.
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-theme-option]');

        if (!button) {
            return;
        }

        set(button.getAttribute('data-theme-option'));
    }, true);

    var query = mediaQuery();

    if (query !== null) {
        var listener = function () {
            if (stored() === 'system') {
                apply('system');
            }
        };

        if (typeof query.addEventListener === 'function') {
            query.addEventListener('change', listener);
        } else if (typeof query.addListener === 'function') {
            query.addListener(listener);
        }
    }

    apply(stored());

    window.SintaTheme = {
        apply: apply,
        set: set,
        current: stored
    };
})();
