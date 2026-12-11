<?php
/** php tests/campaign-landing.php — kiểm dữ liệu trang chiến dịch, chặn chữ cấm, hiển thị (không cần WordPress). */
define('ABSPATH', __DIR__);
function add_action() {} function add_filter() {} function register_post_meta() {}
function wp_strip_all_tags($v) { return strip_tags((string) $v); }
function wp_json_encode($v, $f = 0) { return json_encode($v, $f); }
function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
function esc_attr($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
function esc_url($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
function get_the_title($p) { return 'Nạp mực tận nơi Bình Tân'; }
function wp_date($f) { return '2026-11-17'; }
function get_permalink($id) { return 'https://thanhduc.vn/p/' . $id . '/'; }
require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/campaign-landing.php';
function ok($c, $m) { if (!$c) { fwrite(STDERR, "FAIL: $m\n"); exit(1); } }

// Chặn chữ không được lên web.
foreach (['Có mặt sau 30 phút',
          'Thợ tới trong 2 giờ', 'Có mặt trong 24h', 'Rẻ nhất Bình Tân', 'Dịch vụ số 1 TP.HCM', 'Uy tín hàng đầu'] as $bad) {
    ok(tdt_lp_blocked($bad) !== '', "phải chặn: $bad");
}
foreach (['Thợ có mặt trong ngày', 'Hộp mực HP 107A chính hãng', '10 năm kinh nghiệm', 'Bảo hành 12 tháng',
          'Máy in Canon 3500 trang', 'Hỗ trợ 100 đơn vị văn phòng', 'Giá báo theo số lượng',
          'Chỉ 150.000đ một lần nạp', 'Giá từ 99k', 'Nạp mực 2 triệu/tháng'] as $good) { // giá được ghi từ 11/12/2026
    ok(tdt_lp_blocked($good) === '', "không được chặn: $good");
}

// Chuẩn hóa.
[$d, $w] = tdt_lp_clean(['ma' => ' c-2611-136x ', 'ref' => 'td136x', 'tieu_de' => '<b>Nạp mực</b> tận nơi',
    'loi_ich' => ['Thợ có mặt trong ngày', 'Rẻ nhất', '', 'Mực chuẩn'], 'san_pham' => ['td-0045', 'TD-0045', '12', '<x>'],
    'hoi_dap' => [['hoi' => 'Có xuất hóa đơn?', 'dap' => 'Có.'], ['hoi' => 'Thiếu trả lời']], 'ket_thuc' => '2026-12-31', 'index' => '1']);
ok($d['ma'] === 'C-2611-136X' && $d['ref'] === 'TD136X', 'mã viết hoa');
ok($d['tieu_de'] === 'Nạp mực tận nơi', 'bỏ thẻ html');
ok($d['loi_ich'] === ['Thợ có mặt trong ngày', 'Mực chuẩn'], 'bỏ dòng vi phạm và dòng trống');
ok(count($w) === 1 && strpos($w[0], 'so sánh tuyệt đối') !== false, 'cảnh báo dòng vi phạm');
ok($d['san_pham'] === ['TD-0045', '12'], 'sản phẩm không trùng, bỏ mã lạ');
ok(count($d['hoi_dap']) === 1, 'hỏi đáp thiếu trả lời bị bỏ');
ok($d['index'] === true && $d['ket_thuc'] === '2026-12-31', 'index + ngày');
[$none, $w2] = tdt_lp_clean(['ma' => 'TD-0045']);
ok($none === null && count($w2) === 1, 'mã sai dạng thì không phải trang chiến dịch');
ok(tdt_lp_clean(['ma' => ''])[0] === null && tdt_lp_clean('x')[0] === null, 'trống / không phải mảng');
[$d3] = tdt_lp_clean(['ma' => 'C-2611-AB', 'ket_thuc' => '31/12/2026', 'ref' => 'td-1']);
ok($d3['ket_thuc'] === '' && $d3['ref'] === '' && $d3['index'] === false, 'ngày sai, mã giới thiệu sai, index mặc định tắt');
ok(tdt_lp_clean(json_decode(tdt_lp_encode($d), true))[0] === $d, 'mã hóa JSON rồi đọc lại giữ nguyên');

// Ô nhập tay.
$raw = tdt_lp_from_form(['ma' => 'C-2611-136X', 'loi_ich' => "Một\r\n\r\nHai", 'san_pham' => 'TD-0045, 12 ,',
    'hoi_dap' => "Hỏi 1 | Đáp 1\nkhông có dấu gạch\nHỏi 2|Đáp | có gạch"]);
ok($raw['loi_ich'] === ['Một', 'Hai'] && array_values($raw['san_pham']) === ['TD-0045', '12'], 'tách dòng, dấu phẩy');
ok($raw['hoi_dap'] === [['hoi' => 'Hỏi 1', 'dap' => 'Đáp 1'], ['hoi' => 'Hỏi 2', 'dap' => 'Đáp | có gạch']], 'tách hỏi đáp');
ok($raw['index'] === false, 'không tick thì không index');

// Hết hạn.
ok(!tdt_lp_ended($d) && tdt_lp_ended(['ket_thuc' => '2026-11-16']) && !tdt_lp_ended(['ket_thuc' => '']), 'ngày kết thúc');

// Hiển thị: giá bán thật, có 4 nút, mã giới thiệu, "có mặt trong ngày", thoát ký tự.
class FakeProduct { function get_id() { return 12; } function get_name() { return 'Hộp mực HP & Canon 107A'; } function get_sku() { return 'TD-0045'; }
    function get_image() { return '<img src="a.jpg">'; } function get_price() { return '150000'; } }
$d['mo_ta'] = 'Nhắn "Zalo" là có';
$html = tdt_lp_render(null, $d, '<p>Nội dung thêm</p>', [new FakeProduct()]);
foreach (['tel:0888304668', 'https://zalo.me/0888304668', 'data-tdt-quote-open', '#tdt-lp-san-pham', 'TD136X',
          'Thợ có mặt trong ngày', 'Nội dung thêm', 'Hộp mực HP &amp; Canon 107A', 'Nhắn &quot;Zalo&quot;', 'data-tdt-campaign="C-2611-136X"',
          'tdt-lp-bar', 'Có xuất hóa đơn?'] as $want) {
    ok(strpos($html, $want) !== false, "trang có: $want");
}
ok(strpos($html, 'Giá: <b>150.000 đ</b>') !== false, 'hiện giá bán');
ok(tdt_lp_price(new class { function get_price() { return ''; } }) === '', 'chưa có giá thì không hiện');
$plain = tdt_lp_render(null, ['ma' => 'C-2611-AB', 'ref' => '', 'tieu_de' => '', 'mo_ta' => '', 'loi_ich' => [], 'san_pham' => [],
    'hoi_dap' => [], 'ket_thuc' => '2026-11-01', 'index' => false], '', []);
ok(strpos($plain, 'Đặt hàng') === false && strpos($plain, 'tdt-lp-ref') === false, 'không sản phẩm thì không nút Đặt hàng, không mã giới thiệu');
ok(strpos($plain, 'Nạp mực tận nơi Bình Tân') !== false && strpos($plain, 'đã kết thúc') !== false, 'tiêu đề trang + báo kết thúc');
// Mẫu mới (26/11): tiêu đề xuống dòng sau "/", lợi ích tách ý chính, 1 sản phẩm = thẻ ngang + ảnh lớn ở đầu trang.
ok(tdt_lp_title_html('L1310/L1350 & co') === 'L1310/<wbr>L1350 &amp; co', 'tiêu đề cho xuống dòng sau /');
ok(tdt_lp_benefit_split('Giao tận nơi, thợ có mặt trong ngày') === ['Giao tận nơi', 'Thợ có mặt trong ngày'], 'tách lợi ích ở dấu phẩy');
ok(tdt_lp_benefit_split('Xuất hóa đơn VAT cho công ty') === ['Xuất hóa đơn VAT cho công ty', ''], 'không dấu phẩy giữ nguyên');
ok(tdt_lp_benefit_icon('Xuất hóa đơn VAT cho công ty', 0) === 'hoa_don' && tdt_lp_benefit_icon('Hỗ trợ thay và kiểm tra máy in', 0) === 'sua', 'icon theo chữ');
ok(tdt_lp_benefit_icon('Gì đó', 1) === 'khien', 'icon theo thứ tự khi không khớp');
foreach (['tdt-lp-hero--media', 'tdt-lp-hero__media', 'Mã TD-0045', 'tdt-lp-grid--one', 'Hỏi giá qua Zalo', '<details open>', 'Đặt hàng 3 bước', '<b>Thợ có mặt trong ngày</b>'] as $want) {
    ok(strpos($html, $want) !== false, "mẫu mới có: $want");
}
ok(substr_count($html, 'tdt-lp-btn--dat-hang') === 1, 'nút Đặt hàng chỉ ở khối cuối');
$two = tdt_lp_render(null, $d, '', [new FakeProduct(), new FakeProduct()]);
ok(strpos($two, 'tdt-lp-grid--one') === false && strpos($two, 'tdt-lp-note') !== false, 'nhiều sản phẩm: lưới + ghi chú giá');
ok(strpos($plain, 'tdt-lp-hero__media') === false && strpos($plain, 'Liên hệ 3 bước') !== false, 'không sản phẩm: không ảnh đầu trang');
// Tìm kiếm trên web không hiện trang chiến dịch.
function is_admin() { return false; } function wp_doing_ajax() { return false; }
class WP_Query { public $v; function __construct($v) { $this->v = $v; } function get($k) { return $this->v[$k] ?? ''; } }
ok(tdt_lp_search_may_include_pages(new WP_Query(['s' => 'hộp mực thải'])), 'tìm chung có trang');
ok(tdt_lp_search_may_include_pages(new WP_Query(['s' => 'c9398', 'post_type' => ['post', 'page']])), 'tìm nhanh bài + trang');
ok(!tdt_lp_search_may_include_pages(new WP_Query(['s' => 'c9398', 'post_type' => 'product'])), 'tìm sản phẩm không đụng');
ok(!tdt_lp_search_may_include_pages(new WP_Query(['post_type' => 'page'])), 'không phải tìm kiếm');
echo "campaign-landing: passed\n";
