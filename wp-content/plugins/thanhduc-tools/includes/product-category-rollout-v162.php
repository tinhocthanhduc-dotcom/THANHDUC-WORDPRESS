<?php
/**
 * v1.6.2 - Extend the shared category framework to the full Mực in subtree
 * (without touching the approved /muc-in/ root) and remaining high-value
 * catalogue categories.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('thanhduc_category_framework_configs', function ($configs) {
    $rollout = [
        /* Direct branded/standalone Mực in branches first, so they win before broader roots. */
        'muc-inkviet' => [
            'body_class' => 'tdt-cat-muc-inkviet',
            'aria_label' => 'Danh mục mực InkViet',
            'eyebrow'    => 'Mực in tương thích',
            'title'      => 'Mực InkViet',
            'subtitle'   => 'Hộp mực tương thích · Nhiều mã phổ biến · Tối ưu chi phí in ấn',
            'note_title' => 'Chọn đúng mã mực',
            'note_text'  => 'Đối chiếu model máy trước khi đặt hàng',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh nhóm mực in',
            'use_current_term_title' => true,
            'quick_items'=> [
                ['label' => 'Mực thương hiệu', 'slugs' => ['muc-thuong-hieu'], 'names' => ['Mực thương hiệu']],
                ['label' => 'Mực in rẻ', 'slugs' => ['muc-gia-re'], 'names' => ['Mực in rẻ']],
                ['label' => 'Mực chính hãng', 'slugs' => ['muc-chinh-hang'], 'names' => ['Mực chính hãng']],
            ],
        ],

        'muc-in-inkmax' => [
            'body_class' => 'tdt-cat-muc-inkmax',
            'aria_label' => 'Danh mục mực InkMax',
            'eyebrow'    => 'Mực in tương thích',
            'title'      => 'Mực InkMax',
            'subtitle'   => 'Hộp mực tương thích · Nhiều mã HP, Canon · Phù hợp nhu cầu văn phòng',
            'note_title' => 'Kiểm tra đúng mã',
            'note_text'  => 'Hỗ trợ đối chiếu theo model máy in',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh nhóm mực in',
            'use_current_term_title' => true,
            'quick_items'=> [
                ['label' => 'Mực thương hiệu', 'slugs' => ['muc-thuong-hieu'], 'names' => ['Mực thương hiệu']],
                ['label' => 'Mực InkViet', 'slugs' => ['muc-inkviet'], 'names' => ['Mực InkViet']],
                ['label' => 'Mực in rẻ', 'slugs' => ['muc-gia-re'], 'names' => ['Mực in rẻ']],
            ],
        ],

        'muc-chinh-hang' => [
            'body_class' => 'tdt-cat-muc-chinh-hang',
            'aria_label' => 'Danh mục mực chính hãng',
            'eyebrow'    => 'Mực in chính hãng',
            'title'      => 'Mực chính hãng',
            'subtitle'   => 'HP · Canon · Brother · Epson · Xerox · Panasonic · Chọn đúng theo hãng',
            'note_title' => 'Đúng hãng, đúng mã',
            'note_text'  => 'Hỗ trợ kiểm tra cartridge theo model máy',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh mực chính hãng theo thương hiệu',
            'use_current_term_title' => true,
            'quick_items'=> [
                ['label' => 'Mực HP', 'slugs' => ['muc-hp', 'muc-in-hp'], 'names' => ['Mực hp', 'Mực HP']],
                ['label' => 'Mực Canon', 'slugs' => ['muc-canon', 'muc-in-canon'], 'names' => ['Mực in canon', 'Mực Canon']],
                ['label' => 'Mực Brother', 'slugs' => ['muc-in-brother', 'muc-brother'], 'names' => ['Mực in brother', 'Mực Brother']],
                ['label' => 'Mực Epson', 'slugs' => ['muc-in-epson', 'muc-epson'], 'names' => ['Mực in epson', 'Mực Epson']],
                ['label' => 'Mực Xerox', 'slugs' => ['muc-in-xerox', 'muc-xerox'], 'names' => ['Mực in Xerox', 'Mực Xerox']],
                ['label' => 'Mực Panasonic', 'slugs' => ['muc-in-panasonic', 'muc-panasonic'], 'names' => ['Mực in panasonic', 'Mực Panasonic']],
                ['label' => 'Mực Pantum', 'slugs' => ['muc-may-pantum', 'muc-pantum'], 'names' => ['Mực máy Pantum', 'Mực Pantum']],
            ],
        ],

        'muc-gia-re' => [
            'body_class' => 'tdt-cat-muc-gia-re',
            'aria_label' => 'Danh mục mực in giá rẻ',
            'eyebrow'    => 'Mực in tương thích',
            'title'      => 'Mực in rẻ',
            'subtitle'   => 'Mực HP · Brother · Canon · Laser màu · Hộp mực A3',
            'note_title' => 'Tối ưu chi phí in',
            'note_text'  => 'Chọn theo đúng mã mực và model máy',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh mực in giá rẻ',
            'use_current_term_title' => true,
            'quick_items'=> [
                ['label' => 'Mực HP rẻ', 'slugs' => ['muc-hp-gia-re'], 'names' => ['Mực in HP rẻ', 'Mực HP rẻ']],
                ['label' => 'Mực Brother rẻ', 'slugs' => ['muc-brother-re'], 'names' => ['Mực Brother rẻ']],
                ['label' => 'Mực Canon rẻ', 'slugs' => ['muc-canon-re'], 'names' => ['Mực canon rẻ', 'Mực Canon rẻ']],
                ['label' => 'Laser màu', 'slugs' => ['muc-in-laser-mau'], 'names' => ['Mực in Laser Màu', 'Mực in laser màu']],
                ['label' => 'Mực máy in A3', 'slugs' => ['muc-in-may-a3'], 'names' => ['Mực máy in A3']],
            ],
        ],

        'muc-nap-chai' => [
            'body_class' => 'tdt-cat-muc-nap-chai',
            'aria_label' => 'Danh mục mực nạp chai',
            'eyebrow'    => 'Mực nạp máy in',
            'title'      => 'Mực nạp chai',
            'subtitle'   => 'Mực nạp laser và mực phun · Chọn đúng loại mực theo dòng máy',
            'note_title' => 'Đúng loại mực nạp',
            'note_text'  => 'Không dùng lẫn mực giữa các dòng máy',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh nhóm mực in',
            'use_current_term_title' => true,
            'quick_items'=> [
                ['label' => 'Mực in rẻ', 'slugs' => ['muc-gia-re'], 'names' => ['Mực in rẻ']],
                ['label' => 'Mực chính hãng', 'slugs' => ['muc-chinh-hang'], 'names' => ['Mực chính hãng']],
                ['label' => 'Mực thương hiệu', 'slugs' => ['muc-thuong-hieu'], 'names' => ['Mực thương hiệu']],
            ],
        ],

        'muc-thuong-hieu' => [
            'body_class' => 'tdt-cat-muc-thuong-hieu',
            'aria_label' => 'Danh mục mực thương hiệu',
            'eyebrow'    => 'Mực in thương hiệu',
            'title'      => 'Mực thương hiệu',
            'subtitle'   => 'Mực tương thích có thương hiệu · Cân bằng chất lượng và chi phí',
            'note_title' => 'Chọn theo nhu cầu',
            'note_text'  => 'Kiểm tra mã hộp mực trước khi đặt hàng',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh mực in thương hiệu',
            'use_current_term_title' => true,
            'quick_items'=> [
                ['label' => 'Mực InkViet', 'slugs' => ['muc-inkviet'], 'names' => ['Mực InkViet']],
                ['label' => 'Mực InkMax', 'slugs' => ['muc-in-inkmax', 'muc-inkmax'], 'names' => ['Mực in InkMax', 'Mực InkMax']],
                ['label' => 'Mực in rẻ', 'slugs' => ['muc-gia-re'], 'names' => ['Mực in rẻ']],
            ],
        ],

        /* Remaining product catalogue roots visible on the current site. */
        'giay-in-van-phong-pham' => [
            'body_class' => 'tdt-cat-giay-vpp',
            'aria_label' => 'Danh mục giấy in và văn phòng phẩm',
            'eyebrow'    => 'Vật tư văn phòng',
            'title'      => 'Giấy in – Văn phòng phẩm',
            'subtitle'   => 'Giấy in · Vật tư văn phòng · Sản phẩm phục vụ in ấn hằng ngày',
            'note_title' => 'Chọn đúng khổ giấy',
            'note_text'  => 'A4, A5, A3 và các loại giấy chuyên dụng',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh giấy in và văn phòng phẩm',
            'use_current_term_title' => true,
            'quick_items'=> [],
        ],

        'may-in-kho-a0' => [
            'body_class' => 'tdt-cat-may-in-a0',
            'aria_label' => 'Danh mục máy in khổ A0',
            'eyebrow'    => 'Máy in khổ lớn',
            'title'      => 'Máy in khổ A0',
            'subtitle'   => 'Máy in bản vẽ · Khổ lớn · Phù hợp kỹ thuật, xây dựng và thiết kế',
            'note_title' => 'Chọn theo khổ & nhu cầu',
            'note_text'  => 'Tư vấn theo loại bản vẽ và sản lượng in',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh máy in khổ A0',
            'use_current_term_title' => true,
            'quick_items'=> [],
        ],

        'may-in-the-nhua' => [
            'body_class' => 'tdt-cat-may-in-the-nhua',
            'aria_label' => 'Danh mục máy in thẻ nhựa',
            'eyebrow'    => 'Máy in thẻ PVC',
            'title'      => 'Máy in thẻ nhựa',
            'subtitle'   => 'In thẻ nhân viên · Thẻ thành viên · Thẻ PVC một mặt và hai mặt',
            'note_title' => 'Chọn đúng công nghệ in',
            'note_text'  => 'Tư vấn theo sản lượng và yêu cầu in thẻ',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh máy in thẻ nhựa',
            'use_current_term_title' => true,
            'quick_items'=> [],
        ],

        'thiet-bi-tin-hoc' => [
            'body_class' => 'tdt-cat-thiet-bi-tin-hoc',
            'aria_label' => 'Danh mục thiết bị tin học',
            'eyebrow'    => 'Thiết bị công nghệ',
            'title'      => 'Thiết bị tin học',
            'subtitle'   => 'Phụ kiện và thiết bị tin học phục vụ văn phòng, cửa hàng và doanh nghiệp',
            'note_title' => 'Chọn đúng thiết bị',
            'note_text'  => 'Kiểm tra chuẩn kết nối và nhu cầu sử dụng',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh thiết bị tin học',
            'use_current_term_title' => true,
            'quick_items'=> [
                ['label' => 'Chuột máy tính', 'slugs' => ['chuot-may-tinh'], 'names' => ['Chuột máy tính']],
            ],
        ],
    ];

    /* Do not add a `muc-in` root config: /muc-in/ stays pinned to v1.4.6. */
    return $rollout + $configs;
}, 30);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('thanhduc_category_framework_current')) {
        return;
    }

    $config = thanhduc_category_framework_current();
    if (!$config) {
        return;
    }

    $classes = [
        'tdt-cat-muc-inkviet',
        'tdt-cat-muc-inkmax',
        'tdt-cat-muc-chinh-hang',
        'tdt-cat-muc-gia-re',
        'tdt-cat-muc-nap-chai',
        'tdt-cat-muc-thuong-hieu',
        'tdt-cat-giay-vpp',
        'tdt-cat-may-in-a0',
        'tdt-cat-may-in-the-nhua',
        'tdt-cat-thiet-bi-tin-hoc',
    ];

    if (!in_array($config['body_class'] ?? '', $classes, true)) {
        return;
    }

    $css_rel = 'assets/css/product-category-framework-v162.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;
    if (!is_file($css_path)) {
        return;
    }

    $deps = ['thanhduc-product-category-framework'];
    if (wp_style_is('thanhduc-product-category-framework-v151', 'registered') || wp_style_is('thanhduc-product-category-framework-v151', 'enqueued')) {
        $deps[] = 'thanhduc-product-category-framework-v151';
    }

    wp_enqueue_style(
        'thanhduc-product-category-framework-v162',
        THANHDUC_TOOLS_URL . $css_rel,
        $deps,
        (string) filemtime($css_path)
    );
}, 252);
