# Trang chiến dịch (landing page) — thanhduc-tools 1.8.6.0

Một **Trang** WordPress trở thành trang chiến dịch khi có **Mã chiến dịch** (dạng `C-2611-136X`, lấy ở app Dịch vụ SEO).

## Làm tay
1. wp-admin → Trang → Thêm mới. Đặt tên trang, đường dẫn (vd. `/nap-muc-tan-noi-binh-tan/`).
2. Hộp **Trang chiến dịch (landing page)** bên dưới: điền Mã chiến dịch, Mã giới thiệu (khách đọc khi gọi), tiêu đề, câu giới thiệu,
   lợi ích (mỗi dòng một ý), sản phẩm (SKU hoặc ID, cách nhau dấu phẩy), hỏi đáp (`Câu hỏi | Trả lời` mỗi dòng), ngày kết thúc.
3. Nội dung soạn thảo của trang hiện ở giữa trang (phần chi tiết), có thể để trống.
4. Lưu nháp → Xem trước → Đăng.

Để trống Mã chiến dịch thì trang trở lại trang thường.

## Trang hiện gì
Tiêu đề, câu giới thiệu, "Thợ có mặt trong ngày", lợi ích, thẻ sản phẩm (giá bán trên web nếu sản phẩm có giá, từ 1.8.6.5; nút sang trang sản phẩm để đặt hàng),
nội dung trang, hỏi đáp, và 4 nút: **Gọi**, **Zalo**, **Yêu cầu báo giá** (form báo giá có sẵn), **Đặt hàng**. Điện thoại có thanh nút dưới đáy.

## Chặn chữ không được lên web
Khi lưu, dòng nào hứa số phút/giờ (`30 phút`, `trong 2 giờ`, `24h`) hoặc
so sánh tuyệt đối (`rẻ nhất`, `tốt nhất`, `số 1`, `hàng đầu`, `duy nhất`) bị bỏ và wp-admin báo lại dòng nào.
Giá tiền được ghi từ 11/12/2026 (bỏ quy tắc giấu giá); app Dịch vụ SEO chỉ cho máy ghi giá bán thật.

## Đo chiến dịch
- Trang in `<meta name="tdt-campaign">`. Khách vào thẳng (không có utm) thì cookie `tdt_utm` ghi `web / landing` + mã chiến dịch;
  đến từ link theo dõi của cùng chiến dịch (Facebook, Zalo…) thì giữ nguồn đó.
- 4 sự kiện GA4 (`bam_goi`, `bam_zalo`, `gui_bao_gia`, `dat_hang_web`) có thêm tham số `ma_chien_dich` (trang chiến dịch, hoặc cookie
  nếu khách vào từ link theo dõi), `link_place` = `landing` / `landing_thanh_duoi`. Muốn xem theo mã trong GA4: Quản trị → Định nghĩa tùy chỉnh
  → tạo thứ nguyên sự kiện `ma_chien_dich` (không bắt buộc; báo cáo app vẫn tách theo đường dẫn trang).
- Báo giá gửi từ trang chiến dịch luôn ghi `_tdt_ma_chien_dich` của trang; sản phẩm ghi "Trang chiến dịch: <tên>".

## Google
Mặc định **noindex, follow** và không vào sitemap (Yoast + sitemap lõi). Tick "Cho Google lập chỉ mục trang này" để bật cho trang đó.

## App Dịch vụ SEO
Meta `_tdt_lp` (chuỗi JSON) đọc/ghi được qua REST `wp/v2/pages` với quyền sửa trang:
`{"ma","ref","tieu_de","mo_ta","loi_ich":[],"san_pham":[],"hoi_dap":[{"hoi","dap"}],"ket_thuc":"YYYY-MM-DD","index":false}`.
Ghi vào được làm sạch như ô nhập tay. Test: `php tests/campaign-landing.php`.
