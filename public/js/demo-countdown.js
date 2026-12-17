/*
 * The countdown in the demo banner.
 * Path: public/js/demo-countdown.js
 *
 * The banner says how long the samples have left, and this ticks that number
 * down once a second so it does not go stale in a tab left open. It only changes
 * text: nothing reloads, because a visitor may be part-way through an attempt and
 * losing it would be worse than a number that reaches zero. At zero it says the
 * samples are being replaced any moment now and stops.
 */
(function () {
    'use strict';

    var line = document.querySelector('[data-demo-countdown]');

    if (!line) {
        return;
    }

    var left = parseInt(line.getAttribute('data-demo-countdown'), 10);
    var template = line.getAttribute('data-msg-countdown') || ':time';
    var due = line.getAttribute('data-msg-due') || '';

    if (isNaN(left)) {
        return;
    }

    function clock(seconds) {
        var minutes = Math.floor(seconds / 60);
        var rest = seconds % 60;

        return minutes + ':' + (rest < 10 ? '0' : '') + rest;
    }

    function draw() {
        if (left <= 0) {
            line.textContent = due;
            window.clearInterval(timer);
            return;
        }

        line.textContent = template.replace(':time', clock(left));
        left -= 1;
    }

    var timer = window.setInterval(draw, 1000);
    draw();
})();
