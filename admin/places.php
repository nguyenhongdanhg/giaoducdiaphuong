<?php
require __DIR__.'/_bootstrap.php';
admin_header('Địa điểm trên bản đồ', 'places');

$msg = null; $err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_place'])) {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $lat = $_POST['lat'] ?? ''; $lng = $_POST['lng'] ?? '';
    $address = trim($_POST['address'] ?? '') ?: null;
    $desc = trim($_POST['description'] ?? '') ?: null;
    $verified = isset($_POST['verified']) ? 1 : 0;
    if ($name === '' || !is_numeric($lat) || !is_numeric($lng)) $err = 'Tên và tọa độ số là bắt buộc. Tọa độ phải kiểm chứng trước khi đánh dấu "đã xác minh".';
    elseif ($id) {
        db()->prepare("UPDATE places SET name=?,lat=?,lng=?,address=?,description=?,verified=? WHERE id=?")
           ->execute([$name,(float)$lat,(float)$lng,$address,$desc,$verified,$id]);
        audit('sua','place',$id,$name); $msg='Đã cập nhật địa điểm.';
    } else {
        db()->prepare("INSERT INTO places (name,lat,lng,address,description,verified) VALUES (?,?,?,?,?,?)")
           ->execute([$name,(float)$lat,(float)$lng,$address,$desc,$verified]);
        audit('tao','place',(int)db()->lastInsertId(),$name); $msg='Đã thêm địa điểm.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_place'])) {
    db()->prepare("DELETE FROM places WHERE id=?")->execute([(int)$_POST['delete_place']]);
    audit('xoa','place',(int)$_POST['delete_place']); $msg='Đã xóa địa điểm.';
}
$edit = null;
if (isset($_GET['edit'])) { $st = db()->prepare("SELECT * FROM places WHERE id=?"); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch(); }
flash($msg); flash($err, true);
?>
<div class="panel">
  <h2><?= $edit ? '✏️ Sửa địa điểm' : '➕ Thêm địa điểm' ?></h2>
  <form method="post">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-grid">
      <label class="f">Tên địa điểm * <input class="txt" name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label class="f">Địa chỉ <input class="txt" name="address" value="<?= e($edit['address'] ?? '') ?>"></label>
      <label class="f">Vĩ độ (lat) * <input class="txt" name="lat" required value="<?= e($edit['lat'] ?? '') ?>" placeholder="21.8298"></label>
      <label class="f">Kinh độ (lng) * <input class="txt" name="lng" required value="<?= e($edit['lng'] ?? '') ?>" placeholder="105.4609"></label>
      <label class="f full">Mô tả <textarea class="ta" name="description" rows="2"><?= e($edit['description'] ?? '') ?></textarea></label>
    </div>
    <div class="toolbar" style="margin-top:12px">
      <label style="font-weight:600;font-size:13.5px"><input type="checkbox" name="verified" <?= ($edit['verified'] ?? 0)?'checked':'' ?>> ✅ Tọa độ đã kiểm chứng (đối chiếu bản đồ/nguồn chính thức)</label>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="save_place" value="1">💾 Lưu</button>
      <?php if ($edit): ?><a class="btn gray" href="places.php">Bỏ sửa</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Danh sách địa điểm</h2>
  <table class="list">
    <tr><th>Tên</th><th>Tọa độ</th><th>Trạng thái</th><th>Thao tác</th></tr>
    <?php foreach (db()->query("SELECT * FROM places ORDER BY name")->fetchAll() as $p): ?>
    <tr>
      <td><strong><?= e($p['name']) ?></strong><br><small style="color:var(--muted)"><?= e($p['address'] ?? '') ?></small></td>
      <td><code><?= e($p['lat']) ?>, <?= e($p['lng']) ?></code></td>
      <td><?= $p['verified'] ? '<span class="badge badge-da_xuat_ban">✅ đã kiểm chứng</span>' : '<span class="badge badge-cho_duyet">⚠ chưa kiểm chứng</span>' ?></td>
      <td class="toolbar">
        <a class="btn sm" href="places.php?edit=<?= $p['id'] ?>">Sửa</a>
        <form method="post" onsubmit="return confirm('Xóa địa điểm?')"><button class="btn red sm" name="delete_place" value="<?= $p['id'] ?>">Xóa</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer();
