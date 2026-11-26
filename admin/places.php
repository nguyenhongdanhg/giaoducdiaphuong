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
// Nạp bộ địa danh thường gặp trong sách (toạ độ trung tâm, đánh dấu CHƯA kiểm chứng để admin đối chiếu)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['seed_places'])) {
    $seed = [
        ['Thành phố Tuyên Quang', 21.8236, 105.2140],
        ['Tân Trào', 21.7833, 105.3667],
        ['Chiêm Hóa', 22.1500, 105.2833],
        ['Na Hang', 22.3489, 105.3742],
        ['Lâm Bình', 22.4500, 105.2000],
        ['Thành phố Hà Giang', 22.8233, 104.9836],
        ['Đồng Văn', 23.2784, 105.3603],
        ['Lũng Cú', 23.3644, 105.3144],
        ['Mèo Vạc', 23.1625, 105.4125],
        ['Quản Bạ', 23.0497, 105.0017],
        ['Yên Minh', 23.1236, 105.1764],
        ['Bắc Mê', 22.7500, 105.3333],
        ['Vị Xuyên', 22.6667, 104.9833],
        ['Hoàng Su Phì', 22.7333, 104.6833],
        ['Xín Mần', 22.6667, 104.5167],
        ['Quang Bình', 22.3833, 104.6333],
        ['Bắc Quang', 22.4833, 104.8667],
    ];
    $has = db()->prepare("SELECT id FROM places WHERE name=?");
    $ins = db()->prepare("INSERT INTO places (name,lat,lng,address,verified) VALUES (?,?,?,?,0)");
    $n = 0;
    foreach ($seed as [$name, $lat, $lng]) {
        $has->execute([$name]);
        if ($has->fetchColumn()) continue;
        $ins->execute([$name, $lat, $lng, 'Toạ độ trung tâm (ước tính)']);
        $n++;
    }
    audit('nap','place',null,"Nạp $n địa danh mẫu");
    $msg = "Đã nạp $n địa danh. Toạ độ là trung tâm ước tính — mở bản đồ đối chiếu rồi tick “đã kiểm chứng”.";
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
  <h2 style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
    <span>Danh sách địa điểm</span>
    <form method="post" onsubmit="return confirm('Nạp bộ địa danh mẫu (không trùng tên đã có)?')">
      <button class="btn gray sm" name="seed_places" value="1">📥 Nạp bộ địa danh mẫu</button>
    </form>
  </h2>
  <p style="color:var(--muted);font-size:.88rem;margin:0 0 10px">
    Mỗi địa điểm có toạ độ sẽ tự gắn liên kết bản đồ khi tên của nó xuất hiện trong bài đọc
    (mỗi trang gắn một lần). Bấm “Bản đồ” để đối chiếu toạ độ trước khi đánh dấu đã kiểm chứng.
  </p>
  <table class="list">
    <tr><th>Tên</th><th>Tọa độ</th><th>Trạng thái</th><th>Thao tác</th></tr>
    <?php foreach (db()->query("SELECT * FROM places ORDER BY name")->fetchAll() as $p): ?>
    <tr>
      <td><strong><?= e($p['name']) ?></strong><br><small style="color:var(--muted)"><?= e($p['address'] ?? '') ?></small></td>
      <td><code><?= e($p['lat']) ?>, <?= e($p['lng']) ?></code></td>
      <td><?= $p['verified'] ? '<span class="badge badge-da_xuat_ban">✅ đã kiểm chứng</span>' : '<span class="badge badge-cho_duyet">⚠ chưa kiểm chứng</span>' ?></td>
      <td class="toolbar">
        <a class="btn sm" href="places.php?edit=<?= $p['id'] ?>">Sửa</a>
        <a class="btn gray sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= e($p['lat']) ?>%2C<?= e($p['lng']) ?>">🗺 Bản đồ</a>
        <form method="post" onsubmit="return confirm('Xóa địa điểm?')"><button class="btn red sm" name="delete_place" value="<?= $p['id'] ?>">Xóa</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer();
