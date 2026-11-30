# Giáo dục địa phương Tuyên Quang

Nền tảng học liệu số giáo dục địa phương Tuyên Quang — sách theo lớp 1–12,
bản đồ di sản, ngân hàng câu hỏi.

## Công nghệ

- **Frontend:** React + Vite + TypeScript + Tailwind CSS
- **Backend:** Supabase (database, auth, RLS)
- **Font:** Be Vietnam Pro

## Phát triển

```bash
npm install
npm run dev      # chạy local ở port 5173
npm run build    # build production → thư mục dist/
```

## Deploy lên cPanel

1. Chạy `npm run build` trên máy local.
2. Tải toàn bộ nội dung trong thư mục `dist/` lên cPanel
   (vào File Manager → `public_html/` hoặc subdomain).
3. Đảm bảo file `.htaccess` nằm cùng thư mục với `index.html`
   (file này đã có trong `dist/` sau khi build).
4. Truy cập `giaoducdiaphuong.com` — trang web sẽ chạy.

### Lưu ý

- **Không cần Node.js trên cPanel** — chỉ cần upload thư mục `dist/`.
- File `.htaccess` đảm bảo React Router hoạt động đúng trên Apache
  (các route như `/thu-vien`, `/admin` sẽ không bị 404).
- Biến môi trường (`VITE_SUPABASE_URL`, `VITE_SUPABASE_ANON_KEY`)
  đã được nhúng vào code khi build, không cần cấu hình thêm trên cPanel.

## Cấu trúc

```
src/
  components/     — header, footer, aurora background, protected route
  lib/            — supabase client, types, auth context
  pages/          — trang công khai (Home, Library, BookReader, Places, Practice)
  pages/admin/    — khu quản trị (Dashboard, Books, Pages, Questions, Places, Home, Users, Audit)
```

## Tính năng

### Trang công khai
- Trang chủ với bộ chọn lớp 1–12, sách nổi bật, thống kê
- Thư viện học liệu: lọc theo lớp, chủ đề, loại nguồn, trạng thái; sắp xếp; tìm kiếm
- Trình đọc sách: mục lục, chuyển trang, khối nội dung, câu hỏi luyện tập
- Bản đồ di sản: danh sách địa danh, trạng thái kiểm chứng
- Học tập: ngân hàng câu hỏi, lọc theo lớp

### Khu quản trị
- Đăng nhập / đăng ký (Supabase Auth)
- Tổng quan: thống kê, sách gần đây, chờ duyệt, lịch sử
- Quản lý học liệu: CRUD sách, quy trình duyệt (nháp → chờ duyệt → đã duyệt → xuất bản)
- Soạn bài: trình soạn khối, sắp xếp trang, đánh dấu cần kiểm tra
- Ngân hàng câu hỏi: CRUD, liên kết sách
- Địa danh: CRUD, tọa độ, kiểm chứng
- Nội dung trang chủ: quản lý section, sắp xếp, ẩn/hiện
- Tài khoản & quyền: admin / biên tập / kiểm duyệt
- Lịch sử thao tác: audit log phân trang
