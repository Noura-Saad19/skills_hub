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

    /* The dialog a form sits in, when it sits in one. A save started from a
       modal must not leave the person able to walk out of it: the request would
       land on a page they had already left, with no sign of what it did. */
    function modalFor(form) {
        var node = form.parentNode;

        while (node && node.nodeType === 1) {
            if (node.classList && node.classList.contains('modal')) {
                return node;
            }

            node = node.parentNode;
        }

        return null;
    }

    var DISMISS = '[data-dismiss="modal"], .modal-header .close, .modal-content > .close';

    function lockModal(entry) {
        var modal = modalFor(entry.form);

        if (!modal) {
            return;
        }

        entry.modal = modal;
        entry.dismissers = Array.prototype.slice.call(modal.querySelectorAll(DISMISS)).map(function (element) {
            var wasDisabled = element.disabled;

            element.disabled = true;
            element.setAttribute('aria-disabled', 'true');

            return {element: element, wasDisabled: wasDisabled};
        });

        modal.setAttribute('data-busy-locked', '1');
        modal.setAttribute('aria-busy', 'true');

        /* Esc and a backdrop click belong to the theme's modal, so the guard is a
           capture listener that runs before it, plus the event it fires. */
        entry.blockKeys = function (event) {
            if (event.key === 'Escape' || event.key === 'Esc') {
                event.preventDefault();
                event.stopPropagation();
            }
        };

        entry.blockClicks = function (event) {
            var target = event.target;
            var dismiss = target && target.closest ? target.closest(DISMISS) : null;

            if (target === modal || (dismiss && modal.contains(dismiss))) {
                event.preventDefault();
                event.stopPropagation();
            }
        };

        document.addEventListener('keydown', entry.blockKeys, true);
        document.addEventListener('click', entry.blockClicks, true);

        if (window.jQuery) {
            entry.jqueryHide = function (event) {
                event.preventDefault();
            };

            window.jQuery(modal).on('hide.bs.modal.skillsBusy', entry.jqueryHide);
        }
    }

    function unlockModal(entry) {
        var modal = entry.modal;

        if (!modal) {
            return;
        }

        (entry.dismissers || []).forEach(function (item) {
            item.element.disabled = item.wasDisabled;
            item.element.removeAttribute('aria-disabled');
        });

        modal.removeAttribute('data-busy-locked');
        modal.removeAttribute('aria-busy');

        document.removeEventListener('keydown', entry.blockKeys, true);
        document.removeEventListener('click', entry.blockClicks, true);

        if (window.jQuery && entry.jqueryHide) {
            window.jQuery(modal).off('hide.bs.modal.skillsBusy', entry.jqueryHide);
        }

        entry.modal = null;
        entry.dismissers = [];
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

        // the dialog, if there is one, holds until the request ends or the
        // timer above gives up on it, so a hung request never traps her
        lockModal(entry);
        blockNavigation(entry);

        waiting.push(entry);
    }

    /* A full-page form has a way out beside its save button: the back link. It
       must not work while the request is in flight, or the save lands on a page
       she has already left. */
    function blockNavigation(entry) {
        entry.blocked = Array.prototype.slice.call(document.querySelectorAll('[data-busy-block]')).map(function (element) {
            var state = {
                element: element,
                wasDisabled: element.disabled,
                wasAria: element.getAttribute('aria-disabled'),
                wasTabindex: element.getAttribute('tabindex'),
                block: function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                }
            };

            element.classList.add('is-busy-blocked');
            element.setAttribute('aria-disabled', 'true');
            element.setAttribute('tabindex', '-1');

            if ('disabled' in element) {
                element.disabled = true;
            }

            element.addEventListener('click', state.block, true);

            return state;
        });
    }

    function unblockNavigation(entry) {
        (entry.blocked || []).forEach(function (state) {
            state.element.classList.remove('is-busy-blocked');
            state.element.removeEventListener('click', state.block, true);

            if (state.wasAria === null) {
                state.element.removeAttribute('aria-disabled');
            } else {
                state.element.setAttribute('aria-disabled', state.wasAria);
            }

            if (state.wasTabindex === null) {
                state.element.removeAttribute('tabindex');
            } else {
                state.element.setAttribute('tabindex', state.wasTabindex);
            }

            if ('disabled' in state.element) {
                state.element.disabled = state.wasDisabled;
            }
        });

        entry.blocked = [];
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

        unlockModal(entry);
        unblockNavigation(entry);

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
