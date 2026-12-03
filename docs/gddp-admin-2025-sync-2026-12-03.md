# Đối chiếu địa danh GDĐP – ngày 03/12/2026

## Phạm vi và căn cứ
- Nguồn: bảng tổng hợp 81 mục của lượt rà soát 143 bài thuộc lớp 1–12.
- Căn cứ pháp lý: Nghị quyết 1684/NQ-UBTVQH15 (https://xaydungchinhsach.chinhphu.vn/toan-van-nghi-quyet-so-1684-nq-ubtvqh15-sap-xep-cac-dvhc-cap-xa-cua-tinh-tuyen-quang-nam-2025-119250616211706973.htm).
- Bảng dữ liệu nội bộ: `inc/administrative_2025.json`.
- Sửa trực tiếp các trường `lesson.json` khi xác định rõ đơn vị hành chính mới; giữ nguyên số liệu lịch sử, danh xưng di tích và nguồn ảnh.
- Đã đối chiếu ngân hàng câu hỏi `practice-bank.json` của các bài thay đổi; không có cụm địa danh thuộc tập thay thế nêu trên trong các ngân hàng được kiểm tra.

## Phân loại xử lý
- **Đã chỉnh sửa**: các chú thích ảnh và đoạn bài có địa danh cũ được đối chiếu chắc chắn (xã/phường sáp nhập toàn bộ), bao gồm các trường hợp tên cũ giữ trong ngoặc, tên mới đặt trước.
- **Giữ nguyên**: nội dung vốn đã có chú thích địa danh mới, các tên tác phẩm, lễ hội, di tích, tài liệu được dẫn và số liệu thuộc mốc lịch sử.
- **Chưa tự động thay**: địa điểm cụ thể thuộc các xã/phường bị chia phần hoặc thiếu chứng cứ tọa độ: đình Giếng Tanh (Kim Phú cũ), nhà Cao Lan (Kim Phú cũ), các địa điểm trong phường Quang Trung cũ, xã Thái Bình cũ; các vị trí ảnh chưa có căn cứ như hồ Pải Lủng, Kỳ Đài, ảnh Kim Liên; tên cơ sở trường học hiện nay; địa giới tuyến đường/QL/ĐT và hình ảnh PDF/Word cần xác minh riêng.

## Lưu ý bàn giao
Việc cập nhật tệp `lesson.json` không tự động làm thay đổi các bản học liệu PDF/Word gốc, dữ liệu biên tập trong cơ sở dữ liệu quản trị hoặc nội dung đã lưu bộ nhớ đệm trên máy chủ. Không coi danh sách 81 mục là 81 lỗi cần sửa: nhiều mục có trạng thái giữ nguyên, cần xác minh. Chỉ công bố đã đồng bộ website sau khi kiểm tra bản triển khai và dữ liệu quản trị thực tế.
