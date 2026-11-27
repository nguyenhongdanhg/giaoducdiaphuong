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
