(function () {
    'use strict';

    function initThanhDucHeaderSearch() {
        var wrapper = document.querySelector('#masthead .header-search-form-wrapper');
        if (!wrapper || wrapper.dataset.tdtSearchReady === '1') {
            return;
        }

        var input = wrapper.querySelector('input.search-field, input[type="search"], input[type="text"][name="s"]');
        if (!input) {
            return;
        }

        wrapper.dataset.tdtSearchReady = '1';
        wrapper.classList.add('tdt-search-enhanced');

        input.setAttribute('placeholder', 'Tìm mã mực, model máy in, máy in cũ...');
        input.setAttribute('aria-label', 'Tìm mã mực hoặc model máy in');

        if (wrapper.querySelector('.tdt-search-suggestions')) {
            return;
        }

        var items = [
            ['HP 12A', '/?s=HP+12A&post_type=product'],
            ['HP 107A', '/?s=HP+107A&post_type=product'],
            ['Canon 2900', '/?s=Canon+2900&post_type=product'],
            ['Brother TN-B022', '/?s=TN-B022&post_type=product'],
            ['Epson 003', '/?s=Epson+003&post_type=product'],
            ['Máy in cũ', '/may-in-cu/'],
            ['Máy in Wi-Fi', '/?s=may+in+wifi&post_type=product']
        ];

        var nav = document.createElement('nav');
        nav.className = 'tdt-search-suggestions';
        nav.setAttribute('aria-label', 'Từ khóa tìm kiếm nhanh');

        items.forEach(function (item) {
            var link = document.createElement('a');
            link.href = item[1];
            link.textContent = item[0];
            nav.appendChild(link);
        });

        wrapper.appendChild(nav);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initThanhDucHeaderSearch);
    } else {
        initThanhDucHeaderSearch();
    }
}());
