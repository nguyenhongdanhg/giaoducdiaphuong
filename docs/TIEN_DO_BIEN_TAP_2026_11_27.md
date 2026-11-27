# Tiến độ biên tập ngày 27/11/2026

## Đã có bản để kiểm thử
- Lớp 12: Ứng phó với biến đổi khí hậu (bản mẫu trước).
- Lớp 1: Nghề đan lát quê em. 16 hoạt động có số trong hai nguồn được giữ/ghép và có ma trận đến đúng khối; 30 crop sử dụng trong bài; 6 câu tự luyện thuộc 5 dạng: nhiều phương án, sắp xếp, nhận diện ảnh, đúng/sai, ghép. Câu hỏi mở không tự chấm.
- Lớp 1: Sắc màu nghệ thuật quê em. Giữ đủ 16 hoạt động nguồn, ánh xạ 20 dòng khi tách các câu hỏi con; 24 crop, 8 câu luyện tập. Không bổ sung tệp biểu diễn âm thanh/video chưa có nguồn.
- Lớp 1: Cùng tham quan cảnh đẹp quê em. Giữ 13 dòng đối chiếu hoạt động/ý nhỏ của hai nguồn, 15 crop, 4 câu tự luyện. Giữ lựa chọn vẽ và yêu cầu viết; không tự chấm lựa chọn đồ dùng vì phụ thuộc chuyến đi.
- Không có hoạt động số 3 trong các trang nguồn HG1 của chủ đề đan lát (sách đánh số 1, 2 rồi 4). Không tạo thêm câu để lấp số.
- Phạm vi huyện Chiêm Hoá/Lâm Bình ở TQ1 là tư liệu theo thời điểm biên soạn, được giữ riêng, không tự đồng nhất với xã cùng tên hiện tại.

## Chưa hoàn tất
- 133 nhóm là danh mục dự kiến, không phải 133 bài đã biên tập hoặc được nghiệm thu.
- Đã trích chữ và lưu dấu vết của 24 sách, 190 chủ đề. 8 sách (TQ3, TQ4, TQ5, HG7, HG8, TQ8, HG9, TQ11) cần OCR 564 trang. Giữ thông tin tin cậy/từ nghi vấn; toàn bộ OCR vẫn chưa được nghiệm thu.
- Mục lục HG1 có độ lệch so với trang in. Hồ sơ đã tách nửa trái/phải các trang ghép; loại lời nói đầu/ấn chỉ khỏi bài tương ứng. Phạm vi các lớp khác vẫn là dự kiến theo mục lục, cần xác minh.
- Cần tiếp tục đối chiếu toàn văn, hình/bảng, hoạt động và địa danh trước khi thay các bài còn lại. Không triển khai SQL xoá hoặc ghi đè hàng loạt.

## Triển khai và kiểm tra
- Mã PHP mới dùng chung cấu hình hiện có, không cần thêm SQL cho bản đan lát. Dùng bảng nhận bài đã có trong `sql/learning.sql`; quản trị giao riêng bài cho lớp 1 và cấp quyền giáo viên.
- `/bai-hoc-so.php`: danh mục bài mới để kiểm thử, có chọn lớp.
- `/bai-hoc.php?lesson=l1-dan-lat`: bài mới, thay trang hợp nhất lớp 1 có tiêu đề “Làng nghề…” hoặc “Nghề đan lát…”. Sách `source_type=nguon` không bị thay.
- `/admin/editorial-corpus.php`: ma trận nguồn 24 sách, phân khối/nhóm và mở trang đối chiếu. Chữ nguồn chỉ hiển thị khi cấu hình kho riêng ngoài webroot bằng GDDP_EDITORIAL_SOURCE_DIR. Đây là công cụ đối chiếu, không tự xuất bản.
- Kho chữ nguồn chỉ đọc trong công cụ này. Việc sửa nội dung/ghi hồ sơ nghiệm thu tiếp tục ở trang Soạn bài & Đối chiếu hiện có. Bản JSON bài số thay qua Git; chưa bổ sung trình chỉnh JSON trực tiếp trên hosting.
- Chỉ xác nhận lên web sau khi URL công khai trả đúng nội dung mới. Push GitHub không đồng nghĩa cPanel đã deploy.

## Giới hạn công bố kho chữ

Duyệt tự động đã từ chối tải toàn văn nguồn chưa nghiệm thu lên GitHub công khai do phạm vi quyền công bố chưa rõ. Vì vậy commit này chỉ có manifest và mã công cụ; toàn văn 24 sách không đưa vào cây Git. Kho chữ cần giữ riêng, ngoài webroot. Đây không phải thao tác xuất bản 133 bài đã hoàn thiện.

## Cập nhật khung chủ đề và trình bày

- Khối lớp → Chủ đề chung → Bài học → Mảng hoạt động. Ví dụ Làng nghề truyền thống → Nghề đan lát.
- `inc/lessons/topics.json` chứa khung phân nhóm cho 133 nhóm nguồn, vẫn là kế hoạch chờ đối chiếu. Cho phép bổ sung bài riêng trong cùng chủ đề; không cố định tổng số bài bằng 133.
- Mục lục chủ đề cũ mở danh sách bài, không tự lấy bài con đầu tiên. Giữ nguyên ID/URL của bài đã có và dữ liệu bài nộp.
- Bộ font/khoảng cách dùng chung nằm ở `assets/css/lesson-typography.css`, áp dụng bài số và bài hợp nhất; HTML nguồn giữ bộ kiểu riêng.
- Chỉ số hoá/kiểm kê hoặc có khung chủ đề không đồng nghĩa đã hoàn thiện nội dung để thay toàn bộ. Thay từng nhóm đã đạt đối chiếu và kiểm thử; khi đủ cả đợt mới thay toàn bộ đợt, có sao lưu/ánh xạ ID.
