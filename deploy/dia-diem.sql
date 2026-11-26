-- Nạp 17 địa danh hay gặp trong sách để tạo link bản đồ khi bấm vào địa danh.
-- Chạy nhiều lần vẫn an toàn: chỉ thêm địa danh chưa có, không sửa/xoá dữ liệu cũ.
SET NAMES utf8mb4;

INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Thành phố Tuyên Quang', 21.8236, 105.214, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Thành phố Tuyên Quang');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Tân Trào', 21.7833, 105.3667, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Tân Trào');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Chiêm Hóa', 22.15, 105.2833, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Chiêm Hóa');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Na Hang', 22.3489, 105.3742, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Na Hang');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Lâm Bình', 22.45, 105.2, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Lâm Bình');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Thành phố Hà Giang', 22.8233, 104.9836, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Thành phố Hà Giang');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Đồng Văn', 23.2784, 105.3603, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Đồng Văn');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Lũng Cú', 23.3644, 105.3144, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Lũng Cú');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Mèo Vạc', 23.1625, 105.4125, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Mèo Vạc');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Quản Bạ', 23.0497, 105.0017, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Quản Bạ');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Yên Minh', 23.1236, 105.1764, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Yên Minh');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Bắc Mê', 22.75, 105.3333, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Bắc Mê');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Vị Xuyên', 22.6667, 104.9833, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Vị Xuyên');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Hoàng Su Phì', 22.7333, 104.6833, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Hoàng Su Phì');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Xín Mần', 22.6667, 104.5167, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Xín Mần');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Quang Bình', 22.3833, 104.6333, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Quang Bình');
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`verified`,`description`)
SELECT 'Bắc Quang', 22.4833, 104.8667, 'Toạ độ trung tâm (ước tính)', 0, NULL
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name` = 'Bắc Quang');

-- Kiểm tra: SELECT id, name, lat, lng FROM places ORDER BY id;
