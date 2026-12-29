<?php
/**
 * v1.7.4.0 - Consolidated Single Product Framework.
 *
 * Replaces the stacked v1.7.0 -> v1.7.3.8 frontend modules with one source of
 * truth for profile/specs, hero/gallery, related products and image policy.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* -------------------------------------------------------------------------
 * Product profile + quick-spec helpers
 * ---------------------------------------------------------------------- */
if (!function_exists('thanhduc_single_product_v170_profile')) {
    function thanhduc_single_product_v170_profile() {
        static $profile = null;
        if ($profile !== null) return $profile;
        $profile = 'default';

        if (!function_exists('is_product') || !is_product()) return $profile;
        $product_id = get_queried_object_id();
        if (!$product_id) return $profile;

        $manual = sanitize_key((string) get_post_meta($product_id, '_tdt_qs_profile', true));
        if (in_array($manual, ['ink', 'printer', 'scanner', 'parts', 'default'], true)) {
            return $profile = $manual;
        }

        $terms = wp_get_post_terms($product_id, 'product_cat');
        if (is_wp_error($terms) || !$terms) return $profile;

        $slugs = [];
        foreach ($terms as $term) {
            $slugs[] = (string) $term->slug;
            foreach ((array) get_ancestors((int) $term->term_id, 'product_cat', 'taxonomy') as $ancestor_id) {
                $ancestor = get_term((int) $ancestor_id, 'product_cat');
                if ($ancestor && !is_wp_error($ancestor)) $slugs[] = (string) $ancestor->slug;
            }
        }
        $slugs = array_values(array_unique($slugs));

        $groups = [
            'ink' => ['muc-in','muc-chinh-hang','muc-gia-re','muc-nap-chai','muc-thuong-hieu','muc-inkviet','muc-in-inkmax'],
            'printer' => ['may-in','may-in-cu','may-in-kho-a0','may-in-the-nhua','may-in-bill-ma-vach'],
            'scanner' => ['may-scan','may-scan-tai-lieu'],
            'parts' => ['linh-kien-may-in','linh-kien-hop-muc','vat-tu-photocopy'],
        ];
        foreach ($groups as $candidate => $group_slugs) {
            if (array_intersect($slugs, $group_slugs)) return $profile = $candidate;
        }
        return $profile;
    }
}

