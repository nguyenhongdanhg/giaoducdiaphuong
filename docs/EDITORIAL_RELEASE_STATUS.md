# Tiến độ biên tập học liệu

Cập nhật: 01/12/2026.

Các trạng thái dưới đây phản ánh độ phủ và kiểm tra kĩ thuật, không thay thế nghiệm thu chuyên môn. Giữ nguyên sách scan/HTML gốc để đối chiếu. Nội dung tổng hợp dùng nhãn “Nội dung tổng hợp (Tham khảo)”.

| Khối | Bài số kiểm thử | Đơn vị nội dung nguồn đã bao phủ | Tổng đơn vị nguồn | Trạng thái |
|---|---:|---:|---:|---|
| 1 | 8 | 15 | 15 | Đủ phạm vi kiểm thử |
| 2 | 12 | 15 | 15 | Đủ phạm vi kiểm thử |
| 3 | 10 | 15 | 15 | Đủ phạm vi kiểm thử |
| 4 | 13 | 14 | 14 | Đủ phạm vi kiểm thử |
| 5 | 14 | 14 | 14 | Đủ phạm vi kiểm thử |
| 6 | 16 | 19 | 19 | Đủ phạm vi kiểm thử |
| 7 | 15 | 19 | 19 | Đủ phạm vi kiểm thử |
| 8 | 16 | 20 | 20 | Đủ phạm vi kiểm thử |
| 9 | 13 | 17 | 17 | Đủ phạm vi kiểm thử |
| 10 | 7 | 11 | 15 | Đang biên tập kiểm thử |
| 11 | 3 bản chờ duyệt | 3 | 13 | Còn 10 đơn vị chưa biên tập |
| 12 | 1 bài mẫu và 3 bản chờ duyệt | 6 | 14 | Còn 8 đơn vị chưa biên tập |

## Đợt lớp 4–6

- Lớp 4: 13 bài, 133 hình cắt, 28 câu luyện tập.
- Lớp 5: 14 bài, 136 hình cắt, 29 câu luyện tập.
- Lớp 6: 16 bài, 155 hình cắt, 33 câu luyện tập.
- Câu hỏi có chọn một, nhiều lựa chọn, đúng/sai, ghép, thứ tự và nhận diện ảnh; câu hỏi mở tách khỏi chấm tự động.
- Bài nộp có yêu cầu và tiêu chí; chưa xác nhận triển khai MySQL trên hosting thực tế.
- Từng lớp có hồ sơ GRADE*_SOURCE_REVIEW.json ghi nguồn, SHA256, điều chỉnh phạm vi trang và điểm còn cần đối chiếu.
- Tên xã/phường mới chỉ gán khi có căn cứ; không thay cả huyện cũ bằng xã cùng tên. Số liệu giữ năm, phạm vi, không cộng cơ học.
- Các bản văn học được tóm tắt, dẫn trang để đọc bản nguồn; ảnh là hình cắt riêng, có trang PDF và vùng cắt.

## Phát hành và triển khai

Registry và releases.json là cổng kích hoạt kĩ thuật. Không đánh dấu đủ một khối nếu thiếu đơn vị nguồn. Việc có commit trên GitHub không chứng minh webroot hosting đã cập nhật. Cần xác minh Pull/Deploy và kiểm thử trang, bài nộp trên môi trường thật trước khi ghi đã triển khai.

Không đưa toàn bộ PDF, OCR hoặc kho sách nguồn vào thay đổi này.


## Lớp 7 – hoàn tất biên tập kiểm thử ngày 29/11/2026

15 bài, đủ 19/19 đơn vị nguồn, 117 ảnh crop và 33 câu hỏi tương tác; giữ các hoạt động mở, bảng, bản đồ lịch sử, thực hành và bài nộp. Các chỗ mâu thuẫn, dữ liệu chưa xác minh ghi riêng, không dùng làm đáp án chắc chắn. Xem GRADE7_SOURCE_REVIEW.json.

Đủ điều kiện mở lớp ở mức pilot_test; chưa nghiệm thu chuyên môn. Các lớp 8–11 và phần còn lại lớp 12 còn chờ biên tập. Đẩy GitHub không xác nhận đã triển khai hosting.


## Lớp 8 – đang biên tập

Đã biên tập kiểm thử hai bài: Nhạc cụ truyền thống và đời sống văn hoá (TQ8.1, PDF8–15, số in5–12) và Phong tục, tập quán và nếp sống văn minh (HG8.2, PDF12–17). Tổng17 ảnh crop,7 câu tương tác; giữ hoạt động đọc, bảng so sánh, thực hành, vận dụng và bài nộp. Chưa kích hoạt thay thế cả lớp8 (2/20 đơn vị nguồn). Hoạt động hôn nhân có đối chiếu Công báo, không chấm suy đoán hay yêu cầu tiết lộ đời tư.

