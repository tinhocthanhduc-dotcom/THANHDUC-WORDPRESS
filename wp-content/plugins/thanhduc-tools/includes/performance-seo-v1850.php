<?php
/**
 * v1.8.5.0 - Performance / Technical SEO measured pass.
 *
 * Goals:
 * - remove frontend assets proven unnecessary on the current templates;
 * - keep commerce/session logic untouched;
 * - repair checkout canonical semantics;
 * - reduce low-value sitemap/index bloat;
 * - prioritize the main Single Product image without changing gallery markup.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1850_is_password_context')) {
    function tdt_v1850_is_password_context() {
        if (function_exists('is_account_page') && is_account_page()) {
            return true;
        }
        if (function_exists('is_checkout') && is_checkout()) {
            return true;
        }
        return false;
    }
}

if (!function_exists('tdt_v1850_is_commerce_system_context')) {
    function tdt_v1850_is_commerce_system_context() {
        return
            (function_exists('is_cart') && is_cart()) ||
            (function_exists('is_checkout') && is_checkout()) ||
            (function_exists('is_account_page') && is_account_page());
    }
}

if (!function_exists('tdt_v1850_is_main_checkout_request')) {
    function tdt_v1850_is_main_checkout_request() {
        if (is_admin()) {
            return false;
        }

        if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url()) {
            return false;
        }

        if (function_exists('is_checkout') && is_checkout()) {
            return true;
        }

        return function_exists('is_page') && is_page('thanh-toan');
    }
}

/*
 * Asset cleanup is intentionally narrow. Do not touch cart fragments, Woo core,
 * sourcebuster/order attribution, Flatsome core or the locked custom runtimes.
 */
add_action('wp_enqueue_scripts', function () {
    if (is_admin()) {
        return;
    }

    // Dashicons are only required by logged-in admin-bar/plugin UI on this site.
    if (!is_user_logged_in()) {
        wp_dequeue_style('dashicons');
    }

    // The live site uses classic Woo templates/shortcodes, not frontend WC Blocks,
    // outside commerce system pages. Preserve those pages conservatively.
    if (!tdt_v1850_is_commerce_system_context()) {
        foreach ([
            'wc-blocks-style',
            'wc-blocks-packages-style',
            'wc-blocks-vendors-style',
        ] as $handle) {
            wp_dequeue_style($handle);
        }
    }

    // Password strength was measured loading globally although no password field exists.
    if (!tdt_v1850_is_password_context()) {
        foreach ([
            'wc-password-strength-meter',
            'password-strength-meter',
            'zxcvbn-async',
        ] as $handle) {
            wp_dequeue_script($handle);
        }
    }

    // Flatsome swatches are only useful on Woo catalogue/product surfaces and homepage cards.
    $needs_swatches =
        is_front_page() ||
        (function_exists('is_woocommerce') && is_woocommerce()) ||
        tdt_v1850_is_commerce_system_context();

    if (!$needs_swatches) {
        wp_dequeue_style('flatsome-swatches-frontend');
        wp_dequeue_script('flatsome-swatches-frontend');
    }
}, 9999);

/* Woo may enqueue its password bundle late; dequeue again immediately before footer printing. */
add_action('wp_print_footer_scripts', function () {
    if (is_admin() || tdt_v1850_is_password_context()) {
        return;
    }

    foreach ([
        'wc-password-strength-meter',
        'password-strength-meter',
        'zxcvbn-async',
    ] as $handle) {
        wp_dequeue_script($handle);
    }
}, 0);

/*
 * Final output guards for two assets measured as late/global enqueues.
 * Exact URL matching keeps the scope narrow even if their WordPress handles change.
 */
add_filter('style_loader_tag', function ($html, $handle, $href) {
    if (
        !tdt_v1850_is_commerce_system_context() &&
        is_string($href) &&
        strpos($href, '/woocommerce/assets/client/blocks/wc-blocks.css') !== false
    ) {
        return '';
    }

    return $html;
}, 9999, 3);

add_filter('script_loader_tag', function ($tag, $handle, $src) {
    if (tdt_v1850_is_password_context()) {
        return $tag;
    }

    $source = is_string($src) && $src !== '' ? $src : $tag;
    $needles = [
        '/wp-includes/js/zxcvbn-async',
        '/wp-admin/js/password-strength-meter',
        '/woocommerce/assets/js/frontend/password-strength-meter',
    ];

    foreach ($needles as $needle) {
        if (strpos($source, $needle) !== false) {
            return '';
        }
    }

    return $tag;
}, 9999, 3);

