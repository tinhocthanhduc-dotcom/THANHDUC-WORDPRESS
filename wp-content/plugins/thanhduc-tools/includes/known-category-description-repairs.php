<?php
/** One-time repair of two verified category descriptions; no public write API. */
if (!defined('ABSPATH')) {
    exit;
}

function thanhduc_tools_restore_known_category_descriptions() {
    if (wp_parse_url(home_url('/'), PHP_URL_HOST) !== 'thanhduc.vn') {
        return;
    }
    $key = 'tdt_category_description_repair_20261107';
    if (get_option($key, false) !== false) {
        return;
    }
    $payload = __DIR__ . '/known-category-description-repairs.json';
    if (!is_readable($payload)) {
        return;
    }
    $rows = json_decode((string) file_get_contents($payload), true);
    if (!is_array($rows) || !add_option($key, ['state' => 'running'], '', false)) {
        return;
    }
    $results = [];
    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if (!in_array($id, [259, 260], true)) {
            continue;
        }
        $term = get_term($id, 'product_cat', OBJECT, 'raw');
        if (!$term || is_wp_error($term)) {
            $results[$id] = 'missing';
            continue;
        }
        $desired = wp_kses_post((string) $row['description']);
        if ($term->description === $desired) {
            $results[$id] = 'already_applied';
            continue;
        }
        if (!in_array(hash('sha256', $term->description), $row['accepted_hashes'], true)) {
            $results[$id] = 'source_changed';
            continue;
        }
        // Term APIs use the stricter comment HTML filter. Validate with the post
        // allowlist once, then preserve the approved rich markup during this call.
        $filters = [];
        foreach (['wp_filter_kses', 'wp_filter_post_kses'] as $callback) {
            $priority = has_filter('pre_term_description', $callback);
            if ($priority !== false) {
                $filters[$callback] = $priority;
                remove_filter('pre_term_description', $callback, $priority);
            }
        }
        try {
            $updated = wp_update_term($id, 'product_cat', ['description' => wp_slash($desired)]);
            $results[$id] = is_wp_error($updated) ? 'update_error' : 'updated';
        } catch (Throwable $error) {
            $results[$id] = 'update_error';
        } finally {
            foreach ($filters as $callback => $priority) {
                add_filter('pre_term_description', $callback, $priority);
            }
        }
    }
    // Do not retry writes automatically if a source changed or an update failed.
    update_option($key, ['state' => 'finished', 'terms' => $results], false);
}
add_action('init', 'thanhduc_tools_restore_known_category_descriptions', 20);
