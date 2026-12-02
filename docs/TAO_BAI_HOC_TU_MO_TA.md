# Tạo bài học từ mô tả

Giáo viên mở Không gian học tập và chọn **Tạo bài học từ mô tả**. Mục **Biên soạn theo chủ đề** của Trợ lý AI dẫn đến cùng trang. Tài khoản giáo viên do quản trị cấp trong hệ thống học tập PHP.

1. Chọn lớp rồi nhập chủ đề, địa bàn, thời lượng, mục tiêu và hoạt động phù hợp. Có thể bật tìm nguồn chính thức trên web.
2. Mở tư liệu để đối chiếu. Các mục cần thêm căn cứ được đánh dấu. Giáo viên có thể sửa nội dung, câu hỏi, đáp án, bảng và tiêu chí đánh giá.
3. Lưu thay đổi và xem trước theo bố cục bài học số. Bản nháp lưu riêng theo tài khoản giáo viên và giữ số phiên bản để tránh ghi đè khi mở nhiều tab.
4. Chọn bản học sinh hoặc giáo viên và tải Word, PDF hoặc PowerPoint. Cả ba lấy nội dung từ bản đã lưu. Đáp án và giải thích chỉ có ở bản giáo viên. PowerPoint giữ phần giải thích trong ghi chú người trình bày.

Bản nháp và URL xem trước là riêng tư. Tính năng này phục vụ biên soạn và xuất tệp. Thư viện công khai tiếp tục dùng quy trình phát hành riêng của hệ thống.

## Chuẩn bị trên cPanel

- Dùng PHP 8.1 trở lên, bản 64 bit. Hệ thống học tập cần PDO MySQL. Trợ lý AI cần cURL và OpenSSL. Cài và kiểm tra các extension mà Composer yêu cầu, gồm `dom`, `fileinfo`, `gd`, `iconv`, `mbstring`, `simplexml`, `xml`, `xmlreader`, `xmlwriter`, `zip` và `zlib`. Dùng cùng phiên bản PHP cho Composer và website.
- Trong cPanel, chọn **Git Version Control → Manage → Update from Remote → Deploy HEAD Commit**. Trước khi chép mã, triển khai tự chạy `deploy/install-teacher-export-deps.sh` để cài thư viện theo `composer.lock` và kiểm tra PHP. Lỗi Composer hoặc thiếu extension sẽ hiện trong nhật ký triển khai. PHP trên web cần quyền ghi thư mục tạm.
- Nếu cPanel dùng PHP khác trong Terminal, chọn đúng CLI của website khi chạy thủ công. Ví dụ dưới đây dùng EasyApache PHP 8.3 và chạy từ thư mục repo đã cập nhật.

  ```sh
  GDDP_DEPLOY_PHP=/opt/cpanel/ea-php83/root/usr/bin/php SKIP_PULL=1 bash deploy/update-web.sh
  ```

  Nếu Composer ở đường dẫn riêng, đặt thêm `GDDP_DEPLOY_COMPOSER` trỏ đến tệp Composer. Có thể kiểm tra PHP và thư viện riêng bằng `bash deploy/install-teacher-export-deps.sh` trước khi cập nhật web.
- Dùng kết nối OpenAI hiện có trong Trợ lý AI. Model phải hỗ trợ JSON Schema của Responses API. Nếu bật tìm web, model phải hỗ trợ công cụ `web_search`. Tìm web và soạn bài là hai lần gọi và dùng chung giới hạn ngày. Máy chủ cần đủ thời gian chạy cho hai lần gọi mạng liên tiếp.
- Bảng `teacher_lesson_drafts` được tạo khi giáo viên mở tính năng lần đầu. Tài khoản DB cần quyền tạo bảng trong lần khởi tạo. Giữ quyền truy cập bảng như các bảng học tập.

Nguồn thư viện gồm bài số đang bật và trang sách hợp nhất đã duyệt có thể đối chiếu. Chế độ web chỉ nhận trích dẫn HTTPS do công cụ tra cứu trả về từ miền `gov.vn` và `vbpl.vn`. Giáo viên cần đọc lại nội dung và các nguồn trước khi sử dụng.

Ảnh được nhúng khi quản trị đã đăng ký quyền tái sử dụng trong `config/config.local.php`. Có thể để nguyên nếu kho chưa có xác nhận về quyền nhúng. Mỗi mục trong hằng `GDDP_TEACHER_DRAFT_MEDIA` là một mảng có các khóa `grade`, `title`, `description`, `url`, `page`, `path`, `caption`, `credit`, `rights`. `url` là trang đối chiếu, `path` là đường dẫn ảnh PNG/JPEG trong `/assets/` hoặc `/hoclieu/`. `rights` ghi rõ căn cứ cho phép dùng ảnh trong bài xem trước và tệp tải xuống.

## Kiểm thử

`php tests/teacher_drafts_test.php` kiểm tra cấu trúc, liên kết, đáp án và các tệp xuất khi đã cài Composer. Kiểm tra trên hosting bằng hai tài khoản giáo viên khác nhau. Dùng đề tài du lịch cộng đồng ở Nặm Đăm, sửa một câu hỏi, lưu, mở lại, rồi xuất cả ba định dạng để đối chiếu phiên bản và phạm vi đáp án.
