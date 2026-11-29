<?php
require __DIR__.'/_bootstrap.php';
if (!isset($_SESSION['uid'])) { header('Location: index.php'); exit; }

$msg = null; $err = null;

// Loại khối trang chủ: nhãn + gợi ý cách điền
$TYPES = [
    'banner'   => ['🏷️', 'Banner chính (slider)', 'Dòng phụ dưới tiêu đề (VD: Chuẩn mực · Khoa học · Đậm bản địa)'],
    'film'     => ['🎞️', 'Dải phim ảnh di tích', 'Mảng JSON: [["URL ảnh","Chú thích","Mô tả alt"]]'],
    'hero'     => ['✨', 'Giới thiệu + ô tìm kiếm', 'Mô tả | Link nút 1 | Chữ nút 1 | Link nút 2 | Chữ nút 2'],
    'stats'    => ['🔢', 'Dải số liệu', 'Mỗi dòng một số:  Con số | Nhãn'],
    'grades'   => ['🎒', 'Lưới khối lớp 1–12', null],
    'books'    => ['📚', 'Sách nổi bật (tự lấy từ DB)', null],
    'video'    => ['🎬', 'Video giới thiệu', null],
    'features' => ['🧩', 'Các tiện ích', 'Mỗi dòng một thẻ:  Icon | Tiêu đề | Mô tả'],
    'quote'    => ['💬', 'Khối trích dẫn kèm ảnh', 'Nội dung trích dẫn'],
    'cta'      => ['📣', 'Khối kêu gọi hành động', null],
    'html'     => ['⌨️', 'HTML tự do', 'Dán HTML tuỳ ý (chỉ dành cho quản trị tin cậy)'],
];

// ---- Xử lý POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reorder'])) {
        $order = json_decode($_POST['reorder'] ?? '[]', true) ?: [];
        $st = db()->prepare("UPDATE home_sections SET sort_no=? WHERE id=?");
        foreach ($order as $i => $id) $st->execute([$i, (int)$id]);
        audit('sap_xep', 'home_section'); $msg = 'Đã lưu thứ tự các khối.';
    } elseif (isset($_POST['toggle'])) {
        $id = (int)$_POST['toggle'];
        db()->query("UPDATE home_sections SET visible = 1 - visible WHERE id = $id");
        audit('an_hien', 'home_section', $id); $msg = 'Đã đổi trạng thái hiện/ẩn.';
    } elseif (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        db()->prepare("DELETE FROM home_sections WHERE id=?")->execute([$id]);
        audit('xoa', 'home_section', $id); $msg = 'Đã xóa khối.';
    } elseif (isset($_POST['add'])) {
        $type = $_POST['type'] ?? '';
        if (!isset($TYPES[$type])) $err = 'Chọn loại khối hợp lệ.';
        else {
            db()->prepare("INSERT INTO home_sections (type, sort_no) SELECT ?, COALESCE(MAX(sort_no),-1)+1 FROM home_sections")->execute([$type]);
            $newId = (int)db()->lastInsertId();
            audit('them', 'home_section', $newId, $type);
            header('Location: home.php?edit='.$newId); exit;
        }
    } elseif (isset($_POST['save'])) {
        $id = (int)$_POST['save'];
        db()->prepare("UPDATE home_sections SET title=?, subtitle=?, body=?, image=?, video_url=?, link_url=?, link_text=? WHERE id=?")
           ->execute([
               trim($_POST['title'] ?? '') ?: null,
               trim($_POST['subtitle'] ?? '') ?: null,
               trim($_POST['body'] ?? '') ?: null,
               trim($_POST['image'] ?? '') ?: null,
               trim($_POST['video_url'] ?? '') ?: null,
               trim($_POST['link_url'] ?? '') ?: null,
               trim($_POST['link_text'] ?? '') ?: null,
               $id,
           ]);
        audit('sua', 'home_section', $id);
        flash('Đã lưu khối.');
        header('Location: home.php'); exit;
    }
}

