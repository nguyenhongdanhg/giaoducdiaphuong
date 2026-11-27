# Bản đồ số — nguồn chuẩn bị tích hợp

Nguồn: `chat.zip` do chủ dự án cung cấp ngày 27/11/2026. Trang hiện có: https://noitruxinman.edu.vn/bandoso/ . Đây là bản tiếp nhận mã để rà soát, chưa tích hợp vào bài học và chưa triển khai lên web.

## Phạm vi

- `source/index.html`: mã bản đồ; `source/chat/index.html`: giao diện hỏi đáp.
- Chỉ thay cấu hình nhúng trực tiếp bằng cấu hình trình duyệt riêng; chưa thay đổi nghiệp vụ bản đồ.
- `source/config.example.js`: mẫu cấu hình, cần sao chép thành `config.local.js` khi thử nghiệm riêng. Không đặt khóa API bí mật vào JavaScript.
- `source/counter.php`: giữ nguyên để đối chiếu; chưa đạt yêu cầu vận hành đồng thời.
- `archive-manifest.json`: tên, kích thước và SHA-256 của 16 tệp trong ZIP, gồm 9 MP3. Audio giữ trên hosting; chưa nghe, kiểm chứng nội dung hoặc nhập vào GitHub. Một tên có khoảng trắng đầu: `data/ thacbanba.MP3`; phải xử lý ánh xạ khi tích hợp.

Thư mục gốc `integrations/` không nằm trong các đường dẫn được `.cpanel.yml` hiện tại sao chép lên web. Không chép thư mục này vào webroot để chạy ngay.

## Dữ liệu chưa có trong ZIP

Địa điểm, trò chơi/tài liệu và tra cứu lấy từ ba URL CSV Google Sheets ghi trong mã. Ranh giới lấy từ hai nguồn GeoJSON bên ngoài. Chưa chụp dữ liệu, kiểm chứng địa danh, đáp án, tọa độ hoặc phiên bản ranh giới. Không coi giao diện có tính năng là đã có dữ liệu hợp lệ cho bài học.

Backend Apps Script và cấu hình bên dịch vụ AI không có trong ZIP. Chưa xác nhận cơ chế truy xuất nguồn, quyền riêng tư hoặc chất lượng câu trả lời.

## Các điểm cần sửa trước tích hợp

1. Kiểm soát dữ liệu Google Sheets trước khi đưa vào HTML/iframe; giới hạn URL media và escape nội dung, tránh chèn HTML từ dữ liệu ngoài.
2. Kiểm chứng địa danh hiện hành, ranh giới và nguồn; liên kết với chủ đề/lớp. Dữ liệu mở rộng phải có nguồn và trạng thái duyệt, tách nội dung sách chính.
3. Rà soát thư viện Mapbox và plugin/CDN, khả năng truy cập, zoom trên điện thoại, hiệu năng và giấy phép.
4. Bộ đếm hiện đọc/ghi không khóa và dùng đường dẫn tương đối: cần thay cơ chế trước vận hành.
5. Cấu hình Mapbox cần giới hạn tên miền; AI cần dịch vụ được quản trị, nguồn được duyệt và chính sách lưu dữ liệu.
6. Đối chiếu audio với địa điểm và nội dung, đường dẫn ảnh/video và quyền sử dụng trước xuất bản.

## Tệp không đưa vào mã vận hành

`.htaccess` gốc có chỉ thị Rewrite dính cùng dòng và handler PHP 5.6; không phù hợp để chép vào hệ thống PHP 8.3. Không nhập `.htaccess`, `counter.txt` (trạng thái bộ đếm), hai trang hướng dẫn Maccy không liên quan hoặc MP3. Bản ZIP gốc giữ nguyên để đối chiếu.

## Hướng tích hợp

Đầu tiên lập danh mục địa điểm/media từ Sheets vào vùng chờ duyệt của GDĐP; chưa ghi đè bài học. Chọn một bài thí điểm, gắn bản đồ và học liệu mở rộng đã duyệt. Sau đó mới bổ sung quản trị và đồng bộ có so sánh thay đổi. Chưa sửa MySQL, bài học hoặc cấu hình Deploy trong đợt tiếp nhận này.
