<?php
/**
 * v1.8.5.1 - Safe origin full-page cache writer + CDN cache policy.
 *
 * The early HIT path lives in wp-content/mu-plugins/tdt-origin-cache.php.
 * This regular module decides what may be cached, writes final repaired HTML,
 * emits shared-cache headers and invalidates cache on content/catalog changes.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!defined('TDT_V1851_CACHE_TTL')) {
    define('TDT_V1851_CACHE_TTL', 600);
}

if (!function_exists('tdt_v1851_cache_dir')) {
    function tdt_v1851_cache_dir() {
        return WP_CONTENT_DIR . '/uploads/tdt-page-cache-v1851';
    }
}

if (!function_exists('tdt_v1851_private_cookie_present')) {
    function tdt_v1851_private_cookie_present() {
        if (empty($_COOKIE) || !is_array($_COOKIE)) {
            return false;
        }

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

        foreach (array_keys($_COOKIE) as $name) {
            foreach ($private_prefixes as $prefix) {
                if (strpos((string) $name, $prefix) === 0) {
                    return true;
                }
            }
        }

        return false;
    }
}

if (!function_exists('tdt_v1851_request_path')) {
    function tdt_v1851_request_path() {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }
        return $path;
    }
}

if (!function_exists('tdt_v1851_cache_key')) {
    function tdt_v1851_cache_key() {
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : 'thanhduc.vn';
        return hash('sha256', 'v1851|' . $host . '|' . tdt_v1851_request_path());
    }
}

if (!function_exists('tdt_v1851_request_shape_allows_cache')) {
    function tdt_v1851_request_shape_allows_cache() {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
        if ($method !== 'GET') {
            return false;
        }

        if (!empty($_SERVER['QUERY_STRING'])) {
            return false;
        }

        if (tdt_v1851_private_cookie_present()) {
            return false;
        }

        if (!empty($_SERVER['HTTP_AUTHORIZATION']) || !empty($_SERVER['PHP_AUTH_USER'])) {
            return false;
        }

        $path = strtolower(tdt_v1851_request_path());
        foreach ([
            '/wp-admin', '/wp-login.php', '/wp-json', '/xmlrpc.php', '/wp-cron.php',
            '/gio-hang', '/thanh-toan', '/tai-khoan', '/wc-api', '/feed', '/comments/feed',
        ] as $blocked) {
            if ($path === $blocked || strpos($path, $blocked . '/') === 0) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('tdt_v1851_context_allows_cache')) {
    function tdt_v1851_context_allows_cache() {
        if (!tdt_v1851_request_shape_allows_cache()) {
            return false;
        }

        if (is_admin() || is_user_logged_in()) {
            return false;
        }

        if (function_exists('wp_doing_ajax') && wp_doing_ajax()) {
            return false;
        }

        if (function_exists('wp_doing_cron') && wp_doing_cron()) {
            return false;
        }

        if (
            is_search() || is_404() || is_feed() || is_preview() || is_trackback() ||
            is_robots() || is_embed()
        ) {
            return false;
        }

        if (function_exists('is_cart') && is_cart()) {
            return false;
        }
        if (function_exists('is_checkout') && is_checkout()) {
            return false;
        }
        if (function_exists('is_account_page') && is_account_page()) {
            return false;
        }
        if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url()) {
            return false;
        }

        if (is_singular() && function_exists('post_password_required') && post_password_required()) {
            return false;
        }

        $status = (int) http_response_code();
        if ($status !== 0 && $status !== 200) {
            return false;
        }

        foreach (headers_list() as $header_line) {
            $lower = strtolower((string) $header_line);
            if (strpos($lower, 'set-cookie:') === 0) {
                return false;
            }
            if (strpos($lower, 'cache-control:') === 0 && preg_match('/\b(private|no-store)\b/', $lower)) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('tdt_v1851_atomic_write')) {
    function tdt_v1851_atomic_write($path, $contents) {
        $dir = dirname($path);
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            return false;
        }

        $tmp = $path . '.tmp-' . getmypid() . '-' . wp_rand(1000, 9999);
        $bytes = @file_put_contents($tmp, $contents, LOCK_EX);
        if ($bytes === false) {
            @unlink($tmp);
            return false;
        }

        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            return false;
        }

        return true;
    }
}

if (!function_exists('tdt_v1851_store_final_html')) {
    function tdt_v1851_store_final_html($html) {
        if (!is_string($html) || strlen($html) < 4096 || stripos($html, '<html') === false) {
            return $html;
        }

        if (!tdt_v1851_context_allows_cache()) {
            return $html;
        }

        $dir = tdt_v1851_cache_dir();
        $key = tdt_v1851_cache_key();
        $html_path = $dir . '/' . $key . '.html';
        $meta_path = $dir . '/' . $key . '.json';
        $now = time();

        $meta = [
            'version' => '1.8.5.1',
            'created' => $now,
            'expires' => $now + TDT_V1851_CACHE_TTL,
            'path' => tdt_v1851_request_path(),
            'bytes' => strlen($html),
        ];

        if (tdt_v1851_atomic_write($html_path, $html)) {
            tdt_v1851_atomic_write($meta_path, wp_json_encode($meta, JSON_UNESCAPED_SLASHES));
        }

        return $html;
    }
}

/*
 * Start before template_redirect final-integrity buffers, so this outer buffer
 * receives the already-repaired final HTML rather than a pre-repair snapshot.
 */
add_action('wp_loaded', function () {
    if (!tdt_v1851_request_shape_allows_cache()) {
        return;
    }
    ob_start('tdt_v1851_store_final_html');
}, 1);

/* Shared-cache policy. Browser stays revalidating; CDN/origin may cache 10 min. */
add_action('send_headers', function () {
    if (!tdt_v1851_context_allows_cache()) {
        return;
    }

    header('Cache-Control: public, max-age=0, s-maxage=' . TDT_V1851_CACHE_TTL . ', stale-while-revalidate=30', true);
    header('Cloudflare-CDN-Cache-Control: public, max-age=' . TDT_V1851_CACHE_TTL . ', stale-while-revalidate=30', true);
    header('X-TDT-Origin-Cache: MISS', true);
}, 999);

if (!function_exists('tdt_v1851_purge_all')) {
    function tdt_v1851_purge_all() {
        $dir = tdt_v1851_cache_dir();
        if (!is_dir($dir)) {
            return;
        }

        foreach ((array) glob($dir . '/*') as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}

/* Conservative full purge: site is small enough that correctness wins over micro-invalidation. */
foreach ([
    'save_post',
    'deleted_post',
    'trashed_post',
    'untrashed_post',
    'created_term',
    'edited_term',
    'delete_term',
    'wp_update_nav_menu',
    'customize_save_after',
    'woocommerce_product_set_stock',
    'woocommerce_variation_set_stock',
    'woocommerce_update_product',
] as $hook_name) {
    add_action($hook_name, 'tdt_v1851_purge_all', 99);
}

/* Diagnostic marker for MISS responses; HIT responses are marked by the MU plugin header. */
add_filter('body_class', function ($classes) {
    $classes[] = 'tdt-cache-v1851';
    return array_values(array_unique($classes));
}, 99);
