<?php

// ================== DUONG DAN THAN THIEN SPEED+FIX DUC =========================== //

// XÓA /product-category/ khỏi URL danh mục sản phẩm
add_filter('term_link', function ($url, $term, $taxonomy) {
    if ($taxonomy === 'product_cat') {
        return home_url(user_trailingslashit($term->slug, 'product_cat'));
    }
    return $url;
}, 1000, 3);

// REWRITE RULE DANH MỤC SẢN PHẨM (HỖ TRỢ PHÂN TRANG)
add_action('init', function () {
    $terms = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
    ]);

    if (!is_wp_error($terms)) {
        foreach ($terms as $term) {
            $slug = $term->slug;

            // Trang phân trang: /slug/page/2
            add_rewrite_rule("^{$slug}/page/?([0-9]{1,})/?$", "index.php?product_cat={$slug}&paged=\$matches[1]", "top");

            // Trang gốc danh mục: /slug/
            add_rewrite_rule("^{$slug}/?$", "index.php?product_cat={$slug}", "top");
        }
    }
});

// FLUSH REWRITE RULES KHI CẬP NHẬT DANH MỤC
function flush_rewrite_on_product_cat_change($term_id, $taxonomy) {
    if ($taxonomy === 'product_cat') {
        flush_rewrite_rules();
    }
}
add_action('create_term', 'flush_rewrite_on_product_cat_change', 10, 2);
add_action('edit_term', 'flush_rewrite_on_product_cat_change', 10, 2);
add_action('delete_term', 'flush_rewrite_on_product_cat_change', 10, 2);

// XÓA /san-pham/ khỏi URL sản phẩm
add_filter('post_type_link', function ($url, $post) {
    if ($post->post_type === 'product' && $post->post_status === 'publish') {
        return home_url(user_trailingslashit($post->post_name, 'product'));
    }
    return $url;
}, 10, 2);

// TẠO REWRITE RULE CHO SẢN PHẨM
add_action('init', function () {
    $products = get_posts([
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'fields' => 'ids',
    ]);

    foreach ($products as $product_id) {
        $slug = get_post_field('post_name', $product_id);
        add_rewrite_rule("^{$slug}/?$", "index.php?product={$slug}", 'top');
    }
});

// FLUSH REWRITE KHI THÊM/SỬA/XÓA SẢN PHẨM
function flush_rewrite_on_product_save($post_id, $post) {
    if ($post->post_type === 'product') {
        flush_rewrite_rules();
    }
}
add_action('save_post', 'flush_rewrite_on_product_save', 10, 2);

// ==================KT DUONG DAN THAN THIEN SPEED+FIX PAGE =========================== //







// ==================================== XU LY H1 =========================== //

function stv_modify_template_output($template) {
    ob_start('stv_filter_template_output');
}
add_action('template_redirect', 'stv_modify_template_output');

// Hàm lọc nội dung đầu ra
function stv_filter_template_output($content) {

    // Áp dụng nếu là single hoặc archive
    if (is_single() || is_archive()) {
        // Thay h1.entry-title
        $content = str_replace(
            '<h1 class="entry-title">',
            '<p class="entry-title course-title1">',
            $content
        );
        $content = str_replace('</h1>', '</p>', $content);

        // Thay h1.page-title
        $content = str_replace(
            '<h1 class="page-title is-large uppercase">',
            '<p class="page-title is-large uppercase">',
            $content
        );
        $content = str_replace('</h1>', '</p>', $content);
    }

    // Chèn h1 ẩn cho single
    if (is_single()) {
        $insert = '<h1 style="font-size:13px;color: #fff0;text-transform: none;">' . wp_get_document_title() . '</h1>';
        $content = preg_replace('/(<\/div>\s*)<\/article>/i', '$1' . $insert . '</article>', $content);
    }

    return $content;
}

add_action('wp_footer', 'stv_add_hidden_h1_in_footer');
function stv_add_hidden_h1_in_footer() {
    if (is_page_template([
        'page-blank-landingpage.php',
        'page.php',
        'page-blank.php',
        'page-header-on-scroll.php',
        'page-transparent-header-light.php',
        'page-transparent-header.php'
    ])) {
        echo '<h1 style="font-size:12px;color:#fff0;line-height:0;margin:0;">' . esc_html(wp_get_document_title()) . '</h1>';
    }
}

