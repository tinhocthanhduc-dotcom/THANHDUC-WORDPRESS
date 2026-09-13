(function () {
    'use strict';

    function normalizeText(value) {
        return (value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function findSmallestMatchingElement(root, needle) {
        var candidates = root.querySelectorAll(
            '.header-nav-main > li, .header-nav > li, .flex-col > .nav > li, .header-block, .html, .header-button'
        );
        var best = null;
        var bestLength = Infinity;

        Array.prototype.forEach.call(candidates, function (element) {
            var text = normalizeText(element.textContent);
            if (text.indexOf(needle) === -1) {
                return;
            }

            if (text.length < bestLength) {
                best = element;
                bestLength = text.length;
            }
        });

        return best;
    }

    function tagHeaderElements() {
        var main = document.querySelector('.header-main');
        if (!main) {
            return;
        }

        var hotline = findSmallestMatchingElement(main, 'HOTLINE');
        var tech = findSmallestMatchingElement(main, 'HO TRO KY THUAT');

        if (hotline) {
            hotline.classList.add('tdt-header-contact');
        }

        if (tech) {
            tech.classList.add('tdt-header-tech');
        }

        if (hotline && tech && hotline.parentElement === tech.parentElement) {
            hotline.parentElement.classList.add('tdt-header-contact-group');
        }

        var search = main.querySelector('.header-search-form-wrapper, .searchform-wrapper, .searchform');
        if (search) {
            var searchContainer = search.closest('li') || search;
            searchContainer.classList.add('tdt-header-search');
        }

        var cart = main.querySelector('.cart-item, .header-cart-link');
        if (cart) {
            var cartContainer = cart.closest('.cart-item') || cart.closest('li') || cart;
            cartContainer.classList.add('tdt-header-cart');
        }
    }

    function initStickyState() {
        var wrapper = document.querySelector('.header-wrapper');
        if (!wrapper) {
            return;
        }

        var ticking = false;

        function update() {
            wrapper.classList.toggle('tdt-header-scrolled', window.scrollY > 24);
            ticking = false;
        }

        function onScroll() {
            if (ticking) {
                return;
            }

            ticking = true;
            window.requestAnimationFrame(update);
        }

        update();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    function init() {
        tagHeaderElements();
        initStickyState();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
