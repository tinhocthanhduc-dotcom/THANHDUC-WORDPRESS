(function () {
    'use strict';

    function neutralizeHeroHover() {
        if (!document.body.classList.contains('home')) return;

        var hero = document.querySelector('.tdt-home-hero-slider');
        if (!hero) return;

        var hoverNodes = hero.querySelectorAll('.has-hover');
        hoverNodes.forEach(function (node) {
            node.classList.remove('has-hover');
        });

        var effectNodes = hero.querySelectorAll(
            '.img, .img-inner, .img-inner img, .banner-bg, .banner-bg .bg, .fill.bg'
        );

        effectNodes.forEach(function (node) {
            node.style.setProperty('filter', 'none', 'important');
            node.style.setProperty('opacity', '1', 'important');
        });

        hero.querySelectorAll('[class]').forEach(function (node) {
            Array.prototype.slice.call(node.classList).forEach(function (className) {
                if (
                    className.indexOf('image-zoom') === 0 ||
                    className.indexOf('image-glow') === 0 ||
                    className.indexOf('image-color') === 0 ||
                    className.indexOf('hover-') === 0
                ) {
                    node.classList.remove(className);
                }
            });
        });
    }

    function run() {
        neutralizeHeroHover();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', run, { once: true });
}());