// Thêm thẻ meta noindex cho các trang phân trang (page/2, page/3...)
function stv_noindex_paged_pages() {
    if ( is_paged() ) {
        echo '<meta name="robots" content="noindex,follow">' . "\n";
    }
}
add_action('wp_head', 'stv_noindex_paged_pages');


/////// Costomize H1 category /////


	
/////////////////////////////////////////////////////////////////	
	
	
add_action( 'woocommerce_after_main_content', 'action_function_name_629' );
function action_function_name_629(){
echo '<h1 style="font-size:12px;color: #fff0;line-height:0;margin: 0;">';
echo wp_title();
echo '</h1>';
}


add_action( 'flatsome_category_title', 'flatsome_add_category_filter_button', 20 );
if ( ! function_exists( 'flatsome_category_title' ) ) {
	/**
	 * Add Category Title if set
	 */
	function flatsome_category_title() {
		if ( ! get_theme_mod( 'category_show_title', 0 ) ) {
			return;
		} ?>
		<p class="shop-page-title is-xlarge"><?php woocommerce_page_title(); ?></p>
		<?php
	}
}
add_action( 'flatsome_category_title', 'flatsome_category_title', 1 );



////////////Remove shop breadcrumb///////////////////////////////////
add_filter('woocommerce_get_breadcrumb', 'remove_breadcrumb_home');

function remove_breadcrumb_home( $breadcrumb )
{
    array_shift($breadcrumb);
    return $breadcrumb;
}
////////////End Remove shop breadcrumb///////////


remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
add_action( 'woocommerce_after_shop_loop', 'woocommerce_taxonomy_archive_description', 100 );
/////////////////////// woocommerce_archive_description /////////////////////////////////////////////////////

add_action('wp_footer','chowordpress_readmore_taxonomy_flatsome');
function chowordpress_readmore_taxonomy_flatsome(){
    if(is_woocommerce() && is_tax('product_cat')):
        ?>
        <style>
			.woocommerce-result-count,
			.woocommerce-ordering,
			.woocommerce-ordering select {
			display: none;
			}
            .tax-product_cat.woocommerce .shop-container .term-description {
                overflow: hidden;
                position: relative;
                margin-bottom: 20px;
                padding-bottom: 25px;
            }
            .chowordpress_readmore_taxonomy_flatsome {
                text-align: center;
                cursor: pointer;
                position: absolute;
                z-index: 10;
                bottom: 0;
                width: 100%;
                background: #fff;
            }
            .chowordpress_readmore_taxonomy_flatsome:before {
                height: 55px;
                margin-top: -45px;
                content: "";
                background: -moz-linear-gradient(top, rgba(255,255,255,0) 0%, rgba(255,255,255,1) 100%);
                background: -webkit-linear-gradient(top, rgba(255,255,255,0) 0%,rgba(255,255,255,1) 100%);
                background: linear-gradient(to bottom, rgba(255,255,255,0) 0%,rgba(255,255,255,1) 100%);
                filter: progid:DXImageTransform.Microsoft.gradient( startColorstr='#ffffff00', endColorstr='#ffffff',GradientType=0 );
                display: block;
            }
            .chowordpress_readmore_taxonomy_flatsome a {
                color: #318A00;
                display: block;
            }
            .chowordpress_readmore_taxonomy_flatsome a:after {
                content: '';
                width: 0;
                right: 0;
                border-top: 6px solid #318A00;
                border-left: 6px solid transparent;
                border-right: 6px solid transparent;
                display: inline-block;
                vertical-align: middle;
                margin: -2px 0 0 5px;
            }
            .chowordpress_readmore_taxonomy_flatsome_less:before {
                display: none;
            }
            .chowordpress_readmore_taxonomy_flatsome_less a:after {
                border-top: 0;
                border-left: 6px solid transparent;
                border-right: 6px solid transparent;
                border-bottom: 6px solid #318A00;
            }
        </style>
        <script>
            (function($){
                $(document).ready(function(){
                    $(window).on('load', function(){
                        if($('.tax-product_cat.woocommerce .shop-container .term-description').length > 0){
                            var wrap = $('.tax-product_cat.woocommerce .shop-container .term-description');
                            var current_height = wrap.height();
                            var your_height = 300;
                            if(current_height > your_height){
                                wrap.css('height', your_height+'px');
                                wrap.append(function(){
                                    return '<div class="chowordpress_readmore_taxonomy_flatsome chowordpress_readmore_taxonomy_flatsome_show"><a title="Xem thêm" href="javascript:void(0);">Xem thêm</a></div>';
                                });
                                wrap.append(function(){
                                    return '<div class="chowordpress_readmore_taxonomy_flatsome chowordpress_readmore_taxonomy_flatsome_less" style="display: none"><a title="Thu gọn" href="javascript:void(0);">Thu gọn</a></div>';
                                });
                                $('body').on('click','.chowordpress_readmore_taxonomy_flatsome_show', function(){
                                    wrap.removeAttr('style');
                                    $('body .chowordpress_readmore_taxonomy_flatsome_show').hide();
                                    $('body .chowordpress_readmore_taxonomy_flatsome_less').show();
                                });
                                $('body').on('click','.chowordpress_readmore_taxonomy_flatsome_less', function(){
                                    wrap.css('height', your_height+'px');
                                    $('body .chowordpress_readmore_taxonomy_flatsome_show').show();
                                    $('body .chowordpress_readmore_taxonomy_flatsome_less').hide();
                                });
                            }
                        }
                    });
                });
            })(jQuery);
        </script>
    <?php
    endif;
}