Tiếp theo: TQ8.2 PDF16–24 về hoa văn trang phục, chưa đọc/biên tập. Các lớp9–11 và phần lớp12 còn thiếu vẫn chưa hoàn tất. Chưa xác nhận hosting. Xem GRADE8_SOURCE_REVIEW.json và EDITORIAL_CHECKPOINT.json.


### Lớp8: bổ sung hoa văn trang phục

TQ8.2 PDF16–24 (số in13–21): giữ năm nhóm ví dụ, kĩ thuật, vị trí, ý nghĩa, toàn bộ hoạt động đọc/thực hành/vận dụng;21 ảnh cắt riêng,4 câu tương tác. Đã đối chiếu scan và xem toàn bộ ảnh crop. Mốc ghi danh2019 giữ chờ quyết định gốc, không đưa vào đáp án. Tổng lớp8:3/20 đơn vị,3 bài,38 ảnh,11 câu; chưa mở phát hành cả lớp. Bảng đầu trang được đồng bộ trạng thái lớp7–8.

Tiếp theo đọc HG8.1 PDF5–11 và TQ8.3 PDF25–34 lịch sử, giữ phạm vi thời kì riêng. Lớp9–11 và phần còn lại lớp12 chưa hoàn tất; chưa kiểm chứng hosting.


### Lớp8: hợp nhất lịch sử

HG8.1 PDF5–11 và TQ8.3 PDF25–34 được đọc, đối chiếu sơ đồ/lược đồ/bảng và biên tập trong một bài lịch sử. Giữ phần riêng XVI–XVIII, chứng cứ từng vùng, các mốc lịch sử,8 ảnh/lược đồ/sơ đồ cắt riêng,4 câu luyện tập; hoạt động mở có tiêu chí giáo viên đánh giá. Các mâu thuẫn ghi chờ đối chiếu, không chấm tự động. Tổng hiện tại4 bài,5/20 đơn vị,46 hình,15 câu. Chưa kích hoạt cả lớp, chưa nghiệm thu chuyên môn, chưa kiểm chứng hosting.

Tiếp theo TQ8.4 PDF35–43 nhân vật lịch sử, HG8.3 PDF18–24 dân ca. Tác vụ theo giờ đã tắt theo yêu cầu; tiếp tục trực tiếp trong phiên làm việc.


### Lớp8: nhân vật và ca khúc

Thêm TQ8.4 (PDF35–43, số in32–40) với sáu hồ sơ nhân vật,7 ảnh,3 câu luyện tập; HG8.3 (PDF18–24) về tám ca khúc,6 ảnh,3 câu luyện tập. Đã đọc nguồn, xem scan, đối chiếu chú thích và ảnh crop. Các câu hỏi nguồn, bảng so sánh, nghe/hát, trình diễn, nghiên cứu di tích giữ theo điều kiện học liệu. Bản nhạc/lời ca đầy đủ giữ ở sách scan đối chiếu; không giả tệp nghe. Các mốc/tên gọi chưa chắc ghi chờ xác minh, không chấm tự động.

Hiện lớp8 có6 bài,7/20 đơn vị nguồn,59 ảnh,21 câu. Chưa mở phát hành cả lớp; chưa nghiệm thu chuyên môn hoặc kiểm chứng hosting. Tiếp theo HG8.4 về tự nhiên/tài nguyên và TQ8.5 nông–lâm–thuỷ sản; các lớp9–11 và bài12 còn lại tiếp tục chờ biên tập.


### Lớp8: tự nhiên và tài nguyên

HG8.4 PDF25–35 giữ ba vùng địa hình, khí hậu, các sông, bảy nhóm đất và toàn bảng, biểu đồ2021, sinh vật, khoáng sản cùng câu hỏi/báo cáo.8 hình cắt riêng gồm bản đồ đủ chú giải ở986×1306;3 câu luyện tập. Sai khác nội bộ nguồn và dữ liệu thiếu kì được ghi rõ, không làm đáp án tính toán. Tổng7 bài,8/20 đơn vị,67 hình,24 câu. Kiểm thử kĩ thuật không thay nghiệm thu chuyên môn; chưa kiểm chứng hosting.

Tiếp theo TQ8.5 PDF44–55, HG8.5 PDF36–41. Lịch theo giờ vẫn tắt theo yêu cầu.