if (!function_exists('thanhduc_single_product_v171_plain')) {
    function thanhduc_single_product_v171_plain($value) {
        $value = html_entity_decode(wp_strip_all_tags((string) $value), ENT_QUOTES, get_bloginfo('charset'));
        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}

if (!function_exists('thanhduc_single_product_v171_key')) {
    function thanhduc_single_product_v171_key($label) {
        $label = remove_accents(mb_strtolower(thanhduc_single_product_v171_plain($label), 'UTF-8'));
        $label = preg_replace('/[^a-z0-9]+/u', ' ', $label);
        return trim(preg_replace('/\s+/u', ' ', $label));
    }
}

if (!function_exists('thanhduc_single_product_v171_canonical_label')) {
    function thanhduc_single_product_v171_canonical_label($label) {
        $key = thanhduc_single_product_v171_key($label);
        $aliases = [
            'Mã sản phẩm' => ['ma muc','ma san pham','ma sp','model','ma may','ma linh kien'],
            'Loại' => ['loai muc','loai san pham','loai may','cong nghe in','loai'],
            'Dung lượng' => ['dung luong','dung tich','hieu suat','so trang','so luong trang in'],
            'Máy tương thích' => ['may dung','may tuong thich','tuong thich','dung cho','may su dung'],
            'Màu' => ['mau muc','mau'],
            'Xuất xứ' => ['xuat xu'],
            'Khổ giấy' => ['kho giay','kho scan'],
            'Tốc độ' => ['toc do','toc do in','toc do scan'],
            'Kết nối' => ['ket noi','giao tiep'],
            'Chức năng' => ['chuc nang'],
            'Bảo hành' => ['bao hanh'],
        ];
        foreach ($aliases as $canonical => $keys) {
            foreach ($keys as $candidate) {
                if ($key === $candidate || strpos($key, $candidate . ' ') === 0) return $canonical;
            }
        }
        return thanhduc_single_product_v171_plain($label);
    }
}

if (!function_exists('thanhduc_single_product_v171_excerpt_specs')) {
    function thanhduc_single_product_v171_excerpt_specs($html) {
        $working = preg_replace('/<br\s*\/?\s*>/i', "\n", (string) $html);
        $working = preg_replace('/<\/(p|li|div)>/i', "\n", $working);
        $working = preg_replace('/<li[^>]*>/i', '', $working);
        $working = html_entity_decode(wp_strip_all_tags($working), ENT_QUOTES, get_bloginfo('charset'));
        $lines = preg_split('/[\r\n]+/u', $working);
        $specs = [];
        $unmatched_words = 0;
        $total_lines = 0;

        foreach ((array) $lines as $line) {
            $line = trim(preg_replace('/^[\s\-–—•♦]+/u', '', (string) $line));
            $line = trim(preg_replace('/\s+/u', ' ', $line));
            if ($line === '') continue;
            $total_lines++;
            if (preg_match('/^([^:：]{2,45})\s*[:：]\s*(.+)$/u', $line, $m)) {
                $label = thanhduc_single_product_v171_canonical_label($m[1]);
                $value = thanhduc_single_product_v171_plain($m[2]);
                if ($label !== '' && $value !== '' && !isset($specs[$label])) {
                    $specs[$label] = $value;
                    continue;
                }
            }
            $unmatched_words += str_word_count($line);
        }

        return [
            'specs' => $specs,
            'replace_excerpt' => count($specs) >= 3 && $unmatched_words <= 16 && $total_lines <= (count($specs) + 2),
        ];
    }
}

if (!function_exists('thanhduc_single_product_v1740_collect_specs')) {
    function thanhduc_single_product_v1740_collect_specs($product = null) {
        static $cache = [];
        if (!$product && function_exists('wc_get_product')) $product = wc_get_product(get_queried_object_id());
        if (!$product || !is_a($product, 'WC_Product')) return ['items'=>[], 'replace_excerpt'=>false];
        $product_id = (int) $product->get_id();
        if (isset($cache[$product_id])) return $cache[$product_id];

        $specs = [];
        foreach ((array) $product->get_attributes() as $attribute) {
            if (!is_a($attribute, 'WC_Product_Attribute') || $attribute->get_variation()) continue;
            $name = $attribute->get_name();
            $label = function_exists('wc_attribute_label') ? wc_attribute_label($name, $product) : $name;
            $label = thanhduc_single_product_v171_canonical_label($label);
            $values = $attribute->is_taxonomy() && function_exists('wc_get_product_terms')
                ? wc_get_product_terms($product_id, $name, ['fields'=>'names'])
                : $attribute->get_options();
            $value = thanhduc_single_product_v171_plain(implode(', ', array_map('strval', (array) $values)));
            if ($label !== '' && $value !== '' && !isset($specs[$label])) $specs[$label] = $value;
        }

        $excerpt = thanhduc_single_product_v171_excerpt_specs($product->get_short_description());
        foreach ($excerpt['specs'] as $label => $value) if (!isset($specs[$label])) $specs[$label] = $value;

        $profile = thanhduc_single_product_v170_profile();
        $priority = [
            'ink' => ['Mã sản phẩm','Dung lượng','Máy tương thích','Loại','Xuất xứ','Màu'],
            'printer' => ['Mã sản phẩm','Chức năng','Tốc độ','Khổ giấy','Kết nối','Bảo hành'],
            'scanner' => ['Mã sản phẩm','Tốc độ','Khổ giấy','Kết nối','Chức năng','Bảo hành'],
            'parts' => ['Mã sản phẩm','Máy tương thích','Loại','Xuất xứ','Bảo hành'],
            'default' => ['Mã sản phẩm','Loại','Dung lượng','Máy tương thích','Kết nối','Bảo hành'],
        ];
        $ordered = [];
        foreach ($priority[$profile] ?? $priority['default'] as $label) if (isset($specs[$label])) $ordered[$label] = $specs[$label];
        foreach ($specs as $label => $value) if (!isset($ordered[$label])) $ordered[$label] = $value;

        $items = [];
        foreach (array_slice($ordered, 0, 6, true) as $label => $value) $items[] = ['label'=>$label, 'value'=>$value];
        return $cache[$product_id] = ['items'=>$items, 'replace_excerpt'=>(bool) $excerpt['replace_excerpt']];
    }
}

/* -------------------------------------------------------------------------
 * Body classes + UI
 * ---------------------------------------------------------------------- */
add_filter('body_class', function($classes) {
    if (!function_exists('is_product') || !is_product()) return $classes;
    $classes[] = 'tdt-single-product';
    $classes[] = 'tdt-single-v1740';
    $classes[] = 'tdt-single-profile-' . sanitize_html_class(thanhduc_single_product_v170_profile());
    $data = thanhduc_single_product_v1740_collect_specs();
    if (!empty($data['items'])) $classes[] = 'tdt-single-has-quick-specs';
    if (!empty($data['replace_excerpt'])) $classes[] = 'tdt-single-replace-short-desc';
    return array_values(array_unique($classes));
}, 35);

// Show a price status only when no price is published; VAT/install policy is below.
add_action('woocommerce_single_product_summary', function () {
    $product = function_exists('wc_get_product') ? wc_get_product(get_queried_object_id()) : false;
    if (!$product || !is_a($product, 'WC_Product')) return;
    if ((string) $product->get_price() === '' || (float) $product->get_price() <= 0) {
        echo '<p class="tdt-sp-price-note tdt-sp-price-note--contact">Giá: liên hệ</p>';
    }
}, 11);

add_action('woocommerce_single_product_summary', function() {
    $data = thanhduc_single_product_v1740_collect_specs();
    if (empty($data['items'])) return;
    echo '<section class="tdt-sp-quick-specs" aria-label="Thông tin nhanh sản phẩm">';
    echo '<div class="tdt-sp-quick-specs__heading">Đặc điểm nổi bật</div><div class="tdt-sp-quick-specs__grid">';
    foreach ($data['items'] as $item) {
        echo '<div class="tdt-sp-quick-spec"><span>' . esc_html($item['label']) . '</span><strong>' . esc_html($item['value']) . '</strong></div>';
    }
    echo '</div></section>';
}, 21);

if (!function_exists('thanhduc_single_product_v1740_icon')) {
    function thanhduc_single_product_v1740_icon($name) {
        $icons = [
            'phone' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.2 3.5 4.7 5.1c-.8.5-1.1 1.5-.8 2.4 2 5.8 6.8 10.6 12.6 12.6.9.3 1.9 0 2.4-.8l1.6-2.5c.4-.7.3-1.6-.4-2.1l-3-2.2c-.6-.4-1.4-.4-1.9.1l-1.5 1.5a14 14 0 0 1-3.8-3.8l1.5-1.5c.5-.5.5-1.3.1-1.9l-2.2-3c-.5-.7-1.4-.8-2.1-.4Z"/></svg>',
            'zalo' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="4" width="19" height="16" rx="4"/><path d="M6 9h4l-4 6h4M12 15V9h3c2 0 3 1 3 3s-1 3-3 3h-3Z"/></svg>',
            'check' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>',
        ];
        return $icons[$name] ?? '';
    }
}

add_action('woocommerce_single_product_summary', function() {
    $phone = preg_replace('/\D+/', '', (string) apply_filters('thanhduc_single_product_phone', '0888304668'));
    $zalo = (string) apply_filters('thanhduc_single_product_zalo_url', 'https://zalo.me/0888304668');
    ?>
    <div class="tdt-sp-contact-actions" aria-label="Liên hệ tư vấn">
        <a class="tdt-sp-contact tdt-sp-contact--phone" href="tel:<?php echo esc_attr($phone); ?>">
            <span class="tdt-sp-contact__icon"><?php echo thanhduc_single_product_v1740_icon('phone'); ?></span>
            <span><small>Hỗ trợ nhanh</small><strong>Gọi tư vấn</strong></span>
        </a>
        <a class="tdt-sp-contact tdt-sp-contact--zalo" href="<?php echo esc_url($zalo); ?>" target="_blank" rel="noopener">
            <span class="tdt-sp-contact__icon"><?php echo thanhduc_single_product_v1740_icon('zalo'); ?></span>
            <span><small>Nhắn trực tiếp</small><strong>Zalo tư vấn</strong></span>
        </a>
    </div>
    <div class="tdt-sp-trust" aria-label="Cam kết hỗ trợ">
        <span><?php echo thanhduc_single_product_v1740_icon('check'); ?> Hỗ trợ kiểm tra đúng model</span>
        <span><?php echo thanhduc_single_product_v1740_icon('check'); ?> Báo giá rõ ràng</span>
        <span><?php echo thanhduc_single_product_v1740_icon('check'); ?> Hỗ trợ hóa đơn VAT</span>
    </div>
    <?php
}, 35);

// Rename only real WooCommerce tabs; preserve keys, callbacks and existing order.
add_filter('woocommerce_product_tabs', function ($tabs) {
    if (!function_exists('is_product') || !is_product()) return $tabs;
    if (isset($tabs['description'])) {
        $tabs['description']['title'] = 'Chi tiết sản phẩm';
    }
    if (isset($tabs['additional_information'])) {
        $tabs['additional_information']['title'] = 'Thông số kỹ thuật';
    }
    return $tabs;
}, 99);

add_action('woocommerce_after_single_product_summary', function() {
    if (!function_exists('is_product') || !is_product()) return;
    global $product;
    $has_description = $product && is_a($product, 'WC_Product') && trim((string) $product->get_description()) !== '';
    $has_specs = $product && is_a($product, 'WC_Product') && $product->has_attributes();
    if (!$has_description && !$has_specs) return;
    echo '<nav class="tdt-sp-content-nav" aria-label="Sản phẩm liên quan">';
    echo '<a href="#tdt-related-products">Sản phẩm liên quan</a></nav>';
}, 4);

add_action('woocommerce_after_single_product_summary', function() {
    echo '<span id="tdt-related-products" class="tdt-sp-related-anchor" aria-hidden="true"></span>';
}, 19);

add_filter('woocommerce_output_related_products_args', function($args) {
    if (function_exists('is_product') && is_product()) {
        $args['posts_per_page'] = 4;
        $args['columns'] = 4;
    }
    return $args;
}, 30);

add_filter('woocommerce_product_related_products_heading', function($heading) {
    return (function_exists('is_product') && is_product()) ? 'Sản phẩm liên quan' : $heading;
}, 30);

/* -------------------------------------------------------------------------
 * Image policy
 * Main gallery: native woocommerce_single.
 * Related loop: one and only one normalized v4 derivative.
 * ---------------------------------------------------------------------- */
add_filter('woocommerce_gallery_image_size', function($size) {
    return (function_exists('is_product') && is_product()) ? 'woocommerce_single' : $size;
}, 9000);

if (!function_exists('thanhduc_v1740_image_size_name')) {
    function thanhduc_v1740_image_size_name() { return 'tdt_product_normalized_v4'; }
}

if (!function_exists('thanhduc_v1740_target')) {
    function thanhduc_v1740_target($attachment_id) {
        $source = get_attached_file($attachment_id);
        if (!$source || !is_file($source) || !is_readable($source)) return false;
        $uploads = wp_upload_dir();
        if (!empty($uploads['error']) || empty($uploads['basedir']) || empty($uploads['baseurl'])) return false;
        $dir = trailingslashit($uploads['basedir']) . 'tdt-related-normalized';
        $url = trailingslashit($uploads['baseurl']) . 'tdt-related-normalized';
        if (!is_dir($dir) && !wp_mkdir_p($dir)) return false;
        $signature = substr(md5((string) @filemtime($source) . '|' . (string) @filesize($source) . '|500x500|inner450|cc-v1740-1'), 0, 12);
        $name = 'v4-' . absint($attachment_id) . '-' . $signature . '.jpg';
        return ['source'=>$source, 'path'=>trailingslashit($dir).$name, 'url'=>trailingslashit($url).$name, 'dir'=>$dir];
    }
}

if (!function_exists('thanhduc_v1740_bg_color')) {
    function thanhduc_v1740_bg_color($img, $w, $h) {
        $samples = [];
        $patch = max(2, min(8, (int) floor(min($w, $h) * .05)));
        $corners = [[0,0],[max(0,$w-$patch),0],[0,max(0,$h-$patch)],[max(0,$w-$patch),max(0,$h-$patch)]];
        foreach ($corners as [$sx,$sy]) {
            for ($y=$sy; $y<min($h,$sy+$patch); $y++) for ($x=$sx; $x<min($w,$sx+$patch); $x++) {
                $c=imagecolorat($img,$x,$y); $samples[]=[($c>>16)&255,($c>>8)&255,$c&255];
            }
        }
        if (!$samples) return [255,255,255];
        $rs=array_column($samples,0); $gs=array_column($samples,1); $bs=array_column($samples,2);
        sort($rs); sort($gs); sort($bs); $m=(int) floor(count($samples)/2);
        return [$rs[$m],$gs[$m],$bs[$m]];
    }
}

if (!function_exists('thanhduc_v1740_detect_bbox')) {
    function thanhduc_v1740_detect_bbox($source) {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) return false;
        $blob=@file_get_contents($source); if ($blob===false) return false;
        $src=@imagecreatefromstring($blob); if (!$src) return false;
        $sw=imagesx($src); $sh=imagesy($src);
        if ($sw<2 || $sh<2 || ($sw*$sh)>30000000) { imagedestroy($src); return false; }

        $max_sample=180; $scale=min($max_sample/$sw,$max_sample/$sh,1);
        $w=max(1,(int)round($sw*$scale)); $h=max(1,(int)round($sh*$scale));
        $sample=imagecreatetruecolor($w,$h); $white=imagecolorallocate($sample,255,255,255); imagefill($sample,0,0,$white);
        imagecopyresampled($sample,$src,0,0,0,0,$w,$h,$sw,$sh);
        [$br,$bg,$bb]=thanhduc_v1740_bg_color($sample,$w,$h);
        if ((($br+$bg+$bb)/3)<220) { imagedestroy($sample); imagedestroy($src); return false; }

        $mask=array_fill(0,$w*$h,0); $threshold=34;
        for ($y=0;$y<$h;$y++) for ($x=0;$x<$w;$x++) {
            $c=imagecolorat($sample,$x,$y); $r=($c>>16)&255; $g=($c>>8)&255; $b=$c&255;
            if (max(abs($r-$br),abs($g-$bg),abs($b-$bb)) >= $threshold) $mask[$y*$w+$x]=1;
        }

        $clean=array_fill(0,$w*$h,0);
        for ($y=0;$y<$h;$y++) for ($x=0;$x<$w;$x++) {
            if (!$mask[$y*$w+$x]) continue; $n=0;
            for ($yy=max(0,$y-1);$yy<=min($h-1,$y+1);$yy++) for ($xx=max(0,$x-1);$xx<=min($w-1,$x+1);$xx++) if ($mask[$yy*$w+$xx]) $n++;
            if ($n>=3) $clean[$y*$w+$x]=1;
        }

        $visited=array_fill(0,$w*$h,0); $components=[];
        $dirs=[[-1,-1],[0,-1],[1,-1],[-1,0],[1,0],[-1,1],[0,1],[1,1]];
        for ($y=0;$y<$h;$y++) for ($x=0;$x<$w;$x++) {
            $idx=$y*$w+$x; if (!$clean[$idx] || $visited[$idx]) continue;
            $qx=[$x]; $qy=[$y]; $head=0; $visited[$idx]=1; $area=0; $minx=$maxx=$x; $miny=$maxy=$y;
            while ($head<count($qx)) {
                $cx=$qx[$head]; $cy=$qy[$head]; $head++; $area++;
                $minx=min($minx,$cx); $maxx=max($maxx,$cx); $miny=min($miny,$cy); $maxy=max($maxy,$cy);
                foreach ($dirs as [$dx,$dy]) {
                    $nx=$cx+$dx; $ny=$cy+$dy; if ($nx<0||$nx>=$w||$ny<0||$ny>=$h) continue;
                    $ni=$ny*$w+$nx; if ($clean[$ni] && !$visited[$ni]) { $visited[$ni]=1; $qx[]=$nx; $qy[]=$ny; }
                }
            }
            if ($area>=6) {
                $cx=($minx+$maxx)/2; $cy=($miny+$maxy)/2;
                $dc=sqrt(pow(($cx-$w/2)/max(1,$w/2),2)+pow(($cy-$h/2)/max(1,$h/2),2));
                $components[]=['area'=>$area,'score'=>$area*(1.25-min(.55,$dc*.35)),'x1'=>$minx,'y1'=>$miny,'x2'=>$maxx,'y2'=>$maxy];
            }
        }
        if (!$components) { imagedestroy($sample); imagedestroy($src); return false; }
        usort($components,function($a,$b){ return $b['score'] <=> $a['score']; });
        $main=$components[0]; $x1=$main['x1'];$y1=$main['y1'];$x2=$main['x2'];$y2=$main['y2'];$main_area=max(1,$main['area']);
        $gap=max(8,(int)round(max($x2-$x1+1,$y2-$y1+1)*.22));
        foreach (array_slice($components,1,20) as $c) {
            if ($c['area']<max(6,$main_area*.025)) continue;
            $gx=max(0,max($x1-$c['x2']-1,$c['x1']-$x2-1)); $gy=max(0,max($y1-$c['y2']-1,$c['y1']-$y2-1));
            if ($gx<=$gap && $gy<=$gap) { $x1=min($x1,$c['x1']);$y1=min($y1,$c['y1']);$x2=max($x2,$c['x2']);$y2=max($y2,$c['y2']); }
        }
        $bw=$x2-$x1+1; $bh=$y2-$y1+1;
        if ($bw<3 || $bh<3) { imagedestroy($sample); imagedestroy($src); return false; }
        $padx=max(3,(int)round($bw*.08)); $pady=max(3,(int)round($bh*.08));
        $x1=max(0,$x1-$padx);$y1=max(0,$y1-$pady);$x2=min($w-1,$x2+$padx);$y2=min($h-1,$y2+$pady);
        $ox1=max(0,(int)floor($x1/$scale));$oy1=max(0,(int)floor($y1/$scale));
        $ox2=min($sw-1,(int)ceil(($x2+1)/$scale)-1);$oy2=min($sh-1,(int)ceil(($y2+1)/$scale)-1);
        imagedestroy($sample); imagedestroy($src);
        return ['x'=>$ox1,'y'=>$oy1,'w'=>$ox2-$ox1+1,'h'=>$oy2-$oy1+1];
    }
}