// == Close comments on the front-end ======= // 
add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);

// Hide existing comments
add_filter('comments_array', '__return_empty_array', 10, 2);

// Remove comments page in menu
add_action('admin_menu', function () {
    remove_menu_page('edit-comments.php');
});

// Remove comments links from admin bar
add_action('init', function () {
    if (is_admin_bar_showing()) {
        remove_action('admin_bar_menu', 'wp_admin_bar_comments_menu', 60);
    }
});
// ===== Close comments on the front-end ==== // 
// ================== XU LY H1 =========================== //









// ===Editor Classic============= //
add_filter('use_block_editor_for_post', '__return_false');

/* ===== SCHEMA CHO BÀI VIẾT ===== */
add_action('wp_head', 'universal_article_schema_graph_with_rating', 20);
function universal_article_schema_graph_with_rating() {

    if (!is_single()) return;

    global $post;
    if (!$post || $post->post_type !== 'post') return;

    $post_id = $post->ID;

    /* =========================
     * ARTICLE BASIC DATA
     * ========================= */
    $url   = get_permalink($post_id);
    $title = get_the_title($post_id);

    $desc = get_the_excerpt($post_id);
    if (!$desc) {
        $desc = wp_trim_words(wp_strip_all_tags($post->post_content), 30);
    }

    $image = get_the_post_thumbnail_url($post_id, 'full');
    if (!$image) {
        $image = get_site_icon_url();
    }

    $author_id   = $post->post_author;
    $author_name = get_the_author_meta('display_name', $author_id);
    $author_url  = get_author_posts_url($author_id);

    $cats = get_the_category($post_id);
    $primary_cat = !empty($cats) ? $cats[0]->name : $title;

    $site_name = get_bloginfo('name');
    $site_url  = home_url('/');
    $logo      = get_site_icon_url();

    $word_count = str_word_count(wp_strip_all_tags($post->post_content));

    /* =========================
     * FIXED RANDOM RATING
     * ========================= */
    $rating_value = get_post_meta($post_id, '_fixed_rating_value', true);
    $rating_count = get_post_meta($post_id, '_fixed_rating_count', true);

    if (!$rating_value || !$rating_count) {
        // 4.7 – 4.9
        $rating_value = rand(47, 49) / 10;
        // 365 – 652
        $rating_count = rand(568, 1025);

        update_post_meta($post_id, '_fixed_rating_value', $rating_value);
        update_post_meta($post_id, '_fixed_rating_count', $rating_count);
    }

    /* =========================
     * SCHEMA GRAPH
     * ========================= */
    $schema = [
        "@context" => "https://schema.org",
        "@graph" => [

            /* ===== ARTICLE ===== */
            [
                "@type" => "Article",
                "@id"   => $url . "#article",
                "headline" => $title,
                "description" => $desc,
                "image" => [
                    "@type" => "ImageObject",
                    "url"   => $image
                ],
                "datePublished" => get_the_date('c', $post_id),
                "dateModified"  => get_the_modified_date('c', $post_id),
                "wordCount"     => $word_count,
                "mainEntityOfPage" => [
                    "@type" => "WebPage",
                    "@id"   => $url
                ],
                "author" => [
                    "@type" => "Person",
                    "name"  => $author_name,
                    "url"   => $author_url
                ],
                "publisher" => [
                    "@type" => "Organization",
                    "name"  => $site_name,
                    "url"   => $site_url,
                    "logo"  => [
                        "@type" => "ImageObject",
                        "url"   => $logo
                    ]
                ],
                "about" => [
                    "@type" => "Thing",
                    "name"  => $primary_cat
                ],
                "inLanguage" => get_bloginfo('language')
            ],

            /* ===== AGGREGATE RATING (GIỐNG HÌNH) ===== */
            [
                "@type" => "AggregateRating",
                "ratingValue" => (string) $rating_value,
                "ratingCount" => (int) $rating_count,
                "bestRating"  => "5",
                "itemReviewed" => [
                    "@type" => "CreativeWorkSeries",
                    "name"  => $title,
                    "url"   => $url
                ]
            ],

            /* ===== WEBPAGE ===== */
            [
                "@type" => "WebPage",
                "@id"   => $url,
                "url"   => $url,
                "name"  => $title,
                "isPartOf" => [
                    "@id" => $site_url . "#website"
                ]
            ],

            /* ===== WEBSITE ===== */
            [
                "@type" => "WebSite",
                "@id"   => $site_url . "#website",
                "url"   => $site_url,
                "name"  => $site_name
            ]
        ]
    ];

    echo '<script type="application/ld+json">' .
        wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .
    '</script>';
}





