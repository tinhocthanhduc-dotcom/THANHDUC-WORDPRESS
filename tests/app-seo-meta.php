<?php
/** Run with wp eval-file on an isolated WordPress fixture, never production. */
if (!defined('WP_CLI') || !WP_CLI) { throw new RuntimeException('Use the isolated WordPress CLI fixture.'); }
function sm_check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
function sm_request($method, $route, $data = null) {
    $r = new WP_REST_Request($method, $route);
    if ($data !== null) { $r->set_header('Content-Type', 'application/json'); $r->set_body(wp_json_encode($data)); }
    return rest_get_server()->dispatch($r);
}
$posts = []; $users = [];
try {
    $editor = wp_insert_user(['user_login' => 'tdt_sm_editor_' . wp_generate_password(6, false), 'user_pass' => wp_generate_password(), 'role' => 'editor']);
    $users[] = $editor;
    $post = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Kiểm tra Yoast', 'post_content' => 'x']);
    $posts[] = $post;
    $desc = 'Mô tả Google kiểm tra <b>đậm</b>';
    wp_set_current_user(0);
    $denied = sm_request('POST', '/wp/v2/posts/' . $post, ['meta' => ['_yoast_wpseo_metadesc' => $desc]]);
    sm_check($denied->get_status() >= 400, 'Anonymous user could write Yoast meta');
    sm_check(get_post_meta($post, '_yoast_wpseo_metadesc', true) === '', 'Meta written without permission');
    wp_set_current_user($editor);
    $ok = sm_request('POST', '/wp/v2/posts/' . $post, ['meta' => ['_yoast_wpseo_metadesc' => $desc, '_yoast_wpseo_focuskw' => 'sửa máy in']]);
    sm_check($ok->get_status() === 200, 'Editor could not write Yoast meta');
    sm_check(get_post_meta($post, '_yoast_wpseo_metadesc', true) === 'Mô tả Google kiểm tra đậm', 'Description not sanitized/saved');
    sm_check(get_post_meta($post, '_yoast_wpseo_focuskw', true) === 'sửa máy in', 'Focus keyword not saved');
    sm_check($ok->get_data()['meta']['_yoast_wpseo_metadesc'] === 'Mô tả Google kiểm tra đậm', 'Response does not echo meta');
    WP_CLI::success('App SEO meta checks passed.');
} finally {
    foreach ($posts as $id) { wp_delete_post($id, true); }
    foreach ($users as $id) { require_once ABSPATH . 'wp-admin/includes/user.php'; wp_delete_user($id); }
}
