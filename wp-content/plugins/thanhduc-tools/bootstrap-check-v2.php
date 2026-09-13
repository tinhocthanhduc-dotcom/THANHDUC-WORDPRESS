<?php
/**
 * Temporary bootstrap diagnostic v2 for Thanh Duc Tools.
 * Remove after verification.
 */

$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
if (!hash_equals('tdt-20260913-bootstrap-v2', $key)) {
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

$plugin_rel = 'thanhduc-tools/thanhduc-tools.php';
$plugin_abs = trailingslashit(WP_PLUGIN_DIR) . $plugin_rel;
$active = (array) get_option('active_plugins', []);
$valid_active = function_exists('wp_get_active_and_valid_plugins') ? wp_get_active_and_valid_plugins() : [];
$valid_active_norm = array_map(static function ($path) {
    return wp_normalize_path((string) $path);
}, (array) $valid_active);
$plugin_abs_norm = wp_normalize_path($plugin_abs);

$paused = [];
if (function_exists('wp_paused_plugins')) {
    $paused_store = wp_paused_plugins();
    if (is_object($paused_store) && method_exists($paused_store, 'get_all')) {
        $paused = (array) $paused_store->get_all();
    }
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

echo wp_json_encode([
    'ok' => true,
    'probe' => 'bootstrap-2',
    'plugins_loaded' => did_action('plugins_loaded') > 0,
    'wp_installing_defined' => defined('WP_INSTALLING'),
    'wp_installing_value' => defined('WP_INSTALLING') ? (bool) WP_INSTALLING : null,
    'recovery_mode' => function_exists('wp_is_recovery_mode') ? wp_is_recovery_mode() : null,
    'wp_plugin_dir' => wp_normalize_path(WP_PLUGIN_DIR),
    'plugin_file_expected' => $plugin_abs_norm,
    'plugin_file_exists' => is_file($plugin_abs),
    'plugin_file_readable' => is_readable($plugin_abs),
    'plugin_file_realpath' => ($rp = realpath($plugin_abs)) ? wp_normalize_path($rp) : null,
    'active_option_contains' => in_array($plugin_rel, $active, true),
    'valid_active_contains' => in_array($plugin_abs_norm, $valid_active_norm, true),
    'valid_active_count' => count($valid_active_norm),
    'valid_active_basenames' => array_map('plugin_basename', $valid_active_norm),
    'paused_plugins' => array_keys($paused),
    'tdt_constant_loaded' => defined('THANHDUC_TOOLS_VERSION'),
    'tdt_runtime_version' => defined('THANHDUC_TOOLS_VERSION') ? THANHDUC_TOOLS_VERSION : null,
]);
