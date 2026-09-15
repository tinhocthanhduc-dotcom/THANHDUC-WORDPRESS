<?php
/**
 * v1.7.3.4 - Robust GD normalization for Related Products thumbnails.
 *
 * Root cause fixed here: the host has GD but no Imagick. Legacy JPEGs contain
 * near-white / light-gray compression noise, so the previous per-pixel trim
 * treated the whole canvas as foreground. This version estimates the background
 * from image borders, filters sparse noise by row/column density, selects the
 * dominant foreground segment, then regenerates a clean 500x500 derivative.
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
            (string) @filesize($source) . '|500x500|inner440|v1734-bg-density'
        ), 0, 12);

        $filename = absint($attachment_id) . '-v2-' . $signature . '.jpg';

        return [
            'source' => $source,
            'path'   => trailingslashit($dir) . $filename,
            'url'    => trailingslashit($url) . $filename,
            'dir'    => $dir,
            'name'   => $filename,
        ];
    }
}

if (!function_exists('thanhduc_v1734_median')) {
    function thanhduc_v1734_median(array $values) {
        if (!$values) {
            return 255;
        }
        sort($values, SORT_NUMERIC);
        $count = count($values);
        $mid = intdiv($count, 2);
        if ($count % 2) {
            return (int) $values[$mid];
        }
        return (int) round(($values[$mid - 1] + $values[$mid]) / 2);
    }
}

if (!function_exists('thanhduc_v1734_best_segment')) {
    function thanhduc_v1734_best_segment(array $counts, $threshold, $max_gap = 2) {
        $n = count($counts);
        if (!$n) {
            return false;
        }

        $best = false;
        $best_score = -1;
        $start = null;
        $last_sig = null;
        $score = 0;
        $gap = 0;

        $finalize = function () use (&$best, &$best_score, &$start, &$last_sig, &$score) {
            if ($start === null || $last_sig === null) {
                return;
            }
            $length = max(1, $last_sig - $start + 1);
            $weighted = $score * (1 + min(1.5, $length / 80));
            if ($weighted > $best_score) {
                $best_score = $weighted;
                $best = [$start, $last_sig, $score];
            }
        };

        for ($i = 0; $i < $n; $i++) {
            if ($counts[$i] >= $threshold) {
                if ($start === null) {
                    $start = $i;
                    $score = 0;
                }
                $last_sig = $i;
                $score += $counts[$i];
                $gap = 0;
                continue;
            }

            if ($start !== null) {
                $gap++;
                if ($gap > $max_gap) {
                    $finalize();
                    $start = null;
                    $last_sig = null;
                    $score = 0;
                    $gap = 0;
                }
            }
        }

        $finalize();
        return $best;
    }
}

if (!function_exists('thanhduc_v1734_detect_bbox')) {
    function thanhduc_v1734_detect_bbox($analysis, $width, $height, $tolerance_add = 0, $density_factor = 0.15) {
        if (!$analysis || $width < 2 || $height < 2) {
            return false;
        }

        $rs = [];
        $gs = [];
        $bs = [];
        $step_x = max(1, (int) floor($width / 80));
        $step_y = max(1, (int) floor($height / 80));

        $read_rgb = function ($img, $x, $y) {
            $rgba = imagecolorat($img, $x, $y);
            return [
                ($rgba >> 16) & 0xFF,
                ($rgba >> 8) & 0xFF,
                $rgba & 0xFF,
            ];
        };

        for ($x = 0; $x < $width; $x += $step_x) {
            foreach ([0, $height - 1] as $y) {
                [$r, $g, $b] = $read_rgb($analysis, $x, $y);
                $rs[] = $r; $gs[] = $g; $bs[] = $b;
            }
        }
        for ($y = 0; $y < $height; $y += $step_y) {
            foreach ([0, $width - 1] as $x) {
                [$r, $g, $b] = $read_rgb($analysis, $x, $y);
                $rs[] = $r; $gs[] = $g; $bs[] = $b;
            }
        }

        $bg_r = thanhduc_v1734_median($rs);
        $bg_g = thanhduc_v1734_median($gs);
        $bg_b = thanhduc_v1734_median($bs);

        $border_diffs = [];
        $sample_count = min(count($rs), count($gs), count($bs));
        for ($i = 0; $i < $sample_count; $i++) {
            $border_diffs[] = max(
                abs($rs[$i] - $bg_r),
                abs($gs[$i] - $bg_g),
                abs($bs[$i] - $bg_b)
            );
        }

        $median_noise = thanhduc_v1734_median($border_diffs);
        $tolerance = min(46, max(18, ($median_noise * 3) + 12 + (int) $tolerance_add));

        $rows = array_fill(0, $height, 0);
        $cols = array_fill(0, $width, 0);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                [$r, $g, $b] = $read_rgb($analysis, $x, $y);
                $diff = max(abs($r - $bg_r), abs($g - $bg_g), abs($b - $bg_b));
                if ($diff < $tolerance) {
                    continue;
                }
                $rows[$y]++;
                $cols[$x]++;
            }
        }

        $max_row = max($rows ?: [0]);
        $max_col = max($cols ?: [0]);
        if ($max_row < 2 || $max_col < 2) {
            return false;
        }

        $row_threshold = max(3, (int) ceil($max_row * $density_factor));
        $col_threshold = max(3, (int) ceil($max_col * $density_factor));

        $row_segment = thanhduc_v1734_best_segment($rows, $row_threshold, 2);
        $col_segment = thanhduc_v1734_best_segment($cols, $col_threshold, 2);
        if (!$row_segment || !$col_segment) {
            return false;
        }

        [$min_y, $max_y] = $row_segment;
        [$min_x, $max_x] = $col_segment;

        if ($min_x >= $max_x || $min_y >= $max_y) {
            return false;
        }

        $box_w = $max_x - $min_x + 1;
        $box_h = $max_y - $min_y + 1;
        $pad_x = max(3, (int) round($box_w * 0.12));
        $pad_y = max(3, (int) round($box_h * 0.12));

        $min_x = max(0, $min_x - $pad_x);
        $max_x = min($width - 1, $max_x + $pad_x);
        $min_y = max(0, $min_y - $pad_y);
        $max_y = min($height - 1, $max_y + $pad_y);

        return [
            'x' => $min_x,
            'y' => $min_y,
            'w' => $max_x - $min_x + 1,
            'h' => $max_y - $min_y + 1,
            'bg' => [$bg_r, $bg_g, $bg_b],
            'tolerance' => $tolerance,
            'row_threshold' => $row_threshold,
            'col_threshold' => $col_threshold,
        ];
    }
}

if (!function_exists('thanhduc_v1734_generate_with_gd')) {
    function thanhduc_v1734_generate_with_gd($source, $destination) {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return false;
        }

        [$canvas_w, $canvas_h, $inner] = thanhduc_v1734_dimensions();

        $blob = @file_get_contents($source);
        if ($blob === false) {
            return false;
        }

        $image = @imagecreatefromstring($blob);
        if (!$image) {
            return false;
        }

        $src_w = imagesx($image);
        $src_h = imagesy($image);
        if ($src_w < 2 || $src_h < 2 || ($src_w * $src_h) > 30000000) {
            imagedestroy($image);
            return false;
        }

        $analysis_max = 420;
        $analysis_scale = min(1, $analysis_max / max($src_w, $src_h));
        $aw = max(2, (int) round($src_w * $analysis_scale));
        $ah = max(2, (int) round($src_h * $analysis_scale));

        $analysis = imagecreatetruecolor($aw, $ah);
        $white = imagecolorallocate($analysis, 255, 255, 255);
        imagefill($analysis, 0, 0, $white);
        imagealphablending($analysis, true);
        imagecopyresampled($analysis, $image, 0, 0, 0, 0, $aw, $ah, $src_w, $src_h);

        $bbox = thanhduc_v1734_detect_bbox($analysis, $aw, $ah, 0, 0.15);

        if ($bbox) {
            $bbox_area_ratio = ($bbox['w'] * $bbox['h']) / max(1, $aw * $ah);
            $bbox_span_ratio = max($bbox['w'] / $aw, $bbox['h'] / $ah);

            if ($bbox_area_ratio > 0.70 || $bbox_span_ratio > 0.94) {
                $tighter = thanhduc_v1734_detect_bbox($analysis, $aw, $ah, 10, 0.20);
                if ($tighter) {
                    $tight_area = ($tighter['w'] * $tighter['h']) / max(1, $aw * $ah);
                    if ($tight_area >= 0.002 && $tight_area < $bbox_area_ratio * 0.90) {
                        $bbox = $tighter;
                    }
                }
            }
        }

        imagedestroy($analysis);

        if (!$bbox) {
            imagedestroy($image);
            return false;
        }

        $ratio_x = $src_w / $aw;
        $ratio_y = $src_h / $ah;

        $crop_x = max(0, (int) floor($bbox['x'] * $ratio_x));
        $crop_y = max(0, (int) floor($bbox['y'] * $ratio_y));
        $crop_w = min($src_w - $crop_x, max(1, (int) ceil($bbox['w'] * $ratio_x)));
        $crop_h = min($src_h - $crop_y, max(1, (int) ceil($bbox['h'] * $ratio_y)));

        if ($crop_w < 2 || $crop_h < 2) {
            imagedestroy($image);
            return false;
        }

        $scale = min($inner / $crop_w, $inner / $crop_h);
        $new_w = max(1, (int) round($crop_w * $scale));
        $new_h = max(1, (int) round($crop_h * $scale));

        $canvas = imagecreatetruecolor($canvas_w, $canvas_h);
        $canvas_white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $canvas_white);

        $dst_x = (int) floor(($canvas_w - $new_w) / 2);
        $dst_y = (int) floor(($canvas_h - $new_h) / 2);

        imagecopyresampled(
            $canvas,
            $image,
            $dst_x,
            $dst_y,
            $crop_x,
            $crop_y,
            $new_w,
            $new_h,
            $crop_w,
            $crop_h
        );

        $written = imagejpeg($canvas, $destination, 90);
        imagedestroy($canvas);
        imagedestroy($image);

        return (bool) $written && is_file($destination) && filesize($destination) > 500;
    }
}

if (!function_exists('thanhduc_v1734_get_image')) {
    function thanhduc_v1734_get_image($attachment_id) {
        static $cache = [];

        $attachment_id = absint($attachment_id);
        if (!$attachment_id || !wp_attachment_is_image($attachment_id)) {
            return false;
        }

        if (array_key_exists($attachment_id, $cache)) {
            return $cache[$attachment_id];
        }

        $target = thanhduc_v1734_target($attachment_id);
        if (!$target) {
            return $cache[$attachment_id] = false;
        }

        if (!is_file($target['path'])) {
            $lock_path = $target['path'] . '.lock';
            $lock = @fopen($lock_path, 'c');
            if ($lock) {
                @flock($lock, LOCK_EX);
            }

            if (!is_file($target['path'])) {
                $ok = thanhduc_v1734_generate_with_gd($target['source'], $target['path']);
                if (!$ok && is_file($target['path'])) {
                    @unlink($target['path']);
                }
            }

            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
                @unlink($lock_path);
            }
        }

        if (!is_file($target['path']) || filesize($target['path']) < 500) {
            return $cache[$attachment_id] = false;
        }

        $cache[$attachment_id] = [$target['url'], 500, 500, true];
        return $cache[$attachment_id];
    }
}

add_filter('single_product_archive_thumbnail_size', function ($size) {
    if (function_exists('is_product') && is_product()) {
        return thanhduc_v1734_size_name();
    }
    return $size;
}, 1001);

add_filter('image_downsize', function ($downsize, $attachment_id, $size) {
    if ($size !== thanhduc_v1734_size_name()) {
        return $downsize;
    }

    $normalized = thanhduc_v1734_get_image($attachment_id);
    if ($normalized) {
        return $normalized;
    }

    return $downsize;
}, 5, 3);
