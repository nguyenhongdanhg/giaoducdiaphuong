<?php
require __DIR__.'/_bootstrap.php';
admin_header('Tổng quan', 'dashboard');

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
