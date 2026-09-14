<?php
/**
 * v1.7.2.4 - Quick Product Specs Admin fixes.
 *
 * - Show the detected taxonomy profile directly in the dropdown when there is no
 *   intentional manual override.
 * - Migrate the legacy/default "Sản phẩm khác" state back to taxonomy auto mode
 *   when the detected profile is more specific.
 * - Preserve a manual profile only after the editor actually changes the dropdown.
 * - Fix WooCommerce admin label/input floats inside the custom two-column grid.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_qs_v1724_is_product_editor')) {
    function thanhduc_qs_v1724_is_product_editor() {
        if (!is_admin() || !function_exists('get_current_screen')) {
            return false;
        }

        $screen = get_current_screen();
        return $screen && $screen->post_type === 'product' && in_array($screen->base, ['post', 'post-new'], true);
    }
}

/**
 * The v1.7.2.3 renderer still owns the form. This layer only fixes the admin UX
 * after that renderer has been printed, keeping the data path and attribute sync
 * stable.
 */
add_action('admin_footer', function () {
    if (!thanhduc_qs_v1724_is_product_editor()) {
        return;
    }
    ?>
    <style id="tdt-quick-specs-v1724-css">
        #tdt_quick_specs_product_data .tdt-qs-grid {
            align-items: start !important;
        }

        /* WooCommerce globally floats labels in product-data panels. Reset those
           rules inside our custom grid so labels stay above their own input. */
        #tdt_quick_specs_product_data .tdt-qs-field {
            float: none !important;
            width: auto !important;
            min-width: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            clear: none !important;
        }

        #tdt_quick_specs_product_data .tdt-qs-field > label {
            float: none !important;
            display: block !important;
            width: auto !important;
            max-width: none !important;
            margin: 0 0 6px !important;
            padding: 0 !important;
            line-height: 1.35 !important;
            font-weight: 700 !important;
            color: #334155 !important;
        }

        #tdt_quick_specs_product_data .tdt-qs-field > input[type="text"] {
            float: none !important;
            display: block !important;
            width: 100% !important;
            max-width: none !important;
            min-width: 0 !important;
            min-height: 38px !important;
            margin: 0 !important;
            box-sizing: border-box !important;
        }

        #tdt_quick_specs_product_data .tdt-qs-profile-box > label,
        #tdt_quick_specs_product_data .tdt-qs-paste > label {
            float: none !important;
            width: auto !important;
            margin-left: 0 !important;
            padding-left: 0 !important;
        }

        #tdt_quick_specs_product_data .tdt-qs-profile-box select {
            margin: 0 !important;
        }

        #tdt_quick_specs_product_data .tdt-qs-mode-line {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 6px;
            color: #64748b;
            font-size: 12px;
            line-height: 1.35;
        }

        #tdt_quick_specs_product_data .tdt-qs-mode-badge {
            display: inline-flex;
            align-items: center;
            min-height: 22px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #ecfdf3;
            color: #15803d;
            font-weight: 700;
        }

        #tdt_quick_specs_product_data .tdt-qs-mode-badge.is-manual {
            background: #fff7ed;
            color: #c2410c;
        }

        #tdt_quick_specs_product_data .tdt-qs-auto-reset {
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            color: #2271b1 !important;
            font-size: 12px !important;
            line-height: 1.35 !important;
            text-decoration: underline !important;
            cursor: pointer !important;
        }

        @media (max-width: 782px) {
            #tdt_quick_specs_product_data .tdt-qs-field > input[type="text"] {
                min-height: 40px !important;
            }
        }
    </style>

    <script id="tdt-quick-specs-v1724-js">
    (function(){
        var panel = document.getElementById('tdt_quick_specs_product_data');
        var profile = document.getElementById('tdt_qs_profile');
        if (!panel || !profile || profile.dataset.tdtV1724Ready === '1') {
            return;
        }

        profile.dataset.tdtV1724Ready = '1';

        var detected = panel.getAttribute('data-detected-profile') || 'default';
        var initial = profile.value || 'auto';

        /* v1.7.2.3 used "auto" as the no-override value. A few products could also
           inherit the legacy/default value. When taxonomy says something more
           specific, both states are treated as automatic. */
        var automatic = initial === 'auto' || (initial === 'default' && detected !== 'default');

        var mode = document.createElement('input');
        mode.type = 'hidden';
        mode.name = 'tdt_qs_profile_mode';
        mode.id = 'tdt_qs_profile_mode';
        mode.value = automatic ? 'auto' : 'manual';
        profile.insertAdjacentElement('afterend', mode);

        var profileBox = profile.closest('.tdt-qs-profile-box');
        var oldHint = profileBox ? profileBox.querySelector('small') : null;
        if (oldHint) {
            oldHint.style.display = 'none';
        }

        var modeLine = document.createElement('div');
        modeLine.className = 'tdt-qs-mode-line';
        modeLine.innerHTML = '<span class="tdt-qs-mode-badge"></span><button type="button" class="tdt-qs-auto-reset">Dùng tự động theo danh mục</button>';
        if (profileBox) {
            profileBox.appendChild(modeLine);
        }

        var badge = modeLine.querySelector('.tdt-qs-mode-badge');
        var reset = modeLine.querySelector('.tdt-qs-auto-reset');

        function optionLabel(value) {
            var option = [].slice.call(profile.options).filter(function(item){ return item.value === value; })[0];
            return option ? option.textContent.trim() : value;
        }

        function fireChange() {
            if (typeof Event === 'function') {
                profile.dispatchEvent(new Event('change', {bubbles:true}));
            } else {
                var event = document.createEvent('Event');
                event.initEvent('change', true, true);
                profile.dispatchEvent(event);
            }
        }

        function renderMode() {
            var isAuto = mode.value === 'auto';
            badge.classList.toggle('is-manual', !isAuto);
            badge.textContent = isAuto
                ? 'Tự động: ' + optionLabel(detected)
                : 'Thủ công: ' + optionLabel(profile.value);
            reset.style.display = isAuto ? 'none' : 'inline-block';
        }

        /* Display the actual detected group instead of making the editor stare at
           an abstract "Tự động" or the incorrect legacy "Sản phẩm khác" value. */
        if (automatic) {
            profile.value = detected;
            fireChange();
        }
        renderMode();

        profile.addEventListener('change', function(){
            mode.value = 'manual';
            renderMode();
        });

        reset.addEventListener('click', function(){
            mode.value = 'auto';
            profile.value = detected;
            fireChange();
            /* fireChange triggers the manual listener, so restore auto after it. */
            mode.value = 'auto';
            renderMode();
        });
    })();
    </script>
    <?php
}, 99);

/**
 * v1.7.2.3 saves the visible dropdown value at priority 40. If the editor is in
 * taxonomy-auto mode, remove that temporary profile meta afterwards so future
 * category changes keep updating the profile automatically.
 */
add_action('woocommerce_admin_process_product_object', function ($product) {
    if (!$product || !is_a($product, 'WC_Product')) {
        return;
    }

    if (!isset($_POST['thanhduc_qs_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['thanhduc_qs_nonce'])), 'thanhduc_qs_save')) {
        return;
    }

    if (!current_user_can('edit_post', $product->get_id())) {
        return;
    }

    $mode = isset($_POST['tdt_qs_profile_mode'])
        ? sanitize_key(wp_unslash($_POST['tdt_qs_profile_mode']))
        : '';

    if ($mode === 'auto') {
        $product->delete_meta_data('_tdt_qs_profile');
    }
}, 60);
