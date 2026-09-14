(function () {
    'use strict';

    function svg(type) {
        var icons = {
            ink: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10l2 4v12H5V7l2-4Z"/><path d="M7 8h10M9 12h6M9 16h6"/></svg>',
            printer: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5"/><path d="M6 17H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/></svg>',
            used: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5"/><path d="M6 17H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2 2h16a2 2 0 0 1 2-2v-5a2 2 0 0 1-2-2h-2"/><path d="M7 14h10v7H7z"/><path d="m17 5 2 2 3-3"/></svg>',
            scan: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7V4h3M17 4h3v3M20 17v3h-3M7 20H4v-3"/><path d="M7 8h10v8H7z"/><path d="M9 11h6M9 13h6"/></svg>',
            refill: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v7"/><path d="m9 7 3 3 3-3"/><path d="M5 13a7 7 0 1 0 14 0"/><path d="M8 13h8"/></svg>',
            repair: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 6 4-4 2 2-4 4"/><path d="m13 7 4 4-8 8H5v-4z"/><path d="m4 20 3-3"/></svg>'
        };
        return icons[type] || icons.printer;
    }

    function card(item) {
        var a = document.createElement('a');
        a.className = 'tdt-home-shortcut';
        a.href = item.href;
        a.innerHTML = '<span class="tdt-home-shortcut__icon">' + svg(item.icon) + '</span>' +
            '<span class="tdt-home-shortcut__text">' +
            '<span class="tdt-home-shortcut__name">' + item.name + '</span>' +
            '<span class="tdt-home-shortcut__desc">' + item.desc + '</span>' +
            '</span>';
        return a;
    }

    function allowHeroBreakout(hero) {
        var node = hero.parentElement;
        while (node && node !== document.body && node.id !== 'main') {
            node.style.setProperty('overflow-x', 'visible', 'important');
            if (node.classList.contains('section-content')) {
                break;
            }
            node = node.parentElement;
        }
    }

    function alignHeroToShortcuts() {
        var hero = document.querySelector('.tdt-home-hero-row');
        var target = document.querySelector('.tdt-home-shortcuts');
        if (!hero || !target) return;

        allowHeroBreakout(hero);

        var targetRect = target.getBoundingClientRect();
        if (!targetRect.width) return;

        /* Step 4D.6: the legacy UX Builder parent is narrower than the new
         * 1200px homepage container. Align the hero by measured geometry rather
         * than by the parent's percentage-based centering. This removes the
         * persistent blank strip on the left without stretching the artwork. */
        hero.style.setProperty('left', 'auto', 'important');
        hero.style.setProperty('right', 'auto', 'important');
        hero.style.setProperty('transform', 'none', 'important');
        hero.style.setProperty('width', targetRect.width + 'px', 'important');
        hero.style.setProperty('max-width', 'none', 'important');
        hero.style.setProperty('margin-left', '0px', 'important');
        hero.style.setProperty('margin-right', '0px', 'important');

        var currentRect = hero.getBoundingClientRect();
        var delta = targetRect.left - currentRect.left;

        if (Math.abs(delta) > 0.5) {
            hero.style.setProperty('margin-left', delta + 'px', 'important');
        }

        hero.classList.add('tdt-home-hero-aligned');
    }

    function ensureShortcuts() {
        var hero = document.querySelector('.tdt-home-hero-row');
        if (!hero) return;

        var section = document.querySelector('.tdt-home-shortcuts');
        if (!section) {
            section = document.createElement('section');
            section.className = 'tdt-home-shortcuts';
            section.setAttribute('aria-label', 'Danh mục nổi bật');

            var grid = document.createElement('div');
            grid.className = 'tdt-home-shortcuts__grid';

            var items = [
                {name:'MỰC IN', desc:'HP, Canon, Brother, Epson', href:'/muc-in/', icon:'ink'},
                {name:'MÁY IN MỚI', desc:'Văn phòng, Wi-Fi, 2 mặt', href:'/may-in/', icon:'printer'},
                {name:'MÁY IN CŨ', desc:'Đã kiểm tra, có bảo hành', href:'/may-in-cu/', icon:'used'},
                {name:'MÁY SCAN', desc:'Scan hồ sơ, tài liệu', href:'/may-scan-tai-lieu/', icon:'scan'},
                {name:'NẠP MỰC', desc:'Hỗ trợ tận nơi TP.HCM', href:'/nap-muc-may-in/', icon:'refill'},
                {name:'SỬA MÁY IN', desc:'Kiểm tra và sửa chữa', href:'/dich-vu/dich-vu-may-in/', icon:'repair'}
            ];

            items.forEach(function (item) { grid.appendChild(card(item)); });
            section.appendChild(grid);
            hero.insertAdjacentElement('afterend', section);
        }

        window.requestAnimationFrame(function () {
            alignHeroToShortcuts();
            window.requestAnimationFrame(alignHeroToShortcuts);
        });
    }

    function run() {
        if (!document.body.classList.contains('home')) return;
        ensureShortcuts();
    }

    var resizeTimer;
    window.addEventListener('resize', function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(alignHeroToShortcuts, 100);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }

    window.setTimeout(run, 500);
    window.setTimeout(run, 1200);
    window.setTimeout(alignHeroToShortcuts, 2000);
}());