if (!function_exists('thanhduc_v1740_generate')) {
    function thanhduc_v1740_generate($source,$destination) {
        $bbox=thanhduc_v1740_detect_bbox($source); if (!$bbox) return false;
        $blob=@file_get_contents($source); if ($blob===false) return false;
        $img=@imagecreatefromstring($blob); if (!$img) return false;
        $canvas=imagecreatetruecolor(500,500); $white=imagecolorallocate($canvas,255,255,255); imagefill($canvas,0,0,$white);
        $scale=min(450/max(1,$bbox['w']),450/max(1,$bbox['h']));
        $nw=max(1,(int)round($bbox['w']*$scale)); $nh=max(1,(int)round($bbox['h']*$scale));
        imagecopyresampled($canvas,$img,(int)floor((500-$nw)/2),(int)floor((500-$nh)/2),$bbox['x'],$bbox['y'],$nw,$nh,$bbox['w'],$bbox['h']);
        $ok=imagejpeg($canvas,$destination,91); imagedestroy($canvas); imagedestroy($img);
        return (bool)$ok && is_file($destination) && filesize($destination)>500;
    }
}

if (!function_exists('thanhduc_v1740_get_image')) {
    function thanhduc_v1740_get_image($attachment_id) {
        static $cache=[]; $attachment_id=absint($attachment_id);
        if (!$attachment_id || !wp_attachment_is_image($attachment_id)) return false;
        if (array_key_exists($attachment_id,$cache)) return $cache[$attachment_id];
        $target=thanhduc_v1740_target($attachment_id); if (!$target) return $cache[$attachment_id]=false;
        if (!is_file($target['path'])) {
            $lock=@fopen($target['path'].'.lock','c'); if ($lock) @flock($lock,LOCK_EX);
            if (!is_file($target['path'])) { $ok=thanhduc_v1740_generate($target['source'],$target['path']); if (!$ok && is_file($target['path'])) @unlink($target['path']); }
            if ($lock) { @flock($lock,LOCK_UN); @fclose($lock); @unlink($target['path'].'.lock'); }
        }
        if (!is_file($target['path']) || filesize($target['path'])<500) return $cache[$attachment_id]=false;
        foreach (glob(trailingslashit($target['dir']).'v4-'.$attachment_id.'-*.jpg') ?: [] as $f) if ($f!==$target['path'] && is_file($f)) @unlink($f);
        return $cache[$attachment_id]=[$target['url'],500,500,true];
    }
}