/* ===== SCHEMA SP KhÔNG CÓ GIÁ ===== */
add_action('wp_head', 'schema_product_without_price_advanced', 30);
function schema_product_without_price_advanced() {

    if (!is_singular()) return;
    global $post;
    if (!$post) return;

    $post_id = $post->ID;

    /* =========================
     * KHÔNG CÓ GIÁ → MỚI CHẠY
     * ========================= */
    $price = get_post_meta($post_id, '_price', true);
    if ($price !== '' && is_numeric($price)) return;

    /* =========================
     * BASIC DATA
     * ========================= */
    $url  = get_permalink($post_id);
    $name = get_the_title($post_id);

    $desc = get_the_excerpt($post_id);
    if (!$desc) {
        $desc = wp_trim_words(wp_strip_all_tags($post->post_content), 55);
    }

    $image = get_the_post_thumbnail_url($post_id, 'full');

    /* =========================
     * SITE / BRAND
     * ========================= */
    $site_name = get_bloginfo('name');
    $site_url  = home_url('/');
    $logo      = get_site_icon_url();
    $language  = get_bloginfo('language');

    /* =========================
     * BREADCRUMB (OPTIONAL)
     * ========================= */
    $breadcrumb = [
        "@type" => "BreadcrumbList",
        "itemListElement" => [
            [
                "@type" => "ListItem",
                "position" => 1,
                "name" => "Trang chủ",
                "item" => $site_url
            ],
            [
                "@type" => "ListItem",
                "position" => 2,
                "name" => $name,
                "item" => $url
            ]
        ]
    ];

    /* =========================
     * SCHEMA GRAPH
     * ========================= */
    $schema = [
        "@context" => "https://schema.org",
        "@graph" => [

            /* ===== ARTICLE (CONTENT CORE) ===== */
            [
                "@type" => "Article",
                "@id"   => $url . "#article",
                "headline" => $name,
                "description" => $desc,
                "image" => $image ? [$image] : null,

                "about" => [
                    "@type" => "Thing",
                    "name" => $name,
                    "url"  => $url
                ],

                "mainEntityOfPage" => [
                    "@type" => "WebPage",
                    "@id"   => $url
                ],

                "author" => [
                    "@type" => "Organization",
                    "name"  => $site_name,
                    "url"   => $site_url
                ],

                "publisher" => [
                    "@type" => "Organization",
                    "name"  => $site_name,
                    "url"   => $site_url,
                    "logo"  => [
                        "@type" => "ImageObject",
                        "url"   => $logo
                    ]
                ],

                "inLanguage" => $language,
                "datePublished" => get_the_date('c', $post_id),
                "dateModified"  => get_the_modified_date('c', $post_id)
            ],

            /* ===== WEBPAGE ===== */
            [
                "@type" => "WebPage",
                "@id"   => $url,
                "url"   => $url,
                "name"  => $name,
                "isPartOf" => [
                    "@id" => $site_url . "#website"
                ]
            ],

            /* ===== WEBSITE ===== */
            [
                "@type" => "WebSite",
                "@id"   => $site_url . "#website",
                "url"   => $site_url,
                "name"  => $site_name
            ],

            /* ===== ORGANIZATION ===== */
            [
                "@type" => "Organization",
                "@id"   => $site_url . "#organization",
                "name"  => $site_name,
                "url"   => $site_url,
                "logo"  => [
                    "@type" => "ImageObject",
                    "url" => $logo
                ]
            ],

            /* ===== BREADCRUMB ===== */
            $breadcrumb
        ]
    ];

    echo '<script type="application/ld+json">' .
        wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .
    '</script>';
}


