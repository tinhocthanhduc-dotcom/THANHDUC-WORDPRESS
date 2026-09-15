(function () {
    'use strict';

    function normalize(value) {
        return (value || '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function digits(value) {
        return (value || '').replace(/\D+/g, '');
    }

    function markClosestHeaderBlock(node, className) {
        if (!node) return;

        var target = node.closest('li');
        if (!target) target = node.closest('.header-block');
        if (!target) target = node.closest('.html');
        if (!target) target = node.parentElement;

        if (target && target.id !== 'masthead') {
            target.classList.add(className);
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
                item.classList.add('tdt-step4a-tech-support');
            }

            if (
                text.indexOf('0888.304.668') !== -1 ||
                text.indexOf('0888 304 668') !== -1 ||
                text.indexOf('hotline') !== -1
            ) {
                item.classList.add('tdt-step4a-hotline');
            }
        });

        /* Flatsome can render header HTML blocks outside a leaf <li>. Tag by
         * actual tel: destination as a reliable fallback. */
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

        /* Last fallback for legacy HTML blocks with plain text and no tel link. */
        var nodes = masthead.querySelectorAll('.header-block, .html, .header-button');
        nodes.forEach(function (node) {
            var text = normalize(node.textContent);
            if (
                text.indexOf('0888.799.559') !== -1 ||
                text.indexOf('0888 799 559') !== -1 ||
                text.indexOf('hỗ trợ kỹ thuật') !== -1
            ) {
                markClosestHeaderBlock(node, 'tdt-step4a-tech-support');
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
