<?php
/**
 * Step 5A.1: render the Thanh Duc footer on Flatsome's actual footer hook.
 *
 * The site uses Flatsome's global footer_block, so the legacy
 * flatsome_before_footer hook is skipped. Replace only Flatsome's page-footer
 * renderer while preserving the rest of the flatsome_footer callbacks.
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Keep Flatsome's page-level "Disable footer" setting working.
 */
function thanhduc_tools_render_footer_v1_on_flatsome_footer() {
    if (is_page()) {
        $page_footer = get_post_meta(get_queried_object_id(), '_footer', true);
        if ('disabled' === $page_footer) {
            return;
        }
    }

    thanhduc_tools_render_footer_v1();
}

/**
 * Flatsome registers flatsome_page_footer() on flatsome_footer at priority 10.
 * Run after theme setup so that callback already exists, then swap only that
 * renderer for our footer. Other callbacks such as back-to-top remain intact.
 */
function thanhduc_tools_install_footer_v1_render_path() {
    remove_action('flatsome_footer', 'flatsome_page_footer', 10);
    remove_action('flatsome_before_footer', 'thanhduc_tools_render_footer_v1', 5);

    add_action(
        'flatsome_footer',
        'thanhduc_tools_render_footer_v1_on_flatsome_footer',
        10
    );
}
add_action('after_setup_theme', 'thanhduc_tools_install_footer_v1_render_path', 100);
