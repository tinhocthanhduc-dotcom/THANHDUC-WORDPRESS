<?php
/**
 * Growth OS: trang chiến dịch (landing page) cho thanhduc.vn.
 *
 * - Một Trang (page) WordPress trở thành trang chiến dịch khi có meta _tdt_lp (JSON) với mã chiến dịch hợp lệ
 *   (C-2611-136X, do app Dịch vụ SEO cấp). Nhập tay ở hộp "Trang chiến dịch" khi sửa trang, hoặc app ghi qua REST.
 * - Trang hiện: tiêu đề, lợi ích, sản phẩm (kèm giá bán trên web nếu có, từ 1.8.6.5), "Thợ có mặt trong ngày", phần nội dung của trang, hỏi đáp,
 *   4 nút Gọi / Zalo / Yêu cầu báo giá (form có sẵn) / Đặt hàng (sang trang sản phẩm).
 * - Gắn mã chiến dịch: thẻ <meta name="tdt-campaign">; conversion-tracking.js ghi cookie tdt_utm khi khách vào thẳng
 *   trang và gửi mã kèm 4 sự kiện GA4. Báo giá gửi từ trang này luôn mang mã chiến dịch.
 * - Mặc định noindex + ngoài sitemap (trang ngắn hạn, dễ trùng trang sản phẩm). Tick "Cho Google lập chỉ mục" để bật.
 * - Chặn chữ không được lên web: hứa số phút/giờ, "rẻ nhất/tốt nhất/số 1". Dòng vi phạm bị bỏ khi lưu.
 */
if (!defined('ABSPATH')) { exit; }

const TDT_LP_META = '_tdt_lp';
const TDT_LP_CODE_RE = '/^C-\d{4}-[A-Z0-9]{2,12}$/';
const TDT_LP_REF_RE = '/^[A-Z0-9]{3,12}$/';

function tdt_lp_cut($text, $max) {
    $text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $text)));
    return function_exists('mb_substr') ? mb_substr($text, 0, $max, 'UTF-8') : substr($text, 0, $max);
}

/** Giá bán sản phẩm dạng "1.250.000 đ", '' nếu sản phẩm chưa có giá. */
function tdt_lp_price($p) {
    $v = method_exists($p, 'get_price') ? (string) $p->get_price() : '';
    return (is_numeric($v) && (float) $v > 0) ? number_format((float) $v, 0, ',', '.') . ' đ' : '';
}

/** Lý do chữ này không được lên web, '' nếu được. */
function tdt_lp_blocked($text) {
    $t = (string) $text;
    // Giá tiền được ghi từ 11/12/2026 (anh Tuấn bỏ quy tắc giấu giá); app Dịch vụ SEO chỉ cho giá bán thật.
    if (preg_match('/\d+\s*(?:-\s*\d+\s*)?phút/iu', $t)) { return 'hứa số phút'; }
    if (preg_match('/(?:trong|sau|chỉ)\s*(?:vòng\s*)?\d+\s*(?:giờ|tiếng|h)(?![\p{L}\d])/iu', $t)) { return 'hứa số giờ'; }
    if (preg_match('/rẻ nhất|tốt nhất|số\s*1\b|số một|hàng đầu|duy nhất/iu', $t)) { return 'so sánh tuyệt đối'; }
    return '';
}

/**
 * Chuẩn hóa dữ liệu trang chiến dịch. Trả [dữ liệu|null, danh sách cảnh báo].
 * Dữ liệu null khi thiếu mã chiến dịch hợp lệ (trang trở lại trang thường).
 */