add_filter('single_product_archive_thumbnail_size', function($size) {
    return (function_exists('is_product') && is_product()) ? thanhduc_v1740_image_size_name() : $size;
}, 9000);

add_filter('image_downsize', function($downsize,$attachment_id,$size) {
    if ($size !== thanhduc_v1740_image_size_name()) return $downsize;
    $normalized=thanhduc_v1740_get_image($attachment_id);
    if ($normalized) return $normalized;
    $fallback=wp_get_attachment_image_src($attachment_id,'woocommerce_thumbnail');
    return $fallback ?: $downsize;
}, 1, 3);

add_filter('wp_calculate_image_srcset', function($sources,$size_array,$image_src) {
    if (is_string($image_src) && strpos($image_src,'/tdt-related-normalized/v4-')!==false) return false;
    return $sources;
}, 1, 3);

/* -------------------------------------------------------------------------
 * Assets - one CSS + one JS only.
 * ---------------------------------------------------------------------- */
add_action('wp_enqueue_scripts', function() {
    if (!function_exists('is_product') || !is_product()) return;
    $css='assets/css/single-product-v1740.css'; $js='assets/js/single-product-v1740.js';
    $css_path=THANHDUC_TOOLS_DIR.$css; $js_path=THANHDUC_TOOLS_DIR.$js;
    wp_enqueue_style('thanhduc-single-product-v1740', THANHDUC_TOOLS_URL.$css, [], is_file($css_path)?(string)filemtime($css_path):THANHDUC_TOOLS_VERSION);
    wp_enqueue_script('thanhduc-single-product-v1740', THANHDUC_TOOLS_URL.$js, [], is_file($js_path)?(string)filemtime($js_path):THANHDUC_TOOLS_VERSION, true);
}, 9999);
