(function ($) {
    'use strict';

    $(function () {
        var $wrap = $('.tax-product_cat.woocommerce .shop-container .term-description');
        if (!$wrap.length) {
            return;
        }

        var collapsedHeight = 300;
        var currentHeight = $wrap.outerHeight();
        if (currentHeight <= collapsedHeight) {
            return;
        }

        $wrap.css('height', collapsedHeight + 'px');
        $wrap.append('<div class="chowordpress_readmore_taxonomy_flatsome chowordpress_readmore_taxonomy_flatsome_show"><a title="Xem thêm" href="#">Xem thêm</a></div>');
        $wrap.append('<div class="chowordpress_readmore_taxonomy_flatsome chowordpress_readmore_taxonomy_flatsome_less" style="display:none"><a title="Thu gọn" href="#">Thu gọn</a></div>');

        $wrap.on('click', '.chowordpress_readmore_taxonomy_flatsome_show a', function (event) {
            event.preventDefault();
            $wrap.css('height', 'auto');
            $wrap.find('.chowordpress_readmore_taxonomy_flatsome_show').hide();
            $wrap.find('.chowordpress_readmore_taxonomy_flatsome_less').show();
        });

        $wrap.on('click', '.chowordpress_readmore_taxonomy_flatsome_less a', function (event) {
            event.preventDefault();
            $wrap.css('height', collapsedHeight + 'px');
            $wrap.find('.chowordpress_readmore_taxonomy_flatsome_show').show();
            $wrap.find('.chowordpress_readmore_taxonomy_flatsome_less').hide();
        });
    });
})(jQuery);
