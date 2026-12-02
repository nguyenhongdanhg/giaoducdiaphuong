<?php
require __DIR__.'/_bootstrap.php';
admin_header('Không gian làm việc', 'dashboard');
echo '<div class="admin-intro"><h2>Tổng quan quản trị học liệu số</h2><p>Quản lý nội dung, học liệu, giao diện và hệ thống từ một không gian làm việc thống nhất.</p></div><div class="admin-quicklinks"><a class="panel" href="books.php"><h2>📚 Mở sách để chỉnh sửa</h2><p>Tìm theo lớp và trạng thái, vào ngay mục lục sách.</p></a><a class="panel" href="media.php"><h2>▦ Chuẩn bị media</h2><p>Tải ảnh, video, âm thanh và bổ sung nguồn ghi công.</p></a><a class="panel" href="pages.php"><h2>✎ Soạn bài & bố cục</h2><p>Tạo hàng media 1–4 cột, xem trước và lưu phiên bản.</p></a></div>';


$c = fn($q) => (int)db()->query($q)->fetchColumn();
$stats = [
    ['📚','Sách', $c("SELECT COUNT(*) FROM books"), ''],
    ['✅','Đã xuất bản', $c("SELECT COUNT(*) FROM books WHERE status='da_xuat_ban'"), 'g'],
    ['⏳','Chờ duyệt', $c("SELECT COUNT(*) FROM books WHERE status='cho_duyet'"), 'o'],
    ['📝','Trang sách', $c("SELECT COUNT(*) FROM pages"), ''],
    ['❓','Câu hỏi', $c("SELECT COUNT(*) FROM questions"), ''],
    ['🖼️','Media', $c("SELECT COUNT(*) FROM media"), ''],
    ['🗺️','Địa điểm', $c("SELECT COUNT(*) FROM places"), 'r'],
    ['👥','Người dùng', $c("SELECT COUNT(*) FROM users"), ''],
];
echo '<div class="cards">';
foreach ($stats as [$ic, $lbl, $num, $cls]) {
    echo '<div class="stat '.($cls?:'').'"><div class="num">'.(int)$num.'</div><div class="lbl">'.$ic.' '.e($lbl).'</div></div>';
}
echo '</div>';
echo '<div class="admin-quicklinks">';
$modules=[['Khám phá và bản đồ','places.php','Quản lý địa danh và dữ liệu bản đồ.'],['Học tập và đánh giá','questions.php','Quản lý ngân hàng câu hỏi.'],['Đa phương tiện','media.php','Quản lý ảnh, video và âm thanh.']];
if(($_SESSION['role']??'')==='admin')$modules=array_merge($modules,[['Khảo sát – Góp ý','khao-sat.php','Xem thống kê và phản hồi về website.'],['Giao diện website','brand.php','Logo, banner và bộ nhận diện.'],['Trí tuệ nhân tạo','ai-assistant.php','Cấu hình trợ lý AI học sinh.'],['Cài đặt hệ thống','settings.php','Cấu hình và công cụ quản trị.'],['Bài viết Khám phá','discovery.php','Biên tập và công khai bài viết.']]);
foreach($modules as [$name,$href,$desc])echo '<a class="panel" href="'.e($href).'"><h2>'.e($name).'</h2><p>'.e($desc).'</p></a>';
echo '</div>';

$recent=db()->query("SELECT b.id,b.title,b.grade_id,(SELECT COUNT(*) FROM pages p WHERE p.book_id=b.id) page_count FROM books b ORDER BY updated_at DESC,id DESC LIMIT 6")->fetchAll();
echo '<div class="panel"><h2>Sách cập nhật gần đây</h2><div class="recent-books">';
foreach($recent as $book) echo '<a class="recent-book" href="pages.php?book='.(int)$book['id'].'"><strong>'.e($book['title']).'</strong><span>Lớp '.(int)$book['grade_id'].' · '.(int)$book['page_count'].' bài</span><b>Tiếp tục soạn →</b></a>';
echo '</div></div>';
echo '<div class="panel"><h2>Sách chờ duyệt</h2><table class="list"><tr><th>Tên</th><th>Lớp</th><th>Trạng thái</th></tr>';
$rows = db()->query("SELECT b.id,b.title,b.status,g.name gn FROM books b LEFT JOIN grades g ON g.id=b.grade_id WHERE b.status='cho_duyet' LIMIT 10")->fetchAll();
if (!$rows) echo '<tr><td colspan="3" style="color:var(--muted)">Không có gì chờ duyệt 🎉</td></tr>';
foreach ($rows as $r) echo '<tr><td><a href="books.php?edit='.(int)$r['id'].'">'.e($r['title']).'</a></td><td>'.e($r['gn'] ?: '—').'</td><td><span class="badge badge-'.e($r['status']).'">'.e($r['status']).'</span></td></tr>';
echo '</table></div>';

echo '<div class="panel"><h2>Thao tác gần đây</h2><table class="list"><tr><th>Thời gian</th><th>Người</th><th>Hành động</th><th>Đối tượng</th></tr>';
$rows = db()->query("SELECT a.*, u.full_name FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 10")->fetchAll();
foreach ($rows as $r) echo '<tr><td>'.e($r['created_at']).'</td><td>'.e($r['full_name'] ?: '—').'</td><td>'.e($r['action']).'</td><td>'.e($r['entity']).'#'.(int)$r['entity_id'].'</td></tr>';
echo '</table></div>';

admin_footer();
