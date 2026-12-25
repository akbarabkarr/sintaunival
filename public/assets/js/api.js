(function () {
    'use strict';

    var baseMeta = document.querySelector('meta[name="app-url"]');
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');

    var baseUrl = baseMeta ? baseMeta.getAttribute('content').replace(/\/$/, '') : '';
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    function request(path, options) {
        options = options || {};

        var headers = Object.assign(
            {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            options.headers || {}
        );

        var config = Object.assign({ credentials: 'same-origin' }, options, { headers: headers });

        if (options.body && typeof options.body !== 'string' && !(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            config.body = JSON.stringify(options.body);
        }

        return fetch(baseUrl + path, config).then(function (response) {
            return response
                .json()
                .catch(function () {
                    return {};
                })
                .then(function (data) {
                    if (!response.ok) {
                        var error = new Error(data.message || 'Permintaan gagal diproses.');
                        error.status = response.status;
                        throw error;
                    }

                    return data;
                });
        });
    }

    var badge = document.getElementById('notif-badge');
    var list = document.getElementById('notif-list');
    var markAll = document.getElementById('notif-mark-all');

    function refreshIcons() {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function setBadge(count) {
        if (!badge) {
            return;
        }

        badge.textContent = count > 99 ? '99+' : String(count);
        badge.classList.toggle('hidden', !count);
    }

    function showEmptyState(message) {
        if (!list) {
            return;
        }

        list.innerHTML = '';

        var wrapper = document.createElement('div');
        wrapper.className = 'ui-empty !px-2 !py-8';

        var iconWrap = document.createElement('span');
        iconWrap.className = 'ui-empty-icon !h-10 !w-10';
        iconWrap.innerHTML = '<i data-lucide="bell-off" class="h-5 w-5"></i>';

        var text = document.createElement('p');
        text.className = 'ui-empty-desc';
        text.textContent = message;

        wrapper.appendChild(iconWrap);
        wrapper.appendChild(text);
        list.appendChild(wrapper);
        refreshIcons();
    }

    function renderItems(items) {
        if (!list) {
            return;
        }

        if (!items || items.length === 0) {
            showEmptyState('Belum ada notifikasi untuk Anda.');
            return;
        }

        list.innerHTML = '';

        items.forEach(function (item) {
            var row = document.createElement(item.tautan ? 'a' : 'button');

            if (item.tautan) {
                row.href = item.tautan;
            } else {
                row.type = 'button';
            }

            row.className = 'block w-full rounded-xl px-2.5 py-2.5 text-left transition hover:bg-[var(--sinta-surface-muted)]';

            var inner = document.createElement('div');
            inner.className = 'flex gap-3';

            var dot = document.createElement('span');
            dot.className = 'mt-1.5 h-1.5 w-1.5 flex-none rounded-full ' + (item.dibaca ? 'bg-[var(--sinta-border)]' : 'bg-accent-500');

            var body = document.createElement('div');
            body.className = 'min-w-0';

            var title = document.createElement('p');
            title.className = 'ui-heading truncate text-xs font-semibold';
            title.textContent = item.judul;

            var message = document.createElement('p');
            message.className = 'ui-muted mt-0.5 line-clamp-2 text-[11px] leading-relaxed';
            message.textContent = item.pesan;

            var time = document.createElement('p');
            time.className = 'ui-muted mt-1 text-[10px]';
            time.textContent = item.waktu;

            body.appendChild(title);
            body.appendChild(message);
            body.appendChild(time);
            inner.appendChild(dot);
            inner.appendChild(body);
            row.appendChild(inner);

            row.addEventListener('click', function () {
                if (item.dibaca) {
                    return;
                }

                request('/api/notifikasi/' + item.id + '/baca', { method: 'POST' })
                    .then(function (data) {
                        item.dibaca = true;
                        setBadge(data.unread);
                        dot.className = 'mt-1.5 h-1.5 w-1.5 flex-none rounded-full bg-[var(--sinta-border)]';
                    })
                    .catch(function () {
                        /* Biarkan pengguna mencoba lagi. */
                    });
            });

            list.appendChild(row);
        });

        refreshIcons();
    }

    function refreshNotifications() {
        if (!list) {
            return;
        }

        request('/api/notifikasi')
            .then(function (data) {
                setBadge(data.unread);
                renderItems(data.data);
            })
            .catch(function (error) {
                if (error.status === 401) {
                    return;
                }

                showEmptyState('Tidak dapat memuat notifikasi saat ini.');
            });
    }

    if (markAll) {
        markAll.addEventListener('click', function () {
            request('/api/notifikasi/baca-semua', { method: 'POST' })
                .then(function (data) {
                    setBadge(data.unread);

                    if (window.SintaToast) {
                        window.SintaToast.success('Semua notifikasi ditandai sudah dibaca.');
                    }

                    refreshNotifications();
                })
                .catch(function () {
                    if (window.SintaToast) {
                        window.SintaToast.error('Gagal menandai notifikasi.');
                    }
                });
        });
    }

    if (list) {
        refreshNotifications();
        window.setInterval(refreshNotifications, 60000);
        window.addEventListener('focus', refreshNotifications);
    }

    window.SintaAPI = {
        request: request,
        refreshNotifications: refreshNotifications
    };
})();
