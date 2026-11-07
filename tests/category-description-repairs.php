<?php
// Uses WordPress' real HTML sanitizer; mocks only persistence and hook state.
define('ABSPATH', __DIR__);
define('OBJECT', 'OBJECT');
$GLOBALS['test_filters'] = ['pre_term_description' => ['wp_filter_kses' => 10]];
function apply_filters($name, $value, ...$args) { return $value; }
function wp_allowed_protocols() { return ['http', 'https', 'mailto', 'tel']; }
require_once '/usr/src/wordpress/wp-includes/class-wp-token-map.php';
require_once '/usr/src/wordpress/wp-includes/html-api/class-wp-html-tag-processor.php';
foreach (glob('/usr/src/wordpress/wp-includes/html-api/*.php') as $file) require_once $file;
require '/usr/src/wordpress/wp-includes/kses.php';
function add_action() {}
function home_url($path) { return 'https://' . ($GLOBALS['test_host'] ?? 'thanhduc.vn') . $path; }
function wp_parse_url($url, $part) { return parse_url($url, $part); }
function get_option($key, $default = false) { return $GLOBALS['test_options'][$key] ?? $default; }
function add_option($key, $value, $unused, $autoload) {
    if (isset($GLOBALS['test_options'][$key])) return false;
    $GLOBALS['test_options'][$key] = $value; return true;
}
function update_option($key, $value, $autoload) { $GLOBALS['test_options'][$key] = $value; }
function get_term($id, $taxonomy, $format, $filter) { return (object) ['description' => $GLOBALS['test_terms'][$id]]; }
function is_wp_error($result) { return $result === 'test_error'; }
function has_filter($hook, $callback) { return $GLOBALS['test_filters'][$hook][$callback] ?? false; }
function remove_filter($hook, $callback, $priority) { unset($GLOBALS['test_filters'][$hook][$callback]); }
function add_filter($hook, $callback, $priority = 10) { $GLOBALS['test_filters'][$hook][$callback] = $priority; }
function wp_slash($value) { return addslashes($value); }
function wp_update_term($id, $taxonomy, $args) {
    if (has_filter('pre_term_description', 'wp_filter_kses') !== false) throw new RuntimeException('Strict term filter still active');
    if (!empty($GLOBALS['test_fail'])) throw new RuntimeException('Simulated update failure');
    $GLOBALS['test_terms'][$id] = stripslashes($args['description']);
    $GLOBALS['test_updates'] = ($GLOBALS['test_updates'] ?? 0) + 1;
    return ['term_id' => $id];
}
require __DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/known-category-description-repairs.php';
$rows = json_decode(file_get_contents(__DIR__ . '/../wp-content/plugins/thanhduc-tools/includes/known-category-description-repairs.json'), true);
foreach ($rows as $row) {
    $safe = wp_kses_post($row['description']);
    if (!str_contains($safe, '<h') || !str_contains($safe, '<a ')) throw new RuntimeException('Rich headings/links removed');
    // Already applied terms must never be written again.
    $GLOBALS['test_terms'][$row['id']] = $safe;
}
thanhduc_tools_restore_known_category_descriptions();
if (!empty($GLOBALS['test_updates'])) throw new RuntimeException('Already applied source was rewritten');
$GLOBALS['test_options'] = [];
$GLOBALS['test_terms'][259] = 'Unrelated owner edit';
thanhduc_tools_restore_known_category_descriptions();
if ($GLOBALS['test_terms'][259] !== 'Unrelated owner edit') throw new RuntimeException('Owner edit overwritten');
// The captured stripped description is a real guarded source for the repair.
$captured = file_get_contents(__DIR__ . '/fixtures/category-260-stripped.html');
$GLOBALS['test_options'] = []; $GLOBALS['test_terms'][260] = $captured;
thanhduc_tools_restore_known_category_descriptions();
if ($GLOBALS['test_terms'][260] !== wp_kses_post($rows[1]['description'])) throw new RuntimeException('Captured format not restored');
if (has_filter('pre_term_description', 'wp_filter_kses') !== 10) throw new RuntimeException('Filter not restored');
$writes = $GLOBALS['test_updates']; thanhduc_tools_restore_known_category_descriptions();
if ($GLOBALS['test_updates'] !== $writes) throw new RuntimeException('Migration not idempotent');
$GLOBALS['test_options'] = []; $GLOBALS['test_terms'][260] = $captured; $GLOBALS['test_fail'] = true;
thanhduc_tools_restore_known_category_descriptions();
if (has_filter('pre_term_description', 'wp_filter_kses') !== 10) throw new RuntimeException('Exception leaked filter state');
$GLOBALS['test_options'] = []; $GLOBALS['test_host'] = 'localhost';
thanhduc_tools_restore_known_category_descriptions();
if ($GLOBALS['test_options']) throw new RuntimeException('Ran on another site');
echo "Category rich HTML, source guards, idempotence and filter restoration passed\n";
