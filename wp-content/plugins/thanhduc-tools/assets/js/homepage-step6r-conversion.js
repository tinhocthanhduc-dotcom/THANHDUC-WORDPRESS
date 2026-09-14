(function () {
    'use strict';

    function normalize(value) {
        return (value || '')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function productName(card) {
        if (!card) return 'sản phẩm';

        var node = card.querySelector(
            '.product-title a, .name a, .woocommerce-loop-product__title, .product-title, .name'
        );

        return node && node.textContent ? node.textContent.replace(/\s+/g, ' ').trim() : 'sản phẩm';
    }

    function productDetailUrl(card) {
        if (!card) return '';

        var titleLink = card.querySelector(
            '.product-title a, .name a, a.woocommerce-LoopProduct-link, .box-image a'
        );

        return titleLink && titleLink.href ? titleLink.href : '';
    }

    function hasVisiblePrice(card) {
        if (!card) return false;

        var price = card.querySelector('.price-wrapper .price, .price');
        return !!(price && normalize(price.textContent));
    }

    function ensureDetailLink(card, originalUrl) {
        if (!card || !originalUrl) return;

        var boxText = card.querySelector('.box-text');
        if (!boxText || boxText.querySelector('.tdt-product-detail-link')) return;

        var link = document.createElement('a');
        link.className = 'tdt-product-detail-link';
        link.href = originalUrl;
        link.textContent = 'Xem chi tiết sản phẩm →';
        link.setAttribute('aria-label', 'Xem chi tiết ' + productName(card));
        link.setAttribute('data-tdt-conversion', 'product-detail');

        boxText.appendChild(link);
    }

    function makeContactButton(card) {
        if (!card) return null;

        var boxText = card.querySelector('.box-text');
        if (!boxText) return null;

        var button = document.createElement('a');
        button.className = 'button tdt-product-cta--contact';
        button.href = (window.tdtStep6R && tdtStep6R.zaloUrl) || 'https://zalo.me/0888304668';
        button.target = '_blank';
        button.rel = 'noopener';
        button.textContent = 'Liên hệ giá';
        button.setAttribute('data-tdt-conversion', 'product-zalo');
        button.setAttribute('aria-label', 'Liên hệ giá ' + productName(card) + ' qua Zalo');

        var priceWrapper = boxText.querySelector('.price-wrapper');
        if (priceWrapper && priceWrapper.nextSibling) {
            boxText.insertBefore(button, priceWrapper.nextSibling);
        } else {
            boxText.appendChild(button);
        }

        return button;
    }

    function decorateCard(card) {
        if (!card || !card.querySelector) return;

        var hasPrice = hasVisiblePrice(card);
        var name = productName(card);
        var detailUrl = productDetailUrl(card);
        var buttons = card.querySelectorAll(
            '.add-to-cart-button a.button, .box-text > a.button, .box-text a.button'
        );
        var contactApplied = false;

        for (var i = 0; i < buttons.length; i += 1) {
            var button = buttons[i];
            var text = normalize(button.textContent);
            var classes = button.classList;

            if (
                text.indexOf('THÊM VÀO GIỎ') !== -1 ||
                classes.contains('add_to_cart_button')
            ) {
                classes.add('tdt-product-cta--cart');
                button.setAttribute('data-tdt-conversion', 'add-to-cart');
                button.setAttribute('aria-label', 'Thêm ' + name + ' vào giỏ hàng');
                continue;
            }

            if (
                !hasPrice &&
                (
                    text === 'XEM CHI TIẾT' ||
                    text === 'ĐỌC TIẾP' ||
                    text === 'READ MORE' ||
                    text === 'XEM THÊM'
                )
            ) {
                var originalUrl = button.href || detailUrl;
                button.dataset.productUrl = originalUrl || '';
                button.href = (window.tdtStep6R && tdtStep6R.zaloUrl) || 'https://zalo.me/0888304668';
                button.target = '_blank';
                button.rel = 'noopener';
                button.textContent = 'Liên hệ giá';
                classes.remove('tdt-product-cta--details');
                classes.add('tdt-product-cta--contact');
                button.setAttribute('data-tdt-conversion', 'product-zalo');
                button.setAttribute('aria-label', 'Liên hệ giá ' + name + ' qua Zalo');
                ensureDetailLink(card, originalUrl || detailUrl);
                contactApplied = true;
            }
        }

        if (!hasPrice && !contactApplied) {
            var existingContact = card.querySelector('.tdt-product-cta--contact');
            if (!existingContact) {
                makeContactButton(card);
            }
            ensureDetailLink(card, detailUrl);
        }
    }

    function run() {
        if (!document.body.classList.contains('home')) return;

        var cards = document.querySelectorAll('.tdt-home-commerce-grid .product-small');
        if (!cards.length) {
            cards = document.querySelectorAll('body.home .product-small');
        }

        for (var i = 0; i < cards.length; i += 1) {
            decorateCard(cards[i]);
        }
    }

    document.addEventListener('tdt:product-cards-ready', run);
    document.addEventListener('tdt:commerce-ready', run);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }
}());
