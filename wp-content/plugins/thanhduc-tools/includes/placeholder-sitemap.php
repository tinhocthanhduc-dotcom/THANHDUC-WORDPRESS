<?php
/** Keep an unresolved legacy sitemap placeholder out of search results. */
if (!defined('ABSPATH')) {
    exit;
}

function thanhduc_tools_is_placeholder_sitemap($page) {
    if (!($page instanceof WP_Post) || $page->post_name !== 'wpms-html-sitemap'
        || shortcode_exists('metaseo_html_sitemap')) {
        return false;
    }
    $placeholders = ['', 'metaseo_html_sitemap', '[metaseo_html_sitemap]'];
    return in_array(trim(wp_strip_all_tags($page->post_content)), $placeholders, true)
        && in_array(trim(wp_strip_all_tags($page->post_excerpt)), $placeholders, true);
}

function thanhduc_tools_placeholder_sitemap_request() {
    return is_page('wpms-html-sitemap')
        && thanhduc_tools_is_placeholder_sitemap(get_queried_object());
}

add_filter('wpseo_robots', function ($robots) {
    return thanhduc_tools_placeholder_sitemap_request() ? 'noindex, follow' : $robots;
});

add_filter('wp_robots', function ($robots) {
    if (thanhduc_tools_placeholder_sitemap_request()) {
        unset($robots['index']);
        $robots['noindex'] = true;
    }
    return $robots;
});

add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($ids) {
    $page = get_page_by_path('wpms-html-sitemap');
    if (thanhduc_tools_is_placeholder_sitemap($page)) {
        $ids[] = $page->ID;
    }
    return array_values(array_unique($ids));
});
