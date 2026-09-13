(function () {
    'use strict';

    function buildSearchSuggestions() {
        var masthead = document.getElementById('masthead');
        if (!masthead) return;

        var input = masthead.querySelector('input[type="search"], input.search-field, input[name="s"]');
        if (!input) return;

        input.setAttribute('placeholder', 'Tìm mã mực, model máy in, máy in cũ...');
        input.setAttribute('autocomplete', 'off');

        var form = input.closest('form');
        if (!form) return;

        var host = form.parentElement;
        if (!host) return;

        if (!host.classList.contains('tdt-search-enhanced')) {
            host.classList.add('tdt-search-enhanced');
        }

        if (host.querySelector('.tdt-search-suggestions')) return;

        var suggestions = [
            ['HP 12A', '/?s=HP+12A&post_type=product'],
            ['Canon 2900', '/?s=Canon+2900&post_type=product'],
            ['Canon 3300', '/?s=Canon+3300&post_type=product'],
            ['TN-B022', '/?s=TN-B022&post_type=product'],
            ['Brother 2701DW', '/?s=Brother+2701DW&post_type=product'],
            ['Epson 003', '/?s=Epson+003&post_type=product'],
            ['Máy in cũ', '/may-in-cu/'],
            ['Nạp mực', '/dich-vu-nap-muc-may-in/']
        ];

        var row = document.createElement('div');
        row.className = 'tdt-search-suggestions';
        row.setAttribute('aria-label', 'Từ khóa tìm kiếm nhanh');

        suggestions.forEach(function (item) {
            var link = document.createElement('a');
            link.href = item[1];
            link.textContent = item[0];
            row.appendChild(link);
        });

        host.appendChild(row);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', buildSearchSuggestions);
    } else {
        buildSearchSuggestions();
    }

    window.setTimeout(buildSearchSuggestions, 500);
    window.setTimeout(buildSearchSuggestions, 1200);
}());
