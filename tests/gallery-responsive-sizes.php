<?php
// Isolated regression checks: no WordPress database or production writes.
define('ABSPATH', __DIR__);
function add_filter() {}
function is_admin() { return $GLOBALS['gallery_test_admin'] ?? false; }
function is_product() { return $GLOBALS['gallery_test_product'] ?? true; }
require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/single-product-v1742-smart-gallery.php';

$size = thanhduc_v1742_gallery_size_name();
$fallback = '(max-width: 600px) 100vw, 600px';
$base = [
    'sizes' => 'auto, ' . $fallback,
    'src' => '/image-768.webp',
    'srcset' => '/image-300.webp 300w, /image-768.webp 768w, /image.webp 1254w',
    'data-large_image' => '/image.webp',
    'loading' => 'lazy',
    'alt' => 'Printer',
];
$cases = [
    'gallery keeps explicit fallback' => [$base, $size, false, true, array_replace($base, ['sizes' => $fallback])],
    'case and whitespace' => [array_replace($base, ['sizes' => ' AUTO ,  ' . $fallback]), $size, false, true, array_replace($base, ['sizes' => $fallback])],
    'explicit sizes unchanged' => [array_replace($base, ['sizes' => $fallback]), $size, false, true, array_replace($base, ['sizes' => $fallback])],
    'thumbnail untouched' => [$base, 'woocommerce_gallery_thumbnail', false, true, $base],
    'other virtual size untouched' => [$base, 'tdt_product_normalized_v4', false, true, $base],
    'dimension request untouched' => [$base, [600, 600], false, true, $base],
    'admin untouched' => [$base, $size, true, true, $base],
    'archive untouched' => [$base, $size, false, false, $base],
    'no fallback retained' => [['sizes' => 'auto, '], $size, false, true, ['sizes' => 'auto, ']],
    'auto only retained' => [['sizes' => 'auto'], $size, false, true, ['sizes' => 'auto']],
    'missing sizes retained' => [[], $size, false, true, []],
];
foreach ($cases as $name => [$input, $requested_size, $admin, $product, $expected]) {
    $GLOBALS['gallery_test_admin'] = $admin;
    $GLOBALS['gallery_test_product'] = $product;
    $actual = thanhduc_v1742_gallery_explicit_sizes($input, null, $requested_size);
    if ($actual !== $expected || thanhduc_v1742_gallery_explicit_sizes($actual, null, $requested_size) !== $actual) {
        fwrite(STDERR, "FAIL: $name\n");
        exit(1);
    }
}
echo count($cases) . " gallery sizes regression cases passed\n";
