<?php
/**
 * Plugin Name: Thanh Duc Tools
 * Description: Custom functions and compatibility fixes for thanhduc.vn
 * Version: 1.8.6.7
 * Author: Thanh Duc
 */

if (!defined('ABSPATH')) {
    exit;
}

define('THANHDUC_TOOLS_VERSION', '1.8.6.7');
define('THANHDUC_TOOLS_FILE', __FILE__);
define('THANHDUC_TOOLS_DIR', plugin_dir_path(__FILE__));
define('THANHDUC_TOOLS_URL', plugin_dir_url(__FILE__));

$thanhduc_tools_modules = [
    // v1.7.4.7: global company/contact profile + heading integrity guard.
    'includes/global-integrity-v1747.php',

    // v1.7.4.8: final heading repair + /san-pham/ catalog + desktop header integrity.
    'includes/html-integrity-v1748.php',
    'includes/shop-catalog-v1748.php',
    'includes/header-integrity-v1748.php',

    // v1.7.4.9: non-destructive main-shop catalog cleanup.
    'includes/catalog-cleanup-v1749.php',

    // v1.7.5.0: policy/contact integrity without changing business terms.
    'includes/policy-integrity-v1750.php',
    'includes/legal-policy-2027.php',
    'includes/legal-policy-layout-2027.php',

    // v1.8.0: cart / checkout UX and conversion baseline.
    'includes/cart-checkout-v180.php',

    // Private product quote requests; independent from WooCommerce orders.
    'includes/quote-requests.php',
    // Internal Zalo alerts: n8n on Z2 polls new quotes/orders with a private key.
    'includes/internal-notify.php',
    // Office AI ONE on Z2 reads new quotes/orders every minute (key-protected, read only) to open Khách hỏi.
    'includes/one-feed.php',
    // Đo khách liên hệ (GA4): bấm gọi, Zalo, gửi báo giá, đặt hàng.
    'includes/conversion-tracking.php',
    // Growth OS: lưu nguồn chiến dịch (utm từ link theo dõi) vào đơn web và yêu cầu báo giá.
    'includes/campaign-utm.php',
    // Growth OS: trang chiến dịch (landing page) gắn mã chiến dịch, 4 nút liên hệ, mặc định noindex.
    'includes/campaign-landing.php',
    // App Dịch vụ SEO ghi mô tả Google + từ khóa chính vào Yoast (REST meta, cần quyền sửa bài).
    'includes/app-seo-meta.php',
    // App Dịch vụ SEO thay mô tả danh mục sản phẩm: giữ tiêu đề phụ, danh sách, ảnh (chỉ trong request REST đó).
    'includes/app-term-description.php',
    // App Dịch vụ SEO gộp bài trùng chủ đề: bảng chuyển hướng 301 (chỉ khi đường dẫn cũ 404) + đổi link nội bộ lúc hiển thị.
    'includes/app-redirects.php',
    // Sản phẩm app tự đăng qua API: làm mới luật đường dẫn để link ngắn /slug/ không ra 404 (1.8.6.5).
    'includes/product-permalink-refresh.php',

    // v1.8.3.9: UI-only polish over the locked cart / checkout logic.
    'includes/cart-checkout-polish-v1839.php',

    // v1.8.1: relevance-first product search with SKU/attribute matching.
    'includes/smart-search-v181.php',

    // v1.8.2: align Flatsome live autocomplete with smart-search ranking.
    'includes/search-ux-v182.php',

    'includes/schema-safe-fixes.php',

    // v1.8.3: compact category schema + performance / semantic safeguards.
    'includes/performance-seo-v183.php',

    // v1.8.3.2: newest published products first on shop/category archives.
    'includes/catalog-newest-first-v1832.php',

    // v1.8.3.4: related-post cards + Flickity-to-grid layout fix.
    'includes/category-related-posts-v1833.php',

    // v1.8.3.5: modern grid/card UI for WordPress blog category archives.
    'includes/blog-category-v1835.php',

    // v1.8.3.6: modern reading layout + CTA + related posts for blog articles.
    'includes/single-post-v1836.php',

    // Contextual SEO: editorial articles link to verified categories/products.
    'includes/internal-links-v1.php',
    // Contextual SEO v2: matching guides on product and brand-category pages.
    'includes/internal-links-v2.php',
    'includes/legacy-content-links.php',
    'includes/placeholder-sitemap.php',

    // v1.8.3.7: full-width modern UI for legacy static content pages.
    'includes/static-content-pages-v1837.php',

    // v1.8.3.8: semantic and visual UI for WooCommerce product-search results.
    'includes/search-results-ui-v1838.php',

    // v1.8.4.0: posts index, My Account and native 404 utility UI.
    'includes/utility-pages-v1840.php',

    // v1.8.4.1: measured responsive final pass; no feature/query changes.
    'includes/global-ui-final-v1841.php',

    // v1.8.5.0: measured performance + Technical SEO cleanup.
    'includes/performance-seo-v1850.php',

    // v1.8.5.1: anonymous origin full-page cache writer + shared-cache policy.
    'includes/cache-architecture-v1851.php',

    'includes/frontend-assets.php',
    'includes/header-ui.php',
    'includes/header-menu.php',
    'includes/scan-url-canonical.php',
    'includes/product-category-framework.php',
    'includes/product-category-rollout-v160.php',
    'includes/product-category-fixes-v161.php',
    'includes/product-category-rollout-v162.php',
    'includes/product-category-auto-v163.php',

    // SINGLE PRODUCT BASELINE LOCKED AT v1.7.4.6.
    // Runtime: consolidated UI + smart gallery + conversion + smart related.
    // Legacy v170 -> v1737 files remain for rollback only. Do not re-enable them.
    'includes/single-product-v1740.php',
    'includes/single-product-v1742-smart-gallery.php',
    'includes/single-product-v1740-final-polish.php',
    'includes/single-product-v1745-conversion.php',
    'includes/single-product-v1746-smart-related.php',

    // Product admin data-entry remains independent from frontend rendering.
    'includes/product-quick-specs-admin-v1723.php',
    'includes/product-quick-specs-admin-v1724.php',

    'includes/archive-muc-in-v140.php',
    'includes/archive-muc-in-v142.php',
    'includes/archive-muc-in-v144.php',
    'includes/archive-muc-in-v145.php',
    'includes/archive-muc-in-v146.php',

    // v1.8.3.1: final semantic H1 guard loaded after legacy Muc in modules.
    'includes/category-heading-hotfix-v1831.php',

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
    'includes/printer-test-library.php',
];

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
