# Mẫu khay giấy HP (chưa đăng)

Thiếu nội dung HTML và SEO đã soạn cùng ba tệp ảnh gốc. Các trường null cố ý chặn đăng khi chưa đủ dữ liệu. Điền nội dung đúng bản đã duyệt, đặt ba tệp ảnh gốc vào thư mục này theo tên trong product.json. Ba ảnh role original phải xuất phát từ ảnh gốc khách gửi; giữ bản gốc riêng nếu cần, script chỉ nén bản upload. Kiểm tra alt theo ảnh thực tế trước khi chạy.

Đã bổ sung ảnh nền trắng, banner Hàng tháo máy và ảnh nhóm model, JPEG cạnh dài 1200px, dưới 300KB/ảnh. Đây là ảnh biên tập bằng công cụ AI từ ảnh tham chiếu trong chat, không phải tệp ảnh gốc. Cần đối chiếu hình dạng với ảnh thật; ba ảnh này không thay thế ba ảnh gốc bắt buộc. Ba ảnh gốc đã hiển thị trong chat (ảnh ghép nhiều góc, ảnh khay nền trắng, ảnh khay trên nền gạch) nhưng chưa có tệp tải xuống trong workspace.

Đã xác nhận website công bố namespace `yoast/v1`; script dò lại plugin SEO trước khi ghi. Danh mục Linh kiện máy in có ID 460. SKU chưa tồn tại tại thời điểm kiểm tra. WooCommerce GET trả 200 với User-Agent của công cụ; WordPress Media authentication trả 401, cần sửa binding tài khoản/application password trước khi chạy thật. Không nhập giá trị bí mật vào repo hoặc chat.

```sh
python3 -m pip install Pillow
python3 tools/dang_san_pham.py products/khay-giay-hp-402-4103 --check
python3 tools/dang_san_pham.py products/khay-giay-hp-402-4103
```

Khóa chỉ lấy từ biến môi trường. `--check` chỉ kiểm tra đầu vào tại máy. Chạy thật sẽ kiểm tra kết nối, xác thực WordPress, SEO, SKU và danh mục trước khi upload. Mọi sản phẩm được tạo ở trạng thái draft, không quản lý số lượng, còn hàng, giá trống. Script dừng nếu SKU đang công khai để không vô tình gỡ sản phẩm hiện có.

Kết quả nằm trong `.upload-state.json` (bỏ qua Git), có ID ảnh, link sửa và link xem trước. Khi chạy lại, script xác nhận ID ảnh còn tồn tại để tránh upload trùng. Nếu HTTP request bị lỗi sau khi máy chủ đã nhận dữ liệu, đối chiếu Media theo tên file trước khi thử lại. SKU được truy vấn lại ngay trước khi ghi; không chạy đồng thời hai tiến trình cho cùng SKU. Link xem trước yêu cầu đăng nhập WP Admin.
