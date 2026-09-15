(function () {
    'use strict';

    function normalizeText(value) {
        var text = (value || '').replace(/[–—]/g, '-').replace(/\s+/g, ' ').trim();

        if (text.normalize) {
            text = text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }

        return text.replace(/đ/g, 'd').replace(/Đ/g, 'D').toUpperCase();
    }

    function isAfterHeading(heading, node) {
        if (!heading || !node || heading === node) return false;
        return !!(heading.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING);
    }

    function findHeading() {
        var nodes = document.querySelectorAll(
            'h1,h2,h3,h4,h5,h6,.section-title-main,.section-title,.widget-title,.title,strong'
        );

        for (var i = 0; i < nodes.length; i += 1) {
            var text = normalizeText(nodes[i].textContent);
            if (text.indexOf('BAI VIET DA TIM THAY') !== -1 || text.indexOf('BAI VIET LIEN QUAN') !== -1) {
                return nodes[i];
            }
        }

        return null;
    }

    function directPostChildren(node) {
        if (!node || !node.children) return [];

        return Array.prototype.filter.call(node.children, function (child) {
            return child.classList && child.classList.contains('post-item');
        });
    }

    function findGrid(heading) {
        var posts = Array.prototype.slice.call(document.querySelectorAll('.post-item')).filter(function (post) {
            return isAfterHeading(heading, post);
        });

        if (!posts.length) {
            var boxes = Array.prototype.slice.call(document.querySelectorAll('.box-blog-post')).filter(function (box) {
                return isAfterHeading(heading, box);
            });

            posts = boxes.map(function (box) {
                return box.closest('.post-item,.col') || box.parentElement;
            }).filter(Boolean);
        }

        if (!posts.length) return null;

        var node = posts[0].parentElement;
        for (var i = 0; i < 7 && node; i += 1) {
            if (directPostChildren(node).length >= 2) {
                return node;
            }
            node = node.parentElement;
        }

        return posts[0].parentElement;
    }

    function disableFlickity(grid) {
        if (!grid) return;

        try {
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.flickity) {
                var $grid = window.jQuery(grid);
                var instance = $grid.data('flickity');
                if (instance) {
                    $grid.flickity('destroy');
                }
            }
        } catch (error) {
            /* CSS fallback below neutralizes leftover Flickity wrappers. */
        }

        [
            'slider',
            'row-slider',
            'slider-nav-reveal',
            'slider-nav-push',
            'flickity-enabled',
            'is-draggable'
        ].forEach(function (className) {
            grid.classList.remove(className);
        });

        grid.removeAttribute('data-flickity-options');
        grid.removeAttribute('tabindex');
        grid.style.height = '';
    }

    function decorateReadMore(post) {
        var inner = post.querySelector('.blog-post-inner');
        var titleLink = post.querySelector('.post-title a, h1 a, h2 a, h3 a, h4 a, h5 a');

        if (!inner || !titleLink || !titleLink.href) return;

        var existing = inner.querySelector('.tdt-category-related-posts__cta');
        if (existing) {
            existing.href = titleLink.href;
            return;
        }

        var link = document.createElement('a');
        link.className = 'tdt-category-related-posts__cta';
        link.href = titleLink.href;
        link.setAttribute('aria-label', 'Xem bài viết: ' + (titleLink.textContent || '').trim());
        link.textContent = 'Xem bài viết';
        inner.appendChild(link);
    }

    function decorate() {
        if (!document.body.classList.contains('tdt-category-related-posts-v1833')) return false;

        var heading = findHeading();
        if (!heading) return false;

        var grid = document.querySelector('.tdt-category-related-posts-grid') || findGrid(heading);
        if (!grid) return false;

        disableFlickity(grid);

        heading.textContent = 'Bài viết liên quan';
        heading.classList.add('tdt-category-related-posts__title');

        var titleWrap = heading.closest('.section-title-container') ||
            heading.closest('.title-wrapper') ||
            heading.parentElement;

        if (titleWrap) {
            titleWrap.classList.add('tdt-category-related-posts__header');
        }

        grid.classList.add('tdt-category-related-posts-grid');

        var posts = directPostChildren(grid);
        if (!posts.length) {
            posts = Array.prototype.slice.call(grid.querySelectorAll('.post-item'));
        }

        posts.forEach(function (post) {
            if (!isAfterHeading(heading, post)) return;

            post.classList.add('tdt-category-related-post-card');
            post.style.width = '';
            post.style.left = '';
            post.style.transform = '';
            decorateReadMore(post);
        });

        if (!grid.querySelector('.tdt-category-related-post-card')) {
            return false;
        }

        document.dispatchEvent(new CustomEvent('tdt:category-related-posts-ready'));
        return true;
    }

    function run() {
        decorate();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', function () {
        run();
        window.setTimeout(run, 250);
    }, { once: true });
}());
