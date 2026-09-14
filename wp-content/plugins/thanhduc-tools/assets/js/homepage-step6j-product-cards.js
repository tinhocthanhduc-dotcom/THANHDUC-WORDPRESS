(function () {
    'use strict';

    function normalize(value) {
        return (value || '')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function decorateCard(card) {
        if (!card || !card.querySelector) return;

        var price = card.querySelector('.price-wrapper .price, .price');
        var hasPrice = !!(price && normalize(price.textContent));
        card.classList.toggle('tdt-product-no-price', !hasPrice);

        var buttons = card.querySelectorAll(
            '.add-to-cart-button a.button, .box-text a.button, .box-text > a.button'
        );

        for (var i = 0; i < buttons.length; i += 1) {
            var button = buttons[i];
            var text = normalize(button.textContent);

            if (
                text === 'ĐỌC TIẾP' ||
                text === 'READ MORE' ||
                text === 'XEM THÊM'
            ) {
                button.textContent = 'Xem chi tiết';
                button.classList.add('tdt-product-cta--details');
            }
        }

        var image = card.querySelector('.box-image img');
        if (image) {
            image.setAttribute('decoding', 'async');
        }
    }

    function run() {
        if (!document.body.classList.contains('home')) return 0;

        var cards = document.querySelectorAll('.tdt-home-commerce-grid .product-small');
        if (!cards.length) {
            cards = document.querySelectorAll('body.home .product-small');
        }

        for (var i = 0; i < cards.length; i += 1) {
            decorateCard(cards[i]);
        }

        if (cards.length) {
            document.dispatchEvent(new CustomEvent('tdt:product-cards-ready'));
        }

        return cards.length;
    }

    document.addEventListener('tdt:commerce-ready', run);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            if (document.querySelector('body.home .product-small')) run();
        }, { once: true });
    } else if (document.querySelector('body.home .product-small')) {
        run();
    }
}());
