<?php
require __DIR__.'/_bootstrap.php';
admin_header('Trang sách', 'pages');

$msg = null; $err = null;
$books = db()->query("SELECT id,title FROM books ORDER BY title")->fetchAll();
$bookId = (int)($_GET['book'] ?? ($_POST['book_id'] ?? 0));

// Lưu trang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_page'])) {
    $pid = (int)($_POST['page_id'] ?? 0);
    $blocks = [];
    $types = $_POST['block_type'] ?? [];
    $texts = $_POST['block_text'] ?? [];
    foreach ($types as $i => $t) {
        $txt = trim($texts[$i] ?? '');
        if ($txt !== '') $blocks[] = ['type' => $t, 'text' => $txt];
    }
    $json = json_encode($blocks, JSON_UNESCAPED_UNICODE);
    $title = trim($_POST['title'] ?? '');
    $needs = isset($_POST['needs_review']) ? 1 : 0;
    if ($pid) {
        db()->prepare("UPDATE pages SET title=?, content=?, needs_review=? WHERE id=?")->execute([$title, $json, $needs, $pid]);
        audit('sua', 'page', $pid, $title);
    } else {
        $pageNo = (int)$_POST['page_no'];
        db()->prepare("INSERT INTO pages (book_id,page_no,title,content,needs_review,status) VALUES (?,?,?,?,?,'nhap')")
           ->execute([$bookId, $pageNo, $title, $json, $needs]);
        audit('tao', 'page', (int)db()->lastInsertId(), $title);
    }
    $msg = 'Đã lưu trang.';
}

// Xóa trang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_page'])) {
    db()->prepare("DELETE FROM pages WHERE id=?")->execute([(int)$_POST['delete_page']]);
    audit('xoa', 'page', (int)$_POST['delete_page']);
    $msg = 'Đã xóa trang.';
}

flash($msg); flash($err, true);

$editPage = null; $pages = [];
if ($bookId) {
    $st = db()->prepare("SELECT * FROM pages WHERE book_id=? ORDER BY page_no"); $st->execute([$bookId]); $pages = $st->fetchAll();
    if (isset($_GET['edit'])) {
        foreach ($pages as $p) if ($p['id'] === (int)$_GET['edit']) $editPage = $p;
    }
}
$blocks = $editPage ? (json_decode($editPage['content'], true) ?: []) : [];
?>
<div class="panel">
  <h2>Chọn sách để soạn trang</h2>
  <form method="get" class="toolbar">
    <select class="sel" name="book" onchange="this.form.submit()">
      <option value="">— Chọn sách —</option>
      <?php foreach ($books as $b): ?><option value="<?= $b['id'] ?>" <?= $bookId===(int)$b['id']?'selected':'' ?>><?= e($b['title']) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>

<?php if ($bookId): ?>
<div class="panel">
  <h2><?= $editPage ? '✏️ Sửa trang #'.(int)$editPage['page_no'] : '➕ Thêm trang mới' ?></h2>
  <form method="post">
    <input type="hidden" name="book_id" value="<?= $bookId ?>">
    <input type="hidden" name="page_id" value="<?= (int)($editPage['id'] ?? 0) ?>">
    <div class="form-grid">
      <label class="f">Số trang <input class="txt" type="number" name="page_no" value="<?= (int)($editPage['page_no'] ?? (count($pages)+1)) ?>" <?= $editPage?'readonly':'' ?>></label>
      <label class="f">Tiêu đề trang <input class="txt" name="title" value="<?= e($editPage['title'] ?? '') ?>"></label>
    </div>
    <p style="margin:12px 0 6px;font-weight:600;font-size:13.5px">Nội dung dạng khối (thêm/bớt khối tùy ý):</p>
    <div class="blocks-editor" id="blocks">
      <?php foreach ($blocks as $b): ?>
      <div class="block-row">
        <select class="sel" name="block_type[]">
          <?php foreach (['paragraph'=>'Đoạn văn','heading'=>'Tiêu đề','callout'=>'Khối chú ý (cần kiểm tra)'] as $v=>$l): ?>
          <option value="<?= $v ?>" <?= ($b['type'] ?? '')===$v?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="btn red sm" onclick="this.parentNode.remove()">Xóa khối</button>
        <textarea class="ta" name="block_text[]" rows="2" style="width:100%;margin-top:8px"><?= e($b['text'] ?? '') ?></textarea>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="toolbar">
      <button type="button" class="btn gray sm" onclick="addBlock()">➕ Thêm khối</button>
      <label style="font-weight:600;font-size:13.5px"><input type="checkbox" name="needs_review" <?= ($editPage['needs_review'] ?? 0)?'checked':'' ?>> 🔍 Nội dung chưa rõ — cần kiểm tra</label>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="save_page" value="1">💾 Lưu trang</button>
      <?php if ($editPage): ?><a class="btn gray" href="pages.php?book=<?= $bookId ?>">Bỏ sửa</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Trang của sách (<?= count($pages) ?>)</h2>
  <?php foreach ($pages as $p): ?>
  <div class="page-item">
    <div><strong>Trang <?= (int)$p['page_no'] ?></strong> — <?= e($p['title'] ?: '(không tiêu đề)') ?>
      <?= $p['needs_review'] ? '<span class="badge badge-cho_duyet">🔍 cần kiểm tra</span>' : '' ?>
      <span class="badge badge-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></div>
    <div class="toolbar">
      <a class="btn sm" href="pages.php?book=<?= $bookId ?>&edit=<?= $p['id'] ?>">Sửa</a>
      <form method="post" onsubmit="return confirm('Xóa trang?')"><input type="hidden" name="book_id" value="<?= $bookId ?>"><button class="btn red sm" name="delete_page" value="<?= $p['id'] ?>">Xóa</button></form>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script>
function addBlock() {
  const d = document.createElement('div');
  d.className = 'block-row';
  d.innerHTML = `<select class="sel" name="block_type[]">
    <option value="paragraph">Đoạn văn</option><option value="heading">Tiêu đề</option><option value="callout">Khối chú ý (cần kiểm tra)</option></select>
    <button type="button" class="btn red sm" onclick="this.parentNode.remove()">Xóa khối</button>
    <textarea class="ta" name="block_text[]" rows="2" style="width:100%;margin-top:8px"></textarea>`;
  document.getElementById('blocks').appendChild(d);
}
</script>
<?php admin_footer();
