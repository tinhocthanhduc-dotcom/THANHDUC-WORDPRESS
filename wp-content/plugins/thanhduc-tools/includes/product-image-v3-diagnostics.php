<?php
/** Temporary v1.7.3.5 image diagnostics. Remove after verification. */
if (!defined('ABSPATH')) exit;

if (!function_exists('thanhduc_v3diag_path')) {
    function thanhduc_v3diag_path($url) {
        if (!$url) return '';
        $uploads = wp_upload_dir();
        $path_part = parse_url((string) $url, PHP_URL_PATH);
        $filename = $path_part ? basename($path_part) : '';
        if ($filename === '' || empty($uploads['basedir'])) return '';
        return trailingslashit($uploads['basedir']) . 'tdt-related-normalized/' . $filename;
    }
}

if (!function_exists('thanhduc_v3diag_measure')) {
    function thanhduc_v3diag_measure($path) {
        if (!is_file($path) || !function_exists('imagecreatefromstring')) return false;
        $blob = @file_get_contents($path);
        if ($blob === false) return false;
        $img = @imagecreatefromstring($blob);
        if (!$img) return false;
        $w = imagesx($img); $h = imagesy($img);
        $bbox = function_exists('thanhduc_v1735_detect_bbox') ? thanhduc_v1735_detect_bbox($img, $w, $h) : false;
        imagedestroy($img);
        if (!$bbox) return false;
        return [
            'x'=>(int)$bbox['x'],'y'=>(int)$bbox['y'],'w'=>(int)$bbox['w'],'h'=>(int)$bbox['h'],
            'w_ratio'=>round($bbox['w']/$w,3),'h_ratio'=>round($bbox['h']/$h,3),
            'max_ratio'=>round(max($bbox['w']/$w,$bbox['h']/$h),3),
            'area_ratio'=>round(($bbox['w']*$bbox['h'])/max(1,$w*$h),3),
        ];
    }
}

if (!function_exists('thanhduc_v3diag_item')) {
    function thanhduc_v3diag_item($product) {
        if (!$product) return null;
        $aid = (int) $product->get_image_id();
        $v3 = ($aid && function_exists('thanhduc_v1735_get_image')) ? thanhduc_v1735_get_image($aid) : false;
        $path = ($v3 && !empty($v3[0])) ? thanhduc_v3diag_path($v3[0]) : '';
        return [
            'product_id'=>(int)$product->get_id(),
            'slug'=>(string)get_post_field('post_name',$product->get_id()),
            'name'=>$product->get_name(),
            'image_id'=>$aid,
            'v3_url'=>$v3?$v3[0]:'',
            'exists'=>(bool)($path&&is_file($path)),
            'bytes'=>($path&&is_file($path))?(int)filesize($path):0,
            'bbox'=>($path&&is_file($path))?thanhduc_v3diag_measure($path):false,
        ];
    }
}

add_action('rest_api_init', function () {
    register_rest_route('thanhduc-tools/v1', '/product-image-v3-diagnostics', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $request) {
            if (!function_exists('wc_get_product')) return new WP_REST_Response(['ok'=>false,'error'=>'woocommerce_unavailable'],500);

            $slug = sanitize_title((string)$request->get_param('slug'));
            $search = sanitize_text_field((string)$request->get_param('search'));
            $post = $slug ? get_page_by_path($slug, OBJECT, 'product') : null;

            if (!$post && $search !== '') {
                $q = new WP_Query([
                    'post_type'=>'product','post_status'=>'publish','s'=>$search,
                    'posts_per_page'=>1,'no_found_rows'=>true,
                ]);
                if ($q->have_posts()) $post = $q->posts[0];
            }

            if (!$post) return new WP_REST_Response(['ok'=>false,'error'=>'product_not_found','slug'=>$slug,'search'=>$search],404);
            $product = wc_get_product((int)$post->ID);
            if (!$product) return new WP_REST_Response(['ok'=>false,'error'=>'invalid_product'],404);

            $related = [];
            if (function_exists('wc_get_related_products')) {
                foreach (wc_get_related_products((int)$post->ID,4) as $pid) {
                    $row = thanhduc_v3diag_item(wc_get_product($pid));
                    if ($row) $related[] = $row;
                }
            }

            $response = [
                'ok'=>true,
                'version'=>defined('THANHDUC_TOOLS_VERSION')?THANHDUC_TOOLS_VERSION:'',
                'gallery_size'=>apply_filters('woocommerce_gallery_image_size','woocommerce_single'),
                'archive_size'=>apply_filters('single_product_archive_thumbnail_size','woocommerce_thumbnail'),
                'main'=>thanhduc_v3diag_item($product),
                'related'=>$related,
            ];
            $r = rest_ensure_response($response);
            $r->header('Cache-Control','no-store, no-cache, must-revalidate, max-age=0');
            return $r;
        },
    ]);
});
