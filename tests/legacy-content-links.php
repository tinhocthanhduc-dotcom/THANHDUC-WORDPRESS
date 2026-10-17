<?php
// Run with: wp eval-file tests/legacy-content-links.php in a local WordPress.
if (!function_exists('thanhduc_tools_repair_legacy_content_links')) {
    require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/legacy-content-links.php';
}
$cases = [
    ['<a href="/may-in-a4-cu/">A4</a>', '<a href="/may-a4-cu/">A4</a>'],
    ['<a href="https://thanhduc.vn/may-in-a3-cu/">A3</a>', '<a href="https://thanhduc.vn/may-a3-cu/">A3</a>'],
    ['<a href="http://www.thanhduc.vn/muc-in-gia-re">Ink</a>', '<a href="https://thanhduc.vn/muc-gia-re/">Ink</a>'],
    ['<a href="/may-in-a4-cu/?x=1&amp;y=2#list">A4</a>', '<a href="/may-a4-cu/?x=1&amp;y=2#list">A4</a>'],
    ['<a href="https://example.com/may-in-a4-cu/">External</a>', '<a href="https://example.com/may-in-a4-cu/">External</a>'],
    ['<a href="may-in-a4-cu/">Relative</a>', '<a href="may-in-a4-cu/">Relative</a>'],
    ['<a href="/may-in-phun-mau-epson-l360/">Epson L360</a>', '<a href="/epson-l360/">Epson L360</a>'],
    ['<a href="/unknown-product/">Unknown</a>', '<a href="/unknown-product/">Unknown</a>'],
    ['<script>let example = `<a href="/may-in-a4-cu/">`;</script>', '<script>let example = `<a href="/may-in-a4-cu/">`;</script>'],
    ['<!-- <a href="/may-in-a4-cu/"> -->', '<!-- <a href="/may-in-a4-cu/"> -->'],
];
foreach ($cases as $i => [$input, $expected]) {
    $actual = thanhduc_tools_repair_legacy_content_links($input);
    if (html_entity_decode($actual, ENT_QUOTES | ENT_HTML5, 'UTF-8') !== html_entity_decode($expected, ENT_QUOTES | ENT_HTML5, 'UTF-8') || thanhduc_tools_repair_legacy_content_links($actual) !== $actual) {
        throw new RuntimeException('Legacy content link case ' . $i . ' failed');
    }
}
echo count($cases) . " content-link regression cases passed\n";

$redirects = [
    ['/may-in-phun-mau-epson-l360/', home_url('/epson-l360/')],
    ['/may-in-phun-mau-epson-l360', home_url('/epson-l360/')],
    ['/may-in-phun-mau-epson-l360/?utm_source=old&x=1', home_url('/epson-l360/?utm_source=old&x=1')],
    ['/may-in-phun-mau-epson-l360/other/', null],
    ['/epson-l360/', null],
    ['/may-in-phun-mau-epson-l360-other/', null],
];
foreach ($redirects as [$uri, $expected]) {
    if (thanhduc_tools_legacy_product_target($uri) !== $expected) {
        throw new RuntimeException('Unexpected redirect target: ' . $uri);
    }
}
echo count($redirects) . " legacy product redirect cases passed\n";
