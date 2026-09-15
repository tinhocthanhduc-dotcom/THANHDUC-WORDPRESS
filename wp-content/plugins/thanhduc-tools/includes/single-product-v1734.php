<?php
/**
 * v1.7.3.4 - Robust GD normalization for Related Products thumbnails.
 *
 * Production diagnostics proved the render path is correct and the host has GD
 * but no Imagick. Legacy JPEG background/compression noise caused v1.7.3.3 to
 * keep almost the whole canvas. This version estimates border background color,
 * removes sparse noise by density, selects the dominant foreground segment and
 * regenerates a clean 500x500 thumbnail.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_v1734_size_name')) {
    function thanhduc_v1734_size_name() {
        return 'tdt_related_normalized_v2';
    }
}

if (!function_exists('thanhduc_v1734_dimensions')) {
    function thanhduc_v1734_dimensions() {
        return [500, 500, 440];
    }
}

if (!function_exists('thanhduc_v1734_target')) {
    function thanhduc_v1734_target($attachment_id) {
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
            (string) @filesize($source) . '|500x500|inner440|v1734-bg-density-2'
        ), 0, 12);
        $filename = 'v2-' . absint($attachment_id) . '-' . $signature . '.jpg';
        return [
            'source' => $source,
            'path'   => trailingslashit($dir) . $filename,
            'url'    => trailingslashit($url) . $filename,
            'dir'    => $dir,
        ];
    }
}

if (!function_exists('thanhduc_v1734_median')) {
    function thanhduc_v1734_median(array $values) {
        if (!$values) return 255;
        sort($values, SORT_NUMERIC);
        $count = count($values);
        $mid = intdiv($count, 2);
        return ($count % 2)
            ? (int) $values[$mid]
            : (int) round(($values[$mid - 1] + $values[$mid]) / 2);
    }
}

if (!function_exists('thanhduc_v1734_best_segment')) {
    function thanhduc_v1734_best_segment(array $counts, $threshold, $max_gap = 2) {
        $best = false;
        $best_score = -1;
        $start = null;
        $last = null;
        $score = 0;
        $gap = 0;
        $finish = function () use (&$best, &$best_score, &$start, &$last, &$score) {
            if ($start === null || $last === null) return;
            $length = max(1, $last - $start + 1);
            $weighted = $score * (1 + min(1.5, $length / 80));
            if ($weighted > $best_score) {
                $best_score = $weighted;
                $best = [$start, $last];
            }
        };
        foreach ($counts as $i => $count) {
            if ($count >= $threshold) {
                if ($start === null) {
                    $start = $i;
                    $score = 0;
                }
                $last = $i;
                $score += $count;
                $gap = 0;
            } elseif ($start !== null && ++$gap > $max_gap) {
                $finish();
                $start = null;
                $last = null;
                $score = 0;
                $gap = 0;
            }
        }
        $finish();
        return $best;
    }
}

if (!function_exists('thanhduc_v1734_detect_bbox')) {
    function thanhduc_v1734_detect_bbox($img, $w, $h, $tolerance_add = 0, $density_factor = 0.15) {
        if (!$img || $w < 2 || $h < 2) return false;
        $rgb = function ($image, $x, $y) {
            $c = imagecolorat($image, $x, $y);
            return [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
        };
        $rs = $gs = $bs = [];
        $sx = max(1, (int) floor($w / 80));
        $sy = max(1, (int) floor($h / 80));
        for ($x = 0; $x < $w; $x += $sx) {
            foreach ([0, $h - 1] as $y) {
                [$r, $g, $b] = $rgb($img, $x, $y);
                $rs[] = $r; $gs[] = $g; $bs[] = $b;
            }
        }
        for ($y = 0; $y < $h; $y += $sy) {
            foreach ([0, $w - 1] as $x) {
                [$r, $g, $b] = $rgb($img, $x, $y);
                $rs[] = $r; $gs[] = $g; $bs[] = $b;
            }
        }
        $bg_r = thanhduc_v1734_median($rs);
        $bg_g = thanhduc_v1734_median($gs);
        $bg_b = thanhduc_v1734_median($bs);
        $noise = [];
        $n = min(count($rs), count($gs), count($bs));
        for ($i = 0; $i < $n; $i++) {
            $noise[] = max(abs($rs[$i] - $bg_r), abs($gs[$i] - $bg_g), abs($bs[$i] - $bg_b));
        }
        $median_noise = thanhduc_v1734_median($noise);
        $tolerance = min(54, max(20, ($median_noise * 3) + 14 + (int) $tolerance_add));
        $rows = array_fill(0, $h, 0);
        $cols = array_fill(0, $w, 0);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                [$r, $g, $b] = $rgb($img, $x, $y);
                if (max(abs($r - $bg_r), abs($g - $bg_g), abs($b - $bg_b)) < $tolerance) continue;
                $rows[$y]++;
                $cols[$x]++;
            }
        }
        $max_row = max($rows ?: [0]);
        $max_col = max($cols ?: [0]);
        if ($max_row < 2 || $max_col < 2) return false;
        $row_segment = thanhduc_v1734_best_segment($rows, max(3, (int) ceil($max_row * $density_factor)), 2);
        $col_segment = thanhduc_v1734_best_segment($cols, max(3, (int) ceil($max_col * $density_factor)), 2);
        if (!$row_segment || !$col_segment) return false;
        [$min_y, $max_y] = $row_segment;
        [$min_x, $max_x] = $col_segment;
        if ($min_x >= $max_x || $min_y >= $max_y) return false;
        $bw = $max_x - $min_x + 1;
        $bh = $max_y - $min_y + 1;
        $px = max(3, (int) round($bw * 0.10));
        $py = max(3, (int) round($bh * 0.10));
        $min_x = max(0, $min_x - $px);
        $max_x = min($w - 1, $max_x + $px);
        $min_y = max(0, $min_y - $py);
        $max_y = min($h - 1, $max_y + $py);
        return ['x' => $min_x, 'y' => $min_y, 'w' => $max_x - $min_x + 1, 'h' => $max_y - $min_y + 1];
    }
}

if (!function_exists('thanhduc_v1734_generate_with_gd')) {
    function thanhduc_v1734_generate_with_gd($source, $destination) {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) return false;
        $blob = @file_get_contents($source);
        if ($blob === false) return false;
        $source_img = @imagecreatefromstring($blob);
        if (!$source_img) return false;
        $src_w = imagesx($source_img);
        $src_h = imagesy($source_img);
        if ($src_w < 2 || $src_h < 2 || ($src_w * $src_h) > 30000000) {
            imagedestroy($source_img);
            return false;
        }
        $analysis_max = 420;
        $factor = min(1, $analysis_max / max($src_w, $src_h));
        $aw = max(2, (int) round($src_w * $factor));
        $ah = max(2, (int) round($src_h * $factor));
        $analysis = imagecreatetruecolor($aw, $ah);
        $white = imagecolorallocate($analysis, 255, 255, 255);
        imagefill($analysis, 0, 0, $white);
        imagecopyresampled($analysis, $source_img, 0, 0, 0, 0, $aw, $ah, $src_w, $src_h);
        $bbox = thanhduc_v1734_detect_bbox($analysis, $aw, $ah, 0, 0.15);
        if ($bbox) {
            $area = ($bbox['w'] * $bbox['h']) / max(1, $aw * $ah);
            $span = max($bbox['w'] / $aw, $bbox['h'] / $ah);
            if ($area > 0.70 || $span > 0.94) {
                $tight = thanhduc_v1734_detect_bbox($analysis, $aw, $ah, 12, 0.22);
                if ($tight) {
                    $tight_area = ($tight['w'] * $tight['h']) / max(1, $aw * $ah);
                    if ($tight_area >= 0.002 && $tight_area < ($area * 0.92)) $bbox = $tight;
                }
            }
        }
        imagedestroy($analysis);
        if (!$bbox) {
            imagedestroy($source_img);
            return false;
        }
        $rx = $src_w / $aw;
        $ry = $src_h / $ah;
        $crop_x = max(0, (int) floor($bbox['x'] * $rx));
        $crop_y = max(0, (int) floor($bbox['y'] * $ry));
        $crop_w = min($src_w - $crop_x, max(1, (int) ceil($bbox['w'] * $rx)));
        $crop_h = min($src_h - $crop_y, max(1, (int) ceil($bbox['h'] * $ry)));
        if ($crop_w < 2 || $crop_h < 2) {
            imagedestroy($source_img);
            return false;
        }
        [$canvas_w, $canvas_h, $inner] = thanhduc_v1734_dimensions();
        $scale = min($inner / $crop_w, $inner / $crop_h);
        $new_w = max(1, (int) round($crop_w * $scale));
        $new_h = max(1, (int) round($crop_h * $scale));
        $canvas = imagecreatetruecolor($canvas_w, $canvas_h);
        $canvas_white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $canvas_white);
        imagecopyresampled($canvas, $source_img,
            (int) floor(($canvas_w - $new_w) / 2),
            (int) floor(($canvas_h - $new_h) / 2),
            $crop_x, $crop_y, $new_w, $new_h, $crop_w, $crop_h
        );
        $written = imagejpeg($canvas, $destination, 90);
        imagedestroy($canvas);
        imagedestroy($source_img);
        return (bool) $written && is_file($destination) && filesize($destination) > 500;
    }
}

if (!function_exists('thanhduc_v1734_cleanup')) {
    function thanhduc_v1734_cleanup($attachment_id, $keep_path, $dir) {
        $files = glob(trailingslashit($dir) . 'v2-' . absint($attachment_id) . '-*.jpg');
        if (!$files) return;
        foreach ($files as $file) {
            if ($file !== $keep_path && is_file($file)) @unlink($file);
        }
    }
}

if (!function_exists('thanhduc_v1734_get_image')) {
    function thanhduc_v1734_get_image($attachment_id) {
        static $cache = [];
        $attachment_id = absint($attachment_id);
        if (!$attachment_id || !wp_attachment_is_image($attachment_id)) return false;
        if (array_key_exists($attachment_id, $cache)) return $cache[$attachment_id];
        $target = thanhduc_v1734_target($attachment_id);
        if (!$target) return $cache[$attachment_id] = false;
        if (!is_file($target['path'])) {
            $lock_path = $target['path'] . '.lock';
            $lock = @fopen($lock_path, 'c');
            if ($lock) @flock($lock, LOCK_EX);
            if (!is_file($target['path'])) {
                $ok = thanhduc_v1734_generate_with_gd($target['source'], $target['path']);
                if (!$ok && is_file($target['path'])) @unlink($target['path']);
            }
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
                @unlink($lock_path);
            }
        }
        if (!is_file($target['path']) || filesize($target['path']) < 500) return $cache[$attachment_id] = false;
        thanhduc_v1734_cleanup($attachment_id, $target['path'], $target['dir']);
        return $cache[$attachment_id] = [$target['url'], 500, 500, true];
    }
}

add_filter('single_product_archive_thumbnail_size', function ($size) {
    if (function_exists('is_product') && is_product()) return thanhduc_v1734_size_name();
    return $size;
}, 1001);

add_filter('image_downsize', function ($downsize, $attachment_id, $size) {
    if ($size !== thanhduc_v1734_size_name()) return $downsize;
    $normalized = thanhduc_v1734_get_image($attachment_id);
    if ($normalized) return $normalized;
    if (function_exists('thanhduc_v1733_get_normalized_image')) {
        $fallback = thanhduc_v1733_get_normalized_image($attachment_id);
        if ($fallback) return $fallback;
    }
    return $downsize;
}, 5, 3);
