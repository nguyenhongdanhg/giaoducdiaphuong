<?php
require __DIR__.'/_bootstrap.php';
admin_header('Không gian làm việc', 'dashboard');
?>
<div class="admin-quicklinks">
    <a class="panel" href="public-lessons.php"><h2>Chủ đề và bài học lớp 1–12</h2><p>Tìm bài học, đối chiếu nguồn, xem bản nháp và tư liệu đang công khai.</p></a>
    <a class="panel" href="books.php"><h2>Sách và học liệu</h2><p>Lọc học liệu hợp nhất và sách nguồn theo lớp và trạng thái.</p></a>
    <a class="panel" href="media.php"><h2>Kho tệp đa phương tiện</h2><p>Chuẩn bị ảnh, video, âm thanh và thông tin ghi công.</p></a>
</div>
<?php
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
$navigation = admin_navigation($U['role']);
?>
<section class="panel">
    <h2>Các phân hệ theo website</h2>
    <div class="workspace-cards">
        <?php foreach (gddp_public_navigation() as [$label, $publicUrl]): ?>
            <?php if (empty($navigation[$label])) continue; ?>
            <div>
                <h3><?= e($label) ?></h3>
                <ul>
                    <?php foreach ($navigation[$label] as [, $name, $href]): ?>
                        <li><a href="<?= e($href) ?>"><?= e($name) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= e($publicUrl) ?>">Xem công khai</a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php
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
