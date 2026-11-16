<?php
/**
 * Growth OS (app Dịch vụ SEO) Đợt 3 (D3-7): lưu nguồn chiến dịch vào đơn WooCommerce và yêu cầu báo giá.
 *
 * - assets/js/conversion-tracking.js ghi cookie tdt_utm (5 tham số utm, chữ thường, 30 ngày) khi khách vào từ link theo dõi.
 * - Lúc đặt hàng (checkout cũ và checkout khối) / gửi báo giá: chép utm vào meta _tdt_utm_* và mã chiến dịch
 *   (utm_campaign viết hoa, vd. C-2701-136X) vào _tdt_ma_chien_dich. Nhân viên lên đơn ERP chép mã này sang.
 * - Không lưu gì về khách ở đây; cookie chỉ có tham số utm và thời điểm.
 */
if (!defined('ABSPATH')) { exit; }

function tdt_utm_keys() { return ['source', 'medium', 'campaign', 'content', 'term']; }

/** Đọc cookie tdt_utm, chỉ giữ giá trị hợp lệ. Trả [] nếu không có hoặc quá 30 ngày. */
function tdt_utm_from_cookie($raw = null) {
    $raw = $raw === null ? (string) ($_COOKIE['tdt_utm'] ?? '') : (string) $raw;
    if ($raw === '' || strlen($raw) > 1000) { return []; }
    $data = json_decode(wp_unslash(rawurldecode($raw)), true);
    if (!is_array($data)) { return []; }
    $at = isset($data['at']) ? (int) $data['at'] : 0;
    if ($at && $at < time() - 30 * DAY_IN_SECONDS) { return []; }
    $out = [];
    foreach (tdt_utm_keys() as $k) {
        $v = isset($data[$k]) ? strtolower(trim((string) $data[$k])) : '';
        if ($v !== '' && preg_match('/^[a-z0-9._-]{1,60}$/', $v)) { $out[$k] = $v; }
    }
    return isset($out['source']) ? $out : [];
}

/** Meta để ghi: ['<prefix>source' => ..., '_tdt_ma_chien_dich' => 'C-2701-136X']. */
function tdt_utm_meta($prefix, $utm = null) {
    $utm = $utm === null ? tdt_utm_from_cookie() : $utm;
    $meta = [];
    foreach ($utm as $k => $v) { $meta[$prefix . $k] = $v; }
    if (!empty($utm['campaign'])) { $meta['_tdt_ma_chien_dich'] = strtoupper($utm['campaign']); }
    return $meta;
}

function tdt_utm_to_order($order) {
    if (!is_object($order) || !method_exists($order, 'update_meta_data')) { return; }
    foreach (tdt_utm_meta('_tdt_utm_') as $k => $v) { $order->update_meta_data($k, $v); }
}

add_action('woocommerce_checkout_create_order', function ($order) { tdt_utm_to_order($order); }, 20, 1);
add_action('woocommerce_store_api_checkout_update_order_from_request', function ($order) { tdt_utm_to_order($order); }, 20, 1);

/** Một dòng cho người xem đơn / báo giá: "facebook / social · chiến dịch C-2701-136X". */
function tdt_utm_label($get) {
    $source = (string) $get('_tdt_utm_source');
    if ($source === '') { return ''; }
    $medium = (string) $get('_tdt_utm_medium');
    $code = (string) $get('_tdt_ma_chien_dich');
    return $source . ($medium !== '' ? ' / ' . $medium : '') . ($code !== '' ? ' · chiến dịch ' . $code : '');
}

add_action('woocommerce_admin_order_data_after_order_details', function ($order) {
    $label = tdt_utm_label(function ($k) use ($order) { return $order->get_meta($k); });
    if ($label === '') { return; }
    echo '<p class="form-field form-field-wide"><strong>Nguồn chiến dịch:</strong> ' . esc_html($label)
        . '<br><small>Lên đơn trên app quản lý thì ghi mã chiến dịch này vào ô Mã chiến dịch.</small></p>';
});