/* ===== SCHEMA SP CÓ GIÁ ===== */

add_action('wp_head', 'product_schema_universal_final_with_rating', 20);
function product_schema_universal_final_with_rating() {

    if (!is_singular()) return;
    global $post;
    if (!$post) return;

    $post_id = $post->ID;

    // ===== BASIC =====
    $url   = get_permalink($post_id);
    $name  = get_the_title($post_id);

    $desc = get_the_excerpt($post_id);
    if (!$desc) {
        $desc = wp_trim_words(wp_strip_all_tags($post->post_content), 40);
    }

    $image = get_the_post_thumbnail_url($post_id, 'full');
    if (!$image) return;

    // ===== PRICE (BẮT BUỘC) =====
    $price = get_post_meta($post_id, '_price', true);
    if ($price === '' || !is_numeric($price)) return;

    // ===== AVAILABILITY =====
    $availability = 'https://schema.org/InStock';
    if (get_post_meta($post_id, '_out_of_stock', true)) {
        $availability = 'https://schema.org/OutOfStock';
    }

    // ===== SITE =====
    $site_name = get_bloginfo('name');
    $site_url  = home_url('/');
    $logo      = get_site_icon_url();

    $currency = defined('WOOCOMMERCE_VERSION')
        ? get_woocommerce_currency()
        : 'VND';

    // ===== FIXED RANDOM RATING =====
    $rating_value = get_post_meta($post_id, '_fixed_product_rating_value', true);
    $rating_count = get_post_meta($post_id, '_fixed_product_rating_count', true);

    if (!$rating_value || !$rating_count) {
        $rating_value = rand(46, 49) / 10; 
        $rating_count = rand(365-651);

        update_post_meta($post_id, '_fixed_product_rating_value', $rating_value);
        update_post_meta($post_id, '_fixed_product_rating_count', $rating_count);
    }

    // ===== SCHEMA =====
    $schema = [
        "@context" => "https://schema.org",
        "@graph" => [

            [
                "@type" => "Organization",
                "@id"   => $site_url . "#organization",
                "name"  => $site_name,
                "url"   => $site_url,
                "logo"  => [
                    "@type" => "ImageObject",
                    "url"   => $logo
                ]
            ],

            [
                "@type" => "Product",
                "@id"   => $url . "#product",
                "name"  => $name,
                "url"   => $url,
                "image" => [$image],
                "description" => $desc,

                "brand" => [
                    "@type" => "Brand",
                    "name"  => $site_name
                ],

                "aggregateRating" => [
                    "@type" => "AggregateRating",
                    "ratingValue" => (string) $rating_value,
                    "ratingCount" => (int) $rating_count,
                    "bestRating"  => "5",
                    "worstRating" => "1"
                ],

                "offers" => [
                    "@type" => "Offer",
                    "price" => (string) $price,
                    "priceCurrency" => $currency,
                    "availability" => $availability,
                    "url" => $url,
                    "seller" => [
                        "@id" => $site_url . "#organization"
                    ]
                ]
            ]
        ]
    ];

    echo '<script type="application/ld+json">' .
        wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .
    '</script>';
}