function tdt_lp_clean($raw) {
    $warn = [];
    if (!is_array($raw)) { return [null, $warn]; }
    $code = strtoupper(trim((string) ($raw['ma'] ?? '')));
    if (!preg_match(TDT_LP_CODE_RE, $code)) {
        if ($code !== '') { $warn[] = 'Mã chiến dịch "' . tdt_lp_cut($code, 30) . '" chưa đúng dạng C-2611-136X.'; }
        return [null, $warn];
    }
    $keep = function ($label, $text, $max) use (&$warn) {
        $text = tdt_lp_cut($text, $max);
        if ($text === '') { return ''; }
        $why = tdt_lp_blocked($text);
        if ($why !== '') { $warn[] = $label . ' bị bỏ vì ' . $why . ': "' . tdt_lp_cut($text, 60) . '"'; return ''; }
        return $text;
    };
    $ref = strtoupper(trim((string) ($raw['ref'] ?? '')));
    if ($ref !== '' && !preg_match(TDT_LP_REF_RE, $ref)) { $warn[] = 'Mã giới thiệu chỉ gồm 3–12 chữ in hoa/số, đã bỏ.'; $ref = ''; }
    $out = [
        'ma' => $code,
        'ref' => $ref,
        'tieu_de' => $keep('Tiêu đề', $raw['tieu_de'] ?? '', 120),
        'mo_ta' => $keep('Câu giới thiệu', $raw['mo_ta'] ?? '', 300),
        'loi_ich' => [],
        'san_pham' => [],
        'hoi_dap' => [],
        'ket_thuc' => '',
        'index' => !empty($raw['index']),
    ];
    foreach (array_slice((array) ($raw['loi_ich'] ?? []), 0, 6) as $line) {
        $line = $keep('Lợi ích', is_scalar($line) ? $line : '', 140);
        if ($line !== '') { $out['loi_ich'][] = $line; }
    }
    foreach (array_slice((array) ($raw['san_pham'] ?? []), 0, 8) as $p) {
        $p = strtoupper(trim(is_scalar($p) ? (string) $p : ''));
        if (preg_match('/^[A-Z0-9._-]{1,40}$/', $p)) { $out['san_pham'][] = $p; }
    }
    $out['san_pham'] = array_values(array_unique($out['san_pham']));
    foreach (array_slice((array) ($raw['hoi_dap'] ?? []), 0, 8) as $qa) {
        if (!is_array($qa)) { continue; }
        $q = $keep('Câu hỏi', $qa['hoi'] ?? '', 160);
        $a = $keep('Câu trả lời', $qa['dap'] ?? '', 600);
        if ($q !== '' && $a !== '') { $out['hoi_dap'][] = ['hoi' => $q, 'dap' => $a]; }
    }
    $end = trim((string) ($raw['ket_thuc'] ?? ''));
    if ($end !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', $end);
        if ($d && $d->format('Y-m-d') === $end) { $out['ket_thuc'] = $end; } else { $warn[] = 'Ngày kết thúc chưa đúng, đã bỏ.'; }
    }
    return [$out, $warn];
}

function tdt_lp_encode($data) {
    return $data ? wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
}

function tdt_lp_get($post_id) {
    $raw = get_post_meta((int) $post_id, TDT_LP_META, true);
    if (!is_string($raw) || $raw === '') { return null; }
    [$data] = tdt_lp_clean(json_decode($raw, true));
    return $data;
}

/** Dữ liệu trang chiến dịch đang xem (ngoài trang quản trị), null nếu không phải. */
function tdt_lp_current() {
    static $cache = [];
    if (is_admin() || is_feed() || !is_page()) { return null; }
    $id = (int) get_queried_object_id();
    if (!$id || post_password_required($id)) { return null; }
    if (!array_key_exists($id, $cache)) { $cache[$id] = tdt_lp_get($id); }
    return $cache[$id];
}

function tdt_lp_ended($data, $today = null) {
    if (empty($data['ket_thuc'])) { return false; }
    $today = $today ?: wp_date('Y-m-d');
    return $data['ket_thuc'] < $today;
}

add_action('init', function () {
    register_post_meta('page', TDT_LP_META, [
        'single' => true, 'type' => 'string', 'default' => '',
        'show_in_rest' => true,
        'auth_callback' => function ($allowed, $key, $post_id) { return current_user_can('edit_post', (int) $post_id); },
        'sanitize_callback' => function ($value) {
            $value = is_string($value) ? $value : '';
            [$data] = tdt_lp_clean(json_decode($value, true)); // giá trị đã bỏ dấu \ trước khi tới đây
            return tdt_lp_encode($data);
        },
    ]);
});

/* ---------- Hiển thị ---------- */

