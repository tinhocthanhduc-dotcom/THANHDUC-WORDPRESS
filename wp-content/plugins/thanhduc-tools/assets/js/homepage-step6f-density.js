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
        if (!document.body.classList.contains('home')) return false;

        var wrap = document.querySelector('.tdt-news-title-wrap');
        if (!wrap) return false;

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

            return true;
        }

        if (oldHeading) {
            var oldText = normalize(oldHeading.textContent);
            if (oldText.indexOf('TIN TỨC') !== -1 && oldText.indexOf('SỰ KIỆN') !== -1) {
                oldHeading.textContent = 'Tin tức - Sự kiện';
            }
            return true;
        }

        return false;
    }

    function run() {
        if (normalizeNewsHeading()) {
            document.dispatchEvent(new CustomEvent('tdt:news-heading-ready'));
        }
    }

    document.addEventListener('tdt:news-ready', run);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            if (document.querySelector('.tdt-news-title-wrap')) run();
        }, { once: true });
    } else if (document.querySelector('.tdt-news-title-wrap')) {
        run();
    }
}());
