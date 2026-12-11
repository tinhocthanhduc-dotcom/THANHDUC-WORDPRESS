<?php
/** Run with wp eval-file on an isolated WordPress fixture, never production. */
if (!defined('WP_CLI') || !WP_CLI) { throw new RuntimeException('Use the isolated WordPress CLI fixture.'); }
function of_check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
function of_request($key = null, $header = 'authorization', $since = null) {
    $r = new WP_REST_Request('GET', '/thanhduc-tools/v1/one/yeu-cau');
    if ($key !== null) { $r->set_header($header, $header === 'authorization' ? 'Bearer ' . $key : $key); }
    if ($since !== null) { $r->set_param('since', $since); }
    $server = rest_get_server();
    return apply_filters('rest_post_dispatch', $server->dispatch($r), $server, $r);
}
$saved = []; foreach (['tdt_one_feed_key', 'tdt_one_feed_last_poll'] as $o) { $saved[$o] = get_option($o, null); delete_option($o); }
$posts = [];
try {
    wp_set_current_user(0);
    of_check(of_request('x')->get_status() === 401, 'Feed open before a key exists');
    $old = wp_insert_post(['post_type' => 'tdt_quote_request', 'post_status' => 'private', 'post_title' => 'Yêu cầu: OLD',
        'post_date_gmt' => gmdate('Y-m-d H:i:s', time() - 3 * DAY_IN_SECONDS), 'meta_input' => ['_tdt_quote_phone' => '0900000001']]);
    $posts[] = $old;
    $new = wp_insert_post(['post_type' => 'tdt_quote_request', 'post_status' => 'private', 'post_title' => 'Yêu cầu: TEST-26A',
        'meta_input' => ['_tdt_quote_model' => 'TEST-26A', '_tdt_quote_quantity' => 2, '_tdt_quote_area' => 'KIEM TRA',
            '_tdt_quote_phone' => '0900000000', '_tdt_quote_product_name' => 'Máy in thử', '_tdt_ma_chien_dich' => 'C-2701-136X',
            '_tdt_utm_source' => 'facebook']]);
    $posts[] = $new;
    $key = tdt_one_key();
    of_check(of_request()->get_status() === 401, 'Missing key accepted');
    of_check(of_request($key . 'x')->get_status() === 401, 'Wrong key accepted');
    $feed = of_request($key);
    of_check($feed->get_status() === 200, 'Feed failed');
    of_check(strpos($feed->get_headers()['Cache-Control'], 'no-store') !== false, 'Feed was cacheable');
    $items = $feed->get_data()['items'];
    $ids = wp_list_pluck($items, 'id');
    of_check(in_array('q-' . $new, $ids, true) && !in_array('q-' . $old, $ids, true), 'Feed returned wrong quotes');
    $item = $items[array_search('q-' . $new, $ids, true)];
    of_check($item['kind'] === 'quote' && $item['phone'] === '0900000000' && $item['quantity'] === 2, 'Quote fields wrong');
    of_check($item['campaign_code'] === 'C-2701-136X' && $item['note'] === 'Model/mã mực: TEST-26A', 'Campaign or note wrong');
    of_check(preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $item['received_at']) === 1, 'Time not ISO UTC');
    $allowed = ['id', 'kind', 'received_at', 'name', 'phone', 'tax_code', 'product', 'quantity', 'area', 'note', 'campaign_code',
        'utm_source', 'page', 'order_number', 'order_total'];
    foreach ($items as $it) { of_check(!array_diff(array_keys($it), $allowed), 'Unknown field in feed'); }
    of_check(of_request($key, 'x_one_key')->get_status() === 200, 'X-ONE-Key not accepted');
    $later = of_request($key, 'authorization', gmdate('Y-m-d\TH:i:s\Z', time() + 60))->get_data()['items'];
    of_check(!in_array('q-' . $new, wp_list_pluck($later, 'id'), true), 'since ignored');
    of_check((int) get_option('tdt_one_feed_last_poll') > 0, 'Last poll not recorded');
    WP_CLI::success('ONE feed checks passed.');
} finally {
    foreach ($posts as $id) { wp_delete_post($id, true); }
    foreach ($saved as $o => $v) { $v === null ? delete_option($o) : update_option($o, $v, false); }
}
