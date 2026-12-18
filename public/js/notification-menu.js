/*
 * The bell's panel.
 * Path: public/js/notification-menu.js
 *
 * Opening it does not leave the page: the button toggles a panel that is already
 * rendered, and the panel then keeps itself current. Two things refresh it — the
 * real-time event, when Pusher is configured and the reader's own channel is
 * subscribed, and a slow poll while the panel is open, for a site without it. The
 * words themselves always come from the server, because the server is the only
 * thing that knows what this reader may see.
 *
 * Without this script the bell is a link to the notifications page, the panel
 * stays shut, and nothing is lost that the page could not do before.
 */
(function () {
    'use strict';

    var READ_EVENT = 'Illuminate\\Notifications\\Events\\BroadcastNotificationCreated';

    function parts(menu) {
        return {
            panel: menu.querySelector('[data-notification-panel]'),
            toggle: menu.querySelector('[data-notification-toggle]'),
            body: menu.querySelector('[data-notification-body]'),
            count: menu.querySelector('[data-notification-count]'),
            readAll: menu.querySelector('[data-notification-read-all-form]')
        };
    }

    /**
     * The badge, added when there is a number to show and removed when there is
     * not.
     *
     * The page renders the badge only when the reader has something unread, so a
     * stylesheet that gives the span a box cannot paint an empty one. That means
     * the script owns the element while the page is open: a notice that arrives
     * brings the badge with it, and reading the last one takes it away.
     */
    function badge(menu) {
        var ui = parts(menu);

        if (!ui.toggle) {
            return null;
        }

        if (!ui.count) {
            ui.count = document.createElement('span');
            ui.count.className = 'notification-bell__count';
            ui.count.setAttribute('data-notification-count', '');
            ui.toggle.appendChild(ui.count);
        }

        return ui.count;
    }

    function paint(menu, state) {
        var ui = parts(menu);

        if (ui.body && typeof state.html === 'string') {
            ui.body.innerHTML = state.html;
        }

        var unread = Number(state.unread) || 0;

        if (unread > 0) {
            var count = badge(menu);

            if (count) {
                count.textContent = unread > 9 ? '9+' : String(unread);
                count.hidden = false;
            }
        } else if (ui.count) {
            ui.count.remove();
        }

        var readAll = ui.readAll ? ui.readAll.querySelector('button') : null;

        if (readAll) {
            readAll.hidden = (Number(state.unread) || 0) === 0;
        }
    }

    function refresh(menu) {
        var ui = parts(menu);
        var url = ui.panel ? ui.panel.getAttribute('data-notification-feed') : null;

        if (!url || !window.fetch) {
            return;
        }

        fetch(url, {
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
        })
            .then(function (response) {
                return response.ok ? response.json() : null;
            })
            .then(function (state) {
                if (state) {
                    paint(menu, state);
                }
            })
            .catch(function () {
                // a panel that could not refresh keeps what it already shows
            });
    }

    function close(menu) {
        var ui = parts(menu);

        if (ui.panel) {
            ui.panel.hidden = true;
        }

        if (ui.toggle) {
            ui.toggle.setAttribute('aria-expanded', 'false');
        }

        if (menu.dataset.notificationTimer) {
            window.clearInterval(Number(menu.dataset.notificationTimer));
            delete menu.dataset.notificationTimer;
        }
    }

    function closeAll(except) {
        Array.prototype.forEach.call(document.querySelectorAll('[data-notification-menu]'), function (menu) {
            if (menu !== except) {
                close(menu);
            }
        });
    }

    /**
     * Put the panel where the bell is, in viewport coordinates.
     *
     * It is moved out of the header and into the body on its first open, because
     * a panel fixed inside the header is contained by whatever transform that
     * header carries for its own animation, and lands two pixels wide. Once it
     * belongs to the body, a fixed position means the viewport again, on a phone
     * and on a wide screen alike.
     */
    function place(menu) {
        var ui = parts(menu);

        if (!ui.panel || !ui.toggle) {
            return;
        }

        if (ui.panel.parentElement !== document.body) {
            document.body.appendChild(ui.panel);
        }

        var bell = ui.toggle.getBoundingClientRect();
        var width = ui.panel.offsetWidth || 366;
        var rtl = document.documentElement.getAttribute('dir') === 'rtl';

        // the offset from the edge the panel is anchored to, measured the way the
        // stylesheet anchors it: the start edge, which is the right in Arabic
        var start = rtl ? (window.innerWidth - bell.right) : (bell.right - width);

        start = Math.max(12, Math.min(window.innerWidth - width - 12, start));

        // logical properties only, and last: the stylesheet anchors the panel with
        // inset-inline-end, and a physical left set beside it would be overridden
        ui.panel.style.left = '';
        ui.panel.style.right = '';
        ui.panel.style.position = 'fixed';
        ui.panel.style.top = Math.round(bell.bottom + 8) + 'px';
        ui.panel.style.insetInlineEnd = 'auto';
        ui.panel.style.insetInlineStart = Math.round(start) + 'px';
        ui.panel.style.maxHeight = 'min(70vh, 26rem)';
    }

    function open(menu) {
        var ui = parts(menu);

        if (!ui.panel) {
            return;
        }

        closeAll(menu);
        place(menu);
        ui.panel.hidden = false;
        ui.toggle.setAttribute('aria-expanded', 'true');
        refresh(menu);

        // a slow poll while the panel is open: a site without Pusher still sees a
        // notice arrive, and a site with it loses nothing by asking now and then
        var seconds = Number(ui.panel.getAttribute('data-notification-interval')) || 60000;

        if (!menu.dataset.notificationTimer) {
            menu.dataset.notificationTimer = String(window.setInterval(function () {
                refresh(menu);
            }, Math.max(15000, seconds)));
        }
    }

    function subscribe(menu) {
        var ui = parts(menu);
        var key = ui.panel ? ui.panel.getAttribute('data-notification-push-key') : null;
        var channel = ui.panel ? ui.panel.getAttribute('data-notification-push-channel') : null;
        var cluster = ui.panel ? ui.panel.getAttribute('data-notification-push-cluster') : null;

        if (!key || !channel || !window.Pusher) {
            return;
        }

        var client = new window.Pusher(key, {
            cluster: cluster || 'eu',
            authEndpoint: '/broadcasting/auth',
            auth: {
                // the token the page already carries for its own forms
                headers: {'X-CSRF-Token': (function () {
                    var token = ui.readAll ? ui.readAll.querySelector('input[name="_token"]') : null;

                    return token ? token.value : '';
                })()}
            }
        });

        client.subscribe(channel).bind(READ_EVENT, function () {
            refresh(menu);
        });
    }

    document.addEventListener('click', function (event) {
        var toggle = event.target.closest ? event.target.closest('[data-notification-toggle]') : null;

        if (toggle) {
            var menu = toggle.closest('[data-notification-menu]');

            if (menu) {
                event.preventDefault();
                var ui = parts(menu);

                if (ui.panel && ui.panel.hidden) {
                    open(menu);
                } else {
                    close(menu);
                }
            }

            return;
        }

        if (event.target.closest && event.target.closest('[data-notification-panel]')) {
            return;
        }

        closeAll(null);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeAll(null);
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!form.matches || !form.matches('[data-notification-read-all-form]') || !window.fetch) {
            return;
        }

        var menu = form.closest('[data-notification-menu]');
        var ui = menu ? parts(menu) : {};
        var url = ui.panel ? ui.panel.getAttribute('data-notification-read-all') : null;

        if (!url) {
            return;
        }

        event.preventDefault();

        var token = form.querySelector('input[name="_token"]');

        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-Token': token ? token.value : ''
            }
        })
            .then(function (response) {
                return response.ok ? response.json() : null;
            })
            .then(function (state) {
                if (state && menu) {
                    paint(menu, state);
                }
            })
            .catch(function () {
                form.submit();
            });
    });

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-notification-menu]'), subscribe);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
