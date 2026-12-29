<?php
/**
 * Printer test download library: scoped stylesheet and a direct homepage entry.
 */
if (!defined('ABSPATH')) {
    exit;
}

function tdt_is_printer_test_library() {
    return !is_admin() && !is_feed() && is_singular('post')
        && get_post_field('post_name', get_queried_object_id()) === 'file-test-may-in-thanh-duc';
}

add_filter('body_class', function ($classes) {
    if (tdt_is_printer_test_library()) {
        $classes[] = 'tdt-printer-test-downloads';
    }
    return $classes;
});

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page() && !tdt_is_printer_test_library()) {
        return;
    }
    $rel = 'assets/css/printer-test-library.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (is_file($path)) {
        wp_enqueue_style('thanhduc-printer-test-library', THANHDUC_TOOLS_URL . $rel, [],
            substr(hash_file('sha256', $path) ?: (string) filemtime($path), 0, 12));
    }
}, 380);

add_filter('the_content', function ($content) {
    if (is_admin() || is_feed() || !is_front_page() || !is_main_query() || !in_the_loop()) {
        return $content;
    }
    if (strpos($content, 'tdt-home-printer-test-link') !== false) {
        return $content;
    }
    $post = get_page_by_path('file-test-may-in-thanh-duc', OBJECT, 'post');
    if (!$post || $post->post_status !== 'publish') {
        return $content;
    }
    $url = get_permalink($post);
    if (!$url) {
        return $content;
    }
    $entry = '<div class="tdt-home-printer-test-link"><a href="' . esc_url($url) . '">'
        . '<span class="tdt-home-printer-test-icon" aria-hidden="true">PDF</span>'
        . '<span class="tdt-home-printer-test-copy"><strong>Tải file test máy in</strong>'
        . '<span>A4, A3, tem 100 × 150 mm · PDF miễn phí</span></span>'
        . '<span class="tdt-home-printer-test-cta">Xem &amp; tải <span aria-hidden="true">→</span></span>'
        . '</a></div>';
    return $entry . $content;
}, 79);
