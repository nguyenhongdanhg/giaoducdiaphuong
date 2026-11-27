# Tiếp nhận mã nguồn Xóa bỏ hủ tục

Nguồn do chủ dự án cung cấp: thư mục Google Drive `1-YkRfjwlzuCpl-mOhZzaIzcI_UTj1MeF`, gồm `xoabohutuc.zip` (265.099.091 byte) và `capnachi_xoabohutuc.xml` (12.119.854 byte). Ngày tiếp nhận: 28/11/2026. Trang hiện có: https://noitruxinman.edu.vn/xoabohutuc/ . Bản gốc không thay đổi.

## Đã tiếp nhận

- `published-content.json`: 38 trang và 8 bài viết đã xuất bản, giữ ID, quan hệ cha/con, tiêu đề và toàn bộ nội dung HTML/shortcode. Chưa biên tập lại và **không render trực tiếp** tệp này ra website. Không có bản nháp/revision, tác giả, bình luận hoặc thông tin tài khoản.
- `navigation.json`: 32 mục menu để giữ cấu trúc chức năng khi tích hợp.
- `attachments.json`: 180 bản ghi đính kèm, liên kết và quan hệ với trang/bài.
- `media-manifest.tsv`: danh mục 742 tệp trong uploads, gồm cả ảnh phát sinh, 20 MP3 và tệp phụ; ghi kích thước/hash để đối chiếu. Các tệp nhị phân vẫn ở kho nguồn/hosting, chưa đưa lên GitHub. Không đánh đồng 742 tệp với 742 học liệu độc lập.
- `theme-edu/`: hai tệp mã giao diện con thực tế. `functions.php` gần như trống; chức năng chủ yếu nằm trong WordPress, Flatsome/plugin và shortcode trong cơ sở dữ liệu. Thư mục này không phải một ứng dụng độc lập chạy được.
- `intake-summary.json`: thống kê và dấu kiểm tra tệp ZIP.

XML là **phpMyAdmin database export**, không phải WordPress WXR. Có 38 byte NUL khiến trình đọc XML chuẩn báo lỗi: chỉ bỏ NUL trong bộ nhớ để phân tích; không sửa bản gốc. Không chạy SQL, PHP từ ZIP hoặc khởi động bản WordPress cũ khi kiểm kê.

## Đã loại khỏi bản nhập GitHub

Không đưa nguyên ZIP/XML, `wp-config.php`, salts/mật khẩu, wp_users/wp_usermeta, sessions, cấu hình wp_options, bình luận, log, revision và bản nháp vào repo. Không sao chép 13.098 tệp mã lõi/thư viện/vendor hoặc theme Flatsome vào hệ thống PHP hiện có. Việc giữ bản sao nguồn trên Drive không đồng nghĩa cho phép công khai dữ liệu tài khoản. Không khôi phục database cũ đè lên database GDĐP.

## Nội dung và các chức năng phải giữ khi tích hợp

Danh mục có các nhóm: hôn nhân; đời sống tâm linh; đời sống thường ngày; biến tướng lễ hội/trang phục; lễ hội và nét đẹp văn hóa; tình huống; hình ảnh; audio; video; khảo sát/trắc nghiệm; PowerPoint; văn bản; hoạt động tuyên truyền. Các trang đăng ký/liên hệ/thương mại mặc định vẫn có trong kho nội dung để đối chiếu, không tự đưa ra giao diện GDĐP. Cần chọn rõ chức năng sử dụng trước khi xuất bản.

Giữ bản nguồn và menu để tránh lặp lại việc rút gọn mất tính năng. Một số nội dung dùng shortcode của Flatsome/Contact Form hoặc embed bên ngoài: phải viết bộ hiển thị tương ứng, xử lý URL media, HTML/iframe an toàn và kiểm thử rồi mới thay giao diện. Không thể chép HTML/shortcode vào PHP thuần và coi là đã di chuyển đầy đủ website.

## Các bước tích hợp tiếp theo

1. Giữ site gốc làm nguồn tham khảo; lập danh mục đầy đủ và kiểm tra URL cũ `xoabohutuc.com`, audio, video, form và trò chơi.
2. Giữ phân biệt nét đẹp văn hóa với hủ tục/biến tướng; rà độ tuổi, địa danh và thời điểm. Văn bản pháp luật, nhận định sức khỏe/số liệu cần nguồn chính thức hiện hành; không coi các trang cũ là nội dung đã được thẩm định cho bài học.
3. Tạo nhóm **Học liệu tham khảo mở rộng**, có nguồn, trạng thái duyệt và ánh xạ bài/lớp. Không tự trộn toàn văn vào sách hợp nhất hoặc đáp án chấm điểm.
4. Làm thử một bài có nội dung tương ứng; giữ ảnh/audio/video/tình huống và liên kết nguồn. Chỉ xuất bản phần đã kiểm tra. Phần cần sửa nội dung phải lưu đối chiếu trước/sau.
5. Lập quản trị tài nguyên, gắn bài và phân quyền duyệt; đồng bộ dữ liệu đã duyệt vào MySQL bằng migration riêng có sao lưu.

**Trạng thái hiện tại:** tiếp nhận và chuẩn bị tích hợp, chưa tạo trang công khai, chưa thay website gốc, chưa nhập MySQL, chưa kiểm chứng nội dung/audio hoặc tất cả liên kết media. Thư mục gốc `integrations/` không nằm trong các đường dẫn `.cpanel.yml` hiện chép lên hosting.
