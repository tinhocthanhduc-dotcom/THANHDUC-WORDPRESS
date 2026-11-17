<?php
/** Product quote intake, independent of orders and public editorial content. */
if (!defined('ABSPATH')) { exit; }
// FTP may upload files separately: keep the feature off until its view/assets exist.
foreach ([__DIR__ . '/quote-request-form.php', dirname(__DIR__) . '/assets/css/quote-requests.css', dirname(__DIR__) . '/assets/js/quote-requests.js'] as $dependency) {
    if (!is_readable($dependency)) { return; }
}

function tdt_quote_length($text) {
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : preg_match_all('/./us', $text);
}
function tdt_quote_lower($text) {
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

function tdt_quote_statuses() {
    return ['new' => 'Mới nhận', 'contacting' => 'Đang tư vấn', 'quoted' => 'Đã báo giá', 'won' => 'Đã chốt', 'closed' => 'Chưa chốt / Đã đóng'];
}

add_action('init', function () {
    $caps = array_fill_keys(['edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts'], 'manage_woocommerce');
    $caps['create_posts'] = 'do_not_allow';
    register_post_type('tdt_quote_request', [
        'labels' => ['name' => 'Yêu cầu báo giá', 'singular_name' => 'Phiếu báo giá', 'menu_name' => 'Yêu cầu báo giá', 'edit_item' => 'Xử lý yêu cầu báo giá', 'search_items' => 'Tìm yêu cầu báo giá', 'not_found' => 'Chưa có yêu cầu báo giá.'],
        'public' => false, 'publicly_queryable' => false, 'exclude_from_search' => true,
        'show_ui' => true, 'show_in_menu' => 'woocommerce', 'show_in_rest' => true,
        'rest_base' => 'quote-requests', 'rewrite' => false, 'has_archive' => false,
        'supports' => ['title', 'custom-fields'], 'capabilities' => $caps, 'map_meta_cap' => false,
    ]);
    foreach (['model', 'area', 'phone', 'product_name', 'source_url', 'status', 'notes'] as $key) {
        $schema = ['type' => 'string'];
        if ($key === 'status') { $schema['enum'] = array_keys(tdt_quote_statuses()); }
        register_post_meta('tdt_quote_request', '_tdt_quote_' . $key, [
            'single' => true, 'type' => 'string', 'show_in_rest' => ['schema' => $schema],
            'auth_callback' => function () { return current_user_can('manage_woocommerce'); },
            'sanitize_callback' => $key === 'notes' ? 'sanitize_textarea_field' : 'sanitize_text_field',
        ]);
    }
    foreach (['product_id', 'quantity', 'assignee'] as $key) {
        register_post_meta('tdt_quote_request', '_tdt_quote_' . $key, [
            'single' => true, 'type' => 'integer', 'show_in_rest' => true,
            'auth_callback' => function () { return current_user_can('manage_woocommerce'); },
            'sanitize_callback' => 'absint',
        ]);
    }
}, 20);

add_filter('wp_insert_post_data', function ($data) {
    if (($data['post_type'] ?? '') === 'tdt_quote_request' && !in_array($data['post_status'], ['private', 'trash', 'auto-draft'], true)) {
        $data['post_status'] = 'private';
    }
    return $data;
});

// Keep the native management API private even if a record's visibility is edited.
add_filter('rest_pre_dispatch', function ($result, $server, $request) {
    if (preg_match('#^/wp/v2/quote-requests(?:/|$)#', $request->get_route()) && !current_user_can('manage_woocommerce')) {
        return tdt_quote_error('private', 'Bạn không có quyền xem hoặc sửa yêu cầu báo giá.', 403);
    }
    return $result;
}, 10, 3);

function tdt_quote_error($code, $message, $status = 400) {
    return new WP_Error('tdt_quote_' . $code, $message, ['status' => $status]);
}

function tdt_quote_same_origin($request) {
    $origin = $request->get_header('origin');
    if (!$origin) { return true; }
    $parts = wp_parse_url($origin);
    foreach ([home_url(), site_url()] as $allowed) {
        $target = wp_parse_url($allowed);
        if ($parts && isset($parts['scheme'], $parts['host']) &&
            strtolower($parts['scheme']) === strtolower($target['scheme'] ?? '') &&
            strtolower($parts['host']) === strtolower($target['host'] ?? '') &&
            ($parts['port'] ?? null) === ($target['port'] ?? null)) { return true; }
    }
    return tdt_quote_error('origin', 'Vui lòng gửi yêu cầu từ website Thành Đức.', 403);
}

function tdt_quote_product($id) {
    if (!is_numeric($id) || (string) (int) $id !== (string) $id || (int) $id < 1 || !function_exists('wc_get_product')) { return false; }
    $post = get_post((int) $id);
    if (!$post || $post->post_status !== 'publish' || $post->post_password !== '' || !in_array($post->post_type, ['product', 'product_variation'], true)) { return false; }
    if ($post->post_type === 'product_variation') {
        $parent = get_post($post->post_parent);
        if (!$parent || $parent->post_type !== 'product' || $parent->post_status !== 'publish' || $parent->post_password !== '') { return false; }
    }
    return wc_get_product((int) $id);
}

/** Trang chiến dịch đang đăng (campaign-landing.php) nhận báo giá thay cho sản phẩm. Trả [WP_Post, dữ liệu] hoặc false. */
function tdt_quote_landing($id) {
    if (!is_numeric($id) || (string) (int) $id !== (string) $id || (int) $id < 1 || !function_exists('tdt_lp_get')) { return false; }
    $post = get_post((int) $id);
    if (!$post || $post->post_type !== 'page' || $post->post_status !== 'publish' || $post->post_password !== '') { return false; }
    $data = tdt_lp_get($post->ID);
    return $data ? [$post, $data] : false;
}

function tdt_quote_sign_token($product_id) {
    $payload = $product_id . '|' . time() . '|' . wp_generate_password(32, false, false);
    return base64_encode($payload) . '.' . hash_hmac('sha256', $payload, wp_salt('nonce'));
}

function tdt_quote_valid_token($token, $product_id) {
    if (!is_string($token) || strlen($token) > 250) { return false; }
    $parts = explode('.', $token);
    if (count($parts) !== 2) { return false; }
    $payload = base64_decode($parts[0], true);
    if (!is_string($payload) || !hash_equals(hash_hmac('sha256', $payload, wp_salt('nonce')), $parts[1])) { return false; }
    $data = explode('|', $payload);
    return count($data) === 3 && ctype_digit($data[0]) && ctype_digit($data[1]) &&
        (int) $data[0] === $product_id && strlen($data[2]) === 32 &&
        (int) $data[1] >= time() - 1800 && (int) $data[1] <= time() + 60;
}

function tdt_quote_rate_limit($scope, $value, $limit) {
    // HMAC keys avoid storing raw phone numbers or network addresses in counters.
    $key = 'tdt_qr_' . $scope . '_' . hash_hmac('sha256', $value, wp_salt('nonce'));
    $bucket = get_transient($key);
    if (!is_array($bucket) || ($bucket['until'] ?? 0) <= time()) { $bucket = ['count' => 0, 'until' => time() + 900]; }
    if ($bucket['count'] >= $limit) { return false; }
    $bucket['count']++;
    set_transient($key, $bucket, max(1, $bucket['until'] - time()));
    return true;
}

function tdt_quote_phone($input) {
    $phone = preg_replace('/[\s.()\-]+/', '', $input);
    if (preg_match('/^84\d{9,10}$/', $phone)) { $phone = '+' . $phone; }
    if (!preg_match('/^(?:0[35789]\d{8}|02\d{9}|\+84[35789]\d{8}|\+842\d{9})$/', $phone)) { return false; }
    return strpos($phone, '+84') === 0 ? '0' . substr($phone, 3) : $phone;
}

function tdt_quote_existing($fingerprint) {
    $ids = get_posts([
        'post_type' => 'tdt_quote_request', 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids',
        'meta_key' => '_tdt_quote_fingerprint', 'meta_value' => $fingerprint,
        'date_query' => [['column' => 'post_date_gmt', 'after' => gmdate('Y-m-d H:i:s', time() - 300), 'inclusive' => true]],
    ]);
    return $ids ? (int) $ids[0] : 0;
}

function tdt_quote_received($id, $status = 201) {
    return new WP_REST_Response(['reference' => 'BG-' . $id], $status);
}

function tdt_quote_submit($request) {
    $data = $request->get_json_params();
    if (!is_array($data) || strlen($request->get_body()) > 4096) { return tdt_quote_error('body', 'Thông tin yêu cầu chưa hợp lệ.'); }
    $landing = null;
    if (isset($data['landing_id']) && $data['landing_id'] !== '' && empty($data['product_id'])) {
        $landing = tdt_quote_landing($data['landing_id']);
        if (!$landing) { return tdt_quote_error('product', 'Chương trình không còn nhận yêu cầu báo giá.', 404); }
        $product = null;
        $product_id = (int) $landing[0]->ID;  // token ký theo ID trang; ID trang và sản phẩm không trùng nhau
    } else {
        $product_id = $data['product_id'] ?? '';
        $product = tdt_quote_product($product_id);
        if (!$product) { return tdt_quote_error('product', 'Sản phẩm không còn sẵn sàng nhận báo giá.', 404); }
        $product_id = (int) $product_id;
    }
    if (!tdt_quote_valid_token($data['token'] ?? '', $product_id)) { return tdt_quote_error('token', 'Phiên biểu mẫu đã hết hạn. Vui lòng mở lại để gửi yêu cầu.', 403); }
    if (!empty($data['website'])) { return tdt_quote_error('validation', 'Thông tin yêu cầu chưa hợp lệ.'); }
    foreach (['model' => 160, 'area' => 140, 'phone' => 24] as $key => $max) {
        if (!isset($data[$key]) || !is_string($data[$key]) || tdt_quote_length($data[$key]) > $max) { return tdt_quote_error('validation', 'Vui lòng kiểm tra model, khu vực và số điện thoại.'); }
    }
    $model = sanitize_text_field($data['model']); $area = sanitize_text_field($data['area']);
    $raw_quantity = $data['quantity'] ?? null;
    $quantity = is_int($raw_quantity) || is_string($raw_quantity)
        ? filter_var($raw_quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]) : false;
    $phone = tdt_quote_phone($data['phone']);
    if (tdt_quote_length($model) < 2 || tdt_quote_length($area) < 3 || !$quantity || !$phone) { return tdt_quote_error('validation', 'Vui lòng kiểm tra model, số lượng, khu vực và số điện thoại.'); }
    $identity = wp_json_encode([$product_id, tdt_quote_lower($model), $quantity, tdt_quote_lower($area), $phone]);
    $fingerprint = hash_hmac('sha256', $identity, wp_salt('nonce'));
    $existing = tdt_quote_existing($fingerprint);
    if ($existing) { return tdt_quote_received($existing, 200); }
    // Atomic per-submission lock plus recheck prevents concurrent/retried duplicates.
    $lock = 'tdt_quote_lock_' . $fingerprint;
    $started = (int) get_option($lock, 0);
    if ($started && $started < time() - 60) { delete_option($lock); }
    if (!add_option($lock, time(), '', false)) { return tdt_quote_error('busy', 'Yêu cầu đang được xử lý. Vui lòng chờ một chút rồi thử lại.', 409); }
    try {
        $existing = tdt_quote_existing($fingerprint);
        if ($existing) { return tdt_quote_received($existing, 200); }
        $address = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!tdt_quote_rate_limit('phone', $phone, 5) || !tdt_quote_rate_limit('source', $address, 30)) { return tdt_quote_error('rate', 'Bạn đã gửi nhiều yêu cầu liên tiếp. Vui lòng thử lại sau hoặc gọi 0888 304 668.', 429); }
        $utm_meta = function_exists('tdt_utm_meta') ? tdt_utm_meta('_tdt_utm_') : [];
        if ($landing) {
            // Gửi từ trang chiến dịch: luôn mang mã của trang; không có cookie nguồn thì ghi web / landing.
            $utm_meta['_tdt_ma_chien_dich'] = $landing[1]['ma'];
            if (empty($utm_meta['_tdt_utm_source'])) { $utm_meta += ['_tdt_utm_source' => 'web', '_tdt_utm_medium' => 'landing']; }
            $utm_meta['_tdt_lp_trang'] = $product_id;
        }
        $id = wp_insert_post([
            'post_type' => 'tdt_quote_request', 'post_status' => 'private', 'post_title' => 'Yêu cầu: ' . $model,
            'post_content' => '', 'comment_status' => 'closed', 'ping_status' => 'closed',
            'meta_input' => [
                '_tdt_quote_product_id' => $landing ? 0 : $product_id,
                '_tdt_quote_product_name' => $landing ? 'Trang chiến dịch: ' . wp_strip_all_tags(get_the_title($landing[0])) : wp_strip_all_tags($product->get_name()),
                '_tdt_quote_model' => $model, '_tdt_quote_quantity' => $quantity, '_tdt_quote_area' => $area,
                '_tdt_quote_phone' => $phone, '_tdt_quote_source_url' => get_permalink($product_id),
                '_tdt_quote_status' => 'new', '_tdt_quote_assignee' => 0, '_tdt_quote_notes' => '', '_tdt_quote_fingerprint' => $fingerprint,
            ] + $utm_meta,
        ], true);
        if (is_wp_error($id) || !$id) { return tdt_quote_error('save', 'Chưa lưu được yêu cầu. Vui lòng thử lại hoặc gọi 0888 304 668.', 503); }
        return tdt_quote_received($id);
    } finally { delete_option($lock); }
}

