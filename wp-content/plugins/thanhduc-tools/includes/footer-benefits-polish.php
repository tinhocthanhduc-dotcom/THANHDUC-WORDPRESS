<?php
/**
 * Step 5B.2: final UX/UI polish for the homepage benefits strip and footer
 * address alignment.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/footer-benefits-polish.css';

    if (!is_file($css_path)) {
        return;
    }

    wp_enqueue_style(
        'thanhduc-footer-benefits-polish',
        THANHDUC_TOOLS_URL . 'assets/css/footer-benefits-polish.css',
        ['thanhduc-footer-v1-ux'],
        (string) filemtime($css_path)
    );
}, 90);
