(function () {
    'use strict';

    function normalize(text) {
        return (text || '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function isAfter(reference, node) {
        if (!reference || !node || reference === node) return false;
        return !!(reference.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING);
    }

    function looksLikeSeoContent(node) {
        if (!node || !node.textContent) return false;
        var text = normalize(node.textContent);
        if (text.length < 700) return false;

        return text.indexOf('các loại mực in') !== -1 ||
            text.indexOf('mực in tương thích') !== -1 ||
            text.indexOf('mua mực in ở đâu') !== -1;
    }

    function findSeoContent() {
        var pagination = document.querySelector('.woocommerce-pagination, .nav-pagination, .page-numbers');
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
                if (looksLikeSeoContent(nodes[j]) && (!pagination || isAfter(pagination, nodes[j]))) {
                    return nodes[j];
                }
            }
        }

        var headings = document.querySelectorAll('h1, h2, h3, h4');
        for (var h = 0; h < headings.length; h += 1) {
            var label = normalize(headings[h].textContent);
            if (label.indexOf('các loại mực in') === -1 && label.indexOf('mực in tương thích') === -1) {
                continue;
            }

            var candidate = headings[h].parentElement;
            while (candidate && candidate !== document.body) {
                if (candidate.querySelector && candidate.querySelector('.products')) break;
                if (looksLikeSeoContent(candidate) && (!pagination || isAfter(pagination, candidate))) {
                    return candidate;
                }
                candidate = candidate.parentElement;
            }
        }

        return null;
    }

    function hideLegacyToggles(article) {
        var pagination = document.querySelector('.woocommerce-pagination, .nav-pagination, .page-numbers');
        var nodes = document.querySelectorAll('a, button, .button, span');

        for (var i = 0; i < nodes.length; i += 1) {
            var node = nodes[i];
            var text = normalize(node.textContent);
            if (text !== 'xem thêm' && text !== 'thu gọn') continue;
            if (node.classList.contains('tdt-muc-in-seo-toggle')) continue;
            if (pagination && !isAfter(pagination, node)) continue;

            if (article.contains(node) || (article.parentElement && article.parentElement.contains(node))) {
                node.classList.add('tdt-muc-in-legacy-toggle-hidden');
            }
        }
    }

    function setupSeoPreview() {
        var article = findSeoContent();
        if (!article || article.classList.contains('tdt-muc-in-seo-preview')) return;

        article.classList.add('tdt-muc-in-seo-preview');
        hideLegacyToggles(article);

        var controls = document.createElement('div');
        controls.className = 'tdt-muc-in-seo-controls';

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'tdt-muc-in-seo-toggle';
        button.setAttribute('aria-expanded', 'false');
        button.textContent = 'Xem thêm';

        controls.appendChild(button);
        article.insertAdjacentElement('afterend', controls);

        button.addEventListener('click', function () {
            var expanded = article.classList.toggle('is-expanded');
            button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            button.textContent = expanded ? 'Thu gọn' : 'Xem thêm';

            if (!expanded) {
                article.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });

        window.requestAnimationFrame(function () {
            if (article.scrollHeight <= article.clientHeight + 20) {
                controls.style.display = 'none';
                article.classList.add('is-expanded');
            }
        });
    }

    function run() {
        if (!document.body.classList.contains('tdt-muc-in-v145')) return;
        setupSeoPreview();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }
}());
