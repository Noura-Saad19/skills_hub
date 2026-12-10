/*
 * Browser validation messages follow the browser's own language, so an Arabic
 * page would still say "Please fill out this field." in Chrome's English. Each
 * required field gets the app's translation for the two states these forms can
 * hit; anything else keeps the browser's own message.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    var required = root.getAttribute('data-msg-required');
    var invalidEmail = root.getAttribute('data-msg-email');

    function messageFor(field) {
        var validity = field.validity;

        if (!validity) {
            return '';
        }

        if (validity.valueMissing && required) {
            return required;
        }

        if (validity.typeMismatch && field.type === 'email' && invalidEmail) {
            return invalidEmail;
        }

        return '';
    }

    function wire(field) {
        field.addEventListener('invalid', function () {
            field.setCustomValidity(messageFor(field));
        });

        // Clearing on both events keeps the field usable: a custom message left
        // in place would keep a corrected field invalid.
        field.addEventListener('input', function () {
            field.setCustomValidity('');
        });

        field.addEventListener('change', function () {
            field.setCustomValidity('');
        });
    }

    function init() {
        var fields = document.querySelectorAll('form [required]');

        for (var i = 0; i < fields.length; i++) {
            wire(fields[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