### Lớp8: truyền thông du lịch và nông–lâm–thuỷ sản

HG8.5 PDF36–41:7 hình, danh mục31 điểm, bài viết, tờ gấp/video/hành trình mẫu, đóng vai và phiếu6 tiêu chí. Địa chỉ/danh hiệu trong nguồn không biến thành hiện trạng; lịch tour chỉ để học thiết kế. TQ8.5 PDF44–55:10 hình,3 bảng và3 chuỗi biểu đồ được đọc lại từ scan, bản đồ giữ đủ chú giải; phân biệt OCOP đề nghị và đã công nhận, dữ liệu cũ và hiện trạng.7 câu luyện tập mới, bài nộp riêng có giáo viên đánh giá.

Tổng lớp8:9 bài,10/20 đơn vị,84 hình,31 câu; cổng phát hành toàn lớp vẫn đóng. Kiểm thử nội dung, ảnh, payload đáp án và bố cục chung đạt; chưa nghiệm thu chuyên môn, chưa xác nhận hosting. Tiếp theo TQ8.6 công nghiệp và HG8.6/TQ8.7 cây trồng.


### Lớp8: công nghiệp và cây lâu năm/trải nghiệm nghề

TQ8.6 PDF56–62:6 hình, bảng GRDP giá hiện hành/cơ cấu/sản phẩm, ghép điều kiện nhiều đáp án hợp lí. HG8.6 PDF42–48 vàTQ8.7 PDF63–70: hợp nhất kiến thức chung, giữ riêng giống cây, nghề cam, bảng chè/cam/bưởi, thực hành và báo cáo;16 hình. Tham chiếu bảng chè và số bưởi2019 sửa theo scan; đơn vị điện, chứng nhận và giải thích sinh học chưa chắc không chấm tự động.

Hiện11 bài,13/20 đơn vị,106 hình,38 câu luyện tập. Kiểm thử kĩ thuật đạt, chưa mở toàn lớp hoặc nghiệm thu chuyên môn; chưa xác nhận hosting. Tiếp TQ8.8 lao động/đào tạo vàHG8.7 phòng tránh tệ nạn.


### Lớp8: lao động và phòng tránh tệ nạn

TQ8.8 PDF71–77:13 ảnh, bảng số liệu2021, ngành đào tạo, hồ sơ nghề, hội chợ mô phỏng và kế hoạch cá nhân. HG8.7 PDF49–54:4 ảnh, dữ liệu lịch sử, hoạt động trường học, bốn tình huống và truyền thông; bổ sung hướng dẫn Công an tỉnh Tuyên Quang29/5/2025 có nguồn. Bỏ diễn đạt kỳ thị, không suy kết người từ ảnh, không biến câu mở thành đáp án pháp lí/y khoa. Sai khác776/417 và kì số liệu không bị tự sửa.

Hiện13 bài,15/20 đơn vị,123 hình,46 câu luyện tập; kiểm thử kĩ thuật đạt, chưa mở toàn lớp hoặc nghiệm thu chuyên môn, chưa xác nhận hosting. Tiếp HG8.8 PDF55–62 vàTQ8.9 PDF78–85.


### Lớp 8: đủ đơn vị nguồn cho bản kiểm thử kĩ thuật

Hợp nhất truyền thống và đoàn kết (HG8.8/TQ8.9), giữ phần yêu nước, nhân ái, chính sách, dẫn chứng, câu chuyện và hoạt động riêng;9 hình. Hợp nhất khí hậu/thiên tai (HG8.9/TQ8.10), giữ hai phạm vi, bảng quan trắc, kịch bản có điều kiện, kế hoạch truyền thông và mô phỏng;17 hình. Bảo vệ môi trường (HG8.10) giữ2 hình, dữ kiện, thảo luận và dự án; đối chiếu chú giải khoa học và điều chỉnh thực hành chất thải nguy hại.

Đã kiểm tra boundary: TQ8.10 kết thúc PDF95, HG8.10 kết thúc PDF75; thuật ngữ/nguồn ảnh/thông tin xuất bản cuối sách không tính là bài còn thiếu. Sai khác dân số, hộ nghèo, mốc bảng khí hậu, kịch bản không bị tự điền hoặc chấm tự động.

Lớp8 đạt đủ20/20 đơn vị nguồn,16 bài,151 hình crop,59 câu luyện tập; chỉ mở phát hành thử sau kiểm thử nguồn/ảnh/đáp án/routing/bố cục. Chưa nghiệm thu chuyên môn và chưa kiểm chứng triển khai hosting. Bài mẫu12, người dùng, MySQL, lịch sử bài nộp và sách gốc giữ nguyên. Tiếp theo lớp9, rồi10–11 và phần12 còn lại; lịch tự động vẫn tắt.