function tdt_lp_products($tokens) {
    if (!function_exists('wc_get_product')) { return []; }
    $out = [];
    foreach ((array) $tokens as $t) {
        $id = ctype_digit((string) $t) ? (int) $t : (function_exists('wc_get_product_id_by_sku') ? (int) wc_get_product_id_by_sku($t) : 0);
        $product = $id ? wc_get_product($id) : null;
        if (!$product || $product->get_status() !== 'publish' || ($product->get_catalog_visibility() === 'hidden')) { continue; }
        $out[$product->get_id()] = $product;
    }
    return array_values($out);
}

function tdt_lp_icon($name) {
    $paths = [
        'goi' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'zalo' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'bao_gia' => '<path d="M8 3h8l4 4v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h3Z"/><path d="M15 3v5h5M8 12h8M8 16h5"/>',
        'dat_hang' => '<path d="M3 4h2l2.4 11h10.2L20 8H6.2"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
        'ok' => '<path d="m5 12 5 5 9-10"/>',
        'giao' => '<path d="M3 6h11v9H3zM14 9h4l3 3v3h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
        'khien' => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'sua' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
        'hoa_don' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6M9 16h3"/>',
        'sao' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

/** Icon hợp với một dòng lợi ích (đoán theo chữ), không khớp thì theo thứ tự. */
function tdt_lp_benefit_icon($text, $i) {
    $t = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    $rules = ['giao' => '/giao|tận nơi|có mặt/u', 'hoa_don' => '/hóa đơn|vat|chứng từ/u', 'sua' => '/thay|sửa|lắp|kiểm tra|bảo trì/u',
        'khien' => '/đúng mã|chính hãng|bảo hành|chuẩn|tương thích/u'];
    foreach ($rules as $icon => $re) { if (preg_match($re, $t)) { return $icon; } }
    $order = ['giao', 'khien', 'sua', 'hoa_don', 'sao', 'ok'];
    return $order[$i % count($order)];
}

/** Tách dòng lợi ích thành [ý chính, phần giải thích] ở dấu phẩy / gạch / hai chấm đầu tiên. */
function tdt_lp_benefit_split($text) {
    $parts = preg_split('/\s*(?:,|:|\s[–-]\s)\s*/u', $text, 2);
    if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '' && (function_exists('mb_strlen') ? mb_strlen($parts[0], 'UTF-8') : strlen($parts[0])) <= 40) {
        $rest = $parts[1];
        $rest = (function_exists('mb_strtoupper') ? mb_strtoupper(mb_substr($rest, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($rest, 1, null, 'UTF-8') : ucfirst($rest));
        return [$parts[0], $rest];
    }
    return [$text, ''];
}

/** Tiêu đề: cho phép xuống dòng sau dấu "/" (tên nhiều mã máy L1310/L1350/...). */
function tdt_lp_title_html($title) {
    return str_replace('/', '/<wbr>', esc_html($title));
}

function tdt_lp_buttons($has_products, $where) {
    $phone = function_exists('tdt_v1747_company') ? tdt_v1747_company('phone_digits', '0888304668') : '0888304668';
    $phone_show = function_exists('tdt_v1747_company') ? tdt_v1747_company('phone_display', '0888 304 668') : '0888 304 668';
    $zalo = function_exists('tdt_v1747_company') ? tdt_v1747_company('zalo_url', 'https://zalo.me/0888304668') : 'https://zalo.me/0888304668';
    $h = '<div class="tdt-lp-cta tdt-lp-cta--' . esc_attr($where) . '">';
    $h .= '<a class="tdt-lp-btn tdt-lp-btn--goi" href="tel:' . esc_attr($phone) . '">' . tdt_lp_icon('goi') . '<span>' . ($where === 'bar' ? 'Gọi ngay' : 'Gọi ' . esc_html($phone_show)) . '</span></a>';
    $h .= '<a class="tdt-lp-btn tdt-lp-btn--zalo" href="' . esc_url($zalo) . '" target="_blank" rel="noopener">' . tdt_lp_icon('zalo') . '<span>' . ($where === 'bar' ? 'Zalo' : 'Nhắn Zalo') . '</span></a>';
    $h .= '<button type="button" class="tdt-lp-btn tdt-lp-btn--bao-gia" data-tdt-quote-open aria-haspopup="dialog" aria-controls="tdt-quote-dialog">' . tdt_lp_icon('bao_gia') . '<span>' . ($where === 'bar' ? 'Báo giá' : 'Yêu cầu báo giá') . '</span></button>';
    if ($has_products) {
        $h .= '<a class="tdt-lp-btn tdt-lp-btn--dat-hang" href="#tdt-lp-san-pham">' . tdt_lp_icon('dat_hang') . '<span>Đặt hàng</span></a>';
    }
    return $h . '</div>';
}

function tdt_lp_render($post, $data, $content, $products = null) {
    $products = $products === null ? tdt_lp_products($data['san_pham']) : $products;
    $title = $data['tieu_de'] !== '' ? $data['tieu_de'] : get_the_title($post);
    $zalo = function_exists('tdt_v1747_company') ? tdt_v1747_company('zalo_url', 'https://zalo.me/0888304668') : 'https://zalo.me/0888304668';
    $lead = $products ? $products[0] : null;
    $h = '<div class="tdt-lp" data-tdt-campaign="' . esc_attr($data['ma']) . '">';

    $h .= '<section class="tdt-lp-hero' . ($lead ? ' tdt-lp-hero--media' : '') . '"><div class="tdt-lp-hero__text">';
    $h .= '<p class="tdt-lp-eyebrow"><span>Chương trình</span> Thành Đức · TP.HCM</p>';
    $h .= '<h1 class="tdt-lp-title">' . tdt_lp_title_html($title) . '</h1>';
    if ($data['mo_ta'] !== '') { $h .= '<p class="tdt-lp-lead">' . esc_html($data['mo_ta']) . '</p>'; }
    if (tdt_lp_ended($data)) {
        $h .= '<p class="tdt-lp-ended" role="note">Chương trình này đã kết thúc. Bạn vẫn có thể gọi hoặc nhắn Zalo để được tư vấn.</p>';
    }
    $h .= '<ul class="tdt-lp-badges"><li>Thợ có mặt trong ngày</li><li>Cửa hàng tại Bình Tân, TP.HCM</li><li>Báo giá rõ ràng trước khi làm</li></ul>';
    $h .= tdt_lp_buttons(false, 'hero'); // Đặt hàng nằm ở thẻ sản phẩm ngay bên dưới
    if ($data['ref'] !== '') {
        $h .= '<p class="tdt-lp-ref">Khi gọi hoặc nhắn, bạn đọc mã <strong>' . esc_html($data['ref']) . '</strong> để được hỗ trợ theo chương trình.</p>';
    }
    $h .= '</div>';
    if ($lead) {
        $h .= '<a class="tdt-lp-hero__media" href="' . esc_url(get_permalink($lead->get_id())) . '">'
            . $lead->get_image('woocommerce_single', ['loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 720px) 200px, 420px']);
        if ($lead->get_sku()) { $h .= '<span class="tdt-lp-hero__tag">Mã ' . esc_html($lead->get_sku()) . '</span>'; }
        $h .= '</a>';
    }
    $h .= '</section>';

    if ($data['loi_ich']) {
        $h .= '<section class="tdt-lp-benefits" aria-label="Lợi ích"><ul>';
        foreach ($data['loi_ich'] as $i => $b) {
            [$main, $rest] = tdt_lp_benefit_split($b);
            $h .= '<li><span class="tdt-lp-ic">' . tdt_lp_icon(tdt_lp_benefit_icon($b, $i)) . '</span><p><b>' . esc_html($main) . '</b>'
                . ($rest !== '' ? esc_html($rest) : '') . '</p></li>';
        }
        $h .= '</ul></section>';
    }

    if ($products) {
        $one = count($products) === 1;
        $note = 'Mua số lượng nhiều, gọi hoặc nhắn Zalo để được báo giá riêng.';
        $h .= '<section class="tdt-lp-section tdt-lp-products" id="tdt-lp-san-pham"><h2>Sản phẩm trong chương trình</h2><div class="tdt-lp-grid' . ($one ? ' tdt-lp-grid--one' : '') . '">';
        foreach ($products as $p) {
            $link = get_permalink($p->get_id());
            $h .= '<article class="tdt-lp-card"><a class="tdt-lp-card__img" href="' . esc_url($link) . '">'
                . $p->get_image('woocommerce_single', ['loading' => 'lazy', 'sizes' => '(max-width: 720px) 50vw, 300px']) . '</a><div class="tdt-lp-card__body">';
            $h .= '<h3><a href="' . esc_url($link) . '">' . esc_html(wp_strip_all_tags($p->get_name())) . '</a></h3>';
            if ($p->get_sku()) { $h .= '<p class="tdt-lp-sku">Mã: ' . esc_html($p->get_sku()) . '</p>'; }
            $price = tdt_lp_price($p);
            if ($price !== '') { $h .= '<p class="tdt-lp-price">Giá: <b>' . esc_html($price) . '</b></p>'; }
            if ($one) { $h .= '<p class="tdt-lp-card__note">' . $note . '</p>'; }
            $h .= '<div class="tdt-lp-card__btns"><a class="tdt-lp-card__btn" href="' . esc_url($link) . '">Xem chi tiết và đặt hàng</a>';
            if ($one) { $h .= '<a class="tdt-lp-card__btn tdt-lp-card__btn--alt" href="' . esc_url($zalo) . '" target="_blank" rel="noopener">Hỏi giá qua Zalo</a>'; }
            $h .= '</div></div></article>';
        }
        $h .= '</div>' . ($one ? '' : '<p class="tdt-lp-note">' . $note . '</p>') . '</section>';
    }

    if (trim(wp_strip_all_tags($content)) !== '') {
        $h .= '<section class="tdt-lp-section tdt-lp-body">' . $content . '</section>';
    }

    $h .= '<section class="tdt-lp-section tdt-lp-steps"><h2>' . ($products ? 'Đặt hàng 3 bước' : 'Liên hệ 3 bước') . '</h2><ol>'
        . '<li><b>Gọi hoặc nhắn Zalo</b>Gửi tên máy in hoặc ảnh thông báo lỗi.</li>'
        . '<li><b>Xác nhận đúng nhu cầu</b>Thành Đức kiểm tra đúng mã máy và báo giá trước.</li>'
        . '<li><b>Giao và hỗ trợ tận nơi</b>Thợ có mặt trong ngày, kiểm tra máy in sau khi làm.</li></ol></section>';

    if ($data['hoi_dap']) {
        $h .= '<section class="tdt-lp-section tdt-lp-faq"><h2>Câu hỏi thường gặp</h2><div>';
        foreach ($data['hoi_dap'] as $i => $qa) {
            $h .= '<details' . ($i === 0 ? ' open' : '') . '><summary>' . esc_html($qa['hoi']) . '</summary><p>' . esc_html($qa['dap']) . '</p></details>';
        }
        $h .= '</div></section>';
    }

    $h .= '<section class="tdt-lp-final"><h2>Cần tư vấn ngay?</h2><p>Gọi, nhắn Zalo hoặc để lại yêu cầu, Thành Đức liên hệ lại sớm.</p>'
        . tdt_lp_buttons(!empty($products), 'final') . '</section>';
    $h .= '<nav class="tdt-lp-bar" aria-label="Liên hệ nhanh">' . tdt_lp_buttons(false, 'bar') . '</nav>';
    return $h . '</div>';
}

add_filter('body_class', function ($classes) {
    if (tdt_lp_current()) { $classes[] = 'tdt-lp-page'; }
    return $classes;
}, 98);

add_action('wp_head', function () {
    $data = tdt_lp_current();
    if ($data) { echo '<meta name="tdt-campaign" content="' . esc_attr(strtolower($data['ma'])) . '">' . "\n"; }
}, 3);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_lp_current()) { return; }
    $rel = 'assets/css/campaign-landing.css';
    if (is_file(THANHDUC_TOOLS_DIR . $rel)) {
        wp_enqueue_style('tdt-campaign-landing', THANHDUC_TOOLS_URL . $rel, [], (string) filemtime(THANHDUC_TOOLS_DIR . $rel));
    }
}, 350);

