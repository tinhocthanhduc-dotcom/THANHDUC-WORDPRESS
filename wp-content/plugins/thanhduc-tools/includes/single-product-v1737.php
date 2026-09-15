<?php
/**
 * v1.7.3.7 - Connected-component product image normalizer.
 *
 * Replaces the row/column bbox heuristic with a connected-component detector
 * on a downsampled white-background image. The visible single-product image
 * and Related cards use the normalized derivative; zoom/lightbox still use
 * the original full-size attachment.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_v1737_size_name')) {
    function thanhduc_v1737_size_name() {
        return 'tdt_product_normalized_v4';
    }
}

if (!function_exists('thanhduc_v1737_target')) {
    function thanhduc_v1737_target($attachment_id) {
        $source = get_attached_file($attachment_id);
        if (!$source || !is_file($source) || !is_readable($source)) {
            return false;
        }

        $uploads = wp_upload_dir();
        if (!empty($uploads['error']) || empty($uploads['basedir']) || empty($uploads['baseurl'])) {
            return false;
        }

        $dir = trailingslashit($uploads['basedir']) . 'tdt-related-normalized';
        $url = trailingslashit($uploads['baseurl']) . 'tdt-related-normalized';
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            return false;
        }

        $signature = substr(md5(
            (string) @filemtime($source) . '|' .
            (string) @filesize($source) . '|500x500|inner450|cc-v1737-1'
        ), 0, 12);

        $name = 'v4-' . absint($attachment_id) . '-' . $signature . '.jpg';
        return [
            'source' => $source,
            'path' => trailingslashit($dir) . $name,
            'url' => trailingslashit($url) . $name,
            'dir' => $dir,
        ];
    }
}

if (!function_exists('thanhduc_v1737_bg_color')) {
    function thanhduc_v1737_bg_color($img, $w, $h) {
        $samples = [];
        $patch = max(2, min(8, (int) floor(min($w, $h) * 0.05)));
        $corners = [
            [0, 0],
            [max(0, $w - $patch), 0],
            [0, max(0, $h - $patch)],
            [max(0, $w - $patch), max(0, $h - $patch)],
        ];

        foreach ($corners as [$sx, $sy]) {
            for ($y = $sy; $y < min($h, $sy + $patch); $y++) {
                for ($x = $sx; $x < min($w, $sx + $patch); $x++) {
                    $c = imagecolorat($img, $x, $y);
                    $samples[] = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
                }
            }
        }

        if (!$samples) return [255,255,255];
        $rs = array_column($samples, 0); $gs = array_column($samples, 1); $bs = array_column($samples, 2);
        sort($rs); sort($gs); sort($bs);
        $m = (int) floor(count($samples) / 2);
        return [$rs[$m], $gs[$m], $bs[$m]];
    }
}

if (!function_exists('thanhduc_v1737_detect_bbox')) {
    function thanhduc_v1737_detect_bbox($source) {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return false;
        }

        $blob = @file_get_contents($source);
        if ($blob === false) return false;
        $src = @imagecreatefromstring($blob);
        if (!$src) return false;

        $sw = imagesx($src); $sh = imagesy($src);
        if ($sw < 2 || $sh < 2 || ($sw * $sh) > 30000000) {
            imagedestroy($src);
            return false;
        }

        $max_sample = 180;
        $scale = min($max_sample / $sw, $max_sample / $sh, 1);
        $w = max(1, (int) round($sw * $scale));
        $h = max(1, (int) round($sh * $scale));

        $sample = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($sample, 255,255,255);
        imagefill($sample, 0,0,$white);
        imagecopyresampled($sample, $src, 0,0,0,0,$w,$h,$sw,$sh);

        [$br,$bg,$bb] = thanhduc_v1737_bg_color($sample,$w,$h);
        // Only normalize predominantly light-background product artwork.
        if ((($br + $bg + $bb) / 3) < 220) {
            imagedestroy($sample); imagedestroy($src);
            return false;
        }

        $mask = array_fill(0, $w * $h, 0);
        $threshold = 34;
        for ($y=0;$y<$h;$y++) {
            for ($x=0;$x<$w;$x++) {
                $c = imagecolorat($sample,$x,$y);
                $r=($c>>16)&255; $g=($c>>8)&255; $b=$c&255;
                $dist = max(abs($r-$br), abs($g-$bg), abs($b-$bb));
                if ($dist >= $threshold) $mask[$y*$w+$x]=1;
            }
        }

        // Remove isolated JPEG noise: a foreground pixel needs nearby support.
        $clean = array_fill(0, $w * $h, 0);
        for ($y=0;$y<$h;$y++) {
            for ($x=0;$x<$w;$x++) {
                if (!$mask[$y*$w+$x]) continue;
                $n=0;
                for ($yy=max(0,$y-1);$yy<=min($h-1,$y+1);$yy++) {
                    for ($xx=max(0,$x-1);$xx<=min($w-1,$x+1);$xx++) {
                        if ($mask[$yy*$w+$xx]) $n++;
                    }
                }
                if ($n >= 3) $clean[$y*$w+$x]=1;
            }
        }

        $visited = array_fill(0, $w*$h, 0);
        $components = [];
        $dirs = [[-1,-1],[0,-1],[1,-1],[-1,0],[1,0],[-1,1],[0,1],[1,1]];

        for ($y=0;$y<$h;$y++) {
            for ($x=0;$x<$w;$x++) {
                $idx=$y*$w+$x;
                if (!$clean[$idx] || $visited[$idx]) continue;

                $qx=[$x]; $qy=[$y]; $head=0; $visited[$idx]=1;
                $area=0; $minx=$maxx=$x; $miny=$maxy=$y;
                while ($head < count($qx)) {
                    $cx=$qx[$head]; $cy=$qy[$head]; $head++; $area++;
                    if ($cx<$minx)$minx=$cx; if ($cx>$maxx)$maxx=$cx;
                    if ($cy<$miny)$miny=$cy; if ($cy>$maxy)$maxy=$cy;
                    foreach ($dirs as [$dx,$dy]) {
                        $nx=$cx+$dx; $ny=$cy+$dy;
                        if ($nx<0||$nx>=$w||$ny<0||$ny>=$h) continue;
                        $ni=$ny*$w+$nx;
                        if ($clean[$ni] && !$visited[$ni]) {
                            $visited[$ni]=1; $qx[]=$nx; $qy[]=$ny;
                        }
                    }
                }
                if ($area >= 6) {
                    $cx=($minx+$maxx)/2; $cy=($miny+$maxy)/2;
                    $dc=sqrt(pow(($cx-$w/2)/max(1,$w/2),2)+pow(($cy-$h/2)/max(1,$h/2),2));
                    $score=$area*(1.25-min(0.55,$dc*0.35));
                    $components[]=['area'=>$area,'score'=>$score,'x1'=>$minx,'y1'=>$miny,'x2'=>$maxx,'y2'=>$maxy];
                }
            }
        }

        if (!$components) {
            imagedestroy($sample); imagedestroy($src);
            return false;
        }

        usort($components, function($a,$b){ return $b['score'] <=> $a['score']; });
        $main=$components[0];
        $x1=$main['x1']; $y1=$main['y1']; $x2=$main['x2']; $y2=$main['y2'];
        $main_area=max(1,$main['area']);
        $gap_limit=max(8,(int)round(max($x2-$x1+1,$y2-$y1+1)*0.22));

        // Merge meaningful nearby components (detached labels/caps), but ignore
        // distant watermarks/noise.
        foreach (array_slice($components,1,20) as $c) {
            if ($c['area'] < max(6,$main_area*0.025)) continue;
            $gx=max(0,max($x1-$c['x2']-1,$c['x1']-$x2-1));
            $gy=max(0,max($y1-$c['y2']-1,$c['y1']-$y2-1));
            if ($gx <= $gap_limit && $gy <= $gap_limit) {
                $x1=min($x1,$c['x1']); $y1=min($y1,$c['y1']);
                $x2=max($x2,$c['x2']); $y2=max($y2,$c['y2']);
            }
        }

        $bw=$x2-$x1+1; $bh=$y2-$y1+1;
        if ($bw < 3 || $bh < 3) {
            imagedestroy($sample); imagedestroy($src); return false;
        }

        $padx=max(3,(int)round($bw*0.08));
        $pady=max(3,(int)round($bh*0.08));
        $x1=max(0,$x1-$padx); $y1=max(0,$y1-$pady);
        $x2=min($w-1,$x2+$padx); $y2=min($h-1,$y2+$pady);

        // Map sample bbox back to original image coordinates.
        $ox1=max(0,(int)floor($x1/$scale));
        $oy1=max(0,(int)floor($y1/$scale));
        $ox2=min($sw-1,(int)ceil(($x2+1)/$scale)-1);
        $oy2=min($sh-1,(int)ceil(($y2+1)/$scale)-1);

        imagedestroy($sample); imagedestroy($src);
        return ['x'=>$ox1,'y'=>$oy1,'w'=>$ox2-$ox1+1,'h'=>$oy2-$oy1+1];
    }
}

if (!function_exists('thanhduc_v1737_generate')) {
    function thanhduc_v1737_generate($source,$destination) {
        $bbox=thanhduc_v1737_detect_bbox($source);
        if (!$bbox) return false;

        $blob=@file_get_contents($source); if ($blob===false) return false;
        $img=@imagecreatefromstring($blob); if (!$img) return false;
        $canvas=imagecreatetruecolor(500,500);
        $white=imagecolorallocate($canvas,255,255,255); imagefill($canvas,0,0,$white);

        $scale=min(450/max(1,$bbox['w']),450/max(1,$bbox['h']));
        $nw=max(1,(int)round($bbox['w']*$scale));
        $nh=max(1,(int)round($bbox['h']*$scale));
        $dx=(int)floor((500-$nw)/2); $dy=(int)floor((500-$nh)/2);

        imagecopyresampled($canvas,$img,$dx,$dy,$bbox['x'],$bbox['y'],$nw,$nh,$bbox['w'],$bbox['h']);
        $ok=imagejpeg($canvas,$destination,91);
        imagedestroy($canvas); imagedestroy($img);
        return (bool)$ok && is_file($destination) && filesize($destination)>500;
    }
}

if (!function_exists('thanhduc_v1737_get_image')) {
    function thanhduc_v1737_get_image($attachment_id) {
        static $cache=[];
        $attachment_id=absint($attachment_id);
        if (!$attachment_id || !wp_attachment_is_image($attachment_id)) return false;
        if (array_key_exists($attachment_id,$cache)) return $cache[$attachment_id];

        $target=thanhduc_v1737_target($attachment_id);
        if (!$target) return $cache[$attachment_id]=false;

        if (!is_file($target['path'])) {
            $lock=@fopen($target['path'].'.lock','c');
            if ($lock) @flock($lock,LOCK_EX);
            if (!is_file($target['path'])) {
                $ok=thanhduc_v1737_generate($target['source'],$target['path']);
                if (!$ok && is_file($target['path'])) @unlink($target['path']);
            }
            if ($lock) { @flock($lock,LOCK_UN); @fclose($lock); @unlink($target['path'].'.lock'); }
        }

        if (!is_file($target['path']) || filesize($target['path'])<500) {
            return $cache[$attachment_id]=false;
        }

        foreach (glob(trailingslashit($target['dir']).'v4-'.$attachment_id.'-*.jpg') ?: [] as $f) {
            if ($f!==$target['path'] && is_file($f)) @unlink($f);
        }

        return $cache[$attachment_id]=[$target['url'],500,500,true];
    }
}

add_filter('single_product_archive_thumbnail_size', function($size){
    return (function_exists('is_product') && is_product()) ? thanhduc_v1737_size_name() : $size;
}, 9000);

add_filter('woocommerce_gallery_image_size', function($size){
    return (function_exists('is_product') && is_product()) ? thanhduc_v1737_size_name() : $size;
}, 9000);

add_filter('image_downsize', function($downsize,$attachment_id,$size){
    if ($size !== thanhduc_v1737_size_name()) return $downsize;
    $v4=thanhduc_v1737_get_image($attachment_id);
    if ($v4) return $v4;
    $fallback=wp_get_attachment_image_src($attachment_id,'woocommerce_single');
    return $fallback ?: $downsize;
}, 1, 3);

add_filter('wp_calculate_image_srcset', function($sources,$size_array,$image_src){
    if (is_string($image_src) && strpos($image_src,'/tdt-related-normalized/v4-')!==false) return false;
    return $sources;
}, 1, 3);

add_filter('body_class', function($classes){
    if (function_exists('is_product') && is_product()) $classes[]='tdt-single-product-v1737';
    return array_values(array_unique($classes));
}, 70);

add_action('wp_enqueue_scripts', function(){
    if (!function_exists('is_product') || !is_product()) return;
    $rel='assets/css/single-product-v1737.css';
    $path=THANHDUC_TOOLS_DIR.$rel;
    if (is_file($path)) {
        wp_enqueue_style('thanhduc-single-product-v1737',THANHDUC_TOOLS_URL.$rel,['thanhduc-single-product-v1736'],(string)filemtime($path));
    }
}, 9900);
