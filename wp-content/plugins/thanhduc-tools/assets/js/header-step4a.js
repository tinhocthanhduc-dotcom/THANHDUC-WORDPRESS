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

        var target = node.closest('.icon-box');
        if (!target) target = node.closest('.col');
        if (!target) target = node.closest('li');
        if (!target) target = node.closest('.header-block');
        if (!target) target = node.closest('.html');
        if (!target) target = node.parentElement;

        if (target && target.id !== 'masthead') {
            target.classList.add(className);
        }
    }

    function tagCompactTextBlocks(masthead) {
        var candidates = masthead.querySelectorAll('a, span, strong, b, p, .icon-box-text');
        candidates.forEach(function (node) {
            var text = normalize(node.textContent);
            if (!text || text.length > 90) return;

            if (
                text.indexOf('0888.304.668') !== -1 ||
                text.indexOf('0888 304 668') !== -1 ||
                text === 'hotline'
            ) {
                markClosestHeaderBlock(node, 'tdt-step4a-hotline');
            }

            if (
                text.indexOf('0888.799.559') !== -1 ||
                text.indexOf('0888 799 559') !== -1 ||
                text.indexOf('hỗ trợ kỹ thuật') !== -1
            ) {
                markClosestHeaderBlock(node, 'tdt-step4a-tech-support');
            }
        });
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
                text.indexOf('0888.304.668') !== -1 ||
                text.indexOf('0888 304 668') !== -1 ||
                text.indexOf('hotline') !== -1
            ) {
                item.classList.add('tdt-step4a-hotline');
            }

            if (
                text.indexOf('0888.799.559') !== -1 ||
                text.indexOf('0888 799 559') !== -1 ||
                text.indexOf('hỗ trợ kỹ thuật') !== -1
            ) {
                item.classList.add('tdt-step4a-tech-support');
            }
        });

        /* Flatsome header blocks are not always leaf LI elements. Scan compact
         * text nodes as a structure-independent fallback before tel-link tagging. */
        tagCompactTextBlocks(masthead);

        /* Tag both canonical contact blocks for desktop layout styling.
         * Both numbers are valid business information and must remain visible. */
        var phoneLinks = masthead.querySelectorAll('a[href^="tel:"]');
        phoneLinks.forEach(function (link) {
            var number = digits(link.getAttribute('href'));
            if (number.indexOf('0888304668') !== -1) {
                markClosestHeaderBlock(link, 'tdt-step4a-hotline');
            }
            if (number.indexOf('0888799559') !== -1) {
                markClosestHeaderBlock(link, 'tdt-step4a-tech-support');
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
