<?php
/**
 * Plugin Name: Thanh Duc Tools
 * Description: Custom functions and compatibility fixes for thanhduc.vn
 * Version: 1.7.3.3
 * Author: Thanh Duc
 */

if (!defined('ABSPATH')) {
    exit;
}

define('THANHDUC_TOOLS_VERSION', '1.7.3.3');
define('THANHDUC_TOOLS_FILE', __FILE__);
define('THANHDUC_TOOLS_DIR', plugin_dir_path(__FILE__));
define('THANHDUC_TOOLS_URL', plugin_dir_url(__FILE__));

$thanhduc_tools_modules = [
    'includes/schema-safe-fixes.php',
    'includes/frontend-assets.php',
    'includes/header-ui.php',
    'includes/header-menu.php',
    'includes/scan-url-canonical.php',
    'includes/product-category-framework.php',
    'includes/product-category-rollout-v160.php',
    'includes/product-category-fixes-v161.php',
    'includes/product-category-rollout-v162.php',
    'includes/product-category-auto-v163.php',
    'includes/single-product-v170.php',
    'includes/single-product-v171.php',
    'includes/single-product-v172.php',
    'includes/single-product-v1721.php',
    'includes/single-product-v173.php',
    'includes/single-product-v1731.php',
    'includes/single-product-v1732.php',
    'includes/single-product-v1733.php',
    'includes/related-image-diagnostics.php',
    'includes/product-quick-specs-admin-v1723.php',
    'includes/product-quick-specs-admin-v1724.php',
    'includes/archive-muc-in-v140.php',
    'includes/archive-muc-in-v142.php',
    'includes/archive-muc-in-v144.php',
    'includes/archive-muc-in-v145.php',
    'includes/archive-muc-in-v146.php',
    'includes/homepage-step2b.php',
    'includes/homepage-step4c-structural-cleanup.php',
    'includes/homepage-step4d.php',
    'includes/homepage-step4e.php',
    'includes/homepage-news-ui.php',
    'includes/homepage-product-sections-ui.php',
    'includes/homepage-step6c-fixes.php',
    'includes/homepage-step6e-commerce-compact.php',
    'includes/footer-v1.php',
    'includes/footer-render-path.php',
    'includes/footer-v1-ux.php',
    'includes/footer-benefits-polish.php',
    'includes/homepage-step6f-density.php',
    'includes/homepage-step6g-rich-headings.php',
    'includes/homepage-step6j-product-cards.php',
    'includes/homepage-step6k-category-nav.php',
    'includes/homepage-step6l-performance.php',
    'includes/header-dropdown-polish.php',
    'includes/homepage-step6n-news-heading-fix.php',
    'includes/homepage-step6o-mobile-polish.php',
    'includes/homepage-step6p-cwv.php',
    'includes/homepage-step6r-service-band.php',
    'includes/homepage-step6r-conversion.php',
    'includes/homepage-step6t-final.php',
];

/**
 * This host currently runs OPcache with validate_timestamps=0.
 * FTP deployments replace files on disk, but PHP can otherwise keep executing
 * stale bytecode indefinitely. Invalidate only this small custom plugin so each
 * request can pick up the latest deployed PHP without resetting server-wide OPcache.
 *
 * The main plugin file invalidates itself for the next request; module files are
 * invalidated immediately before require_once below.
 */
if (
    function_exists('opcache_invalidate') &&
    filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOLEAN) &&
    (string) ini_get('opcache.validate_timestamps') === '0'
) {
    @opcache_invalidate(__FILE__, true);

    foreach ($thanhduc_tools_modules as $relative_path) {
        $module_path = THANHDUC_TOOLS_DIR . $relative_path;
        if (is_file($module_path)) {
            @opcache_invalidate($module_path, true);
        }
    }
}

foreach ($thanhduc_tools_modules as $relative_path) {
    require_once THANHDUC_TOOLS_DIR . $relative_path;
}
