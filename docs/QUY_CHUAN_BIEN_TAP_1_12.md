# Quy chuẩn bắt buộc cho học liệu hợp nhất lớp 1–12

Áp dụng mọi bài, cùng khối lớp; mỗi bài mới chỉ thay nội dung hợp nhất sau biên tập và kiểm thử. Không xoá/ghi đè HTML sách gốc; sách gốc thuộc thư viện tham khảo đối chiếu. Registry `inc/lessons/registry.json` chỉ kích hoạt từng bài đạt bước kiểm thử, không tuyên bố cả 12 khối đã nghiệm thu.

## Chính xác và đầy đủ
- Hai bộ sách là nguồn chính. Không bịa, suy diễn, điền thiếu bằng suy đoán hoặc cắt kiến thức, mục tiêu, hoạt động, câu hỏi, bảng, hình có ý nghĩa.
- Lập ma trận trang/chủ đề → mảng hợp nhất → cách xử lý. Gộp ý trùng nhưng giữ dẫn chứng riêng và chủ đề chỉ có ở một nguồn. Không chuyển nội dung khác lớp để tiện gộp.
- Chỗ mờ, sai OCR, mâu thuẫn, số liệu đáng ngờ phải đối chiếu; chưa đủ căn cứ thì để chờ xác minh, không tự sửa đáp án/số liệu. Kiểm kê đủ trang không đồng nghĩa nghiệm thu chuyên môn.

## Địa danh và nguồn
- Dùng địa danh mới khi có căn cứ vị trí và phạm vi. Tên hiện còn và đúng phạm vi không thêm chú thích cũ. Nơi đổi tên ghi “nay là/nay thuộc” đúng quan hệ.
- Không đổi cả huyện cũ thành xã cùng tên. Phạm vi số liệu lịch sử không biến thành hiện trạng xã/tỉnh mới; không cộng hai tỉnh cũ để tạo số tỉnh mới.
- Giữ mốc thời gian, tên tác phẩm, văn bản, kế hoạch, cơ quan theo bối cảnh; chỉ chú thích khi cần hiểu đúng.
- Nơi đã có nguồn không lặp “Theo sách…”. Nếu cần, ghi riêng trong ngoặc in nghiêng `(Theo sách GDĐP Hà Giang cũ)` / `(Theo sách GDĐP Tuyên Quang cũ)`, không nhét vào câu chính.
- Dẫn chứng cập nhật chỉ lấy nguồn chính thức đã đọc/kiểm chứng; ghi cơ quan, kỳ số liệu, phạm vi, link, ngày đối chiếu; hộp riêng có icon nổi bật. Không thay dữ kiện lịch sử hoặc suy kết nguyên nhân vượt nguồn.

## Văn bản và media
- Text biên tập riêng; crop từng ảnh/bảng/sơ đồ, không bưng nguyên trang làm bài đọc. Trang sách chỉ mở trong đối chiếu.
- Đúng ảnh đúng đoạn, chú thích/source giữ lại; không mất hình hoặc mất ký hiệu có nghĩa. Không dùng ảnh AI thay tư liệu cần chính xác, không đoán tác giả/giấy phép/toạ độ.
- Sửa chính tả/OCR có căn cứ; bỏ ký tự lửng vô nghĩa, khoảng trắng thừa, ngắt đoạn sai. Đề mục nhất quán 1. → 1.1. → a). Dòng gọn, chữ dễ đọc.
- Video ảnh ghi đúng là dựng từ ảnh; nghe đọc thiết bị không giả tệp thu âm; bản đồ hành chính không giả điểm chụp/thiên tai chính xác. AI/trích đoạn phải thể hiện đúng khả năng, có nguồn và từ chối ngoài căn cứ.

## Bố cục dùng chung
- Mục tiêu; mở đầu; kiến thức theo mảng; luyện tập; vận dụng/bài nộp; media/bản đồ/hỏi đáp khi phù hợp; hồ sơ nguồn.
- Icon cố định theo chức năng, màu phân biệt, khối thu gọn và slide phù hợp. Không ép mọi bài/độ tuổi có đủ các khối. Hiệu ứng nhẹ, tôn trọng giảm chuyển động.
- Cấu hình tách khỏi nội dung. Chuyển chế độ không làm mất nội dung hoặc câu trả lời. Nội dung/tệp tải phải đồng nhất.

## Luyện tập và đánh giá
- Luyện tập: phản hồi ngay, có giải thích + nguồn, được làm lại; không phải điểm chính thức. Các dạng chọn một, nhiều, đúng/sai, ghép, nhận diện ảnh; đáp án được giáo viên duyệt riêng.
- Bài nộp: định danh học sinh/lớp/bài/phiên bản, nháp → nộp → giáo viên đánh giá; sửa sau nộp do giáo viên mở lại. Không chấm câu mở bằng từ khoá hoặc AI tự quyết định.
- Backend kiểm tra quyền theo lớp và bài ở mọi request; không tin uid/lớp/điểm từ trình duyệt. Chặn ghi đè bản mới, quá hạn và thay đổi bài đã nộp. Nhật ký thao tác và lịch sử nộp/nhận xét được giữ.
- Không báo đã gửi khi mới lưu cục bộ. Dữ liệu cá nhân/bài nộp không đưa vào repo công khai.

