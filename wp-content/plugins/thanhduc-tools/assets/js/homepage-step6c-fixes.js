(function () {
    'use strict';

    function neutralizeHeroHover() {
        if (!document.body.classList.contains('home')) return;

        var hero = document.querySelector('.tdt-home-hero-slider');
        if (!hero) return;

        var hoverNodes = hero.querySelectorAll('.has-hover');
        hoverNodes.forEach(function (node) {
            node.classList.remove('has-hover');
        });

        var effectNodes = hero.querySelectorAll(
            '.img, .img-inner, .img-inner img, .banner-bg, .banner-bg .bg, .fill.bg'
        );

        effectNodes.forEach(function (node) {
            node.style.setProperty('filter', 'none', 'important');
            node.style.setProperty('opacity', '1', 'important');
        });

        hero.querySelectorAll('[class]').forEach(function (node) {
            Array.prototype.slice.call(node.classList).forEach(function (className) {
                if (
                    className.indexOf('image-zoom') === 0 ||
                    className.indexOf('image-glow') === 0 ||
                    className.indexOf('image-color') === 0 ||
                    className.indexOf('hover-') === 0
                ) {
                    node.classList.remove(className);
                }
            });
        });
    }

    function directPosts(grid) {
        if (!grid || !grid.children) return [];

        var posts = Array.prototype.filter.call(grid.children, function (child) {
            return child.classList && child.classList.contains('post-item');
        });

        if (posts.length) return posts;
        return Array.prototype.slice.call(grid.querySelectorAll('.post-item'));
    }

    function enforceNewsFive() {
        if (!document.body.classList.contains('home')) return;

        var grid = document.querySelector('.tdt-news-grid');
        if (!grid) return;

        var posts = directPosts(grid);
        if (!posts.length) return;

        posts.forEach(function (post, index) {
            post.classList.remove('tdt-news-card--featured', 'tdt-news-card--secondary');
            post.classList.add('tdt-news-card');

            if (index === 0) {
                post.classList.remove('tdt-news-card--hidden');
                post.classList.add('tdt-news-card--featured');
                post.removeAttribute('aria-hidden');
            } else if (index < 5) {
                post.classList.remove('tdt-news-card--hidden');
                post.classList.add('tdt-news-card--secondary');
                post.removeAttribute('aria-hidden');
            } else {
                post.classList.add('tdt-news-card--hidden');
                post.setAttribute('aria-hidden', 'true');
            }
        });
    }

    function runHero() {
        neutralizeHeroHover();
    }

    function runNews() {
        enforceNewsFive();
    }

    document.addEventListener('tdt:news-ready', runNews);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            runHero();
            if (document.querySelector('.tdt-news-grid')) runNews();
        }, { once: true });
    } else {
        runHero();
        if (document.querySelector('.tdt-news-grid')) runNews();
    }

    window.addEventListener('load', runHero, { once: true });
}());
