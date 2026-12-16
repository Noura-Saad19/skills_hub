/**
 * The confirmation before an exam is handed in.
 *
 * Path: public/js/exam-submit.js
 *
 * Submitting used to be one click with nothing in between: a student could send
 * an attempt with half the questions blank and only find out on the result page,
 * and a submission the server refused came back to the same page looking
 * untouched. The button now opens a confirmation that counts the questions with
 * no answer chosen, and only sends the form when the student says so.
 *
 * The button is an ordinary submit button for the exam form, so a browser with
 * no JavaScript sends the attempt itself; this script only puts the confirmation
 * in front of that. The confirmation is the same native dialog the way out uses,
 * so both behave alike: Escape closes it, and the focus goes back to the button.
 */
(function () {
    'use strict';

    var trigger = document.querySelector('[data-exam-submit]');
    var dialog = document.getElementById('exam-submit-dialog');
    var form = document.getElementById('exam-submit-form');

    // nothing to confirm with: the browser's own submit on the button is still
    // the way through, which is what happens with the script off
    if (!trigger || !dialog || !form || typeof dialog.showModal !== 'function') {
        return;
    }

    var summary = dialog.querySelector('[data-exam-submit-summary]');
    var radios = Array.prototype.slice.call(
        document.querySelectorAll('input[type="radio"][form="exam-submit-form"]')
    );

    function unansweredCount() {
        var names = {};
        var answered = {};

        radios.forEach(function (input) {
            names[input.name] = true;

            if (input.checked) {
                answered[input.name] = true;
            }
        });

        return Object.keys(names).filter(function (name) {
            return !answered[name];
        }).length;
    }

    function open() {
        var left = unansweredCount();

        summary.textContent = left > 0
            ? trigger.getAttribute('data-unanswered').replace(':count', left)
            : trigger.getAttribute('data-confirm');

        dialog.showModal();
    }

    trigger.addEventListener('click', function (event) {
        // a click with a modifier is the visitor opening the page elsewhere, so
        // the browser keeps its own behaviour and the form is not sent here
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        open();
    });

    // Enter in a field or on a radio sends a form without a click. It asks the
    // same question as the button rather than going straight through.
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        open();
    });

    dialog.addEventListener('close', function () {
        // form.submit() does not fire the submit event above, so this is the one
        // path that actually sends the attempt
        if (dialog.returnValue === 'send') {
            form.submit();

            return;
        }

        trigger.focus();
    });
})();
