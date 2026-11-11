<?php
/** Run with wp eval-file on an isolated WordPress fixture, never production. */
if (!defined('WP_CLI') || !WP_CLI) { throw new RuntimeException('Use the isolated WordPress CLI fixture.'); }
function bn_check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
function bn_request($method, $route, $key = null, $data = null) {
    $r = new WP_REST_Request($method, $route);
    if ($key !== null) { $r->set_header('X-TD-Key', $key); }
    if ($data !== null) { $r->set_header('Content-Type', 'application/json'); $r->set_body(wp_json_encode($data)); }
    $server = rest_get_server();
    return apply_filters('rest_post_dispatch', $server->dispatch($r), $server, $r);
}
$saved = []; foreach (['tdt_notify_key', 'tdt_notify_since', 'tdt_notify_sent', 'tdt_notify_last_poll'] as $o) { $saved[$o] = get_option($o, null); delete_option($o); }
$posts = [];
try {
    wp_set_current_user(0);
    bn_check(bn_request('GET', '/thanhduc-tools/v1/bao-moi', 'x')->get_status() === 403, 'Feed open before a key exists');
    $old = wp_insert_post(['post_type' => 'tdt_quote_request', 'post_status' => 'private', 'post_title' => 'Yêu cầu: OLD', 'post_date_gmt' => gmdate('Y-m-d H:i:s', time() - 3600)]);
    $posts[] = $old;
    $key = tdt_notify_key();
    bn_check(bn_request('GET', '/thanhduc-tools/v1/bao-moi')->get_status() === 403, 'Missing key accepted');
    bn_check(bn_request('GET', '/thanhduc-tools/v1/bao-moi', $key . 'x')->get_status() === 403, 'Wrong key accepted');
    $new = wp_insert_post(['post_type' => 'tdt_quote_request', 'post_status' => 'private', 'post_title' => 'Yêu cầu: TEST-26A',
        'meta_input' => ['_tdt_quote_model' => 'TEST-26A', '_tdt_quote_quantity' => 2, '_tdt_quote_area' => 'KIEM TRA', '_tdt_quote_phone' => '0900000000']]);
    $posts[] = $new;
    $feed = bn_request('GET', '/thanhduc-tools/v1/bao-moi', $key);
    bn_check($feed->get_status() === 200, 'Feed failed');
    bn_check(strpos($feed->get_headers()['Cache-Control'], 'no-store') !== false, 'Feed was cacheable');
    $keys = wp_list_pluck($feed->get_data()['tin'], 'khoa');
    bn_check(in_array('bg-' . $new, $keys, true) && !in_array('bg-' . $old, $keys, true), 'Feed returned wrong quotes');
    bn_check(strpos($feed->get_data()['tin'][array_search('bg-' . $new, $keys)]['tin'], 'TEST-26A') !== false, 'Message misses model');
    bn_check(bn_request('POST', '/thanhduc-tools/v1/bao-moi/da-gui', $key, ['khoa' => 'bg-1'])->get_status() === 400, 'Bad ack accepted');
    bn_check(bn_request('POST', '/thanhduc-tools/v1/bao-moi/da-gui', 'x', ['khoa' => ['bg-' . $new]])->get_status() === 403, 'Ack without key');
    bn_check(bn_request('POST', '/thanhduc-tools/v1/bao-moi/da-gui', $key, ['khoa' => ['bg-' . $new, 'evil']])->get_data()['da_ghi'] === 1, 'Ack failed');
    $after = wp_list_pluck(bn_request('GET', '/thanhduc-tools/v1/bao-moi', $key)->get_data()['tin'], 'khoa');
    bn_check(!in_array('bg-' . $new, $after, true), 'Acked quote returned again');
    WP_CLI::success('Internal notify feed checks passed.');
} finally {
    foreach ($posts as $id) { wp_delete_post($id, true); }
    foreach ($saved as $o => $v) { $v === null ? delete_option($o) : update_option($o, $v, false); }
}
