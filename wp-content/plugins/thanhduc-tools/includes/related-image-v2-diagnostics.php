<?php
/** Temporary v1.7.3.4 normalized-image occupancy diagnostics. */
if (!defined('ABSPATH')) exit;

if (!function_exists('thanhduc_v2diag_bbox')) {
    function thanhduc_v2diag_bbox($path) {
        if (!is_file($path) || !function_exists('imagecreatefromstring')) return false;
        $blob = @file_get_contents($path);
        if ($blob === false) return false;
        $img = @imagecreatefromstring($blob);
        if (!$img) return false;
        $w = imagesx($img); $h = imagesy($img);
        $rows = array_fill(0, $h, 0);
        $cols = array_fill(0, $w, 0);
        for ($y=0; $y<$h; $y++) {
            for ($x=0; $x<$w; $x++) {
                $c = imagecolorat($img,$x,$y);
                $r=($c>>16)&255; $g=($c>>8)&255; $b=$c&255;
                if (max(255-$r,255-$g,255-$b) < 24) continue;
                $rows[$y]++; $cols[$x]++;
            }
        }
        imagedestroy($img);
        $mr=max($rows?:[0]); $mc=max($cols?:[0]);
        if ($mr<2 || $mc<2) return false;
        $rt=max(2,(int)ceil($mr*0.12)); $ct=max(2,(int)ceil($mc*0.12));
        $miny=0; while($miny<$h && $rows[$miny]<$rt) $miny++;
        $maxy=$h-1; while($maxy>=0 && $rows[$maxy]<$rt) $maxy--;
        $minx=0; while($minx<$w && $cols[$minx]<$ct) $minx++;
        $maxx=$w-1; while($maxx>=0 && $cols[$maxx]<$ct) $maxx--;
        if ($minx>$maxx || $miny>$maxy) return false;
        $bw=$maxx-$minx+1; $bh=$maxy-$miny+1;
        return [
            'x'=>$minx,'y'=>$miny,'w'=>$bw,'h'=>$bh,
            'w_ratio'=>round($bw/$w,3),'h_ratio'=>round($bh/$h,3),
            'max_ratio'=>round(max($bw/$w,$bh/$h),3),
            'area_ratio'=>round(($bw*$bh)/($w*$h),3),
        ];
    }
}

add_action('rest_api_init', function(){
    register_rest_route('thanhduc-tools/v1','/related-image-v2-occupancy',[
        'methods'=>'GET','permission_callback'=>'__return_true',
        'callback'=>function(WP_REST_Request $request){
            $slug=sanitize_title((string)($request->get_param('slug')?:'epson-057-mau-do-nhat'));
            $post=get_page_by_path($slug,OBJECT,'product');
            if(!$post || !function_exists('wc_get_related_products')) return new WP_REST_Response(['ok'=>false],404);
            $uploads=wp_upload_dir(); $items=[];
            foreach(wc_get_related_products((int)$post->ID,4) as $pid){
                $p=wc_get_product($pid); if(!$p) continue;
                $aid=(int)$p->get_image_id();
                $v2=($aid && function_exists('thanhduc_v1734_get_image'))?thanhduc_v1734_get_image($aid):false;
                $path='';
                if($v2 && !empty($v2[0])) $path=str_replace(trailingslashit($uploads['baseurl']),trailingslashit($uploads['basedir']),$v2[0]);
                $items[]=[
                    'product_id'=>(int)$pid,'name'=>$p->get_name(),'image_id'=>$aid,
                    'v2_url'=>$v2?$v2[0]:'','exists'=>(bool)($path&&is_file($path)),
                    'bytes'=>($path&&is_file($path))?(int)filesize($path):0,
                    'bbox'=>($path&&is_file($path))?thanhduc_v2diag_bbox($path):false,
                ];
            }
            $r=rest_ensure_response(['ok'=>true,'version'=>defined('THANHDUC_TOOLS_VERSION')?THANHDUC_TOOLS_VERSION:'','items'=>$items]);
            $r->header('Cache-Control','no-store'); return $r;
        }
    ]);
});
