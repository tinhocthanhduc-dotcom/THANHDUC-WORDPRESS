(function () {
    'use strict';

    var HERO_LABELS = [
        { key: '/muc-hp/', label: 'Xem mực in HP' },
        { key: '/muc-in-epson/', label: 'Xem mực in Epson' },
        { key: '/muc-in-brother/', label: 'Xem mực in Brother' },
        { key: '/may-in-cu/', label: 'Xem máy in cũ' },
        { key: '/may-in-canon/', label: 'Xem máy in Canon' }
    ];

    function heroLabel(href) {
        for (var i = 0; i < HERO_LABELS.length; i += 1) {
            if ((href || '').indexOf(HERO_LABELS[i].key) !== -1) {
                return HERO_LABELS[i].label;
            }
        }
        return 'Xem sản phẩm Thành Đức';
    }

    function hasAccessibleName(link) {
        if (!link) return false;
        if ((link.getAttribute('aria-label') || '').trim()) return true;
        if ((link.getAttribute('title') || '').trim()) return true;
        if ((link.textContent || '').trim()) return true;

        var image = link.querySelector('img');
        return !!(image && (image.getAttribute('alt') || '').trim());
    }

    function syncHeroAccessibility() {
        var hero = document.querySelector('.tdt-home-hero-slider');
        if (!hero) return;

        var cells = hero.querySelectorAll('.flickity-slider > *');
        cells.forEach(function (cell) {
            var link = cell.querySelector('a[href]');
            if (!link) return;

            if (!hasAccessibleName(link)) {
                link.setAttribute('aria-label', heroLabel(link.href));
            }

            if (cell.getAttribute('aria-hidden') === 'true') {
                link.setAttribute('tabindex', '-1');
            } else if (link.getAttribute('tabindex') === '-1') {
                link.removeAttribute('tabindex');
            }
        });
    }

    function getFlickityInstance(slider) {
        if (!slider) return null;

        if (window.Flickity && typeof window.Flickity.data === 'function') {
            var direct = window.Flickity.data(slider);
            if (direct) return direct;
        }

        if (window.jQuery) {
            var jq = window.jQuery(slider);
            return jq.data('flickity') || window.jQuery.data(slider, 'flickity') || null;
        }

        return null;
    }

    function stabilizeMobileHero() {
        if (!window.matchMedia || !window.matchMedia('(max-width: 640px)').matches) {
            return true;
        }

        var slider = document.querySelector('.tdt-home-hero-slider .slider');
        if (!slider) return false;
        if (slider.dataset.tdtMobileStable === '1') return true;

        var flkty = getFlickityInstance(slider);
        if (!flkty) return false;

        if (typeof flkty.stopPlayer === 'function') {
            flkty.stopPlayer();
        }
        if (flkty.options) {
            flkty.options.autoPlay = false;
        }
        if (typeof flkty.select === 'function') {
            flkty.select(0, false, true);
        }

        slider.dataset.tdtMobileStable = '1';
        syncHeroAccessibility();
        return true;
    }

    function normalizeNewsHeadingOrder() {
        document.querySelectorAll('.tdt-news-card h5.post-title').forEach(function (oldHeading) {
            var newHeading = document.createElement('h4');
            Array.prototype.slice.call(oldHeading.attributes).forEach(function (attr) {
                newHeading.setAttribute(attr.name, attr.value);
            });

            while (oldHeading.firstChild) {
                newHeading.appendChild(oldHeading.firstChild);
            }
            oldHeading.parentNode.replaceChild(newHeading, oldHeading);
        });
    }

    function observeHero() {
        var hero = document.querySelector('.tdt-home-hero-slider .flickity-slider');
        if (!hero || hero.dataset.tdtA11yObserved === '1') return;

        hero.dataset.tdtA11yObserved = '1';
        new MutationObserver(function () {
            syncHeroAccessibility();
        }).observe(hero, {
            subtree: false,
            attributes: true,
            attributeFilter: ['aria-hidden', 'class']
        });
    }

    function run() {
        if (!document.body.classList.contains('home')) return;
        syncHeroAccessibility();
        normalizeNewsHeadingOrder();
        observeHero();
        stabilizeMobileHero();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', run, { once: true });

    [100, 300, 700, 1200].forEach(function (delay) {
        window.setTimeout(function () {
            if (!document.querySelector('.tdt-home-hero-slider .slider[data-tdt-mobile-stable="1"]')) {
                run();
            }
        }, delay);
    });
}());
