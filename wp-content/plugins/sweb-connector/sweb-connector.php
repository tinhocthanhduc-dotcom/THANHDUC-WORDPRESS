<?php
/**
 * Plugin Name: Sweb Connector
 * Description: Companion connector for Sweb Projects pairing and post management.
 * Version: 1.1.0
 * Author: Sweb
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SWEB_CONNECTOR_VERSION', '1.1.0');
define('SWEB_CONNECTOR_MIN_CAPABILITY', 'manage_options');
define('SWEB_CONNECTOR_PAIR_WINDOW', 10 * MINUTE_IN_SECONDS);
define('SWEB_CONNECTOR_PAIR_USER_LIMIT', 6);
define('SWEB_CONNECTOR_PAIR_IP_LIMIT', 20);
define('SWEB_CONNECTOR_MAX_BODY_BYTES', 16384);

final class Sweb_Connector_Plugin {
    public static function init() {
        add_action('rest_api_init', [__CLASS__, 'routes']);
    }

    public static function routes() {
        register_rest_route('sweb/v1', '/status', [
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => [__CLASS__, 'status'],
        ]);

        // Pair remains public for backward compatibility, but the callback performs
        // HTTPS enforcement, strict validation, capability checks and rate limiting.
        register_rest_route('sweb/v1', '/pair', [
            'methods' => 'POST',
            'permission_callback' => '__return_true',
            'callback' => [__CLASS__, 'pair'],
        ]);

        register_rest_route('sweb/v1', '/revoke', [
            'methods' => 'POST',
            'permission_callback' => function () {
                return current_user_can(SWEB_CONNECTOR_MIN_CAPABILITY);
            },
            'callback' => [__CLASS__, 'revoke'],
        ]);

        register_rest_route('sweb/v1', '/pair/(?P<uuid>[a-f0-9-]+)', [
            'methods' => 'DELETE',
            'permission_callback' => function () {
                return current_user_can(SWEB_CONNECTOR_MIN_CAPABILITY);
            },
            'callback' => [__CLASS__, 'revoke'],
        ]);

        register_rest_route('sweb/v1', '/pair/(?P<user_id>\d+)/(?P<uuid>[a-f0-9-]+)', [
            'methods' => 'DELETE',
            'permission_callback' => function () {
                return current_user_can(SWEB_CONNECTOR_MIN_CAPABILITY);
            },
            'callback' => [__CLASS__, 'revoke'],
        ]);
    }

    private static function no_store() {
        nocache_headers();
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }

    private static function is_https() {
        if (is_ssl()) {
            return true;
        }

        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
        $proto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        $port = (string) ($_SERVER['SERVER_PORT'] ?? '');

        return $https === 'on' || $https === '1' || $proto === 'https' || $port === '443';
    }

    private static function app_passwords_available($user = null) {
        if ($user && function_exists('wp_is_application_passwords_available_for_user')) {
            return (bool) wp_is_application_passwords_available_for_user($user);
        }

        return function_exists('wp_is_application_passwords_available')
            ? (bool) wp_is_application_passwords_available()
            : class_exists('WP_Application_Passwords');
    }

    private static function client_ip() {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    private static function user_rate_key($username) {
        return 'sweb_pair_user_' . md5(self::client_ip() . '|' . strtolower((string) $username));
    }

    private static function ip_rate_key() {
        return 'sweb_pair_ip_' . md5(self::client_ip());
    }

    private static function rate_limited_response() {
        $response = new WP_REST_Response([
            'ok' => false,
            'code' => 'RATE_LIMITED',
            'message' => 'Tạm khóa kiểm tra do thử sai quá nhiều.',
        ], 429);
        $response->header('Retry-After', (string) SWEB_CONNECTOR_PAIR_WINDOW);
        return $response;
    }

    private static function increment_rate_counter($key) {
        $attempts = (int) get_transient($key);
        set_transient($key, $attempts + 1, SWEB_CONNECTOR_PAIR_WINDOW);
        return $attempts + 1;
    }

    public static function status(WP_REST_Request $request) {
        self::no_store();

        return rest_ensure_response([
            'ok' => true,
            'connector' => 'sweb-connector',
            'version' => SWEB_CONNECTOR_VERSION,
            'pair_available' => true,
            'application_passwords_available' => self::app_passwords_available(),
        ]);
    }

    public static function pair(WP_REST_Request $request) {
        self::no_store();

        if (!self::is_https()) {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'SECURITY_BLOCKED',
                'message' => 'Endpoint pair chỉ chấp nhận HTTPS.',
            ], 403);
        }

        $content_length = absint($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($content_length > SWEB_CONNECTOR_MAX_BODY_BYTES) {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'REQUEST_TOO_LARGE',
                'message' => 'Dữ liệu pair vượt giới hạn cho phép.',
            ], 413);
        }

        $username_raw = (string) $request->get_param('username');
        $password = (string) $request->get_param('password');
        $app_id = sanitize_text_field((string) $request->get_param('app_id'));
        $app_name = sanitize_text_field((string) ($request->get_param('app_name') ?: 'Sweb Projects'));

        if (strlen($username_raw) > 60 || strlen($password) > 4096 || strlen($app_id) > 128 || strlen($app_name) > 80) {
            $password = '';
            unset($password);
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'INVALID_REQUEST',
                'message' => 'Thông tin pair không hợp lệ.',
            ], 400);
        }

        $username = sanitize_user($username_raw, true);
        unset($username_raw);

        if ($username === '' || $password === '' || $app_id === '') {
            $password = '';
            unset($password);
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'INVALID_REQUEST',
                'message' => 'Thiếu thông tin pair.',
            ], 400);
        }

        $ip_key = self::ip_rate_key();
        $user_key = self::user_rate_key($username);
        $ip_attempts = (int) get_transient($ip_key);
        $user_attempts = (int) get_transient($user_key);

        // Global IP limiter prevents username spraying; per-user limiter protects each account.
        if ($ip_attempts >= SWEB_CONNECTOR_PAIR_IP_LIMIT || $user_attempts >= SWEB_CONNECTOR_PAIR_USER_LIMIT) {
            $password = '';
            unset($password);
            return self::rate_limited_response();
        }

        self::increment_rate_counter($ip_key);
        self::increment_rate_counter($user_key);

        $user = wp_authenticate($username, $password);
        $password = '';
        unset($password);

        if (is_wp_error($user) || !$user instanceof WP_User) {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'INVALID_CREDENTIALS',
                'message' => 'Sai thông tin xác thực hoặc không đủ quyền.',
            ], 401);
        }

        if (!user_can($user, SWEB_CONNECTOR_MIN_CAPABILITY)) {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'INSUFFICIENT_PERMISSION',
                'message' => 'Sai thông tin xác thực hoặc không đủ quyền.',
            ], 403);
        }

        // Successful authentication clears the account-specific counter, but keeps
        // the IP counter so one valid login cannot be used to bypass spray protection.
        delete_transient($user_key);

        if (!class_exists('WP_Application_Passwords') && defined('WPINC')) {
            require_once ABSPATH . WPINC . '/class-wp-application-passwords.php';
        }

        if (!class_exists('WP_Application_Passwords') || !self::app_passwords_available($user)) {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'PAIRING_INTERNAL_ERROR',
                'message' => 'Application Password chưa khả dụng.',
            ], 500);
        }

        $result = WP_Application_Passwords::create_new_application_password($user->ID, [
            'name' => wp_html_excerpt($app_name, 80, ''),
            'app_id' => $app_id,
        ]);

        if (is_wp_error($result) || !is_array($result) || empty($result[0]) || empty($result[1]['uuid'])) {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'PAIRING_INTERNAL_ERROR',
                'message' => 'Không tạo được Application Password.',
            ], 500);
        }

        return rest_ensure_response([
            'ok' => true,
            'user_id' => (int) $user->ID,
            'user_login' => (string) $user->user_login,
            'app_password' => (string) $result[0],
            'uuid' => sanitize_text_field((string) $result[1]['uuid']),
            'rest_url' => esc_url_raw(rest_url()),
        ]);
    }

    public static function revoke(WP_REST_Request $request) {
        self::no_store();

        if (!class_exists('WP_Application_Passwords') && defined('WPINC')) {
            require_once ABSPATH . WPINC . '/class-wp-application-passwords.php';
        }

        $json = $request->get_json_params();
        $json = is_array($json) ? $json : [];
        $uuid = sanitize_text_field((string) ($request->get_param('uuid') ?: ($json['uuid'] ?? '')));
        $user_id = absint($request->get_param('user_id') ?: ($json['user_id'] ?? 0));

        if ($uuid === '') {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'INVALID_REQUEST',
                'message' => 'Thiếu UUID credential.',
            ], 400);
        }

        if ($user_id <= 0) {
            $user_id = get_current_user_id();
        }

        if ($user_id !== get_current_user_id() && !current_user_can(SWEB_CONNECTOR_MIN_CAPABILITY)) {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'INSUFFICIENT_PERMISSION',
                'message' => 'Không đủ quyền thu hồi credential.',
            ], 403);
        }

        $deleted = class_exists('WP_Application_Passwords')
            ? WP_Application_Passwords::delete_application_password($user_id, $uuid)
            : false;

        if (!$deleted) {
            return new WP_REST_Response([
                'ok' => false,
                'code' => 'PAIRING_INTERNAL_ERROR',
                'message' => 'Không thu hồi được credential.',
            ], 500);
        }

        return rest_ensure_response([
            'ok' => true,
            'message' => 'Đã thu hồi credential.',
        ]);
    }
}

Sweb_Connector_Plugin::init();
