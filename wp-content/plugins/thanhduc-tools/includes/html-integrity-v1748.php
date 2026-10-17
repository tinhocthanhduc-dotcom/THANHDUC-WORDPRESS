<?php
/**
 * v1.7.4.8 - Targeted final-HTML integrity repair.
 *
 * The active theme stack rewrites selected heading markup late in the response
 * pipeline. Repair only known Thành Đức/theme title patterns at the final HTML
 * boundary; do not touch arbitrary page content.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('tdt_v1748_repair_heading_markup')) {
    function tdt_v1748_repair_heading_markup($html) {
        if (!is_string($html) || $html === '') {
            return $html;
        }

        // v1.8.3.5: normalize only the exact Flatsome category archive title.
        if (function_exists('is_category') && is_category()) {
            $category_title = single_cat_title('', false);

            if ($category_title !== '') {
                $archive_pattern = '~<p(?P<attrs>[^>]*class=["\'][^"\']*\bpage-title\b[^"\']*["\'][^>]*)>.*?</p>~is';
                $html = preg_replace_callback(
                    $archive_pattern,
                    static function ($matches) use ($category_title) {
                        return '<h1' . $matches['attrs'] . '>' . esc_html($category_title) . '</h1>';
                    },
                    $html,
                    1
                ) ?: $html;
            }
        }

        // v1.8.3.6+: Single Post title integrity.
        // The legacy child theme can render the visible title as <p class="entry-title">
        // and can also leak a literal {$title}/${title} placeholder into final HTML.
        // Use a callback instead of named preg_replace replacement strings so the
        // replacement can never be emitted literally by the late theme/output stack.
        if (function_exists('is_singular') && is_singular('post')) {
            $single_title_pattern = '~<p(?P<attrs>[^>]*class=["\'][^"\']*\bentry-title\b[^"\']*["\'][^>]*)>(?P<title>.*?)</p>~is';
            $html = preg_replace_callback(
                $single_title_pattern,
                static function ($matches) {
                    return '<h1' . (string) ($matches['attrs'] ?? '') . '>'
                        . (string) ($matches['title'] ?? '')
                        . '</h1>';
                },
                $html,
                1
            ) ?: $html;

            // Remove only the exact leaked template placeholders on Single Post pages.
            $html = str_replace(['{$title}', '${title}'], '', $html);

            // v1.8.3.8.2: Flatsome child theme still outputs its own legacy H1
            // (<h1 class="entry-title course-title1">...) before the canonical
            // Thành Đức Single Post H1. Remove only that legacy course-title1 node.
            $legacy_visible_h1 = '~<h1\b(?P<attrs>[^>]*class=["\'][^"\']*\bcourse-title1\b[^"\']*["\'][^>]*)>.*?</h1>~is';
            $html = preg_replace($legacy_visible_h1, '', $html, 1) ?: $html;

            $legacy_hidden_h1 = '~<h1\b(?P<attrs>[^>]*style=["\'][^"\']*["\'][^>]*)>(?P<title>.*?)</h1>~is';
            $html = preg_replace_callback(
                $legacy_hidden_h1,
                static function ($matches) {
                    $attrs = strtolower((string) ($matches['attrs'] ?? ''));
                    $is_legacy_hidden = preg_match('/font-size\s*:\s*13px/i', $attrs)
                        && preg_match('/color\s*:\s*#fff0\b/i', $attrs);
                    return $is_legacy_hidden ? '' : $matches[0];
                },
                $html
            ) ?: $html;
        }

        // Work only outside scripts, styles and comments. Never rewrite HTML examples
        // embedded in JSON/JavaScript or consume a valid heading's following paragraph.
        $parts = preg_split('~(<script\b[^>]*>.*?</script\s*>|<style\b[^>]*>.*?</style\s*>|<!--.*?-->)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return $html;
        }
        $inline = '(?:(?!</?(?:h[1-6]|p|div|section|article|main|footer|script|style)\b).)*?';
        $pattern = '~(<h1\b(?=[^>]*class=["\'][^"\']*(?:product-title|tdt-category-intro__title|tdt-muc-in-intro__title|entry-title)[^"\']*["\'])[^>]*>)(' . $inline . ')</p>~is';
        $hidden = '~<h1\b(?P<attrs>[^>]*)>(?P<title>[^<]*)(?:</h1>|</p>)~is';
        $is_legacy = static function ($attrs) {
            if (!preg_match('~\bstyle\s*=\s*(["\'])(.*?)\1~is', $attrs, $style)) {
                return false;
            }
            return preg_match('~(?:^|;)\s*font-size\s*:\s*1[23]px\s*(?:;|$)~i', $style[2])
                && preg_match('~(?:^|;)\s*color\s*:\s*#fff0\s*(?:;|$)~i', $style[2]);
        };
        $has_main_heading = false;
        foreach ($parts as $index => $part) {
            if ($index % 2 !== 0) {
                continue;
            }
            $parts[$index] = preg_replace($pattern, '$1$2</h1>', $part) ?? $part;
            preg_match_all('~<h1\b([^>]*)>(.*?)</h1>~is', $parts[$index], $headings, PREG_SET_ORDER);
            foreach ($headings as $heading) {
                if (!$is_legacy($heading[1]) && trim(strip_tags($heading[2])) !== '') {
                    $has_main_heading = true;
                }
            }
        }
        // Preserve the only heading if the expected primary title is absent.
        foreach ($parts as $index => $part) {
            if ($index % 2 === 0) {
                $parts[$index] = preg_replace_callback($hidden, static function ($match) use ($is_legacy, $has_main_heading) {
                    if (!$is_legacy($match['attrs'])) {
                        return $match[0];
                    }
                    return $has_main_heading ? '' : '<h1' . $match['attrs'] . '>' . $match['title'] . '</h1>';
                }, $part) ?? $part;
            }
        }
        return implode('', $parts);
    }
}

add_action('template_redirect', function () {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }

    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }

    ob_start('tdt_v1748_repair_heading_markup');
}, PHP_INT_MIN);
