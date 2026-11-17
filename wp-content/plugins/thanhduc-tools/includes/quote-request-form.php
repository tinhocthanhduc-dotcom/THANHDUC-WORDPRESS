<?php
if (!defined('ABSPATH')) { exit; }
// Trang sản phẩm: $product. Trang chiến dịch: $tdt_quote_context = ['name' => tiêu đề, 'image' => url hoặc ''].
if (!empty($tdt_quote_context)) {
    $name = (string) $tdt_quote_context['name'];
    $model = '';
    $image = (string) ($tdt_quote_context['image'] ?? '');
    $source_label = 'Chương trình';
} else {
    $name = wp_strip_all_tags($product->get_name());
    $model = $product->get_sku() ?: $name;
    $model = function_exists('mb_substr') ? mb_substr($model, 0, 160, 'UTF-8') : substr($model, 0, 160);
    $image = wp_get_attachment_image_url($product->get_image_id(), 'thumbnail');
    $source_label = 'Sản phẩm đang xem';
}
?>
<dialog id="tdt-quote-dialog" class="tdt-quote-dialog" aria-labelledby="tdt-quote-title" aria-describedby="tdt-quote-subtitle">
    <header class="tdt-quote-head">
        <div><p class="tdt-quote-eyebrow">THÀNH ĐỨC · TƯ VẤN SẢN PHẨM</p><h2 id="tdt-quote-title">Yêu cầu báo giá</h2><p id="tdt-quote-subtitle">Cho Thành Đức biết nhu cầu của bạn.</p></div>
        <button type="button" class="tdt-quote-close" id="tdt-quote-close" aria-label="Đóng biểu mẫu báo giá"><span aria-hidden="true">×</span></button>
    </header>
    <form id="tdt-quote-form" class="tdt-quote-form" novalidate>
        <div class="tdt-quote-body">
            <div class="tdt-quote-product">
                <?php if ($image) : ?><img src="<?php echo esc_url($image); ?>" alt="" width="58" height="45"><?php endif; ?>
                <div><span><?php echo esc_html($source_label); ?></span><strong><?php echo esc_html($name); ?></strong></div>
            </div>
            <div class="tdt-quote-field"><label for="tdt-quote-model">Model máy / mã mực <span aria-hidden="true">*</span></label><input id="tdt-quote-model" name="model" type="text" maxlength="160" value="<?php echo esc_attr($model); ?>" required aria-describedby="tdt-quote-model-help tdt-quote-model-error"><p class="tdt-quote-help" id="tdt-quote-model-help">Bạn có thể sửa thành model máy nếu chưa biết mã mực.</p><p class="tdt-quote-error" id="tdt-quote-model-error"></p></div>
            <div class="tdt-quote-row">
                <div class="tdt-quote-field"><label for="tdt-quote-quantity">Số lượng <span aria-hidden="true">*</span></label><div class="tdt-quote-quantity"><button id="tdt-quote-minus" type="button" aria-label="Giảm số lượng">−</button><input id="tdt-quote-quantity" type="number" inputmode="numeric" name="quantity" min="1" max="9999" step="1" value="1" required aria-describedby="tdt-quote-quantity-error"><button id="tdt-quote-plus" type="button" aria-label="Tăng số lượng">+</button></div><p class="tdt-quote-error" id="tdt-quote-quantity-error"></p></div>
                <div class="tdt-quote-field"><label for="tdt-quote-area">Khu vực giao hàng <span aria-hidden="true">*</span></label><input id="tdt-quote-area" name="area" type="text" placeholder="Phường/xã, tỉnh/thành" maxlength="140" autocomplete="address-level2" required aria-describedby="tdt-quote-area-help tdt-quote-area-error"><p class="tdt-quote-help" id="tdt-quote-area-help">Chưa cần địa chỉ chi tiết.</p><p class="tdt-quote-error" id="tdt-quote-area-error"></p></div>
            </div>
            <div class="tdt-quote-field"><label for="tdt-quote-phone">Số điện thoại nhận báo giá <span aria-hidden="true">*</span></label><input id="tdt-quote-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="Nhập số điện thoại của bạn" maxlength="24" required aria-describedby="tdt-quote-phone-help tdt-quote-phone-error"><p class="tdt-quote-help" id="tdt-quote-phone-help">Nhân viên sẽ liên hệ để xác nhận nhu cầu và báo giá.</p><p class="tdt-quote-error" id="tdt-quote-phone-error"></p></div>
            <div class="tdt-quote-hp" aria-hidden="true"><label for="tdt-quote-website">Website</label><input id="tdt-quote-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
            <div class="tdt-quote-shipping">Phí giao hàng được báo riêng theo khu vực.</div>
            <div class="tdt-quote-notice" id="tdt-quote-notice" role="alert" hidden><p id="tdt-quote-notice-text"></p><button type="button" id="tdt-quote-retry">Kết nối lại biểu mẫu</button></div>
        </div>
        <footer class="tdt-quote-foot"><button id="tdt-quote-submit" class="tdt-quote-primary" type="submit">Gửi yêu cầu báo giá</button><p>Gửi yêu cầu chưa tạo đơn hàng hay phát sinh thanh toán.</p></footer>
    </form>
    <section id="tdt-quote-success" class="tdt-quote-success" hidden aria-labelledby="tdt-quote-success-title">
        <div class="tdt-quote-body"><div class="tdt-quote-success-icon" aria-hidden="true">✓</div><h3 id="tdt-quote-success-title" tabindex="-1">Đã nhận yêu cầu của bạn</h3><p class="tdt-quote-success-text">Thành Đức sẽ liên hệ qua số điện thoại bạn cung cấp để xác nhận và báo giá.</p><div class="tdt-quote-reference">Mã yêu cầu <strong id="tdt-quote-reference"></strong></div><p class="tdt-quote-help">Bạn có thể cung cấp mã này khi cần trao đổi với nhân viên.</p><div class="tdt-quote-shipping">Tiền hàng và phí giao sẽ được báo riêng. Đây chưa phải đơn hàng.</div></div>
        <footer class="tdt-quote-foot"><button type="button" class="tdt-quote-primary" id="tdt-quote-done">Đóng</button></footer>
    </section>
    <p class="tdt-quote-sr" id="tdt-quote-status" role="status" aria-live="polite"></p>
</dialog>
