<?php
/**
 * Temporary read-only WordPress homepage configuration probe.
 * Remove after audit.
 */

$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
if (!hash_equals('tdt-home-audit-20260913-6f31c8', $key)) {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 3) . '/wp-load.php';

nocache_headers();
header('Content-Type: application/json; charset=utf-8');

function tdt_probe_safe_scalar($value) {
    if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
        return $value;
    }
    if (is_string($value)) {
        if (strlen($value) > 800) {
            return substr($value, 0, 800) . '…';
        }
        return $value;
    }
    return null;
}

function tdt_probe_safe_theme_mods($mods) {
    $out = [];
    if (!is_array($mods)) {
        return $out;
    }
    foreach ($mods as $name => $value) {
        $lname = strtolower((string) $name);
        if (preg_match('/secret|token|password|api.?key|private|credential/', $lname)) {
            continue;
        }
        if (!preg_match('/header|nav|menu|logo|search|sticky|mobile|html|cart|topbar|top_bar/', $lname)) {
            continue;
        }
        $safe = tdt_probe_safe_scalar($value);
        if ($safe !== null || $value === null) {
            $out[$name] = $safe;
        }
    }
    ksort($out);
    return $out;
}

$show_on_front = get_option('show_on_front');
$front_id = (int) get_option('page_on_front');
$posts_id = (int) get_option('page_for_posts');
$front = $front_id ? get_post($front_id) : null;

$front_data = null;
if ($front instanceof WP_Post) {
    $raw = (string) $front->post_content;
    preg_match_all('/\[([a-zA-Z0-9_\-]+)/', $raw, $tag_matches);
    preg_match_all('/\[(?:block|ux_block)[^\]]*(?:id|slug)=["\']?([^"\'\]\s]+)/i', $raw, $block_matches);

    $front_data = [
        'ID' => (int) $front->ID,
        'title' => (string) $front->post_title,
        'slug' => (string) $front->post_name,
        'status' => (string) $front->post_status,
        'type' => (string) $front->post_type,
        'template' => (string) get_post_meta($front->ID, '_wp_page_template', true),
        'modified_gmt' => (string) $front->post_modified_gmt,
        'content_length' => strlen($raw),
        'shortcode_tags' => array_values(array_unique($tag_matches[1] ?? [])),
        'referenced_blocks' => array_values(array_unique($block_matches[1] ?? [])),
        'raw_content' => $raw,
        'meta_keys' => array_values(array_keys(get_post_meta($front->ID))),
    ];
}

$registered_locations = get_registered_nav_menus();
$assigned_locations = get_nav_menu_locations();
$menus = [];
foreach ($registered_locations as $location => $description) {
    $menu_id = isset($assigned_locations[$location]) ? (int) $assigned_locations[$location] : 0;
    $menu_obj = $menu_id ? wp_get_nav_menu_object($menu_id) : false;
    $items = [];
    if ($menu_obj) {
        $menu_items = wp_get_nav_menu_items($menu_obj->term_id, ['post_status' => 'publish']);
        if (is_array($menu_items)) {
            foreach ($menu_items as $item) {
                $items[] = [
                    'ID' => (int) $item->ID,
                    'title' => (string) $item->title,
                    'url' => (string) $item->url,
                    'menu_item_parent' => (int) $item->menu_item_parent,
                    'type' => (string) $item->type,
                    'object' => (string) $item->object,
                    'object_id' => (int) $item->object_id,
                    'classes' => is_array($item->classes) ? array_values(array_filter($item->classes)) : [],
                ];
            }
        }
    }
    $menus[$location] = [
        'description' => (string) $description,
        'menu_id' => $menu_id,
        'menu_name' => $menu_obj ? (string) $menu_obj->name : null,
        'items' => $items,
    ];
}

$sidebars_widgets = wp_get_sidebars_widgets();
global $wp_registered_sidebars;
$sidebars = [];
if (is_array($sidebars_widgets)) {
    foreach ($sidebars_widgets as $sidebar_id => $widget_ids) {
        if ($sidebar_id === 'wp_inactive_widgets') {
            continue;
        }
        $sidebars[$sidebar_id] = [
            'name' => isset($wp_registered_sidebars[$sidebar_id]['name']) ? (string) $wp_registered_sidebars[$sidebar_id]['name'] : null,
            'widgets' => is_array($widget_ids) ? array_values($widget_ids) : [],
        ];
    }
}

$block_posts = [];
foreach (['blocks', 'ux_block', 'wp_block'] as $post_type) {
    if (!post_type_exists($post_type)) {
        continue;
    }
    $posts = get_posts([
        'post_type' => $post_type,
        'post_status' => 'publish',
        'posts_per_page' => 100,
        'orderby' => 'modified',
        'order' => 'DESC',
        'no_found_rows' => true,
    ]);
    foreach ($posts as $p) {
        $block_posts[] = [
            'post_type' => $post_type,
            'ID' => (int) $p->ID,
            'title' => (string) $p->post_title,
            'slug' => (string) $p->post_name,
            'modified_gmt' => (string) $p->post_modified_gmt,
        ];
    }
}

$theme_mods = get_theme_mods();

global $wpdb;
$option_names = $wpdb->get_col(
    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'flatsome%' OR option_name LIKE 'theme_mods_%' ORDER BY option_name ASC LIMIT 200"
);

$result = [
    'ok' => true,
    'probe' => 'homepage-config-audit-v1',
    'site' => [
        'home_url' => home_url('/'),
        'site_url' => site_url('/'),
        'name' => get_bloginfo('name'),
        'description' => get_bloginfo('description'),
        'show_on_front' => $show_on_front,
        'page_on_front' => $front_id,
        'page_for_posts' => $posts_id,
        'stylesheet' => get_stylesheet(),
        'template' => get_template(),
        'wp_version' => get_bloginfo('version'),
    ],
    'front_page' => $front_data,
    'menus' => $menus,
    'sidebars' => $sidebars,
    'published_blocks' => $block_posts,
    'theme_mods_selected' => tdt_probe_safe_theme_mods($theme_mods),
    'theme_mod_keys' => is_array($theme_mods) ? array_values(array_keys($theme_mods)) : [],
    'flatsome_related_option_names' => array_values($option_names ?: []),
];

echo wp_json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