add_filter('the_content', function ($content) {
    $data = tdt_lp_current();
    if (!$data || !is_main_query() || !in_the_loop() || get_the_ID() !== (int) get_queried_object_id()) { return $content; }
    static $done = false;
    if ($done) { return $content; }
    $done = true;
    return tdt_lp_render(get_post(), $data, $content);
}, 80);

/* ---------- Google: mặc định không lập chỉ mục ---------- */

function tdt_lp_noindex_request() {
    $data = tdt_lp_current();
    return $data && empty($data['index']);
}

add_filter('wpseo_robots', function ($robots) { return tdt_lp_noindex_request() ? 'noindex, follow' : $robots; }, 20);
add_filter('wp_robots', function ($robots) {
    if (tdt_lp_noindex_request()) { unset($robots['index']); $robots['noindex'] = true; $robots['follow'] = true; }
    return $robots;
}, 20);

function tdt_lp_noindex_ids() {
    $ids = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 200, 'fields' => 'ids',
        'meta_key' => TDT_LP_META, 'meta_compare' => '!=', 'meta_value' => '', 'no_found_rows' => true]);
    return array_values(array_filter(array_map('intval', $ids), function ($id) {
        $d = tdt_lp_get($id);
        return $d && empty($d['index']);
    }));
}
add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($ids) {
    return array_values(array_unique(array_merge((array) $ids, tdt_lp_noindex_ids())));
});
add_filter('wp_sitemaps_posts_query_args', function ($args, $post_type) {
    if ($post_type === 'page') { $args['post__not_in'] = array_merge((array) ($args['post__not_in'] ?? []), tdt_lp_noindex_ids()); }
    return $args;
}, 10, 2);

