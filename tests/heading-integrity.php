<?php
// Isolated output callback tests; no WordPress database or production writes.
define('ABSPATH', __DIR__);
function add_action() {}
function is_category() { return false; }
function is_singular($type) { return false; }
require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/html-integrity-v1748.php';
$cases = [
    'valid title and following paragraph' => ['<h1 class="product-title">Printer</h1><p>Keep me</p>', '<h1 class="product-title">Printer</h1><p>Keep me</p>'],
    'malformed primary title' => ['<h1 class="product-title">Printer <span>A3</span></p><p>Keep</p>', '<h1 class="product-title">Printer <span>A3</span></h1><p>Keep</p>'],
    'legacy malformed duplicate' => ['<h1>Printer</h1><h1 style="font-size:12px;color: #fff0;line-height:0;margin: 0;">Printer</p><footer>Keep</footer>', '<h1>Printer</h1><footer>Keep</footer>'],
    'legacy correctly closed duplicate' => ['<h1>Printer</h1><h1 style="font-size:13px;color:#fff0">Printer</h1>', '<h1>Printer</h1>'],
    'only legacy heading retained' => ['<h1 style="font-size:12px;color:#fff0">Printer</p>', '<h1 style="font-size:12px;color:#fff0">Printer</h1>'],
    'visible heading retained' => ['<h1>Main</h1><h1 style="font-size:12px;color:#fff">Other</h1>', '<h1>Main</h1><h1 style="font-size:12px;color:#fff">Other</h1>'],
    'script preserved' => ['<h1>Main</h1><script>const s = `<h1 class="product-title">Example</p>`;</script>', '<h1>Main</h1><script>const s = `<h1 class="product-title">Example</p>`;</script>'],
    'comment preserved' => ['<h1>Main</h1><!-- <h1 class="product-title">Example</p> -->', '<h1>Main</h1><!-- <h1 class="product-title">Example</p> -->'],
    'muc category title' => ['<h1 class="tdt-muc-in-intro__title">Mực in</p>', '<h1 class="tdt-muc-in-intro__title">Mực in</h1>'],
    'block content not swallowed' => ['<h1 class="product-title">Bad<div>Keep</div><p>Text</p>', '<h1 class="product-title">Bad<div>Keep</div><p>Text</p>'],
];
foreach ($cases as $name => [$input, $expected]) {
    $actual = tdt_v1748_repair_heading_markup($input);
    if ($actual !== $expected || tdt_v1748_repair_heading_markup($actual) !== $actual) {
        fwrite(STDERR, "FAIL: $name\n"); exit(1);
    }
}
echo count($cases) . " heading regression cases passed\n";
