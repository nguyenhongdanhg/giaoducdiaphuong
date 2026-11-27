# Tiện ích bản đồ tra cứu GDĐP

Đường dẫn `/ban-do.php`. Dùng chung nhận diện học liệu số, liên kết từ trang chủ, danh mục bài học và trình đọc bài cấu trúc. Không nhúng toàn trang cũ, không dùng widget AI ngoài, không cần Mapbox token.

## Dữ liệu và giới hạn

Danh mục tĩnh ngày 27/11/2026 lấy từ CSV địa điểm công khai đã cấu hình trong bản đồ người dùng cung cấp. Trong 94 dòng, 92 có tọa độ đúng định dạng và phạm vi số học. Đã chuẩn hóa dấu thập phân và khoảng trắng trong tọa độ. Hai dòng **Chùa Quan âm**, **Thạch Bích Động** có vĩ độ ghi hậu tố Đ thay vì B: loại khỏi danh mục, không tự suy đoán sửa.

Chỉ lấy tên, loại và tọa độ; không nhập mô tả có địa danh cũ, HTML, iframe, đáp án, audio/video hoặc thông tin hành chính chưa xác minh. Tên và phân loại giữ từ kho nguồn, chỉ bỏ khoảng trắng đầu/cuối, chưa tuyên bố tên cơ sở là tên hiện hành chính thức. Không hiển thị ranh giới hành chính cũ. Các tọa độ là tham khảo chưa kiểm chứng, kể cả khi định dạng hợp lệ. Cần kiểm chứng nguồn chính thức từng điểm trước khi nâng trạng thái duyệt.

Sáu điểm có liên kết được khai báo tới bài có nhắc địa điểm trong bản kiểm thử: Thác Bản Ba, Cột Cờ Lũng Cú, Đình Hồng Thái, Ruộng bậc thang Hoàng Su Phì, Cao nguyên đá Đồng Văn, Phố cổ Đồng Văn. Quan hệ là liên quan nội dung; không chứng nhận tọa độ hoặc tình trạng nghiệm thu bài.

## Cách quản lý

Tệp `public/data/map-places.json` chứa mỗi điểm: `id` ổn định, `name`, `category`, `lat`, `lng`, `lessons` (danh sách khóa bài học), `review_status`. Thêm/xóa khóa trong `lessons` để quản lý liên kết; chỉ khóa bài đang bật và hợp lệ trong registry mới hiện ra. Chưa có màn hình quản trị chỉnh dữ liệu. Không tự đồng bộ Sheets mỗi lần học sinh truy cập; phải kiểm tra thay đổi rồi commit danh mục mới.

Danh mục hiển thị được khi nền bản đồ không tải được. Leaflet 1.9.4 qua unpkg và nền OpenStreetMap cần Internet. Nền bản đồ dùng để định hướng tham khảo, không đại diện ranh giới hành chính chính thức. Khi mở bản đồ, trình duyệt kết nối CDN và máy chủ bản đồ; không gửi câu trả lời/bài nộp. Lọc/tìm kiếm chạy trên thiết bị. Không thay đổi MySQL hoặc sách nguồn.

## Triển khai cPanel

Sau khi pull main, Deploy HEAD Commit để `.cpanel.yml` chép `public/`, `assets/`, `inc/` như hiện tại. Mở `/ban-do.php`, kiểm tra bộ lọc tên có/không dấu, lớp, loại, checkbox bài liên quan, chọn điểm, mở bài, chia sẻ liên kết, điện thoại và trường hợp mạng chặn CDN. Chưa kiểm thử trình duyệt/cPanel thực tế trong đợt thay đổi này.

## Sửa giao diện và nền bản đồ — 28/11/2026

- Thu nhỏ header, tiêu đề, lề và bộ lọc; đưa lưu ý nguồn vào mục mở rộng. Danh sách gọn, chiều cao bản đồ theo màn hình; điện thoại ưu tiên bản đồ trước danh sách.
- Phát hiện trên trang đang chạy: SVG lớp điểm rộng 1152 nhưng CSS chung ép thành 24px. Chuyển điểm sang Canvas (`preferCanvas`) và cô lập CSS bản đồ khỏi kiểu icon bài học.
- Nền OSM tiêu chuẩn và nền HOT của OSM France, ghi nguồn luôn hiện. Sau 4 lỗi ảnh liên tiếp đầu phiên và chưa có ảnh thành công, chuyển một lần sang nền dự phòng; không lặp vô hạn. Có chọn nền và thử tải lại; sự kiện cũ không ghi đè trạng thái nền mới.
- Đặt Referrer-Policy cho trang và ảnh bản đồ, giữ HTTP Referer phù hợp hướng dẫn OSM. Không proxy hoặc tải hàng loạt ảnh nền. OSM France dùng cho trang giáo dục công khai phi lợi nhuận, lưu lượng vừa phải: https://www.openstreetmap.fr/usage/ ; OSM: https://operations.osmfoundation.org/policies/tiles/ . Nếu mở rộng lưu lượng phải cấu hình nhà cung cấp phù hợp.
- Tại thời điểm kiểm tra, nền OSM tải thành công trên trình duyệt kiểm thử, chưa tái hiện lỗi mạng của người dùng. Các kiểm tra mô phỏng đã bao gồm Canvas, chuyển nền, tải lại, hồi phục và bỏ qua sự kiện cũ. Cần Deploy để xác nhận thay đổi trên hosting; không sửa dữ liệu địa điểm/bài học trong đợt này.
