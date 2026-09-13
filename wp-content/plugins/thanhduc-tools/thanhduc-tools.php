<?php
/**
 * Plugin Name: Thanh Duc Tools
 * Description: Custom functions and compatibility fixes for thanhduc.vn
 * Version: 1.2.1
 * Author: Thanh Duc
 */

if (!defined('ABSPATH')) {
    exit;
}

define('THANHDUC_TOOLS_VERSION', '1.2.1');
define('THANHDUC_TOOLS_FILE', __FILE__);
define('THANHDUC_TOOLS_DIR', plugin_dir_path(__FILE__));
define('THANHDUC_TOOLS_URL', plugin_dir_url(__FILE__));

require_once THANHDUC_TOOLS_DIR . 'includes/schema-safe-fixes.php';
require_once THANHDUC_TOOLS_DIR . 'includes/frontend-assets.php';
require_once THANHDUC_TOOLS_DIR . 'includes/header-ui.php';
require_once THANHDUC_TOOLS_DIR . 'includes/header-menu.php';
require_once THANHDUC_TOOLS_DIR . 'includes/runtime-diagnostic.php';
