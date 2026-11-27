# Tái tạo kho chữ đối chiếu

Cần Python, PyMuPDF, Tesseract và dữ liệu tiếng Việt, có cấu hình txt/tsv. Đặt PDF gốc đúng tên HG1.pdf…HG12.pdf, TQ1.pdf…TQ12.pdf trong thư mục riêng. Không đẩy khóa API hoặc dữ liệu bài nộp vào repo.

```bash
python tools/editorial/ocr_scanned.py --pdf-dir source-books --out editorial-work/ocr --tessdata /duong-dan/tessdata
python tools/editorial/extract_corpus.py --pdf-dir source-books --ocr-dir editorial-work/ocr --catalog inc/source_catalog.json --out /duong-dan-rieng/private-editorial-corpus
```

Các chữ OCR không được tự động coi là nội dung đúng. Script giữ ma trận trang, chữ gốc, mức tin cậy và trạng thái chờ đối chiếu; không sửa dữ liệu sách MySQL, không tự xuất bản. Phạm vi ghép chỉ dự kiến theo mục lục, trừ các ranh giới lớp 1 đã ghi rõ nửa trái/phải.

Không commit các file chữ nguồn HG*.json/TQ*.json vào kho mã công khai. Trên hosting đặt ngoài webroot và cấu hình GDDP_EDITORIAL_SOURCE_DIR trong config.local.php. Manifest chỉ chứa phạm vi/trạng thái, không chứa toàn văn nguồn.
