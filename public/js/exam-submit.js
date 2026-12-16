/**
 * The confirmation before an exam is handed in.
 *
 * Path: public/js/exam-submit.js
 *
 * Submitting used to be one click with nothing in between: a student could
 * send an attempt with half the questions blank and only find out on the
 * result page, and a submission the server refused came back to the same page
 * looking untouched. The button now opens a confirmation that counts the
 * questions with no answer chosen, and only sends the form when the student
 * says so.
 *
 * The button is type="button" and this script submits the form, so with
 * JavaScript off the page still grades: the browser falls back to nothing
 * here, and the form is submitted by the browser's own behaviour on the
 * button it can see.
 */
(function () {
    'use strict';

    var trigger = document.querySelector('[data-exam-submit]');
    var modal = document.querySelector('[data-exam-submit-modal]');
    var form = document.getElementById('exam-submit-form');

    if (!trigger || !modal || !form) {
        return;
    }

    var summary = modal.querySelector('[data-exam-submit-summary]');
    var yes = modal.querySelector('[data-exam-submit-yes]');
    var no = modal.querySelector('[data-exam-submit-no]');
    var radios = Array.prototype.slice.call(form.querySelectorAll('input[type="radio"]'));
    var elsewhere = Array.prototype.slice.call(
        document.querySelectorAll('input[type="radio"][form="exam-submit-form"]')
    );

    function unansweredCount() {
        var answered = {};

        (radios.length ? radios : elsewhere).forEach(function (input) {
            if (input.checked) {
                answered[input.name] = true;
            }
        });

        var names = {};

        (radios.length ? radios : elsewhere).forEach(function (input) {
            names[input.name] = true;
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

        modal.hidden = false;
        yes.focus();
    }

    function close() {
        modal.hidden = true;
        trigger.focus();
    }

    trigger.addEventListener('click', open);
    no.addEventListener('click', close);
    yes.addEventListener('click', function () {
        modal.hidden = true;
        form.submit();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            close();
        }
    });
})();
