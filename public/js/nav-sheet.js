/*
 * The phone drawer.
 * Path: public/js/nav-sheet.js
 *
 * The theme's menu button only toggled a class, which left the drawer with a
 * floating cross and a page that could still scroll behind it. This is the whole
 * behaviour of the sheet: the button opens it, the sheet's own control closes it,
 * a tap on the backdrop closes it, Escape closes it, and while it is open the page
 * behind does not move. Focus goes into the sheet when it opens and back to the
 * button when it closes, so a keyboard or a screen reader is not left behind it.
 *
 * The sheet is a phone-only shape; on a wide screen none of this runs, and the
 * navigation is the row of links it always was.
 */
(function () {
    'use strict';

    var BREAKPOINT = 767;

    var header = document.getElementById('header');
    var nav = document.getElementById('nav');

    if (!header || !nav) {
        return;
    }

    var toggle = header.querySelector('.navbar-toggle');
    var closeButton = nav.querySelector('[data-nav-close]');
    var backdrop = document.querySelector('[data-nav-backdrop]');
    var lastFocus = null;

    function isOpen() {
        return header.classList.contains('nav-collapse');
    }

    function setOpen(open) {
        header.classList.toggle('nav-collapse', open);
        document.documentElement.classList.toggle('nav-open', open);
        document.body.classList.toggle('nav-open', open);

        if (toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        if (open) {
            lastFocus = document.activeElement;

            if (closeButton) {
                closeButton.focus();
            }

            return;
        }

        if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }

        lastFocus = null;
    }

    if (toggle) {
        toggle.addEventListener('click', function (event) {
            event.preventDefault();
            setOpen(!isOpen());
        });
    }

    if (closeButton) {
        closeButton.addEventListener('click', function () {
            setOpen(false);
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setOpen(false);
        });
    }

    // a row that leads somewhere closes the sheet on its way; the page it opens is
    // the next thing the reader sees, not a drawer still standing over it
    nav.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a') : null;

        if (link && isOpen() && link.getAttribute('href') !== '#') {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if ((event.key === 'Escape' || event.key === 'Esc') && isOpen()) {
            setOpen(false);
        }
    });

    // turning the phone back to a wide screen leaves the row of links as it is, so
    // the sheet's state is cleared rather than left open behind a hidden drawer
    window.addEventListener('resize', function () {
        if (window.innerWidth > BREAKPOINT && isOpen()) {
            setOpen(false);
        }
    });
})();
