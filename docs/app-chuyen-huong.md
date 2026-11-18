# Chuyển hướng 301 do app Dịch vụ SEO ghi — thanhduc-tools 1.8.6.1

Dùng khi app gộp hai bài trùng chủ đề: bài yếu về nháp, đường dẫn cũ chuyển 301 sang bài mạnh.

- Bảng nằm trong option `tdt_app_redirects` (đường dẫn cũ → đường dẫn mới, cùng web). Tối đa 500 dòng.
- REST `thanhduc-tools/v1/chuyen-huong` (mật khẩu ứng dụng, cần quyền `edit_others_posts`):
  - `GET` danh sách; `POST {tu, den, ghi_chu}` thêm/sửa; `DELETE ?tu=` xóa.
  - Chặn link ra web ngoài, trang chủ, chuỗi/vòng chuyển hướng.
- Chỉ chuyển hướng khi đường dẫn cũ **đang 404**. Đăng lại bài cũ là tự hết chuyển hướng.
- Link nội bộ trong nội dung bài trỏ vào đường dẫn cũ được đổi sang bài mới **lúc hiển thị** (không sửa nội dung đã lưu);
  xóa dòng là link trở lại như cũ.
- Kiểm: `php tests/app-redirects.php`.
