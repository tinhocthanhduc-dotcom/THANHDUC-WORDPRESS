<?php
/**
 * Step 6R: homepage conversion polish.
 * - Refine product CTAs without changing catalogue density/layout.
 * - Add a compact mobile conversion dock for Call / Zalo / Cart.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page()) {
        return;
    }

    $css_rel  = 'assets/css/homepage-step6r-conversion.css';
    $js_rel   = 'assets/js/homepage-step6r-conversion.js';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    $js_path  = THANHDUC_TOOLS_DIR . $js_rel;
    $cart_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/gio-hang/');

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-homepage-step6r-conversion',
            THANHDUC_TOOLS_URL . $css_rel,
            ['thanhduc-homepage-step6p-cwv'],
            (string) filemtime($css_path)
        );
    }

    if (is_file($js_path)) {
        wp_enqueue_script(
            'thanhduc-homepage-step6r-conversion',
            THANHDUC_TOOLS_URL . $js_rel,
            ['thanhduc-homepage-step6j-product-cards'],
            (string) filemtime($js_path),
            true
        );

        wp_localize_script(
            'thanhduc-homepage-step6r-conversion',
            'tdtStep6R',
            [
                'zaloUrl' => 'https://zalo.me/0888304668',
                'phone'   => '0888304668',
                'cartUrl' => $cart_url,
            ]
        );
    }
}, 255);

function thanhduc_step6r_icon($name) {
    $icons = [
        'phone' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.2 3.5 4.7 5.1c-.8.5-1.1 1.5-.8 2.4 2 5.8 6.8 10.6 12.6 12.6.9.3 1.9 0 2.4-.8l1.6-2.5c.4-.7.3-1.6-.4-2.1l-3-2.2c-.6-.4-1.4-.4-1.9.1l-1.5 1.5a14 14 0 0 1-3.8-3.8l1.5-1.5c.5-.5.5-1.3.1-1.9l-2.2-3c-.5-.7-1.4-.8-2.1-.4Z"/></svg>',
        'chat'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A3.5 3.5 0 0 1 7.5 2h9A3.5 3.5 0 0 1 20 5.5v7a3.5 3.5 0 0 1-3.5 3.5H11l-4.8 4v-4.2A3.5 3.5 0 0 1 4 12.5Z"/><path d="M8 8h8M8 12h5"/></svg>',
        'cart'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.6L20 8H6"/><circle cx="10" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/></svg>',
    ];

    return isset($icons[$name]) ? $icons[$name] : '';
}

add_action('wp_footer', function () {
    if (!is_front_page()) {
        return;
    }

    $cart_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/gio-hang/');
    ?>
    <nav class="tdt-conversion-dock" aria-label="Liên hệ nhanh">
        <a class="tdt-conversion-dock__item tdt-conversion-dock__item--call" href="tel:0888304668" data-tdt-conversion="mobile-call">
            <span class="tdt-conversion-dock__icon"><?php echo thanhduc_step6r_icon('phone'); ?></span>
            <span>Gọi ngay</span>
        </a>
        <a class="tdt-conversion-dock__item tdt-conversion-dock__item--zalo" href="https://zalo.me/0888304668" target="_blank" rel="noopener" data-tdt-conversion="mobile-zalo">
            <span class="tdt-conversion-dock__icon"><?php echo thanhduc_step6r_icon('chat'); ?></span>
            <span>Zalo</span>
        </a>
        <a class="tdt-conversion-dock__item tdt-conversion-dock__item--cart" href="<?php echo esc_url($cart_url); ?>" data-tdt-conversion="mobile-cart">
            <span class="tdt-conversion-dock__icon"><?php echo thanhduc_step6r_icon('cart'); ?></span>
            <span>Giỏ hàng</span>
        </a>
    </nav>
    <?php
}, 40);