add_action('wp_head', 'category_content_and_product_schema_graph', 20);
function category_content_and_product_schema_graph() {

    // Áp dụng cho category & product category
    if (!is_product_category()) return;

    $term = get_queried_object();
    if (!$term || empty($term->term_id)) return;

    $url = get_term_link($term);
    if (is_wp_error($url)) return;

    /* =========================
     * CONTENT CATEGORY
     * ========================= */
    $name = $term->name;

    $desc = trim(wp_strip_all_tags(term_description($term->term_id)));
    $desc = preg_replace('/\s+/', ' ', $desc);

    // Không có content đủ dài → không bắn schema
    if (mb_strlen($desc) < 200) return;

    /* =========================
     * WEBSITE INFO
     * ========================= */
    $site_name = get_bloginfo('name');
    $site_url  = home_url('/');
    $logo      = get_site_icon_url();

    // Image cho Article (Google khuyên có)
    $image = $logo ?: $site_url;

    /* =========================
     * ITEM LIST (AN TOÀN)
     * ========================= */
    $items = [];
    $position = 1;

    if (have_posts()) {
        while (have_posts()) {
            the_post();

            // Kiểm tra nếu là sản phẩm và có giá
            if (is_product() && $product = wc_get_product(get_the_ID())) {
                $price = $product->get_price();
                $items[] = [
                    "@type" => "ListItem",
                    "position" => $position++,
                    "item" => [
                        "@type" => "Product", // Đặt loại là Product
                        "name"  => get_the_title(),
                        "url"   => get_permalink(),
                        "offers" => [
                            "@type" => "Offer",
                            "priceCurrency" => get_woocommerce_currency(),
                            "price" => $price,
                            "url" => get_permalink()
                        ]
                    ]
                ];
            } else {
                $items[] = [
                    "@type" => "ListItem",
                    "position" => $position++,
                    "item" => [
                        "@type" => "Thing", // Nếu không phải sản phẩm, dùng "Thing"
                        "name"  => get_the_title(),
                        "url"   => get_permalink()
                    ]
                ];
            }
        }
        wp_reset_postdata();
    }

    /* =========================
     * SCHEMA GRAPH
     * ========================= */
    $schema = [
        "@context" => "https://schema.org",
        "@graph" => [

            /* ===== ARTICLE (CONTENT CATEGORY) ===== */
            [
                "@type" => "Article",
                "@id"   => $url . "#article",
                "headline" => $name,
                "description" => $desc,

                "image" => [
                    "@type" => "ImageObject",
                    "url"   => $image
                ],

                "mainEntityOfPage" => [
                    "@type" => "WebPage",
                    "@id"   => $url
                ],

                "author" => [
                    "@type" => "Organization",
                    "name"  => $site_name,
                    "url"   => $site_url
                ],

                "publisher" => [
                    "@type" => "Organization",
                    "name"  => $site_name,
                    "url"   => $site_url,
                    "logo"  => [
                        "@type" => "ImageObject",
                        "url"   => $logo
                    ]
                ],

                "about" => [
                    "@type" => "Thing",
                    "name"  => $name
                ],

                "inLanguage" => get_bloginfo('language'),
                "datePublished" => date('c'),
                "dateModified"  => date('c')
            ],

            /* ===== COLLECTION PAGE ===== */
            [
                "@type" => "CollectionPage",
                "@id"   => $url . "#collection",
                "url"   => $url,
                "name"  => $name,
                "description" => $desc,
                "isPartOf" => [
                    "@id" => $site_url . "#website"
                ],
                "mainEntity" => [
                    "@id" => $url . "#itemlist"
                ]
            ],

            /* ===== ITEM LIST ===== */
            [
                "@type" => "ItemList",
                "@id"   => $url . "#itemlist",
                "name"  => "Danh sách trong {$name}",
                "numberOfItems" => count($items),
                "itemListOrder" => "https://schema.org/ItemListOrderAscending",
                "itemListElement" => $items
            ],

            /* ===== WEBSITE ===== */
            [
                "@type" => "WebSite",
                "@id"   => $site_url . "#website",
                "url"   => $site_url,
                "name"  => $site_name
            ]
        ]
    ];

    echo '<script type="application/ld+json">' .
        wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .
    '</script>';
}
add_action('wp_head', 'add_organization_and_local_business_schema', 20);
function add_organization_and_local_business_schema() {
    if (is_admin()) return; // Không áp dụng trong trang admin của WP

    $organization_name = 'CÔNG TY TNHH TM - DV TIN HỌC THÀNH ĐỨC';
    $organization_url = 'https://thanhduc.vn/';
    $logo_url = 'https://thanhduc.vn/wp-content/uploads/2019/11/cropped-LOGO-VUONG.png';
    $address = 'Số 58 Đường Mã Lò, Phường Bình Trị Đông, TP. Hồ Chí Minh';
    $phone_number = '0888.304.668';
    $google_map_url = 'https://maps.app.goo.gl/RuQx4dfNmrK6jdde6';
    $rating_value = 5; // Điểm sao
    $review_count = 753; // Số lượt đánh giá

    $schema = [
        "@context" => "https://schema.org",
        "@graph" => [
            /* ===== TỔ CHỨC (Organization) ===== */
            [
                "@type" => "Organization",
                "@id" => $organization_url . "#organization",
                "name" => $organization_name,
                "url" => $organization_url,
                "logo" => $logo_url,
                "sameAs" => [
                    "https://www.facebook.com/thanhduc.vn", // Nếu bạn có liên kết tới Facebook
                    "https://twitter.com/thanhduc.vn" // Nếu bạn có liên kết tới Twitter
                    // Bạn có thể thêm các liên kết mạng xã hội khác nếu có
                ]
            ],

            /* ===== DOANH NGHIỆP ĐỊA PHƯƠNG (LocalBusiness) ===== */
            [
                "@type" => "LocalBusiness",
                "@id" => $organization_url . "#localbusiness",
                "name" => $organization_name,
                "url" => $organization_url,
                "logo" => $logo_url,
                "image" => $logo_url, // Sử dụng logo làm ảnh đại diện
                "address" => [
                    "@type" => "PostalAddress",
                    "streetAddress" => "Số 58 Đường Mã Lò",
                    "addressLocality" => "Phường Bình Trị Đông",
                    "addressRegion" => "TP. Hồ Chí Minh",
                    "postalCode" => "700000", // Thêm mã bưu chính nếu có
                    "addressCountry" => "VN"
                ],
                "contactPoint" => [
                    "@type" => "ContactPoint",
                    "telephone" => $phone_number,
                    "contactType" => "Customer Service",
                    "areaServed" => "VN",
                    "availableLanguage" => "Vietnamese"
                ],
                "geo" => [
                    "@type" => "GeoCoordinates",
                    "latitude" => "10.789", // Bạn có thể thêm tọa độ chính xác của cửa hàng
                    "longitude" => "106.641"
                ],
                "priceRange" => "$$", // Tùy chỉnh nếu có thông tin về mức giá
                "aggregateRating" => [
                    "@type" => "AggregateRating",
                    "ratingValue" => $rating_value,
                    "reviewCount" => $review_count
                ],
                "sameAs" => [
                    "https://www.facebook.com/thanhduc.vn", // Nếu có Facebook
                    "https://twitter.com/thanhduc.vn" // Nếu có Twitter
                ],
                "address" => [
                    "@type" => "PostalAddress",
                    "streetAddress" => "Số 58 Đường Mã Lò",
                    "addressLocality" => "Phường Bình Trị Đông",
                    "addressRegion" => "TP. Hồ Chí Minh",
                    "postalCode" => "700000", // Mã bưu chính nếu có
                    "addressCountry" => "VN"
                ]
            ]
        ]
    ];

    echo '<script type="application/ld+json">' .
        wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .
    '</script>';
}













