(function () {
    'use strict';

    function normalize(value) {
        return (value || '')
            .replace(/[–—]/g, '-')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function normalizeNewsHeading() {
        if (!document.body.classList.contains('home')) return;

        var wrap = document.querySelector('.tdt-news-title-wrap');
        if (!wrap) return;

        var oldHeading = wrap.querySelector('.tdt-news-heading');
        var main = wrap.querySelector('.section-title-main');

        if (main) {
            if (oldHeading && oldHeading !== main) {
                oldHeading.classList.remove('tdt-news-heading');
            }

            main.classList.add('tdt-news-heading');

            var text = normalize(main.textContent);
            if (text.indexOf('TIN TỨC') !== -1 && text.indexOf('SỰ KIỆN') !== -1) {
                main.textContent = 'Tin tức - Sự kiện';
            }
        } else if (oldHeading) {
            var oldText = normalize(oldHeading.textContent);
            if (oldText.indexOf('TIN TỨC') !== -1 && oldText.indexOf('SỰ KIỆN') !== -1) {
                oldHeading.textContent = 'Tin tức - Sự kiện';
            }
        }
    }

    function run() {
        normalizeNewsHeading();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }

    window.setTimeout(run, 500);
    window.setTimeout(run, 1100);
    window.setTimeout(run, 2000);
}());
