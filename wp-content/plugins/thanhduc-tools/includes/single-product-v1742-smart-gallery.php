<?php
/**
 * v1.7.4.2 - Smart main gallery image fallback.
 *
 * Keeps native WooCommerce images when the source already fills the canvas.
 * Only sources with excessive internal whitespace use the existing v4
 * normalized derivative. Full-size originals for zoom/lightbox stay intact.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_v1742_gallery_size_name')) {
    function thanhduc_v1742_gallery_size_name() {
        return 'tdt_product_smart_gallery_v1742';
    }
}

if (!function_exists('thanhduc_v1742_source_metrics')) {
    function thanhduc_v1742_source_metrics($attachment_id) {
        static $runtime = [];

        $attachment_id = absint($attachment_id);
        if (!$attachment_id || !wp_attachment_is_image($attachment_id)) {
            return false;
        }
        if (array_key_exists($attachment_id, $runtime)) {
            return $runtime[$attachment_id];
        }

        $source = get_attached_file($attachment_id);
        if (!$source || !is_file($source) || !is_readable($source)) {
            return $runtime[$attachment_id] = false;
        }

        $signature = substr(md5(
            (string) @filemtime($source) . '|' .
            (string) @filesize($source) . '|smart-gallery-v1742-1'
        ), 0, 12);
        $transient_key = 'tdt1742_occ_' . $attachment_id . '_' . $signature;
        $cached = get_transient($transient_key);
        if (is_array($cached) && isset($cached['normalize'])) {
            return $runtime[$attachment_id] = $cached;
        }

        $size = @getimagesize($source);
        if (!$size || empty($size[0]) || empty($size[1]) || !function_exists('thanhduc_v1740_detect_bbox')) {
            return $runtime[$attachment_id] = false;
        }

        $bbox = thanhduc_v1740_detect_bbox($source);
        if (!$bbox || empty($bbox['w']) || empty($bbox['h'])) {
            $metrics = [
                'normalize' => false,
                'reason' => 'bbox_unavailable',
                'width_ratio' => 1,
                'height_ratio' => 1,
                'area_ratio' => 1,
            ];
            set_transient($transient_key, $metrics, MONTH_IN_SECONDS);
            return $runtime[$attachment_id] = $metrics;
        }

        $source_w = max(1, (int) $size[0]);
        $source_h = max(1, (int) $size[1]);
        $width_ratio = min(1, max(0, (float) $bbox['w'] / $source_w));
        $height_ratio = min(1, max(0, (float) $bbox['h'] / $source_h));
        $area_ratio = $width_ratio * $height_ratio;
        $max_ratio = max($width_ratio, $height_ratio);

        /*
         * Conservative thresholds:
         * - If BOTH dimensions occupy less than 55%, whitespace is clearly large.
         * - Or normalize a sparse object only when its largest dimension is still
         *   below 72%. This avoids changing normal tall bottles / narrow products
         *   whose height already fills the frame.
         */
        $normalize = (
            ($width_ratio < 0.55 && $height_ratio < 0.55) ||
            ($max_ratio < 0.72 && $area_ratio < 0.18)
        );

        $metrics = [
            'normalize' => (bool) $normalize,
            'reason' => $normalize ? 'excess_whitespace' : 'native_ok',
            'width_ratio' => round($width_ratio, 4),
            'height_ratio' => round($height_ratio, 4),
            'area_ratio' => round($area_ratio, 4),
        ];

        set_transient($transient_key, $metrics, MONTH_IN_SECONDS);
        return $runtime[$attachment_id] = $metrics;
    }
}

if (!function_exists('thanhduc_v1742_should_normalize')) {
    function thanhduc_v1742_should_normalize($attachment_id) {
        $metrics = thanhduc_v1742_source_metrics($attachment_id);
        return is_array($metrics) && !empty($metrics['normalize']);
    }
}

/*
 * Use one smart virtual size for the visible WooCommerce gallery. Each image
 * independently resolves either to native woocommerce_single or normalized v4.
 * The full-size zoom/lightbox URL is not changed.
 */
add_filter('woocommerce_gallery_image_size', function ($size) {
    if (function_exists('is_product') && is_product()) {
        return thanhduc_v1742_gallery_size_name();
    }
    return $size;
}, 9100);

add_filter('image_downsize', function ($downsize, $attachment_id, $size) {
    if ($size !== thanhduc_v1742_gallery_size_name()) {
        return $downsize;
    }

    if (thanhduc_v1742_should_normalize($attachment_id) && function_exists('thanhduc_v1740_get_image')) {
        $normalized = thanhduc_v1740_get_image($attachment_id);
        if ($normalized) {
            return $normalized;
        }
    }

    $native = wp_get_attachment_image_src($attachment_id, 'woocommerce_single');
    return $native ?: $downsize;
}, 2, 3);

/* Diagnostic class only; no CSS is attached to these classes. */
add_filter('body_class', function ($classes) {
    if (!function_exists('is_product') || !is_product() || !function_exists('wc_get_product')) {
        return $classes;
    }

    $product = wc_get_product(get_queried_object_id());
    if (!$product) {
        return $classes;
    }

    $attachment_id = (int) $product->get_image_id();
    $classes[] = ($attachment_id && thanhduc_v1742_should_normalize($attachment_id))
        ? 'tdt-smart-main-image'
        : 'tdt-native-main-image';

    return array_values(array_unique($classes));
}, 40);