add_action('rest_api_init', function () {
    register_rest_route('thanhduc-tools/v1', '/quote-token', [
        'methods' => 'GET', 'permission_callback' => 'tdt_quote_same_origin',
        'callback' => function ($request) {
            $landing = $request->get_param('landing_id');
            if ($landing !== null && $landing !== '') {
                if (!tdt_quote_landing($landing)) { return tdt_quote_error('product', 'Chương trình không còn nhận yêu cầu báo giá.', 404); }
                return new WP_REST_Response(['token' => tdt_quote_sign_token((int) $landing), 'expires_in' => 1800]);
            }
            $id = $request->get_param('product_id');
            if (!tdt_quote_product($id)) { return tdt_quote_error('product', 'Sản phẩm không còn sẵn sàng nhận báo giá.', 404); }
            return new WP_REST_Response(['token' => tdt_quote_sign_token((int) $id), 'expires_in' => 1800]);
        },
    ]);
    register_rest_route('thanhduc-tools/v1', '/quote-requests', [
        'methods' => 'POST', 'permission_callback' => 'tdt_quote_same_origin', 'callback' => 'tdt_quote_submit',
    ]);
});
add_filter('rest_post_dispatch', function ($response, $server, $request) {
    if (strpos($request->get_route(), '/thanhduc-tools/v1/quote-') === 0) {
        $response = rest_ensure_response($response);
        $response->header('Cache-Control', 'no-store, private, max-age=0');
    }
    return $response;
}, 10, 3);

