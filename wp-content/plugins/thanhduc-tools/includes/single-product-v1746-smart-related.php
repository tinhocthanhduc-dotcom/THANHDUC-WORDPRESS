<?php
/**
 * v1.7.4.6 - Smart Related Products.
 *
 * Final locked baseline: keep exactly 4 related cards, rank deterministically by
 * model reference, brand, product group and shared categories, and keep the
 * candidate pool bounded so first-hit TTFB stays predictable.
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('tdt_v1746_key')) {
    function tdt_v1746_key($value) {
        $value = html_entity_decode(wp_strip_all_tags((string) $value), ENT_QUOTES, get_bloginfo('charset'));
        $value = remove_accents($value);
        $value = function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^A-Z0-9]+/u', ' ', $value)));
    }
}

if (!function_exists('tdt_v1746_compact')) {
    function tdt_v1746_compact($value) {
        return preg_replace('/[^A-Z0-9]+/', '', tdt_v1746_key($value));
    }
}

if (!function_exists('tdt_v1746_models')) {
    function tdt_v1746_models($product) {
        static $cache = [];
        if (!$product || !is_a($product, 'WC_Product')) return [];
        $id = (int) $product->get_id();
        if ($id && isset($cache[$id])) return $cache[$id];

        $text = tdt_v1746_key($product->get_name() . ' ' . $product->get_sku());
        preg_match_all('/\b(?:[A-Z]{1,6}[\s-]?)?\d{2,5}[A-Z]{0,3}\b/u', $text, $matches);
        $items = [];
        foreach ((array) ($matches[0] ?? []) as $match) {
            $search = trim((string) $match);
            $token = preg_replace('/[^A-Z0-9]+/', '', $search);
            if (strlen($token) < 3 || preg_match('/^(220V|110V|100V|240V|1200|600|300|150)$/', $token)) continue;

            $root = '';
            $family = '';
            if (preg_match('/^([A-Z]{1,6}\d{2,5})[A-Z]{1,3}$/', $token, $m)) $root = $m[1];
            if (preg_match('/^([A-Z]{1,6})(\d{3,5})[A-Z]{0,3}$/', $token, $m)) $family = $m[1] . substr($m[2], 0, 2);
            $items[$token] = ['token'=>$token, 'search'=>$search, 'root'=>$root, 'family'=>$family];
        }
        uasort($items, function($a, $b) {
            $al = preg_match('/[A-Z]/', $a['token']) ? 1 : 0;
            $bl = preg_match('/[A-Z]/', $b['token']) ? 1 : 0;
            return $al !== $bl ? $bl <=> $al : strlen($b['token']) <=> strlen($a['token']);
        });
        $result = array_slice(array_values($items), 0, 5);
        if ($id) $cache[$id] = $result;
        return $result;
    }
}

if (!function_exists('tdt_v1746_profile')) {
    function tdt_v1746_profile($product_id) {
        static $cache = [];
        $product_id = absint($product_id);
        if (!$product_id) return 'default';
        if (isset($cache[$product_id])) return $cache[$product_id];

        $terms = wp_get_post_terms($product_id, 'product_cat');
        if (is_wp_error($terms) || !$terms) return $cache[$product_id] = 'default';
        $slugs = [];
        foreach ($terms as $term) {
            $slugs[] = (string) $term->slug;
            foreach ((array) get_ancestors((int) $term->term_id, 'product_cat', 'taxonomy') as $ancestor_id) {
                $ancestor = get_term((int) $ancestor_id, 'product_cat');
                if ($ancestor && !is_wp_error($ancestor)) $slugs[] = (string) $ancestor->slug;
            }
        }
        $groups = [
            'ink'=>['muc-in','muc-chinh-hang','muc-gia-re','muc-nap-chai','muc-thuong-hieu','muc-inkviet','muc-in-inkmax'],
            'printer'=>['may-in','may-in-cu','may-in-kho-a0','may-in-the-nhua','may-in-bill-ma-vach'],
            'scanner'=>['may-scan','may-scan-tai-lieu'],
            'parts'=>['linh-kien-may-in','linh-kien-hop-muc','vat-tu-photocopy'],
        ];
        foreach ($groups as $profile => $group_slugs) {
            if (array_intersect($slugs, $group_slugs)) return $cache[$product_id] = $profile;
        }
        return $cache[$product_id] = 'default';
    }
}

if (!function_exists('tdt_v1746_categories')) {
    function tdt_v1746_categories($product_id) {
        static $cache = [];
        $product_id = absint($product_id);
        if ($product_id && isset($cache[$product_id])) return $cache[$product_id];
        $terms = wp_get_post_terms($product_id, 'product_cat');
        $out = ['ids'=>[], 'slugs'=>[]];
        if (!is_wp_error($terms)) {
            foreach ((array) $terms as $term) {
                $out['ids'][] = (int) $term->term_id;
                $out['slugs'][] = (string) $term->slug;
            }
        }
        $out['ids'] = array_values(array_unique(array_filter($out['ids'])));
        $out['slugs'] = array_values(array_unique(array_filter($out['slugs'])));
        if ($product_id) $cache[$product_id] = $out;
        return $out;
    }
}

if (!function_exists('tdt_v1746_brand')) {
    function tdt_v1746_brand($product) {
        static $cache = [];
        if (!$product || !is_a($product, 'WC_Product')) return '';
        $id = (int) $product->get_id();
        if ($id && array_key_exists($id, $cache)) return $cache[$id];
        $brand = function_exists('tdt_v1744_detect_product_brand') ? trim((string) tdt_v1744_detect_product_brand($product)) : '';
        if ($id) $cache[$id] = $brand;
        return $brand;
    }
}

if (!function_exists('tdt_v1746_text')) {
    function tdt_v1746_text($product) {
        static $cache = [];
        if (!$product || !is_a($product, 'WC_Product')) return '';
        $id = (int) $product->get_id();
        if ($id && isset($cache[$id])) return $cache[$id];
        $parts = [$product->get_name(), $product->get_sku(), $product->get_short_description()];
        foreach ((array) $product->get_attributes() as $attribute) {
            if (!is_a($attribute, 'WC_Product_Attribute')) continue;
            $name = $attribute->get_name();
            $parts[] = function_exists('wc_attribute_label') ? wc_attribute_label($name, $product) : $name;
            $values = $attribute->is_taxonomy() && function_exists('wc_get_product_terms')
                ? wc_get_product_terms($id, $name, ['fields'=>'names']) : $attribute->get_options();
            $parts[] = implode(' ', array_map('strval', (array) $values));
        }
        $text = tdt_v1746_compact(implode(' ', $parts));
        if ($id) $cache[$id] = $text;
        return $text;
    }
}

if (!function_exists('tdt_v1746_pool')) {
    function tdt_v1746_pool($source, $native_ids) {
        $source_id = (int) $source->get_id();
        $pool = [];
        foreach ((array) $native_ids as $id) {
            $id = absint($id);
            if ($id && $id !== $source_id) $pool[$id] = ['native'=>true, 'search'=>false];
        }

        $cats = tdt_v1746_categories($source_id);
        if ($cats['slugs'] && function_exists('wc_get_products')) {
            foreach ((array) wc_get_products([
                'status'=>'publish', 'limit'=>24, 'return'=>'ids', 'category'=>$cats['slugs'],
                'exclude'=>[$source_id], 'orderby'=>'date', 'order'=>'DESC',
            ]) as $id) {
                $id = absint($id);
                if ($id && $id !== $source_id && !isset($pool[$id])) $pool[$id] = ['native'=>false, 'search'=>false];
            }
        }

        $searches = [];
        foreach (tdt_v1746_models($source) as $model) {
            foreach ([$model['search'], $model['root'], $model['family']] as $term) {
                if (strlen((string) $term) >= 3) $searches[] = (string) $term;
            }
        }
        foreach (array_slice(array_values(array_unique($searches)), 0, 3) as $search) {
            $query = new WP_Query([
                'post_type'=>'product', 'post_status'=>'publish', 'posts_per_page'=>8, 'fields'=>'ids',
                's'=>$search, 'post__not_in'=>[$source_id], 'ignore_sticky_posts'=>true,
                'no_found_rows'=>true, 'orderby'=>'relevance date', 'order'=>'DESC',
            ]);
            foreach ((array) $query->posts as $id) {
                $id = absint($id);
                if (!$id || $id === $source_id) continue;
                if (!isset($pool[$id])) $pool[$id] = ['native'=>false, 'search'=>true];
                else $pool[$id]['search'] = true;
            }
        }
        return $pool;
    }
}

if (!function_exists('tdt_v1746_score')) {
    function tdt_v1746_score($source, $candidate, $meta) {
        if (!$candidate || !is_a($candidate, 'WC_Product') || !$candidate->is_visible()) return -9999;
        $sid = (int) $source->get_id(); $cid = (int) $candidate->get_id();
        if (!$cid || $sid === $cid) return -9999;

        $score = !empty($meta['native']) ? 8 : 0;
        if (!empty($meta['search'])) $score += 12;
        $sp = tdt_v1746_profile($sid); $cp = tdt_v1746_profile($cid);
        if ($sp === $cp) $score += 26;
        elseif ($sp !== 'default' && $cp !== 'default') $score -= 10;

        $sc = tdt_v1746_categories($sid); $cc = tdt_v1746_categories($cid);
        $score += 30 * count(array_intersect($sc['ids'], $cc['ids']));

        $sb = tdt_v1746_brand($source); $cb = tdt_v1746_brand($candidate);
        if ($sb !== '' && $cb !== '') {
            if (strcasecmp($sb, $cb) === 0) $score += in_array($sp, ['printer','scanner'], true) ? 58 : 42;
            elseif ($sp === $cp && in_array($sp, ['printer','scanner'], true)) $score -= 16;
        }

        $source_text = tdt_v1746_text($source); $candidate_text = tdt_v1746_text($candidate);
        $source_models = tdt_v1746_models($source); $candidate_models = tdt_v1746_models($candidate);
        foreach ($source_models as $model) {
            if ($model['token'] && strpos($candidate_text, $model['token']) !== false) { $score += 115 + ($sp !== $cp ? 28 : 0); break; }
            if ($model['root'] && strpos($candidate_text, $model['root']) !== false) { $score += 72; break; }
        }
        foreach ($candidate_models as $model) {
            if ($model['token'] && strpos($source_text, $model['token']) !== false) { $score += 82; break; }
        }
        $sf = array_filter(array_column($source_models, 'family'));
        $cf = array_filter(array_column($candidate_models, 'family'));
        if ($sf && $cf && array_intersect($sf, $cf)) $score += 36;

        if ($candidate->is_in_stock()) $score += 6;
        if ((int) $candidate->get_image_id() > 0) $score += 3;
        return (int) $score;
    }
}

if (!function_exists('tdt_v1746_rank_related')) {
    function tdt_v1746_rank_related($product_id, $native_ids) {
        $product_id = absint($product_id);
        $source = $product_id && function_exists('wc_get_product') ? wc_get_product($product_id) : false;
        if (!$source || !is_a($source, 'WC_Product')) return $native_ids;

        $modified = $source->get_date_modified();
        $sig = substr(md5($product_id . '|' . ($modified ? $modified->getTimestamp() : 0) . '|' . THANHDUC_TOOLS_VERSION . '|rank2'), 0, 12);
        $key = 'tdt1746_rel_' . $product_id . '_' . $sig;
        $cached = get_transient($key);
        if (is_array($cached) && $cached) return array_values(array_unique(array_merge($cached, (array) $native_ids)));

        $native_rank = array_flip(array_values(array_map('absint', (array) $native_ids)));
        $rows = [];
        foreach (tdt_v1746_pool($source, $native_ids) as $id => $meta) {
            $candidate = wc_get_product((int) $id);
            $score = tdt_v1746_score($source, $candidate, $meta);
            if ($score <= -9999) continue;
            $rows[] = ['id'=>(int)$id, 'score'=>$score, 'native'=>isset($native_rank[$id]) ? (int)$native_rank[$id] : 9999];
        }
        usort($rows, function($a, $b) {
            if ($a['score'] !== $b['score']) return $b['score'] <=> $a['score'];
            if ($a['native'] !== $b['native']) return $a['native'] <=> $b['native'];
            return $b['id'] <=> $a['id'];
        });
        $ids = array_slice(array_values(array_unique(array_column($rows, 'id'))), 0, 12);
        foreach ((array) $native_ids as $id) {
            $id = absint($id);
            if ($id && $id !== $product_id && !in_array($id, $ids, true)) $ids[] = $id;
        }
        if ($ids) set_transient($key, $ids, 6 * HOUR_IN_SECONDS);
        return $ids;
    }
}

add_filter('body_class', function($classes) {
    if (function_exists('is_product') && is_product()) $classes[] = 'tdt-related-v1746';
    return $classes;
}, 90);

add_filter('woocommerce_related_products', function($ids, $product_id, $args) {
    if (is_admin() || !function_exists('is_product') || !is_product()) return $ids;
    $ranked = tdt_v1746_rank_related($product_id, $ids);
    $limit = isset($args['limit']) ? absint($args['limit']) : 4;
    $limit = max(1, min(12, $limit ?: 4));
    return array_slice(array_values(array_unique(array_map('absint', (array) $ranked))), 0, $limit);
}, 80, 3);

add_filter('woocommerce_product_related_posts_shuffle', function($shuffle) {
    return (function_exists('is_product') && is_product()) ? false : $shuffle;
}, 80);

add_filter('woocommerce_output_related_products_args', function($args) {
    if (function_exists('is_product') && is_product()) {
        $args['posts_per_page'] = 4;
        $args['columns'] = 4;
        $args['orderby'] = 'none';
        $args['order'] = 'asc';
    }
    return $args;
}, 80);