### Lớp 9: ngôn ngữ và di sản phi vật thể

TQ9.1 PDF6–14 vàTQ9.2 PDF15–21 đã đọc, đối chiếu scan và cắt11 ảnh;8 câu luyện tập, đủ hoạt động đọc/thảo luận/viết/báo cáo. Sửa lỗi trích chữ Thọ Vực, Thượng Lâm, Thanh y từ bản in; không chuẩn hoá sai nhận định thanh điệu, phương ngữ hay hướng chữ. Bổ sung khảo sát Viện Ngôn ngữ học21/10/2026 có phạm vi, đối chiếu danh hiệu Cục Di sản văn hoá và địa danh có căn cứ; không dùng nghi lễ làm tuổi trưởng thành pháp lí.

Lớp9 mới2/17 đơn vị nguồn, chưa kích hoạt toàn lớp; lớp8 đã đủ phạm vi kiểm thử. Các lớp10–11 và phần12 còn lại chưa hoàn tất; hosting chưa kiểm chứng, lịch theo giờ vẫn tắt. Tiếp theo dịch vụ/chế biến gỗ, sau khi đọc trọn nguồn.


### Lớp 9: dịch vụ và chế biến gỗ

TQ9.5 PDF44–56:17 hình gồm2 biểu đồ,14 ảnh và bản đồ đủ chú giải904×1202; giữ các chuỗi số, bảng vận tải/du lịch, bản đồ và hoạt động quảng bá. TQ9.6 PDF57–64:6 ảnh,3 bảng, vai trò, điều kiện, khó khăn, chuỗi giá trị và hoạt động địa phương. Phân biệt công suất/sản lượng, doanh thu/kim ngạch, đơn vị và phạm vi; không điền năm thiếu hoặc tự tính lại bình quân giai đoạn từ3 năm chọn.

Đã kiểm thử nội dung/ảnh/đáp án/bố cục; lớp9 hiện4/17 đơn vị,4 bài,34 hình,16 câu luyện tập; chưa mở cả lớp. Tiếp theo cơ sở giáo dục nghề nghiệp và định hướng sauTHCS, đọc cảHG9.6/TQ9.7 trước hợp nhất. Hosting chưa kiểm chứng; không thay bài mẫu12 hoặc dữ liệu người dùng.


### Lớp 9: cơ sở đào tạo và hướng nghiệp

HG9.6 PDF66–73 và TQ9.7 PDF65–71 hợp nhất phần tìm hiểu cơ sở/ngành, giữ bảng ngành và liên kết, tiềm năng từng địa bàn, nghiên cứu hồ sơ, tham vấn, trải nghiệm, báo cáo và lựa chọn sau THCS. Đã đối chiếu trang cuối: chương HG tiếp theo bắt đầu PDF74; không bỏ đánh giá/vận dụng trang73.14 ảnh riêng,4 câu luyện tập; bảng và quy trình hoạt động là text.

Tên cơ sở, danh mục tuyển sinh, hạng lái xe, thu nhập/việc làm và số liệu tài nguyên thuộc bối cảnh nguồn, không xác nhận hiện trạng. Mâu thuẫn13/14 cơ sở,7 trung tâm/6 tên và tên trường khác nhau được ghi chờ xác minh, không chấm tự động. Mục tiêu du lịch2030 phân biệt kết quả. Lớp9 hiện5 bài,6/17 đơn vị,48 ảnh,20 câu; chưa mở toàn khối hoặc nghiệm thu chuyên môn. Giữ thay đổi quản trị đồng thời trên GitHub; hosting chưa kiểm chứng.


### Lớp 9: đời sống văn hoá và tri ân

HG9.7 PDF74–78 giữ năm nội dung, bảy phong trào, hai thông tin, hai tình huống và vận dụng;4 ảnh. TQ9.8 PDF72–76 giữ nhóm hoạt động, số liệu có kì/phạm vi, ý nghĩa, sơ đồ nhà trường, tình huống A–B và kế hoạch hỗ trợ tự nguyện;4 ảnh.8 câu luyện tập mới, câu mở do giáo viên nhận xét. Giữ “tăng28,16 triệu”, không biến thành mức thu nhập; không cộng người/gia đình/suất quà hoặc khẳng định mức hưởng hiện nay.

