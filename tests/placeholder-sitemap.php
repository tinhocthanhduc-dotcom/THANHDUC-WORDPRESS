<?php
// Run with WP-CLI in a disposable local WordPress, never against production.
$cases = [
    ['', 'metaseo_html_sitemap', true],
    ['[metaseo_html_sitemap]', '', true],
    ['<p>metaseo_html_sitemap</p>', '', true],
    ['<p>Useful sitemap with links</p>', '', false],
    ['', '<p>Useful description</p>', false],
];
foreach ($cases as $i => [$content, $excerpt, $expected]) {
    $page = new WP_Post((object) ['ID' => 0, 'post_name' => 'wpms-html-sitemap', 'post_content' => $content, 'post_excerpt' => $excerpt]);
    if (thanhduc_tools_is_placeholder_sitemap($page) !== $expected) {
        throw new RuntimeException('Placeholder sitemap case ' . $i . ' failed');
    }
}
$page->post_name = 'another-page';
if (thanhduc_tools_is_placeholder_sitemap($page)) {
    throw new RuntimeException('Unrelated page was matched');
}
add_shortcode('metaseo_html_sitemap', '__return_empty_string');
$page->post_name = 'wpms-html-sitemap';
$page->post_content = '[metaseo_html_sitemap]';
$page->post_excerpt = '';
if (thanhduc_tools_is_placeholder_sitemap($page)) {
    throw new RuntimeException('Working shortcode was excluded');
}
remove_shortcode('metaseo_html_sitemap');
$previous_query = $GLOBALS['wp_query'];
try {
    $query = new WP_Query();
    $query->is_page = true;
    $query->queried_object = $page;
    $GLOBALS['wp_query'] = $query;
    $robots = apply_filters('wp_robots', ['index' => true]);
    if (empty($robots['noindex']) || isset($robots['index'])) {
        throw new RuntimeException('Placeholder robots policy not applied');
    }
    if (apply_filters('wpseo_robots', 'index, follow') !== 'noindex, follow') {
        throw new RuntimeException('Yoast placeholder policy not applied');
    }
    $page->post_content = '<p>Real sitemap content</p>';
    if (apply_filters('wpseo_robots', 'index, follow') !== 'index, follow') {
        throw new RuntimeException('Real content policy was changed');
    }
} finally {
    $GLOBALS['wp_query'] = $previous_query;
}
echo "10 placeholder sitemap regression cases passed\n";
