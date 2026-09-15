<?php
/**
 * v1.7.4.1 - Final visual polish on top of the consolidated v1.7.4.0 runtime.
 *
 * This is intentionally small and only adjusts final sizing. It does not add
 * image filters, alter render paths, or reintroduce broad Flatsome selectors.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $css = <<<'CSS'
/* v1.7.4.1 final sizing polish */
@media (min-width:850px) {
    body.tdt-single-product .product-gallery .woocommerce-product-gallery__image,
    body.tdt-single-product .product-gallery .product-gallery-slider .slide,
    body.tdt-single-product .product-gallery .flickity-slider > div {
        min-height:382px;
    }

    body.tdt-single-product .product-gallery img.wp-post-image,
    body.tdt-single-product .product-gallery .woocommerce-product-gallery__image img,
    body.tdt-single-product .product-gallery .product-gallery-slider img {
        max-width:98%;
        max-height:370px;
    }

    body.tdt-single-product .related .box-image,
    body.tdt-single-product .related-products-wrapper .box-image {
        height:204px;
        min-height:204px;
        max-height:204px;
        padding:9px 10px 5px;
    }

    body.tdt-single-product .related .box-image > .image-zoom_in > a > img:first-child,
    body.tdt-single-product .related .box-image > .image-zoom > a > img:first-child,
    body.tdt-single-product .related .box-image > .image-cover > a > img:first-child,
    body.tdt-single-product .related .box-image > .image-none > a > img:first-child,
    body.tdt-single-product .related .box-image > .image-fade_in_back > a > img:first-child,
    body.tdt-single-product .related-products-wrapper .box-image > .image-zoom_in > a > img:first-child,
    body.tdt-single-product .related-products-wrapper .box-image > .image-zoom > a > img:first-child,
    body.tdt-single-product .related-products-wrapper .box-image > .image-cover > a > img:first-child,
    body.tdt-single-product .related-products-wrapper .box-image > .image-none > a > img:first-child,
    body.tdt-single-product .related-products-wrapper .box-image > .image-fade_in_back > a > img:first-child {
        max-width:91%;
        max-height:184px;
    }

    body.tdt-single-product .related .box-text,
    body.tdt-single-product .related-products-wrapper .box-text {
        padding:9px 11px 10px;
    }

    body.tdt-single-product .related .product-title,
    body.tdt-single-product .related .name,
    body.tdt-single-product .related-products-wrapper .product-title,
    body.tdt-single-product .related-products-wrapper .name {
        min-height:39px;
        margin-bottom:6px;
        line-height:1.38;
    }

    body.tdt-single-product .related .price-wrapper,
    body.tdt-single-product .related-products-wrapper .price-wrapper {
        min-height:25px;
        margin-bottom:5px;
    }

    body.tdt-single-product .related .add-to-cart-button .button,
    body.tdt-single-product .related .box-text a.button,
    body.tdt-single-product .related-products-wrapper .add-to-cart-button .button,
    body.tdt-single-product .related-products-wrapper .box-text a.button {
        min-height:35px;
        padding:6px 9px;
    }
}
CSS;

    wp_add_inline_style('thanhduc-single-product-v1740', $css);
}, 10000);
