<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin']);
$message=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    admin_verify_csrf();
    setting_set('editor_columns',(string)max(1,min(4,(int)($_POST['columns']??2))));
    setting_set('editor_upload_mb',(string)max(1,min(50,(int)($_POST['upload_mb']??30))));
    audit('cai_dat','editor');$message='Đã lưu cấu hình soạn thảo.';
}
admin_header('Cài đặt & công cụ','settings');flash($message);
?>
<div class="admin-intro"><h2>Thiết lập một lần, soạn thảo thuận tiện hơn</h2><p>Cấu hình áp dụng cho các hàng media mới; giữ nguyên bố cục đã lưu trong sách.</p></div>
<form method="post" class="panel"><?= admin_csrf_field() ?><h2>Mặc định trình soạn thảo</h2><div class="form-grid"><label class="f">Số cột hàng media mặc định<select class="sel" name="columns"><?php for($i=1;$i<=4;$i++): ?><option value="<?= $i ?>" <?= (int)setting('editor_columns','2')===$i?'selected':'' ?>><?= $i ?> cột</option><?php endfor; ?></select></label><label class="f">Tệp tải lên tối đa (MB)<input class="txt" type="number" name="upload_mb" min="1" max="50" value="<?= (int)setting('editor_upload_mb','30') ?>"></label></div><p class="help">Giới hạn thực tế còn phụ thuộc upload_max_filesize và post_max_size của hosting.</p><button class="btn">Lưu cài đặt</button></form>
<div class="admin-quicklinks"><a class="panel" href="home.php"><h2>Trang chủ & nội dung</h2><p>Quản lý các nội dung trang chủ đang được hỗ trợ.</p></a><a class="panel" href="brand.php"><h2>Bộ nhận diện</h2><p>Thiết lập logo dùng chung trong thư viện và trang đọc.</p></a><a class="panel" href="ai.php"><h2>Cấu hình AI</h2><p>Công cụ hỗ trợ biên soạn; nội dung cần được kiểm chứng trước khi sử dụng.</p></a></div>
<div class="panel"><h2>Quy trình đề xuất</h2><ol class="admin-guide"><li>Chọn sách trong “Sách & học liệu”, bấm “Soạn bài”.</li><li>Chọn bài trong mục lục bên trái hoặc thêm bài mới.</li><li>Chèn đoạn văn, hình ảnh, video hoặc hàng media. Giữ ảnh gốc nếu chưa cần cắt khung.</li><li>Xem trước bố cục, bấm Lưu bài. Dùng lịch sử để khôi phục khi cần.</li></ol><p class="help">Lưu ý: sửa bài trong sách đang xuất bản sẽ cập nhật ngay bản đọc sau khi lưu. Bản nháp trong trình duyệt chưa cập nhật website.</p></div>
<?php admin_footer(); ?>