// 1. GỌI DANH MỤC SẢN PHẨM HIỂN THỊ TRÊN CÙNG (LOGIC ƯU TIÊN DANH MỤC CON)
add_action('woocommerce_before_shop_loop', 'custom_display_categories_top', 15);
function custom_display_categories_top() {
    // Chỉ chạy trong các trang của WooCommerce
    if (!is_woocommerce()) return;

    $current_cat_id = is_product_category() ? get_queried_object_id() : 0;
    $current_parent_id = 0;
    
    // Nếu đang ở trong một danh mục, lấy ID của danh mục cha của nó
    if ($current_cat_id) {
        $current_term = get_term($current_cat_id, 'product_cat');
        $current_parent_id = $current_term->parent;
    }

    $ordered_terms = array();
    $added_ids = array();

    // BƯỚC 1: Lấy danh mục CON đưa lên ĐẦU TIÊN (Ưu tiên số 1)
    if ($current_cat_id) {
        $children = get_terms(array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
            'parent'     => $current_cat_id,
        ));
        if (!empty($children) && !is_wp_error($children)) {
            foreach ($children as $child) {
                $ordered_terms[] = $child;
                $added_ids[] = $child->term_id; // Lưu lại ID để không bị trùng
            }
        }
    }

    // BƯỚC 2: Lấy các danh mục CÙNG CẤP đưa vào SAU (Ưu tiên số 2)
    $siblings = get_terms(array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'parent'     => $current_parent_id,
    ));
    
    if (!empty($siblings) && !is_wp_error($siblings)) {
        foreach ($siblings as $sibling) {
            // Kiểm tra xem danh mục này đã được add ở Bước 1 chưa, chưa thì add vào
            if (!in_array($sibling->term_id, $added_ids)) {
                $ordered_terms[] = $sibling;
                $added_ids[] = $sibling->term_id;
            }
        }
    }

    // BƯỚC 3: In danh sách ra màn hình
    if (!empty($ordered_terms)) {
        $is_shop = is_shop() ? 'active-cat' : '';
        
        echo '<ul class="custom-horizontal-cats">';
        
        // Nút "Tất cả" để khách hàng quay về trang cửa hàng tổng
        $shop_url = wc_get_page_permalink('shop');
        echo '<li class="' . esc_attr($is_shop) . '"><a href="' . esc_url($shop_url) . '">Tất cả</a></li>';

        // Lặp để in các nút danh mục đã được sắp xếp
        foreach ($ordered_terms as $term) {
            $term_link = get_term_link($term);
            $active_class = ($current_cat_id == $term->term_id) ? 'active-cat' : ''; // Đổi màu nếu đang xem
            echo '<li class="' . esc_attr($active_class) . '"><a href="' . esc_url($term_link) . '">' . esc_html($term->name) . '</a></li>';
        }
        
        echo '</ul>';
    }
}