function tdt_quote_landing_page() {
    return function_exists('tdt_lp_current') && tdt_lp_current() ? (int) get_queried_object_id() : 0;
}

add_action('wp_enqueue_scripts', function () {
    $landing = tdt_quote_landing_page();
    if (!$landing && (!function_exists('is_product') || !is_product() || post_password_required())) { return; }
    foreach (['css' => 'style', 'js' => 'script'] as $ext => $kind) {
        $rel = 'assets/' . $ext . '/quote-requests.' . $ext;
        if ($kind === 'style') { wp_enqueue_style('tdt-quote-requests', THANHDUC_TOOLS_URL . $rel, [], (string) filemtime(THANHDUC_TOOLS_DIR . $rel)); }
        else { wp_enqueue_script('tdt-quote-requests', THANHDUC_TOOLS_URL . $rel, [], (string) filemtime(THANHDUC_TOOLS_DIR . $rel), true); }
    }
    wp_add_inline_script('tdt-quote-requests', 'window.tdtQuoteConfig=' . wp_json_encode([
        ($landing ? 'landingId' : 'productId') => get_queried_object_id(), 'tokenUrl' => rest_url('thanhduc-tools/v1/quote-token'), 'submitUrl' => rest_url('thanhduc-tools/v1/quote-requests'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
}, 360);

add_action('woocommerce_single_product_summary', function () {
    global $product;
    if (!$product || post_password_required()) { return; }
    $primary = !$product->is_purchasable() || !$product->is_in_stock();
    echo '<section class="tdt-quote-panel" id="tdt-quote-panel" aria-label="Yêu cầu báo giá sản phẩm" hidden>';
    echo '<button type="button" class="tdt-quote-trigger' . ($primary ? ' is-primary' : '') . '" id="tdt-quote-open" aria-haspopup="dialog" aria-controls="tdt-quote-dialog">';
    echo '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8l4 4v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h3Z"/><path d="M15 3v5h5M8 12h8M8 16h5"/></svg>Yêu cầu báo giá</button>';
    echo '<p>Nhận báo giá theo số lượng và khu vực. Phí giao hàng báo riêng.</p></section>';
}, 34);

add_action('wp_footer', function () {
    $landing = tdt_quote_landing_page();
    if ($landing) {
        $data = tdt_lp_current();
        $tdt_quote_context = ['name' => $data['tieu_de'] !== '' ? $data['tieu_de'] : wp_strip_all_tags(get_the_title($landing)),
            'image' => (string) get_the_post_thumbnail_url($landing, 'thumbnail')];
        echo '<div id="tdt-quote-panel" hidden></div>';
        require __DIR__ . '/quote-request-form.php';
        return;
    }
    if (!function_exists('is_product') || !is_product() || post_password_required()) { return; }
    $product = wc_get_product(get_queried_object_id());
    if (!$product) { return; }
    require __DIR__ . '/quote-request-form.php';
}, 50);

add_filter('manage_tdt_quote_request_posts_columns', function () {
    return ['cb' => '<input type="checkbox" />', 'title' => 'Yêu cầu / Sản phẩm', 'tdt_reference' => 'Mã phiếu', 'tdt_customer' => 'Liên hệ', 'tdt_quantity' => 'Số lượng', 'tdt_status' => 'Trạng thái', 'tdt_assignee' => 'Phụ trách', 'date' => 'Ngày nhận'];
});
add_action('manage_tdt_quote_request_posts_custom_column', function ($column, $id) {
    if ($column === 'tdt_reference') { echo esc_html('BG-' . $id); }
    elseif ($column === 'tdt_customer') { echo esc_html(get_post_meta($id, '_tdt_quote_phone', true)) . '<br><small>' . esc_html(get_post_meta($id, '_tdt_quote_area', true)) . '</small>'; }
    elseif ($column === 'tdt_quantity') { echo esc_html((string) get_post_meta($id, '_tdt_quote_quantity', true)); }
    elseif ($column === 'tdt_status') { $status = get_post_meta($id, '_tdt_quote_status', true); echo esc_html(tdt_quote_statuses()[$status] ?? 'Mới nhận'); }
    elseif ($column === 'tdt_assignee') { $user = get_user_by('id', (int) get_post_meta($id, '_tdt_quote_assignee', true)); echo $user ? esc_html($user->display_name) : 'Chưa phân công'; }
}, 10, 2);

add_action('add_meta_boxes_tdt_quote_request', function () {
    add_meta_box('tdt-quote-details', 'Nội dung yêu cầu', 'tdt_quote_admin_box', 'tdt_quote_request', 'normal', 'high');
    remove_meta_box('postcustom', 'tdt_quote_request', 'normal');
});
function tdt_quote_admin_box($post) {
    wp_nonce_field('tdt_quote_manage', 'tdt_quote_manage_nonce');
    echo '<p><strong>Mã phiếu: ' . esc_html('BG-' . $post->ID) . '</strong> · Phí giao hàng báo riêng.</p><table class="form-table">';
    foreach (['product_name' => 'Sản phẩm đang xem', 'model' => 'Model / Mã mực khách cần', 'quantity' => 'Số lượng', 'area' => 'Khu vực giao hàng', 'phone' => 'Số điện thoại'] as $key => $label) {
        echo '<tr><th>' . esc_html($label) . '</th><td>' . esc_html((string) get_post_meta($post->ID, '_tdt_quote_' . $key, true)) . '</td></tr>';
    }
    if (function_exists('tdt_utm_label')) {
        $utm = tdt_utm_label(function ($k) use ($post) { return get_post_meta($post->ID, $k, true); });
        if ($utm !== '') { echo '<tr><th>Nguồn chiến dịch</th><td>' . esc_html($utm) . '</td></tr>'; }
    }
    $url = get_post_meta($post->ID, '_tdt_quote_source_url', true);
    if ($url) { echo '<tr><th>Trang sản phẩm</th><td><a href="' . esc_url($url) . '" target="_blank" rel="noopener">Xem sản phẩm</a></td></tr>'; }
    echo '<tr><th><label for="tdt-quote-status">Trạng thái</label></th><td><select name="tdt_quote_status" id="tdt-quote-status">';
    foreach (tdt_quote_statuses() as $key => $label) { echo '<option value="' . esc_attr($key) . '" ' . selected(get_post_meta($post->ID, '_tdt_quote_status', true), $key, false) . '>' . esc_html($label) . '</option>'; }
    echo '</select></td></tr><tr><th><label for="tdt-quote-assignee">Người phụ trách</label></th><td><select name="tdt_quote_assignee" id="tdt-quote-assignee"><option value="0">Chưa phân công</option>';
    foreach (get_users(['capability' => 'manage_woocommerce', 'number' => 100, 'orderby' => 'display_name']) as $user) { echo '<option value="' . esc_attr((string) $user->ID) . '" ' . selected((int) get_post_meta($post->ID, '_tdt_quote_assignee', true), $user->ID, false) . '>' . esc_html($user->display_name) . '</option>'; }
    echo '</select></td></tr><tr><th><label for="tdt-quote-notes">Ghi chú xử lý</label></th><td><textarea class="large-text" rows="5" maxlength="3000" name="tdt_quote_notes" id="tdt-quote-notes">' . esc_textarea(get_post_meta($post->ID, '_tdt_quote_notes', true)) . '</textarea></td></tr></table>';
    echo '<p>Phiếu báo giá không phải đơn hàng WooCommerce. Dùng trạng thái để theo dõi và liên hệ khách qua số đã cung cấp.</p>';
}
add_action('save_post_tdt_quote_request', function ($id) {
    if (wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('manage_woocommerce') ||
        !isset($_POST['tdt_quote_manage_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tdt_quote_manage_nonce'])), 'tdt_quote_manage')) { return; }
    $status = sanitize_key(wp_unslash($_POST['tdt_quote_status'] ?? ''));
    if (isset(tdt_quote_statuses()[$status])) { update_post_meta($id, '_tdt_quote_status', $status); }
    $assignee = absint($_POST['tdt_quote_assignee'] ?? 0);
    if (!$assignee || user_can($assignee, 'manage_woocommerce')) { update_post_meta($id, '_tdt_quote_assignee', $assignee); }
    $notes = sanitize_textarea_field(wp_unslash($_POST['tdt_quote_notes'] ?? ''));
    update_post_meta($id, '_tdt_quote_notes', function_exists('mb_substr') ? mb_substr($notes, 0, 3000, 'UTF-8') : substr($notes, 0, 3000));
});
add_action('restrict_manage_posts', function ($type) {
    if ($type !== 'tdt_quote_request') { return; }
    $selected_status = sanitize_key(wp_unslash($_GET['tdt_quote_status'] ?? ''));
    echo '<label class="screen-reader-text" for="tdt-quote-filter">Trạng thái báo giá</label><select id="tdt-quote-filter" name="tdt_quote_status"><option value="">Tất cả trạng thái</option>';
    foreach (tdt_quote_statuses() as $key => $label) { echo '<option value="' . esc_attr($key) . '" ' . selected($selected_status, $key, false) . '>' . esc_html($label) . '</option>'; }
    echo '</select>';
});
add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'tdt_quote_request') { return; }
    $status = sanitize_key(wp_unslash($_GET['tdt_quote_status'] ?? ''));
    if (isset(tdt_quote_statuses()[$status])) { $query->set('meta_key', '_tdt_quote_status'); $query->set('meta_value', $status); }
});
