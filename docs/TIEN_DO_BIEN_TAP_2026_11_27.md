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

## Đợt tiếp theo: dân tộc, lễ hội và dữ liệu đối chiếu riêng

- Lớp 1: Các dân tộc ở quê em, trong chủ đề Phong tục, tập quán. 20 crop, 16 dòng đối chiếu (gồm các tình huống con), 5 câu tự luyện. Giữ đủ 15 hoạt động có số của hai nguồn.
- Lớp 1: Lễ hội quê em, trong chủ đề Lễ hội truyền thống. 19 crop, 17 dòng đối chiếu, 6 câu tự luyện. Giữ ba tình huống khác nhau; hai tình huống em nhỏ chạy xuống ruộng được ghép nhưng giữ bối cảnh hai nguồn.
- Đã xác nhận repo Private và một lần tải thử được chấp nhận. Đợt đồng bộ toàn bộ chữ nguồn tiếp tục bị duyệt tự động từ chối vì chưa có xác nhận cụ thể cho phép đưa toàn văn lên GitHub và quyền sử dụng chưa rõ. Không ghép các tệp toàn văn vào nhánh main. Kho chữ vẫn giữ riêng và chưa nghiệm thu.
- Cơ chế quản trị đã có tiếp tục dùng GDDP_EDITORIAL_SOURCE_DIR cho kho đối chiếu riêng; không triển khai thêm bản sao dữ liệu gốc lên hosting để thay cho thao tác GitHub bị chặn.

## Đợt kiểm thử trọn lớp 1
- Bổ sung Bản, làng, khu phố nơi em ở (46 crop, 14 dòng đối chiếu); Cảnh đẹp quê em (32 crop, 15 dòng); Di tích lịch sử quê hương (7 crop, 11 dòng).
- Tổng cộng tám bài lớp 1 bao phủ 15 đơn vị nguồn của HG1 và TQ1. Đây là bản kiểm thử, chưa thay thế nghiệm thu chuyên môn.
- Bài di tích có thẻ địa danh mới với nguồn chính thức và ngày đối chiếu; bản đồ tra cứu theo tên, không gán tọa độ suy đoán.
- Khi đủ tám bài và khớp toàn bộ đơn vị nguồn, trình đọc sách hợp nhất lớp 1 chuyển sang danh mục/bài mới. Giữ nguyên dữ liệu cũ để đối chiếu, HTML sách nguồn và chế độ xem trước của biên tập viên.
- Các khối lớp khác chưa được chuyển hàng loạt. Không đưa kho toàn văn vào commit này.



## Điều chỉnh trình bày theo cấp học
- Tách hồ sơ lớp 1–2, lớp 3–5, lớp 6–12; không áp bố cục bài lớp 12 cho tiểu học. Tám bài lớp 1 dùng mẫu tranh/hoạt động, bước ngang và tự luyện từng thẻ.
- Hồ sơ nguồn thu gọn nhưng giữ đủ; nguồn ảnh không bị bỏ. Cỡ chữ và khoảng dòng tiếp tục theo hồ sơ chung; icon/màu nằm trong cấu hình dùng chung. Bản gốc và nội dung lesson.json không bị sửa trong đợt này.
- Kiểm tra PHP: tám bài render không lỗi, ID duy nhất, đích đối chiếu còn đủ, thứ tự luyện tập/vận dụng đúng. Kiểm tra DOM: chuyển câu, chấm đáp án, lưu ghi chú, thu/mở khối, đổi cỡ chữ và chuyển lưới ảnh đều đạt trên tám bài.
- Chưa kiểm tra hình thức trực quan trên thiết bị thật; chưa tuyên bố đã triển khai cPanel. Công cụ hỏi đáp AI, media thu sẵn và giao diện quản trị sửa presentation.json không được bổ sung trong đợt này.


## Đợt lớp 2: bản kiểm thử gồm đủ các chủ đề nguồn
- 12 bài thuộc các chủ đề chung; bao phủ 8 đơn vị HG2 và 7 đơn vị TQ2. Hai cảnh đẹp thành hai bài trong chủ đề Danh lam thắng cảnh; dệt thổ cẩm tách bài riêng trong Làng nghề truyền thống. Nghề chạm bạc và giấy bản giữ hai mảng trong cùng bài nguồn.
- 126 crop ảnh, 99 dòng đối chiếu hoạt động/ý nhỏ, 33 câu tự luyện. Câu mở do giáo viên đánh giá; không tự chấm bằng từ khoá. Chưa bổ sung video/thu âm khi chưa có tệp kiểm chứng.
- Đã đối chiếu trực quan các trang bài học HG2 5–37 và TQ2 PDF 6–39 (trang in 5–38). Không nhập trang thuật ngữ/ấn chỉ thành bài trải nghiệm. Thuật ngữ có liên quan được diễn đạt trong mảng kiến thức.
- TQ2 có chữ trích sai dấu nhiều; không dùng nguyên native/OCR để tạo bài. Đã kiểm tra tên chợ Ruộc, tên trò đánh pam (đánh pàm), thứ tự hoạt động 3/4 bài khèn và các số hoạt động bị khuyết trên bản in.
- HG2 tr. 14 ghi năm 2019, khác Sổ tay Du lịch Tuyên Quang ghi Quyết định 4195/QĐ-BVHTTDL ngày 16/11/2009. Bài Phố cổ giữ dấu vết khác biệt, có hộp nguồn chính thức và không chấm câu về năm này. Không âm thầm sửa sách HTML nguồn.
- Nguồn địa danh hiện tại được giới hạn đúng phạm vi đã kiểm tra; địa danh huyện/thị trấn lịch sử nằm ở hồ sơ/bối cảnh hoặc chú thích nguồn. Không chuyển huyện cũ thành xã cùng tên.
- Kiểm thử PHP, nguồn/ảnh, câu hỏi phía máy chủ, 20 bài lớp 1–2 render, DOM 12 bài lớp 2 (chuyển câu, chấm đáp án, ghi chú, thu gọn, cỡ chữ) đạt. Chưa xác nhận kiểm thử trình duyệt trực quan và MySQL trực tiếp trên hosting.
- Trình đọc hợp nhất lớp 2 chuyển theo đợt kiểm thử khi khớp đủ 15 đơn vị nguồn; giữ nguyên HTML gốc và ID bài nộp. Lớp 3–12 chưa được thay toàn bộ; lớp 12 chỉ có bài mẫu biến đổi khí hậu trước đó. Đây không phải xác nhận nghiệm thu chuyên môn.