/* Fix the main checkout canonical. Endpoint/order URLs remain noindex and get no forced canonical. */
add_filter('wpseo_canonical', function ($canonical) {
    if (!tdt_v1850_is_main_checkout_request()) {
        return $canonical;
    }

    if (function_exists('wc_get_page_id')) {
        $checkout_id = (int) wc_get_page_id('checkout');
        if ($checkout_id > 0) {
            $url = get_permalink($checkout_id);
            if ($url) {
                return $url;
            }
        }
    }

    return $canonical;
}, 99999);

/*
 * Some legacy/theme layer rewrites the canonical after Yoast. Repair the final HTML
 * only on the main checkout page so the emitted canonical is always self-referential.
 */
add_action('template_redirect', function () {
    if (!tdt_v1850_is_main_checkout_request()) {
        return;
    }

    $checkout_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('checkout') : 0;
    $checkout_url = $checkout_id > 0 ? get_permalink($checkout_id) : '';
    if (!$checkout_url) {
        return;
    }

    ob_start(function ($html) use ($checkout_url) {
        $done = false;
        $repaired = preg_replace_callback('/<link\b[^>]*>/i', function ($match) use ($checkout_url, &$done) {
            $tag = $match[0];
            if ($done || !preg_match('/\brel\s*=\s*(["\'])[^"\']*\bcanonical\b[^"\']*\1/i', $tag)) {
                return $tag;
            }

            $safe_url = esc_url($checkout_url);
            if (preg_match('/\bhref\s*=\s*(["\']).*?\1/i', $tag)) {
                $tag = preg_replace_callback(
                    '/\bhref\s*=\s*(["\']).*?\1/i',
                    function ($href_match) use ($safe_url) {
                        return 'href=' . $href_match[1] . $safe_url . $href_match[1];
                    },
                    $tag,
                    1
                );
            } else {
                $tag = preg_replace('/\s*\/>$/', ' href="' . $safe_url . '" />', $tag, 1);
                if (strpos($tag, 'href=') === false) {
                    $tag = preg_replace('/>$/', ' href="' . $safe_url . '">', $tag, 1);
                }
            }

            $done = true;
            return $tag;
        }, $html);

        return is_string($repaired) ? $repaired : $html;
    });
}, PHP_INT_MAX);

/* Exclude system pages that are already noindex from the XML sitemap. */
add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($ids) {
    if (!is_array($ids)) {
        $ids = [];
    }

    foreach (['gio-hang', 'thanh-toan', 'tai-khoan', '404-error-page'] as $slug) {
        $page = get_page_by_path($slug, OBJECT, 'page');
        if ($page instanceof WP_Post) {
            $ids[] = (int) $page->ID;
        }
    }

    return array_values(array_unique(array_map('intval', $ids)));
});

/* Flatsome UX Blocks are templates, not public landing pages. */
add_filter('wpseo_sitemap_exclude_post_type', function ($excluded, $post_type) {
    if ($post_type === 'blocks') {
        return true;
    }
    return $excluded;
}, 20, 2);

/* Thin tag archives add crawl/index noise and overlap product/post intent. */
add_filter('wpseo_sitemap_exclude_taxonomy', function ($excluded, $taxonomy) {
    if (in_array($taxonomy, ['post_tag', 'product_tag'], true)) {
        return true;
    }
    return $excluded;
}, 20, 2);

add_filter('wpseo_robots', function ($robots) {
    $is_post_tag = function_exists('is_tag') && is_tag();
    $is_product_tag = function_exists('is_product_tag') && is_product_tag();

    if ($is_post_tag || $is_product_tag) {
        return 'noindex, follow';
    }

    return $robots;
}, 50);

/* Prioritize only the main image on Single Product; no gallery/UI behavior changes. */
add_filter('wp_get_attachment_image_attributes', function ($attr, $attachment) {
    if (is_admin() || !function_exists('is_product') || !is_product()) {
        return $attr;
    }

    static $done = false;
    if ($done || !$attachment instanceof WP_Post) {
        return $attr;
    }

    $product_id = (int) get_queried_object_id();
    $main_id = $product_id > 0 ? (int) get_post_thumbnail_id($product_id) : 0;

    if ($main_id > 0 && (int) $attachment->ID === $main_id) {
        $attr['loading'] = 'eager';
        $attr['fetchpriority'] = 'high';
        $attr['decoding'] = 'async';
        $done = true;
    }

    return $attr;
}, 80, 2);

/* Minor safe head cleanup. */
add_action('init', function () {
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
});

add_filter('body_class', function ($classes) {
    $classes[] = 'tdt-performance-seo-v1850';
    return array_values(array_unique($classes));
}, 99);
