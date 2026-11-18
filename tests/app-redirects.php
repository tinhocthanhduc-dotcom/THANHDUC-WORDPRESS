<?php
/** php tests/app-redirects.php — kiểm chuẩn hóa đường dẫn, chặn web ngoài / vòng chuyển hướng (không cần WordPress). */
define('ABSPATH', __DIR__);
function add_action() {}
function add_filter() {}
require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/app-redirects.php';
function ok($c, $m) { if (!$c) { fwrite(STDERR, "FAIL: $m\n"); exit(1); } }
$h = 'thanhduc.vn';

ok(tdt_redirect_norm_path('https://thanhduc.vn/Cho-Thue-May-In/', $h) === '/cho-thue-may-in', 'link đầy đủ');
ok(tdt_redirect_norm_path('https://www.thanhduc.vn/cho-thue-may-in', $h) === '/cho-thue-may-in', 'www');
ok(tdt_redirect_norm_path('/cho-thue-may-in/?utm=1#a', $h) === '/cho-thue-may-in', 'bỏ query, mảnh');
ok(tdt_redirect_norm_path('https://example.com/cho-thue-may-in/', $h) === '', 'web ngoài');
ok(tdt_redirect_norm_path('//example.com/x', $h) === '', 'link không scheme ra web ngoài');
ok(tdt_redirect_norm_path('javascript:alert(1)', $h) === '', 'javascript');
ok(tdt_redirect_norm_path('cho-thue-may-in/', $h) === '', 'đường dẫn tương đối');
ok(tdt_redirect_norm_path('/', $h) === '', 'trang chủ không chuyển');
ok(tdt_redirect_norm_path('/a/../b', $h) === '', 'dấu ..');
ok(tdt_redirect_norm_path('https://thanhduc.vn:8080/x', $h) === '', 'cổng lạ');

$map = [];
ok(tdt_redirect_check($map, '/cho-thue-may-in', '/thue-may-in') === '', 'dòng hợp lệ');
ok(tdt_redirect_check($map, '/x', '/x') !== '', 'trùng nhau');
ok(tdt_redirect_check($map, '', '/x') !== '', 'đường dẫn rỗng');
$map['/cho-thue-may-in'] = ['to' => '/thue-may-in'];
ok(tdt_redirect_check($map, '/thue-may-in', '/khac') !== '', 'đích của dòng khác không được thành nguồn (chuỗi)');
ok(tdt_redirect_check($map, '/bai-khac', '/cho-thue-may-in') !== '', 'đích đang bị chuyển hướng (chuỗi)');
ok(tdt_redirect_check($map, '/cho-thue-may-in', '/thue-may-in-gia-re') === '', 'sửa dòng cũ');

ok(tdt_redirect_target($map, '/cho-thue-may-in/', $h) === '/thue-may-in/', 'đích');
ok(tdt_redirect_target($map, '/cho-thue-may-in?utm_source=zalo', $h) === '/thue-may-in/?utm_source=zalo', 'giữ query');
ok(tdt_redirect_target($map, 'https://thanhduc.vn/cho-thue-may-in/', $h) === '/thue-may-in/', 'link đầy đủ trong bài');
ok(tdt_redirect_target($map, 'https://example.com/cho-thue-may-in/', $h) === null, 'link web ngoài giữ nguyên');
ok(tdt_redirect_target($map, '/cho-thue-may-in/trang-con/', $h) === null, 'đường dẫn con không chuyển');
ok(tdt_redirect_target($map, '/thue-may-in/', $h) === null, 'bài đích không chuyển');
echo "app-redirects: passed\n";
