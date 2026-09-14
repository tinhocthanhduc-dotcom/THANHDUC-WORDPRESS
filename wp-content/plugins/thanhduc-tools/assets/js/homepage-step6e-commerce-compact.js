(function () {
    'use strict';

    var PRIMARY_COMPAT_KEY = 'MỰC IN TƯƠNG THÍCH GIÁ RẺ';
    var DUPLICATE_COMPAT_KEY = 'MỰC IN TƯƠNG THÍCH';
    var MAX_VISIBLE_PRODUCTS = 4;

    var commerceKeys = {
        'MỰC IN CHÍNH HÃNG': true,
        'MỰC IN TƯƠNG THÍCH GIÁ RẺ': true,
        'MỰC IN TƯƠNG THÍCH': true,
        'MÁY IN': true,
        'MÁY IN CŨ': true,
        'VẬT TƯ PHOTOCOPY': true,
        'THIẾT BỊ TIN HỌC': true,
        'MÁY SCAN': true
    };

    function normalizeText(value) {
        return (value || '')
            .replace(/[–—]/g, '-')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function headingKey(heading) {
        if (!heading) return '';
        if (heading.dataset && heading.dataset.tdtCommerceKey) {
            return heading.dataset.tdtCommerceKey;
        }

        var key = normalizeText(heading.textContent);
        if (!commerceKeys[key]) return '';

        heading.dataset.tdtCommerceKey = key;
        return key;
    }

    function getTitleContainer(heading) {
        if (!heading) return null;
        return heading.closest('.tdt-product-title-container') ||
            heading.closest('.section-title-container') ||
            heading.closest('.section-title') ||
            heading.parentElement;
    }

    function directProductItems(grid) {
        if (!grid || !grid.children) return [];

        return Array.prototype.filter.call(grid.children, function (child) {
            if (!child.classList) return false;

            if (
                child.classList.contains('product-small') ||
                child.classList.contains('product') ||
                child.classList.contains('type-product')
            ) {
                return true;
            }

            if (child.classList.contains('col')) {
                return !!child.querySelector(
                    '.product-small, .product, .type-product, .box-product, .box-image'
                );
            }

            return false;
        });
    }

    function extractProductGrid(root) {
        if (!root || root.nodeType !== 1) return null;

        if (directProductItems(root).length >= 2) {
            return root;
        }

        var candidates = root.querySelectorAll(
            '.products, .product-grid, .row, [class*="large-columns-"], [class*="medium-columns-"]'
        );

        for (var i = 0; i < candidates.length; i += 1) {
            if (directProductItems(candidates[i]).length >= 2) {
                return candidates[i];
            }
        }

        return null;
    }

    function containsOtherCommerceHeading(node, currentHeading) {
        if (!node || !node.querySelectorAll) return false;

        var headings = node.querySelectorAll('.tdt-product-heading');
        for (var i = 0; i < headings.length; i += 1) {
            if (headings[i] !== currentHeading) return true;
        }

        return false;
    }

    function findProductGridAfter(titleContainer, heading) {
        var anchor = titleContainer;
        var level = 0;

        while (anchor && anchor !== document.body && level < 6) {
            var sibling = anchor.nextElementSibling;
            var hops = 0;

            while (sibling && hops < 8) {
                if (containsOtherCommerceHeading(sibling, heading)) break;

                var grid = extractProductGrid(sibling);
                if (grid) {
                    return {
                        grid: grid,
                        host: sibling
                    };
                }

                sibling = sibling.nextElementSibling;
                hops += 1;
            }

            anchor = anchor.parentElement;
            level += 1;
        }

        return null;
    }

    function commonAncestor(a, b) {
        if (!a || !b) return null;

        var ancestors = [];
        var node = a;
        while (node) {
            ancestors.push(node);
            node = node.parentElement;
        }

        node = b;
        while (node) {
            if (ancestors.indexOf(node) !== -1) return node;
            node = node.parentElement;
        }

        return null;
    }

    function canHideWholeShell(shell) {
        if (!shell || shell === document.body || shell.id === 'main') return false;
        if (shell.classList && shell.classList.contains('page-wrapper')) return false;

        var headings = shell.querySelectorAll('.tdt-product-heading');
        return headings.length === 1;
    }

    function hideDuplicateSection(titleContainer, gridInfo) {
        if (!titleContainer) return;

        var host = gridInfo ? gridInfo.host : null;
        var shell = host ? commonAncestor(titleContainer, host) : null;

        if (shell && canHideWholeShell(shell)) {
            shell.classList.add('tdt-home-commerce-hidden');
            shell.setAttribute('aria-hidden', 'true');
            return;
        }

        titleContainer.classList.add('tdt-home-commerce-hidden');
        titleContainer.setAttribute('aria-hidden', 'true');

        if (host) {
            host.classList.add('tdt-home-commerce-hidden');
            host.setAttribute('aria-hidden', 'true');
        }
    }

    function compactGrid(grid) {
        if (!grid) return;

        /* A carousel is already one-row compact; hiding its cells can confuse Flickity. */
        if (
            grid.classList.contains('flickity-enabled') ||
            grid.closest('.flickity-enabled')
        ) {
            return;
        }

        grid.classList.add('tdt-home-commerce-grid');

        var products = directProductItems(grid);
        products.forEach(function (product, index) {
            product.classList.toggle('tdt-home-product-hidden', index >= MAX_VISIBLE_PRODUCTS);
            if (index >= MAX_VISIBLE_PRODUCTS) {
                product.setAttribute('aria-hidden', 'true');
            } else {
                product.removeAttribute('aria-hidden');
            }
        });
    }

    function processCommerceSections() {
        if (!document.body.classList.contains('home')) return;

        var headings = document.querySelectorAll('.tdt-product-heading');

        headings.forEach(function (heading) {
            var key = headingKey(heading);
            if (!key) return;

            var titleContainer = getTitleContainer(heading);
            var gridInfo = findProductGridAfter(titleContainer, heading);

            if (key === DUPLICATE_COMPAT_KEY) {
                hideDuplicateSection(titleContainer, gridInfo);
                return;
            }

            if (key === PRIMARY_COMPAT_KEY) {
                heading.textContent = 'Mực in tương thích';
            }

            if (titleContainer) {
                titleContainer.classList.add('tdt-home-commerce-title');
            }

            if (gridInfo && gridInfo.grid) {
                compactGrid(gridInfo.grid);
            }
        });
    }

    function run() {
        processCommerceSections();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }

    /* Step 6B decorates headings on delayed passes. Run afterwards too so the
     * final homepage state stays deterministic even with cached UX Builder markup. */
    window.setTimeout(run, 500);
    window.setTimeout(run, 1100);
    window.setTimeout(run, 1900);
    window.setTimeout(run, 3000);
}());
