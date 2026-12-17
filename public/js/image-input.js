/*
 * The image field: say what was picked, before it is saved.
 * Path: public/js/image-input.js
 *
 * A file input keeps its "choose file" text after a pick, so a chosen file looks
 * exactly like no file at all. Every [data-image-input] on the page gets the same
 * behaviour here, which is why the add and the edit dialog, and both dashboards,
 * need no script of their own:
 *
 * 1. The chosen file's name replaces the label text, and an image is shown as a
 *    thumbnail straight away from a blob URL, so nothing waits for the save.
 *
 * 2. The change is announced: a polite status line inside the field holds the
 *    sentence, and a file that is not an image gets a visible error instead of a
 *    broken thumbnail. The pick stays on the input either way, so the form still
 *    posts the file the person chose.
 *
 * 2b. A file over the size the server accepts is refused here, with the size and
 *    the limit in the sentence. The limit comes from the field, which reads it
 *    from the same constant the validation rule does, so a 3 MB photo is answered
 *    at once instead of uploading for a minute to be refused. The server still
 *    decides: with the script off the form posts and the rule answers.
 *
 * 3. Clearing puts the field back to the image already saved, if there is one,
 *    and forgets the blob URL rather than leaking it.
 *
 * An edit dialog that fills itself from a table row calls ImageInput.setSaved()
 * with that row's picture, so the field opens showing what is stored.
 */
(function () {
    'use strict';

    var fields = {};

    function labelFor(input) {
        var wrap = input.parentNode;

        return wrap ? wrap.querySelector('.custom-file-label') : null;
    }

    function build(root) {
        var id = root.getAttribute('data-image-id');
        var input = document.getElementById(id);

        if (!input) {
            return null;
        }

        var field = {
            id: id,
            root: root,
            input: input,
            label: labelFor(input),
            preview: document.getElementById(id + '-preview'),
            thumb: document.getElementById(id + '-thumb'),
            name: document.getElementById(id + '-name'),
            clear: root.querySelector('[data-image-clear]'),
            status: document.getElementById(id + '-status'),
            error: document.getElementById(id + '-error'),
            chosen: root.getAttribute('data-msg-chosen') || '',
            cleared: root.getAttribute('data-msg-cleared') || '',
            notImage: root.getAttribute('data-msg-not-image') || '',
            tooBig: root.getAttribute('data-msg-too-big') || '',
            maxBytes: parseInt(root.getAttribute('data-max-bytes'), 10) || 0,
            savedSrc: '',
            savedName: '',
            objectUrl: null
        };

        // a field rendered for an existing row already carries its picture
        if (field.preview && field.preview.classList.contains('is-visible') && field.thumb) {
            field.savedSrc = field.thumb.getAttribute('src') || '';
            field.savedName = field.name ? field.name.textContent : '';
        }

        return field;
    }

    function release(field) {
        if (field.objectUrl) {
            URL.revokeObjectURL(field.objectUrl);
            field.objectUrl = null;
        }
    }

    function show(field, src, name) {
        if (!field.preview) {
            return;
        }

        if (field.thumb) {
            if (src) {
                field.thumb.setAttribute('src', src);
                field.thumb.setAttribute('alt', name || '');
            } else {
                field.thumb.removeAttribute('src');
                field.thumb.setAttribute('alt', '');
            }
        }

        if (field.name) {
            field.name.textContent = name || '';
        }

        field.preview.classList.toggle('is-visible', !!src);
    }

    function say(field, text) {
        if (field.status) {
            field.status.textContent = text || '';
        }
    }

    function fail(field, text) {
        if (!field.error) {
            return;
        }

        field.error.textContent = text || '';
        field.error.hidden = !text;
    }

    /* one decimal, the way the limit reads in the hint beside the field */
    function megabytes(bytes) {
        return Math.round((bytes / 1048576) * 10) / 10;
    }

    function defaultLabel(field) {
        return field.label ? (field.label.getAttribute('data-default') || field.label.textContent) : '';
    }

    function backToSaved(field) {
        release(field);
        fail(field, '');
        field.input.value = '';

        if (field.label) {
            field.label.textContent = defaultLabel(field);
        }

        show(field, field.savedSrc, field.savedName);
    }

    function picked(field) {
        var file = field.input.files && field.input.files[0];

        fail(field, '');

        if (!file) {
            backToSaved(field);
            say(field, field.cleared);
            return;
        }

        // a file that is not an image would only give a broken thumbnail
        if (file.type.indexOf('image/') !== 0) {
            release(field);
            show(field, field.savedSrc, field.savedName);

            if (field.label) {
                field.label.textContent = defaultLabel(field);
            }

            field.input.value = '';
            // one sentence, in one place: the error line is the alert a screen
            // reader hears, so the status line is cleared rather than repeating it
            fail(field, field.notImage);
            say(field, '');
            return;
        }

        // too large to be accepted: say the size and the limit now, and keep the
        // field on the picture that is already saved
        if (field.maxBytes && file.size > field.maxBytes) {
            release(field);
            show(field, field.savedSrc, field.savedName);

            if (field.label) {
                field.label.textContent = defaultLabel(field);
            }

            field.input.value = '';

            var tooBig = field.tooBig
                .replace(':size', megabytes(file.size))
                .replace(':limit', megabytes(field.maxBytes));

            fail(field, tooBig);
            say(field, '');
            return;
        }

        if (field.label) {
            field.label.textContent = file.name;
        }

        release(field);
        field.objectUrl = URL.createObjectURL(file);
        show(field, field.objectUrl, file.name);
        say(field, field.chosen.replace(':name', file.name));
    }

    function wire(field) {
        field.input.addEventListener('change', function () {
            picked(field);
        });

        if (field.clear) {
            field.clear.addEventListener('click', function () {
                backToSaved(field);
                say(field, field.cleared);
            });
        }
    }

    function setSaved(id, src, name) {
        var field = fields[id];

        if (!field) {
            return;
        }

        release(field);
        fail(field, '');
        field.input.value = '';
        field.savedSrc = src || '';
        field.savedName = name || '';

        if (field.label) {
            field.label.textContent = defaultLabel(field);
        }

        show(field, field.savedSrc, field.savedName);
        say(field, '');
    }

    function reset(id) {
        setSaved(id, '', '');
    }

    Array.prototype.slice.call(document.querySelectorAll('[data-image-input]')).forEach(function (root) {
        var field = build(root);

        if (field) {
            fields[field.id] = field;
            wire(field);
        }
    });

    window.ImageInput = {setSaved: setSaved, reset: reset};
})();
