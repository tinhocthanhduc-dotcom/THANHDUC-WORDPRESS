<?php
/**
 * Thanh Duc Origin Cache (mu-plugin, chép sang mu-plugins/tdt-origin-cache.php).
 * Không ghi "Plugin Name" ở đây: WordPress sẽ lấy nhầm file này làm file chính khi tải plugin lên.
 * Description: Early anonymous full-page cache HIT layer for thanhduc.vn.
 * Version: 1.8.5.1
 */

if (!defined('ABSPATH')) {
    exit;
}

$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
if ($method !== 'GET' || !empty($_SERVER['QUERY_STRING'])) {
    return;
}

if (!empty($_SERVER['HTTP_AUTHORIZATION']) || !empty($_SERVER['PHP_AUTH_USER'])) {
    return;
}

$uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
$path = parse_url($uri, PHP_URL_PATH);
if (!is_string($path) || $path === '') {
    $path = '/';
}
$path_lower = strtolower($path);

foreach ([
    '/wp-admin', '/wp-login.php', '/wp-json', '/xmlrpc.php', '/wp-cron.php',
    '/gio-hang', '/thanh-toan', '/tai-khoan', '/wc-api', '/feed', '/comments/feed',
] as $blocked) {
    if ($path_lower === $blocked || strpos($path_lower, $blocked . '/') === 0) {
        return;
    }
}

if (!empty($_COOKIE) && is_array($_COOKIE)) {
    $private_prefixes = [
        'wordpress_logged_in_',
        'wordpress_sec_',
        'wp-postpass_',
        'wp_woocommerce_session_',
        'woocommerce_items_in_cart',
        'woocommerce_cart_hash',
        'woocommerce_recently_viewed',
        'store_notice',
        'PHPSESSID',
    ];

    foreach (array_keys($_COOKIE) as $cookie_name) {
        foreach ($private_prefixes as $prefix) {
            if (strpos((string) $cookie_name, $prefix) === 0) {
                return;
            }
        }
    }
}

$host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : 'thanhduc.vn';
$key = hash('sha256', 'v1851|' . $host . '|' . $path);
$dir = WP_CONTENT_DIR . '/uploads/tdt-page-cache-v1851';
$html_path = $dir . '/' . $key . '.html';
$meta_path = $dir . '/' . $key . '.json';

if (!is_readable($html_path) || !is_readable($meta_path)) {
    return;
}

$meta_raw = @file_get_contents($meta_path);
$meta = is_string($meta_raw) ? json_decode($meta_raw, true) : null;
if (!is_array($meta) || ($meta['version'] ?? '') !== '1.8.5.1') {
    return;
}

$now = time();
$expires = isset($meta['expires']) ? (int) $meta['expires'] : 0;
$created = isset($meta['created']) ? (int) $meta['created'] : 0;
if ($expires <= $now || $created <= 0) {
    @unlink($html_path);
    @unlink($meta_path);
    return;
}

$html = @file_get_contents($html_path);
if (!is_string($html) || strlen($html) < 4096 || stripos($html, '<html') === false) {
    @unlink($html_path);
    @unlink($meta_path);
    return;
}

$ttl = max(0, $expires - $now);
$age = max(0, $now - $created);

if (!headers_sent()) {
    status_header(200);
    header('Content-Type: text/html; charset=UTF-8', true);
    header('Cache-Control: public, max-age=0, s-maxage=' . $ttl . ', stale-while-revalidate=30', true);
    header('Cloudflare-CDN-Cache-Control: public, max-age=' . $ttl . ', stale-while-revalidate=30', true);
    header('X-TDT-Origin-Cache: HIT', true);
    header('Age: ' . $age, true);
}

echo $html;
exit;