/* ---------- Ô tìm kiếm trên web: không hiện trang chiến dịch ---------- */

/** ID mọi trang chiến dịch đang đăng (có mã chiến dịch hợp lệ). */
function tdt_lp_all_ids() {
    static $ids = null;
    if ($ids !== null) { return $ids; }
    $found = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 200, 'fields' => 'ids',
        'meta_key' => TDT_LP_META, 'meta_compare' => '!=', 'meta_value' => '', 'no_found_rows' => true, 'suppress_filters' => true]);
    $ids = array_values(array_filter(array_map('intval', (array) $found), function ($id) { return (bool) tdt_lp_get($id); }));
    return $ids;
}

/** Câu tìm kiếm ngoài trang quản trị có thể trả về Trang (page): cả trang kết quả lẫn gợi ý tìm nhanh của Flatsome. */
function tdt_lp_search_may_include_pages($query) {
    if (!($query instanceof WP_Query) || (is_admin() && !wp_doing_ajax())) { return false; }
    if (trim((string) $query->get('s')) === '') { return false; }
    $type = $query->get('post_type');
    if ($type === '' || $type === null || $type === 'any' || $type === []) { return true; }
    return in_array('page', (array) $type, true);
}

add_action('pre_get_posts', function ($query) {
    if (!tdt_lp_search_may_include_pages($query)) { return; }
    $ids = tdt_lp_all_ids();
    if ($ids) { $query->set('post__not_in', array_values(array_unique(array_merge(array_map('intval', (array) $query->get('post__not_in')), $ids)))); }
}, 20);

