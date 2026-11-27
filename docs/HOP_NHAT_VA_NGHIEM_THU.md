# Ma trận đối chiếu và hợp nhất lớp 1–12

Đã kiểm kê 24 tài liệu, 190 chủ đề nguồn, 133 nhóm bài dự kiến. Đây là hồ sơ cấu trúc và bộ nháp đối chiếu, chưa phải xác nhận toàn bộ 24 sách đã biên tập xong.

| Lớp | HG | TQ | Nhóm dự kiến |
|---|---:|---:|---:|
| 1 | 8 | 7 | 8 |
| 2 | 8 | 7 | 10 |
| 3 | 8 | 7 | 8 |
| 4 | 8 | 6 | 10 |
| 5 | 8 | 6 | 10 |
| 6 | 9 | 10 | 14 |
| 7 | 10 | 9 | 14 |
| 8 | 10 | 10 | 17 |
| 9 | 8 | 9 | 14 |
| 10 | 7 | 8 | 9 |
| 11 | 7 | 6 | 9 |
| 12 | 8 | 6 | 10 |

## Đưa lên cPanel

1. Update from Remote → Deploy HEAD Commit. Không nhập lại SQL cũ.
2. Mở `/admin/reconciliation.php`: xem toàn bộ ma trận theo lớp và tra địa danh.
3. Chọn “Tạo bộ nháp từ ma trận 24 sách”: tạo 12 sách nháp mới, 133 bài chứa các trang nguồn liên quan. Không ghi đè sách đang chạy. Thao tác cùng phiên bản không tạo trùng.
4. Biên tập từng bài thành nội dung hợp nhất; giữ phần riêng, cập nhật địa danh/số liệu có căn cứ, chú thích phần không đồng nhất. Bản scan giữ để đối chiếu, không tự tính là bài đã hoàn chỉnh.
5. Gán mỗi chủ đề nguồn vào bài; ghi rõ vị trí và cách xử lý. Quản trị/kiểm duyệt xác nhận đủ bốn mục: câu chữ; hình/bảng; mục tiêu/hoạt động; địa danh/số liệu/thời điểm.
6. Bỏ nhãn đang biên tập và cờ cần kiểm tra sau khi đã xử lý thật sự. Chỉ khi đủ hồ sơ, duyệt/xuất bản mới được chấp nhận. Sửa câu chữ sau nghiệm thu làm hồ sơ hết hiệu lực cho bản mới.

## Cập nhật và khôi phục cụ thể

- Bổ sung cách khôi phục phần hoa văn TQ8 đang thiếu bằng trang nguồn PDF 17–24, đặt đúng trước phần phong tục Hà Giang. Áp dụng qua `/admin/text-review.php`; vẫn giữ trạng thái đối chiếu để tiếp tục biên tập, không coi scan là văn bản hợp nhất đã nghiệm thu.
- Cách ly phần hiển thị của bài lớp 9 có tên Đoàn kết nhưng chứa đồng thời TQ6/HG6 và lịch sử nguyên thuỷ; giữ dữ liệu gốc trong database để phục hồi/đối chiếu. Các chủ đề đúng nằm trong bộ nháp lớp 9.
- Giữ trường nguồn ảnh khi mở và lưu bài trong bộ soạn thảo.
- Ảnh nguyên trang được hiển thị toàn chiều rộng để đọc, ảnh minh hoạ thông thường vẫn theo bố cục hàng.

## Căn cứ hành chính

- [Nghị quyết 202/2025/QH15](https://vanban.chinhphu.vn/?classid=1&docid=213930&orggroupid=1&pageid=27160).
- [Nghị quyết 1684/NQ-UBTVQH15](https://vanban.chinhphu.vn/?classid=2&docid=214004&pageid=27160).
- Dữ liệu tra cứu ghi 111 khoản sắp xếp và 13 xã không sắp xếp theo mốc văn bản 2025; 10 khoản có chia một phần phải xác minh vị trí. Đây là tra cứu có nguồn, không phải phép thay thế tên hàng loạt và không khẳng định không có văn bản điều chỉnh phát sinh sau đó.

## Giới hạn và việc còn phải làm

190 chủ đề đã được kiểm kê theo mục lục; chưa được xác nhận toàn văn đủ/đúng qua tất cả trang. Phạm vi PDF theo điểm bắt đầu mục lục và độ lệch bìa; cuối chủ đề, phụ lục, trang dùng chung cần kiểm tra khi nghiệm thu. Riêng HG1 mục lục ghi số trang không khớp thực tế: dùng vị trí PDF đã kiểm tra, có trang kép dùng chung hai chủ đề.

Những bản scan giữ chữ, hình và bố cục nguồn, bao gồm tên hành chính cũ. Chúng luôn được đánh nhãn nguồn trước sắp xếp; phần diễn đạt hiện tại phải được biên tập riêng. Không thay địa danh lịch sử, tên tác phẩm hay số liệu quá khứ thành dữ kiện hiện tại. Chưa tự sửa/điền số liệu kinh tế, dân số, diện tích, số dân tộc hoặc tên xã chưa xác minh.

Không có quyền truy cập database cPanel trong phiên này, nên tạo bộ nháp và áp dụng bản sửa dữ liệu được thực hiện bằng các nút quản trị sau deploy.

## Kiểm tra đã thực hiện

- Cú pháp PHP 8.3 cho các tệp thay đổi.
- Ma trận: mỗi chủ đề xuất hiện đúng một nhóm cùng lớp; phạm vi không vượt PDF; không có khoảng trống giữa các chủ đề nguồn.
- Nghiệm thu: chặn thiếu chủ đề, thiếu kiểm tra hình, gán sai lớp, thiếu giải thích, bản đã thay đổi và bản scan chưa biên tập.
- Trình soạn thảo: giữ nguồn ảnh sau vòng mở/lưu, không ảnh hưởng thư viện ảnh, câu hỏi, hàng media và bản nháp.
- Quy tắc sửa TQ6/TQ8 chạy lại không nhân đôi; giữ thứ tự ảnh và nội dung khối khác.
- Tra hành chính: đủ khoản 1–111, 13 xã không sắp xếp; không tự thay tên tại khu vực bị chia một phần.

Chưa chạy thử trực tiếp với MySQL/cPanel của chủ dự án; không tuyên bố bộ nháp đã được tạo trong database hosting.

Thông tin nguồn trong bản cập nhật chỉ giữ mã sách, số trang và đường dẫn ảnh đã có trong hệ thống; không đưa liên kết tải hoặc siêu dữ liệu tệp Drive vào hồ sơ mới.
