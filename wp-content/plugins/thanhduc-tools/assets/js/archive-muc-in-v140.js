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

            if (text === 'ĐỌC TIẾP' || text === 'READ MORE' || text === 'XEM THÊM') {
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
        if (!document.body.classList.contains('tdt-muc-in-v140')) return;

        var cards = document.querySelectorAll('.products .product-small');
        for (var i = 0; i < cards.length; i += 1) {
            decorateCard(cards[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }
}());
