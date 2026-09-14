(function () {
    'use strict';

    function normalize(text) {
        return (text || '').replace(/\s+/g, ' ').trim().toLowerCase();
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
        return card.querySelector(
            '.add-to-cart-button a.button, .box-text > a.button, .box-text a.button'
        );
    }

    function decorateCard(card) {
        if (!card || card.classList.contains('tdt-v146-card-ready')) return;
        card.classList.add('tdt-v146-card-ready');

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
                button.classList.remove('tdt-product-cta--details');
            } else if (href) {
                button = document.createElement('a');
                button.className = 'button tdt-v146-contact-button';
                button.href = href;
                button.textContent = 'Liên hệ giá';
                boxText.appendChild(button);
            }
        }

        if (href && !boxText.querySelector('.tdt-card-detail-link')) {
            var detail = document.createElement('a');
            detail.className = 'tdt-card-detail-link';
            detail.href = href;
            detail.textContent = 'Xem chi tiết sản phẩm →';
            boxText.appendChild(detail);
        }
    }

    function decorateCards() {
        var cards = document.querySelectorAll('.products .product-small, .products .product');
        for (var i = 0; i < cards.length; i += 1) {
            decorateCard(cards[i]);
        }
    }

    function looksLikeLongArticle(node) {
        if (!node || !node.textContent || node.querySelector && node.querySelector('.products')) return false;
        var text = normalize(node.textContent);
        return text.length > 700 && (
            text.indexOf('các loại mực in') !== -1 ||
            text.indexOf('mực in tương thích') !== -1 ||
            text.indexOf('mua mực in ở đâu') !== -1 ||
            text.indexOf('hộp mực máy in') !== -1
        );
    }

    function findSeoArticleFallback() {
        var selectors = [
            '.term-description',
            '.woocommerce-products-header__description',
            '.category-description',
            '.page-description',
            '[class*="term-description"]',
            '[class*="category-description"]'
        ];

        for (var i = 0; i < selectors.length; i += 1) {
            var nodes = document.querySelectorAll(selectors[i]);
            for (var j = 0; j < nodes.length; j += 1) {
                if (looksLikeLongArticle(nodes[j])) return nodes[j];
            }
        }

        var headings = document.querySelectorAll('h1, h2, h3, h4');
        for (var h = 0; h < headings.length; h += 1) {
            var label = normalize(headings[h].textContent);
            if (label.indexOf('các loại mực in') === -1 && label.indexOf('mực in tương thích') === -1) continue;

            var parent = headings[h].parentElement;
            while (parent && parent !== document.body) {
                if (looksLikeLongArticle(parent)) return parent;
                parent = parent.parentElement;
            }
        }

        return null;
    }

    function findArticleBeforeToggle(toggle) {
        var cursor = toggle;
        var depth = 0;

        while (cursor && cursor !== document.body && depth < 5) {
            var sibling = cursor.previousElementSibling;
            while (sibling) {
                if (looksLikeLongArticle(sibling)) return sibling;
                sibling = sibling.previousElementSibling;
            }
            cursor = cursor.parentElement;
            depth += 1;
        }

        return findSeoArticleFallback();
    }

    function restoreLegacyReadMore() {
        /* Remove the duplicate control created by the first v1.4.5 JS if it is still in cached DOM. */
        var duplicateControls = document.querySelectorAll('.tdt-muc-in-seo-controls');
        for (var d = 0; d < duplicateControls.length; d += 1) {
            duplicateControls[d].remove();
        }

        var previouslyHidden = document.querySelectorAll('.tdt-muc-in-legacy-toggle-hidden');
        for (var h = 0; h < previouslyHidden.length; h += 1) {
            previouslyHidden[h].classList.remove('tdt-muc-in-legacy-toggle-hidden');
        }

        var previewNodes = document.querySelectorAll('.tdt-muc-in-seo-preview');
        for (var p = 0; p < previewNodes.length; p += 1) {
            previewNodes[p].classList.remove('tdt-muc-in-seo-preview', 'is-expanded');
        }

        var candidates = document.querySelectorAll('a, button, .button, span, div');
        var legacyToggle = null;

        for (var i = 0; i < candidates.length; i += 1) {
            var node = candidates[i];
            if (node.closest && node.closest('.products')) continue;
            if (node.classList && node.classList.contains('tdt-card-detail-link')) continue;

            var text = normalize(node.textContent);
            if (text === 'xem thêm' || text.indexOf('xem thêm ') === 0 || text === 'thu gọn') {
                var article = findArticleBeforeToggle(node);
                if (article) {
                    legacyToggle = node;
                    article.classList.add('tdt-muc-in-legacy-article-expanded-preview');
                    break;
                }
            }
        }

        if (legacyToggle) {
            legacyToggle.classList.add('tdt-legacy-green-toggle');
        }
    }

    function run() {
        if (!document.body.classList.contains('tdt-muc-in-v146')) return;
        decorateCards();
        restoreLegacyReadMore();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }
}());
