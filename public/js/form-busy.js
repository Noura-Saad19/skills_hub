/*
 * One waiting state for every form in the app.
 * Path: public/js/form-busy.js
 *
 * A save or a search that takes a moment gives no sign that anything happened,
 * so the button looks dead and gets clicked again. This file owns that state in
 * one place, for the admin dashboard and the public site alike:
 *
 * 1. When a form is submitted, its submit buttons are disabled and one spinner
 *    is added, so the person sees the request is on its way and a second click
 *    cannot send it twice. Buttons that carry the theme's own .search-busy label
 *    switch to that instead of gaining a second spinner.
 *
 * 2. The wait is announced rather than dropped. The form carries aria-busy, a
 *    polite status line inside it holds the waiting text, and when the button
 *    that had focus is the one being disabled, focus moves to that status line
 *    so a screen reader says what is happening. On release, focus goes back to
 *    the button if it was there.
 *
 * 3. The state is undone when the request actually ends: the next page renders
 *    fresh, a back/forward cache restore re-runs the page, a connection that
 *    drops releases it so she can try again, and a form that runs its own
 *    request calls FormBusy.stop. The timer is only a last resort for a request
 *    that never comes back at all, so it sits far past a slow answer instead of
 *    guessing at one.
 *
 * A form opts out with data-busy="off" when its submit does no work at all,
 * such as the sidebar filter that only hides rows in the browser.
 */
(function () {
    'use strict';

    var RELEASE_AFTER_MS = 120000;
    var waiting = [];

    function waitingText() {
        var text = document.documentElement.getAttribute('data-msg-busy');

        return text && text.trim() !== '' ? text : 'Working...';
    }

    /* The buttons that submit this form: the ones inside it plus the ones tied to
       it from outside with form="id", which is how the modal dialogs save. */
    function buttonsFor(form) {
        var found = Array.prototype.slice.call(
            form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])')
        );

        if (form.id) {
            found = found.concat(
                Array.prototype.slice.call(document.querySelectorAll('[form="' + form.id + '"]'))
            );
        }

        return found.filter(function (button) {
            var owner = button.getAttribute('form');

            if (owner && owner !== form.id) {
                return false;
            }

            return button.tagName === 'INPUT' || button.type === 'submit';
        });
    }

    function entryFor(form) {
        for (var i = 0; i < waiting.length; i++) {
            if (waiting[i].form === form) {
                return waiting[i];
            }
        }

        return null;
    }

    function statusLine(form) {
        var line = form.querySelector('.form-busy-status');

        if (!line) {
            line = document.createElement('span');
            line.className = 'form-busy-status';
            line.setAttribute('role', 'status');
            line.setAttribute('aria-live', 'polite');
            line.setAttribute('tabindex', '-1');
            form.appendChild(line);
        }

        return line;
    }

    function start(form) {
        if (!form || form.tagName !== 'FORM' || form.getAttribute('data-busy') === 'off') {
            return;
        }

        if (entryFor(form)) {
            return;
        }

        var entry = {form: form, buttons: [], timer: null, focused: null};

        buttonsFor(form).forEach(function (button) {
            entry.buttons.push({button: button, wasDisabled: button.disabled});
            button.disabled = true;

            // the search buttons already hold their own waiting label
            if (button.querySelector('.search-busy')) {
                button.classList.add('is-loading');
                return;
            }

            button.classList.add('is-busy');

            var spinner = document.createElement('span');
            spinner.className = 'form-busy-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            button.appendChild(spinner);
        });

        form.setAttribute('data-busy', '1');
        form.setAttribute('aria-busy', 'true');

        var line = statusLine(form);
        line.textContent = waitingText();

        // the control that had focus is now disabled: move focus to the status
        // line, which announces the wait, instead of letting focus fall away
        if (entry.buttons.some(function (item) { return item.button === document.activeElement; })) {
            entry.focused = document.activeElement;
            line.focus();
        }

        entry.timer = window.setTimeout(function () {
            stop(form);
        }, RELEASE_AFTER_MS);

        waiting.push(entry);
    }

    function stop(form) {
        var entry = entryFor(form);

        if (!entry) {
            return;
        }

        window.clearTimeout(entry.timer);

        entry.buttons.forEach(function (item) {
            item.button.disabled = item.wasDisabled;
            item.button.classList.remove('is-busy', 'is-loading');

            var spinner = item.button.querySelector('.form-busy-spinner');

            if (spinner) {
                spinner.parentNode.removeChild(spinner);
            }
        });

        form.removeAttribute('data-busy');
        form.removeAttribute('aria-busy');

        var line = form.querySelector('.form-busy-status');
        var hadFocus = line && document.activeElement === line;

        if (line) {
            line.textContent = '';
            line.parentNode.removeChild(line);
        }

        // give focus back to where it came from rather than dropping it
        if (hadFocus && entry.focused && !entry.focused.disabled) {
            entry.focused.focus();
        }

        waiting.splice(waiting.indexOf(entry), 1);
    }

    function stopAll() {
        waiting.slice().forEach(function (entry) {
            stop(entry.form);
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!form || form.tagName !== 'FORM') {
            return;
        }

        // a handler of the form's own took the request over: it owns the state
        if (event.defaultPrevented) {
            return;
        }

        if (entryFor(form)) {
            event.preventDefault();
            return;
        }

        start(form);
    }, false);

    // a page restored from the back/forward cache comes back exactly as it was
    // left, buttons included. No unload handler here on purpose: registering one
    // keeps Firefox and Safari from caching the page in the first place.
    window.addEventListener('pageshow', stopAll);

    // a request that cannot leave at all, because the connection went away,
    // fails instead of answering: release the button so she can try again
    window.addEventListener('offline', stopAll);

    window.FormBusy = {start: start, stop: stop, stopAll: stopAll};
})();
