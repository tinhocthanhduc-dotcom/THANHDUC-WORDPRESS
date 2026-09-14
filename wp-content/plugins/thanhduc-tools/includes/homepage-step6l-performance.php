<?php
/**
 * Step 6L homepage performance optimization.
 * - Coalesce frontend enhancement passes into events instead of repeated timers.
 * - Lazy-load below-the-fold media without touching hero/LCP content.
 * - Add async decoding and intrinsic image dimensions where safely available.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $js_rel = 'assets/js/homepage-step6l-performance.js';
    $js_path = THANHDUC_TOOLS_DIR . $js_rel;

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step6l-performance',
            THANHDUC_TOOLS_URL . $js_rel,
            [
                'thanhduc-homepage-step6j-product-cards',
                'thanhduc-homepage-step6k-category-nav',
            ],
            (string) filemtime($js_path),
            true
        );
    }
}, 235);
