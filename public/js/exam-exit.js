/**
 * Leaving the exam page on purpose.
 *
 * Path: public/js/exam-exit.js
 *
 * The exam page used to carry a button labelled cancel that ran history.back().
 * It looked like it ended the attempt and did nothing at all: the attempt stayed
 * open on the server with its clock running. The control is now a plain link to
 * the exam page, and this script only asks before following it.
 *
 * With JavaScript off the link still works, which is the point: it leaves the
 * page and says nothing it cannot keep.
 */
(function () {
    'use strict';

    Array.prototype.slice.call(document.querySelectorAll('[data-exam-exit]')).forEach(function (link) {
        link.addEventListener('click', function (event) {
            var question = link.getAttribute('data-confirm');

            if (question && !window.confirm(question)) {
                event.preventDefault();
            }
        });
    });
})();
