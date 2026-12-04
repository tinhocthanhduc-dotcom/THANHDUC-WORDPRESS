<?php
/**
 * v1.8.3.6 - Single Post UI.
 * Scope: public WordPress posts only.
 * Keeps the original post content, URL and query unchanged.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_is_single_post_v1836')) {
    function tdt_is_single_post_v1836() {
        return !is_admin() && is_singular('post') && !is_feed();
    }
}

add_filter('body_class', function ($classes) {
    if (tdt_is_single_post_v1836()) {
        $classes[] = 'tdt-single-post-v1836';
    }
    return array_values(array_unique($classes));
}, 96);

/**
 * Legacy child-theme markup uses a visible <p class="entry-title"> and then
 * appends a transparent H1 at the end of the article. Final HTML integrity
 * removes those legacy nodes. The canonical H1 is rendered server-side below
 * with the article content so it no longer depends on child-theme title markup.
 */
add_action('template_redirect', function () {
    if (!tdt_is_single_post_v1836()) {
        return;
    }

    ob_start(function ($html) {
        if (!is_string($html) || $html === '') {
            return $html;
        }

        $html = preg_replace(
            '/<p([^>]*class=["\'][^"\']*\bentry-title\b[^"\']*["\'][^>]*)>(.*?)<\/p>/is',
            '',
            $html,
            1
        ) ?: $html;

        $html = preg_replace(
            '/<h1\b[^>]*style=["\'][^"\']*(?:font-size\s*:\s*13px|color\s*:\s*#fff0)[^"\']*["\'][^>]*>.*?<\/h1>/is',
            '',
            $html,
            1
        ) ?: $html;

        return $html;
    });
}, 950);

add_action('wp_enqueue_scripts', function () {
    if (!tdt_is_single_post_v1836()) {
        return;
    }

    $css_rel  = 'assets/css/single-post-v1836.css';
    $css_path = THANHDUC_TOOLS_DIR . $css_rel;

    if (is_file($css_path)) {
        wp_enqueue_style(
            'thanhduc-single-post-v1836',
            THANHDUC_TOOLS_URL . $css_rel,
            [],
            substr(hash_file('sha256', $css_path) ?: (string) filemtime($css_path), 0, 12)
        );
    }
}, 340);

if (!function_exists('tdt_v1836_reading_minutes')) {
    function tdt_v1836_reading_minutes($post_id) {
        $content = (string) get_post_field('post_content', $post_id);
        $text    = trim(wp_strip_all_tags(strip_shortcodes($content)));
        if ($text === '') {
            return 1;
        }

        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $count = is_array($words) ? count($words) : 0;
        return max(1, (int) ceil($count / 220));
    }
}

if (!function_exists('tdt_v1836_meta_html')) {
    function tdt_v1836_meta_html($post_id) {
        $updated   = get_the_modified_date('d/m/Y', $post_id);
        $minutes   = tdt_v1836_reading_minutes($post_id);

        return '<div class="tdt-post-meta" aria-label="Thông tin bài viết">'
            . '<span class="tdt-post-meta__date">Cập nhật ' . esc_html($updated) . '</span>'
            . '<span class="tdt-post-meta__dot" aria-hidden="true">•</span>'
            . '<span class="tdt-post-meta__read">Khoảng ' . esc_html((string) $minutes) . ' phút đọc</span>'
            . '</div>';
    }
}

