# Rà soát bài học và bố cục

Đợt rà soát ngày 27/11/2026 đọc thành công 101 bài công khai trong 12 sách, các khối lớp 1–12. Dữ liệu MySQL thực tế có thể đã khác với các SQL cũ trong repo. Không được nhập lại SQL cũ để sửa nội dung vì có thể ghi đè các chỉnh sửa mới.

## Kết quả phát hiện

- 61 bài có dấu hiệu chú thích hình xuất hiện giữa đoạn văn, tổng 345 vị trí nghi vấn trong các thẻ đoạn. Đây là dấu hiệu cần đối chiếu, không đồng nghĩa mọi vị trí đều là lỗi đã xác nhận.
- Có 63 chú thích dạng số trang `trang tq6`, `trang hg6` bị hỏng.
- Có 89 nhóm đoạn dài trùng nguyên văn giữa các bài khác nhau. Không tự xóa vì có thể có nội dung dùng chung; cần kiểm tra việc gộp.
- Bài 8 của sách lớp 9 (book=16) có tiêu đề “Đoàn kết, chính sách gia đình có công, phòng chống mua bán người” nhưng bắt đầu bằng chủ đề lịch sử lớp 6, kèm mã nguồn TQ6/HG6. Đây là lỗi ghép hoặc lưu nội dung cần xử lý với tài liệu đúng lớp, không giải quyết bằng việc sửa chính tả.

## Đã đối chiếu trực tiếp

Bản scan Tuyên Quang lớp 6 trang 24, 25, 27:

1. Tiêu đề “TUYÊN QUANG TỪ THỜI 4 NGUYÊN THuỷ…” bị chen số chủ đề.
2. “nệt chính” phải là “nét chính”.
3. Đoạn mở đầu bị lẫn chú thích Hình 4.1.
4. Đề mục 1, a bị dính vào đoạn; “kệo dài”, “ghể đẽo” sai so với bản scan.
5. Chú thích Hình 4.5 bị chen vào câu văn.

Bản sửa chỉ áp dụng khi khớp nguyên đoạn nguồn và đúng khối lớp. So khớp chấp nhận khác nhau về khoảng trắng và những lỗi chính tả đã xác minh ở trên; không khớp sẽ bỏ qua. Không tự thay thuật ngữ, dữ kiện, địa danh hoặc thêm từ còn thiếu.

Một số ảnh trích đầu bài lịch sử lớp 6 chỉ là dải trang trí và hình tiêu đề. Trình đọc đặt ba ảnh đã kiểm chứng vào mục mở rộng để không lấn át nội dung, vẫn giữ nguyên dữ liệu và khả năng xem ảnh gốc.

## Cách áp dụng

1. Deploy mã nguồn bằng cPanel như bình thường. Bố cục đọc mới có hiệu lực sau Deploy.
2. Vào **Quản trị → Rà soát nội dung**. Công cụ quét tất cả bài trong MySQL, gồm cả sách chưa xuất bản.
3. Mở **Đối chiếu** để xem trước/sau và đường dẫn bản scan.
4. Chọn bài có bản sửa rồi **Áp dụng bản sửa đã đối chiếu**. Mỗi bài được sao lưu trước trong `book_versions` để khôi phục bằng mục lịch sử của trình soạn thảo.
5. Các vấn đề còn nghi vấn tiếp tục được liệt kê. Không đánh dấu đã chuẩn xác nếu chưa đối chiếu đủ sách nguồn.

Deploy chỉ thay đổi cách hiển thị và cài công cụ; không tự ghi nội dung vào MySQL. Sửa bài đã xuất bản có hiệu lực ngay sau khi áp dụng. Bài đã bị sửa ở cửa sổ khác được bỏ qua để tránh ghi đè.

## Bố cục đọc

- Giữ nguyên câu chữ và dòng có sẵn; xử lý dấu đầu dòng rõ ràng, không tự chia câu hoặc suy đoán dấu câu thiếu.
- Tiêu đề trang, đề mục, chú thích và đoạn văn có cấp bậc, khoảng cách riêng.
- Ảnh liền nhau vào lưới; giữ toàn bộ ảnh, thứ tự và chú thích. Điện thoại chuyển một cột.
- Không dùng ngắt từ tự động cho tiếng Việt. Không cắt ảnh để lấp khung.

## Giới hạn

Chưa thể xác nhận toàn bộ 101 bài đã hết lỗi chính tả hoặc đúng kiến thức. Đối chiếu toàn bộ cần đọc từng trang nguồn, đặc biệt các bài bị lẫn chú thích, lẫn lớp hoặc chủ đề. Danh sách CSV là kết quả phát hiện kỹ thuật trên bản công khai, không phải chứng nhận chất lượng nội dung.
