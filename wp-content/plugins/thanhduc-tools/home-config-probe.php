<?php
/** Temporary read-only audit of public homepage structure. Remove after use. */
require_once dirname(__DIR__, 3) . '/wp-load.php';
nocache_headers();
header('Content-Type: application/json; charset=utf-8');

$front_id = (int) get_option('page_on_front');
$front = $front_id ? get_post($front_id) : null;
$raw = $front instanceof WP_Post ? (string) $front->post_content : '';

$menus = [];
$locations = get_nav_menu_locations();
foreach (get_registered_nav_menus() as $location => $description) {
    $menu_id = isset($locations[$location]) ? (int) $locations[$location] : 0;
    $menu = $menu_id ? wp_get_nav_menu_object($menu_id) : false;
    $items = [];
    if ($menu) {
        $menu_items = wp_get_nav_menu_items($menu->term_id, ['post_status' => 'publish']);
        if (is_array($menu_items)) {
            foreach ($menu_items as $item) {
                $items[] = [
                    'id' => (int) $item->ID,
                    'title' => (string) $item->title,
                    'parent' => (int) $item->menu_item_parent,
                    'url' => (string) $item->url,
                ];
            }
        }
    }
    $menus[$location] = [
        'description' => (string) $description,
        'menu_id' => $menu_id,
        'menu_name' => $menu ? (string) $menu->name : null,
        'items' => $items,
    ];
}

$sidebars = [];
global $wp_registered_sidebars;
foreach (wp_get_sidebars_widgets() as $sidebar_id => $widgets) {
    if ($sidebar_id === 'wp_inactive_widgets') continue;
    $sidebars[$sidebar_id] = [
        'name' => isset($wp_registered_sidebars[$sidebar_id]['name']) ? (string) $wp_registered_sidebars[$sidebar_id]['name'] : null,
        'widgets' => is_array($widgets) ? array_values($widgets) : [],
    ];
}

$blocks = [];
foreach (['blocks', 'ux_block', 'wp_block'] as $post_type) {
    if (!post_type_exists($post_type)) continue;
    foreach (get_posts(['post_type' => $post_type, 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true]) as $p) {
        $blocks[] = ['type' => $post_type, 'id' => (int) $p->ID, 'title' => (string) $p->post_title, 'slug' => (string) $p->post_name];
    }
}

preg_match_all('/\[([a-zA-Z0-9_\-]+)/', $raw, $shortcodes);

$result = [
    'ok' => true,
    'site' => [
        'show_on_front' => get_option('show_on_front'),
        'page_on_front' => $front_id,
        'page_for_posts' => (int) get_option('page_for_posts'),
        'stylesheet' => get_stylesheet(),
        'template' => get_template(),
        'wp_version' => get_bloginfo('version'),
    ],
    'front_page' => $front instanceof WP_Post ? [
        'id' => (int) $front->ID,
        'title' => (string) $front->post_title,
        'slug' => (string) $front->post_name,
        'status' => (string) $front->post_status,
        'template' => (string) get_post_meta($front->ID, '_wp_page_template', true),
        'modified_gmt' => (string) $front->post_modified_gmt,
        'content_length' => strlen($raw),
        'shortcodes' => array_values(array_unique($shortcodes[1] ?? [])),
        'raw_content' => $raw,
    ] : null,
    'menus' => $menus,
    'sidebars' => $sidebars,
    'published_blocks' => $blocks,
];

echo wp_json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
