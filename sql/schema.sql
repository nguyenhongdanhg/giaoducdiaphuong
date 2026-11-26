-- Nền tảng sách điện tử giáo dục địa phương Tuyên Quang
-- Charset utf8mb4, engine InnoDB

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin','bien_tap','kiem_duyet') NOT NULL DEFAULT 'bien_tap',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE grades (
  id TINYINT PRIMARY KEY,          -- 1..12
  name VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE topics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(200) NOT NULL UNIQUE,
  description TEXT
) ENGINE=InnoDB;

CREATE TABLE books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  source_type ENUM('nguon','hop_nhat') NOT NULL DEFAULT 'hop_nhat', -- tài liệu nguồn vs nội dung hợp nhất
  source_ref VARCHAR(300) DEFAULT NULL,   -- đối chiếu: sách / phiên bản / trang nguồn
  grade_id TINYINT NULL,
  topic_id INT NULL,
  cover_image VARCHAR(255) DEFAULT NULL,
  description TEXT,
  status ENUM('nhap','cho_duyet','da_duyet','da_xuat_ban') NOT NULL DEFAULT 'nhap',
  created_by INT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (grade_id) REFERENCES grades(id),
  FOREIGN KEY (topic_id) REFERENCES topics(id),
  FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE book_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  snapshot LONGTEXT NOT NULL,      -- JSON toàn bộ nội dung tại thời điểm lưu
  note VARCHAR(300),
  created_by INT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  page_no INT NOT NULL,
  title VARCHAR(200),
  content LONGTEXT,               -- nội dung dạng khối JSON
  status ENUM('nhap','cho_duyet','da_duyet','da_xuat_ban') NOT NULL DEFAULT 'nhap',
  needs_review TINYINT(1) DEFAULT 0,  -- đánh dấu "chưa rõ, cần kiểm tra"
  FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
  UNIQUE KEY uq_book_page (book_id, page_no)
) ENGINE=InnoDB;

CREATE TABLE media (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NULL,
  page_id INT NULL,
  type ENUM('image','video','audio') NOT NULL,
  url VARCHAR(500) NOT NULL,
  caption VARCHAR(300),
  source VARCHAR(300),            -- nguồn / ghi công
  is_original TINYINT(1) DEFAULT 1,   -- phân biệt phần bổ sung với nguyên bản
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
  FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE places (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  lat DECIMAL(10,7) NOT NULL,
  lng DECIMAL(10,7) NOT NULL,
  address VARCHAR(300),
  aliases TEXT,                     -- tên gọi khác, cách nhau bởi dấu phẩy (cũng gắn link bản đồ)
  verified TINYINT(1) DEFAULT 0,  -- tọa độ đã kiểm chứng chưa
  description TEXT
) ENGINE=InnoDB;

CREATE TABLE page_places (
  page_id INT NOT NULL,
  place_id INT NOT NULL,
  PRIMARY KEY (page_id, place_id),
  FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
  FOREIGN KEY (place_id) REFERENCES places(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NULL,
  page_id INT NULL,
  question TEXT NOT NULL,
  answer TEXT NOT NULL,
  explanation TEXT,
  source VARCHAR(300),
  status ENUM('nhap','cho_duyet','da_duyet') NOT NULL DEFAULT 'nhap',
  FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
  FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE home_sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(30) NOT NULL,      -- banner|hero|film|stats|grades|books|video|features|quote|cta|html
  title VARCHAR(500) DEFAULT NULL,
  subtitle TEXT,
  body LONGTEXT,                  -- JSON/JSON-lines tuỳ loại; type=html: HTML tự do
  image VARCHAR(500) DEFAULT NULL,
  video_url VARCHAR(500) DEFAULT NULL,
  link_url VARCHAR(500) DEFAULT NULL,
  link_text VARCHAR(200) DEFAULT NULL,
  sort_no INT NOT NULL DEFAULT 0,
  visible TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(100) NOT NULL,
  entity VARCHAR(50) NOT NULL,
  entity_id INT NULL,
  detail TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO grades (id, name) VALUES
 (1,'Lớp 1'),(2,'Lớp 2'),(3,'Lớp 3'),(4,'Lớp 4'),(5,'Lớp 5'),(6,'Lớp 6'),
 (7,'Lớp 7'),(8,'Lớp 8'),(9,'Lớp 9'),(10,'Lớp 10'),(11,'Lớp 11'),(12,'Lớp 12');
