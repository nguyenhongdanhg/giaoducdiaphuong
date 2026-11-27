# Triển khai bài mẫu và nhận bài trên cPanel

1. Update from Remote → Deploy HEAD Commit theo `.cpanel.yml` hiện có. Không nhập lại SQL sách cũ.
2. Bài hợp nhất lớp 12 có tiêu đề chứa “biến đổi khí hậu” chuyển sang bài mẫu mới; `source_type=nguon` luôn đi trình đọc cũ. Route trực tiếp `/bai-hoc.php?lesson=l12-bdkh`. Nội dung DB cũ không bị ghi đè, rollback bằng bỏ enabled trong registry.
3. Quản trị vào `/admin/learning.php` → Kích hoạt cơ sở dữ liệu học tập. Tạo các bảng mới InnoDB; cần quyền CREATE TABLE của tài khoản MySQL. Không đổi enum/tài khoản biên tập.
4. Tạo lớp đúng khối, tài khoản giáo viên/học sinh, mật khẩu tối thiểu 12 ký tự; phân công giáo viên cho lớp + bài; giao bài, tiêu chí, hạn nộp (giờ Việt Nam).
5. Học sinh/giáo viên đăng nhập `/hoc-tap.php`. Học sinh chỉ lưu/nộp bài được giao cho lớp của chính mình; giáo viên chỉ đọc/nhận xét/mở lại bài trong phân công.
6. Nháp tự lưu lên MySQL; nộp khoá chỉnh sửa, trả mã bài; nhận xét Đạt/Chưa đạt bởi giáo viên, hiển thị lại trong bài học. Có revision để ngăn ghi đè tab cũ, CSRF, truy vấn tham số và kiểm tra phiên bản bài học. Không tự quyết định điểm bằng AI.
7. Sách HTML gốc vẫn nguyên trong DB, chuyển danh sách tham khảo `/tham-khao-html.php`; scan vẫn ở `/sach-tham-khao.php`.

## Kiểm thử trên hosting
- Hai học sinh khác nhau không đọc/sửa được bài nhau; body không nhận student_id do client gửi.
- Giáo viên A chỉ thấy lớp/bài được phân công; thu hồi quyền có hiệu lực ở request tiếp theo.
- Lưu nháp → tải lại → nộp → thử sửa bị chặn → giáo viên nhận xét → học sinh xem → giáo viên mở lại → sửa/nộp lại.
- Hai tab cùng revision: tab lưu sau bị 409, giữ câu trả lời trên màn hình.
- Đóng/hết hạn: không nhận nháp/nộp mới; giáo viên chỉ chấm sau nộp.
- Không có phiên/CSRF sai: 401/403; dữ liệu dài/không hợp lệ: 422; DB lỗi không báo thành công.
- Kiểm tra ảnh crop, video, bản đồ, đúng/sai, ghép, nhiều đáp án, thu gọn/slide; bản HTML nguồn không đổi.

Phiên triển khai không có mật khẩu MySQL/cPanel của hosting; không đưa config.local.php vào Git. Bước kích hoạt và kiểm thử tài khoản thật cần thực hiện trong phiên quản trị hosting. Chỉ xác nhận hoạt động thực tế sau kiểm thử trên database của máy chủ.
