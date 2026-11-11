# Báo Zalo khi có yêu cầu báo giá hoặc đơn hàng mới

Anh Tuấn chốt ngày 11/11/2026: dùng phương án 1, n8n trên Z2 hỏi web **15 phút một lần**.

## Cách chạy

1. Khách bấm **Yêu cầu báo giá** hoặc đặt hàng qua giỏ hàng. Web lưu như bình thường.
2. Cứ 15 phút n8n gọi `GET https://thanhduc.vn/wp-json/thanhduc-tools/v1/bao-moi` kèm header `X-TD-Key`.
   Web trả về tối đa 20 tin đã soạn sẵn (báo giá `bg-<id>`, đơn hàng `dh-<id>`).
3. n8n nhắn từng tin cho mỗi mã chat Zalo qua bot nội bộ, cách nhau 1 giây.
4. n8n gọi `POST .../bao-moi/da-gui` với `{"khoa": [...]}`. Web ghi nhớ để không gửi lại.
   Tin nào không gửi được cho ai cả thì lần sau gửi lại. Gửi được cho ít nhất 1 người thì coi như đã gửi.

Không gửi dữ liệu cũ: chỉ báo những gì phát sinh sau lúc tạo khóa, và không báo bù quá 3 ngày (ví dụ Z2 tắt lâu).
Đơn ở trạng thái nháp, thất bại, đã hủy, đã hoàn tiền thì không báo. Đơn "Chờ thanh toán" vẫn báo, có ghi trạng thái.

Web không lưu token Zalo và không tự gọi ra ngoài. Đây là tin nội bộ nên không qua bước duyệt.
Mỗi lần hỏi chỉ khoảng 100 byte khi không có tin; 96 lần/ngày, không ảnh hưởng băng thông.

## Cài đặt (làm một lần)

1. Sau khi PR được merge, web tự cập nhật qua FTP.
2. Vào wp-admin → **WooCommerce → Báo Zalo (n8n)**. Trang tự tạo khóa; bấm vào ô khóa để chọn rồi sao chép.
   Từ lúc này web bắt đầu tính tin mới.
3. Lấy mã chat Zalo của người nhận: mỗi người (anh và các bạn kinh doanh) nhắn 1 tin bất kỳ cho bot Zalo của công ty,
   rồi xem mã chat ở app quản lý, màn **Quản trị → Tin nhắn Zalo** (`quanlythanhduc.com/zalo/tin-nhan`).
   Muốn báo vào nhóm Zalo: thêm bot vào nhóm và @nhắc tên bot một lần để lấy mã chat nhóm. Zalo đang để nhóm ở chế độ thử nghiệm;
   nếu nhóm không nhận được tin thì dùng mã chat từng người.
4. Mở n8n (`http://192.168.10.200:5678`) → **Workflows → Add workflow → ⋯ → Import from File** → chọn
   `docs/n8n/bao-zalo-don-moi.json` (hoặc mở file trên GitHub, chép nội dung, dán vào n8n).
5. Mở nút **Cấu hình**, điền:
   - `web_url`: để nguyên `https://thanhduc.vn`
   - `khoa_web`: khóa ở bước 2
   - `zalo_token`: token bot Zalo (dùng chung bot đang nhắn canh máy, `TD_ZALO_BOT_TOKEN` trong `~/THANHDUC-APP/deploy/.env`)
   - `zalo_chat_ids`: các mã chat ở bước 3, cách nhau dấu phẩy
6. Thử: gửi 1 yêu cầu báo giá thật trên một sản phẩm (ghi khu vực "KIỂM TRA"), rồi bấm **Test workflow** trong n8n.
   Zalo nhận tin là được. Bật **Active** (góc trên phải). Sau đó trang Báo Zalo (n8n) hiện "n8n hỏi lần gần nhất".

Kiểm tra cổng từ Z2 (thay `<khóa>`):

```bash
curl -s -H "X-TD-Key: <khóa>" https://thanhduc.vn/wp-json/thanhduc-tools/v1/bao-moi
```

Thấy `{"co_tin":...,"so_tin":...,"tin":[...]}` là đúng. Báo 403 là sai khóa hoặc chưa mở trang Báo Zalo (n8n) để tạo khóa.

Không gửi khóa, token vào chat. Lộ khóa thì bấm **Tạo khóa mới** rồi dán lại vào n8n.

## Kiểm thử

Chạy trên WordPress thử nghiệm (không chạy trên web thật), giống `tests/quote-requests.php`:

```sh
docker compose run --rm --entrypoint wp cli --exec='$_SERVER["REQUEST_METHOD"]="POST";' eval-file /tests/internal-notify.php
```

Kiểm tra: chưa có khóa / thiếu khóa / sai khóa đều 403, không cache, chỉ trả yêu cầu mới sau mốc, ghi nhận đã gửi thì không trả lại, body sai bị từ chối.
Phần đơn WooCommerce cần thử thêm trên web thật bằng một đơn kiểm tra.
