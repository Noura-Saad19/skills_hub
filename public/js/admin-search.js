/*
 * The clear button of a dashboard search.
 * Path: public/js/admin-search.js
 *
 * It appears once there is something to clear, and it is a link back to the
 * list's own address: pressing it is the same request an empty search makes, so
 * the list comes back whole. Without this script the button is still a link that
 * reloads every row; only its appearance while typing is lost.
 */
(function () {
    'use strict';

    function buttonOf(input) {
        var field = input.closest('.admin-search__field');

        return field ? field.querySelector('[data-admin-search-clear]') : null;
    }

    document.addEventListener('input', function (event) {
        var input = event.target;

        if (!input.classList || !input.classList.contains('form-control') || !input.closest('.admin-search__field')) {
            return;
        }

        var button = buttonOf(input);

        if (button) {
            button.hidden = input.value === '';
        }
    });
})();
