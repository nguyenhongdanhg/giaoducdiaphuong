<?php
require __DIR__.'/_bootstrap.php';
admin_header('Lịch sử thao tác', 'audit');

$page = max(1, (int)($_GET['p'] ?? 1));
$per = 30;
$off = ($page - 1) * $per;
$total = (int)db()->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
$rows = db()->query("SELECT a.*, u.full_name, u.username FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT $per OFFSET $off")->fetchAll();
$pages = max(1, (int)ceil($total / $per));
$icon = ['tao'=>'➕','sua'=>'✏️','xoa'=>'🗑️','duyet'=>'✅','xuat_ban'=>'🚀','tra_lai'=>'↩️','dang_nhap'=>'🔑','tai_len'=>'⬆️','them_url'=>'🔗'];
?>
<div class="panel">
  <h2>Lịch sử toàn bộ thao tác (<?= $total ?> bản ghi)</h2>
  <table class="list">
    <tr><th></th><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Đối tượng</th><th>Chi tiết</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= $icon[$r['action']] ?? '•' ?></td>
      <td><small><?= e($r['created_at']) ?></small></td>
      <td><?= e($r['full_name'] ?: $r['username'] ?: 'hệ thống') ?></td>
      <td><strong><?= e($r['action']) ?></strong></td>
      <td><?= e($r['entity']) ?>#<?= (int)$r['entity_id'] ?></td>
      <td><small><?= e($r['detail'] ?? '') ?></small></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <div class="toolbar" style="margin-top:14px">
    <?php for ($i = 1; $i <= min($pages, 10); $i++): ?>
      <a class="btn sm <?= $i===$page?'':'gray' ?>" href="audit.php?p=<?= $i ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
</div>
<?php admin_footer();
