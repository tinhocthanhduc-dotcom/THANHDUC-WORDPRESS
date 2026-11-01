# Sửa chất lượng bài viết — đợt 1

Năm bản đề xuất đã được chủ website duyệt trong chat, chưa ghi dữ liệu lên WordPress vì kiểm tra lại xác thực vẫn trả HTTP 401 / invalid_username. Xem `preview.html` để đọc toàn bộ nội dung, hoặc từng tệp trong `proposed/`. Các bài đang công khai giữ nguyên trạng thái và slug. Không liên quan đến PR đăng sản phẩm khay HP.

| ID | Bài | Thay đổi |
| --- | --- | --- |
| 3401 | Driver Epson | Bổ sung link hỗ trợ Epson thật, hướng dẫn chọn model/OS và in thử; bỏ danh sách “Tải về” không có link và cam kết OS chưa xác nhận |
| 10706 | Canon E015-0000 | Bổ sung ghi nhận tình trạng, bước kiểm tra ban đầu và liên hệ kỹ thuật; giữ video, không đoán linh kiện hỏng |
| 6999 | Hộp mực Brother L2701DW | Bổ sung nội dung tư vấn, giữ ảnh cũ; không tự xác nhận tương thích từ tên ảnh hoặc ghi giá/tồn kho |
| 10976 | Cài HPRT SP460BT | Bổ sung chuẩn bị, quy trình USB/khổ tem/in thử, giữ link video gốc; không bịa nguồn tải driver |
| 11773 | Máy in Wi-Fi văn phòng | Giữ nội dung hướng dẫn chính và ảnh; chuyển mục chính H3 thành H2, đưa ảnh ra khỏi heading, bỏ CTA mực không liên quan, sửa khẳng định tuyệt đối và thêm bảng chọn Wi-Fi/LAN |

Đã dùng hai số được chủ website xác nhận trong chat: **0888 304 668** và **0888 799 559**. Không chọn lại số chính hoặc thay các số trong bài khác khi chưa nằm trong phạm vi đợt này.

## Dữ liệu và kiểm tra

- `originals/*.json` là snapshot REST công khai lấy lại từ website trước khi soạn, gồm thời gian sửa nguồn; `*.html` giữ nội dung rendered tương ứng, chuẩn hóa khoảng trắng cuối dòng; bản rendered nguyên vẹn vẫn có trong JSON. Đây không phải bản sao cơ sở dữ liệu/editor raw và không bảo đảm phục hồi cấu trúc block/shortcode gốc.
- `manifest.json` có ID bài cũ, URL, thời điểm sửa, hash nội dung nguồn và SEO Yoast đề xuất. Không có secret. `approval: approved` và `live_write_performed: false` ghi đúng trạng thái: đã duyệt, chưa áp dụng.
- `validation.json` ghi kết quả kiểm tra cấu trúc và liên kết. Các bản có H2, ảnh nội dung có alt, cả hai hotline đúng, không có script hay CTA mực chen ngang. Video MP4 giữ từ bài Canon trả 200. Các link nội bộ/hỗ trợ đã kiểm tra trả 200. Truy cập YouTube bị proxy trả 403 nên chưa kiểm chứng video HPRT; không kết luận video hỏng. Chưa xem/nội suy nội dung video, chưa thử quy trình trên thiết bị thật.
- Không thêm ảnh giả, thông số dung lượng, cam kết hỗ trợ OS, giá hoặc chính sách kinh doanh. Alt chỉ mô tả ảnh cũ theo nội dung nguồn; cần xem ảnh cùng bản đề xuất khi duyệt.
- `audit-report.md` và `audit-302-posts.csv` giữ báo cáo sàng lọc; bản báo cáo đã làm rõ bài Brother không có chữ nhưng có ảnh. Các cờ trong CSV không phải kết luận toàn bộ bài cần viết lại.

## Khi áp dụng sau duyệt

1. Xác thực WordPress cần được khắc phục: lần kiểm tra hiện tại `/wp/v2/users/me?context=edit` vẫn trả HTTP 401. Không gửi password qua chat hoặc lưu vào repo. Không dùng API key WooCommerce để thay quyền sửa bài WordPress.
2. Lấy lại bài qua `context=edit` để lưu bản gốc editor raw và meta riêng bằng tài khoản có quyền; giữ riêng ở nơi lưu trữ được phép. So sánh ID, slug, thời gian sửa và hash rendered với manifest. Nếu nguồn đã thay đổi, so sánh lại trước khi cập nhật.
3. Chỉ áp dụng bài đã được duyệt; không tạo bài mới trùng URL, không đổi bài đang công khai sang nháp để sửa. Bản chưa duyệt được giữ trong repo hoặc quy trình revision được website hỗ trợ.
4. Ghi SEO theo cơ chế Yoast mà website cho phép. Không giả định `meta` WordPress mặc định cho phép ghi các khóa Yoast; cần xác minh schema/quyền và đọc lại sau lưu. Không tự cài plugin để mở quyền.
5. Lưu xong kiểm tra nội dung, tiêu đề, slug, trạng thái, canonical, meta description, heading, ảnh và liên kết trên trang thực tế. Giữ bản gốc raw để hoàn nguyên nếu có lỗi. Không tuyên bố SEO đã được ghi khi chưa đọc lại thành công.

## Phần còn chờ dữ liệu

- Chính sách bảo mật: cần xác nhận dữ liệu thu thập, bên xử lý, lưu trữ và kênh xử lý yêu cầu của khách. Chưa tạo cam kết thay doanh nghiệp.
- Chính sách đại lý: chưa được xác nhận có còn áp dụng hoặc điều kiện cụ thể. Chưa tự đặt chiết khấu/bảo hành.
- Link camera trong 7 bài: `camera-links.json` liệt kê nguồn. URL cũ dẫn tới tệp JPG; chưa xác định được trang đích thay thế phù hợp. Truy vấn danh mục WooCommerce với “camera” không trả danh mục; không tự trỏ sang một bài ngẫu nhiên hay thay cấu hình redirect.
- HP 206A/89A-X-Y: kiểm chứng từng mã/năng suất với hãng trước khi sửa số liệu; chưa đưa số thay thế không có nguồn vào đợt này.
