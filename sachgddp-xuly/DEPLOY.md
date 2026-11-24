# HƯỚNG DẪN DEPLOY LÊN WEB THẬT (cPanel) — SÁCH HỢP NHẤT LỚP 6–12

## Phần 1. Code + ảnh (anh chạy lệnh quen thuộc trên Terminal cPanel)

```bash
cd /home/capnachi/repositories/giaoducdiaphuong && git pull && cp -R public/. /home/capnachi/giaoducdiaphuong.com/ && cp -R admin/. /home/capnachi/giaoducdiaphuong.com/admin/ && cp -R assets /home/capnachi/giaoducdiaphuong.com/
```

⚠️ Trước khi chạy, code + ảnh phải đã được push lên GitHub `main`. Tôi sẽ xác nhận trong chat khi đã push.

**KHÔNG chép `config/config.php`** — giữ nguyên thông số DB thật trên server (như đã thống nhất).

## Phần 2. Nạp nội dung 7 sách hợp nhất vào DB trên cPanel (1 lệnh)

Tôi gói tất cả thành 1 file: `deploy/sach-hop-nhat.sql` (tạo book 6,7,8,9,10,11,12 hợp nhất + toàn bộ pages).
Trên Terminal cPanel, chạy:

BƯỚC BẮT BUỘC TRƯỚC TIÊN — đổi charset các bảng sang utf8mb4 (bảng trên server đang là latin1 nên tiếng Việt bị hỏng thành "?"; lỗi này đã xác minh và tái hiện trên bản giả lập DB server):

```bash
mysql -u <USER_DB> -p <TEN_DB> < /home/capnachi/deploy/fix-charset.sql
```

Sau đó nạp nội dung:

```bash
mysql -u <USER_DB> -p <TEN_DB> --default-character-set=utf8mb4 < /home/capnachi/deploy/sach-hop-nhat.sql
```

(thay `<USER_DB>`, `<TEN_DB>` bằng thông số thật trong `config/config.php` trên server; lệnh sẽ hỏi mật khẩu DB anh đã đặt.)

File SQL này chạy nhiều lần không sinh trùng (mỗi đầu file có xoá sách hợp nhất cũ theo tên trước khi insert — idempotent cho riêng sách hợp nhất, KHÔNG đụng dữ liệu khác). Nếu đã nạp sach-hop-nhat.sql TRƯỚC khi chạy fix-charset thì dữ liệu "?" đã hỏng trong DB: phải chạy fix-charset rồi nạp LẠI sach-hop-nhat.sql một lần nữa.

## Phần 3. Kiểm tra sau deploy

1. Mở website → Thư viện → thấy 7 sách "bản hợp nhất" lớp 6–12.
2. Mở thử lớp 6, trang 4 (Vị trí địa lí): phải thấy "124 đơn vị hành chính cấp xã".
3. Đăng nhập admin → kiểm tra nhãn "cần đối chiếu" trên các bài từ OCR.

## Ghi chú

- Các bài lấy từ OCR (lớp 7 phần HG, lớp 8, lớp 9 phần HG, lớp 11 phần TQ) có cờ `needs_review=1` — hiện nhãn "cần đối chiếu" trong web.
- Địa danh đã đổi theo NQ 1684/NQ-UBTVQH15 (124 xã/phường) và NQ 202/2025/QH15; số liệu hiện tại: 13.795,50 km², 1.865.270 người.
- File này và toàn bộ dữ liệu trung gian nằm ở thư mục `sachgddp-xuly/` (không đẩy lên git trừ khi anh yêu cầu).
