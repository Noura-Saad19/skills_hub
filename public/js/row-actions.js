/**
 * Row actions without a page reload.
 *
 * Path: public/js/row-actions.js
 *
 * A delete or an activate/deactivate used to be an ordinary form post: the whole
 * page came back, the table was queried again from the first page, and the row
 * you were looking at was gone. With a few hundred rows that is a real cost for
 * one button.
 *
 * Every form marked [data-row-action] is sent here instead. The row is taken out
 * of the table on a delete, or its status cell is rewritten on a toggle, and the
 * answer is shown as a toast. Anything the server refuses is shown as a toast
 * too, and the row stays where it is.
 *
 * The forms keep their method and action, so with JavaScript off the same
 * buttons still work the old way.
 */
(function () {
    'use strict';

    function toast(message, ok) {
        var box = document.getElementById('row-action-toast');

        if (!box) {
            box = document.createElement('div');
            box.id = 'row-action-toast';
            box.className = 'row-action-toast';
            box.setAttribute('role', 'status');
            box.setAttribute('aria-live', 'polite');
            document.body.appendChild(box);
        }

        box.textContent = message;
        box.className = 'row-action-toast ra-shown ' + (ok ? 'ra-ok' : 'ra-error');

        window.clearTimeout(box.hideAt);
        box.hideAt = window.setTimeout(function () {
            box.className = 'row-action-toast';
        }, ok ? 3500 : 8000);
    }

    function rowOf(form) {
        return form.closest('tr');
    }

    function busy(form, on) {
        var button = form.querySelector('button[type="submit"]');

        if (!button) {
            return;
        }

        button.disabled = on;
        form.classList.toggle('ra-busy', on);
    }

    function setStatus(row, active) {
        var cell = row.querySelector('[data-row-status]');

        if (!cell) {
            return;
        }

        var yes = cell.getAttribute('data-label-yes') || '';
        var no = cell.getAttribute('data-label-no') || '';

        cell.innerHTML = '';

        var badge = document.createElement('span');
        badge.className = 'badge ' + (active ? 'bg-success' : 'bg-danger');
        badge.textContent = active ? yes : no;
        cell.appendChild(badge);
    }

    function handle(form) {
        form.addEventListener('submit', function (event) {
            if (!window.fetch) {
                return;
            }

            var confirmText = form.getAttribute('data-confirm');

            if (confirmText && !window.confirm(confirmText)) {
                event.preventDefault();
                return;
            }

            event.preventDefault();

            var row = rowOf(form);
            var kind = form.getAttribute('data-row-action');

            busy(form, true);

            window.fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function (response) {
                return response.json().catch(function () {
                    return { ok: false, message: form.getAttribute('data-msg-failed') || '' };
                });
            }).then(function (data) {
                busy(form, false);

                if (!data || !data.ok) {
                    toast((data && data.message) || form.getAttribute('data-msg-failed') || '', false);
                    return;
                }

                if (kind === 'delete' && row) {
                    row.parentNode.removeChild(row);
                } else if (kind === 'toggle' && row) {
                    setStatus(row, !!data.active);
                }

                toast(data.message || '', true);
            }).catch(function () {
                busy(form, false);
                toast(form.getAttribute('data-msg-failed') || '', false);
            });
        });
    }

    Array.prototype.slice.call(document.querySelectorAll('[data-row-action]')).forEach(handle);
})();
