<?php
// Display-only fixture. No production database or WordPress runtime.
define('ABSPATH', __DIR__);
$GLOBALS['legal_links'] = ['a'=>'One','b'=>'Two','c'=>'Three','d'=>'Four','e'=>'Five','f'=>'Six'];
function tdt_legal_2027_links() { return $GLOBALS['legal_links']; }
function add_filter($h,$cb,$p=10,$n=1) {}
function add_action($h,$cb,$p=10,$n=1) {}
function home_url($p) { return 'https://example.test'.$p; }
function esc_url($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function check($ok,$msg) { if (!$ok) { fwrite(STDERR,"FAIL ".$msg.PHP_EOL); exit(1); } }
require __DIR__.'/../wp-content/plugins/thanhduc-tools/includes/legal-policy-layout-2027.php';
$original = '<h1>Legal title</h1><p>Approved intro</p><h2>1. Heading</h2><ul><li>Legal copy with <a href="/existing/">link</a>.</li></ul>';
foreach (array_keys($GLOBALS['legal_links']) as $slug) {
    $view = tdt_legal_layout_markup($original,$slug);
    check(substr_count($view,$original)===1,'original content unchanged '.$slug);
    check(substr_count($view,'class="is-current" aria-current="page"')===1,'one active nav '.$slug);
    check(substr_count($view,'tdt-legal-nav-number')===6,'all six links '.$slug);
    check(strpos($view,'href="https://example.test/'.$slug.'/"')!==false,'current link '.$slug);
    check(tdt_legal_layout_markup($view,$slug)===$view,'idempotent '.$slug);
}
check(tdt_legal_layout_markup($original,'unrelated')===$original,'unrelated page unchanged');
echo "PASS: six layout cases, exact content preserved, active navigation, unrelated content unaffected\n";
