# Bản đồ vệ tinh và địa hình trong bài học

Ngày cập nhật: 28/11/2026.

## Phạm vi
- `/ban-do-tra-cuu.php`: giữ 92 địa điểm, bộ lọc theo lớp, bài và thể loại; chuyển nền sang Mapbox vệ tinh, địa hình 3D hoặc đường phố.
- `/ban-do-bai-hoc.php?lesson=...`: khung nhẹ cho từng bài, chỉ hiển thị điểm đã gắn bài. Tải theo thao tác người học. Thiết bị mặc định 2D, chủ động bật 3D.
- Bài lớp 12: các xã được tra phạm vi bằng geocoding Mapbox; không đánh dấu nơi chụp ảnh hay xảy ra thiên tai. Kết quả chưa xác nhận quan hệ hành chính, được ghi rõ trong giao diện.
- Bài có cấu trúc: có phần bản đồ khi tồn tại địa điểm đã liên kết. Không tạo điểm giả cho bài chưa có dữ liệu.
- Bản đồ đầy đủ gốc giữ các công cụ, dữ liệu, media; sửa khôi phục DEM/đường bao sau khi đổi nền. Ghi rõ đường bao gốc chưa xác minh hiện hành. Hiện attribution nhà cung cấp.

## Dữ liệu và cấu hình
`public/data/map-display.json` chứa public token Mapbox vốn đang dùng ở bản đồ gốc; không phải private key. Cần giới hạn token theo tên miền và kiểm soát hạn mức trên tài khoản Mapbox. Không tự đăng ký tài khoản hay gói dịch vụ mới.
`public/data/boundaries/manifest.json` hiện không có lớp nào vì chưa có geometry hành chính mới đã xác minh. Không trích polygon Google Maps, không vẽ suy diễn từ tên xã.
Để thêm lớp: đặt GeoJSON FeatureCollection Polygon/MultiPolygon trong cùng thư mục, thêm bản ghi `title`, `url` dạng `/data/boundaries/ten.geojson`, `source_url`, `checked_at` YYYY-MM-DD, `status: verified` sau khi kiểm tra. Giao diện cung cấp bật/tắt và nguồn. Chỉ lớp đã xác minh mới được tải. GeoJSON không được đính kèm raw sách, tài khoản hoặc dữ liệu riêng.

## Kiểm tra
- Node: bộ lọc 92 điểm, liên kết bài, tìm không dấu, không có WebGL.
- Node: phục hồi DEM và boundary sau đổi style, tỷ lệ độ cao 1, loại lớp chưa xác minh, giữ trạng thái ẩn/hiện.
- PHP: syntax và render 20 bài, mục lục và đích đối chiếu.
- Chưa kiểm chứng khả dụng tile/token hay hình ảnh 3D trên hosting; cần Pull/Deploy và thử trên máy tính, điện thoại có WebGL. Khi dịch vụ lỗi vẫn tra cứu danh sách được.
