(function () {
    'use strict';

    var tagIcon = '' +
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<path d="M20.59 13.41 11 23H4v-7l9.59-9.59a2 2 0 0 1 2.82 0l4.18 4.18a2 2 0 0 1 0 2.82Z"></path>' +
            '<path d="M7.5 7.5h.01"></path>' +
        '</svg>';

    var printerIcon = '' +
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<path d="M6 9V3h12v6"></path>' +
            '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>' +
            '<path d="M6 14h12v7H6z"></path>' +
            '<path d="M18 12h.01"></path>' +
        '</svg>';

    function upgradeIcons() {
        if (!document.body.classList.contains('tdt-muc-in-v141')) return;

        var quickIcons = document.querySelectorAll('.tdt-muc-in-chip__dot');
        for (var i = 0; i < quickIcons.length; i += 1) {
            var icon = quickIcons[i];
            icon.classList.add('tdt-muc-in-chip__icon');
            icon.innerHTML = tagIcon;
        }

        var introIcon = document.querySelector('.tdt-muc-in-intro__icon');
        if (introIcon) {
            introIcon.classList.add('tdt-muc-in-intro__icon--svg');
            introIcon.innerHTML = printerIcon;
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', upgradeIcons, { once: true });
    } else {
        upgradeIcons();
    }
}());