## Nghiệm thu
1. Kiểm kê nguồn cùng lớp, ma trận đầy đủ.
2. Biên tập text/crop; đối chiếu nội dung, địa danh, thời gian, số liệu, nguồn.
3. Kiểm tra câu bổ trợ và media; rà bố cục, chính tả; thử máy tính/điện thoại.
4. Thầy/cô duyệt, sửa; thay đúng bài hợp nhất có lưu đường lui. Không ghi đè sách nguồn.
5. Lặp từng bài cho các khối 1–12; không thay toàn bộ bằng nháp chưa đối chiếu.

## Cấu trúc khối lớp – chủ đề – bài học
- Khối lớp → Chủ đề chung → Bài học → Mảng hoạt động. Không dùng tên một nghề, một di tích hoặc một tác phẩm để thay cho tên toàn bộ chủ đề rộng.
- Ví dụ lớp 1: **Làng nghề truyền thống → Nghề đan lát**; **Các loại hình nghệ thuật truyền thống → Nghệ thuật truyền thống**; **Hoạt động trải nghiệm → Tham quan cảnh đẹp quê em**.
- Ví dụ lớp 12: **Môi trường và cuộc sống → Ứng phó với biến đổi khí hậu**.
- Ý trùng thực sự được ghép một lần, giữ dẫn chứng và hoạt động riêng. Phần riêng có quy mô độc lập thành bài riêng trong cùng chủ đề; phần nhỏ thành mục riêng trong bài. Không ghép chéo khối hoặc tạo bài rỗng.
- 133 là số nhóm nguồn dự kiến, không phải số bài cố định hoặc số bài đã hoàn thiện. Số bài có thể tăng khi giữ các phần riêng.
- Giữ ID bài để bảo toàn bài nộp, quyền và lịch sử. Tiêu đề của chủ đề rộng mở danh sách các bài trong chủ đề, không tự trỏ đến bài con đầu tiên.

## Hồ sơ trình bày dùng chung
- Nội dung dùng LessonSans (font DejaVu Sans đã có trong dự án), dự phòng Arial/sans-serif; tiêu đề lớn Georgia. Tiêu đề mục dùng cùng font nội dung. Không đưa font mới theo từng đoạn.
- Lớp 1–5: nội dung 19px, giãn dòng 1,50. Lớp 6–12: 17px, giãn dòng 1,55. Khoảng đoạn mặc định 10px; mobile 9px. Font, khoảng cách nằm trong `/assets/css/lesson-typography.css`, không rải kiểu trực tiếp trong text.
- Tiêu đề h1 → mục h2 → ý nhỏ h3, đề mục 1. → 1.1. → a). Dấu chấm, phẩy, chấm phẩy theo ý; không ngắt dòng thủ công giữa câu hoặc giữa từ.
- Màu khối và icon nhận diện chức năng dùng cố định; khối co gọn, ảnh trượt/lưới giữ đầy đủ nội dung khi chuyển chế độ.
- Chú thích 13px, giãn dòng 1,4. Ảnh giữ tỉ lệ; chú thích gắn đúng ảnh. Bảng rộng cuộn ngang. Không giấu nội dung bị tràn để tạo cảm giác đã sửa lỗi.
- Font không sửa được lỗi OCR, ví dụ `L?p` hay ký tự lửng. Các lỗi chữ phải đối chiếu nguồn rồi biên tập có căn cứ.
- Bộ kiểu chữ mới chỉ gắn với bài hợp nhất/bài số; sách HTML nguồn giữ kiểu riêng để đối chiếu.

## Phạm vi công bố và thay thế
- Kho PDF/chữ gốc/OCR giữ riêng ngoài webroot và repo công khai, phục vụ đối chiếu có phân quyền. Repository Private không thay thế xác nhận về phạm vi cho phép đưa toàn văn lên GitHub và quyền sử dụng. Chỉ đồng bộ toàn văn sau khi có căn cứ phù hợp và thao tác được xét duyệt lại; không chuyển kênh tải để vượt quyết định từ chối. Không tự công khai toàn văn nguồn chưa được xác định quyền công bố.
- Repo công khai chứa mã, ma trận, nội dung biên tập và media được phép công bố. Giữ nguyên phạm vi hành động đã được duyệt; không dùng thay đổi nơi lưu để công khai lại toàn văn đã bị chặn.
- Một đợt thay thế phải có danh sách khối/chủ đề/bài cũ → bài mới; đủ đối chiếu chữ, hình/bảng, hoạt động, địa danh; kiểm thử đường dẫn, luyện tập và bài nộp.
- Sao lưu dữ liệu/phiên bản trước khi thay. Giữ ID hoặc có ánh xạ ID; không xoá bài nộp, tài khoản, phân quyền hay HTML nguồn. Kiểm tra hoàn tất trên hosting trước khi báo đã lên web.
- Chỉ thay toàn bộ khi từng nhóm trong đợt đều đạt các bước trên. Không coi dữ liệu đã OCR hoặc khung chủ đề là bài dạy đã hoàn thiện.