if (!function_exists('tdt_v1836_cta_html')) {
    function tdt_v1836_cta_html() {
        $phone_display = function_exists('tdt_v1747_company') ? tdt_v1747_company('phone_display', '0888 304 668') : '0888 304 668';
        $phone_digits  = function_exists('tdt_v1747_company') ? tdt_v1747_company('phone_digits', '0888304668') : '0888304668';
        $tech_display  = function_exists('tdt_v1747_company') ? tdt_v1747_company('tech_phone_display', '0888 799 559') : '0888 799 559';
        $zalo_url      = function_exists('tdt_v1747_company') ? tdt_v1747_company('zalo_url', 'https://zalo.me/0888304668') : 'https://zalo.me/0888304668';

        return '<aside class="tdt-post-cta" aria-label="Hỗ trợ từ Thành Đức">'
            . '<div class="tdt-post-cta__copy">'
            . '<span class="tdt-post-cta__eyebrow">THÀNH ĐỨC HỖ TRỢ</span>'
            . '<h2>Cần kiểm tra máy in hoặc chọn đúng mã mực?</h2>'
            . '<p>Gửi model máy hoặc tình trạng lỗi để được tư vấn nhanh. Hỗ trợ kỹ thuật: <strong>' . esc_html($tech_display) . '</strong>.</p>'
            . '</div>'
            . '<div class="tdt-post-cta__actions">'
            . '<a class="tdt-post-cta__btn tdt-post-cta__btn--primary" href="tel:' . esc_attr($phone_digits) . '">Gọi ' . esc_html($phone_display) . '</a>'
            . '<a class="tdt-post-cta__btn" href="' . esc_url($zalo_url) . '" target="_blank" rel="noopener">Zalo tư vấn</a>'
            . '<a class="tdt-post-cta__link" href="' . esc_url(home_url('/muc-in/')) . '">Xem mực in →</a>'
            . '</div>'
            . '</aside>';
    }
}

if (!function_exists('tdt_v1836_related_posts_html')) {
    function tdt_v1836_related_posts_html($post_id) {
        $category_ids = wp_get_post_categories($post_id, ['fields' => 'ids']);
        if (empty($category_ids)) {
            return '';
        }

        $query = new WP_Query([
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => 3,
            'post__not_in'        => [$post_id],
            'category__in'        => array_map('intval', $category_ids),
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
            'orderby'             => 'date',
            'order'               => 'DESC',
        ]);

        if (!$query->have_posts()) {
            wp_reset_postdata();
            return '';
        }

        $html = '<section class="tdt-post-related" aria-labelledby="tdt-post-related-title">'
            . '<div class="tdt-post-related__head">'
            . '<h2 id="tdt-post-related-title">Bài viết liên quan</h2>'
            . '<a href="' . esc_url(home_url('/goc-ky-thuat/')) . '">Xem thêm →</a>'
            . '</div>'
            . '<div class="tdt-post-related__grid">';

        while ($query->have_posts()) {
            $query->the_post();
            $related_id = get_the_ID();
            $permalink  = get_permalink($related_id);
            $title      = get_the_title($related_id);
            $excerpt    = wp_trim_words(wp_strip_all_tags(get_the_excerpt($related_id)), 18, '…');

            $html .= '<article class="tdt-post-related__card">';
            if (has_post_thumbnail($related_id)) {
                $html .= '<a class="tdt-post-related__image" href="' . esc_url($permalink) . '" tabindex="-1" aria-hidden="true">'
                    . get_the_post_thumbnail($related_id, 'medium_large', ['loading' => 'lazy'])
                    . '</a>';
            } else {
                $html .= '<a class="tdt-post-related__image tdt-post-related__image--empty" href="' . esc_url($permalink) . '" tabindex="-1" aria-hidden="true"><span>Thành Đức</span></a>';
            }

            $html .= '<div class="tdt-post-related__body">'
                . '<time datetime="' . esc_attr(get_the_date('c', $related_id)) . '">' . esc_html(get_the_date('d/m/Y', $related_id)) . '</time>'
                . '<h3><a href="' . esc_url($permalink) . '">' . esc_html($title) . '</a></h3>'
                . ($excerpt !== '' ? '<p>' . esc_html($excerpt) . '</p>' : '')
                . '<a class="tdt-post-related__more" href="' . esc_url($permalink) . '">Xem bài viết →</a>'
                . '</div></article>';
        }

        wp_reset_postdata();
        $html .= '</div></section>';
        return $html;
    }
}

add_filter('the_content', function ($content) {
    if (!tdt_is_single_post_v1836() || !is_main_query() || !in_the_loop()) {
        return $content;
    }

    $post_id = get_the_ID();
    if (!$post_id) {
        return $content;
    }

    static $rendered = [];
    if (isset($rendered[$post_id])) {
        return $content;
    }
    $rendered[$post_id] = true;

    $title = get_the_title($post_id);
    $title_html = $title !== ''
        ? '<h1 class="entry-title tdt-post-title">' . esc_html($title) . '</h1>'
        : '';

    return $title_html
        . tdt_v1836_meta_html($post_id)
        . '<div class="tdt-post-reading">' . $content . '</div>'
        . tdt_v1836_cta_html()
        . tdt_v1836_related_posts_html($post_id);
}, 80);
