-- Tính năng mới: bảng settings (khoá AI + bộ nhận diện), chỉ mục tìm địa danh.
-- Chạy được nhiều lần (an toàn).

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(64) NOT NULL PRIMARY KEY,
  `value` LONGTEXT NULL,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (`key`, `value`) VALUES
  ('ai_base_url', 'https://api.openai.com/v1'),
  ('ai_model', 'gpt-4o-mini'),
  ('ai_timeout', '90'),
  ('brand_name', 'Giaoducdiaphuong.com'),
  ('brand_initials', 'GD'),
  ('brand_tagline', 'Giáo dục địa phương'),
  ('brand_primary', '#0F3DBA'),
  ('brand_accent', '#E04A35'),
  ('brand_shape', 'rounded')
ON DUPLICATE KEY UPDATE `value` = `value`;