Đối chiếu NQ1684: Kim Quan→Tân Trào, Hoàng Khai→An Tường, Sủng Cháng→Thắng Mố; Khâu Vai/Quản Bạ còn tên nhưng phạm vi mới không thay thống kê cũ. Lớp9 hiện7 bài,8/17 đơn vị,56 ảnh,28 câu; chưa mở cả lớp, chưa nghiệm thu chuyên môn hoặc kiểm chứng hosting. Tiếp phòng chống mua bán người và môi trường, rồi các phần lịch sử/văn học/dân cư/kinh tế còn lại.


### Lớp 9: phòng chống mua bán người và môi trường

HG9.8 PDF79–82:3 ảnh, đủ trường hợp/quan điểm/tình huống; giữ dữ liệu2016–2020 và biện pháp trong nguồn, sửa diễn đạt quy lỗi/kỳ thị. Đối chiếu Công báo NĐ162/2025 và Bộ Công an29/6/2026 về111, bẫy tuyển dụng trên mạng, bảo vệ riêng tư; không dùng đầu số địa phương cũ chưa xác minh làm mặc định.

TQ9.9 PDF77–84:16 hình, đủ vấn đề/biện pháp/hoạt động, dự án từ đề xuất tới báo cáo và áp phích. Phân biệt quan sát và đo, giữ kì báo cáo2016–2020; không dùng chai thuốc/hoá chất cho dự án.8 câu luyện tập mới. Đã xác định giới hạn chương trước thuật ngữ/credits. Lớp9 hiện9 bài,10/17 đơn vị,75 ảnh,36 câu; chưa phát hành cả khối, chưa nghiệm thu chuyên môn hoặc kiểm chứng hosting. Còn lịch sử, văn học, dân cư, kinh tế.


### Lớp 9: dân cư, lao động và đô thị hoá

HG9.4 PDF41–51 giữ sáu bảng, bản đồ đủ chú giải và sáu ảnh (gồm mở đầu); các câu hỏi trong hộp màu bị OCR bỏ đã phục hồi từ scan. Giữ hồ sơ Mông/Tày theo từng mảng, chỉ rõ giới hạn mô tả truyền thống, không gán đặc tính cho mọi cá nhân. Mâu thuẫn tỉ lệ/số dân trong bảng, bản đồ, mốc tuổi lao động/lực lượng lao động được ghi rõ, không tự sửa.

Lớp9 hiện10 bài,11/17 đơn vị,82 hình,40 câu luyện tập; chưa mở toàn khối, chưa nghiệm thu chuyên môn hoặc kiểm chứng hosting. Tiếp địa lí kinh tế, lịch sử và văn học còn lại; các lớp10–11 và phần12 tiếp tục chờ hoàn thiện.


### Lớp 9: địa lí kinh tế

HG9.5 PDF52–65 giữ đủ10 bảng, biểu đồ cơ cấu, bản đồ và13 ảnh; câu hỏi hộp màu được đối chiếu scan. Phân biệt năng lực/công suất với sản lượng, giá trị sản xuất với GRDP, năm/phạm vi cũ với địa giới mới. Các số ngô, chè, rừng, lâm sản, thuỷ sản và khoáng sản đọc lại từ bản in; điện đoạn văn/bảng khác nhau, nhãn2019 thiếu và tổng biểu đồ2020 chưa khớp được ghi rõ, không tự điền.

Lớp9 hiện11 bài,12/17 đơn vị,97 hình,44 câu luyện tập; chưa mở toàn khối, chưa nghiệm thu chuyên môn hoặc kiểm chứng hosting. Còn bốn đơn vị lịch sử và một đơn vị văn học; giữ thay đổi bộ sưu tập đồng thời trên GitHub.


### Lớp 9: văn học hiện đại

HG9.3 PDF24–40 giữ tổng quan thơ/văn xuôi, tác giả/tác phẩm, nội dung/nghệ thuật/thành tựu; ba bản đồ đọc và đủ15 câu đọc hiểu, luyện viết, thảo luận, nhật kí/chia sẻ;2 ảnh riêng. Nguyên tác đọc tại sách đối chiếu, không đẩy toàn văn/OCR lên GitHub. Thể loại có điểm chưa nhất quán và thông tin chức danh/giải/số tập theo thời điểm nguồn được ghi rõ.

Câu mở cần dẫn chứng, do giáo viên đánh giá; không coi thơ là dữ liệu khí hậu hoặc tái hiện súng cao su để giải quyết bắt nạt. Lớp9 hiện12 bài,13/17 đơn vị,99 hình,48 câu luyện tập; còn bốn đơn vị lịch sử. Chưa nghiệm thu chuyên môn hoặc kiểm chứng hosting.


### Lớp 9: hoàn tất phạm vi kiểm thử

