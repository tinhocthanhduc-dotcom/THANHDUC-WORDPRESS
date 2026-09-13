<?php
/**
 * Temporary diagnostic for Thanh Duc Tools runtime loading / OPcache.
 * Remove immediately after verification.
 */

$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
if (!hash_equals('tdt-20260913-opcache-v3', $key)) {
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

$plugin_file = WP_PLUGIN_DIR . '/thanhduc-tools/thanhduc-tools.php';
$plugin_real = realpath($plugin_file) ?: $plugin_file;
$included_all = get_included_files();
$included_real = array_map(static function ($file) {
    return realpath($file) ?: $file;
}, $included_all);

$tdt_included = array_values(array_filter($included_real, static function ($file) {
    return strpos(str_replace('\\', '/', $file), '/thanhduc-tools/') !== false;
}));

$opcache_status = null;
$opcache_script = null;
if (function_exists('opcache_get_status')) {
    $status = @opcache_get_status(true);
    if (is_array($status)) {
        $opcache_status = [
            'enabled' => isset($status['opcache_enabled']) ? (bool) $status['opcache_enabled'] : null,
            'cache_full' => isset($status['cache_full']) ? (bool) $status['cache_full'] : null,
            'restart_pending' => isset($status['restart_pending']) ? (bool) $status['restart_pending'] : null,
            'restart_in_progress' => isset($status['restart_in_progress']) ? (bool) $status['restart_in_progress'] : null,
        ];
        if (!empty($status['scripts']) && is_array($status['scripts'])) {
            foreach ($status['scripts'] as $path => $info) {
                $path_real = realpath($path) ?: $path;
                if ($path_real === $plugin_real) {
                    $opcache_script = [
                        'cached' => true,
                        'hits' => isset($info['hits']) ? (int) $info['hits'] : null,
                        'timestamp' => isset($info['timestamp']) ? (int) $info['timestamp'] : null,
                        'last_used_timestamp' => isset($info['last_used_timestamp']) ? (int) $info['last_used_timestamp'] : null,
                    ];
                    break;
                }
            }
        }
    }
}

if ($opcache_script === null && function_exists('opcache_is_script_cached')) {
    $opcache_script = ['cached' => (bool) @opcache_is_script_cached($plugin_file)];
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

echo wp_json_encode([
    'ok' => true,
    'probe' => 'bootstrap-3',
    'plugins_loaded' => did_action('plugins_loaded') > 0,
    'plugin_file' => $plugin_file,
    'plugin_realpath' => $plugin_real,
    'plugin_file_exists' => is_file($plugin_file),
    'plugin_file_mtime' => is_file($plugin_file) ? filemtime($plugin_file) : null,
    'plugin_file_sha1' => is_file($plugin_file) ? sha1_file($plugin_file) : null,
    'plugin_is_included' => in_array($plugin_real, $included_real, true),
    'tdt_included_files' => $tdt_included,
    'tdt_constant_loaded' => defined('THANHDUC_TOOLS_VERSION'),
    'tdt_runtime_version' => defined('THANHDUC_TOOLS_VERSION') ? THANHDUC_TOOLS_VERSION : null,
    'opcache_enable' => ini_get('opcache.enable'),
    'opcache_validate_timestamps' => ini_get('opcache.validate_timestamps'),
    'opcache_revalidate_freq' => ini_get('opcache.revalidate_freq'),
    'opcache_file_update_protection' => ini_get('opcache.file_update_protection'),
    'opcache_invalidate_available' => function_exists('opcache_invalidate'),
    'opcache_status' => $opcache_status,
    'opcache_script' => $opcache_script,
]);
