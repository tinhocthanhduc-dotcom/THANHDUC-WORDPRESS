<?php
/**
 * v1.7.3.3 - Server-side normalized thumbnails for product loops on single-product pages.
 *
 * Goal: fix legacy product images where the actual product occupies only a tiny
 * area inside a large white canvas. Generates a cached 500x500 derivative by
 * trimming near-white/transparent margins, then centering the product on white.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('thanhduc_v1733_normalized_size_name')) {
    function thanhduc_v1733_normalized_size_name() {
        return 'tdt_related_normalized';
    }
}

if (!function_exists('thanhduc_v1733_normalized_dimensions')) {
    function thanhduc_v1733_normalized_dimensions() {
        return [500, 500, 440]; // canvas width, height, inner content box.
    }
}

if (!function_exists('thanhduc_v1733_upload_target')) {
    function thanhduc_v1733_upload_target($attachment_id) {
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
            (string) @filesize($source) . '|500x500|inner440|v1733'
        ), 0, 12);

        $filename = absint($attachment_id) . '-' . $signature . '.jpg';

        return [
            'source' => $source,
            'path'   => trailingslashit($dir) . $filename,
            'url'    => trailingslashit($url) . $filename,
            'dir'    => $dir,
            'name'   => $filename,
        ];
    }
}

if (!function_exists('thanhduc_v1733_cleanup_old_derivatives')) {
    function thanhduc_v1733_cleanup_old_derivatives($attachment_id, $keep_path, $dir) {
        $pattern = trailingslashit($dir) . absint($attachment_id) . '-*.jpg';
        $files = glob($pattern);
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

if (!function_exists('thanhduc_v1733_generate_with_imagick')) {
    function thanhduc_v1733_generate_with_imagick($source, $destination) {
        if (!class_exists('Imagick')) {
            return false;
        }

        [$canvas_w, $canvas_h, $inner] = thanhduc_v1733_normalized_dimensions();

        try {
            $image = new Imagick();
            $image->readImage($source);
            if ($image->getNumberImages() > 1) {
                $image->setIteratorIndex(0);
            }

            if (method_exists($image, 'autoOrient')) {
                $image->autoOrient();
            } elseif (method_exists($image, 'autoOrientImage')) {
                $image->autoOrientImage();
            }

            // Flatten transparent sources on white before trim so the derivative
            // behaves consistently with legacy white-background JPEG product art.
            $image->setImageBackgroundColor(new ImagickPixel('white'));
            if ($image->getImageAlphaChannel()) {
                $flattened = new Imagick();
                $flattened->newImage(
                    $image->getImageWidth(),
                    $image->getImageHeight(),
                    new ImagickPixel('white')
                );
                $flattened->setImageFormat('png');
                $flattened->compositeImage($image, Imagick::COMPOSITE_OVER, 0, 0);
                $image->clear();
                $image->destroy();
                $image = $flattened;
            }

            // Fuzz absorbs JPEG compression noise around near-white borders.
            $quantum = 65535;
            if (method_exists('Imagick', 'getQuantumRange')) {
                $range = Imagick::getQuantumRange();
                if (is_array($range) && $range) {
                    $quantum = max(array_map('floatval', $range));
                }
            }
            $image->trimImage($quantum * 0.085);
            $image->setImagePage(0, 0, 0, 0);

            $width = max(1, (int) $image->getImageWidth());
            $height = max(1, (int) $image->getImageHeight());
            $scale = min($inner / $width, $inner / $height);
            $new_w = max(1, (int) round($width * $scale));
            $new_h = max(1, (int) round($height * $scale));

            $image->resizeImage($new_w, $new_h, Imagick::FILTER_LANCZOS, 1, true);

            $canvas = new Imagick();
            $canvas->newImage($canvas_w, $canvas_h, new ImagickPixel('white'));
            $canvas->setImageFormat('jpeg');
            $canvas->setImageCompression(Imagick::COMPRESSION_JPEG);
            $canvas->setImageCompressionQuality(90);

            $x = (int) floor(($canvas_w - $new_w) / 2);
            $y = (int) floor(($canvas_h - $new_h) / 2);
            $canvas->compositeImage($image, Imagick::COMPOSITE_OVER, $x, $y);
            $canvas->stripImage();

            $written = $canvas->writeImage($destination);

            $image->clear();
            $image->destroy();
            $canvas->clear();
            $canvas->destroy();

            return (bool) $written && is_file($destination);
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('thanhduc_v1733_generate_with_gd')) {
    function thanhduc_v1733_generate_with_gd($source, $destination) {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return false;
        }

        [$canvas_w, $canvas_h, $inner] = thanhduc_v1733_normalized_dimensions();

        $blob = @file_get_contents($source);
        if ($blob === false) {
            return false;
        }

        $image = @imagecreatefromstring($blob);
        if (!$image) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        if ($width < 1 || $height < 1 || ($width * $height) > 25000000) {
            imagedestroy($image);
            return false;
        }

        $rows = array_fill(0, $height, 0);
        $cols = array_fill(0, $width, 0);
        $white_threshold = 238;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($image, $x, $y);
                $a = ($rgba & 0x7F000000) >> 24;
                if ($a >= 120) {
                    continue;
                }

                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;

                if ($r >= $white_threshold && $g >= $white_threshold && $b >= $white_threshold) {
                    continue;
                }

                $rows[$y]++;
                $cols[$x]++;
            }
        }

        $row_min_pixels = max(2, (int) floor($width * 0.004));
        $col_min_pixels = max(2, (int) floor($height * 0.004));

        $min_y = 0;
        while ($min_y < $height && $rows[$min_y] < $row_min_pixels) {
            $min_y++;
        }
        $max_y = $height - 1;
        while ($max_y >= 0 && $rows[$max_y] < $row_min_pixels) {
            $max_y--;
        }
        $min_x = 0;
        while ($min_x < $width && $cols[$min_x] < $col_min_pixels) {
            $min_x++;
        }
        $max_x = $width - 1;
        while ($max_x >= 0 && $cols[$max_x] < $col_min_pixels) {
            $max_x--;
        }

        if ($min_x >= $max_x || $min_y >= $max_y) {
            imagedestroy($image);
            return false;
        }

        $box_w = $max_x - $min_x + 1;
        $box_h = $max_y - $min_y + 1;
        $pad_x = max(2, (int) round($box_w * 0.05));
        $pad_y = max(2, (int) round($box_h * 0.05));
        $min_x = max(0, $min_x - $pad_x);
        $min_y = max(0, $min_y - $pad_y);
        $max_x = min($width - 1, $max_x + $pad_x);
        $max_y = min($height - 1, $max_y + $pad_y);
        $box_w = $max_x - $min_x + 1;
        $box_h = $max_y - $min_y + 1;

        $scale = min($inner / $box_w, $inner / $box_h);
        $new_w = max(1, (int) round($box_w * $scale));
        $new_h = max(1, (int) round($box_h * $scale));

        $canvas = imagecreatetruecolor($canvas_w, $canvas_h);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);

        $dst_x = (int) floor(($canvas_w - $new_w) / 2);
        $dst_y = (int) floor(($canvas_h - $new_h) / 2);

        imagecopyresampled(
            $canvas,
            $image,
            $dst_x,
            $dst_y,
            $min_x,
            $min_y,
            $new_w,
            $new_h,
            $box_w,
            $box_h
        );

        $written = imagejpeg($canvas, $destination, 90);
        imagedestroy($image);
        imagedestroy($canvas);

        return (bool) $written && is_file($destination);
    }
}

if (!function_exists('thanhduc_v1733_get_normalized_image')) {
    function thanhduc_v1733_get_normalized_image($attachment_id) {
        static $cache = [];

        $attachment_id = absint($attachment_id);
        if (!$attachment_id || !wp_attachment_is_image($attachment_id)) {
            return false;
        }

        if (array_key_exists($attachment_id, $cache)) {
            return $cache[$attachment_id];
        }

        $target = thanhduc_v1733_upload_target($attachment_id);
        if (!$target) {
            $cache[$attachment_id] = false;
            return false;
        }

        if (!is_file($target['path'])) {
            $lock_path = $target['path'] . '.lock';
            $lock = @fopen($lock_path, 'c');

            if ($lock) {
                @flock($lock, LOCK_EX);
            }

            if (!is_file($target['path'])) {
                $ok = thanhduc_v1733_generate_with_imagick($target['source'], $target['path']);
                if (!$ok) {
                    $ok = thanhduc_v1733_generate_with_gd($target['source'], $target['path']);
                }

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
            $cache[$attachment_id] = false;
            return false;
        }

        thanhduc_v1733_cleanup_old_derivatives($attachment_id, $target['path'], $target['dir']);

        $cache[$attachment_id] = [
            $target['url'],
            500,
            500,
            true,
        ];

        return $cache[$attachment_id];
    }
}

// Force product-loop thumbnails on single product pages to request the normalized derivative.
add_filter('single_product_archive_thumbnail_size', function ($size) {
    if (function_exists('is_product') && is_product()) {
        return thanhduc_v1733_normalized_size_name();
    }
    return $size;
}, 999);

// Supply the normalized file to WordPress when the custom image size is requested.
add_filter('image_downsize', function ($downsize, $attachment_id, $size) {
    if ($size !== thanhduc_v1733_normalized_size_name()) {
        return $downsize;
    }

    $normalized = thanhduc_v1733_get_normalized_image($attachment_id);
    if ($normalized) {
        return $normalized;
    }

    // Safe fallback: use the normal WooCommerce thumbnail if generation fails.
    $fallback = wp_get_attachment_image_src($attachment_id, 'woocommerce_thumbnail');
    return $fallback ?: $downsize;
}, 20, 3);

// Do not let srcset replace our normalized derivative with an old whitespace-heavy size.
add_filter('wp_calculate_image_srcset', function ($sources, $size_array, $image_src) {
    if (is_string($image_src) && strpos($image_src, '/tdt-related-normalized/') !== false) {
        return false;
    }
    return $sources;
}, 20, 3);

// v1.7.3.2 client-side canvas zoom is superseded by this server-side derivative.
add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    wp_dequeue_script('thanhduc-single-product-v1732');
    wp_deregister_script('thanhduc-single-product-v1732');
    wp_dequeue_style('thanhduc-single-product-v1732');
    wp_deregister_style('thanhduc-single-product-v1732');
}, 9999);
