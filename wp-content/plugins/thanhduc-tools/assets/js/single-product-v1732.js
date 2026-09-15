(function () {
    'use strict';

    var SELECTOR = [
        '.related.products .box-image img:not(.tdt-related-secondary-image)',
        '.related-products-wrapper .box-image img:not(.tdt-related-secondary-image)'
    ].join(', ');

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function sameOrigin(img) {
        try {
            var url = new URL(img.currentSrc || img.src, window.location.href);
            return url.origin === window.location.origin;
        } catch (e) {
            return false;
        }
    }

    function analyzeAndZoom(img) {
        if (!img || img.dataset.tdtAutoCrop === 'done') return;
        if (!img.complete || !img.naturalWidth || !img.naturalHeight) return;
        img.dataset.tdtAutoCrop = 'done';

        if (!sameOrigin(img)) {
            img.classList.add('tdt-related-image-fallback-zoom');
            return;
        }

        var maxSample = 160;
        var ratio = Math.min(maxSample / img.naturalWidth, maxSample / img.naturalHeight, 1);
        var w = Math.max(1, Math.round(img.naturalWidth * ratio));
        var h = Math.max(1, Math.round(img.naturalHeight * ratio));
        var canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        var ctx = canvas.getContext('2d', { willReadFrequently: true });
        if (!ctx) return;

        try {
            ctx.drawImage(img, 0, 0, w, h);
            var data = ctx.getImageData(0, 0, w, h).data;
            var minX = w, minY = h, maxX = -1, maxY = -1;
            var threshold = 240;
            var alphaThreshold = 20;

            for (var y = 0; y < h; y += 1) {
                for (var x = 0; x < w; x += 1) {
                    var i = (y * w + x) * 4;
                    var r = data[i];
                    var g = data[i + 1];
                    var b = data[i + 2];
                    var a = data[i + 3];

                    if (a <= alphaThreshold) continue;
                    if (r >= threshold && g >= threshold && b >= threshold) continue;

                    if (x < minX) minX = x;
                    if (x > maxX) maxX = x;
                    if (y < minY) minY = y;
                    if (y > maxY) maxY = y;
                }
            }

            if (maxX < minX || maxY < minY) return;

            var boxW = maxX - minX + 1;
            var boxH = maxY - minY + 1;
            var occupancy = Math.max(boxW / w, boxH / h);

            if (occupancy >= 0.58) return;

            var target = 0.80;
            var scale = clamp(target / Math.max(occupancy, 0.06), 1.25, 7.2);
            var centerX = ((minX + maxX) / 2) / w;
            var centerY = ((minY + maxY) / 2) / h;
            var shiftX = (0.5 - centerX) * 100 * scale;
            var shiftY = (0.5 - centerY) * 100 * scale;

            img.style.setProperty('--tdt-related-scale', scale.toFixed(3));
            img.style.setProperty('--tdt-related-shift-x', shiftX.toFixed(2) + '%');
            img.style.setProperty('--tdt-related-shift-y', shiftY.toFixed(2) + '%');
            img.classList.add('tdt-related-image-autocrop');
        } catch (e) {
            img.classList.add('tdt-related-image-fallback-zoom');
        }
    }

    function processImage(img) {
        if (img.complete && img.naturalWidth) {
            analyzeAndZoom(img);
            return;
        }

        img.addEventListener('load', function () {
            analyzeAndZoom(img);
        }, { once: true });
    }

    function run() {
        if (!document.body.classList.contains('tdt-single-related-v173')) return;
        var images = document.querySelectorAll(SELECTOR);
        for (var i = 0; i < images.length; i += 1) {
            processImage(images[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', run, { once: true });
}());
