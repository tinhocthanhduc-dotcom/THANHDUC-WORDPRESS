(function () {
    'use strict';

    function polishArchive() {
        if (!document.body.classList.contains('tdt-blog-category-v1835')) return;

        document.querySelectorAll('#post-list > article').forEach(function (article) {
            var link = article.querySelector('.more-link');
            if (link) {
                var title = article.querySelector('.entry-title a');
                link.textContent = 'Xem bài viết →';
                if (title && title.textContent) {
                    link.setAttribute('aria-label', 'Xem bài viết: ' + title.textContent.trim());
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', polishArchive, { once: true });
    } else {
        polishArchive();
    }
}());