/* ---------- Hộp nhập tay khi sửa trang ---------- */

add_action('add_meta_boxes_page', function () {
    add_meta_box('tdt-lp-box', 'Trang chiến dịch (landing page)', 'tdt_lp_admin_box', 'page', 'normal', 'high');
});

function tdt_lp_admin_box($post) {
    $d = tdt_lp_get($post->ID) ?: ['ma' => '', 'ref' => '', 'tieu_de' => '', 'mo_ta' => '', 'loi_ich' => [], 'san_pham' => [], 'hoi_dap' => [], 'ket_thuc' => '', 'index' => false];
    $qa = implode("\n", array_map(function ($r) { return $r['hoi'] . ' | ' . $r['dap']; }, $d['hoi_dap']));
    wp_nonce_field('tdt_lp_save', 'tdt_lp_nonce');
    $warn = get_transient('tdt_lp_warn_' . get_current_user_id());
    if ($warn) {
        delete_transient('tdt_lp_warn_' . get_current_user_id());
        echo '<div class="notice notice-warning inline"><p>' . implode('<br>', array_map('esc_html', (array) $warn)) . '</p></div>';
    }
    $f = function ($label, $html, $help = '') {
        echo '<p><label><strong>' . esc_html($label) . '</strong><br>' . $html . '</label>' . ($help ? '<br><span class="description">' . esc_html($help) . '</span>' : '') . '</p>';
    };
    echo '<p class="description">Điền Mã chiến dịch để trang này hiện theo mẫu trang chiến dịch. Để trống thì là trang thường. Giá ghi đúng giá bán thật, không hứa số phút; thợ ghi "có mặt trong ngày".</p>';
    $f('Mã chiến dịch', '<input type="text" name="tdt_lp[ma]" value="' . esc_attr($d['ma']) . '" placeholder="C-2611-136X" class="regular-text">', 'Lấy ở app Dịch vụ SEO, trang chiến dịch.');
    $f('Mã giới thiệu', '<input type="text" name="tdt_lp[ref]" value="' . esc_attr($d['ref']) . '" placeholder="TD136X" class="regular-text">', 'Khách đọc mã này khi gọi.');
    $f('Tiêu đề lớn', '<input type="text" name="tdt_lp[tieu_de]" value="' . esc_attr($d['tieu_de']) . '" class="large-text">', 'Để trống thì dùng tên trang.');
    $f('Câu giới thiệu ngắn', '<textarea name="tdt_lp[mo_ta]" rows="2" class="large-text">' . esc_textarea($d['mo_ta']) . '</textarea>');
    $f('Lợi ích', '<textarea name="tdt_lp[loi_ich]" rows="4" class="large-text">' . esc_textarea(implode("\n", $d['loi_ich'])) . '</textarea>', 'Mỗi dòng một ý, tối đa 6.');
    $f('Sản phẩm', '<input type="text" name="tdt_lp[san_pham]" value="' . esc_attr(implode(', ', $d['san_pham'])) . '" class="large-text" placeholder="TD-0045, 1234">', 'Mã sản phẩm (SKU) hoặc ID, cách nhau dấu phẩy, tối đa 8. Thẻ sản phẩm hiện giá bán trên web.');
    $f('Hỏi đáp', '<textarea name="tdt_lp[hoi_dap]" rows="4" class="large-text">' . esc_textarea($qa) . '</textarea>', 'Mỗi dòng: Câu hỏi | Trả lời. Tối đa 8.');
    $f('Ngày kết thúc', '<input type="date" name="tdt_lp[ket_thuc]" value="' . esc_attr($d['ket_thuc']) . '">', 'Sau ngày này trang báo chương trình đã kết thúc.');
    echo '<p><label><input type="checkbox" name="tdt_lp[index]" value="1"' . checked(!empty($d['index']), true, false) . '> Cho Google lập chỉ mục trang này (mặc định tắt)</label></p>';
}

