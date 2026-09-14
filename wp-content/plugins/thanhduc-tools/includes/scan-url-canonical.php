<?php
/**
 * Keep every generic "Máy scan" link on the canonical scanner landing page.
 *
 * Canonical target: /may-scan-tai-lieu/
 * Legacy target:    /may-scan/
 */

if (!defined('ABSPATH')) {
    exit;
}

function thanhduc_tools_scan_target_url() {
    return home_url('/may-scan-tai-lieu/');
}

function thanhduc_tools_normalize_scan_url($url) {
    if (!is_string($url) || $url === '') {
        return $url;
    }

    $candidate = trim($url);
    if (
        $candidate === '' ||
        strpos($candidate, '#') === 0 ||
        preg_match('~^(?:mailto:|tel:|javascript:)~i', $candidate)
    ) {
        return $url;
    }

    $parts = wp_parse_url($candidate);
    if ($parts === false) {
        return $url;
    }

    $path = isset($parts['path']) ? '/' . ltrim((string) $parts['path'], '/') : '';
    if (untrailingslashit($path) !== '/may-scan') {
        return $url;
    }

    if (!empty($parts['host'])) {
        $home_parts = wp_parse_url(home_url('/'));
        if (
            empty($home_parts['host']) ||
            strtolower((string) $parts['host']) !== strtolower((string) $home_parts['host'])
        ) {
            return $url;
        }

        $normalized = thanhduc_tools_scan_target_url();
    } else {
        $normalized = '/may-scan-tai-lieu/';
    }

    if (!empty($parts['query'])) {
        $normalized .= '?' . $parts['query'];
    }

    if (!empty($parts['fragment'])) {
        $normalized .= '#' . $parts['fragment'];
    }

    return $normalized;
}

/**
 * WordPress navigation menus can be stored in the database with an old custom
 * URL. Normalize the URL at render time so desktop + mobile menus stay correct
 * without requiring a manual menu rebuild.
 */
add_filter('wp_nav_menu_objects', function ($items) {
    foreach ($items as $item) {
        if (isset($item->url)) {
            $item->url = thanhduc_tools_normalize_scan_url($item->url);
        }

        $title = isset($item->title) ? strtolower(remove_accents(wp_strip_all_tags($item->title))) : '';
        $title = trim(preg_replace('/\s+/', ' ', $title));

        if (in_array($title, ['may scan', 'may scan tai lieu'], true)) {
            $item->url = thanhduc_tools_scan_target_url();
        }
    }

    return $items;
}, 999);

add_filter('nav_menu_link_attributes', function ($atts) {
    if (!empty($atts['href'])) {
        $atts['href'] = thanhduc_tools_normalize_scan_url($atts['href']);
    }
    return $atts;
}, 999);

/**
 * UX Builder / page content may still contain a legacy href. Rewrite only href
 * attributes whose path is exactly /may-scan/; text and unrelated URLs are left
 * untouched.
 */
function thanhduc_tools_rewrite_scan_hrefs($html) {
    if (!is_string($html) || stripos($html, 'may-scan') === false) {
        return $html;
    }

    return preg_replace_callback(
        '/\bhref=(["\'])(.*?)\1/i',
        function ($match) {
            $normalized = thanhduc_tools_normalize_scan_url($match[2]);
            if ($normalized === $match[2]) {
                return $match[0];
            }

            return 'href=' . $match[1] . esc_url($normalized) . $match[1];
        },
        $html
    );
}

add_filter('the_content', 'thanhduc_tools_rewrite_scan_hrefs', 999);
add_filter('widget_text_content', 'thanhduc_tools_rewrite_scan_hrefs', 999);
add_filter('widget_text', 'thanhduc_tools_rewrite_scan_hrefs', 999);

/**
 * Keep old bookmarks/search results safe with a permanent redirect.
 */
add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax()) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    $request_path = wp_parse_url($request_uri, PHP_URL_PATH);
    $request_path = '/' . ltrim((string) $request_path, '/');

    if (untrailingslashit($request_path) !== '/may-scan') {
        return;
    }

    wp_safe_redirect(thanhduc_tools_scan_target_url(), 301, 'Thanh Duc Tools');
    exit;
}, 1);

/**
 * Safety net for links created by homepage JavaScript after PHP rendering.
 */
add_action('wp_footer', function () {
    if (is_admin()) {
        return;
    }
    ?>
    <script id="tdt-scan-url-canonical">
    (function () {
        'use strict';

        var TARGET = '/may-scan-tai-lieu/';

        function cleanText(value) {
            return (value || '').replace(/\s+/g, ' ').trim().toLowerCase();
        }

        function updateLink(link) {
            if (!link || !link.getAttribute) return;

            var raw = link.getAttribute('href');
            if (!raw || raw.charAt(0) === '#') return;

            try {
                var url = new URL(raw, window.location.origin);
                if (url.origin !== window.location.origin) return;

                var path = url.pathname.replace(/\/+$/, '') || '/';
                var exactMenuLabel = cleanText(link.textContent) === 'máy scan' ||
                    cleanText(link.textContent) === 'máy scan tài liệu';
                var genericNavigation = exactMenuLabel && link.closest(
                    'nav, .tdt-home-shortcuts, .tdt-product-titlebar, .tdt-product-title-container, .tdt-site-footer'
                );

                if (path !== '/may-scan' && !genericNavigation) return;

                url.pathname = TARGET;
                link.href = url.href;
            } catch (error) {
                return;
            }
        }

        function run() {
            document.querySelectorAll('a[href]').forEach(updateLink);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', run, { once: true });
        } else {
            run();
        }

        document.addEventListener('tdt:product-sections-ready', run);
        document.addEventListener('tdt:rich-headings-ready', run);
        document.addEventListener('tdt:commerce-ready', run);
        window.addEventListener('load', run, { once: true });
        window.setTimeout(run, 1400);
    }());
    </script>
    <?php
}, 99);
