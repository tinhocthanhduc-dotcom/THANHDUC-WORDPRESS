(function () {
    'use strict';

    var scheduled = false;

    function ensureDimensions(img) {
        if (!img || !img.naturalWidth || !img.naturalHeight) return;
        if (!img.hasAttribute('width')) img.setAttribute('width', String(img.naturalWidth));
        if (!img.hasAttribute('height')) img.setAttribute('height', String(img.naturalHeight));
    }

    function optimizeImage(img) {
        if (!img || img.dataset.tdtPerf === '1') return;
        img.dataset.tdtPerf = '1';

        /* Keep hero/header loading behavior untouched so LCP is never pushed back. */
        if (img.closest('.tdt-home-hero-slider, header, .header-wrapper')) {
            return;
        }

        img.setAttribute('decoding', 'async');

        var rect = img.getBoundingClientRect();
        var belowFold = rect.top > (window.innerHeight || 800) * 1.15;

        if (belowFold) {
            img.setAttribute('loading', 'lazy');
            if (img.getAttribute('fetchpriority') !== 'high') {
                img.setAttribute('fetchpriority', 'low');
            }
        }

        if (img.complete) {
            ensureDimensions(img);
        } else {
            img.addEventListener('load', function () {
                ensureDimensions(img);
            }, { once: true });
        }
    }

    function optimizeIframe(frame) {
        if (!frame || frame.dataset.tdtPerf === '1') return;
        frame.dataset.tdtPerf = '1';

        var rect = frame.getBoundingClientRect();
        if (rect.top > (window.innerHeight || 800) * 1.15) {
            frame.setAttribute('loading', 'lazy');
        }
    }

    function optimizeMedia() {
        if (!document.body.classList.contains('home')) return;

        var root = document.querySelector('#main') || document.querySelector('main') || document.body;
        var images = root.querySelectorAll('img:not([data-tdt-perf="1"])');
        var frames = root.querySelectorAll('iframe:not([data-tdt-perf="1"])');

        for (var i = 0; i < images.length; i += 1) optimizeImage(images[i]);
        for (var j = 0; j < frames.length; j += 1) optimizeIframe(frames[j]);
    }

    function schedule() {
        if (scheduled) return;
        scheduled = true;

        var task = function () {
            scheduled = false;
            optimizeMedia();
        };

        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(task, { timeout: 700 });
        } else {
            window.setTimeout(task, 80);
        }
    }

    document.addEventListener('tdt:commerce-ready', schedule);
    document.addEventListener('tdt:news-ready', schedule);
    document.addEventListener('tdt:product-cards-ready', schedule);
    document.addEventListener('tdt:rich-headings-ready', schedule);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', schedule, { once: true });
    } else {
        schedule();
    }

    window.addEventListener('load', schedule, { once: true });
}());
