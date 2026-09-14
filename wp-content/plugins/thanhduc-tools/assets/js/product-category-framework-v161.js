(function () {
    'use strict';

    function normalize(value) {
        return (value || '')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function restoreProductCount() {
        var settings = window.ThanhDucCategoryUX161 || {};
        var total = parseInt(settings.totalProducts, 10);
        var wrap = document.querySelector('.tdt-category-toolbar__count');

        if (!wrap || isNaN(total) || total < 0) return;

        var currentText = normalize(wrap.textContent);
        if (/\d/.test(currentText) && currentText.indexOf('SẢN PHẨM') !== -1) return;

        wrap.innerHTML = '<span class="tdt-category-count-value">' + total + ' sản phẩm</span>';
    }

    function hideScannerLegacyNav() {
        var settings = window.ThanhDucCategoryUX161 || {};
        if (settings.bodyClass !== 'tdt-cat-may-scan') return null;

        var expected = [
            'MÁY IN CŨ',
            'MÁY IN BILL - MÃ VẠCH',
            'MÁY IN BILL – MÃ VẠCH',
            'MỰC IN',
            'LINH KIỆN MÁY IN',
            'GIẤY IN - VĂN PHÒNG PHẨM',
            'MÁY IN MỚI'
        ];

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
                    if (links.length >= 6 && links.length <= 40) {
                        var texts = [];
                        for (var k = 0; k < links.length; k += 1) {
                            texts.push(normalize(links[k].textContent));
                        }

                        var score = 0;
                        for (var e = 0; e < expected.length; e += 1) {
                            if (texts.indexOf(expected[e]) !== -1) score += 1;
                        }

                        if (score >= 3) {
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

        restoreProductCount();
        hideScannerLegacyNav();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', run, { once: true });
    window.setTimeout(run, 600);
}());
