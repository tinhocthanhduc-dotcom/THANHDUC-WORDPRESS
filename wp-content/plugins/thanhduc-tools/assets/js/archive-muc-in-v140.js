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
                text === 'XEM THÊM' ||
                text === 'XEM CHI TIẾT'
            ) {
                button.textContent = 'Xem chi tiết';
                button.classList.add('tdt-product-cta--details');
            }
        }

        var images = card.querySelectorAll('.box-image img');
        for (var j = 0; j < images.length; j += 1) {
            images[j].setAttribute('decoding', 'async');
        }
    }

    /**
     * The legacy theme prints a second horizontal category navigation below our
     * approved quick-pick row. Its CSS class varies between old Flatsome builds,
     * so identify the smallest container by its stable link labels instead of a
     * brittle theme selector.
     */
    function hideLegacyCategoryNav() {
        var anchors = document.querySelectorAll('a');
        var expected = [
            'MỰC NẠP CHAI',
            'MỰC IN RẺ',
            'MỰC CHÍNH HÃNG',
            'MỰC THƯƠNG HIỆU',
            'MỰC INKVIET'
        ];

        for (var i = 0; i < anchors.length; i += 1) {
            if (normalize(anchors[i].textContent) !== 'TẤT CẢ') continue;

            var node = anchors[i].parentElement;
            var depth = 0;

            while (node && node !== document.body && depth < 6) {
                if (
                    node.classList &&
                    !node.classList.contains('tdt-muc-in-quick') &&
                    !node.querySelector('.product-small')
                ) {
                    var links = node.querySelectorAll('a');
                    if (links.length >= 5 && links.length <= 30) {
                        var texts = [];
                        for (var k = 0; k < links.length; k += 1) {
                            texts.push(normalize(links[k].textContent));
                        }

                        var score = 0;
                        for (var e = 0; e < expected.length; e += 1) {
                            if (texts.indexOf(expected[e]) !== -1) score += 1;
                        }

                        if (score >= 3) {
                            node.classList.add('tdt-muc-in-legacy-nav');
                            return node;
                        }
                    }
                }

                node = node.parentElement;
                depth += 1;
            }
        }

        return null;
    }

    function run() {
        if (!document.body.classList.contains('tdt-muc-in-v141')) return;

        hideLegacyCategoryNav();

        var cards = document.querySelectorAll('.products .product-small, .products .product');
        for (var i = 0; i < cards.length; i += 1) {
            decorateCard(cards[i]);
        }

        document.body.classList.add('tdt-muc-in-v141-ready');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', function () {
        hideLegacyCategoryNav();
    }, { once: true });
}());
