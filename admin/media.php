<?php
require __DIR__.'/_bootstrap.php';
admin_header('Media & tài nguyên', 'media');

$msg = null; $err = null;
// Upload file
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $f = $_FILES['file'] ?? null;
    $allowed = ['image/png'=>1,'image/jpeg'=>1,'image/gif'=>1,'image/webp'=>1,'audio/mpeg'=>1,'audio/ogg'=>1,'video/mp4'=>1,'video/webm'=>1];
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) $err = 'Chọn file để tải lên.';
    elseif (!isset($allowed[$f['type']])) $err = 'Chỉ nhận PNG/JPG/GIF/WEBP, MP3/OGG, MP4/WEBM.';
    elseif ($f['size'] > 50*1024*1024) $err = 'File tối đa 50 MB.';
    else {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $safe = 'm' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = __DIR__ . '/../storage/uploads/' . $safe;
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $type = str_starts_with($f['type'],'image')?'image':(str_starts_with($f['type'],'video')?'video':'audio');
            db()->prepare("INSERT INTO media (type,url,caption,source,is_original) VALUES (?,?,?,? ,1)")
               ->execute([$type,'/storage/uploads/'.$safe, trim($_POST['caption'] ?? '') ?: null, trim($_POST['source'] ?? '') ?: null]);
            audit('tai_len','media',(int)db()->lastInsertId(),$safe);
            $msg = 'Đã tải lên.';
        } else $err = 'Không lưu được file. Kiểm tra quyền ghi thư mục storage/uploads.';
    }
}
// Thêm media theo URL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_url'])) {
    $url = trim($_POST['url'] ?? '');
    if (!preg_match('#^https?://#', $url)) $err = 'URL phải bắt đầu bằng http(s)://';
    else {
        $type = $_POST['type'] ?? 'image';
        db()->prepare("INSERT INTO media (type,url,caption,source,is_original) VALUES (?,?,?,?,0)")
           ->execute([$type,$url,trim($_POST['caption'] ?? '') ?: null,trim($_POST['source'] ?? '') ?: null]);
        audit('them_url','media',(int)db()->lastInsertId()); $msg = 'Đã thêm media theo URL (đánh dấu phần bổ sung).';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_media'])) {
    $id = (int)$_POST['delete_media'];
    $st = db()->prepare("SELECT url FROM media WHERE id=?"); $st->execute([$id]); $m = $st->fetch();
    if ($m && str_starts_with($m['url'],'/storage/uploads/')) @unlink(__DIR__.'/..'.$m['url']);
    db()->prepare("DELETE FROM media WHERE id=?")->execute([$id]);
    audit('xoa','media',$id); $msg='Đã xóa.';
}
flash($msg); flash($err, true);
$items = db()->query("SELECT * FROM media ORDER BY id DESC LIMIT 100")->fetchAll();
?>
<div class="panel">
  <h2>⬆️ Tải file lên</h2>
  <form method="post" enctype="multipart/form-data">
    <div class="form-grid">
      <label class="f">Chọn file (tối đa 50 MB) <input class="txt" type="file" name="file" required accept=".png,.jpg,.jpeg,.gif,.webp,.mp3,.ogg,.mp4,.webm"></label>
      <label class="f">Chú thích <input class="txt" name="caption"></label>
      <label class="f full">Nguồn / ghi công <input class="txt" name="source" placeholder="VD: Sách GDĐP lớp 4, NXBGD 2020, trang 12"></label>
    </div>
    <div class="toolbar" style="margin-top:12px"><button class="btn" name="upload" value="1">Tải lên</button></div>
  </form>
</div>

<div class="panel">
  <h2>🔗 Thêm theo URL (phần bổ sung — không có trong nguyên bản)</h2>
  <form method="post">
    <div class="form-grid">
      <label class="f">URL <input class="txt" name="url" required placeholder="https://..."></label>
      <label class="f">Loại
        <select class="sel" name="type">
          <option value="image">Ảnh</option><option value="video">Video</option><option value="audio">Âm thanh</option>
        </select>
      </label>
      <label class="f">Chú thích <input class="txt" name="caption"></label>
      <label class="f">Nguồn <input class="txt" name="source"></label>
    </div>
    <div class="toolbar" style="margin-top:12px"><button class="btn gray" name="add_url" value="1">Thêm</button></div>
  </form>
</div>

<div class="panel">
  <h2>Danh sách media (<?= count($items) ?>)</h2>
  <table class="list">
    <tr><th>Loại</th><th>Xem trước</th><th>Chú thích / nguồn</th><th>Thao tác</th></tr>
    <?php foreach ($items as $m): ?>
    <tr>
      <td><?= $m['type']==='image'?'🖼️':($m['type']==='video'?'🎬':'🔊') ?> <?= e($m['type']) ?></td>
      <td><?php if ($m['type']==='image'): ?><img src="<?= e($m['url']) ?>" style="max-width:90px;border-radius:6px" loading="lazy"><?php else: ?><code><?= e(mb_substr($m['url'],0,40)) ?></code><?php endif; ?></td>
      <td><?= e($m['caption'] ?? '') ?><br><small style="color:var(--muted)"><?= e($m['source'] ?? '') ?><?= $m['is_original']?'':' · phần bổ sung' ?></small></td>
      <td><form method="post" onsubmit="return confirm('Xóa media?')"><button class="btn red sm" name="delete_media" value="<?= $m['id'] ?>">Xóa</button></form></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer();
