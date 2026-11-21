# Giáo dục địa phương — Nền tảng sách điện tử tương tác (Tuyên Quang)

Nền tảng PHP/MySQL cho sách điện tử giáo dục địa phương, lớp 1–12, chạy trên cPanel.

> ⚠️ Dữ liệu hiện tại là **dữ liệu mẫu** để kiểm thử. Nội dung học liệu thật phải được
> đối chiếu với nguồn gốc (sách, phiên bản, trang) và đi qua quy trình duyệt trước khi xuất bản.

## Tính năng (giai đoạn 1)
- Trang chủ: chọn lớp 1–12, sách nổi bật
- Thư viện sách: tìm kiếm, lọc theo lớp, phân biệt **tài liệu nguồn** / **nội dung hợp nhất**
- Trình đọc: mục lục, chuyển trang, hiển thị media, đánh dấu nội dung "cần kiểm tra"
- Khu quản trị: đăng nhập, quy trình duyệt **nháp → chờ duyệt → đã duyệt → xuất bản**
- Lịch sử thao tác (audit log), lưu phiên bản sách (book_versions)

## Cấu trúc
```
config/config.php   — cấu hình DB, hàm chung
public/             — trang chủ, thư viện, trình đọc
admin/              — khu quản trị
sql/schema.sql      — cấu trúc cơ sở dữ liệu
sql/seed.sql        — dữ liệu mẫu (không phải học liệu thật)
assets/             — CSS, JS, hình ảnh
storage/uploads/    — media tải lên
```

## Cài đặt trên cPanel
1. Tạo database MySQL trong cPanel, ghi lại tên DB, user, mật khẩu.
2. Tải mã nguồn lên `public_html/` (hoặc tạo subdomain).
3. Import `sql/schema.sql` rồi `sql/seed.sql` qua phpMyAdmin.
4. Sửa `config/config.php` với thông tin DB thật (hoặc đặt biến môi trường).
5. Đảm bảo PHP ≥ 8.0, bật extension `pdo_mysql`.
6. Truy cập tên miền — trang chủ chạy ngay; vào `/admin/` để đăng nhập
   (tài khoản mẫu `admin / matkhau1` — **đổi mật khẩu ngay**).

## Lộ trình tiếp theo
- Bộ soạn thảo kéo-thả theo khối
- Bản đồ địa điểm (tọa độ đã kiểm chứng)
- Ngân hàng câu hỏi + luyện tập
- Trợ lý AI trên học liệu đã duyệt
- Upload media, xuất bản đã kiểm duyệt với phiên bản hóa đầy đủ
