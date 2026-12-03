<?php
/** php tests/product-permalink-refresh.php — sản phẩm mới publish / đổi slug thì làm mới đường dẫn (không cần WordPress). */
define('ABSPATH', __DIR__);
function add_action() {}
require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/product-permalink-refresh.php';
function ok($c, $m) { if (!$c) { fwrite(STDERR, "FAIL: $m\n"); exit(1); } }
ok(tdt_permalink_needs_refresh('product', 'publish', 'draft'), 'nháp → đăng');
ok(tdt_permalink_needs_refresh('product', 'publish', 'new'), 'tạo mới đăng luôn qua API');
ok(!tdt_permalink_needs_refresh('product', 'publish', 'publish'), 'sửa sản phẩm đang hiện: không làm mới');
ok(tdt_permalink_needs_refresh('product', 'publish', 'publish', true), 'đổi slug');
ok(!tdt_permalink_needs_refresh('product', 'draft', 'publish'), 'gỡ về nháp');
ok(!tdt_permalink_needs_refresh('post', 'publish', 'draft'), 'bài viết không đụng');
echo "product-permalink-refresh: passed\n";
