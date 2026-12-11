# Cổng khách hỏi cho Office AI ONE

Anh Tuấn chốt ngày 12/12/2026: khách gửi **Yêu cầu báo giá** (trang sản phẩm, landing chiến dịch) hoặc **đặt hàng** trên web
thì ONE tự tạo Khách hỏi và giao nhân viên trả lời trong 5 phút. Không ai phải gõ lại.

## Cách chạy

1. Web lưu yêu cầu/đơn như bình thường (báo Zalo qua n8n vẫn chạy song song).
2. Mỗi phút ONE trên Z2 gọi `GET https://<web>/wp-json/thanhduc-tools/v1/one/yeu-cau?since=<giờ UTC>` kèm
   `Authorization: Bearer <khóa>` (máy chủ bỏ header này thì gửi `X-ONE-Key`).
3. Web trả tối đa 200 mục trong 48 giờ, mới nhất trước: báo giá `q-<id>`, đơn `o-<id>`, kèm SĐT, sản phẩm, số lượng,
   khu vực, model, mã chiến dịch, nguồn utm, trang gửi; đơn có số đơn, tổng tiền, tên người mua, ghi chú.
   Mẫu dữ liệu theo DATA-CONTRACT §89 của ONE. ONE tự bỏ mục đã nhận, nên cổng không cần ghi nhớ gì.
4. Đơn nháp, thất bại, đã hủy, đã hoàn tiền không trả.

Cổng chỉ đọc, không gọi ra ngoài, không lưu bộ nhớ đệm (`Cache-Control: no-store`). Khóa riêng, khác khóa Báo Zalo.

## Cài đặt (làm một lần)

1. Sau khi PR được merge, web tự cập nhật qua FTP (plugin 1.8.6.6).
2. wp-admin → **WooCommerce → Cổng ONE**: chép **Địa chỉ cổng** và **Khóa**.
3. Trong ONE (chủ đăng nhập) → **Kênh đăng → Form web → Khách hỏi**: dán địa chỉ và khóa → **Kết nối form web**.
4. Trong 1–2 phút dòng trạng thái hiện "đọc tốt". Trang Cổng ONE trên web hiện "ONE hỏi lần gần nhất".

## Kiểm tra trên bản WordPress thử

```
wp eval-file tests/one-feed.php
```
