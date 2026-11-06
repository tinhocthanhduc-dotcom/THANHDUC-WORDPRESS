<?php
/**
 * v1.7.4.3 - Smart main gallery source resolver.
 *
 * Keeps the v1.7.4.2 whitespace-aware fallback, but fixes the real rendering
 * issue found on legacy products: the WooCommerce named size `woocommerce_single`
 * may resolve to a 100x100 intermediate on old attachment metadata. Because the
 * gallery CSS uses width:auto, that 100px intrinsic source remains visibly tiny.
 *
 * The visible gallery now requests a dimensional ~600x600 source instead of the
 * named WooCommerce size, with a full-image fallback if WordPress still resolves
 * an undersized intermediate. Full-size originals used by zoom/lightbox remain
 * untouched. Normalized v4 is still used only for excessive internal whitespace.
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

if (!function_exists('thanhduc_v1743_native_gallery_image')) {
    function thanhduc_v1743_native_gallery_image($attachment_id) {
        /*
         * IMPORTANT: do not request `woocommerce_single` here. On several legacy
         * attachments that named size resolves to the old 100x100 derivative.
         * A dimensional request bypasses that stale named-size mapping and lets
         * WordPress choose a suitably large intermediate with the same aspect.
         */
        $native = wp_get_attachment_image_src($attachment_id, [600, 600]);

        if ($native && !empty($native[0])) {
            $w = isset($native[1]) ? (int) $native[1] : 0;
            $h = isset($native[2]) ? (int) $native[2] : 0;

            // 320px is comfortably above the 100/150px thumbnail range while
            // remaining safe for genuinely small legacy originals.
            if (max($w, $h) >= 320) {
                return $native;
            }
        }

        // If the dimensional lookup still landed on a thumbnail, use the real
        // attachment source. Responsive srcset can still choose a smaller file.
        $full = wp_get_attachment_image_src($attachment_id, 'full');
        if ($full && !empty($full[0])) {
            return $full;
        }

        return $native ?: false;
    }
}

/*
 * Use one smart virtual size for the visible WooCommerce gallery. Each image
 * independently resolves either to a >=320px native source or normalized v4.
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

    $native = thanhduc_v1743_native_gallery_image($attachment_id);
    return $native ?: $downsize;
}, 2, 3);

/*
 * Flatsome replaces native lazy loading after WordPress adds `auto` to sizes.
 * Keep the explicit responsive fallback for this gallery's virtual size: auto
 * without native lazy loading can make Chromium choose the full zoom source.
 */
function thanhduc_v1742_gallery_explicit_sizes($attr, $attachment, $size) {
    if (is_admin() || !function_exists('is_product') || !is_product() ||
        $size !== thanhduc_v1742_gallery_size_name() ||
        !isset($attr['sizes']) || !is_string($attr['sizes'])) {
        return $attr;
    }

    $sizes = preg_replace('/^\s*auto\s*,\s*/i', '', $attr['sizes'], 1);
    if (is_string($sizes) && trim($sizes) !== '') {
        $attr['sizes'] = $sizes;
    }

    return $attr;
}
add_filter('wp_get_attachment_image_attributes', 'thanhduc_v1742_gallery_explicit_sizes', 100, 3);

/* Diagnostic classes only; no CSS is attached to these classes. */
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

    if ($attachment_id) {
        $resolved = thanhduc_v1743_native_gallery_image($attachment_id);
        if ($resolved && isset($resolved[1], $resolved[2])) {
            $classes[] = 'tdt-main-source-' . absint(max((int) $resolved[1], (int) $resolved[2]));
        }
    }

    return array_values(array_unique($classes));
}, 40);
