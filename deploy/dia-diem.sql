-- Nạp 20 địa danh hay gặp trong sách + tên gọi khác (bí danh) để tạo link bản đồ.
-- Chạy nhiều lần vẫn an toàn: chỉ thêm địa danh chưa có và điền bí danh còn trống,
-- không sửa toạ độ; bí danh của 20 địa danh chuẩn được đặt lại theo file này.
SET NAMES utf8mb4;

-- 1. Thêm cột aliases nếu database chưa có
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='places' AND COLUMN_NAME='aliases');
SET @s := IF(@c=0, 'ALTER TABLE `places` ADD COLUMN `aliases` TEXT NULL', 'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Thành phố Tuyên Quang', 21.8236, 105.214, 'Toạ độ trung tâm (ước tính)', 'TP Tuyên Quang, Tuyên Quang', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Thành phố Tuyên Quang');
UPDATE `places` SET `aliases`='TP Tuyên Quang, Tuyên Quang' WHERE `name`='Thành phố Tuyên Quang';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Tân Trào', 21.7833, 105.3667, 'Toạ độ trung tâm (ước tính)', 'ATK Tân Trào', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Tân Trào');
UPDATE `places` SET `aliases`='ATK Tân Trào' WHERE `name`='Tân Trào';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Chiêm Hóa', 22.15, 105.2833, 'Toạ độ trung tâm (ước tính)', 'Chiêm Hoá, huyện Chiêm Hóa, vùng Chiêm Hóa', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Chiêm Hóa');
UPDATE `places` SET `aliases`='Chiêm Hoá, huyện Chiêm Hóa, vùng Chiêm Hóa' WHERE `name`='Chiêm Hóa';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Na Hang', 22.3489, 105.3742, 'Toạ độ trung tâm (ước tính)', 'Nà Hang, huyện Na Hang, vùng Na Hang, hồ Na Hang', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Na Hang');
UPDATE `places` SET `aliases`='Nà Hang, huyện Na Hang, vùng Na Hang, hồ Na Hang' WHERE `name`='Na Hang';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Lâm Bình', 22.45, 105.2, 'Toạ độ trung tâm (ước tính)', 'huyện Lâm Bình, vùng Lâm Bình', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Lâm Bình');
UPDATE `places` SET `aliases`='huyện Lâm Bình, vùng Lâm Bình' WHERE `name`='Lâm Bình';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Thành phố Hà Giang', 22.8233, 104.9836, 'Toạ độ trung tâm (ước tính)', 'Hà Giang, TP Hà Giang, phường Hà Giang', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Thành phố Hà Giang');
UPDATE `places` SET `aliases`='Hà Giang, TP Hà Giang, phường Hà Giang' WHERE `name`='Thành phố Hà Giang';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Đồng Văn', 23.2784, 105.3603, 'Toạ độ trung tâm (ước tính)', 'huyện Đồng Văn, vùng Đồng Văn, cao nguyên Đồng Văn', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Đồng Văn');
UPDATE `places` SET `aliases`='huyện Đồng Văn, vùng Đồng Văn, cao nguyên Đồng Văn' WHERE `name`='Đồng Văn';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Lũng Cú', 23.3644, 105.3144, 'Toạ độ trung tâm (ước tính)', 'xã Lũng Cú, Cột cờ Lũng Cú', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Lũng Cú');
UPDATE `places` SET `aliases`='xã Lũng Cú, Cột cờ Lũng Cú' WHERE `name`='Lũng Cú';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Mèo Vạc', 23.1625, 105.4125, 'Toạ độ trung tâm (ước tính)', 'huyện Mèo Vạc, vùng Mèo Vạc', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Mèo Vạc');
UPDATE `places` SET `aliases`='huyện Mèo Vạc, vùng Mèo Vạc' WHERE `name`='Mèo Vạc';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Quản Bạ', 23.0497, 105.0017, 'Toạ độ trung tâm (ước tính)', 'huyện Quản Bạ, vùng Quản Bạ', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Quản Bạ');
UPDATE `places` SET `aliases`='huyện Quản Bạ, vùng Quản Bạ' WHERE `name`='Quản Bạ';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Yên Minh', 23.1236, 105.1764, 'Toạ độ trung tâm (ước tính)', 'huyện Yên Minh, vùng Yên Minh', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Yên Minh');
UPDATE `places` SET `aliases`='huyện Yên Minh, vùng Yên Minh' WHERE `name`='Yên Minh';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Bắc Mê', 22.75, 105.3333, 'Toạ độ trung tâm (ước tính)', 'huyện Bắc Mê, vùng Bắc Mê', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Bắc Mê');
UPDATE `places` SET `aliases`='huyện Bắc Mê, vùng Bắc Mê' WHERE `name`='Bắc Mê';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Vị Xuyên', 22.6667, 104.9833, 'Toạ độ trung tâm (ước tính)', 'huyện Vị Xuyên, vùng Vị Xuyên', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Vị Xuyên');
UPDATE `places` SET `aliases`='huyện Vị Xuyên, vùng Vị Xuyên' WHERE `name`='Vị Xuyên';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Hoàng Su Phì', 22.7333, 104.6833, 'Toạ độ trung tâm (ước tính)', 'huyện Hoàng Su Phì, vùng Hoàng Su Phì', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Hoàng Su Phì');
UPDATE `places` SET `aliases`='huyện Hoàng Su Phì, vùng Hoàng Su Phì' WHERE `name`='Hoàng Su Phì';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Xín Mần', 22.6667, 104.5167, 'Toạ độ trung tâm (ước tính)', 'huyện Xín Mần, vùng Xín Mần', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Xín Mần');
UPDATE `places` SET `aliases`='huyện Xín Mần, vùng Xín Mần' WHERE `name`='Xín Mần';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Quang Bình', 22.3833, 104.6333, 'Toạ độ trung tâm (ước tính)', 'huyện Quang Bình, vùng Quang Bình', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Quang Bình');
UPDATE `places` SET `aliases`='huyện Quang Bình, vùng Quang Bình' WHERE `name`='Quang Bình';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Bắc Quang', 22.4833, 104.8667, 'Toạ độ trung tâm (ước tính)', 'huyện Bắc Quang, vùng Bắc Quang', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Bắc Quang');
UPDATE `places` SET `aliases`='huyện Bắc Quang, vùng Bắc Quang' WHERE `name`='Bắc Quang';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Sơn Dương', 21.6989, 105.4072, 'Toạ độ trung tâm (ước tính)', 'huyện Sơn Dương, vùng Sơn Dương', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Sơn Dương');
UPDATE `places` SET `aliases`='huyện Sơn Dương, vùng Sơn Dương' WHERE `name`='Sơn Dương';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Yên Sơn', 21.8833, 105.2833, 'Toạ độ trung tâm (ước tính)', 'huyện Yên Sơn, vùng Yên Sơn', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Yên Sơn');
UPDATE `places` SET `aliases`='huyện Yên Sơn, vùng Yên Sơn' WHERE `name`='Yên Sơn';
INSERT INTO `places` (`name`,`lat`,`lng`,`address`,`aliases`,`verified`)
SELECT 'Hàm Yên', 22.05, 105.0167, 'Toạ độ trung tâm (ước tính)', 'huyện Hàm Yên, vùng Hàm Yên', 0
WHERE NOT EXISTS (SELECT 1 FROM `places` WHERE `name`='Hàm Yên');
UPDATE `places` SET `aliases`='huyện Hàm Yên, vùng Hàm Yên' WHERE `name`='Hàm Yên';

-- Kiểm tra: SELECT id, name, aliases FROM places ORDER BY id;
