<?php
/**
 * v1.7.4.8 - Desktop header integrity.
 * Ensures legacy technical-support blocks tagged by header-step4a.js stay hidden
 * regardless of whether Flatsome renders them as <li> or generic HTML blocks.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!wp_style_is('thanhduc-header-step4a', 'enqueued')) {
        return;
    }

    wp_add_inline_style(
        'thanhduc-header-step4a',
        '@media (min-width:850px){#masthead .tdt-step4a-tech-support{display:none!important;visibility:hidden!important;}}'
    );
}, 260);
