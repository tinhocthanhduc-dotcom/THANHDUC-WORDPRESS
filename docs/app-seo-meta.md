# App Dịch vụ SEO ghi mô tả Google vào Yoast

Từ plugin **thanhduc-tools 1.8.5.3** (`includes/app-seo-meta.php`): hai ô Yoast của bài viết và trang được mở cho REST API

- `_yoast_wpseo_metadesc`: mô tả Google (tối đa 320 ký tự, bỏ thẻ HTML)
- `_yoast_wpseo_focuskw`: từ khóa chính (tối đa 200 ký tự)

Chỉ tài khoản có quyền sửa bài đó mới ghi được (app dùng mật khẩu ứng dụng của tài khoản Biên tập/Quản trị).
Khách vãng lai không đọc/ghi được ô nào. Không đổi giao diện; Yoast vẫn tự in thẻ meta.

App Dịch vụ SEO gửi kèm hai ô này khi đăng bài mới và khi thay bài cũ (Chuẩn SEO bài cũ). Web chưa có bản plugin này
thì WordPress bỏ qua, app ghi vào lịch sử bài "Web chưa cho ghi mô tả Google vào Yoast".

Kiểm tra trên bản WordPress thử (không chạy trên web thật):

```
docker compose run --rm --entrypoint wp cli eval-file /tests/app-seo-meta.php
```
