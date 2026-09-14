<?php
/**
 * v1.6.0 - Multi-category rollout for the shared WooCommerce category framework.
 *
 * Adds high-value product families without duplicating the framework CSS/JS.
 * /muc-in/ intentionally remains on the approved v1.4.6 implementation.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('thanhduc_category_framework_configs', function ($configs) {
    $rollout = [
        'may-scan' => [
            'body_class' => 'tdt-cat-may-scan',
            'aria_label' => 'Danh mục máy scan',
            'eyebrow'    => 'Danh mục sản phẩm',
            'title'      => 'Máy Scan',
            'subtitle'   => 'Máy scan tài liệu · Scan 2 mặt · ADF · Chọn theo thương hiệu',
            'note_title' => 'Chọn đúng máy scan',
            'note_text'  => 'Tư vấn theo tốc độ & số trang mỗi ngày',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh máy scan theo hãng',
            'use_current_term_title' => true,
            'quick_items'=> [
                [
                    'label' => 'Scan HP',
                    'slugs' => ['may-scan-hp', 'scan-hp'],
                    'names' => ['Máy Scan HP', 'Máy scan HP', 'Scan HP'],
                ],
                [
                    'label' => 'Scan Epson',
                    'slugs' => ['may-scan-epson', 'scan-epson'],
                    'names' => ['Máy Scan Epson', 'Máy scan Epson', 'Scan Epson'],
                ],
                [
                    'label' => 'Scan Canon',
                    'slugs' => ['may-scan-canon', 'scan-canon'],
                    'names' => ['Máy Scan Canon', 'Máy scan Canon', 'Scan Canon'],
                ],
                [
                    'label' => 'Scan Brother',
                    'slugs' => ['may-scan-brother', 'scan-brother'],
                    'names' => ['Máy Scan Brother', 'Máy scan Brother', 'Scan Brother'],
                ],
            ],
        ],

        'may-in-cu' => [
            'body_class' => 'tdt-cat-may-in-cu',
            'aria_label' => 'Danh mục máy in cũ',
            'eyebrow'    => 'Máy in đã qua sử dụng',
            'title'      => 'Máy in cũ',
            'subtitle'   => 'Máy đã kiểm tra kỹ thuật · Giá tiết kiệm · Nhiều lựa chọn A4 và A3',
            'note_title' => 'Máy đã kiểm tra',
            'note_text'  => 'Tư vấn tình trạng & bảo hành trước khi mua',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh máy in cũ theo nhu cầu',
            'use_current_term_title' => true,
            'quick_items'=> [
                [
                    'label' => 'Máy in A3 cũ',
                    'slugs' => ['may-in-a3-cu'],
                    'names' => ['Máy in a3 cũ', 'Máy in A3 cũ'],
                ],
                [
                    'label' => 'Máy in A4 cũ',
                    'slugs' => ['may-in-a4-cu'],
                    'names' => ['Máy in a4 cũ', 'Máy in A4 cũ'],
                ],
                [
                    'label' => 'Máy đa năng cũ',
                    'slugs' => ['may-da-nang-cu', 'may-in-da-nang-cu'],
                    'names' => ['Máy đa năng cũ', 'Máy in đa năng cũ'],
                ],
                [
                    'label' => 'Laser màu cũ',
                    'slugs' => ['may-laser-mau-cu', 'may-in-laser-mau-cu'],
                    'names' => ['Máy laser màu cũ', 'Máy in laser màu cũ'],
                ],
            ],
        ],

        'linh-kien-may-in' => [
            'body_class' => 'tdt-cat-linh-kien-may-in',
            'aria_label' => 'Danh mục linh kiện máy in',
            'eyebrow'    => 'Linh kiện sửa chữa',
            'title'      => 'Linh kiện máy in',
            'subtitle'   => 'Cụm sấy · Bo nguồn · Formatter · Hộp quang · Linh kiện thay thế',
            'note_title' => 'Đúng linh kiện, đúng model',
            'note_text'  => 'Nên kiểm tra model máy trước khi đặt hàng',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh linh kiện máy in',
            'use_current_term_title' => true,
            'quick_items'=> [
                [
                    'label' => 'Cụm sấy',
                    'slugs' => ['cum-say'],
                    'names' => ['Cụm sấy'],
                ],
                [
                    'label' => 'Bo nguồn',
                    'slugs' => ['bo-nguon'],
                    'names' => ['Bo nguồn'],
                ],
                [
                    'label' => 'Formatter',
                    'slugs' => ['formatter'],
                    'names' => ['Formatter'],
                ],
                [
                    'label' => 'Hộp quang',
                    'slugs' => ['hop-quang'],
                    'names' => ['Hộp quang'],
                ],
                [
                    'label' => 'Bo ECU',
                    'slugs' => ['bo-ecu'],
                    'names' => ['Bo ecu', 'Bo ECU'],
                ],
                [
                    'label' => 'Bộ vỏ',
                    'slugs' => ['bo-vo'],
                    'names' => ['Bộ vỏ'],
                ],
            ],
        ],

        'linh-kien-hop-muc' => [
            'body_class' => 'tdt-cat-linh-kien-hop-muc',
            'aria_label' => 'Danh mục linh kiện hộp mực',
            'eyebrow'    => 'Vật tư hộp mực',
            'title'      => 'Linh kiện hộp mực',
            'subtitle'   => 'Drum · Gạt · Trục từ · Trục sạc · Chip và vật tư thay thế',
            'note_title' => 'Chọn đúng mã hộp mực',
            'note_text'  => 'Kiểm tra mã cartridge trước khi thay linh kiện',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh linh kiện hộp mực',
            'use_current_term_title' => true,
            'quick_items'=> [
                [
                    'label' => 'Trống Drum',
                    'slugs' => ['trong-drum-may-in', 'drum-may-in'],
                    'names' => ['Trống drum máy in', 'Trống Drum máy in'],
                ],
                [
                    'label' => 'Gạt mực',
                    'slugs' => ['gat-muc'],
                    'names' => ['Gạt mực'],
                ],
                [
                    'label' => 'Trục từ',
                    'slugs' => ['truc-tu'],
                    'names' => ['Trục từ'],
                ],
                [
                    'label' => 'Trục sạc',
                    'slugs' => ['truc-sac'],
                    'names' => ['Trục sạc'],
                ],
                [
                    'label' => 'Chip mực',
                    'slugs' => ['chip-muc', 'chip-hop-muc'],
                    'names' => ['Chip mực', 'Chip hộp mực'],
                ],
            ],
        ],

        'vat-tu-photocopy' => [
            'body_class' => 'tdt-cat-vat-tu-photocopy',
            'aria_label' => 'Danh mục vật tư photocopy',
            'eyebrow'    => 'Vật tư máy photocopy',
            'title'      => 'Vật tư PhotoCopy',
            'subtitle'   => 'Mực photocopy · Ống mực · Vật tư thay thế cho Canon, Xerox, Ricoh, Konica',
            'note_title' => 'Kiểm tra đúng mã mực',
            'note_text'  => 'Đối chiếu model máy PhotoCopy trước khi mua',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh vật tư photocopy',
            'use_current_term_title' => true,
            'quick_items'=> [
                [
                    'label' => 'Mực PhotoCopy',
                    'slugs' => ['muc-photocopy'],
                    'names' => ['Mực Photocopy', 'Mực PhotoCopy'],
                ],
            ],
        ],

        'may-in-bill-ma-vach' => [
            'body_class' => 'tdt-cat-may-in-bill-ma-vach',
            'aria_label' => 'Danh mục máy in bill và mã vạch',
            'eyebrow'    => 'Thiết bị bán hàng',
            'title'      => 'Máy in bill – Mã vạch',
            'subtitle'   => 'In hóa đơn · In tem nhãn · Máy in mã vạch cho cửa hàng và kho hàng',
            'note_title' => 'Chọn đúng khổ giấy',
            'note_text'  => 'Kiểm tra 58mm, 80mm hoặc khổ tem trước khi mua',
            'icon'       => 'printer',
            'quick_label'=> 'Chọn nhanh:',
            'quick_aria' => 'Chọn nhanh máy in bill và mã vạch',
            'use_current_term_title' => true,
            'quick_items'=> [
                [
                    'label' => 'HPRT',
                    'slugs' => ['may-in-hprt', 'hprt'],
                    'names' => ['HPRT', 'Máy in HPRT'],
                ],
                [
                    'label' => 'Xprinter',
                    'slugs' => ['may-in-xprinter', 'xprinter'],
                    'names' => ['Xprinter', 'Máy in Xprinter'],
                ],
                [
                    'label' => 'Zebra',
                    'slugs' => ['may-in-zebra', 'zebra'],
                    'names' => ['Zebra', 'Máy in Zebra'],
                ],
                [
                    'label' => 'Godex',
                    'slugs' => ['may-in-godex', 'godex'],
                    'names' => ['Godex', 'Máy in Godex'],
                ],
            ],
        ],
    ];

    /* Specific families first so they win if legacy taxonomy nesting is unusual. */
    return $rollout + $configs;
}, 20);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('thanhduc_category_framework_current')) {
        return;
    }

    $config = thanhduc_category_framework_current();
    if (!$config) {
        return;
    }

    $rollout_classes = [
        'tdt-cat-may-scan',
        'tdt-cat-may-in-cu',
        'tdt-cat-linh-kien-may-in',
        'tdt-cat-linh-kien-hop-muc',
        'tdt-cat-vat-tu-photocopy',
        'tdt-cat-may-in-bill-ma-vach',
    ];

    if (!in_array($config['body_class'] ?? '', $rollout_classes, true)) {
        return;
    }

    $css_rel = 'assets/css/product-category-framework-v160.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (!is_file($css_path)) {
        return;
    }

    $deps = ['thanhduc-product-category-framework'];
    if (wp_style_is('thanhduc-product-category-framework-v151', 'registered') || wp_style_is('thanhduc-product-category-framework-v151', 'enqueued')) {
        $deps[] = 'thanhduc-product-category-framework-v151';
    }

    wp_enqueue_style(
        'thanhduc-product-category-framework-v160',
        THANHDUC_TOOLS_URL . $css_rel,
        $deps,
        (string) filemtime($css_path)
    );
}, 250);
