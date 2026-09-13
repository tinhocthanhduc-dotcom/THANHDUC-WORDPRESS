<?php
/**
 * Temporary bootstrap diagnostic for Thanh Duc Tools.
 * Remove immediately after verification.
 */

$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
if (!hash_equals('tdt-20260913-bootstrap', $key)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}

$wp_load = dirname(__DIR__, 3) . '/wp-load.php';
if (!is_file($wp_load)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'wp-load-not-found']);
    exit;
}

require_once $wp_load;

global $wpdb;

$plugin = 'thanhduc-tools/thanhduc-tools.php';
$filtered_plugins = (array) get_option('active_plugins', []);
$raw_serialized = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
        'active_plugins'
    )
);
$raw_plugins = is_string($raw_serialized) ? maybe_unserialize($raw_serialized) : [];
$raw_plugins = is_array($raw_plugins) ? $raw_plugins : [];

$network_plugins = [];
if (is_multisite()) {
    $network_plugins = (array) get_site_option('active_sitewide_plugins', []);
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

echo wp_json_encode([
    'ok' => true,
    'probe' => 'bootstrap-1',
    'plugins_loaded' => did_action('plugins_loaded') > 0,
    'tdt_constant_loaded' => defined('THANHDUC_TOOLS_VERSION'),
    'tdt_runtime_version' => defined('THANHDUC_TOOLS_VERSION') ? THANHDUC_TOOLS_VERSION : null,
    'active_filtered' => in_array($plugin, $filtered_plugins, true),
    'active_raw' => in_array($plugin, $raw_plugins, true),
    'active_network' => isset($network_plugins[$plugin]),
    'multisite' => is_multisite(),
    'blog_id' => function_exists('get_current_blog_id') ? get_current_blog_id() : null,
    'stylesheet' => get_stylesheet(),
    'template' => get_template(),
]);
