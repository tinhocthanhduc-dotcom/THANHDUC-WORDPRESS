<?php
/** Repair verified obsolete internal category/product links in rendered post content. */
if (!defined('ABSPATH')) {
    exit;
}

function thanhduc_tools_repair_legacy_content_links($content) {
    if (!is_string($content) || $content === '' || !class_exists('WP_HTML_Tag_Processor')) {
        return $content;
    }
    $paths = [
        '/may-in-a4-cu' => '/may-a4-cu/',
        '/may-in-a3-cu' => '/may-a3-cu/',
        '/muc-in-gia-re' => '/muc-gia-re/',
        '/may-in-phun-mau-epson-l360' => '/epson-l360/',
    ];
    $processor = new WP_HTML_Tag_Processor($content);
    while ($processor->next_tag('A')) {
        $href = $processor->get_attribute('href');
        if (!is_string($href)) {
            continue;
        }
        $parts = wp_parse_url($href);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            continue;
        }
        $absolute = isset($parts['host']);
        if ($absolute && !in_array(strtolower($parts['host']), ['thanhduc.vn', 'www.thanhduc.vn'], true)) {
            continue;
        }
        if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            continue;
        }
        $path = $parts['path'] ?? '';
        // Bare relative paths resolve differently on nested pages: leave them alone.
        if (substr($path, 0, 1) !== '/' || !isset($paths[rtrim($path, '/')])) {
            continue;
        }
        $target = ($absolute ? 'https://thanhduc.vn' : '') . $paths[rtrim($path, '/')];
        if (isset($parts['query'])) {
            $target .= '?' . $parts['query'];
        }
        if (isset($parts['fragment'])) {
            $target .= '#' . $parts['fragment'];
        }
        $processor->set_attribute('href', $target);
    }
    return $processor->get_updated_html();
}

add_filter('the_content', 'thanhduc_tools_repair_legacy_content_links', 99);

// Safe during FTP rollout: load the one-time repair only after its file arrives.
if (is_file(__DIR__ . '/known-category-description-repairs.php')) {
    require_once __DIR__ . '/known-category-description-repairs.php';
}

/** Exact replacement for the verified retired Epson L360 product permalink. */
function thanhduc_tools_legacy_product_target($request_uri) {
    $parts = wp_parse_url($request_uri);
    if (!is_array($parts) || rtrim($parts['path'] ?? '', '/') !== '/may-in-phun-mau-epson-l360') {
        return null;
    }
    $target = home_url('/epson-l360/');
    if (isset($parts['query']) && $parts['query'] !== '') {
        $target .= '?' . $parts['query'];
    }
    return $target;
}

add_action('template_redirect', function () {
    // Do not redirect form submissions or override a restored page at the old URL.
    if (!is_404() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        return;
    }
    $target = thanhduc_tools_legacy_product_target(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
    if ($target !== null && wp_safe_redirect($target, 301, 'ThanhDucTools')) {
        exit;
    }
}, 1);
