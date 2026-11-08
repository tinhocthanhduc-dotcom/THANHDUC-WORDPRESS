<?php
if (!defined('WP_CLI') || !WP_CLI) { exit; }
$product = new class {
    function get_name() { return 'Mực in InkMax 26A'; }
    function get_sku() { return 'TEST-26A'; }
    function get_image_id() { return 0; }
    function is_purchasable() { return false; }
    function is_in_stock() { return true; }
};
$GLOBALS['product'] = $product;
echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/quote-requests.css"><style>label,legend{float:left;margin:0}body{margin:0;background:#f5f7fa;font-family:Arial,sans-serif}.summary{max-width:500px;margin:50px auto;padding:24px;background:white;border:1px solid #ddd;border-radius:16px}h1{font-size:26px}</style></head><body class="tdt-single-product"><main class="summary"><h1>Mực in InkMax 26A</h1>';
foreach ($GLOBALS['wp_filter']['woocommerce_single_product_summary']->callbacks[34] as $callback) { call_user_func($callback['function']); }
echo '</main>';
require WP_PLUGIN_DIR . '/thanhduc-tools/includes/quote-request-form.php';
echo '<script>window.tdtQuoteConfig={productId:123,tokenUrl:"/token",submitUrl:"/quotes"};</script><script src="/quote-requests.js"></script></body></html>';
