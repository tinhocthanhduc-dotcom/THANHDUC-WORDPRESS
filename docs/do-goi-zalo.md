# Đo khách liên hệ từ web (GA4)

Plugin `thanhduc-tools` (từ 1.8.5.2) gửi 4 sự kiện lên Google Analytics 4:

| Sự kiện | Khi nào |
|---|---|
| `bam_goi` | Khách bấm link `tel:` bất kỳ (đầu trang, chân trang, nút nổi, trong bài) |
| `bam_zalo` | Khách bấm link `zalo.me`, `chat.zalo.me` hoặc `zalo://` |
| `gui_bao_gia` | Gửi yêu cầu báo giá sản phẩm thành công (có mã BG-…) |
| `dat_hang_web` | Mở trang cảm ơn sau đặt hàng WooCommerce (1 lần mỗi đơn) |

Mỗi sự kiện kèm `page_path` (trang khách đang xem) và `link_place` (dau_trang, chan_trang, nut_noi, san_pham, bai_viet, than_trang). Không gửi số điện thoại hay thông tin cá nhân.

## Cách gửi

- Web đã có thẻ Google (`gtag`): dùng `gtag('event', ...)`.
- Chỉ có Google Tag Manager: đẩy `{event: 'bam_goi', ...}` vào `dataLayer`, cần tạo trigger trong GTM.
- Chưa có thẻ nào: vào **WooCommerce → Đo gọi/Zalo (GA4)**, dán mã đo `G-…` của luồng web thanhduc.vn. Đã có Site Kit/GTM thì để trống để không đếm hai lần.

Bước "Conversion tracking status" trong workflow Deploy in ra web đang có mã GA4/GTM nào.

## Việc anh làm 1 lần trong GA4

Sau khi có dữ liệu vài giờ: GA4 → Quản trị → Hiển thị dữ liệu → Sự kiện chính → đánh dấu `bam_goi`, `bam_zalo`, `gui_bao_gia`, `dat_hang_web`. Báo cáo tháng app Dịch vụ SEO đọc thẳng số đếm sự kiện nên vẫn chạy kể cả khi chưa đánh dấu.

Kiểm tra nhanh: GA4 → Báo cáo → Thời gian thực, bấm thử nút gọi/Zalo trên điện thoại, sự kiện hiện trong 1 phút.
