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
 * 2. The state is always undone: when the server answers with a validation
 *    error the page is rendered again with fresh markup, a restore from the
 *    back/forward cache re-runs the page, and a form that somehow never comes
 *    back is released by a timer, so a button can never stay dead.
 *
 * 3. A form that manages its own request (the search boxes fetch and swap the
 *    results in place) calls FormBusy.start/stop itself, so there is still only
 *    one implementation of "this is waiting".
 *
 * A form opts out with data-busy="off" when its submit does no work at all,
 * such as the sidebar filter that only hides rows in the browser.
 */
(function () {
    'use strict';

    var STYLE_ID = 'form-busy-style';
    var RELEASE_AFTER_MS = 30000;
    var waiting = [];

    function injectStyle() {
        if (document.getElementById(STYLE_ID)) {
            return;
        }

        var style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent =
            '.form-busy-spinner{display:inline-block;width:13px;height:13px;margin-inline-start:8px;' +
            'vertical-align:-2px;border:2px solid currentColor;border-top-color:transparent;' +
            'border-radius:50%;animation:form-busy-turn .7s linear infinite}' +
            '@keyframes form-busy-turn{to{transform:rotate(360deg)}}' +
            '.is-busy{cursor:progress;opacity:.75}' +
            '@media (prefers-reduced-motion:reduce){.form-busy-spinner{animation-duration:2s}}';
        document.head.appendChild(style);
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

    function start(form) {
        if (!form || form.tagName !== 'FORM' || form.getAttribute('data-busy') === 'off') {
            return;
        }

        if (entryFor(form)) {
            return;
        }

        injectStyle();

        var entry = {form: form, buttons: [], timer: null};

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

        entry.timer = window.setTimeout(function () {
            stop(form);
        }, RELEASE_AFTER_MS);

        form.setAttribute('data-busy', '1');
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
    // left, buttons included
    window.addEventListener('pageshow', stopAll);
    window.addEventListener('unload', stopAll);

    window.FormBusy = {start: start, stop: stop, stopAll: stopAll};
})();
