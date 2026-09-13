<?php
/**
 * Temporary runtime diagnostic endpoint for Thanh Duc Tools.
 * Remove after verification.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route('thanhduc-tools/v1', '/status', [
        'methods'  => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function () {
            return rest_ensure_response([
                'ok'              => true,
                'version'         => defined('THANHDUC_TOOLS_VERSION') ? THANHDUC_TOOLS_VERSION : null,
                'stylesheet'      => get_stylesheet(),
                'template'        => get_template(),
                'header_css_file' => file_exists(THANHDUC_TOOLS_DIR . 'assets/css/header-ui.css'),
                'header_ui_file'  => file_exists(THANHDUC_TOOLS_DIR . 'includes/header-ui.php'),
                'header_menu_file'=> file_exists(THANHDUC_TOOLS_DIR . 'includes/header-menu.php'),
                'time_gmt'        => gmdate('c'),
            ]);
        },
    ]);
});
