<?php
/** php tests/campaign-utm.php — kiểm đọc cookie tdt_utm và meta ghi vào đơn (không cần WordPress). */
define('ABSPATH', __DIR__);
define('DAY_IN_SECONDS', 86400);
function add_action() {}
function wp_unslash($v) { return $v; }
function esc_html($v) { return htmlspecialchars($v); }
require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/campaign-utm.php';
function ok($c, $m) { if (!$c) { fwrite(STDERR, "FAIL: $m\n"); exit(1); } }

$c = rawurlencode(json_encode(['source' => 'facebook', 'medium' => 'social', 'campaign' => 'c-2701-136x', 'at' => time()]));
ok(tdt_utm_from_cookie($c) === ['source' => 'facebook', 'medium' => 'social', 'campaign' => 'c-2701-136x'], 'đọc cookie');
ok(tdt_utm_meta('_tdt_utm_', tdt_utm_from_cookie($c))['_tdt_ma_chien_dich'] === 'C-2701-136X', 'mã chiến dịch viết hoa');
ok(tdt_utm_from_cookie(rawurlencode(json_encode(['source' => 'x', 'at' => time() - 31 * 86400]))) === [], 'cookie quá 30 ngày');
ok(tdt_utm_from_cookie(rawurlencode(json_encode(['source' => '<b>', 'campaign' => 'a']))) === [], 'giá trị lạ bị bỏ');
ok(tdt_utm_from_cookie('khong-phai-json') === [], 'cookie hỏng');
ok(tdt_utm_from_cookie('') === [], 'không có cookie');

class FakeOrder { public $meta = []; function update_meta_data($k, $v) { $this->meta[$k] = $v; } }
$_COOKIE['tdt_utm'] = $c;
$o = new FakeOrder();
tdt_utm_to_order($o);
ok($o->meta['_tdt_utm_source'] === 'facebook' && $o->meta['_tdt_ma_chien_dich'] === 'C-2701-136X', 'ghi vào đơn');
ok(tdt_utm_label(function ($k) use ($o) { return $o->meta[$k] ?? ''; }) === 'facebook / social · chiến dịch C-2701-136X', 'nhãn');
unset($_COOKIE['tdt_utm']);
$o2 = new FakeOrder();
tdt_utm_to_order($o2);
ok($o2->meta === [], 'không có utm thì không ghi gì');
echo "campaign-utm: passed\n";
