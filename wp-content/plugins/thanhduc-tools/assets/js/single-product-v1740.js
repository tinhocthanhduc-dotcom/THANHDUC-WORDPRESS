(function () {
    'use strict';

    function normalize(value) {
        return (value || '').replace(/\s+/g, ' ').trim().toUpperCase();
    }

    function markGalleryPriority() {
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
    }

    function productHref(card) {
        var link = card.querySelector('.product-title a, .name a, .box-image a');
        return link && link.href ? link.href : '';
    }

    function visiblePrice(card) {
        var price = card.querySelector('.price-wrapper .price, .price');
        return !!(price && normalize(price.textContent));
    }

    function mainButton(card) {
        return card.querySelector('.add-to-cart-button a.button, .box-text > a.button, .box-text a.button');
    }

    function decorateRelated(card) {
        if (!card || card.classList.contains('tdt-related-ready')) return;
        card.classList.add('tdt-related-ready');

        var images = card.querySelectorAll('.box-image img');
        for (var i = 0; i < images.length; i += 1) {
            images[i].setAttribute('loading', 'lazy');
            images[i].setAttribute('decoding', 'async');
            if (i > 0) {
                images[i].classList.add('tdt-related-secondary-image');
                images[i].setAttribute('aria-hidden', 'true');
            }
        }

        var boxText = card.querySelector('.box-text');
        if (!boxText) return;

        var href = productHref(card);
        var priced = visiblePrice(card);
        var button = mainButton(card);
        card.classList.toggle('tdt-product-no-price', !priced);

        if (!priced) {
            if (!boxText.querySelector('.tdt-related-contact-note')) {
                var note = document.createElement('div');
                note.className = 'tdt-related-contact-note';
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
                button.classList.add('tdt-related-contact-button');
            } else if (href) {
                button = document.createElement('a');
                button.className = 'button tdt-related-contact-button';
                button.href = href;
                button.textContent = 'Liên hệ giá';
                boxText.appendChild(button);
            }
        } else if (button) {
            var label = normalize(button.textContent);
            if (label === 'ĐỌC TIẾP' || label === 'READ MORE' || label === 'XEM THÊM') {
                button.textContent = 'Xem chi tiết';
            }
        }

        if (href && !boxText.querySelector('.tdt-related-detail-link')) {
            var detail = document.createElement('a');
            detail.className = 'tdt-related-detail-link';
            detail.href = href;
            detail.textContent = 'Xem chi tiết sản phẩm →';
            boxText.appendChild(detail);
        }
    }

    function run() {
        if (!document.body || !document.body.classList.contains('tdt-single-v1740')) return;
        markGalleryPriority();

        var main = document.querySelector('.product-main');
        if (main) main.classList.add('tdt-single-product-ready');

        var cards = document.querySelectorAll(
            '.related.products .product-small, .related.products .product, ' +
            '.related-products-wrapper .product-small, .related-products-wrapper .product'
        );
        for (var i = 0; i < cards.length; i += 1) decorateRelated(cards[i]);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }
    window.addEventListener('load', run, { once: true });
}());