// 2. CSS LÀM ĐẸP DANH MỤC (ÉP TRÊN 1 HÀNG CẢ PC VÀ MOBILE - GIAO DIỆN THANH LỊCH)
add_action('wp_head', 'custom_horizontal_cats_css');
function custom_horizontal_cats_css() {
    if (is_woocommerce()) {
        ?>
        <style>
            /* Khung chứa danh mục - ÉP 1 HÀNG */
            ul.custom-horizontal-cats {
                display: block !important; 
                overflow-x: auto !important; 
                -webkit-overflow-scrolling: touch !important; 
                white-space: nowrap !important; /* CẤM XUỐNG DÒNG */
                text-align: center !important; /* Luôn căn giữa các nút */
                padding: 0 0 10px 0 !important;
                margin: 0 0 25px 0 !important;
                border: none !important;
                list-style: none !important;
                width: 100%;
            }

            /* Custom thanh cuộn cho thanh lịch - Đổi sang tone tím pastel */
            ul.custom-horizontal-cats::-webkit-scrollbar {
                height: 4px;
            }
            ul.custom-horizontal-cats::-webkit-scrollbar-thumb {
                background: #e0d4e3; /* Tím nhạt */
                border-radius: 4px;
            }
            ul.custom-horizontal-cats::-webkit-scrollbar-thumb:hover {
                background: #c39bd3; /* Tím đậm hơn chút khi di chuột vào thanh cuộn */
            }

            /* Các thẻ Li nằm ngang */
            ul.custom-horizontal-cats li {
                display: inline-block !important; 
                margin: 0 5px !important; 
                padding: 0 !important;
            }

            /* Định dạng nút bấm (Pill) - Thiết kế thanh lịch, nhẹ nhàng */
            ul.custom-horizontal-cats li a {
                display: inline-block !important;
                padding: 8px 20px !important; 
                background-color: #f8f9fa !important; 
                border: 1px solid #eaeaea !important; 
                border-radius: 50px !important;
                font-size: 14px !important;
                color: #555555 !important; 
                font-weight: 500 !important; 
                transition: all 0.3s ease !important;
                text-transform: capitalize;
                text-decoration: none !important;
                box-shadow: 0 1px 3px rgba(0,0,0,0.02) !important; 
            }

            /* Trạng thái Hover hoặc Đang chọn (Active) - Tím pastel nhẹ nhàng */
            ul.custom-horizontal-cats li a:hover,
            ul.custom-horizontal-cats li.active-cat a {
                background-color: #f4ecf7 !important; 
                border-color: #c39bd3 !important; 
                color: #6c3483 !important; 
                box-shadow: 0 3px 8px rgba(108, 52, 131, 0.1) !important; 
            }
        </style>
        <?php
    }
}