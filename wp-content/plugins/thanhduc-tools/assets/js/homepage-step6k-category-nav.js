(function () {
    'use strict';

    var ITEMS = [
        { keys: ['MỰC IN CHÍNH HÃNG'], label: 'Mực chính hãng', id: 'tdt-muc-chinh-hang' },
        { keys: ['MỰC IN TƯƠNG THÍCH', 'MỰC IN TƯƠNG THÍCH GIÁ RẺ'], label: 'Mực tương thích', id: 'tdt-muc-tuong-thich' },
        { keys: ['MÁY IN'], label: 'Máy in', id: 'tdt-may-in' },
        { keys: ['MÁY IN CŨ'], label: 'Máy in cũ', id: 'tdt-may-in-cu' },
        { keys: ['VẬT TƯ PHOTOCOPY'], label: 'Vật tư photocopy', id: 'tdt-vat-tu-photocopy' },
        { keys: ['THIẾT BỊ TIN HỌC'], label: 'Thiết bị tin học', id: 'tdt-thiet-bi-tin-hoc' },
        { keys: ['MÁY SCAN'], label: 'Máy scan', id: 'tdt-may-scan' },
        { keys: ['TIN TỨC - SỰ KIỆN'], label: 'Tin tức', id: 'tdt-tin-tuc' }
    ];

    var state = {
        nav: null,
        inner: null,
        sections: [],
        ticking: false,
        lastActive: ''
    };

    function normalize(value) {
        return (value || '')
            .replace(/[–—]/g, '-')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function isVisible(node) {
        if (!node) return false;
        if (node.closest('.tdt-home-commerce-hidden')) return false;
        return node.getClientRects().length > 0;
    }

    function findHeading(item) {
        var nodes = document.querySelectorAll('.tdt-product-heading, .tdt-news-heading');

        for (var i = 0; i < nodes.length; i += 1) {
            if (!isVisible(nodes[i])) continue;
            var text = normalize(nodes[i].textContent);
            if (item.keys.indexOf(text) !== -1) return nodes[i];
        }

        return null;
    }

    function getTarget(heading) {
        if (!heading) return null;

        if (heading.classList.contains('tdt-news-heading')) {
            return heading.closest('.tdt-news-section') ||
                heading.closest('.tdt-news-title-wrap') ||
                heading;
        }

        return heading.closest('.tdt-product-title-container') ||
            heading.closest('.tdt-home-commerce-title') ||
            heading.closest('.tdt-product-titlebar') ||
            heading;
    }

    function resolveSections() {
        var sections = [];

        ITEMS.forEach(function (item) {
            var heading = findHeading(item);
            var target = getTarget(heading);
            if (!heading || !target || !isVisible(target)) return;

            target.id = item.id;
            target.classList.add('tdt-home-category-target');

            sections.push({
                id: item.id,
                label: item.label,
                target: target,
                heading: heading,
                link: null
            });
        });

        return sections;
    }

    function getMain() {
        return document.querySelector('#main') || document.querySelector('main');
    }

    function getDirectChildWithinMain(node, main) {
        if (!node || !main) return null;
        var current = node;

        while (current && current.parentElement && current.parentElement !== main) {
            current = current.parentElement;
        }

        return current && current.parentElement === main ? current : null;
    }

    function buildNav(sections) {
        if (!sections.length) return null;

        var existing = document.querySelector('.tdt-home-category-nav');
        if (existing) existing.remove();

        var nav = document.createElement('nav');
        nav.className = 'tdt-home-category-nav';
        nav.setAttribute('aria-label', 'Điều hướng nhanh danh mục trang chủ');

        var inner = document.createElement('div');
        inner.className = 'tdt-home-category-nav__inner';

        var label = document.createElement('span');
        label.className = 'tdt-home-category-nav__label';
        label.textContent = 'Xem nhanh';
        inner.appendChild(label);

        sections.forEach(function (section) {
            var link = document.createElement('a');
            link.className = 'tdt-home-category-nav__link';
            link.href = '#' + section.id;
            link.textContent = section.label;
            link.dataset.target = section.id;
            section.link = link;
            inner.appendChild(link);
        });

        nav.appendChild(inner);
        state.nav = nav;
        state.inner = inner;
        state.sections = sections;

        return nav;
    }

    function insertNav(nav, sections) {
        if (!nav || !sections.length) return false;

        var main = getMain();
        var firstTarget = sections[0].target;

        if (main) {
            var directChild = getDirectChildWithinMain(firstTarget, main);
            if (directChild) {
                main.insertBefore(nav, directChild);
                return true;
            }
        }

        if (firstTarget.parentElement) {
            firstTarget.parentElement.insertBefore(nav, firstTarget);
            return true;
        }

        return false;
    }

    function getHeaderOffset() {
        var candidates = document.querySelectorAll(
            '.header-wrapper.stuck, .header-wrapper .stuck, .header-main.stuck'
        );
        var bottom = 0;

        for (var i = 0; i < candidates.length; i += 1) {
            var rect = candidates[i].getBoundingClientRect();
            if (rect.height <= 0 || rect.bottom <= 0) continue;
            bottom = Math.max(bottom, Math.min(rect.bottom, 180));
        }

        return Math.max(0, Math.round(bottom));
    }

    function getScrollOffset() {
        var header = getHeaderOffset();
        var navHeight = state.nav ? state.nav.offsetHeight : 48;
        return header + navHeight + 12;
    }

    /* Keep the active chip visible WITHOUT scrollIntoView(). The latter can also
     * move the document vertically and can fight the user's mouse wheel while the
     * sticky quick-nav is on screen. */
    function centerLinkHorizontally(link, behavior) {
        if (!state.inner || !link) return;
        if (state.inner.scrollWidth <= state.inner.clientWidth + 1) return;

        var innerRect = state.inner.getBoundingClientRect();
        var linkRect = link.getBoundingClientRect();
        var targetLeft = state.inner.scrollLeft + (linkRect.left - innerRect.left) -
            ((state.inner.clientWidth - linkRect.width) / 2);
        var maxLeft = Math.max(0, state.inner.scrollWidth - state.inner.clientWidth);
        targetLeft = Math.max(0, Math.min(maxLeft, targetLeft));

        if (typeof state.inner.scrollTo === 'function') {
            state.inner.scrollTo({ left: targetLeft, behavior: behavior || 'smooth' });
        } else {
            state.inner.scrollLeft = targetLeft;
        }
    }

    function setActive(id, centerHorizontally) {
        if (!id || state.lastActive === id) return;
        state.lastActive = id;

        state.sections.forEach(function (section) {
            if (!section.link) return;
            var active = section.id === id;
            section.link.classList.toggle('is-active', active);
            if (active) {
                section.link.setAttribute('aria-current', 'true');
                if (centerHorizontally) {
                    centerLinkHorizontally(section.link, 'smooth');
                }
            } else {
                section.link.removeAttribute('aria-current');
            }
        });
    }

    function updateHeaderOffset() {
        if (!state.nav) return;
        state.nav.style.setProperty('--tdt-quicknav-top', getHeaderOffset() + 'px');
    }

    function updateStickyState() {
        if (!state.nav) return;
        var headerOffset = getHeaderOffset();
        var rect = state.nav.getBoundingClientRect();
        var stuck = window.scrollY > 80 && rect.top <= headerOffset + 1;
        state.nav.classList.toggle('is-stuck', stuck);
    }

    function updateActiveFromScroll() {
        if (!state.sections.length) return;

        var probe = window.scrollY + getScrollOffset() + 18;
        var active = state.sections[0];

        state.sections.forEach(function (section) {
            var top = section.target.getBoundingClientRect().top + window.scrollY;
            if (top <= probe) active = section;
        });

        setActive(active.id, true);
    }

    function onViewportChange() {
        if (state.ticking) return;
        state.ticking = true;

        window.requestAnimationFrame(function () {
            updateHeaderOffset();
            updateStickyState();
            updateActiveFromScroll();
            state.ticking = false;
        });
    }

    function bindWheelPassthrough() {
        if (!state.inner || state.inner.dataset.wheelBound === '1') return;
        state.inner.dataset.wheelBound = '1';

        state.inner.addEventListener('wheel', function (event) {
            /* Preserve browser zoom gestures. */
            if (event.ctrlKey || event.metaKey) return;

            var absX = Math.abs(event.deltaX);
            var absY = Math.abs(event.deltaY);
            var verticalIntent = absY >= absX && !event.shiftKey;

            if (verticalIntent) {
                /* A horizontal overflow container can consume the wheel in some
                 * Chrome/trackpad cases. Explicitly pass vertical motion to the
                 * document so hovering Xem nhanh never traps page scrolling. */
                event.preventDefault();
                window.scrollBy({ top: event.deltaY, left: 0, behavior: 'auto' });
                return;
            }

            var horizontalDelta = event.shiftKey && absY ? event.deltaY : event.deltaX;
            if (!horizontalDelta) return;

            event.preventDefault();
            state.inner.scrollLeft += horizontalDelta;
        }, { passive: false });
    }

    function bindNav() {
        if (!state.nav || state.nav.dataset.bound === '1') return;
        state.nav.dataset.bound = '1';

        state.nav.addEventListener('click', function (event) {
            var link = event.target.closest('.tdt-home-category-nav__link');
            if (!link) return;

            var id = link.dataset.target;
            var section = state.sections.find(function (item) { return item.id === id; });
            if (!section) return;

            event.preventDefault();

            var top = section.target.getBoundingClientRect().top + window.scrollY - getScrollOffset();
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            setActive(id, true);

            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#' + id);
            }
        });

        bindWheelPassthrough();
        window.addEventListener('scroll', onViewportChange, { passive: true });
        window.addEventListener('resize', onViewportChange, { passive: true });
    }

    function handleInitialHash() {
        if (!window.location.hash) return;
        var id = window.location.hash.replace('#', '');
        var section = state.sections.find(function (item) { return item.id === id; });
        if (!section) return;

        window.setTimeout(function () {
            var top = section.target.getBoundingClientRect().top + window.scrollY - getScrollOffset();
            window.scrollTo({ top: Math.max(0, top), behavior: 'auto' });
            setActive(id, true);
        }, 80);
    }

    function init() {
        if (!document.body.classList.contains('home')) return;

        var sections = resolveSections();
        if (sections.length < 2) return;

        var nav = buildNav(sections);
        if (!insertNav(nav, sections)) return;

        bindNav();
        updateHeaderOffset();
        updateStickyState();
        updateActiveFromScroll();
        handleInitialHash();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    /* One fallback pass for cached UX Builder markup that receives classes after load. */
    window.setTimeout(function () {
        if (!document.querySelector('.tdt-home-category-nav')) init();
    }, 900);
}());
