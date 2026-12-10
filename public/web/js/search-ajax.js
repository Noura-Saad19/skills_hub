/*
 * Search that fetches the page again and swaps in only the results.
 * Path: public/web/js/search-ajax.js
 *
 * One search on the category page and one on the skill page did the same thing
 * twice, inline, in two copies that could drift apart. This is that script
 * once: a control marked with data-search-ajax names its form, its input, its
 * button and its notice, and everything else is the same on both pages.
 *
 * Enter or the button sends one request, and nothing at all happens while she
 * types. The address bar keeps up, so a result can be shared or reloaded. The
 * request still on its way is dropped when a newer one starts, so a slow answer
 * for an old query cannot land on top of a newer one, and only the newest
 * request ends the wait.
 *
 * A search that does not go through says so. The notice is a polite live region,
 * so it is announced rather than only shown, and it is cleared as soon as a
 * search succeeds.
 *
 * Without fetch the form still submits the old way.
 */
(function () {
    'use strict';

    function busyWith(form, button, on) {
        if (window.FormBusy && form) {
            window.FormBusy[on ? 'start' : 'stop'](form);

            return;
        }

        if (button) {
            button.disabled = on;
            button.classList.toggle('is-loading', on);
        }
    }

    function init(box) {
        var form = document.getElementById(box.getAttribute('data-search-form'));
        var input = document.getElementById(box.getAttribute('data-search-input'));
        var button = document.getElementById(box.getAttribute('data-search-button'));
        var notice = document.getElementById(box.getAttribute('data-search-notice'));

        if (!form || !input || !window.fetch || !window.DOMParser) {
            return;
        }

        var action = form.getAttribute('action');
        var controller = null;
        var seq = 0;                     // numbers the requests, so only the newest ends the wait
        var shown = input.value.trim();  // the query whose results are on screen
        var pending = null;              // the query on its way, if any

        function urlFor(query) {
            return query === '' ? action : action + '?q=' + encodeURIComponent(query);
        }

        function say(message) {
            if (!notice) {
                return;
            }

            notice.textContent = message || '';
        }

        function failed() {
            say(notice ? notice.getAttribute('data-msg-failed') : '');
        }

        function load(query) {
            if (query === shown || query === pending) {
                return;
            }

            // drop the request that is still on its way, so a slow answer for an
            // old query cannot land on top of a newer one
            if (controller) {
                controller.abort();
            }

            controller = window.AbortController ? new AbortController() : null;

            var mine = ++seq;
            pending = query;
            say('');
            busyWith(form, button, true);

            var url = urlFor(query);
            var options = {
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            };

            if (controller) {
                options.signal = controller.signal;
            }

            fetch(url, options)
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('search failed with ' + response.status);
                    }

                    return response.text();
                })
                .then(function (html) {
                    var fresh = new DOMParser().parseFromString(html, 'text/html')
                        .getElementById(box.id);

                    // the page came back without the block that was asked for:
                    // the results on screen are stale, so say the search failed
                    if (!fresh) {
                        throw new Error('search response had no results');
                    }

                    box.innerHTML = fresh.innerHTML;
                    shown = query;
                    say('');

                    if (window.history && window.history.replaceState) {
                        window.history.replaceState(null, '', url);
                    }
                })
                .catch(function (error) {
                    // a superseded request is not a failure: the newer one speaks
                    if (error && error.name === 'AbortError') {
                        return;
                    }

                    if (mine === seq) {
                        failed();
                    }
                })
                .then(function () {
                    // an older request finishing late must not free the button
                    if (mine === seq) {
                        pending = null;
                        busyWith(form, button, false);
                    }
                });
        }

        // Enter in the box and the button both submit the form, so one deliberate
        // search is one request and typing costs nothing
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            load(input.value.trim());
        });
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-search-ajax]'), init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
