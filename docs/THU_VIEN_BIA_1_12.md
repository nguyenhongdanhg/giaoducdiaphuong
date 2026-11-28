# Nhận diện chung, thư viện và bìa lớp 1–12

## Thay đổi hiển thị

- Tên chung: **Nội dung tổng hợp giáo dục địa phương lớp N** cho bản ghi `source_type=hop_nhat`, lớp 1–12. Tên hiển thị chuẩn hóa tại thư viện, trang chủ, trình đọc, danh mục ảnh và danh mục bài học theo lớp.
- Không đổi tên sách gốc; không ghi đè cơ sở dữ liệu, ID sách, trang, bài nộp hoặc phân quyền. Giá trị tên lưu trong trang quản trị/DB cũ chưa được migration; các trang công khai sử dụng hàm trình bày chung `gddp_present_book`.
- Thư viện chuyển sang sidebar lớp, thẻ bìa gọn, tìm kiếm tên mới, tách nội dung tổng hợp / sách gốc đối chiếu / bài học số / học liệu video. Lớp chưa có tài liệu xuất bản hoặc bài học hợp lệ được ghi rõ chưa sẵn sàng, không tạo nội dung giả.
- Các trang con dùng `inc/site_ui.php` và `assets/css/site-ui.css`: cùng ảnh logo, overlay lá cờ đang dùng tại trang chủ, tiêu đề và tên miền; menu dùng chung, tránh cắt nội dung xổ xuống. Giữ các nút đặc thù như bảng bài liên quan trên bản đồ, chia sẻ bài, soạn bài xem trước, mượn nguồn và bộ lọc ảnh.
- Các trang được cập nhật: thư viện; trình đọc; danh mục bài học; bài học cấu trúc và bài mẫu lớp 12; sách scan và HTML gốc; bộ sưu tập ảnh; bản đồ đầy đủ / tra cứu; nếp sống văn minh; không gian học tập. Không thay giao diện quản trị hoặc backend bài nộp trong đợt này.

## Bộ bìa

Có 12 bìa SVG tự chứa ảnh và chữ, kích thước thiết kế 900×1200. Dòng nhỏ “NỘI DUNG TỔNG HỢP”; dòng chính “GIÁO DỤC ĐỊA PHƯƠNG”, nhãn lớp lớn, “TUYÊN QUANG” và tên miền. Mỗi lớp có bảng màu và tổ hợp ảnh riêng, gồm ảnh từ hai bộ tài liệu Hà Giang cũ/Tuyên Quang cũ.

Dùng ảnh crop đã có trong học liệu, không tạo lại hình địa danh hoặc trang phục bằng AI, không lấy ảnh stock chưa khớp nhãn địa điểm. Đây là thiết kế bìa của dự án, không phải bìa sách gốc hay bìa tài liệu chính thức của cơ quan xuất bản. Danh mục ảnh/caption/mã sách/trang PDF có tại `assets/img/compilation-covers/sources.json`. Chạy lại thiết kế bằng `python tools/editorial/build_compilation_covers.py` tại repo (cần giữ các ảnh học liệu tham chiếu).

## Kiểm tra

- Đã render và xem tổng quan đủ 12 bìa; kiểm tra mỗi bìa có đúng lớp và 3 ảnh nhúng, không phụ thuộc URL ảnh ngoài khi mở bìa.
- Đã chạy native PHP lint cho các trang và helper thay đổi.
- `tests/site_ui_test.php`: 12 tiêu đề/bìa, không đổi ID, không đổi metadata sách gốc, đúng logo/cờ và điều hướng chung.
- `tests/library_render_test.py`: render thư viện bằng fixture, kiểm tra 12 bìa, chọn lớp, tìm tên, link đúng ID và trạng thái lớp chưa có nội dung. Không giả định database production đã được kiểm thử.
- Chưa truy cập được MySQL/cPanel để xác nhận dữ liệu thực hoặc triển khai. Sau Pull + Deploy cần thử thư viện lớp 1, lớp 12, trình đọc sách gốc, ảnh bìa, menu trên điện thoại và các nút đặc thù.

## Nhãn tham khảo, danh sách bài và thumbnail sách gốc

- Sau cụm “Nội dung tổng hợp” thêm đúng `(Tham khảo)` trong tên hiển thị, tiêu đề, các nhãn trang chủ/thư viện/trình đọc/danh mục bài và cả 12 bìa. Bìa cập nhật URL version để trình duyệt không giữ mẫu cũ.
- Khi chọn lớp, bìa và thông tin nằm bên trái; danh sách bài hiện ngay bên phải. Bài đã biên tập lấy theo registry/nhóm chủ đề hợp lệ. Lớp chỉ có tài liệu tổng hợp trong DB dùng mục lục trang cũ, giữ nhãn đang đối chiếu và link qua trình đọc hiện có; không vượt qua cổng kiểm tra nội dung.
- Sách gốc dùng ảnh scan đầu tiên thực có trong repo (24 bộ), có lớp dùng `p-01.jpg`, có lớp dùng `p-001.jpg`. Bảng URL chính xác ở `inc/source_covers.json`.
- Danh mục sách HTML nguồn có thẻ thumbnail, giữ nguyên tên nguồn và ID sách. Ảnh xác định từ tên/source_ref Hà Giang hoặc Tuyên Quang; trường hợp không xác định được dùng cover riêng nếu có, không tự gán bìa sai tỉnh.
- Đã kiểm tra render danh sách bài số lớp 1/2, mục lục DB cũ, cờ kiểm tra, thumbnail 2 nguồn, nhãn trên 12 bìa, bộ lọc và ID. Chưa kiểm thử cPanel thực sau Deploy.
