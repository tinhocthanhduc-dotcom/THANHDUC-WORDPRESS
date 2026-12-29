<?php
/**
 * v1.7.5.0 - Policy integrity.
 *
 * Scope is intentionally conservative:
 * - normalize only outdated company-address variants on policy content;
 * - normalize old http://thanhduc.vn references to HTTPS;
 * - append one canonical contact panel using the shared company profile;
 * - keep business terms, warranty conditions and bank-account details untouched.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1750_is_policy_post')) {
    function tdt_v1750_is_policy_post($post = null) {
        if (is_admin() || !function_exists('is_singular') || !is_singular()) {
            return false;
        }

        $post = get_post($post ?: get_queried_object_id());
        if (!$post || empty($post->post_name)) {
            return false;
        }

        $slug = (string) $post->post_name;
        if (function_exists('tdt_legal_2027_links') && array_key_exists($slug, tdt_legal_2027_links())) {
            return false; // Preserve the new official policy wording verbatim.
        }
        if (
            strpos($slug, 'chinh-sach-') === 0 ||
            strpos($slug, 'dieu-khoan-bao-hanh-') === 0 ||
            $slug === 'hinh-thuc-thanh-toan'
        ) {
            return true;
        }

        return function_exists('has_category') && has_category('chinh-sach-ban-hang', $post);
    }
}

if (!function_exists('tdt_v1750_normalize_policy_content')) {
    function tdt_v1750_normalize_policy_content($content) {
        $content = (string) $content;
        if ($content === '') {
            return $content;
        }

        // Remove the obsolete district/ward suffix only in known address forms.
        $content = str_ireplace(
            [
                'Bình Trị Đông A, Quận Bình Tân',
                'Bình Trị Đông A, Q. Bình Tân',
                'Bình Trị Đông A, Q.Bình Tân',
                'Bình Trị Đông A,Q.Bình Tân',
            ],
            'Bình Trị Đông',
            $content
        );

        // Normalize full legacy address variants to the canonical company address.
        $patterns = [
            '/Số\s*58\s*Đường\s*Mã\s*Lò,\s*(?:&nbsp;|\x{00A0}|\s)*(?:Phường|P\.)\s*Bình\s*Trị\s*Đông(?:\s*A)?,?\s*(?:(?:Quận|Q\.)\s*Bình\s*Tân,?\s*)?(?:Thành\s*phố|TP\.?)\s*Hồ\s*Chí\s*Minh/iu',
            '/58\s*(?:Đường\s*)?Mã\s*Lò,\s*(?:Phường|P\.)\s*Bình\s*Trị\s*Đông(?:\s*A)?,?\s*(?:(?:Quận|Q\.)\s*Bình\s*Tân,?\s*)?TP\.?\s*HCM/iu',
            '/58\s*Mã\s*Lò,\s*(?:Phường|P\.)\s*Bình\s*Trị\s*Đông(?:\s*A)?,?\s*(?:(?:Quận|Q\.)\s*Bình\s*Tân,?\s*)?TP\.?\s*HCM/iu',
        ];

        foreach ($patterns as $pattern) {
            $content = preg_replace(
                $pattern,
                '58 Đường Mã Lò, P. Bình Trị Đông, TP. Hồ Chí Minh',
                $content
            );
        }

        $content = str_ireplace('http://thanhduc.vn/', 'https://thanhduc.vn/', $content);
        return $content;
    }
}

if (!function_exists('tdt_v1750_policy_contact_panel')) {
    function tdt_v1750_policy_contact_panel() {
        $name = function_exists('tdt_v1747_company') ? tdt_v1747_company('name', 'CÔNG TY TNHH TM - DV TIN HỌC THÀNH ĐỨC') : 'CÔNG TY TNHH TM - DV TIN HỌC THÀNH ĐỨC';
        $address = function_exists('tdt_v1747_company') ? tdt_v1747_company('address', '58 Đường Mã Lò, P. Bình Trị Đông, TP. Hồ Chí Minh') : '58 Đường Mã Lò, P. Bình Trị Đông, TP. Hồ Chí Minh';
        $tax_id = function_exists('tdt_v1747_company') ? tdt_v1747_company('tax_id', '0313015734') : '0313015734';
        $sales = function_exists('tdt_v1747_company') ? tdt_v1747_company('phone_display', '0888 304 668') : '0888 304 668';
        $sales_digits = function_exists('tdt_v1747_company') ? tdt_v1747_company('phone_digits', '0888304668') : '0888304668';
        $tech = function_exists('tdt_v1747_company') ? tdt_v1747_company('tech_phone_display', '0888 799 559') : '0888 799 559';
        $tech_digits = function_exists('tdt_v1747_company') ? tdt_v1747_company('tech_phone_digits', '0888799559') : '0888799559';
        $email = function_exists('tdt_v1747_company') ? tdt_v1747_company('email', 'info@thanhduc.vn') : 'info@thanhduc.vn';

        return '<aside class="tdt-policy-contact-v1750" aria-label="Thông tin liên hệ Thành Đức hiện hành">'
            . '<div class="tdt-policy-contact-v1750__title">Thông tin liên hệ hiện hành</div>'
            . '<strong>' . esc_html($name) . '</strong>'
            . '<div class="tdt-policy-contact-v1750__grid">'
            . '<span><b>Địa chỉ:</b> ' . esc_html($address) . '</span>'
            . '<span><b>MST:</b> ' . esc_html($tax_id) . '</span>'
            . '<span><b>Hotline bán hàng:</b> <a href="tel:' . esc_attr($sales_digits) . '">' . esc_html($sales) . '</a></span>'
            . '<span><b>Hỗ trợ kỹ thuật:</b> <a href="tel:' . esc_attr($tech_digits) . '">' . esc_html($tech) . '</a></span>'
            . '<span><b>Email:</b> <a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a></span>'
            . '</div>'
            . '</aside>';
    }
}

add_filter('the_content', function ($content) {
    if (!tdt_v1750_is_policy_post() || is_feed()) {
        return $content;
    }

    $content = tdt_v1750_normalize_policy_content($content);
    if (strpos($content, 'tdt-policy-contact-v1750') === false) {
        $content .= tdt_v1750_policy_contact_panel();
    }

    return $content;
}, 120);

/**
 * Some legacy text can also be copied into schema/meta markup after the_content.
 * Repair those same address strings at the final HTML boundary, policy pages only.
 */
add_action('template_redirect', function () {
    if (!tdt_v1750_is_policy_post() || is_feed()) {
        return;
    }

    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }

    ob_start('tdt_v1750_normalize_policy_content');
}, PHP_INT_MIN + 10);

add_filter('body_class', function ($classes) {
    if (tdt_v1750_is_policy_post()) {
        $classes[] = 'tdt-policy-integrity-v1750';
    }
    return array_values(array_unique($classes));
}, 96);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_v1750_is_policy_post()) {
        return;
    }

    $rel = 'assets/css/policy-integrity-v1750.css';
    $path = THANHDUC_TOOLS_DIR . $rel;
    if (is_file($path)) {
        wp_enqueue_style(
            'thanhduc-policy-integrity-v1750',
            THANHDUC_TOOLS_URL . $rel,
            [],
            (string) filemtime($path)
        );
    }
}, 260);
