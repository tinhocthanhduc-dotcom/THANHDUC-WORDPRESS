(function () {
    'use strict';

    function directMenuItems(dropdown) {
        return Array.prototype.filter.call(dropdown.children, function (child) {
            return child && child.tagName === 'LI';
        });
    }

    function enhanceDesktopMenu() {
        var topItems = document.querySelectorAll('.header-main .header-nav-main > li.menu-item-has-children');

        Array.prototype.forEach.call(topItems, function (item) {
            var dropdown = null;

            Array.prototype.some.call(item.children, function (child) {
                if (child.classList && (child.classList.contains('nav-dropdown') || child.classList.contains('sub-menu'))) {
                    dropdown = child;
                    return true;
                }
                return false;
            });

            if (!dropdown) {
                return;
            }

            /* Respect Flatsome/UX Builder menus that already define their own full-width layout. */
            if (
                dropdown.classList.contains('nav-dropdown-full') ||
                dropdown.querySelector('.ux-menu, .ux-block, .row, .col')
            ) {
                return;
            }

            var count = directMenuItems(dropdown).length;
            if (count < 9) {
                return;
            }

            item.classList.add('tdt-nav-long');

            if (count >= 21) {
                item.classList.add('tdt-nav-cols-4');
            } else if (count >= 14) {
                item.classList.add('tdt-nav-cols-3');
            } else {
                item.classList.add('tdt-nav-cols-2');
            }
        });
    }

    function init() {
        enhanceDesktopMenu();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
