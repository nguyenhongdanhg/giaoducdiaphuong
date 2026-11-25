-- Gắn ảnh bìa sách theo lớp (chạy idempotent được, an toàn khi chạy lại)
-- Sau khi chạy: cp -R assets /home/capnachi/giaoducdiaphuong.com/
UPDATE books SET cover_image='/assets/img/bia/lop6.svg'  WHERE grade_id=6;
UPDATE books SET cover_image='/assets/img/bia/lop7.svg'  WHERE grade_id=7;
UPDATE books SET cover_image='/assets/img/bia/lop8.svg'  WHERE grade_id=8;
UPDATE books SET cover_image='/assets/img/bia/lop9.svg'  WHERE grade_id=9;
UPDATE books SET cover_image='/assets/img/bia/lop10.svg' WHERE grade_id=10;
UPDATE books SET cover_image='/assets/img/bia/lop11.svg' WHERE grade_id=11;
UPDATE books SET cover_image='/assets/img/bia/lop12.svg' WHERE grade_id=12;
-- Sách chưa thuộc lớp nào: bỏ bìa rỗng để dùng bìa mặc định
UPDATE books SET cover_image=NULL WHERE grade_id IS NULL OR grade_id=0;
