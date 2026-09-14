<?php
/**
 * v1.7.2.3 - Quick Product Specs Admin.
 *
 * Adds a fast data-entry panel to WooCommerce product data and syncs the values
 * to local WooCommerce attributes without touching variation/taxonomy attributes.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_qs_field_definitions')) {
    function thanhduc_qs_field_definitions() {
        return [
            'product_code' => [
                'label' => 'Mã sản phẩm',
                'aliases' => ['mã sản phẩm', 'mã sp', 'mã mực', 'mã máy', 'model'],
            ],
            'capacity' => [
                'label' => 'Dung lượng',
                'aliases' => ['dung lượng', 'dung tích', 'hiệu suất', 'số trang', 'số lượng trang in'],
            ],
            'compatible' => [
                'label' => 'Máy tương thích',
                'aliases' => ['máy tương thích', 'máy dùng', 'dùng cho', 'máy sử dụng', 'tương thích'],
            ],
            'type' => [
                'label' => 'Loại',
                'aliases' => ['loại', 'loại mực', 'loại sản phẩm', 'loại máy', 'công nghệ in'],
            ],
            'origin' => [
                'label' => 'Xuất xứ',
                'aliases' => ['xuất xứ'],
            ],
            'color' => [
                'label' => 'Màu',
                'aliases' => ['màu', 'màu mực'],
            ],
            'functions' => [
                'label' => 'Chức năng',
                'aliases' => ['chức năng'],
            ],
            'speed' => [
                'label' => 'Tốc độ',
                'aliases' => ['tốc độ', 'tốc độ in', 'tốc độ scan'],
            ],
            'paper_size' => [
                'label' => 'Khổ giấy',
                'aliases' => ['khổ giấy', 'khổ scan'],
            ],
            'connection' => [
                'label' => 'Kết nối',
                'aliases' => ['kết nối', 'giao tiếp'],
            ],
            'warranty' => [
                'label' => 'Bảo hành',
                'aliases' => ['bảo hành'],
            ],
        ];
    }
}

if (!function_exists('thanhduc_qs_profiles')) {
    function thanhduc_qs_profiles() {
        return [
            'ink' => [
                'label' => 'Mực in',
                'fields' => ['product_code', 'capacity', 'compatible', 'type', 'origin', 'color'],
            ],
            'printer' => [
                'label' => 'Máy in',
                'fields' => ['product_code', 'functions', 'speed', 'paper_size', 'connection', 'warranty'],
            ],
            'scanner' => [
                'label' => 'Máy scan',
                'fields' => ['product_code', 'speed', 'paper_size', 'connection', 'functions', 'warranty'],
            ],
            'parts' => [
                'label' => 'Linh kiện / vật tư',
                'fields' => ['product_code', 'compatible', 'type', 'origin', 'warranty'],
            ],
            'default' => [
                'label' => 'Sản phẩm khác',
                'fields' => ['product_code', 'type', 'capacity', 'compatible', 'connection', 'warranty'],
            ],
        ];
    }
}

if (!function_exists('thanhduc_qs_normalize')) {
    function thanhduc_qs_normalize($value) {
        $value = remove_accents(wp_strip_all_tags((string) $value));
        $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value);
        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}

if (!function_exists('thanhduc_qs_detect_profile')) {
    function thanhduc_qs_detect_profile($product_id) {
        $product_id = (int) $product_id;
        if (!$product_id) {
            return 'default';
        }

        $terms = wp_get_post_terms($product_id, 'product_cat');
        if (is_wp_error($terms) || !$terms) {
            return 'default';
        }

        $slugs = [];
        foreach ($terms as $term) {
            $slugs[] = (string) $term->slug;
            foreach ((array) get_ancestors((int) $term->term_id, 'product_cat', 'taxonomy') as $ancestor_id) {
                $ancestor = get_term((int) $ancestor_id, 'product_cat');
                if ($ancestor && !is_wp_error($ancestor)) {
                    $slugs[] = (string) $ancestor->slug;
                }
            }
        }

        $groups = [
            'ink' => [
                'muc-in', 'muc-chinh-hang', 'muc-gia-re', 'muc-nap-chai',
                'muc-thuong-hieu', 'muc-inkviet', 'muc-in-inkmax',
            ],
            'printer' => [
                'may-in', 'may-in-cu', 'may-in-kho-a0', 'may-in-the-nhua',
                'may-in-bill-ma-vach',
            ],
            'scanner' => ['may-scan', 'may-scan-tai-lieu'],
            'parts' => ['linh-kien-may-in', 'linh-kien-hop-muc', 'vat-tu-photocopy'],
        ];

        foreach ($groups as $profile => $group_slugs) {
            if (array_intersect($slugs, $group_slugs)) {
                return $profile;
            }
        }

        return 'default';
    }
}

if (!function_exists('thanhduc_qs_label_to_key')) {
    function thanhduc_qs_label_to_key($label) {
        $needle = thanhduc_qs_normalize($label);
        foreach (thanhduc_qs_field_definitions() as $key => $definition) {
            $candidates = array_merge([$definition['label']], (array) $definition['aliases']);
            foreach ($candidates as $candidate) {
                if ($needle === thanhduc_qs_normalize($candidate)) {
                    return $key;
                }
            }
        }
        return '';
    }
}

if (!function_exists('thanhduc_qs_existing_values')) {
    function thanhduc_qs_existing_values($product) {
        $values = [];
        $definitions = thanhduc_qs_field_definitions();

        if (!$product || !is_a($product, 'WC_Product')) {
            return $values;
        }

        foreach ($definitions as $key => $definition) {
            $stored = (string) $product->get_meta('_tdt_qs_' . $key, true);
            if ($stored !== '') {
                $values[$key] = $stored;
            }
        }

        foreach ((array) $product->get_attributes() as $attribute) {
            if (!is_a($attribute, 'WC_Product_Attribute')) {
                continue;
            }

            $name = $attribute->get_name();
            $label = $attribute->is_taxonomy() && function_exists('wc_attribute_label')
                ? wc_attribute_label($name, $product)
                : $name;
            $key = thanhduc_qs_label_to_key($label);
            if (!$key || !empty($values[$key])) {
                continue;
            }

            if ($attribute->is_taxonomy() && function_exists('wc_get_product_terms')) {
                $options = wc_get_product_terms($product->get_id(), $name, ['fields' => 'names']);
            } else {
                $options = $attribute->get_options();
            }

            $value = trim(implode(', ', array_map('strval', (array) $options)));
            if ($value !== '') {
                $values[$key] = $value;
            }
        }

        // Backfill legacy products from the old short-description spec format.
        if (function_exists('thanhduc_single_product_v171_excerpt_specs')) {
            $parsed = thanhduc_single_product_v171_excerpt_specs($product->get_short_description());
            foreach ((array) ($parsed['specs'] ?? []) as $label => $value) {
                $key = thanhduc_qs_label_to_key($label);
                if ($key && empty($values[$key])) {
                    $values[$key] = (string) $value;
                }
            }
        }

        return $values;
    }
}

add_filter('woocommerce_product_data_tabs', function ($tabs) {
    $tabs['tdt_quick_specs'] = [
        'label' => 'Thông tin nhanh',
        'target' => 'tdt_quick_specs_product_data',
        'class' => ['show_if_simple', 'show_if_variable'],
        'priority' => 24,
    ];
    return $tabs;
}, 40);

add_action('woocommerce_product_data_panels', function () {
    global $post;

    $product_id = $post ? (int) $post->ID : 0;
    $product = $product_id && function_exists('wc_get_product') ? wc_get_product($product_id) : null;
    $profiles = thanhduc_qs_profiles();
    $definitions = thanhduc_qs_field_definitions();
    $detected = thanhduc_qs_detect_profile($product_id);
    $saved_profile = $product ? (string) $product->get_meta('_tdt_qs_profile', true) : '';
    $selected_profile = isset($profiles[$saved_profile]) ? $saved_profile : 'auto';
    $values = thanhduc_qs_existing_values($product);

    $field_profiles = [];
    foreach ($profiles as $profile_key => $profile) {
        foreach ($profile['fields'] as $field_key) {
            $field_profiles[$field_key][] = $profile_key;
        }
    }

    wp_nonce_field('thanhduc_qs_save', 'thanhduc_qs_nonce');
    ?>
    <div id="tdt_quick_specs_product_data" class="panel woocommerce_options_panel hidden" data-detected-profile="<?php echo esc_attr($detected); ?>">
        <div class="tdt-qs-wrap">
            <div class="tdt-qs-head">
                <div>
                    <h3>Thông tin nhanh sản phẩm</h3>
                    <p>Nhập tại đây để tự đồng bộ sang WooCommerce Attributes và hiển thị ngoài trang sản phẩm.</p>
                </div>
                <div class="tdt-qs-profile-box">
                    <label for="tdt_qs_profile">Nhóm sản phẩm</label>
                    <select id="tdt_qs_profile" name="tdt_qs_profile">
                        <option value="auto" <?php selected($selected_profile, 'auto'); ?>>Tự động theo danh mục</option>
                        <?php foreach ($profiles as $profile_key => $profile) : ?>
                            <option value="<?php echo esc_attr($profile_key); ?>" <?php selected($selected_profile, $profile_key); ?>><?php echo esc_html($profile['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small>Tự động đang nhận: <strong><?php echo esc_html($profiles[$detected]['label'] ?? 'Sản phẩm khác'); ?></strong></small>
                </div>
            </div>

            <div class="tdt-qs-paste">
                <label for="tdt_qs_paste"><strong>Dán nhanh</strong> <span>— mỗi dòng theo dạng “Tên: Giá trị”</span></label>
                <div class="tdt-qs-paste-row">
                    <textarea id="tdt_qs_paste" rows="4" placeholder="Mã sản phẩm: Epson 057&#10;Dung lượng: 70ml&#10;Máy tương thích: Epson L8050, Epson L18050&#10;Xuất xứ: Epson"></textarea>
                    <button type="button" class="button button-secondary" id="tdt_qs_parse">Tự điền</button>
                </div>
                <div id="tdt_qs_parse_status" aria-live="polite"></div>
            </div>

            <div class="tdt-qs-grid">
                <?php foreach ($definitions as $key => $definition) :
                    $profiles_for_field = implode(',', $field_profiles[$key] ?? ['default']);
                    $value = $values[$key] ?? '';
                ?>
                    <div class="tdt-qs-field" data-profiles="<?php echo esc_attr($profiles_for_field); ?>">
                        <label for="tdt_qs_<?php echo esc_attr($key); ?>"><?php echo esc_html($definition['label']); ?></label>
                        <input
                            type="text"
                            id="tdt_qs_<?php echo esc_attr($key); ?>"
                            name="tdt_qs[<?php echo esc_attr($key); ?>]"
                            value="<?php echo esc_attr($value); ?>"
                            data-key="<?php echo esc_attr($key); ?>"
                            autocomplete="off"
                        >
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="tdt-qs-note">
                <strong>Lưu ý:</strong> các thuộc tính dùng cho biến thể (ví dụ Phân loại BK/C/M/Y) vẫn quản lý ở tab <strong>Các thuộc tính / Biến thể</strong>. Khối này không sửa hoặc xóa thuộc tính biến thể.
            </div>
        </div>
    </div>

    <style>
        #woocommerce-product-data ul.wc-tabs li.tdt_quick_specs_options a::before{content:"\f118";font-family:dashicons}
        .tdt-qs-wrap{padding:18px 20px 22px;color:#1f2937}
        .tdt-qs-head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;padding:0 0 16px;border-bottom:1px solid #e5e7eb}
        .tdt-qs-head h3{margin:0 0 5px;font-size:17px;color:#102a4c}
        .tdt-qs-head p{margin:0;color:#64748b}
        .tdt-qs-profile-box{min-width:260px}
        .tdt-qs-profile-box label{display:block;margin-bottom:5px;font-weight:700}
        .tdt-qs-profile-box select{width:100%;max-width:none}
        .tdt-qs-profile-box small{display:block;margin-top:5px;color:#64748b}
        .tdt-qs-paste{margin:16px 0;padding:14px;border:1px solid #dbe4ef;border-radius:8px;background:#f8fafc}
        .tdt-qs-paste label{display:block;margin-bottom:7px}.tdt-qs-paste label span{font-weight:400;color:#64748b}
        .tdt-qs-paste-row{display:flex;align-items:flex-start;gap:10px}
        .tdt-qs-paste textarea{width:100%;min-height:88px;resize:vertical}
        .tdt-qs-paste .button{min-width:90px;height:36px}
        #tdt_qs_parse_status{margin-top:6px;font-size:12px;font-weight:600;color:#15803d}
        .tdt-qs-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px}
        .tdt-qs-field label{display:block;margin-bottom:5px;font-weight:700;color:#334155}
        .tdt-qs-field input{width:100%;min-height:36px}
        .tdt-qs-field.is-hidden{display:none!important}
        .tdt-qs-note{margin-top:16px;padding:10px 12px;border-left:3px solid #2271b1;background:#f6f7f7;color:#50575e}
        @media(max-width:782px){.tdt-qs-head{display:block}.tdt-qs-profile-box{min-width:0;margin-top:12px}.tdt-qs-grid{grid-template-columns:1fr}.tdt-qs-paste-row{display:block}.tdt-qs-paste .button{margin-top:8px}}
    </style>

    <script>
    (function(){
        var panel=document.getElementById('tdt_quick_specs_product_data');
        if(!panel){return;}
        var profile=document.getElementById('tdt_qs_profile');
        var detected=panel.getAttribute('data-detected-profile')||'default';
        var fields=[].slice.call(panel.querySelectorAll('.tdt-qs-field'));
        var aliases=<?php echo wp_json_encode((function () use ($definitions) {
            $map = [];
            foreach ($definitions as $key => $definition) {
                foreach (array_merge([$definition['label']], (array) $definition['aliases']) as $alias) {
                    $normalized = thanhduc_qs_normalize($alias);
                    if ($normalized !== '') {
                        $map[$normalized] = $key;
                    }
                }
            }
            return $map;
        })()); ?>;

        function normalize(value){
            return (value||'').toString().normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,' ').replace(/\s+/g,' ').trim();
        }

        function activeProfile(){
            return profile.value==='auto' ? detected : profile.value;
        }

        function refresh(){
            var current=activeProfile();
            fields.forEach(function(field){
                var list=(field.getAttribute('data-profiles')||'').split(',');
                field.classList.toggle('is-hidden',list.indexOf(current)===-1);
            });
        }

        profile.addEventListener('change',refresh);
        refresh();

        var parseButton=document.getElementById('tdt_qs_parse');
        var paste=document.getElementById('tdt_qs_paste');
        var status=document.getElementById('tdt_qs_parse_status');
        parseButton.addEventListener('click',function(){
            var count=0;
            (paste.value||'').split(/\r?\n/).forEach(function(line){
                line=line.replace(/^[\s\-–—•♦]+/,'').trim();
                if(!line){return;}
                var match=line.match(/^([^:=：]{2,50})\s*[:=：]\s*(.+)$/);
                if(!match){return;}
                var key=aliases[normalize(match[1])];
                if(!key){return;}
                var input=panel.querySelector('[data-key="'+key+'"]');
                if(input){input.value=match[2].trim();count++;}
            });
            status.textContent=count ? 'Đã tự điền '+count+' trường.' : 'Chưa nhận diện được dòng nào. Hãy dùng dạng “Tên: Giá trị”.';
            if(count){setTimeout(function(){status.textContent='';},3500);}
        });
    })();
    </script>
    <?php
});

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

    $profiles = thanhduc_qs_profiles();
    $definitions = thanhduc_qs_field_definitions();
    $posted_profile = isset($_POST['tdt_qs_profile']) ? sanitize_key(wp_unslash($_POST['tdt_qs_profile'])) : 'auto';
    $profile_to_store = isset($profiles[$posted_profile]) ? $posted_profile : '';

    if ($profile_to_store) {
        $product->update_meta_data('_tdt_qs_profile', $profile_to_store);
    } else {
        $product->delete_meta_data('_tdt_qs_profile');
    }

    $posted = isset($_POST['tdt_qs']) && is_array($_POST['tdt_qs']) ? wp_unslash($_POST['tdt_qs']) : [];
    $clean = [];
    foreach ($definitions as $key => $definition) {
        $value = isset($posted[$key]) ? sanitize_text_field((string) $posted[$key]) : '';
        $clean[$key] = $value;
        if ($value !== '') {
            $product->update_meta_data('_tdt_qs_' . $key, $value);
        } else {
            $product->delete_meta_data('_tdt_qs_' . $key);
        }
    }

    // Preserve every unrelated attribute and every taxonomy/variation attribute.
    $attributes = (array) $product->get_attributes();
    $max_position = -1;
    foreach ($attributes as $attribute) {
        if (is_a($attribute, 'WC_Product_Attribute')) {
            $max_position = max($max_position, (int) $attribute->get_position());
        }
    }

    foreach ($definitions as $key => $definition) {
        $label = $definition['label'];
        $target_key = '';
        $target_attribute = null;

        foreach ($attributes as $attribute_key => $attribute) {
            if (!is_a($attribute, 'WC_Product_Attribute')) {
                continue;
            }

            $attribute_name = $attribute->get_name();
            $attribute_label = $attribute->is_taxonomy() && function_exists('wc_attribute_label')
                ? wc_attribute_label($attribute_name, $product)
                : $attribute_name;

            if (thanhduc_qs_label_to_key($attribute_label) !== $key) {
                continue;
            }

            // Never mutate taxonomy/global attributes or variation-driving attributes.
            if ($attribute->is_taxonomy() || $attribute->get_variation()) {
                $target_key = '__protected__';
                break;
            }

            $target_key = (string) $attribute_key;
            $target_attribute = $attribute;
            break;
        }

        $value = $clean[$key];

        if ($target_key === '__protected__') {
            // Quick value remains in product meta; protected Woo attributes stay untouched.
            continue;
        }

        if ($value === '') {
            if ($target_key !== '' && isset($attributes[$target_key])) {
                unset($attributes[$target_key]);
            }
            continue;
        }

        if (!$target_attribute) {
            $target_attribute = new WC_Product_Attribute();
            $target_attribute->set_id(0);
            $target_attribute->set_name($label);
            $target_attribute->set_position(++$max_position);
            $target_attribute->set_visible(true);
            $target_attribute->set_variation(false);
            $target_key = sanitize_title($label);
        }

        $target_attribute->set_options([$value]);
        $target_attribute->set_visible(true);
        $target_attribute->set_variation(false);
        $attributes[$target_key] = $target_attribute;
    }

    $product->set_attributes($attributes);
}, 40);
