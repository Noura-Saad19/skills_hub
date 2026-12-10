/*
 * Dashboard list forms: the edit modal on the category and skill lists.
 * Path: public/admin/js/skills-hub.js
 *
 * Two jobs, both driven by markup so no page needs its own script:
 *
 * 1. Clicking a row's edit button copies that row's data-* values into the
 *    modal's fields. data-name-en fills #edit-form-name-en, data-cat-id fills
 *    #edit-form-cat-id, and so on: each key becomes edit-form-<key in kebab
 *    case>. A key with no matching field is ignored, so a page can carry extra
 *    data on the button without anything breaking.
 *
 * 2. When the server rejects an edit, it re-renders the modal with the typed
 *    values inside the fields and the modal marked data-open-on-load, plus the
 *    row id in the hidden field. The page then opens that modal on load, so the
 *    admin lands back on what they were doing and submitting again targets the
 *    same row. With no old input the attribute is absent and nothing opens.
 */
(function () {
    'use strict';

    function fieldFor(key) {
        var kebab = key.replace(/[A-Z]/g, function (letter) {
            return '-' + letter.toLowerCase();
        });

        return document.getElementById('edit-form-' + kebab);
    }

    document.querySelectorAll('.edit-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            Object.keys(button.dataset).forEach(function (key) {
                if (key === 'toggle' || key === 'target') {
                    return;
                }

                var field = fieldFor(key);

                // a file input cannot be filled from data, and its own component
                // below opens with the row's picture instead
                if (field && field.type !== 'file') {
                    field.value = button.dataset[key];
                }
            });

            if (window.ImageInput) {
                window.ImageInput.setSaved('edit-form-img', button.dataset.imgUrl || '', button.dataset.img || '');
            }
        });
    });

    /* A rejected create or edit has to be visible. The page marks the dialog it
       belongs to with data-open-on-load; when a page forgets to, the dialog that
       holds the error alert is opened instead, so a rejection is never silent. */
    var reopened = document.querySelector('.modal[data-open-on-load]');

    if (!reopened) {
        Array.prototype.slice.call(document.querySelectorAll('.modal')).forEach(function (modal) {
            if (!reopened && modal.querySelector('.alert-danger')) {
                reopened = modal;
            }
        });
    }

    if (reopened && window.jQuery) {
        window.jQuery(reopened).modal('show');

        var alert = reopened.querySelector('.alert-danger');

        if (alert) {
            alert.setAttribute('tabindex', '-1');
            alert.focus();
        }
    }
})();
