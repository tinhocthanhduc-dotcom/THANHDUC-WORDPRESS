(function () {
    'use strict';

    var labels = {
        'MỰC IN CHÍNH HÃNG': 'Mực in chính hãng',
        'MỰC IN TƯƠNG THÍCH GIÁ RẺ': 'Mực in tương thích giá rẻ',
        'MỰC IN TƯƠNG THÍCH': 'Mực in tương thích',
        'MÁY IN': 'Máy in',
        'MÁY IN CŨ': 'Máy in cũ',
        'VẬT TƯ PHOTOCOPY': 'Vật tư photocopy',
        'THIẾT BỊ TIN HỌC': 'Thiết bị tin học',
        'MÁY SCAN': 'Máy scan'
    };

    var viewAllUrls = {
        'MÁY SCAN': '/may-scan-tai-lieu/'
    };

    function normalizeText(value) {
        return (value || '')
            .replace(/[–—]/g, '-')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function uniqueHeadings() {
        var nodes = document.querySelectorAll('.section-title-main, .section-title h1, .section-title h2, .section-title h3');
        var result = [];

        for (var i = 0; i < nodes.length; i += 1) {
            var key = normalizeText(nodes[i].textContent);
            if (!Object.prototype.hasOwnProperty.call(labels, key)) continue;
            if (result.indexOf(nodes[i]) !== -1) continue;
            result.push(nodes[i]);
        }

        return result;
    }

    function findTitleBar(heading) {
        return heading.closest('.section-title') || heading.parentElement;
    }

    function findContainer(titleBar) {
        if (!titleBar) return null;
        return titleBar.closest('.section-title-container') || titleBar.parentElement;
    }

    function decorateViewAll(scope, key) {
        if (!scope) return;

        var links = scope.querySelectorAll('a');
        for (var i = 0; i < links.length; i += 1) {
            var text = normalizeText(links[i].textContent);
            if (text.indexOf('XEM THÊM') !== -1) {
                links[i].classList.add('tdt-product-viewall');

                if (viewAllUrls[key]) {
                    links[i].setAttribute('href', viewAllUrls[key]);
                }
            }
        }
    }

    function decorate() {
        if (!document.body.classList.contains('home')) return 0;

        var headings = uniqueHeadings();

        headings.forEach(function (heading, index) {
            var key = normalizeText(heading.textContent);
            var titleBar = findTitleBar(heading);
            var container = findContainer(titleBar);

            heading.classList.add('tdt-product-heading');
            if (labels[key] && heading.textContent.trim() !== labels[key]) {
                heading.textContent = labels[key];
            }

            if (titleBar) {
                titleBar.classList.add('tdt-product-titlebar');
                decorateViewAll(titleBar, key);
            }

            if (container) {
                container.classList.add('tdt-product-title-container');
                if (index === 0) {
                    container.classList.add('tdt-product-title-container--first');
                }
                decorateViewAll(container, key);
            }
        });

        return headings.length;
    }

    function run() {
        var count = decorate();
        if (count) {
            document.dispatchEvent(new CustomEvent('tdt:product-sections-ready'));
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', function () {
        if (!document.querySelector('.tdt-product-heading')) run();
    }, { once: true });
}());
