# Đối chiếu sách nguồn ngày 27/11/2026

Đã tiếp nhận 24 PDF HG1–HG12, TQ1–TQ12 từ thư mục Drive do chủ dự án cung cấp. SOURCE_BOOKS.json ghi mã tài liệu, số trang PDF và đường dẫn ảnh tham khảo trong hệ thống. “Trang PDF” tính cả bìa/quyết định; không đồng nhất số trang in.

## Đợt sửa hiện tại

33 quy tắc TQ8 mới được đối chiếu trực quan trang PDF 8–17 (trang in 5–14), bổ sung vào 5 quy tắc TQ6 trước đó. Khôi phục nhãn Mở đầu / Kiến thức mới / Luyện tập / Vận dụng; tiêu đề bị tách và OCR sai; câu nối qua trang; gạch đầu dòng; bảng luyện tập (giữ dấu hỏi, không điền đáp án); 7 hình nguồn tương ứng Hình 1.1–1.4 và Hình 2.1–2.3. Ảnh là vùng cắt từ chính bản scan, không tái tạo bằng AI. Các trang scan dùng đối chiếu được kèm trong assets/source-review.

Chỉ áp dụng khi khớp toàn bộ đoạn hoặc chuỗi đoạn liên tiếp và đúng lớp. Không xóa ký tự hàng loạt theo biểu thức phỏng đoán. Bản cũ được sao lưu trong book_versions. Nếu bài đã được sửa khác mẫu, công cụ báo cần kiểm tra thay vì ghi đè.

## Cách đưa vào dữ liệu đang chạy

1. cPanel: Update from Remote → Deploy HEAD Commit.
2. Quản trị → Rà soát nội dung (/admin/text-review.php).
3. Lọc sách lớp 8, mở Đối chiếu, xem Trước/Sau và trang nguồn.
4. Chọn bài có bản sửa → Áp dụng bản sửa đã đối chiếu.
5. Xem lại bài công khai. Dữ liệu không được tự cập nhật chỉ bởi Deploy.

## Chưa hoàn tất

Không coi việc kiểm kê 24 tệp hoặc quét 101 bài công khai là đã soát chuẩn toàn bộ 24 sách. Phần hoa văn TQ8 hiện mới nhập phần giới thiệu, thiếu phần II của tài liệu gốc. Bài lớp 9 số 8 có mã nguồn lớp 6 không khớp. Các lỗi này được cảnh báo để tiếp tục đối chiếu, không tự dựng nội dung còn thiếu. Cần rà từng trang/ảnh/bảng trước khi nghiệm thu dùng chính thức trong dạy học.
