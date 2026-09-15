<?php
/**
 * Temporary diagnostics for Related Products image render path.
 * Remove after root cause is confirmed.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_related_diag_callback_name')) {
    function thanhduc_related_diag_callback_name($callback) {
        if (is_string($callback)) {
            return $callback;
        }
        if (is_array($callback) && count($callback) === 2) {
            $left = is_object($callback[0]) ? get_class($callback[0]) : (string) $callback[0];
            return $left . '::' . (string) $callback[1];
        }
        if ($callback instanceof Closure) {
            return 'Closure';
        }
        return 'callable';
    }
}

if (!function_exists('thanhduc_related_diag_hook_callbacks')) {
    function thanhduc_related_diag_hook_callbacks($hook_name) {
        global $wp_filter;
        $out = [];
        if (empty($wp_filter[$hook_name]) || !isset($wp_filter[$hook_name]->callbacks)) {
            return $out;
        }
        foreach ($wp_filter[$hook_name]->callbacks as $priority => $callbacks) {
            foreach ($callbacks as $entry) {
                if (!empty($entry['function'])) {
                    $out[] = [
                        'priority' => (int) $priority,
                        'callback' => thanhduc_related_diag_callback_name($entry['function']),
                    ];
                }
            }
        }
        return $out;
    }
}

if (!function_exists('thanhduc_related_diag_img_attrs')) {
    function thanhduc_related_diag_img_attrs($html) {
        $images = [];
        if (!is_string($html) || $html === '') {
            return $images;
        }
        if (!preg_match_all('/<img\b[^>]*>/i', $html, $matches)) {
            return $images;
        }
        foreach ($matches[0] as $tag) {
            $row = ['tag' => wp_strip_all_tags($tag)];
            foreach (['src', 'srcset', 'data-src', 'data-srcset', 'class', 'width', 'height'] as $attr) {
                if (preg_match('/\b' . preg_quote($attr, '/') . '\s*=\s*(["\'])(.*?)\1/i', $tag, $m)) {
                    $row[$attr] = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
                }
            }
            unset($row['tag']);
            $images[] = $row;
        }
        return $images;
    }
}

if (!function_exists('thanhduc_related_diag_relpath')) {
    function thanhduc_related_diag_relpath($path) {
        if (!is_string($path) || $path === '') {
            return '';
        }
        $content = wp_normalize_path(WP_CONTENT_DIR);
        $value = wp_normalize_path($path);
        if (strpos($value, $content) === 0) {
            return 'wp-content' . substr($value, strlen($content));
        }
        return basename($value);
    }
}

add_action('rest_api_init', function () {
    register_rest_route('thanhduc-tools/v1', '/related-image-diagnostics', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $request) {
            if (!function_exists('wc_get_product') || !function_exists('wc_get_related_products')) {
                return new WP_REST_Response(['ok' => false, 'error' => 'woocommerce_unavailable'], 500);
            }

            $slug = sanitize_title((string) ($request->get_param('slug') ?: 'epson-057-mau-do-nhat'));
            $post_obj = get_page_by_path($slug, OBJECT, 'product');
            if (!$post_obj) {
                return new WP_REST_Response(['ok' => false, 'error' => 'product_not_found', 'slug' => $slug], 404);
            }

            $product_id = (int) $post_obj->ID;
            $main_product = wc_get_product($product_id);
            if (!$main_product) {
                return new WP_REST_Response(['ok' => false, 'error' => 'invalid_product'], 404);
            }

            $old_wp_query = $GLOBALS['wp_query'] ?? null;
            $old_post = $GLOBALS['post'] ?? null;
            $old_product = $GLOBALS['product'] ?? null;

            $query = new WP_Query([
                'post_type' => 'product',
                'p' => $product_id,
                'post_status' => 'publish',
                'posts_per_page' => 1,
                'no_found_rows' => true,
            ]);

            if ($query->have_posts()) {
                $query->the_post();
                $GLOBALS['wp_query'] = $query;
                $GLOBALS['post'] = get_post($product_id);
                setup_postdata($GLOBALS['post']);
                $GLOBALS['product'] = $main_product;
            }

            $uploads = wp_upload_dir();
            $template = function_exists('wc_locate_template') ? wc_locate_template('content-product.php') : '';
            $template_text = ($template && is_readable($template)) ? (string) @file_get_contents($template) : '';

            $related_ids = wc_get_related_products($product_id, 4);
            $items = [];

            foreach ($related_ids as $related_id) {
                $related = wc_get_product($related_id);
                if (!$related) {
                    continue;
                }

                $image_id = (int) $related->get_image_id();
                $source_path = $image_id ? get_attached_file($image_id) : '';
                $source_size = ($source_path && is_file($source_path)) ? @getimagesize($source_path) : false;

                $normalized = ($image_id && function_exists('thanhduc_v1733_get_normalized_image'))
                    ? thanhduc_v1733_get_normalized_image($image_id)
                    : false;

                $normalized_path = '';
                $normalized_size = false;
                if ($normalized && !empty($normalized[0]) && !empty($uploads['baseurl']) && !empty($uploads['basedir'])) {
                    $normalized_path = str_replace(
                        trailingslashit($uploads['baseurl']),
                        trailingslashit($uploads['basedir']),
                        $normalized[0]
                    );
                    if (is_file($normalized_path)) {
                        $normalized_size = @getimagesize($normalized_path);
                    }
                }

                $GLOBALS['product'] = $related;
                $GLOBALS['post'] = get_post($related_id);
                setup_postdata($GLOBALS['post']);

                $requested_loop_size = apply_filters('single_product_archive_thumbnail_size', 'woocommerce_thumbnail');
                $standard_thumbnail_html = function_exists('woocommerce_get_product_thumbnail')
                    ? woocommerce_get_product_thumbnail()
                    : '';

                ob_start();
                wc_get_template_part('content', 'product');
                $card_html = ob_get_clean();

                $items[] = [
                    'id' => (int) $related_id,
                    'name' => $related->get_name(),
                    'image_id' => $image_id,
                    'source' => [
                        'file' => thanhduc_related_diag_relpath($source_path),
                        'exists' => (bool) ($source_path && is_file($source_path)),
                        'readable' => (bool) ($source_path && is_readable($source_path)),
                        'bytes' => ($source_path && is_file($source_path)) ? (int) filesize($source_path) : 0,
                        'dimensions' => $source_size ? [(int) $source_size[0], (int) $source_size[1]] : null,
                        'url_full' => $image_id ? wp_get_attachment_image_url($image_id, 'full') : '',
                        'url_wc_thumb' => $image_id ? wp_get_attachment_image_url($image_id, 'woocommerce_thumbnail') : '',
                    ],
                    'normalized' => [
                        'result' => $normalized ?: null,
                        'file' => thanhduc_related_diag_relpath($normalized_path),
                        'exists' => (bool) ($normalized_path && is_file($normalized_path)),
                        'bytes' => ($normalized_path && is_file($normalized_path)) ? (int) filesize($normalized_path) : 0,
                        'dimensions' => $normalized_size ? [(int) $normalized_size[0], (int) $normalized_size[1]] : null,
                    ],
                    'requested_loop_size' => is_array($requested_loop_size) ? $requested_loop_size : (string) $requested_loop_size,
                    'standard_thumbnail_images' => thanhduc_related_diag_img_attrs($standard_thumbnail_html),
                    'actual_card_images' => thanhduc_related_diag_img_attrs($card_html),
                ];
            }

            $GLOBALS['wp_query'] = $old_wp_query;
            $GLOBALS['post'] = $old_post;
            $GLOBALS['product'] = $old_product;
            if ($old_post instanceof WP_Post) {
                setup_postdata($old_post);
            } else {
                wp_reset_postdata();
            }

            $theme = wp_get_theme();
            $tdt_dir = trailingslashit((string) ($uploads['basedir'] ?? '')) . 'tdt-related-normalized';

            $response = [
                'ok' => true,
                'plugin_version' => defined('THANHDUC_TOOLS_VERSION') ? THANHDUC_TOOLS_VERSION : '',
                'slug' => $slug,
                'product_id' => $product_id,
                'theme' => [
                    'name' => $theme->get('Name'),
                    'version' => $theme->get('Version'),
                    'template' => $theme->get_template(),
                    'stylesheet' => $theme->get_stylesheet(),
                ],
                'runtime' => [
                    'imagick' => class_exists('Imagick'),
                    'gd' => function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor'),
                    'uploads_basedir_writable' => !empty($uploads['basedir']) && is_writable($uploads['basedir']),
                    'normalized_dir_exists' => is_dir($tdt_dir),
                    'normalized_dir_writable' => is_dir($tdt_dir) ? is_writable($tdt_dir) : null,
                    'is_product_context' => function_exists('is_product') ? (bool) is_product() : null,
                ],
                'content_product_template' => [
                    'path' => thanhduc_related_diag_relpath($template),
                    'mtime' => ($template && is_file($template)) ? (int) filemtime($template) : 0,
                    'contains' => [
                        'woocommerce_template_loop_product_thumbnail' => strpos($template_text, 'woocommerce_template_loop_product_thumbnail') !== false,
                        'woocommerce_get_product_thumbnail' => strpos($template_text, 'woocommerce_get_product_thumbnail') !== false,
                        'get_image' => strpos($template_text, 'get_image(') !== false,
                        'flatsome' => stripos($template_text, 'flatsome') !== false,
                        'box-image' => strpos($template_text, 'box-image') !== false,
                        'lazy' => stripos($template_text, 'lazy') !== false,
                    ],
                ],
                'hook_before_shop_loop_item_title' => thanhduc_related_diag_hook_callbacks('woocommerce_before_shop_loop_item_title'),
                'related_ids' => array_map('intval', $related_ids),
                'items' => $items,
            ];

            $rest = rest_ensure_response($response);
            $rest->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            return $rest;
        },
    ]);
});
