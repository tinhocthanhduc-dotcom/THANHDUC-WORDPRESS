(function () {
    'use strict';

    function normalize(value) {
        return (value || '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function digits(value) {
        return (value || '').replace(/\D+/g, '');
    }

    function isSafeLeafBlock(node) {
        if (!node) return false;

        /* Never hide a structural header wrapper. */
        if (
            node.id === 'masthead' ||
            node.querySelector('input[type="search"], input[name="s"], form.searchform, .searchform-wrapper, .cart-item')
        ) {
            return false;
        }

        var text = normalize(node.textContent);
        if (!text || text.length > 140) return false;

        /* A support block should be small and self-contained. */
        var links = node.querySelectorAll('a');
        return links.length <= 3;
    }

    function markClosestHeaderBlock(node, className) {
        if (!node) return;

        var candidates = [
            node.closest('li'),
            node.closest('.header-block'),
            node.closest('.header-button'),
            node.closest('.html')
        ];

        for (var i = 0; i < candidates.length; i += 1) {
            var target = candidates[i];
            if (target && isSafeLeafBlock(target)) {
                target.classList.add(className);
                return;
            }
        }

        /* Final fallback: tag only the link itself, never a broad parent. */
        if (node.tagName === 'A') {
            node.classList.add(className);
        }
    }

    function tagLeafItems() {
        var masthead = document.getElementById('masthead');
        if (!masthead) return;

        var items = masthead.querySelectorAll('li');
        items.forEach(function (item) {
            if (item.querySelector('li')) return;

            var text = normalize(item.textContent);
            if (!text || text.length > 140) return;

            if (
                text.indexOf('0888.799.559') !== -1 ||
                text.indexOf('0888 799 559') !== -1 ||
                text.indexOf('hỗ trợ kỹ thuật') !== -1
            ) {
                if (isSafeLeafBlock(item)) {
                    item.classList.add('tdt-step4a-tech-support');
                }
            }

            if (
                text.indexOf('0888.304.668') !== -1 ||
                text.indexOf('0888 304 668') !== -1 ||
                text.indexOf('hotline') !== -1
            ) {
                if (isSafeLeafBlock(item)) {
                    item.classList.add('tdt-step4a-hotline');
                }
            }
        });

        /* Prefer actual tel: destinations. This avoids matching broad wrappers. */
        var phoneLinks = masthead.querySelectorAll('a[href^="tel:"]');
        phoneLinks.forEach(function (link) {
            var number = digits(link.getAttribute('href'));
            if (number.indexOf('0888799559') !== -1) {
                markClosestHeaderBlock(link, 'tdt-step4a-tech-support');
            }
            if (number.indexOf('0888304668') !== -1) {
                markClosestHeaderBlock(link, 'tdt-step4a-hotline');
            }
        });

        /* Plain-text fallback: only inspect small leaf blocks. */
        var nodes = masthead.querySelectorAll('.header-block, .header-button, .html');
        nodes.forEach(function (node) {
            if (!isSafeLeafBlock(node)) return;

            var text = normalize(node.textContent);
            if (
                text.indexOf('0888.799.559') !== -1 ||
                text.indexOf('0888 799 559') !== -1 ||
                text.indexOf('hỗ trợ kỹ thuật') !== -1
            ) {
                node.classList.add('tdt-step4a-tech-support');
            }

            if (
                text.indexOf('0888.304.668') !== -1 ||
                text.indexOf('0888 304 668') !== -1 ||
                text.indexOf('hotline') !== -1
            ) {
                node.classList.add('tdt-step4a-hotline');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tagLeafItems);
    } else {
        tagLeafItems();
    }

    window.setTimeout(tagLeafItems, 300);
    window.setTimeout(tagLeafItems, 900);
    window.setTimeout(tagLeafItems, 1800);
}());
