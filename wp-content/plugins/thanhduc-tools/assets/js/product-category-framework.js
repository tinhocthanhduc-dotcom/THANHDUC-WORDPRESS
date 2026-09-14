(function () {
    'use strict';

    function normalize(value) {
        return (value || '')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function productHref(card) {
        var link = card.querySelector('.product-title a, .name a, .box-image a');
        return link && link.href ? link.href : '';
    }

    function hasVisiblePrice(card) {
        var price = card.querySelector('.price-wrapper .price, .price');
        return !!(price && normalize(price.textContent));
    }

    function mainButton(card) {
        return card.querySelector('.add-to-cart-button a.button, .box-text > a.button, .box-text a.button');
    }

    function keepSingleProductImage(card) {
        var images = card.querySelectorAll('.box-image img');
        for (var i = 1; i < images.length; i += 1) {
            images[i].classList.add('tdt-category-secondary-image');
            images[i].setAttribute('aria-hidden', 'true');
        }
    }

    function decorateCard(card) {
        if (!card || card.classList.contains('tdt-category-card-ready')) return;
        card.classList.add('tdt-category-card-ready');

        keepSingleProductImage(card);

        var href = productHref(card);
        var priced = hasVisiblePrice(card);
        var boxText = card.querySelector('.box-text');
        var button = mainButton(card);

        card.classList.toggle('tdt-product-no-price', !priced);
        if (!boxText) return;

        if (!priced) {
            if (!boxText.querySelector('.tdt-card-contact-note')) {
                var note = document.createElement('div');
                note.className = 'tdt-card-contact-note';
                note.textContent = 'Liên hệ để nhận giá tốt';

                var buttonWrap = button && button.parentElement;
                if (buttonWrap && boxText.contains(buttonWrap)) {
                    boxText.insertBefore(note, buttonWrap);
                } else if (button && boxText.contains(button)) {
                    boxText.insertBefore(note, button);
                } else {
                    boxText.appendChild(note);
                }
            }

            if (button) {
                button.textContent = 'Liên hệ giá';
            } else if (href) {
                button = document.createElement('a');
                button.className = 'button tdt-category-contact-button';
                button.href = href;
                button.textContent = 'Liên hệ giá';
                boxText.appendChild(button);
            }
        } else if (button) {
            var text = normalize(button.textContent);
            if (text === 'ĐỌC TIẾP' || text === 'READ MORE' || text === 'XEM THÊM') {
                button.textContent = 'Xem chi tiết';
            }
        }

        if (href && !boxText.querySelector('.tdt-card-detail-link')) {
            var detail = document.createElement('a');
            detail.className = 'tdt-card-detail-link';
            detail.href = href;
            detail.textContent = 'Xem chi tiết sản phẩm →';
            boxText.appendChild(detail);
        }

        var allImages = card.querySelectorAll('.box-image img');
        for (var j = 0; j < allImages.length; j += 1) {
            allImages[j].setAttribute('decoding', 'async');
            allImages[j].setAttribute('loading', 'lazy');
        }
    }

    function decorateCards() {
        var cards = document.querySelectorAll('.products .product-small, .products .product');
        for (var i = 0; i < cards.length; i += 1) {
            decorateCard(cards[i]);
        }
    }

    function hideLegacyCategoryNav() {
        var settings = window.ThanhDucCategoryUX || {};
        var labels = settings.quickLabels || [];
        if (!labels.length) return null;

        var expected = [];
        for (var e = 0; e < labels.length; e += 1) {
            expected.push(normalize(labels[e]));
        }

        var anchors = document.querySelectorAll('a');
        for (var i = 0; i < anchors.length; i += 1) {
            if (normalize(anchors[i].textContent) !== 'TẤT CẢ') continue;

            var node = anchors[i].parentElement;
            var depth = 0;

            while (node && node !== document.body && depth < 7) {
                if (
                    node.classList &&
                    !node.classList.contains('tdt-category-quick') &&
                    !node.querySelector('.product-small') &&
                    !node.querySelector('.product')
                ) {
                    var links = node.querySelectorAll('a');
                    if (links.length >= 4 && links.length <= 40) {
                        var texts = [];
                        for (var k = 0; k < links.length; k += 1) {
                            texts.push(normalize(links[k].textContent));
                        }

                        var score = 0;
                        for (var x = 0; x < expected.length; x += 1) {
                            if (texts.indexOf(expected[x]) !== -1) score += 1;
                        }

                        if (score >= Math.min(3, expected.length)) {
                            node.classList.add('tdt-category-legacy-nav');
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
        if (!document.body.classList.contains('tdt-category-framework')) return;

        hideLegacyCategoryNav();
        decorateCards();
        document.body.classList.add('tdt-category-framework-ready');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', function () {
        hideLegacyCategoryNav();
        decorateCards();
    }, { once: true });
}());
