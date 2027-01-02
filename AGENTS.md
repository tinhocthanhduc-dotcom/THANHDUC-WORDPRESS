# Đăng sản phẩm

- Làm xong bài sản phẩm, chạy `python3 tools/dang_san_pham.py products/<thu-muc-san-pham>` để đăng **NHÁP**.
- Không đăng công khai khi chưa được chủ website duyệt. Script chỉ ghi `status: draft`; nếu SKU đã công khai, dừng để xin chỉ dẫn.
- Không tự đặt giá hoặc bịa thông số. Chưa có giá xác nhận phải để trống giá.
- Luôn kèm ảnh gốc khách gửi trong thư viện sản phẩm; alt ghi rõ “ảnh thực tế”. Không thay bằng ảnh tạo sinh.
- Đọc khóa từ `WC_CONSUMER_KEY`, `WC_CONSUMER_SECRET`, `WP_USERNAME` (hoặc `WP_USER`) và `WP_APP_PASSWORD`. Không ghi khóa vào repo, log hoặc chat.
- Phải đủ nội dung đã duyệt, ảnh và SEO trước khi gọi API ghi dữ liệu. Không tạo danh mục mới.
- Tạo nhánh và pull request cho thay đổi repo; không đẩy trực tiếp vào main.
