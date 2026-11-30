/*
# Seed initial data

Populates lookup tables and sample content for testing.
- Grades 1–12
- Three sample topics (history, culture, geography)
- Two sample books with pages
- One sample place
- One sample question
- Home page sections (hero, grades, stats, features, CTA)

NOTE: Book/page IDs are referenced via subqueries on stable titles,
so this migration is safe to re-run on a fresh database.
*/

-- Grades
INSERT INTO grades (id, name) VALUES
  (1,'Lớp 1'),(2,'Lớp 2'),(3,'Lớp 3'),(4,'Lớp 4'),(5,'Lớp 5'),
  (6,'Lớp 6'),(7,'Lớp 7'),(8,'Lớp 8'),(9,'Lớp 9'),
  (10,'Lớp 10'),(11,'Lớp 11'),(12,'Lớp 12')
ON CONFLICT (id) DO NOTHING;

-- Topics
INSERT INTO topics (title, slug, description) VALUES
  ('Lịch sử và truyền thống quê hương', 'lich-su-truyen-thong', 'Các câu chuyện lịch sử vùng đất Tuyên Quang'),
  ('Văn hóa và lễ hội', 'van-hoa-le-hoi', 'Lễ hội, phong tục, văn hóa các dân tộc'),
  ('Địa lý tự nhiên', 'dia-li-tu-nhien', 'Sông núi, địa danh và môi trường')
ON CONFLICT (slug) DO NOTHING;

-- Sample book 1
INSERT INTO books (title, source_type, source_ref, grade_id, topic_id, description, status) VALUES
  ('[MẪU] Quê hương Tuyên Quang - Lớp 4', 'nguon', 'Bản in "Giáo dục địa phương lớp 4", trang 3-10 (đối chiếu khi nhập thật)', 4,
    (SELECT id FROM topics WHERE slug = 'lich-su-truyen-thong'),
    'Bài học mẫu để kiểm thử trình đọc và quy trình duyệt.', 'da_xuat_ban')
ON CONFLICT DO NOTHING;

-- Sample book 2
INSERT INTO books (title, source_type, source_ref, grade_id, topic_id, description, status) VALUES
  ('[MẪU] Lễ hội Đền Thành Yên', 'hop_nhat', 'Hợp nhất từ hai bộ học liệu - cần đối chiếu', 4,
    (SELECT id FROM topics WHERE slug = 'van-hoa-le-hoi'),
    'Nội dung hợp nhất mẫu, đang chờ biên tập đối chiếu.', 'cho_duyet')
ON CONFLICT DO NOTHING;

-- Pages for book 1
INSERT INTO pages (book_id, page_no, title, content, status, needs_review)
SELECT
  (SELECT id FROM books WHERE title = '[MẪU] Quê hương Tuyên Quang - Lớp 4'),
  1, 'Mở đầu: Vùng đất Tuyên Quang',
  '[{"type":"paragraph","text":"Đây là TRANG MẪU phục vụ kiểm thử hệ thống. Nội dung thật sẽ được nhập từ học liệu đã đối chiếu."},{"type":"callout","text":"Điểm cần kiểm tra: chưa đối chiếu với bản in gốc."}]'::jsonb,
  'da_xuat_ban', true
WHERE NOT EXISTS (
  SELECT 1 FROM pages p
  JOIN books b ON b.id = p.book_id
  WHERE b.title = '[MẪU] Quê hương Tuyên Quang - Lớp 4' AND p.page_no = 1
);

INSERT INTO pages (book_id, page_no, title, content, status, needs_review)
SELECT
  (SELECT id FROM books WHERE title = '[MẪU] Quê hương Tuyên Quang - Lớp 4'),
  2, 'Sông Lô và núi Tanyen',
  '[{"type":"paragraph","text":"Trang mẫu thứ hai - trình bày khối văn bản, hình ảnh và bản đồ."}]'::jsonb,
  'da_xuat_ban', false
WHERE NOT EXISTS (
  SELECT 1 FROM pages p
  JOIN books b ON b.id = p.book_id
  WHERE b.title = '[MẪU] Quê hương Tuyên Quang - Lớp 4' AND p.page_no = 2
);

-- Sample place
INSERT INTO places (name, lat, lng, address, verified, description)
VALUES ('Thành Tuyên Quang (mẫu)', 21.8298, 105.4609, 'TP. Tuyên Quang - CHƯA KIỂM CHỨNG', false, 'Tọa độ mẫu, cần xác minh trước khi dùng thật.')
ON CONFLICT DO NOTHING;

-- Sample question
INSERT INTO questions (book_id, page_id, question, answer, explanation, source, status)
SELECT
  (SELECT id FROM books WHERE title = '[MẪU] Quê hương Tuyên Quang - Lớp 4'),
  (SELECT id FROM pages WHERE book_id = (SELECT id FROM books WHERE title = '[MẪU] Quê hương Tuyên Quang - Lớp 4') AND page_no = 1),
  'Câu hỏi mẫu: Trang này dùng để kiểm thử gì?', 'Kiểm thử trình đọc và ngân hàng câu hỏi.',
  'Giải thích mẫu.', 'Dữ liệu mẫu - không dùng cho giảng dạy', 'da_duyet'
WHERE NOT EXISTS (
  SELECT 1 FROM questions q
  WHERE q.question = 'Câu hỏi mẫu: Trang này dùng để kiểm thử gì?'
);

-- Home page sections
INSERT INTO home_sections (type, title, subtitle, body, sort_no, visible)
VALUES
  ('hero', 'Giáo dục địa phương Tuyên Quang', 'Thư viện học liệu số — sách theo lớp 1–12, bản đồ di sản, ngân hàng câu hỏi',
    '{"description":"Đọc mọi lúc trên mọi thiết bị"}'::jsonb, 0, true),
  ('grades', 'Chọn lớp để bắt đầu', 'Tài liệu giáo dục địa phương cho từng khối lớp',
    '{"grades":[1,2,3,4,5,6,7,8,9,10,11,12]}'::jsonb, 1, true),
  ('stats', 'Học liệu số Tuyên Quang', NULL,
    '{"stats":[{"label":"Sách","value":"12+"},{"label":"Lớp học","value":"12"},{"label":"Chủ đề","value":"3"},{"label":"Bài đọc","value":"24+"}]}'::jsonb, 2, true),
  ('features', 'Tính năng nổi bật', NULL,
    '{"features":[{"icon":"book","title":"Thư viện sách","text":"Sách điện tử theo lớp 1–12 với trình đọc tương tác."},{"icon":"map","title":"Bản đồ di sản","text":"Địa danh lịch sử và văn hóa trên bản đồ tương tác."},{"icon":"question","title":"Ngân hàng câu hỏi","text":"Câu hỏi luyện tập gắn với từng bài học."},{"icon":"shield","title":"Kiểm duyệt nội dung","text":"Quy trình duyệt: nháp → chờ duyệt → đã duyệt → xuất bản."}]}'::jsonb, 3, true),
  ('cta', 'Khám phá thư viện', 'Mở thư viện học liệu số và bắt đầu đọc ngay',
    '{"buttonText":"Vào thư viện","buttonLink":"/thu-vien"}'::jsonb, 4, true)
ON CONFLICT DO NOTHING;
