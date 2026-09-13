(function () {
    'use strict';

    function normalizeText(value) {
        return (value || '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function markHeaderItems(masthead) {
        var items = masthead.querySelectorAll('li, .header-block, .icon-box, .html');
        items.forEach(function (item) {
            var text = normalizeText(item.textContent);
            if (!text) return;

            if (text.indexOf('hỗ trợ kỹ thuật') !== -1 || text.indexOf('0888.799.559') !== -1) {
                item.classList.add('tdt-header-support');
            }

            if (text.indexOf('hotline') !== -1 || text.indexOf('0888.304.668') !== -1) {
                item.classList.add('tdt-header-hotline');
            }
        });
    }

    function buildSearchSuggestions() {
        var masthead = document.getElementById('masthead');
        if (!masthead) return;

        markHeaderItems(masthead);

        var input = masthead.querySelector('input[type="search"], input.search-field, input[name="s"]');
        if (!input) return;

        input.setAttribute('placeholder', 'Tìm mã mực, model máy in, máy in cũ...');
        input.setAttribute('autocomplete', 'off');

        var form = input.closest('form');
        if (!form) return;

        var host = form.parentElement;
        if (!host) return;
        host.classList.add('tdt-search-enhanced');

        var row = host.querySelector('.tdt-search-suggestions');
        if (!row) {
            var suggestions = [
                ['HP 12A', '/?s=HP+12A&post_type=product'],
                ['Canon 2900', '/?s=Canon+2900&post_type=product'],
                ['TN-B022', '/?s=TN-B022&post_type=product'],
                ['Brother 2701DW', '/?s=Brother+2701DW&post_type=product'],
                ['Epson 003', '/?s=Epson+003&post_type=product'],
                ['Máy in cũ', '/may-in-cu/']
            ];

            row = document.createElement('div');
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

        function openSuggestions() {
            host.classList.add('tdt-search-open');
        }

        function closeSuggestionsSoon() {
            window.setTimeout(function () {
                var active = document.activeElement;
                if (!host.contains(active)) {
                    host.classList.remove('tdt-search-open');
                }
            }, 120);
        }

        if (!host.dataset.tdtSearchBound) {
            input.addEventListener('focus', openSuggestions);
            input.addEventListener('click', openSuggestions);
            input.addEventListener('blur', closeSuggestionsSoon);
            row.addEventListener('mousedown', function (event) {
                event.preventDefault();
            });
            document.addEventListener('click', function (event) {
                if (!host.contains(event.target)) {
                    host.classList.remove('tdt-search-open');
                }
            });
            host.dataset.tdtSearchBound = '1';
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', buildSearchSuggestions);
    } else {
        buildSearchSuggestions();
    }

    window.setTimeout(buildSearchSuggestions, 500);
    window.setTimeout(buildSearchSuggestions, 1200);
}());
