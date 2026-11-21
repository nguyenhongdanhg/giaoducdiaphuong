-- Dữ liệu MẪU để kiểm thử hệ thống — KHÔNG phải nội dung học liệu thật
-- Nhập học liệu thật ở bước sau, sau khi hệ thống chạy ổn

INSERT INTO topics (title, slug, description) VALUES
 ('Lịch sử và truyền thống quê hương', 'lich-su-truyen-thong', 'Các câu chuyện lịch sử vùng đất Tuyên Quang'),
 ('Văn hóa và lễ hội', 'van-hoa-le-hoi', 'Lễ hội, phong tục, văn hóa các dân tộc'),
 ('Địa lý tự nhiên', 'dia-li-tu-nhien', 'Sông núi, địa danh và môi trường');

-- Tài khoản mẫu: admin / matkhau1 (đổi ngay khi triển khai thật)
INSERT INTO users (username, password_hash, full_name, role) VALUES
 ('admin', '$2y$12$z1Ml4ju70rOjP6cm7RzefOvF1J4MoH//sAFnlcGkw55y3FKUJamwm', 'Quản trị viên', 'admin');
-- Mật khẩu của tài khoản trên: matkhau1 — ĐỔI NGAY khi triển khai thật

INSERT INTO books (title, source_type, source_ref, grade_id, topic_id, description, status) VALUES
 ('[MẪU] Quê hương Tuyên Quang - Lớp 4', 'nguon', 'Bản in "Giáo dục địa phương lớp 4", trang 3-10 (đối chiếu khi nhập thật)', 4, 1, 'Bài học mẫu để kiểm thử trình đọc và quy trình duyệt.', 'da_xuat_ban'),
 ('[MẪU] Lễ hội Đền Thành Yên', 'hop_nhat', 'Hợp nhất từ hai bộ học liệu - cần đối chiếu', 4, 2, 'Nội dung hợp nhất mẫu, đang chờ biên tập đối chiếu.', 'cho_duyet');

INSERT INTO pages (book_id, page_no, title, content, status, needs_review) VALUES
 (1, 1, 'Mở đầu: Vùng đất Tuyên Quang',
  '[{"type":"paragraph","text":"Đây là TRANG MẪU phục vụ kiểm thử hệ thống. Nội dung thật sẽ được nhập từ học liệu đã đối chiếu."},{"type":"callout","text":"Điểm cần kiểm tra: chưa đối chiếu với bản in gốc."}]',
  'da_xuat_ban', 1),
 (1, 2, 'Sông Lô và núi Tanyen',
  '[{"type":"paragraph","text":"Trang mẫu thứ hai - trình bày khối văn bản, hình ảnh và bản đồ."}]',
  'da_xuat_ban', 0);

INSERT INTO places (name, lat, lng, address, verified, description) VALUES
 ('Thành Tuyên Quang (mẫu)', 21.8298, 105.4609, 'TP. Tuyên Quang - CHƯA KIỂM CHỨNG', 0, 'Tọa độ mẫu, cần xác minh trước khi dùng thật.');

INSERT INTO questions (book_id, page_id, question, answer, explanation, source, status) VALUES
 (1, 1, 'Câu hỏi mẫu: Trang này dùng để kiểm thử gì?', 'Kiểm thử trình đọc và ngân hàng câu hỏi.', 'Giải thích mẫu.', 'Dữ liệu mẫu - không dùng cho giảng dạy', 'da_duyet');
