(function () {
    'use strict';

    function normalizeText(value) {
        return (value || '')
            .replace(/[–—]/g, '-')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function findNewsHeading() {
        var nodes = document.querySelectorAll(
            '.section-title-main, .section-title, h1, h2, h3, h4, h5, strong'
        );

        for (var i = 0; i < nodes.length; i += 1) {
            var text = normalizeText(nodes[i].textContent);
            if (text.indexOf('TIN TỨC') !== -1 && text.indexOf('SỰ KIỆN') !== -1) {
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

    function findPostGrid(root) {
        if (!root) return null;

        var posts = root.querySelectorAll('.post-item');
        if (!posts.length) return null;

        var node = posts[0].parentElement;
        while (node && node !== root.parentElement) {
            if (directPostChildren(node).length >= 2) {
                return node;
            }
            node = node.parentElement;
        }

        return posts[0].parentElement;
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

    function findRoot(heading) {
        var node = heading;

        for (var i = 0; i < 8 && node; i += 1) {
            if (node.querySelectorAll && node.querySelectorAll('.box-blog-post').length >= 3) {
                return node;
            }
            node = node.parentElement;
        }

        var allPosts = document.querySelectorAll('.box-blog-post');
        if (!allPosts.length) return null;
        return commonAncestor(heading, allPosts[0]);
    }

    function decorateReadMore(post) {
        var box = post.querySelector('.box-blog-post');
        var inner = post.querySelector('.blog-post-inner');
        var titleLink = post.querySelector('.post-title a');

        if (!box || !inner || !titleLink || inner.querySelector('.tdt-news-readmore')) return;

        var link = document.createElement('a');
        link.className = 'tdt-news-readmore';
        link.href = titleLink.href;
        link.setAttribute('aria-label', 'Đọc bài: ' + (titleLink.textContent || '').trim());
        link.textContent = 'Đọc bài viết';

        inner.appendChild(link);
    }

    function resetPostState(post) {
        post.classList.remove(
            'tdt-news-card',
            'tdt-news-card--featured',
            'tdt-news-card--secondary',
            'tdt-news-card--hidden'
        );
        post.style.display = '';
    }

    function decorateSection() {
        if (!document.body.classList.contains('home')) return false;

        var heading = findNewsHeading();
        if (!heading) return false;

        var root = findRoot(heading);
        if (!root) return false;

        var grid = findPostGrid(root);
        if (!grid) return false;

        root.classList.add('tdt-news-section');
        grid.classList.add('tdt-news-grid');
        heading.classList.add('tdt-news-heading');

        var titleWrap = heading.closest('.section-title-container') ||
            heading.closest('.title-wrapper') ||
            heading.parentElement;

        if (titleWrap) {
            titleWrap.classList.add('tdt-news-title-wrap');

            var links = titleWrap.querySelectorAll('a');
            for (var i = 0; i < links.length; i += 1) {
                if (normalizeText(links[i].textContent).indexOf('XEM THÊM') !== -1) {
                    links[i].classList.add('tdt-news-viewall');
                }
            }
        }

        var posts = directPostChildren(grid);
        if (!posts.length) {
            posts = Array.prototype.slice.call(grid.querySelectorAll('.post-item'));
        }

        posts.forEach(function (post, index) {
            resetPostState(post);

            if (index > 4) {
                post.classList.add('tdt-news-card--hidden');
                post.style.display = 'none';
                return;
            }

            post.classList.add('tdt-news-card');

            if (index === 0) {
                post.classList.add('tdt-news-card--featured');
            } else {
                post.classList.add('tdt-news-card--secondary');
            }

            decorateReadMore(post);
        });

        return true;
    }

    function run() {
        if (decorateSection()) {
            document.dispatchEvent(new CustomEvent('tdt:news-ready'));
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', function () {
        if (!document.querySelector('.tdt-news-grid')) run();
    }, { once: true });
}());
