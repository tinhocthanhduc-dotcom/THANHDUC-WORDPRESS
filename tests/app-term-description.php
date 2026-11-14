<?php
// php tests/app-term-description.php — giả lập hook của WordPress, kiểm tra đổi bộ lọc đúng phạm vi và trả lại sau.
define('ABSPATH', __DIR__);
$GLOBALS['f'] = ['pre_term_description' => ['wp_filter_kses' => 10]];
$GLOBALS['hooks'] = [];
$GLOBALS['can'] = true;
function add_filter($hook, $cb, $prio = 10, $args = 1) {
    if (is_string($cb)) { $GLOBALS['f'][$hook][$cb] = $prio; } else { $GLOBALS['hooks'][$hook] = $cb; }
}
function has_filter($hook, $cb) { return $GLOBALS['f'][$hook][$cb] ?? false; }
function remove_filter($hook, $cb, $prio) { unset($GLOBALS['f'][$hook][$cb]); }
function current_user_can($cap) { return $GLOBALS['can']; }
class Req { function __construct(public $m, public $r) {} function get_method() { return $this->m; } function get_route() { return $this->r; } }
function check($ok, $msg) { if (!$ok) { fwrite(STDERR, "FAIL: $msg\n"); exit(1); } }
require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/app-term-description.php';
$pre = $GLOBALS['hooks']['rest_pre_dispatch']; $post = $GLOBALS['hooks']['rest_post_dispatch'];
$strict = fn() => has_filter('pre_term_description', 'wp_filter_kses') === 10 && has_filter('pre_term_description', 'wp_filter_post_kses') === false;

$pre(null, null, new Req('POST', '/wp/v2/product_cat/258'));
check(has_filter('pre_term_description', 'wp_filter_post_kses') === 10 && has_filter('pre_term_description', 'wp_filter_kses') === false, 'rich filter not active for product_cat update');
$post('resp');
check($strict(), 'strict filter not restored');

foreach ([['GET', '/wp/v2/product_cat/258'], ['POST', '/wp/v2/categories/5'], ['POST', '/wp/v2/product_cat'], ['POST', '/wp/v2/posts/1']] as [$m, $r]) {
    $pre(null, null, new Req($m, $r)); $post('resp');
    check($strict(), "filter changed for $m $r");
}
$GLOBALS['can'] = false;
$pre(null, null, new Req('POST', '/wp/v2/product_cat/258'));
check($strict(), 'filter changed for user without permission');
$post('resp');
$GLOBALS['can'] = true;
check($pre('done', null, new Req('POST', '/wp/v2/product_cat/258')) === 'done' && $strict(), 'short-circuited request changed filter');
echo "App term description checks passed.\n";
