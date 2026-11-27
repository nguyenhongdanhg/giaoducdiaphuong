# Quản trị học liệu

## Cập nhật

Trong cPanel chọn Update from Remote rồi Deploy HEAD Commit. Không nhập lại schema hoặc seed. Dữ liệu sách cũ được giữ nguyên; các loại khối đang dùng vẫn được hỗ trợ.

## Chỉnh sửa sách đã nhập

1. Mở **Sách & học liệu**, lọc theo lớp, trạng thái hoặc tên sách.
2. Chọn **Soạn bài** để mở mục lục bên trái. Tìm tên bài, bấm Sửa hoặc Thêm bài mới.
3. Nhập nội dung trong các khối. Có thể nhân bản, chèn bên dưới, kéo thả hoặc dùng nút lên/xuống. Đổi loại khối cần xác nhận vì thao tác này thay nội dung khối.
4. Chọn **Hàng media**: 1–4 cột, hai cột đều nhau hoặc tỉ lệ 2:1 / 1:2. Mỗi ô có thể là ảnh, video hoặc âm thanh, có chú thích và nguồn riêng. Ảnh mặc định giữ trọn nội dung; chỉ chọn lấp đầy khung khi phù hợp.
5. Chọn media có sẵn, dán URL, hoặc tải tệp trực tiếp từ hộp chọn media. Các tệp mới mặc định là phần bổ sung; mục quản lý media cho phép đánh dấu trích từ bản gốc.
6. Xem trước bố cục bản đang sửa, sau đó **Lưu bài** hoặc Ctrl/Cmd+S. Bản xem trước bố cục không thực thi mã HTML tự do; dùng “Mở bản đã lưu trên website” để xem trình đọc thực tế. Bản nháp chưa xuất bản chỉ mở được cho tài khoản biên tập đang đăng nhập.

**Sửa bài thuộc sách đang xuất bản sẽ cập nhật bản đọc ngay sau khi lưu.** Hệ thống không tự duyệt lại nội dung đó. Cần đối chiếu nguồn trước khi bấm Lưu.

## Bản nháp và lịch sử

- Bản nháp tạm được giữ trong sessionStorage của tab trình duyệt, không tự xuất bản. Đóng tab hoặc xóa dữ liệu trình duyệt có thể làm mất bản nháp. Không thay thế cho việc bấm Lưu bài.
- Mỗi lần sửa bài tạo bản chụp đầy đủ của phiên bản trước trong bảng `book_versions`. Lịch sử trong bài hiển thị 12 phiên bản gần nhất để khôi phục.
- Khôi phục cũng sao lưu bản hiện tại. Nếu bài được sửa ở cửa sổ khác, hệ thống từ chối ghi đè và yêu cầu tải lại, đối chiếu bản nháp.
- Quản trị viên mới được xóa bài. Trước khi xóa có bản chụp để lưu dấu; giao diện hiện chưa hỗ trợ phục hồi bài đã xóa hoặc các liên kết media/địa điểm bị xóa theo bài.

## Cài đặt

Quản trị viên mở **Cài đặt & công cụ** để chọn số cột media mặc định và giới hạn tệp tải lên 1–50 MB. Giới hạn PHP `upload_max_filesize` và `post_max_size` của hosting vẫn được áp dụng.

Cài đặt giao diện trang chủ đã thiết kế riêng không đồng nghĩa mọi trường trong mục Nội dung trang chủ sẽ thay thế các mục cố định trong mã trang chủ. Logo riêng trên trang chủ vẫn dùng cấu hình riêng hiện có; mục Bộ nhận diện hiện điều khiển logo dùng chung của các trang thư viện/trình đọc.

## Kiểm chứng nội dung

Không dùng trình soạn thảo để tự thay đổi kiến thức hoặc địa danh chưa xác minh. Ghi nguồn ảnh và số trang cụ thể. Giữ nhãn Cần kiểm tra nếu nội dung chưa được đối chiếu.

## Kiểm thử

Mã được kiểm tra bằng bộ phân tích cú pháp PHP 8.3 và kiểm thử DOM cho đọc lại khối cũ, hàng media hỗn hợp, nhóm đáp án độc lập, nhân bản, thứ tự ô, bản nháp và xem trước. Cần kiểm tra thao tác lưu, tải tệp và khôi phục trên PHP/MySQL thực tế của cPanel sau triển khai.