/** Chuyển ô nhập tay thành dữ liệu thô cho tdt_lp_clean. */
function tdt_lp_from_form($in) {
    $lines = function ($v) { return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $v)), 'strlen')); };
    $qa = [];
    foreach ($lines($in['hoi_dap'] ?? '') as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) === 2) { $qa[] = ['hoi' => $parts[0], 'dap' => $parts[1]]; }
    }
    return [
        'ma' => $in['ma'] ?? '', 'ref' => $in['ref'] ?? '', 'tieu_de' => $in['tieu_de'] ?? '', 'mo_ta' => $in['mo_ta'] ?? '',
        'loi_ich' => $lines($in['loi_ich'] ?? ''), 'san_pham' => array_filter(array_map('trim', explode(',', (string) ($in['san_pham'] ?? ''))), 'strlen'),
        'hoi_dap' => $qa, 'ket_thuc' => $in['ket_thuc'] ?? '', 'index' => !empty($in['index']),
    ];
}

add_action('save_post_page', function ($post_id) {
    if (!isset($_POST['tdt_lp_nonce'], $_POST['tdt_lp']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tdt_lp_nonce'])), 'tdt_lp_save')) { return; }
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) { return; }
    $in = wp_unslash((array) $_POST['tdt_lp']);
    [$data, $warn] = tdt_lp_clean(tdt_lp_from_form(is_array($in) ? $in : []));
    if ($data) { update_post_meta($post_id, TDT_LP_META, wp_slash(tdt_lp_encode($data))); } else { delete_post_meta($post_id, TDT_LP_META); }
    if ($warn) { set_transient('tdt_lp_warn_' . get_current_user_id(), $warn, 120); }
}, 5);
