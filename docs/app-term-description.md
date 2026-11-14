# App Dịch vụ SEO thay mô tả danh mục sản phẩm (giữ định dạng)

Từ plugin **thanhduc-tools 1.8.5.4** (`includes/app-term-description.php`).

Bài cập nhật trong app Dịch vụ SEO có thể trỏ vào danh mục sản phẩm (vd https://thanhduc.vn/may-in-cu/): app thay
phần mô tả danh mục qua `POST /wp-json/wp/v2/product_cat/<id>`. WordPress luôn lọc mô tả danh mục bằng bộ lọc chặt
`wp_filter_kses`, nên mất tiêu đề phụ, danh sách, ảnh (14/11/2026: bài 7 lên /may-in-cu/ thành chữ trơn, mất ảnh).

Plugin đổi sang bộ lọc của bài viết `wp_filter_post_kses` **chỉ** trong đúng request REST sửa danh mục sản phẩm của
người có quyền quản lý danh mục, xong request thì trả lại bộ lọc chặt. Không mở thêm đường ghi nào, sửa danh mục trong
wp-admin không đổi gì.

Kiểm tra (không cần WordPress):

```
php tests/app-term-description.php
```

Sau khi cập nhật plugin: mở bài trong app, bấm Đăng lại lên web (hoặc Hoàn tác rồi duyệt lại) để ghi lại mô tả đủ
định dạng.

## Hiển thị (1.8.5.5)

Theme đổi tiêu đề phụ trong mô tả danh mục thành chữ IN HOA và bỏ dấu đầu dòng của danh sách, nên trang thật khác bản xem trước trong app. `assets/css/woocommerce-cleanup.css` (tải trên mọi trang WooCommerce) thêm kiểu cho `.tax-product_cat .term-description`: tiêu đề chữ thường, đậm; danh sách có dấu chấm và thụt lề; link đỏ gạch chân; ảnh căn giữa, bo góc — giống kiểu bài viết (`single-post-v1836.css`).

Từ 1.8.5.6 không còn nút "Xem thêm": mô tả danh mục luôn hiện đủ (anh Tuấn chọn 14/11/2026).