Bốn đơn vị lịch sử HG9.1–2/TQ9.3–4 hợp nhất theo sáu chặng, giữ dẫn chứng riêng; giai đoạn Hà Tuyên chỉ trình bày một lần. TQ9.3 thực tế PDF22–35, TQ9.4 PDF36–43, đã giữ câu hỏi/vận dụng cuối chương.40 hình riêng, ba bản đồ đủ chú giải; tranh/ảnh phân biệt.30 dòng truy vết hoạt động,8 câu luyện tập mới.

Mốc hành trình Hồ Chí Minh được đọc đối chiếu Bảo tàng Hồ Chí Minh và Cổng Đảng bộ tỉnh; địa danh đối chiếu NQ1684, không đổi phạm vi sự kiện. Số diện tích/kim ngạch bất thường, mốc hội nghị, tuyến phòng thủ và đối tượng khen thưởng chưa đủ căn cứ được ghi rõ, không dùng làm đáp án tự động.

Lớp9 đủ17/17 đơn vị nguồn,13 bài,139 hình,56 câu; chỉ là technical pilot, chưa nghiệm thu chuyên môn. Giữ sách scan/HTML, bài mẫu12, tài khoản và lịch sử bài nộp. Hosting chưa kiểm chứng. Tiếp lớp10–11 và phần12 còn lại; lịch tự động vẫn tắt.


### Lớp 10: kiến trúc và đọc tiêu chí kinh tế

Hai phần riêng TQ10.1 PDF5–11/TQ10.5 PDF49–52 giữ thành bài trong chủ đề đúng khối. Kiến trúc giữ kết cấu/không gian/quan niệm trong bối cảnh,7 ảnh và đủ hoạt động; địa danh đối chiếu NQ1684, không gán riêng vị trí nhà ở Kim Phú vì xã cũ bị chia. Tiêu chí kinh tế giữ ba bảng đủ hàng, biểu đồ có nhãn và hoạt động; đối chiếu hai định nghĩa Cục Thống kê để phân biệt thu nhập với tổng sản phẩm bình quân. Không biến số cũ thành hiện trạng, không tự điền loại giá hoặc tính bình quân giai đoạn từ năm mốc chọn.

Lớp10 mới2/15 đơn vị,2 bài,8 hình,8 câu; chưa mở toàn khối. Lớp9 đã cập nhật tại7a780dab0adadce1cc1c8d99554554cd97e3521a, đủ phạm vi kiểm thử, chưa nghiệm thu chuyên môn. Tiếp cặp di tích và các phần còn lại. Hosting chưa kiểm chứng; lịch theo giờ vẫn tắt.


### Lớp 10: lao động và việc làm

HG10.4 PDF45–49 giữ số lượng/chất lượng, ba bảng, ngành/nghề, giới/khu vực, việc làm/thất nghiệp/thiếu việc làm và sáu định hướng, đủ hoạt động cuối chương;1 ảnh và4 câu mới. Bảng4.1–4.2 ghi “so với dân số” nên không biến thành cơ cấu cộng100%; dấu gạch không đổi thành0. Chênh60,3%/60,18% và phạm vi15+/trong độ tuổi ghi rõ, không tự sửa hoặc chấm.

Lớp10 hiện3/15 đơn vị,3 bài,9 hình,12 câu; chưa mở toàn khối. Hai bài đầu đã đẩy tại54b3b1b35c711c190cd7b14bb5256297f02ca0f6. Tiếp cặp di tích, rồi các phần còn lại; hosting chưa kiểm chứng.


### Lớp 10: di tích, văn hoá và danh thắng

HG10.1 PDF5–20/TQ10.3 PDF22–32 hợp nhất khái quát/giá trị/bảo tồn, giữ các hồ sơ và hoạt động riêng:11 dòng địa bàn bảng1.1 cùng dấu xếp hạng, hai địa điểm Hoàng Vần Thùng phân biệt, dự án/kế hoạch/áp phích/bài viết và bảng/thuyết minh của TQ.26 hình cắt,6 câu luyện tập mới; ảnh/di vật được rà riêng.

Bản scan xác nhận lỗi12/2020 trong chuỗi xây Lũng Cú2001 và câu đứt/lặp về Mặt trận Lào; không tự sửa hay chấm. Số kiểm kê khác ngày/đơn vị không cộng, khu nhiều xã không thay bằng xã cùng tên. Lớp10 hiện4 bài,5/15 đơn vị,35 hình,18 câu, chưa mở cả khối. Tiếp năm cặp chủ đề còn lại. Hosting chưa kiểm chứng, chưa nghiệm thu chuyên môn.


