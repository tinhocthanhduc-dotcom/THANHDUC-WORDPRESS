<?php
/**
 * Chuyển hướng 301 do app Dịch vụ SEO ghi (gộp bài trùng chủ đề vào bài mạnh hơn).
 *
 * - App ghi/xóa qua REST thanhduc-tools/v1/chuyen-huong (mật khẩu ứng dụng, cần quyền edit_others_posts).
 * - Chỉ chuyển hướng khi đường dẫn cũ đang 404 (bài yếu đã về nháp). Khôi phục bài cũ (đăng lại) là tự hết chuyển hướng,
 *   không cần xóa dòng ở đây; app bấm Hoàn tác thì xóa dòng và đăng lại bài.
 * - Link nội bộ trong nội dung bài trỏ vào đường dẫn cũ được đổi sang bài mới lúc hiển thị (không sửa nội dung đã lưu),
 *   nên gỡ dòng chuyển hướng là link tự trở lại như cũ.
 * - Chỉ nhận đường dẫn trong cùng web (không chuyển ra web ngoài), không cho chuỗi/vòng chuyển hướng.
 */
if (!defined('ABSPATH')) { exit; }

if (!defined('TDT_REDIRECTS_OPTION')) { define('TDT_REDIRECTS_OPTION', 'tdt_app_redirects'); }
if (!defined('TDT_REDIRECTS_MAX')) { define('TDT_REDIRECTS_MAX', 500); }

/** Đường dẫn chuẩn để so: "/thue-may-in" (chữ thường, bỏ / cuối, bỏ ?query #mảnh). Không hợp lệ thì trả ''. */
function tdt_redirect_norm_path($url, $home_host = '') {
    if (!is_string($url) || $url === '' || strlen($url) > 2000) { return ''; }
    $parts = parse_url(trim($url));
    if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) { return ''; }
    if (isset($parts['host'])) {
        $host = strtolower(preg_replace('/^www\./i', '', $parts['host']));
        $home = strtolower(preg_replace('/^www\./i', '', (string) $home_host));
        if ($home === '' || $host !== $home) { return ''; }
        if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) { return ''; }
    } elseif (isset($parts['scheme'])) {
        return '';
    }
    $path = rawurldecode($parts['path'] ?? '');
    if ($path === '' || $path[0] !== '/' || strpos($path, '//') !== false || preg_match('#(^|/)\.\.?(/|$)#', $path)
        || preg_match('/[\x00-\x1f<>"\'\\\\]/', $path)) {
        return '';
    }
    $path = strtolower(rtrim($path, '/'));
    return $path === '' ? '' : $path;  // không bao giờ chuyển hướng trang chủ
}

/** Kiểm một dòng mới so với bảng đang có. Trả '' nếu được, ngược lại là lý do (tiếng Việt). */
function tdt_redirect_check($map, $from, $to) {
    if ($from === '' || $to === '') { return 'Đường dẫn không hợp lệ hoặc không thuộc web này.'; }
    if ($from === $to) { return 'Đường dẫn cũ và mới trùng nhau.'; }
    if (isset($map[$to])) { return 'Bài đích đang bị chuyển hướng đi nơi khác.'; }
    foreach ($map as $old => $row) {
        if (($row['to'] ?? '') === $from) { return 'Đường dẫn cũ đang là đích của chuyển hướng khác.'; }
    }
    if (!isset($map[$from]) && count($map) >= TDT_REDIRECTS_MAX) { return 'Bảng chuyển hướng đã đầy.'; }
    return '';
}

/** Đích cho một địa chỉ đang 404, giữ ?query. Không có thì null. */
function tdt_redirect_target($map, $request_uri, $home_host = '') {
    $from = tdt_redirect_norm_path($request_uri, $home_host);
    if ($from === '' || !isset($map[$from]['to'])) { return null; }
    $target = $map[$from]['to'] . '/';
    $query = parse_url($request_uri, PHP_URL_QUERY);
    if (is_string($query) && $query !== '') { $target .= '?' . $query; }
    return $target;
}

