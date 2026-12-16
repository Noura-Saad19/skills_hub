(function () {
    'use strict';

    var link = document.querySelector('[data-exam-exit]');
    var dialog = document.getElementById('exam-exit-dialog');

    // The annotated link still works without JavaScript or dialog support.
    if (!link || !dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    link.addEventListener('click', function (event) {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        dialog.showModal();
    });

    dialog.addEventListener('close', function () {
        link.focus();
    });
})();