- Câu hỏi nhận biết chỉ dựa trên đoạn đọc phải nói rõ phạm vi; không biến phương án không xuất hiện trong đoạn đọc thành kết luận rằng một dân tộc/lễ hội không tồn tại tại địa phương.
- Nhận xét chung về mùa lễ hội không dùng để chấm lịch của từng lễ hội riêng. Thông tin đối chiếu bên ngoài có khối riêng, tên cơ quan, link và ngày kiểm tra.

## Hồ sơ hiển thị theo độ tuổi
- Chuẩn nội dung, căn cứ địa danh, nguồn, phân quyền và đánh giá áp dụng chung. Không bắt các khối lớp dùng một bố cục cứng.
- Lớp 1–2: tranh là trọng tâm; các bước Cùng quan sát → Cùng khám phá → Cùng thực hành → Vui luyện tập → Em vận dụng. Thanh chọn bước ngang, tranh dạng lưới mặc định; câu hỏi nói/trao đổi giữ nguyên, ô ghi câu trả lời mở khi cần; tự luyện từng thẻ có nút trước/tiếp. Không tự cắt câu nguồn cho ngắn.
- Lớp 3–5: thanh bước ngang, ảnh dạng lưới; giữ đầy đủ câu hỏi, thực hành và vận dụng. Không áp mục lục cột trái dày đặc của cấp trên.
- Lớp 6–12: hỗ trợ mục lục cột trái trên máy tính, thanh ngang trên điện thoại; thể hiện đề mục, chứng cứ và bảng theo cấu trúc nội dung. Bản mẫu lớp 12 cũ còn dùng trình dựng riêng, chưa được tự chuyển sang schema structured.
- Icon chức năng và màu cố định, tên gọi diễn đạt phù hợp tuổi; tiêu đề nội dung nguồn nằm dưới nhãn chức năng. Mẫu nằm ở inc/lessons/presentation.json; chưa có giao diện quản trị sửa cấu hình này.
- Khối lịch sử/địa danh nguồn thu gọn, không bỏ nội dung; nguồn ảnh vẫn gắn đúng ảnh. Không thêm mục tiêu, video, âm thanh thu sẵn hoặc AI giả để lấp khối.
- Thay đổi cách xem/thu gọn/chuyển câu không xoá đáp án, ghi chú hoặc thay tiêu chí chấm. Bài nộp tách riêng tự luyện; không tự chấm câu mở.


## Bố cục chuẩn theo bài l12-bdkh — 28/11/2026

Mẫu được chọn: `/bai-hoc.php?lesson=l12-bdkh#media`.

- Phần giới thiệu hai cột: tiêu đề, mô tả và thao tác bên trái; ảnh crop và nguồn bên phải; vệt sáng có hỗ trợ giảm chuyển động.
- Dải bốn hoạt động: Khám phá, Luyện tập, Vận dụng, Đối chiếu.
- Máy tính: mục lục trái và vị trí đọc; nội dung phải có thanh công cụ, cỡ chữ, đổi dạng ảnh, thu gọn từng phần.
- Điện thoại: mục lục ngang và nội dung một cột; không tạo tràn ngang toàn trang.
- Giữ thứ tự đề mục của bài đã biên tập; không sắp xếp lại bằng thứ tự tên stage. Tên phần và nội dung khác nhau theo bài.
- Media đặt tại nội dung liên quan; mục Hình ảnh và học liệu dẫn về từng bộ ảnh. Không tự thêm video, bản đồ hoặc AI khi chưa có dữ liệu/chức năng tương ứng.
- Luyện tập và bài nộp tách rõ. Khối nguồn đối chiếu thu gọn, có đường dẫn ngay trên thanh công cụ.
- Lớp 1–5 giữ cỡ chữ và tương tác phù hợp tuổi; dùng cùng cấu trúc trang với mẫu lớp 12.
- Áp dụng qua trình dựng chung `inc/structured_lesson.php`, dùng cho 20 bài số có cấu trúc hiện có và các bài sau dùng trình dựng này. Bài mẫu lớp 12 vẫn giữ giao diện gốc. Sách HTML nguồn không chuyển bố cục.

Kiểm tra: render từng bài, giữ tất cả đích đối chiếu nguồn và ID tương tác, kiểm tra mục lục không dẫn đến phần không tồn tại. Chưa xác nhận giao diện trên host sau triển khai.


### Sửa đường vào từ sách hợp nhất

`doc.php?book=17` và các lớp đủ điều kiện phát hành thử mở thẳng bài số đầu tiên theo thứ tự chủ đề. Trang cũ khớp chủ đề mở bài đầu của chủ đề; trang khớp bài cụ thể giữ đúng bài. Xem trước biên tập và sách gốc không đổi. Không mở bài chưa đủ điều kiện. Danh sách các bài cùng lớp có trong cột mục lục; ảnh đầu bài có chú thích phủ ảnh theo mẫu lớp 12. Kiểm thử fixture xác nhận cả đường vào sách và trang chủ đề cũ mở bài thực, không mở danh mục.
