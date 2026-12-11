/**
 * Saving exam answers as they are picked.
 *
 * Path: public/js/exam-autosave.js
 *
 * Answers used to live only in the browser until the form was submitted, so a
 * closed tab, a dropped connection or a dead battery threw the whole attempt
 * away. Every choice now goes to the server in the background, and the page
 * draws the saved answers back when the student returns.
 *
 * Requests go one at a time on purpose. Two saves for the same question in
 * flight together can land in either order, and the older choice would then be
 * the one kept.
 *
 * When the page is hidden or unloaded, anything still waiting is sent with
 * sendBeacon, which survives the navigation that fetch does not.
 *
 * With JavaScript off the form still posts and is still graded: the save is a
 * convenience, not the mechanism.
 */
(function () {
    'use strict';

    var panel = document.querySelector('[data-exam-autosave]');

    if (!panel || !window.fetch) {
        return;
    }

    var url = panel.getAttribute('data-exam-autosave');
    var token = panel.getAttribute('data-exam-autosave-token') || '';
    var status = document.querySelector('[data-exam-autosave-status]');
    var waiting = {};   // question id => the choice that has not been confirmed yet
    var tries = {};     // question id => how many times this choice has been sent
    var sending = false;
    var MAX_TRIES = 3;

    function say(text, state) {
        if (!status) {
            return;
        }

        status.textContent = text || '';
        status.setAttribute('data-state', state || '');
    }

    function body(questionId, choice) {
        var data = new FormData();
        data.append('question_id', questionId);
        data.append('choice', choice);
        data.append('_token', token);

        return data;
    }

    function post(questionId, choice) {
        return window.fetch(url, {
            method: 'POST',
            body: body(questionId, choice),
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).then(function (response) {
            return response.json().catch(function () {
                return { ok: false, message: panel.getAttribute('data-msg-failed') };
            });
        });
    }

    function flush() {
        if (sending) {
            return;
        }

        var ids = Object.keys(waiting);

        if (!ids.length) {
            return;
        }

        var questionId = ids[0];
        var choice = waiting[questionId];

        sending = true;
        say(panel.getAttribute('data-msg-saving'), 'saving');

        post(questionId, choice).then(function (data) {
            sending = false;

            if (!data || !data.ok) {
                // the attempt is over, so there is nothing left to keep: the next
                // page view says why
                delete waiting[questionId];
                say((data && data.message) || panel.getAttribute('data-msg-failed'), 'failed');
                flush();
                return;
            }

            if (String(waiting[questionId]) === String(choice)) {
                delete waiting[questionId];
                delete tries[questionId];
            }

            if (Object.keys(waiting).length) {
                flush();
            } else {
                say(panel.getAttribute('data-msg-saved'), 'saved');
            }
        }).catch(function () {
            // a dropped connection: the choice stays queued and is sent again
            sending = false;
            tries[questionId] = (tries[questionId] || 1) + 1;

            if (tries[questionId] > MAX_TRIES) {
                say(panel.getAttribute('data-msg-failed'), 'failed');
                return;
            }

            say(panel.getAttribute('data-msg-failed'), 'failed');
            window.setTimeout(flush, 5000);
        });
    }

    panel.addEventListener('change', function (event) {
        var input = event.target;

        if (!input || input.type !== 'radio' || !input.name || input.name.indexOf('answers[') !== 0) {
            return;
        }

        var questionId = input.getAttribute('data-exam-answer');

        if (!questionId) {
            return;
        }

        waiting[questionId] = input.value;
        tries[questionId] = 1;
        flush();
    });

    function sendRest() {
        var ids = Object.keys(waiting);

        if (!ids.length || !navigator.sendBeacon) {
            return;
        }

        ids.forEach(function (questionId) {
            navigator.sendBeacon(url, body(questionId, waiting[questionId]));
        });

        waiting = {};
    }

    window.addEventListener('pagehide', sendRest);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            sendRest();
        }
    });
})();
