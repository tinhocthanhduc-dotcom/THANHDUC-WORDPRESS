(function () {
    'use strict';

    function markReady() {
        var body = document.body;
        if (!body || !body.classList.contains('tdt-single-product')) return;

        var main = document.querySelector('.product-main');
        if (main) main.classList.add('tdt-single-product-ready');

        var image = document.querySelector(
            '.product-gallery .woocommerce-product-gallery__image:first-child img,' +
            '.product-gallery img.wp-post-image,' +
            '.product-gallery .product-gallery-slider img'
        );

        if (image) {
            image.setAttribute('loading', 'eager');
            image.setAttribute('fetchpriority', 'high');
            image.setAttribute('decoding', 'async');
        }

        var galleryImages = document.querySelectorAll('.product-gallery img');
        for (var i = 1; i < galleryImages.length; i += 1) {
            if (!galleryImages[i].hasAttribute('loading')) {
                galleryImages[i].setAttribute('loading', 'lazy');
            }
            galleryImages[i].setAttribute('decoding', 'async');
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', markReady, { once: true });
    } else {
        markReady();
    }
}());
