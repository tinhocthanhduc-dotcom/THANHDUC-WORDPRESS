(function () {
    'use strict';

    function normalize(value) {
        return (value || '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function tagLeafItems() {
        var masthead = document.getElementById('masthead');
        if (!masthead) return;

        var items = masthead.querySelectorAll('li');

        items.forEach(function (item) {
            /* Only tag leaf menu/header items. Never tag a broad parent container. */
            if (item.querySelector('li')) return;

            var text = normalize(item.textContent);
            if (!text || text.length > 120) return;

            if (text.indexOf('0888.799.559') !== -1 || text.indexOf('hỗ trợ kỹ thuật') !== -1) {
                item.classList.add('tdt-step4a-tech-support');
            }

            if (text.indexOf('0888.304.668') !== -1 || text.indexOf('hotline') !== -1) {
                item.classList.add('tdt-step4a-hotline');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tagLeafItems);
    } else {
        tagLeafItems();
    }

    window.setTimeout(tagLeafItems, 500);
    window.setTimeout(tagLeafItems, 1200);
}());
