<?php
/**
 * Step 5B: enqueue compact UX/UI refinements for Footer V1.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/footer-v1-ux.css';

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-footer-v1-ux',
            THANHDUC_TOOLS_URL . 'assets/css/footer-v1-ux.css',
            ['thanhduc-footer-v1'],
            (string) filemtime($css_path)
        );

        // Step 5B.1: remove the company logo block from the footer while
        // preserving the company name and contact information below it.
        wp_add_inline_style(
            'thanhduc-footer-v1-ux',
            '.tdt-site-footer__logo{display:none!important;}'
        );
    }
}, 75);
