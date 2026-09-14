<?php
/**
 * Step 6P: Core Web Vitals optimization based on live Lighthouse audit.
 * Focuses on safe wins that do not change the approved homepage UI.
 */

if (!defined('ABSPATH')) {
    exit;
}

function thanhduc_step6p_hero_assets() {
    $upload = wp_upload_dir();
    $relative_dir = '2026/06';
    $base_dir = trailingslashit($upload['basedir']) . $relative_dir;
    $base_url = trailingslashit($upload['baseurl']) . $relative_dir;

    return [
        'source_candidates' => [
            $base_dir . '/gioithieu-1-1024x455.png',
            $base_dir . '/gioithieu-1.png',
            $base_dir . '/gioithieu-1-768x341.png',
        ],
        'desktop_path' => $base_dir . '/gioithieu-1-tdt-1024.webp',
        'desktop_url'  => $base_url . '/gioithieu-1-tdt-1024.webp',
        'mobile_path'  => $base_dir . '/gioithieu-1-tdt-480.webp',
        'mobile_url'   => $base_url . '/gioithieu-1-tdt-480.webp',
    ];
}

/**
 * Conditional tags are reliable after WP has parsed the main query, so run on wp
 * rather than init. This also guarantees the optimized hero exists before wp_head.
 */
add_action('wp', function () {
    if (!is_front_page() || get_transient('tdt_step6p_hero_webp_failed')) {
        return;
    }

    $assets = thanhduc_step6p_hero_assets();

    if (is_file($assets['desktop_path']) && is_file($assets['mobile_path'])) {
        return;
    }

    $source = '';
    foreach ($assets['source_candidates'] as $candidate) {
        if (is_file($candidate)) {
            $source = $candidate;
            break;
        }
    }

    if (!$source || !function_exists('wp_get_image_editor')) {
        set_transient('tdt_step6p_hero_webp_failed', 1, 6 * HOUR_IN_SECONDS);
        return;
    }

    $targets = [
        1024 => $assets['desktop_path'],
        480  => $assets['mobile_path'],
    ];

    $ok = true;

    foreach ($targets as $target_width => $destination) {
        if (is_file($destination)) {
            continue;
        }

        $editor = wp_get_image_editor($source);
        if (is_wp_error($editor)) {
            $ok = false;
            break;
        }

        $size = $editor->get_size();
        if (!empty($size['width']) && !empty($size['height']) && (int) $size['width'] > $target_width) {
            $target_height = (int) round($target_width * ((int) $size['height'] / (int) $size['width']));
            $resized = $editor->resize($target_width, $target_height, false);
            if (is_wp_error($resized)) {
                $ok = false;
                break;
            }
        }

        if (method_exists($editor, 'set_quality')) {
            $editor->set_quality(78);
        }

        $saved = $editor->save($destination, 'image/webp');
        if (is_wp_error($saved) || !is_file($destination)) {
            $ok = false;
            break;
        }
    }

    if (!$ok) {
        set_transient('tdt_step6p_hero_webp_failed', 1, 6 * HOUR_IN_SECONDS);
    } else {
        delete_transient('tdt_step6p_hero_webp_failed');
    }
}, 20);

add_filter('wp_get_attachment_image_attributes', function ($attr) {
    if (!is_front_page()) {
        return $attr;
    }

    $source = isset($attr['src']) ? (string) $attr['src'] : '';
    $srcset = isset($attr['srcset']) ? (string) $attr['srcset'] : '';

    if (strpos($source . ' ' . $srcset, 'gioithieu-1') === false) {
        return $attr;
    }

    $assets = thanhduc_step6p_hero_assets();
    if (!is_file($assets['desktop_path']) || !is_file($assets['mobile_path'])) {
        return $attr;
    }

    $attr['src'] = $assets['desktop_url'];
    $attr['srcset'] = $assets['mobile_url'] . ' 480w, ' . $assets['desktop_url'] . ' 1024w';
    $attr['sizes'] = '(max-width: 640px) calc(100vw - 20px), (max-width: 1240px) calc(100vw - 30px), 1200px';
    $attr['width'] = 1024;
    $attr['height'] = 455;
    $attr['loading'] = 'eager';
    $attr['fetchpriority'] = 'high';
    $attr['decoding'] = 'async';

    return $attr;
}, 100, 1);

add_action('wp_head', function () {
    if (!is_front_page()) {
        return;
    }

    $assets = thanhduc_step6p_hero_assets();
    if (!is_file($assets['desktop_path']) || !is_file($assets['mobile_path'])) {
        return;
    }

    printf(
        '<link rel="preload" as="image" href="%1$s" imagesrcset="%2$s 480w, %1$s 1024w" imagesizes="(max-width: 640px) calc(100vw - 20px), (max-width: 1240px) calc(100vw - 30px), 1200px" fetchpriority="high">' . "\n",
        esc_url($assets['desktop_url']),
        esc_url($assets['mobile_url'])
    );
}, 4);

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    if (!is_user_logged_in()) {
        wp_dequeue_style('dashicons');
    }

    foreach (['zxcvbn-async', 'password-strength-meter', 'wc-password-strength-meter'] as $handle) {
        wp_dequeue_script($handle);
    }
}, 999);

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel = 'assets/css/homepage-step6p-cwv.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6p-cwv',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-homepage-step6o-mobile-polish'],
            (string) filemtime($css_path)
        );
    }
}, 245);
