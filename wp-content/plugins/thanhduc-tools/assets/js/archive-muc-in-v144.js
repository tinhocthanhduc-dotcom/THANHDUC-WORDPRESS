(function () {
    'use strict';

    function keepSingleProductImage() {
        if (!document.body.classList.contains('tdt-muc-in-v144')) return;

        var mediaBlocks = document.querySelectorAll('.products .box-image');

        for (var i = 0; i < mediaBlocks.length; i += 1) {
            var images = mediaBlocks[i].querySelectorAll('img');

            if (images.length <= 1) continue;

            for (var j = 1; j < images.length; j += 1) {
                images[j].classList.add('tdt-archive-secondary-image');
                images[j].setAttribute('aria-hidden', 'true');
            }
        }
    }

    function run() {
        keepSingleProductImage();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }

    window.addEventListener('load', keepSingleProductImage, { once: true });
}());