### Lớp 10: văn học dân gian

HG10.2 PDF21–35/TQ10.2 PDF12–21 giữ tổng quan/thể loại/ví dụ, năm hồ sơ đọc nguyên tác tại sách đối chiếu, chỉ dẫn/chú giải và26 mục hoạt động. Giữ KWL đầu/cuối, báo cáo ba bước, nói7–10phút, tranh luận Lan–Hoa, song ngữ, bảng sưu tầm và chuyển thể/biểu diễn.4 ảnh chọn đã cắt bỏ lề chữ nguyên tác; không đưa toàn văn/OCR lên GitHub.4 câu luyện tập gồm ghép, câu mở do giáo viên nhận xét.

Phân biệt hình tượng với khoa học, bản kể với hiện trạng phong tục/địa danh; phiên âm chưa khớp giữ chờ đối chiếu. Lớp10 hiện5 bài,7/15 đơn vị,39 hình,22 câu; chưa mở cả khối, chưa nghiệm thu chuyên môn hoặc kiểm chứng hosting. Tiếp bốn cặp nguồn lực, hướng nghiệp, pháp luật, cảnh quan.


### Lớp 10: bảo tồn cảnh quan

HG10.7 PDF76–87/TQ10.8 PDF77–84 dừng trước thuật ngữ/credits, giữ sáu hồ sơ cảnh quan và số liệu đúng kì/phạm vi, tác động, biện pháp, bảng/điều tra và toàn quy trình kế hoạch tuyên truyền.26 hình riêng có nguồn ảnh,4 câu luyện tập; không cộng dơi vào thú, không xác nhận danh sách động vật cũ là hiện trạng.

Đã đọc đối chiếu hồ sơ UNESCO và Báo Điện tử Chính phủ về nhiệm vụ quy hoạch763/2025: tách mốc danh hiệu, công viên địa chất/di sản thế giới, vùng nghiên cứu/khoanh bảo vệ. Rà nguồn ảnh cuối hai sách và bổ sung tác giả cho các ảnh lớp10 trước đó; mâu thuẫn tác giả hình3.7 và năm ấn bản Thương giữ rõ để kiểm tra. Lớp10 hiện6 bài,9/15 đơn vị,65 hình,26 câu; còn ba cặp nguồn lực/hướng nghiệp/pháp luật. Chưa mở cả khối, chưa nghiệm thu chuyên môn hoặc kiểm chứng hosting.


### Lớp 10 – Nguồn lực phát triển kinh tế–xã hội

HG10.3 (PDF 36–44) và TQ10.4 (PDF 33–48) được hợp nhất theo các nhóm vị trí, tự nhiên, kinh tế–xã hội. Bài giữ ba bản đồ lịch sử đủ chú giải, bảng và chuỗi số liệu có kì và phạm vi, các hoạt động đọc bảng, sơ đồ, tranh luận và báo cáo. Có 18 hình cắt riêng và 4 câu luyện tập. Ghi rõ sai khác số kiểm kê di tích giữa các chương và các mốc FDI.

Lớp 10 hiện có 7 bài, 11/15 đơn vị nguồn, 83 hình và 30 câu luyện tập. Còn hai cặp về hướng nghiệp và giáo dục pháp luật. Chưa kiểm chứng hosting.

## Lớp 11–12, bản biên tập chờ duyệt ngày 01/12/2026

Lớp 11 có 9 bài biên tập từ 13/13 đơn vị nguồn. Lớp 12 có 9 bài biên tập và bài mẫu Biến đổi khí hậu, bao phủ 14/14 đơn vị nguồn. Tổng cộng có 179 hình, bảng hoặc sơ đồ cắt riêng và 64 câu tự luyện trong 18 bài mới. Các bài có mục tiêu, hoạt động nguồn, đáp án giải thích, bài nộp có tiêu chí và hồ sơ truy vết đến từng trang. Những chỗ mâu thuẫn, thiếu dữ liệu hoặc cần xác minh được ghi trong từng bài. Toàn văn và OCR lưu trong thư mục làm việc riêng.

