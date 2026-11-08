<?php
/** Run with wp eval-file on an isolated WordPress fixture, never production. */
if (!defined('WP_CLI') || !WP_CLI) { throw new RuntimeException('Use the isolated WordPress CLI fixture.'); }
function qr_check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
if (!function_exists('wc_get_product')) {
    register_post_type('product', ['public' => true]);
    class TdtQuoteFixtureProduct {
        private $id;
        function __construct($id) { $this->id = $id; }
        function get_name() { return get_the_title($this->id); }
        function get_sku() { return 'TEST-26A'; }
        function get_image_id() { return 0; }
    }
    function wc_get_product($id) { return get_post_type($id) === 'product' ? new TdtQuoteFixtureProduct($id) : false; }
}
function qr_request($method, $route, $data = null, $origin = null) {
    $r = new WP_REST_Request($method, $route);
    if ($origin !== null) { $r->set_header('Origin', $origin); }
    if ($method === 'GET' && $data) { $r->set_query_params($data); }
    elseif ($data !== null) { $r->set_header('Content-Type', 'application/json'); $r->set_body(wp_json_encode($data)); }
    $server = rest_get_server();
    return apply_filters('rest_post_dispatch', $server->dispatch($r), $server, $r);
}
$products = []; $users = []; $quotes = []; $cache_file = ''; $mail_count = 0;
add_filter('pre_wp_mail', function () use (&$mail_count) { $mail_count++; return true; });
$_SERVER['REMOTE_ADDR'] = '203.0.113.77';
$rate_keys = [];
foreach (['phone' => '0900000000', 'source' => $_SERVER['REMOTE_ADDR']] as $scope => $value) {
    $rate_keys[] = 'tdt_qr_' . $scope . '_' . hash_hmac('sha256', $value, wp_salt('nonce'));
}
try {
    foreach ($rate_keys as $key) { delete_transient($key); }
    foreach (['publish', 'private'] as $status) {
        $products[] = wp_insert_post(['post_type' => 'product', 'post_status' => $status, 'post_title' => 'KIEM TRA QUOTE ' . wp_generate_password(6, false)]);
    }
    $product_id = $products[0];
    $manager = wp_insert_user(['user_login' => 'qr_manager_' . wp_generate_password(7, false), 'user_pass' => wp_generate_password(32), 'role' => 'subscriber']);
    $users[] = $manager; (new WP_User($manager))->add_cap('manage_woocommerce');
    $editor = wp_insert_user(['user_login' => 'qr_editor_' . wp_generate_password(7, false), 'user_pass' => wp_generate_password(32), 'role' => 'editor']); $users[] = $editor;
    $subscriber = wp_insert_user(['user_login' => 'qr_customer_' . wp_generate_password(7, false), 'user_pass' => wp_generate_password(32), 'role' => 'subscriber']); $users[] = $subscriber;
    wp_set_current_user(0);
    $origin = rtrim(home_url(), '/');
    $token_response = qr_request('GET', '/thanhduc-tools/v1/quote-token', ['product_id' => $product_id], $origin);
    qr_check($token_response->get_status() === 200, 'Token failed');
    qr_check(strpos($token_response->get_headers()['Cache-Control'], 'no-store') !== false, 'Token was cacheable');
    $token = $token_response->get_data()['token'];
    qr_check(qr_request('GET', '/thanhduc-tools/v1/quote-token', ['product_id' => $products[1]], $origin)->get_status() === 404, 'Private product accepted');
    qr_check(qr_request('GET', '/thanhduc-tools/v1/quote-token', ['product_id' => $product_id], 'https://attacker.invalid')->get_status() === 403, 'Foreign origin accepted');
    $payload = ['product_id' => $product_id, 'token' => $token, 'model' => 'TEST-26A', 'quantity' => 2, 'area' => 'KIEM TRA - KHONG GIAO HANG', 'phone' => '0900 000 000', 'website' => ''];
    foreach ([['quantity', 0], ['quantity', true], ['quantity', 1.5], ['quantity', 10000], ['phone', '123'], ['model', '<script></script>'], ['area', ''], ['website', 'bot.invalid'], ['phone', []]] as [$field, $value]) {
        $bad = $payload; $bad[$field] = $value;
        qr_check(qr_request('POST', '/thanhduc-tools/v1/quote-requests', $bad, $origin)->get_status() === 400, 'Invalid field accepted: ' . $field);
    }
    $bad = $payload; $bad['token'] .= 'x';
    qr_check(qr_request('POST', '/thanhduc-tools/v1/quote-requests', $bad, $origin)->get_status() === 403, 'Forged token accepted');
    $raw = $product_id . '|' . (time() - 1900) . '|' . str_repeat('a', 32);
    $bad['token'] = base64_encode($raw) . '.' . hash_hmac('sha256', $raw, wp_salt('nonce'));
    qr_check(qr_request('POST', '/thanhduc-tools/v1/quote-requests', $bad, $origin)->get_status() === 403, 'Expired token accepted');
    qr_check(qr_request('POST', '/thanhduc-tools/v1/quote-requests', $payload, 'https://attacker.invalid')->get_status() === 403, 'Foreign submit accepted');
    $cart_before = get_post_meta($product_id, '_stock', true);
    wp_mkdir_p(tdt_v1851_cache_dir()); $cache_file = tdt_v1851_cache_dir() . '/quote-test.html'; file_put_contents($cache_file, 'Public cache fixture');
    $response = qr_request('POST', '/thanhduc-tools/v1/quote-requests', $payload, $origin);
    qr_check($response->get_status() === 201, 'Valid quote did not save: ' . wp_json_encode($response->get_data()));
    $id = (int) substr($response->get_data()['reference'], 3); $quotes[] = $id;
    qr_check(get_post_status($id) === 'private', 'Quote not private');
    qr_check(get_post_meta($id, '_tdt_quote_phone', true) === '0900000000', 'Phone not normalized');
    qr_check((int) get_post_meta($id, '_tdt_quote_quantity', true) === 2, 'Quantity incorrect');
    qr_check(get_post_meta($id, '_tdt_quote_status', true) === 'new', 'Initial state incorrect');
    qr_check(is_file($cache_file), 'Private quote purged public page cache');
    $retry = qr_request('POST', '/thanhduc-tools/v1/quote-requests', $payload, $origin);
    qr_check($retry->get_status() === 200 && $retry->get_data() === $response->get_data(), 'Retry created a duplicate');
    $payload['token'] = tdt_quote_sign_token($product_id); $payload['phone'] = '+84900000000';
    $retry = qr_request('POST', '/thanhduc-tools/v1/quote-requests', $payload, $origin);
    qr_check($retry->get_data() === $response->get_data(), 'New token/phone format bypassed dedupe');
    foreach ([0, $subscriber, $editor] as $user) {
        wp_set_current_user($user);
        foreach (['/wp/v2/quote-requests', '/wp/v2/quote-requests/' . $id] as $route) {
            qr_check(qr_request('GET', $route)->get_status() === 403, 'Unauthorized read allowed');
        }
        qr_check(qr_request('POST', '/wp/v2/quote-requests/' . $id, ['meta' => ['_tdt_quote_status' => 'won']])->get_status() === 403, 'Unauthorized edit allowed');
    }
    wp_set_current_user($manager);
    $record = qr_request('GET', '/wp/v2/quote-requests/' . $id, ['context' => 'edit']);
    qr_check($record->get_status() === 200, 'Manager cannot read quote');
    qr_check($record->get_data()['meta']['_tdt_quote_phone'] === '0900000000', 'Management meta missing');
    $edit = qr_request('POST', '/wp/v2/quote-requests/' . $id, ['status' => 'publish', 'meta' => ['_tdt_quote_status' => 'quoted', '_tdt_quote_assignee' => $manager, '_tdt_quote_notes' => 'TEST NOTE']]);
    qr_check($edit->get_status() === 200, 'Manager cannot update quote');
    qr_check(get_post_status($id) === 'private', 'Quote could be published');
    qr_check(get_post_meta($id, '_tdt_quote_status', true) === 'quoted', 'Status not stored');
    qr_check((int) get_post_meta($id, '_tdt_quote_assignee', true) === $manager, 'Assignment not stored');
    qr_check(is_file($cache_file), 'Internal status edit purged public cache');
    $invalid = qr_request('POST', '/wp/v2/quote-requests/' . $id, ['meta' => ['_tdt_quote_status' => 'unknown']]);
    qr_check($invalid->get_status() === 400, 'Unknown management state accepted');
    wp_set_current_user(0);
    for ($i = 0; $i < 5; $i++) { tdt_quote_rate_limit('phone', '0900000000', 5); }
    $payload['model'] = 'Different model';
    qr_check(qr_request('POST', '/thanhduc-tools/v1/quote-requests', $payload, $origin)->get_status() === 429, 'Phone flood not throttled');
    qr_check(get_post_meta($product_id, '_stock', true) === $cart_before, 'Inventory was changed');
    qr_check($mail_count === 0, 'Intake sent email');
    wp_set_current_user($manager); wp_delete_post($id, true); $quotes = [];
    qr_check(is_file($cache_file), 'Private delete purged public cache');
    wp_update_post(['ID' => $product_id, 'post_title' => 'PUBLIC PRODUCT UPDATE']);
    qr_check(!is_file($cache_file), 'Public product stopped invalidating cache');
    echo "PASS: quote intake, validation, token/origin checks, private management, retry dedupe, rate limit, assignment/status, cache isolation, no mail or inventory edits.\n";
} finally {
    wp_set_current_user($manager ?? 0);
    foreach ($quotes as $id) { wp_delete_post($id, true); }
    foreach ($products as $id) { wp_delete_post($id, true); }
    require_once ABSPATH . 'wp-admin/includes/user.php';
    foreach ($users as $id) { wp_delete_user($id); }
    foreach ($rate_keys as $key) { delete_transient($key); }
    if ($cache_file && is_file($cache_file)) { unlink($cache_file); }
    wp_set_current_user(0);
}
