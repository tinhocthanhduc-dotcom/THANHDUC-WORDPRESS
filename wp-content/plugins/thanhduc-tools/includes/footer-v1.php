<?php
/**
 * Step 5A: modern site footer for Thanh Duc.
 *
 * Keeps the legacy Flatsome footer data intact and replaces only presentation.
 */
if (!defined('ABSPATH')) {
    exit;
}

function thanhduc_tools_footer_v1_logo_url() {
    $logo_id = function_exists('flatsome_option') ? flatsome_option('site_logo') : '';

    if (is_numeric($logo_id)) {
        $src = wp_get_attachment_image_src((int) $logo_id, 'large');
        if ($src && !empty($src[0])) {
            return $src[0];
        }
    }

    if (is_string($logo_id) && filter_var($logo_id, FILTER_VALIDATE_URL)) {
        return $logo_id;
    }

    $custom_logo_id = (int) get_theme_mod('custom_logo');
    if ($custom_logo_id) {
        $src = wp_get_attachment_image_src($custom_logo_id, 'large');
        if ($src && !empty($src[0])) {
            return $src[0];
        }
    }

    return '';
}

function thanhduc_tools_footer_v1_icon($name) {
    $icons = [
        'pin' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s7-6.1 7-13a7 7 0 1 0-14 0c0 6.9 7 13 7 13Z"/><circle cx="12" cy="9" r="2.5"/></svg>',
        'doc' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>',
        'phone' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.2 3.5 4.7 5.1c-.8.5-1.1 1.5-.8 2.4 2 5.8 6.8 10.6 12.6 12.6.9.3 1.9 0 2.4-.8l1.6-2.5c.4-.7.3-1.6-.4-2.1l-3-2.2c-.6-.4-1.4-.4-1.9.1l-1.5 1.5a14 14 0 0 1-3.8-3.8l1.5-1.5c.5-.5.5-1.3.1-1.9l-2.2-3c-.5-.7-1.4-.8-2.1-.4Z"/></svg>',
        'mail' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>',
        'arrow' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>',
        'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h3V4h-3c-3 0-5 2-5 5v2H6v4h3v6h4v-6h3l1-4h-4V9c0-.7.3-1 1-1Z"/></svg>',
        'zalo' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="4" width="19" height="16" rx="4"/><path d="M6 9h4l-4 6h4M12 15V9h3c2 0 3 1 3 3s-1 3-3 3h-3Z"/></svg>',
        'external' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/><path d="M19 13v6H5V5h6"/></svg>',
    ];

    return isset($icons[$name]) ? $icons[$name] : '';
}

add_action('wp_enqueue_scripts', function () {
    $css_path = THANHDUC_TOOLS_DIR . 'assets/css/footer-v1.css';

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-footer-v1',
            THANHDUC_TOOLS_URL . 'assets/css/footer-v1.css',
            [],
            (string) filemtime($css_path)
        );
    }
}, 70);