| Khối | Đơn vị và trang đối chiếu | Bài hợp nhất |
| --- | --- | --- |
| 11 | HG11.1 (PDF 7–16) | [Làng, xã trong lịch sử và văn hoá](../public/hoclieu/l11-lang-xa/) |
| 11 | HG11.2 (PDF 17–30) | [Nghi lễ truyền thống trong đời sống cộng đồng](../public/hoclieu/l11-nghi-le-truyen-thong/) |
| 11 | HG11.3 (PDF 32–47) / TQ11.3 (PDF 37–45) | [Phát triển kinh tế và hội nhập](../public/hoclieu/l11-hoi-nhap-kinh-te/) |
| 11 | HG11.4 (PDF 48–69) | [Phát triển du lịch tại Hà Giang](../public/hoclieu/l11-phat-trien-du-lich/) |
| 11 | HG11.5 (PDF 70–81) / TQ11.4 (PDF 46–60) | [Lựa chọn nghề và tìm hiểu yêu cầu tuyển dụng](../public/hoclieu/l11-lua-chon-nghe/) |
| 11 | HG11.6 (PDF 83–102) / TQ11.5 (PDF 61–69) | [Bình đẳng giới trong đời sống địa phương](../public/hoclieu/l11-binh-dang-gioi/) |
| 11 | HG11.7 (PDF 103–120) / TQ11.6 (PDF 70–80) | [Phát triển nông nghiệp xanh](../public/hoclieu/l11-nong-nghiep-xanh/) |
| 11 | TQ11.1 (PDF 8–19) | [Văn học trung đại Tuyên Quang](../public/hoclieu/l11-van-hoc-trung-dai/) |
| 11 | TQ11.2 (PDF 20–36) | [Bác Hồ với Tuyên Quang trong Cách mạng tháng Tám và kháng chiến](../public/hoclieu/l11-bac-ho-tuyen-quang/) |
| 12 | HG12.1 (PDF 5–13) | [Bác Hồ với Hà Giang](../public/hoclieu/l12-bac-ho-ha-giang/) |
| 12 | HG12.2 (PDF 14–21) | [Hà Giang trong công cuộc Đổi mới và hội nhập](../public/hoclieu/l12-doi-moi-hoi-nhap/) |
| 12 | HG12.3 (PDF 22–38) / TQ12.1 (PDF 6–24) | [Văn học hiện đại Hà Giang và Tuyên Quang](../public/hoclieu/l12-van-hoc-hien-dai/) |
| 12 | HG12.4 (PDF 39–51) | [Giao thông vận tải, du lịch và thương mại](../public/hoclieu/l12-cac-nganh-dich-vu/) |
| 12 | HG12.5 (PDF 52–60) | [Định hướng phát triển kinh tế Hà Giang đến năm 2030](../public/hoclieu/l12-dinh-huong-kinh-te/) |
| 12 | HG12.6 (PDF 61–72) / TQ12.4 (PDF 53–60) | [Chuẩn bị nghề nghiệp sau khi tốt nghiệp THPT](../public/hoclieu/l12-chuan-bi-nghe-nghiep/) |
| 12 | HG12.7 (PDF 73–83) / TQ12.5 (PDF 61–69) | [Bảo hiểm và chính sách an sinh xã hội](../public/hoclieu/l12-bao-hiem-an-sinh/) |
| 12 | HG12.8 (PDF 84–93) / TQ12.6 (PDF 70–78) | [Ứng phó với biến đổi khí hậu](../public/hoclieu/l12-bdkh/) · bài mẫu |
| 12 | TQ12.2 (PDF 25–39) | [Giữ gìn truyền thống tốt đẹp của quê hương](../public/hoclieu/l12-truyen-thong-que-huong/) |
| 12 | TQ12.3 (PDF 40–52) | [Tổ chức lãnh thổ nông nghiệp và công nghiệp](../public/hoclieu/l12-to-chuc-lanh-tho/) |

### Kiểm thử và điều kiện kích hoạt

Các bài mới đã qua trình dựng PHP trong Chromium ở chiều rộng 390 và 1.440 px. Đã kiểm tra hiển thị, mục lục, liên kết đối chiếu, ảnh, cỡ chữ, tự luyện, ghi chú và bài nộp. Kiểm thử tích hợp PHP/MariaDB cục bộ bằng tài khoản giả lập xác nhận chấm tự luyện, giới hạn lớp và bài, hạn nộp, chặn ghi đè, lưu nháp, nộp, nhận xét của giáo viên được phân công, mở lại, nộp lại và nhật ký.

Các mục mới được lưu ở trạng thái `editorial_review` và chưa kích hoạt. Giáo viên cần duyệt nội dung, đáp án và phạm vi sử dụng hình. Cần tài khoản học sinh và giáo viên được phân công trên môi trường triển khai để kiểm tra quy trình nộp và nhận xét với hệ thống thực tế. Giao diện React/Supabase trên nhánh gốc chưa có luồng tương ứng với trình dựng PHP. Bài mẫu lớp 12 giữ ID `l12-bdkh` và trạng thái phát hành thử hiện có.
