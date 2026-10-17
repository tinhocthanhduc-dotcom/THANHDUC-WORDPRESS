<?php
/** Repair verified obsolete internal category links in rendered post content. */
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