function tdt_redirect_map() {
    $map = get_option(TDT_REDIRECTS_OPTION, []);
    return is_array($map) ? $map : [];
}

function tdt_redirect_home_host() {
    return (string) parse_url(home_url('/'), PHP_URL_HOST);
}

// ---------- 301 khi đường dẫn cũ đã 404 ----------

add_action('template_redirect', function () {
    if (!is_404() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) { return; }
    $map = tdt_redirect_map();
    if (!$map) { return; }
    $target = tdt_redirect_target($map, wp_unslash($_SERVER['REQUEST_URI'] ?? ''), tdt_redirect_home_host());
    if ($target !== null && wp_safe_redirect(home_url($target), 301, 'ThanhDucTools')) { exit; }
}, 1);  // trước redirect_canonical (đoán đường dẫn gần giống) của WordPress

// ---------- Link nội bộ trong bài: đổi sang bài mới lúc hiển thị ----------

function tdt_redirect_rewrite_links($content) {
    if (!is_string($content) || $content === '' || !class_exists('WP_HTML_Tag_Processor')) { return $content; }
    $map = tdt_redirect_map();
    if (!$map) { return $content; }
    $host = tdt_redirect_home_host();
    $p = new WP_HTML_Tag_Processor($content);
    while ($p->next_tag('A')) {
        $href = $p->get_attribute('href');
        if (!is_string($href) || $href === '') { continue; }
        $target = tdt_redirect_target($map, $href, $host);
        if ($target === null) { continue; }
        $frag = parse_url($href, PHP_URL_FRAGMENT);
        $p->set_attribute('href', home_url($target) . (is_string($frag) && $frag !== '' ? '#' . $frag : ''));
    }
    return $p->get_updated_html();
}
add_filter('the_content', 'tdt_redirect_rewrite_links', 98);

// ---------- REST cho app ----------

function tdt_redirect_can() { return current_user_can('edit_others_posts'); }

function tdt_redirect_rows($map) {
    $out = [];
    foreach ($map as $from => $row) {
        $out[] = ['tu' => $from . '/', 'den' => ($row['to'] ?? '') . '/', 'ghi_chu' => $row['note'] ?? '',
                  'luc' => (int) ($row['at'] ?? 0)];
    }
    return $out;
}

add_action('rest_api_init', function () {
    register_rest_route('thanhduc-tools/v1', '/chuyen-huong', [
        ['methods' => 'GET', 'permission_callback' => 'tdt_redirect_can', 'callback' => function () {
            return new WP_REST_Response(['dong' => tdt_redirect_rows(tdt_redirect_map())]);
        }],
        ['methods' => 'POST', 'permission_callback' => 'tdt_redirect_can', 'callback' => function ($request) {
            $host = tdt_redirect_home_host();
            $from = tdt_redirect_norm_path((string) $request->get_param('tu'), $host);
            $to = tdt_redirect_norm_path((string) $request->get_param('den'), $host);
            $map = tdt_redirect_map();
            $why = tdt_redirect_check($map, $from, $to);
            if ($why !== '') { return new WP_Error('tdt_redirect_bad', $why, ['status' => 400]); }
            $map[$from] = ['to' => $to, 'at' => time(),
                           'note' => mb_substr(sanitize_text_field((string) $request->get_param('ghi_chu')), 0, 200)];
            update_option(TDT_REDIRECTS_OPTION, $map, true);
            return new WP_REST_Response(['tu' => $from . '/', 'den' => $to . '/']);
        }],
        ['methods' => 'DELETE', 'permission_callback' => 'tdt_redirect_can', 'callback' => function ($request) {
            $from = tdt_redirect_norm_path((string) $request->get_param('tu'), tdt_redirect_home_host());
            $map = tdt_redirect_map();
            $had = $from !== '' && isset($map[$from]);
            if ($had) {
                unset($map[$from]);
                update_option(TDT_REDIRECTS_OPTION, $map, true);
            }
            return new WP_REST_Response(['da_xoa' => $had]);
        }],
    ]);
});