// ---- Trang sửa một khối ----
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $st = db()->prepare("SELECT * FROM home_sections WHERE id=?"); $st->execute([$id]);
    $s = $st->fetch();
    if (!$s) { echo '<div class="panel">Không tìm thấy khối.</div>'; admin_footer(); exit; }
    [$ic, $label, $bodyHint] = $TYPES[$s['type']] ?? ['🧱', $s['type'], null];
    admin_header('Sửa khối trang chủ', 'home');
    ?>
    <div class="panel">
      <h2><?= $ic ?> Khối “<?= e($label) ?>” #<?= $id ?></h2>
      <form method="post">
        <div class="form-grid">
          <label class="f full">Tiêu đề (với banner/hero: có thể dùng &lt;em&gt;chữ nhấn&lt;/em&gt;)
            <input class="txt" name="title" value="<?= e($s['title'] ?? '') ?>"></label>
          <label class="f full">Phụ đề / mô tả
            <textarea class="txt" name="subtitle" rows="2"><?= e($s['subtitle'] ?? '') ?></textarea></label>
          <?php if ($s['type'] === 'html'): ?>
          <label class="f full">HTML tự do
            <textarea class="txt" name="body" rows="10" style="font-family:monospace"><?= e($s['body'] ?? '') ?></textarea></label>
          <?php else: ?>
          <label class="f full">Nội dung<?= $bodyHint ? ' — ' . e($bodyHint) : '' ?>
            <textarea class="txt" name="body" rows="<?= $s['type']==='film' ? 7 : 5 ?>"><?= e($s['body'] ?? '') ?></textarea></label>
          <?php endif; ?>
          <label class="f">Ảnh (URL) <input class="txt" name="image" value="<?= e($s['image'] ?? '') ?>" placeholder="/stock/ten-anh.jpg"></label>
          <label class="f">Video (URL YouTube embed) <input class="txt" name="video_url" value="<?= e($s['video_url'] ?? '') ?>"></label>
          <label class="f">Link URL <input class="txt" name="link_url" value="<?= e($s['link_url'] ?? '') ?>"></label>
          <label class="f">Chữ trên nút link <input class="txt" name="link_text" value="<?= e($s['link_text'] ?? '') ?>"></label>
        </div>
        <div class="toolbar" style="margin-top:12px">
          <button class="btn" name="save" value="<?= $id ?>">Lưu</button>
          <a class="btn gray" href="home.php">Về danh sách</a>
        </div>
      </form>
    </div>
    <?php admin_footer(); exit;
}

// ---- Danh sách khối ----
$sections = home_sections(false);
admin_header('Trang chủ — sắp xếp khối', 'home');
flash($msg); flash($err, true);
?>
<div class="panel">
  <h2>Các khối dữ liệu trang chủ</h2><p class="help">Trang chủ mới đọc film (ảnh trình chiếu), video và HTML. Các khối khác thuộc bố cục cũ, không điều khiển các phần cố định hiện tại. Thứ tự chỉ có tác dụng trong nhóm cùng loại.</p><a href="/" target="_blank" rel="noopener">Xem trang chủ hiện tại</a>
  <p style="color:var(--muted)">Kéo ⠿ để đổi thứ tự khối. Ẩn để tạm gỡ khỏi trang mà không xóa dữ liệu.</p>
  <div id="homeBlocks" style="display:flex;flex-direction:column;gap:8px">
    <?php foreach ($sections as $s): [$ic, $label] = $TYPES[$s['type']] ?? ['🧱', $s['type']]; ?>
    <div class="block-row" draggable="true" data-id="<?= $s['id'] ?>"
         style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--border,#d5dbe6);border-radius:10px;background:#fff">
      <span class="drag-handle" title="Kéo để sắp xếp" style="cursor:grab">⠿</span>
      <span style="width:26px;text-align:center"><?= $ic ?></span>
      <strong style="min-width:180px"><?= e($label) ?></strong>
      <span style="flex:1;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
        <?= e(mb_substr(trim(strip_tags(($s['title'] ?? '').' '.($s['subtitle'] ?? ''))) ?: '— không có tiêu đề —', 0, 70)) ?>
      </span>
      <form method="post"><button class="btn gray sm" name="toggle" value="<?= $s['id'] ?>"><?= $s['visible'] ? '👁 Đang hiện' : '🚫 Đang ẩn' ?></button></form>
      <a class="btn sm" href="home.php?edit=<?= $s['id'] ?>">Sửa</a>
      <form method="post" onsubmit="return confirm('Xóa khối này khỏi trang chủ?')"><button class="btn red sm" name="delete" value="<?= $s['id'] ?>">Xóa</button></form>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel">
  <h2>➕ Thêm khối mới</h2>
  <form method="post" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
    <label class="f">Loại khối
      <select class="sel" name="type" required>
        <?php foreach ($TYPES as $k => [$ic, $label]): ?>
        <option value="<?= e($k) ?>"><?= $ic ?> <?= e($label) ?></option>
        <?php endforeach; ?>
      </select></label>
    <button class="btn" name="add" value="1">Thêm và soạn nội dung</button>
  </form>
</div>

<style>
.block-row.dragging{opacity:.45;border-style:dashed}
.block-row.drag-over{border-color:var(--blue,#1863dc);box-shadow:0 0 0 3px rgba(24,99,220,.15)}
</style>
<script>
(function(){
  const list = document.getElementById('homeBlocks');
  let dragEl = null;
  list.addEventListener('dragstart', e=>{
    const row = e.target.closest('.block-row'); if (!row) return;
    dragEl = row; e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain','row'); row.classList.add('dragging');
  });
  list.addEventListener('dragend', ()=>{
    list.querySelectorAll('.block-row').forEach(r=>r.classList.remove('dragging','drag-over'));
    const ids = [...list.querySelectorAll('.block-row')].map(r=>r.dataset.id);
    fetch('home.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'reorder=' + encodeURIComponent(JSON.stringify(ids))});
  });
  list.addEventListener('dragover', e=>{
    e.preventDefault();
    const row = e.target.closest('.block-row'); if (!row || row === dragEl) return;
    const rect = row.getBoundingClientRect();
    const before = (e.clientY - rect.top) / rect.height < .5;
    row.parentNode.insertBefore(dragEl, before ? row : row.nextSibling);
    row.classList.add('drag-over');
  });
})();
</script>
<?php admin_footer();
