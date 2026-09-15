(function ($) {
    'use strict';

    if (!$) return;

    function enhanceSearchForm(form, index) {
        var input = form.querySelector('.search-field, input[type="search"][name="s"]');
        var results = form.querySelector('.live-search-results');
        if (!input || !results) return false;

        input.setAttribute('placeholder', 'Nhập model máy hoặc mã mực: 4003DW, W1510A...');
        input.setAttribute('aria-label', 'Tìm sản phẩm theo model máy, mã mực hoặc SKU');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('autocapitalize', 'off');
        input.setAttribute('spellcheck', 'false');

        var listId = results.id || ('tdt-live-search-results-' + index);
        results.id = listId;
        results.setAttribute('aria-live', 'polite');
        results.setAttribute('aria-label', 'Gợi ý sản phẩm');
        input.setAttribute('aria-controls', listId);
        input.setAttribute('aria-expanded', 'false');

        var $input = $(input);
        if (typeof $.fn.devbridgeAutocomplete === 'function') {
            var instance = $input.devbridgeAutocomplete();
            if (instance && !input.dataset.tdtV182Autocomplete) {
                instance.setOptions({
                    minChars: 3,
                    deferRequestBy: 250,
                    maxHeight: 420,
                    showNoSuggestionNotice: true,
                    noSuggestionNotice: 'Không tìm thấy sản phẩm phù hợp'
                });
                input.dataset.tdtV182Autocomplete = '1';
            }
        }

        if (!results.dataset.tdtV182Observer && window.MutationObserver) {
            var syncAria = function () {
                var box = results.querySelector('.autocomplete-suggestions');
                var options = results.querySelectorAll('.autocomplete-suggestion');
                var visible = !!(box && options.length && window.getComputedStyle(box).display !== 'none');

                input.setAttribute('aria-expanded', visible ? 'true' : 'false');
                if (box) box.setAttribute('role', 'listbox');
                options.forEach(function (option) {
                    option.setAttribute('role', 'option');
                });
            };

            new MutationObserver(syncAria).observe(results, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['style', 'class']
            });
            results.dataset.tdtV182Observer = '1';
            syncAria();
        }

        form.classList.add('tdt-live-search-v182');
        return !!input.dataset.tdtV182Autocomplete;
    }

    function enhanceAll() {
        var forms = document.querySelectorAll('form.searchform');
        var ready = true;
        forms.forEach(function (form, index) {
            if (!enhanceSearchForm(form, index + 1)) ready = false;
        });
        return ready;
    }

    $(function () {
        enhanceAll();

        // Flatsome initializes its Devbridge autocomplete on DOM ready too.
        // Retry briefly so our options apply regardless of ready-handler order.
        [100, 350, 900, 1600].forEach(function (delay) {
            window.setTimeout(enhanceAll, delay);
        });
    });
}(window.jQuery));
