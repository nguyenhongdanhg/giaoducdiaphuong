# Xây dựng nếp sống văn minh — bản tham khảo trên GDĐP

Đường dẫn `/nep-song-van-minh.php`. Chuyên mục có 35 tài liệu trong 5 nhóm: gìn giữ nét đẹp văn hóa; nhận diện và xóa bỏ hủ tục; tình huống và cách ứng xử; truyền thông đa phương tiện; học sinh cùng hành động.

Chú thích bắt buộc hiển thị trên danh mục, đầu/cuối bài và trong tệp nội dung độc lập:

> Nội dung tham khảo thêm, được biên tập dựa trên tài liệu tuyên truyền bài trừ hủ tục dành cho các cấp học của tỉnh Hà Giang (trước sáp nhập).

Đây là kho tham khảo, không gắn nhãn sách hợp nhất hay nội dung hiện hành đã nghiệm thu. Không đổi số liệu, địa danh hoặc dẫn chiếu pháp luật nguồn thành thông tin hiện tại. Phần nguồn nhắc rõ bối cảnh lịch sử; cần đối chiếu chính thức nếu muốn dùng như số liệu/quy định hiện hành. Giáo viên lựa chọn theo lứa tuổi; chưa tự động phân lớp cho toàn bộ 35 tài liệu.

## Biên tập và chuyển đổi

Giữ bản gốc trong `integrations/xoabohutuc/`; chuẩn hóa tiêu đề rõ lỗi (Lê/Lễ hội, phong tuc/phong tục, xoa/xóa…), bỏ style/font/khoảng cách trình bày của WordPress, chuẩn hóa khoảng trắng/chấm phẩy cơ học, sửa một số từ dính rõ ràng. Không viết lại nội dung thực chất khi chưa có đối chiếu. Bỏ chỉ dẫn thao tác WordPress và đoạn Lorem ipsum, các trang hệ thống/thương mại hoặc trang tổng hợp trùng chức năng không xuất vào chuyên mục. Nhật ký có trong `NEP_SONG_VAN_MINH_BIEN_TAP.json`.

Chuyển đủ shortcode nội dung được chọn: 18 trình phát audio, 15 video YouTube, 29 details mở rộng; gallery, ảnh, tiêu đề, nút liên kết và danh sách trang. Tài nguyên Google Forms, Slides và Quizizz mở tại dịch vụ nguồn; câu trả lời ở đó không được nhập vào bảng bài nộp MySQL của GDĐP. Nội dung được lọc HTML theo danh sách thẻ/thuộc tính cho phép; không thực thi shortcode/PHP/JavaScript nguồn.

Đường dẫn uploads của tên miền `xoabohutuc.com` được ánh xạ sang cùng tệp tại `noitruxinman.edu.vn/xoabohutuc/wp-content/uploads/`. Đã thử một ảnh và một MP3: trả HTTP 200; chưa kiểm chứng toàn bộ tài nguyên hay nội dung bản dịch/audio. Không gắn thêm âm thanh cho mục nguồn chưa có file.

## Liên kết và quản lý

- Trang chủ có liên kết chuyên mục.
- Hai bài lễ hội lớp 1/lớp 2 có khối “Khám phá thêm”; trang Lồng tồng dẫn ngược về hai bài.
- Nội dung có tại `public/tham-khao/nep-song-van-minh/`, metadata/nhóm/nguồn trong `catalog.json`. Dữ liệu không ghi đè sách nguồn hoặc MySQL.
- Trang nguồn và tên nguồn riêng trong bài giữ để đối chiếu; `original_title` lưu trong catalog.
- Chưa có giao diện quản trị biên tập riêng cho chuyên mục này; sửa qua mã/dữ liệu trong repo. Không trình bày là chức năng quản trị đã có.

## Kiểm tra và triển khai

Đã kiểm tra nội dung/nguồn đủ 35 tệp, các liên kết bài nội bộ, chuyển đổi media, không còn shortcode thô/thẻ thực thi, cú pháp PHP/JS và render danh mục/bài không cần truy vấn DB. Chưa kiểm tra trực tiếp giao diện trên trình duyệt/cPanel sau Deploy.

Pull main rồi Deploy HEAD Commit theo `.cpanel.yml` hiện có. Vào `/nep-song-van-minh.php`, kiểm tra năm nhóm, tìm kiếm, bài Lồng tồng, bài tình huống, audio/video, in/chia sẻ và chú thích nguồn. Dịch vụ ngoài có thể chặn nhúng hoặc thay đổi; dùng liên kết trang nguồn để đối chiếu, không coi mọi liên kết ngoài đã được bảo đảm hoạt động.

## Bố cục sidebar và đối chiếu địa danh — 28/11/2026

- Danh mục 5 nhóm chuyển sang sidebar trái cố định khi cuộn, có bài con và trạng thái đang đọc; điện thoại dùng nút mở/đóng. Bên phải là danh mục thẻ 2 cột, phân trang 10 bài, hoặc nội dung bài; bỏ các khối nhóm dàn trải.
- 23/35 tài liệu có ảnh đại diện lấy đúng ảnh đính kèm được gắn với bài trong WordPress hoặc ảnh đầu tiên trong chính nội dung. Không lấy ảnh của bài khác; 12 tài liệu không có ảnh phù hợp hiển thị biểu tượng nhóm. Nếu ảnh ngoài tải lỗi, thẻ trả về biểu tượng.
- Thêm 10 đối chiếu xã/thị trấn đổi tên xuất hiện trong các bài, chú thích in nghiêng ở ngữ cảnh địa lý đầu tiên; tên cơ quan lịch sử không sửa trong câu chính. Các mục không thể chú thích nội tuyến trong tên cơ quan được giải thích trong khối “Đối chiếu địa danh sau sắp xếp” ở cuối bài.
- Xã cùng tên còn tồn tại không thêm “nay là” thừa. Huyện cũ/thành phố cũ được ghi rõ là địa bàn lịch sử, không đồng nhất với xã/phường cùng tên. Tỉnh Hà Giang được đặt trong bối cảnh trước sáp nhập; không chuyển số liệu hay văn bản cũ thành số liệu của Tuyên Quang mới.
- Căn cứ: Điều 1 Nghị quyết 1684/NQ-UBTVQH15 và bảng đối chiếu của Cục Thống kê; kiểm tra ngày 28/11/2026. Nguồn pháp lý/ghi khoản được gắn trong từng bài và nhật ký `NEP_SONG_DIA_DANH.json`. Nghị quyết: https://xaydungchinhsach.chinhphu.vn/toan-van-nghi-quyet-so-1684-nq-ubtvqh15-sap-xep-cac-dvhc-cap-xa-cua-tinh-tuyen-quang-nam-2025-119250616211706973.htm ; bảng đối chiếu: https://danhmuchanhchinh.nso.gov.vn/Doi_Chieu_Moi.aspx .
- Bảo toàn 35 tài liệu, 18 audio, 15 video và 29 khối nội dung mở rộng. Kiểm tra dữ liệu, chuyển đổi, nguồn, an toàn HTML, JS và phân tích cú pháp PHP đã đạt; chưa thực thi PHP hoặc kiểm thử giao diện cPanel trong môi trường lần này.
