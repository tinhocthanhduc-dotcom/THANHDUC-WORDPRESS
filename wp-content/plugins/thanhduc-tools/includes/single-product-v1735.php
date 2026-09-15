<?php
/**
 * v1.7.3.5 - Final product-image normalization.
 *
 * v1.7.3.4 fixed the first-pass GD crop, but some legacy images still contain
 * large internal white regions or are attached from old thumbnail assets. This
 * pass normalizes the already-clean v1.7.3.4 derivative one more time, where
 * the outer background is guaranteed white. It is used for both Related cards
 * and the visible single-product gallery image.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_v1735_size_name')) {
    function thanhduc_v1735_size_name() {
        return 'tdt_product_normalized_v3';
    }
}

if (!function_exists('thanhduc_v1735_dimensions')) {
    function thanhduc_v1735_dimensions() {
        return [500, 500, 440];
    }
}

if (!function_exists('thanhduc_v1735_best_segment')) {
    function thanhduc_v1735_best_segment(array $counts, $threshold, $max_gap = 3) {
        $best = false;
        $best_score = -1;
        $start = null;
        $last = null;
        $score = 0;
        $gap = 0;

        $finish = function () use (&$best, &$best_score, &$start, &$last, &$score) {
            if ($start === null || $last === null) {
                return;
            }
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
            } elseif ($start !== null) {
                $gap++;
                if ($gap > $max_gap) {
                    $finish();
                    $start = null;
                    $last = null;
                    $score = 0;
                    $gap = 0;
                }
            }
        }
        $finish();
        return $best;
    }
}

if (!function_exists('thanhduc_v1735_detect_bbox')) {
    function thanhduc_v1735_detect_bbox($img, $w, $h) {
        if (!$img || $w < 2 || $h < 2) {
            return false;
        }

        $rows = array_fill(0, $h, 0);
        $cols = array_fill(0, $w, 0);

        // v1.7.3.4 writes onto a pure-white canvas. A 22-point distance safely
        // ignores JPEG ringing while retaining pale product packaging/labels.
        $threshold = 22;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                $r = ($c >> 16) & 255;
                $g = ($c >> 8) & 255;
                $b = $c & 255;
                if (max(255 - $r, 255 - $g, 255 - $b) < $threshold) {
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

        $row_segment = thanhduc_v1735_best_segment($rows, max(2, (int) ceil($max_row * 0.08)), 3);
        $col_segment = thanhduc_v1735_best_segment($cols, max(2, (int) ceil($max_col * 0.08)), 3);
        if (!$row_segment || !$col_segment) {
            return false;
        }

        [$min_y, $max_y] = $row_segment;
        [$min_x, $max_x] = $col_segment;
        if ($min_x >= $max_x || $min_y >= $max_y) {
            return false;
        }

        $bw = $max_x - $min_x + 1;
        $bh = $max_y - $min_y + 1;

        // Keep a small breathing margin around the actual object, not around
        // the legacy source canvas.
        $pad_x = max(3, (int) round($bw * 0.06));
        $pad_y = max(3, (int) round($bh * 0.06));
        $min_x = max(0, $min_x - $pad_x);
        $max_x = min($w - 1, $max_x + $pad_x);
        $min_y = max(0, $min_y - $pad_y);
        $max_y = min($h - 1, $max_y + $pad_y);

        return [
            'x' => $min_x,
            'y' => $min_y,
            'w' => $max_x - $min_x + 1,
            'h' => $max_y - $min_y + 1,
        ];
    }
}

if (!function_exists('thanhduc_v1735_v2_path')) {
    function thanhduc_v1735_v2_path($attachment_id) {
        if (!function_exists('thanhduc_v1734_get_image')) {
            return false;
        }
        $v2 = thanhduc_v1734_get_image($attachment_id);
        if (!$v2 || empty($v2[0])) {
            return false;
        }

        $uploads = wp_upload_dir();
        if (empty($uploads['basedir'])) {
            return false;
        }

        $path_part = parse_url((string) $v2[0], PHP_URL_PATH);
        $filename = $path_part ? basename($path_part) : '';
        if ($filename === '') {
            return false;
        }

        $path = trailingslashit($uploads['basedir']) . 'tdt-related-normalized/' . $filename;
        if (!is_file($path) || !is_readable($path)) {
            return false;
        }

        return ['path' => $path, 'v2' => $v2];
    }
}

if (!function_exists('thanhduc_v1735_target')) {
    function thanhduc_v1735_target($attachment_id, $v2_path) {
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
            (string) @filemtime($v2_path) . '|' .
            (string) @filesize($v2_path) . '|500x500|inner440|v1735-final-pass-1'
        ), 0, 12);
        $filename = 'v3-' . absint($attachment_id) . '-' . $signature . '.jpg';

        return [
            'path' => trailingslashit($dir) . $filename,
            'url' => trailingslashit($url) . $filename,
            'dir' => $dir,
        ];
    }
}

if (!function_exists('thanhduc_v1735_generate')) {
    function thanhduc_v1735_generate($source, $destination) {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return false;
        }

        $blob = @file_get_contents($source);
        if ($blob === false) {
            return false;
        }
        $img = @imagecreatefromstring($blob);
        if (!$img) {
            return false;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $bbox = thanhduc_v1735_detect_bbox($img, $w, $h);
        if (!$bbox) {
            imagedestroy($img);
            return false;
        }

        [$canvas_w, $canvas_h, $inner] = thanhduc_v1735_dimensions();
        $crop_w = max(1, (int) $bbox['w']);
        $crop_h = max(1, (int) $bbox['h']);
        $scale = min($inner / $crop_w, $inner / $crop_h);
        $new_w = max(1, (int) round($crop_w * $scale));
        $new_h = max(1, (int) round($crop_h * $scale));

        $canvas = imagecreatetruecolor($canvas_w, $canvas_h);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);

        imagecopyresampled(
            $canvas,
            $img,
            (int) floor(($canvas_w - $new_w) / 2),
            (int) floor(($canvas_h - $new_h) / 2),
            (int) $bbox['x'],
            (int) $bbox['y'],
            $new_w,
            $new_h,
            $crop_w,
            $crop_h
        );

        $written = imagejpeg($canvas, $destination, 90);
        imagedestroy($canvas);
        imagedestroy($img);

        return (bool) $written && is_file($destination) && filesize($destination) > 500;
    }
}

if (!function_exists('thanhduc_v1735_cleanup')) {
    function thanhduc_v1735_cleanup($attachment_id, $keep_path, $dir) {
        $files = glob(trailingslashit($dir) . 'v3-' . absint($attachment_id) . '-*.jpg');
        if (!$files) {
            return;
        }
        foreach ($files as $file) {
            if ($file !== $keep_path && is_file($file)) {
                @unlink($file);
            }
        }
    }
}

if (!function_exists('thanhduc_v1735_get_image')) {
    function thanhduc_v1735_get_image($attachment_id) {
        static $cache = [];
        $attachment_id = absint($attachment_id);
        if (!$attachment_id || !wp_attachment_is_image($attachment_id)) {
            return false;
        }
        if (array_key_exists($attachment_id, $cache)) {
            return $cache[$attachment_id];
        }

        $v2_source = thanhduc_v1735_v2_path($attachment_id);
        if (!$v2_source) {
            return $cache[$attachment_id] = false;
        }
        $target = thanhduc_v1735_target($attachment_id, $v2_source['path']);
        if (!$target) {
            return $cache[$attachment_id] = $v2_source['v2'];
        }

        if (!is_file($target['path'])) {
            $lock_path = $target['path'] . '.lock';
            $lock = @fopen($lock_path, 'c');
            if ($lock) {
                @flock($lock, LOCK_EX);
            }
            if (!is_file($target['path'])) {
                $ok = thanhduc_v1735_generate($v2_source['path'], $target['path']);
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
            return $cache[$attachment_id] = $v2_source['v2'];
        }

        thanhduc_v1735_cleanup($attachment_id, $target['path'], $target['dir']);
        return $cache[$attachment_id] = [$target['url'], 500, 500, true];
    }
}

// Related/archive cards shown inside a single-product page.
add_filter('single_product_archive_thumbnail_size', function ($size) {
    if (function_exists('is_product') && is_product()) {
        return thanhduc_v1735_size_name();
    }
    return $size;
}, 1200);

// Visible image inside the single-product gallery. The full-size original used
// by zoom/lightbox is intentionally left untouched.
add_filter('woocommerce_gallery_image_size', function ($size) {
    if (function_exists('is_product') && is_product()) {
        return thanhduc_v1735_size_name();
    }
    return $size;
}, 1200);

add_filter('image_downsize', function ($downsize, $attachment_id, $size) {
    if ($size !== thanhduc_v1735_size_name()) {
        return $downsize;
    }
    $normalized = thanhduc_v1735_get_image($attachment_id);
    return $normalized ?: $downsize;
}, 1, 3);

add_filter('wp_calculate_image_srcset', function ($sources, $size_array, $image_src) {
    if (is_string($image_src) && strpos($image_src, '/tdt-related-normalized/v3-') !== false) {
        return false;
    }
    return $sources;
}, 1, 3);
