<?php
/**
 * Legal policy links and WooCommerce checkout acceptance for the 2027 policies.
 * Uses classic checkout's native terms checkbox and server-side validation.
 */
if (!defined('ABSPATH')) {
    exit;
}

function tdt_legal_2027_page_id($slug) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    return $page && $page->post_status === 'publish' ? (int) $page->ID : 0;
}

function tdt_legal_2027_links() {
    return [
        'dieu-kien-giao-dich-chung' => 'Điều kiện giao dịch chung',
        'chinh-sach-thanh-toan' => 'Chính sách thanh toán',
        'chinh-sach-van-chuyen' => 'Vận chuyển & giao nhận',
        'chinh-sach-bao-hanh-doi-tra' => 'Bảo hành, đổi trả & hoàn tiền',
        'chinh-sach-bao-ve-du-lieu-ca-nhan' => 'Bảo vệ dữ liệu cá nhân',
        'chinh-sach-giai-quyet-khieu-nai' => 'Giải quyết khiếu nại',
    ];
}

function tdt_legal_2027_terms_page($id) {
    return tdt_legal_2027_page_id('dieu-kien-giao-dich-chung') ?: $id;
}
function tdt_legal_2027_privacy_page($id) {
    return tdt_legal_2027_page_id('chinh-sach-bao-ve-du-lieu-ca-nhan') ?: $id;
}
add_filter('woocommerce_terms_and_conditions_page_id', 'tdt_legal_2027_terms_page', 100);
add_filter('woocommerce_privacy_policy_page_id', 'tdt_legal_2027_privacy_page', 100);
add_filter('privacy_policy_url', function ($url) {
    $id = tdt_legal_2027_privacy_page(0);
    return $id ? get_permalink($id) : $url;
}, 100);

add_filter('woocommerce_get_terms_and_conditions_checkbox_text', function ($text) {
    if (!tdt_legal_2027_terms_page(0) || !tdt_legal_2027_privacy_page(0)) {
        return $text;
    }
    return 'Tôi đã đọc và đồng ý với <a href="' . esc_url(home_url('/dieu-kien-giao-dich-chung/')) .
        '" target="_blank" rel="noopener noreferrer">Điều kiện giao dịch chung</a> và <a href="' .
        esc_url(home_url('/chinh-sach-bao-ve-du-lieu-ca-nhan/')) .
        '" target="_blank" rel="noopener noreferrer">Chính sách bảo vệ dữ liệu cá nhân</a>';
}, 100);
add_filter('woocommerce_terms_is_checked_default', '__return_false', 100);

// Use native checkbox and enforce server-side even if a crafted request omits terms-field.
function tdt_legal_2027_validate_checkout($data, $errors) {
    if (!tdt_legal_2027_terms_page(0) || !tdt_legal_2027_privacy_page(0)) {
        $errors->add('tdt_legal_unavailable', 'Chính sách đặt hàng đang được cập nhật. Vui lòng liên hệ Thành Đức để được hỗ trợ.');
        return;
    }
    if (empty($data['terms'])) {
        $errors->remove('terms'); // Replace the generic native message, not other errors.
        $errors->add('tdt_legal_required', 'Vui lòng đọc và đồng ý với Điều kiện giao dịch chung và Chính sách bảo vệ dữ liệu cá nhân trước khi đặt hàng.');
    }
}
add_action('woocommerce_after_checkout_validation', 'tdt_legal_2027_validate_checkout', 20, 2);

// Record only confirmation and document version, not consent to optional marketing.
function tdt_legal_2027_record_acceptance($order, $data) {
    if (empty($data['terms'])) {
        return;
    }
    $terms = tdt_legal_2027_terms_page(0);
    $privacy = tdt_legal_2027_privacy_page(0);
    if (!$terms || !$privacy) {
        return;
    }
    $order->update_meta_data('_tdt_legal_acceptance_2027', [
        'accepted_at_utc' => gmdate('c'),
        'terms_page_id' => $terms,
        'terms_sha256' => hash('sha256', (string) get_post_field('post_content', $terms, 'raw')),
        'privacy_page_id' => $privacy,
        'privacy_sha256' => hash('sha256', (string) get_post_field('post_content', $privacy, 'raw')),
    ]);
}
add_action('woocommerce_checkout_create_order', 'tdt_legal_2027_record_acceptance', 20, 2);

// Category ancestry is authoritative only for specific groups. Do not guess condition
// from brand/title, or treat an ambiguous printer/ink as new/genuine.
function tdt_legal_2027_condition_from_slugs($slugs, $name = '') {
    // A legacy marketing category may also contain drums/parts. Do not call
    // an explicitly identified spare part a cartridge or a new printer.
    $plain = function_exists('remove_accents') ? remove_accents($name) : $name;
    $plain = strtolower(trim($plain));
    if (array_intersect($slugs, ['linh-kien-hop-muc', 'linh-kien-may-in', 'vat-tu-photocopy'])
        || preg_match('/^(?:drum|cum drum|trong|cum trong|gat|chip|bao lua|rulo|linh kien)(?:[\s_-]|$)/i', $plain)) {
        return 'Liên hệ xác nhận';
    }
    $groups = [
        'Mực chính hãng' => ['muc-chinh-hang'],
        'Mực tương thích' => ['muc-thuong-hieu', 'muc-inkviet', 'muc-in-estar', 'muc-in-inkmax', 'muc-in-inkmax-muc-in-thuong-hieu', 'muc-jetmaster'],
        'Máy mới' => ['may-in', 'may-scan-moi'],
        'Đã qua sử dụng' => ['may-in-cu'],
    ];
    $matches = [];
    foreach ($groups as $label => $group) {
        if (array_intersect($slugs, $group)) {
            $matches[] = $label;
        }
    }
    return count($matches) === 1 ? $matches[0] : 'Liên hệ xác nhận';
}
function tdt_legal_2027_product_condition($product) {
    $terms = wp_get_post_terms($product->get_id(), 'product_cat');
    if (is_wp_error($terms)) {
        return 'Liên hệ xác nhận';
    }
    $slugs = [];
    foreach ($terms as $term) {
        $slugs[] = $term->slug;
        foreach (get_ancestors((int) $term->term_id, 'product_cat', 'taxonomy') as $ancestor) {
            $parent = get_term($ancestor, 'product_cat');
            if ($parent && !is_wp_error($parent)) {
                $slugs[] = $parent->slug;
            }
        }
    }
    return tdt_legal_2027_condition_from_slugs($slugs, (string) $product->get_name());
}