function thanhduc_tools_render_footer_v1() {
    static $rendered = false;
    if ($rendered) {
        return;
    }
    $rendered = true;

    $logo_url = thanhduc_tools_footer_v1_logo_url();
    $year = wp_date('Y');

    $company_name = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('name', 'CÔNG TY TNHH TM - DV TIN HỌC THÀNH ĐỨC') : 'CÔNG TY TNHH TM - DV TIN HỌC THÀNH ĐỨC';
    $tax_id = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('tax_id', '0313015734') : '0313015734';
    $address_line1 = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('address_line1', '58 Đường Mã Lò') : '58 Đường Mã Lò';
    $ward = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('ward', 'P. Bình Trị Đông') : 'P. Bình Trị Đông';
    $city = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('city', 'TP. Hồ Chí Minh') : 'TP. Hồ Chí Minh';
    $address = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('address', '58 Đường Mã Lò, P. Bình Trị Đông, TP. Hồ Chí Minh') : '58 Đường Mã Lò, P. Bình Trị Đông, TP. Hồ Chí Minh';
    $phone_display = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('phone_display', '0888 304 668') : '0888 304 668';
    $phone_digits = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('phone_digits', '0888304668') : '0888304668';
    $email = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('email', 'info@thanhduc.vn') : 'info@thanhduc.vn';
    $zalo_url = function_exists('tdt_v1747_company') ? (string) tdt_v1747_company('zalo_url', 'https://zalo.me/0888304668') : 'https://zalo.me/0888304668';

    $products = [
        ['Mực in', home_url('/muc-in/')],
        ['Máy in', home_url('/may-in/')],
        ['Máy in cũ', home_url('/may-in-cu/')],
        ['Máy scan', home_url('/may-scan-tai-lieu/')],
    ];

    $services = [
        ['Nạp mực tận nơi', home_url('/nap-muc-may-in/')],
        ['Sửa máy in', home_url('/dich-vu/dich-vu-may-in/')],
        ['Bảo trì máy in', home_url('/dich-vu/')],
        ['Hỗ trợ kỹ thuật', 'tel:' . $phone_digits],
    ];

    $map_query = rawurlencode($address);
    $map_embed = 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d2692.7232226904753!2d106.60502053209035!3d10.759792588606066!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752c37d7000629%3A0xa47909b4fd53373b!2zTeG7sWMgaW4gVGjDoG5oIMSQ4bupYyAtIFPhu61hIGNo4buvYSwgbuG6oXAgbeG7sWMgbcOheSBpbg!5e0!3m2!1svi!2s!4v1789377097942!5m2!1svi!2s';
    $map_link  = 'https://www.google.com/maps/search/?api=1&query=' . $map_query;
    ?>
    <section class="tdt-site-footer" aria-label="Thông tin Thành Đức">
        <div class="tdt-site-footer__inner">
            <div class="tdt-site-footer__top">
                <div class="tdt-site-footer__brand">
                    <a class="tdt-site-footer__logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Thành Đức - Trang chủ">
                        <?php if ($logo_url) : ?>
                            <img src="<?php echo esc_url($logo_url); ?>" alt="Thành Đức" loading="lazy">
                        <?php else : ?>
                            <strong>THÀNH ĐỨC</strong>
                        <?php endif; ?>
                    </a>
                    <h2><?php echo esc_html($company_name); ?></h2>
                    <ul class="tdt-site-footer__info">
                        <li><span class="tdt-site-footer__info-icon"><?php echo thanhduc_tools_footer_v1_icon('pin'); ?></span><span><?php echo esc_html($address_line1 . ', ' . $ward); ?>,<br><?php echo esc_html($city); ?></span></li>
                        <li><span class="tdt-site-footer__info-icon"><?php echo thanhduc_tools_footer_v1_icon('doc'); ?></span><span>MST: <?php echo esc_html($tax_id); ?><br>Đăng ký lần đầu 17/11/2014; thay đổi lần 3 ngày 15/12/2025 tại Phòng Đăng ký kinh doanh – Sở Tài chính TP. Hồ Chí Minh.</span></li>
                        <li><span class="tdt-site-footer__info-icon"><?php echo thanhduc_tools_footer_v1_icon('doc'); ?></span><span>Người đại diện theo pháp luật: Ông Bùi Minh Tuấn – Giám đốc.</span></li>
                        <li><span class="tdt-site-footer__info-icon"><?php echo thanhduc_tools_footer_v1_icon('phone'); ?></span><span>Điện thoại: <a href="tel:02862661869">028 6266 1869</a><br>Hotline/Zalo: <a href="tel:<?php echo esc_attr($phone_digits); ?>"><?php echo esc_html($phone_display); ?></a></span></li>
                        <li><span class="tdt-site-footer__info-icon"><?php echo thanhduc_tools_footer_v1_icon('mail'); ?></span><span>Email: <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></span></li>
                    </ul>
                    <a class="tdt-site-footer__bct-badge" href="https://online.gov.vn/nen-tang/88eded1f-f250-4130-a6e3-7ef4db65d071" target="_blank" rel="noopener noreferrer" title="Đã xác nhận với Bộ Công Thương" style="display:inline-flex;align-items:center;max-width:100%;margin-top:14px;padding:5px 8px;background:#fff;border-radius:6px;">
                        <img src="https://fileserver.online.gov.vn/uploads/Resources/iconxacnhan/DaThongBao.png" alt="Đã thông báo Bộ Công Thương" style="display:block;height:44px;width:auto;max-width:100%;object-fit:contain;" loading="lazy">
                    </a>
                    <div class="tdt-site-footer__slogan">Đồng hành cùng hiệu suất của bạn!</div>
                </div>

                <nav class="tdt-site-footer__column" aria-label="Sản phẩm">
                    <h3>Sản phẩm</h3>
                    <ul>
                        <?php foreach ($products as $item) : ?>
                            <li><a href="<?php echo esc_url($item[1]); ?>"><span><?php echo esc_html($item[0]); ?></span><?php echo thanhduc_tools_footer_v1_icon('arrow'); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <nav class="tdt-site-footer__column" aria-label="Dịch vụ">
                    <h3>Dịch vụ</h3>
                    <ul>
                        <?php foreach ($services as $item) : ?>
                            <li><a href="<?php echo esc_url($item[1]); ?>"><span><?php echo esc_html($item[0]); ?></span><?php echo thanhduc_tools_footer_v1_icon('arrow'); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="tdt-site-footer__contact">
                    <h3>Liên hệ nhanh</h3>
                    <a class="tdt-site-footer__call" href="tel:<?php echo esc_attr($phone_digits); ?>">
                        <span class="tdt-site-footer__contact-icon"><?php echo thanhduc_tools_footer_v1_icon('phone'); ?></span>
                        <span><small>Gọi ngay</small><strong><?php echo esc_html($phone_display); ?></strong></span>
                        <?php echo thanhduc_tools_footer_v1_icon('arrow'); ?>
                    </a>
                    <a class="tdt-site-footer__zalo" href="<?php echo esc_url($zalo_url); ?>" target="_blank" rel="noopener">
                        <span class="tdt-site-footer__contact-icon"><?php echo thanhduc_tools_footer_v1_icon('zalo'); ?></span>
                        <strong>Zalo tư vấn</strong>
                        <?php echo thanhduc_tools_footer_v1_icon('arrow'); ?>
                    </a>
                    <div class="tdt-site-footer__service-area">
                        <span class="tdt-site-footer__info-icon"><?php echo thanhduc_tools_footer_v1_icon('pin'); ?></span>
                        <span><strong>Phục vụ TP.HCM</strong><small>Hỗ trợ nhanh chóng · Tận nơi · Chuyên nghiệp</small></span>
                    </div>
                </div>
            </div>

            <div class="tdt-site-footer__lower">
                <div class="tdt-site-footer__map-card">
                    <div class="tdt-site-footer__map">
                        <iframe src="<?php echo esc_url($map_embed); ?>" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" title="Bản đồ Thành Đức"></iframe>
                    </div>
                    <div class="tdt-site-footer__map-copy">
                        <h3>Địa chỉ cửa hàng</h3>
                        <p><?php echo esc_html($address_line1); ?>,<br><?php echo esc_html($ward . ', ' . $city); ?></p>
                        <a href="<?php echo esc_url($map_link); ?>" target="_blank" rel="noopener">Xem đường đi <?php echo thanhduc_tools_footer_v1_icon('external'); ?></a>
                    </div>
                </div>

                <div class="tdt-site-footer__social-card">
                    <h3>Kết nối với Thành Đức</h3>
                    <p>Cập nhật tin tức, khuyến mãi và hỗ trợ nhanh chóng</p>
                    <div class="tdt-site-footer__social-grid">
                        <a href="https://www.facebook.com/tinhocthanhduc" target="_blank" rel="noopener">
                            <span class="tdt-site-footer__social-icon tdt-site-footer__social-icon--fb"><?php echo thanhduc_tools_footer_v1_icon('facebook'); ?></span>
                            <span><strong>Facebook Thành Đức</strong><small>Theo dõi để cập nhật ưu đãi</small></span>
                        </a>
                        <a href="<?php echo esc_url($zalo_url); ?>" target="_blank" rel="noopener">
                            <span class="tdt-site-footer__social-icon tdt-site-footer__social-icon--zalo"><?php echo thanhduc_tools_footer_v1_icon('zalo'); ?></span>
                            <span><strong>Zalo OA / Tư vấn</strong><small>Nhắn tin nhanh</small></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="tdt-site-footer__bottom">
            <div class="tdt-site-footer__bottom-inner">
                <span>© <?php echo esc_html($year); ?> Thành Đức. All rights reserved.</span>
                <nav aria-label="Liên kết chân trang">
                    <a href="<?php echo esc_url(home_url('/chinh-sach-ban-hang/')); ?>">Chính sách bán hàng</a>
                    <?php foreach ((function_exists('tdt_legal_2027_links') ? tdt_legal_2027_links() : []) as $slug => $label) : ?>
                        <a href="<?php echo esc_url(home_url('/' . $slug . '/')); ?>"><?php echo esc_html($label); ?></a>
                    <?php endforeach; ?>
                    <a href="<?php echo esc_url(home_url('/sitemap_index.xml')); ?>">Sitemap</a>
                </nav>
            </div>
        </div>
    </section>
    <?php
}
add_action('flatsome_before_footer', 'thanhduc_tools_render_footer_v1', 5);
