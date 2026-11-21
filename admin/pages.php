<?php
require __DIR__.'/_bootstrap.php';
if (!isset($_SESSION['uid'])) { header('Location: index.php'); exit; }

$msg = null; $err = null;
$books = db()->query("SELECT id,title FROM books ORDER BY title")->fetchAll();
$bookId = (int)($_GET['book'] ?? ($_POST['book_id'] ?? 0));

// Kéo-thả sắp xếp lại thứ tự trang (gọi bằng fetch từ JS) — phải chạy trước khi render header
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reorder'])) {
    header('Content-Type: application/json; charset=utf-8');
    $order = json_decode($_POST['reorder'] ?? '[]', true);
    if (!is_array($order)) { echo json_encode(['ok'=>false]); exit; }
    // Gán số tạm âm để tránh đụng ràng buộc duy nhất (book_id, page_no), rồi mới gán số thật
    $st = db()->prepare("UPDATE pages SET page_no=? WHERE id=? AND book_id=".$bookId);
    $i = 0;
    foreach ($order as $id) $st->execute([--$i, (int)$id]);
    $i = 0;
    foreach ($order as $id) $st->execute([++$i, (int)$id]);
    audit('sua', 'page', 0, 'Sắp xếp lại thứ tự trang sách #'.$bookId);
    echo json_encode(['ok'=>true]); exit;
}

admin_header('Trang sách', 'pages');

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
    flash('Đã lưu trang.');
    header('Location: pages.php?book='.$bookId.($pid ? '&edit='.$pid : '')); exit;
}

// Xóa trang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_page'])) {
    db()->prepare("DELETE FROM pages WHERE id=?")->execute([(int)$_POST['delete_page']]);
    audit('xoa', 'page', (int)$_POST['delete_page']);
    flash('Đã xóa trang.');
    header('Location: pages.php?book='.$bookId); exit;
}

$editPage = null; $pages = [];
if ($bookId) {
    $st = db()->prepare("SELECT * FROM pages WHERE book_id=? ORDER BY page_no"); $st->execute([$bookId]); $pages = $st->fetchAll();
    if (isset($_GET['edit'])) {
        foreach ($pages as $p) if ($p['id'] === (int)$_GET['edit']) $editPage = $p;
    }
}
$blocks = $editPage ? (json_decode($editPage['content'], true) ?: []) : [];

$blockTypes = [
    'paragraph' => '📝 Đoạn văn',
    'heading'   => '🔖 Tiêu đề mục',
    'callout'   => '🔍 Khối chú ý (cần kiểm tra)',
    'image'     => '🖼️ Ảnh (URL)',
    'video'     => '🎬 Video (URL nhúng)',
    'quote'     => '❝ Trích dẫn',
    'list'      => '📋 Danh sách (mỗi dòng một ý)',
];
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
  <h2><?= $editPage ? '✏️ Sửa bài #'.(int)$editPage['page_no'] : '➕ Thêm bài mới' ?></h2>
  <form method="post" id="pageForm">
    <input type="hidden" name="book_id" value="<?= $bookId ?>">
    <input type="hidden" name="page_id" value="<?= (int)($editPage['id'] ?? 0) ?>">
    <div class="form-grid">
      <label class="f">Số bài <input class="txt" type="number" name="page_no" value="<?= (int)($editPage['page_no'] ?? (count($pages)+1)) ?>" <?= $editPage?'readonly':'' ?>></label>
      <label class="f">Tiêu đề bài <input class="txt" name="title" value="<?= e($editPage['title'] ?? '') ?>" required></label>
    </div>
    <p style="margin:14px 0 6px;font-weight:600;font-size:13.5px">Nội dung dạng khối — kéo biểu tượng ⠿ để sắp xếp lại các khối:</p>
    <div class="blocks-editor" id="blocks">
      <?php foreach ($blocks as $b): ?>
      <div class="block-row" draggable="false">
        <div class="block-head">
          <span class="drag-handle" title="Kéo để sắp xếp" style="cursor:grab">⠿</span>
          <select class="sel" name="block_type[]" onchange="syncPreview(this)">
            <?php foreach ($blockTypes as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($b['type'] ?? '')===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" class="btn gray sm" onclick="moveBlock(this,-1)" title="Đưa lên">↑</button>
          <button type="button" class="btn gray sm" onclick="moveBlock(this,1)" title="Đưa xuống">↓</button>
          <button type="button" class="btn red sm" onclick="delBlock(this)">Xóa khối</button>
        </div>
        <textarea class="ta" name="block_text[]" rows="2" style="width:100%;margin-top:8px" oninput="syncPreview(this)" placeholder="<?= e(hintFor(thisFormType(this))) ?>"><?= e($b['text'] ?? '') ?></textarea>
        <div class="block-preview"></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="toolbar" style="flex-wrap:wrap;gap:8px">
      <?php foreach ($blockTypes as $v=>$l): ?>
      <button type="button" class="btn gray sm" onclick="addBlock('<?= $v ?>')">➕ <?= e($l) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <label style="font-weight:600;font-size:13.5px"><input type="checkbox" name="needs_review" <?= ($editPage['needs_review'] ?? 0)?'checked':'' ?>> 🔍 Nội dung chưa rõ — cần kiểm tra</label>
      <span id="wordCount" style="color:var(--muted);font-size:13px;margin-left:auto"></span>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="save_page" value="1">💾 Lưu bài</button>
      <?php if ($editPage): ?><a class="btn gray" href="pages.php?book=<?= $bookId ?>">Bỏ sửa</a><?php endif; ?>
      <a class="btn gray" href="../doc.php?book=<?= $bookId ?>" target="_blank">👁 Xem trước trên website</a>
    </div>
  </form>
</div>

<div class="panel" id="pageListPanel">
  <h2>Bài của sách (<?= count($pages) ?>)</h2>
  <p style="color:var(--muted);font-size:13.5px;margin:0 0 12px">Kéo thẻ bài lên xuống để sắp xếp thứ tự — hệ thống tự lưu ngay.</p>
  <div id="pageList" style="display:flex;flex-direction:column;gap:8px">
  <?php foreach ($pages as $p): ?>
  <div class="page-item" draggable="true" data-id="<?= $p['id'] ?>" style="display:flex;justify-content:space-between;align-items:center;cursor:grab">
    <div style="display:flex;gap:10px;align-items:center;min-width:0">
      <span class="drag-handle" style="cursor:grab;opacity:.5">⠿</span>
      <span style="flex:none;font-weight:700;color:var(--blue)">Bài <?= (int)$p['page_no'] ?></span>
      <strong style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($p['title'] ?: '(chưa tiêu đề)') ?></strong>
      <?= $p['needs_review'] ? '<span class="badge badge-cho_duyet">🔍 cần kiểm tra</span>' : '' ?>
      <span class="badge badge-<?= e($p['status']) ?>"><?= e($p['status']) ?></span>
    </div>
    <div class="toolbar" style="flex:none">
      <a class="btn sm" href="pages.php?book=<?= $bookId ?>&edit=<?= $p['id'] ?>">Sửa</a>
      <form method="post" onsubmit="return confirm('Xóa bài này?')"><input type="hidden" name="book_id" value="<?= $bookId ?>"><button class="btn red sm" name="delete_page" value="<?= $p['id'] ?>">Xóa</button></form>
    </div>
  </div>
  <?php endforeach; ?>
  </div>
</div>

<style>
.block-row{border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px;background:#fff;transition:box-shadow .15s,border-color .15s}
.block-row.dragging{opacity:.45;border-style:dashed}
.block-row.drag-over{border-color:var(--blue);box-shadow:0 0 0 3px rgba(15,61,186,.15)}
.block-head{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.block-head .sel{flex:1;min-width:180px}
.block-preview{margin-top:8px;padding:10px 12px;background:var(--bg,#f6f8fc);border-radius:8px;font-size:13.5px;color:#333;display:none}
.block-preview.show{display:block}
.page-item.dragging{opacity:.45;border-style:dashed}
.page-item.drag-over{border-top:3px solid var(--blue)}
#pageList .page-item{padding:10px 12px}
</style>

<script>
const blockHints = {
  paragraph: 'Nhập nội dung đoạn văn…',
  heading: 'Nhập tiêu đề mục…',
  callout: 'Ghi chú nội dung chưa rõ, cần đối chiếu nguồn…',
  image: 'Dán URL ảnh (https://…)',
  video: 'Dán URL nhúng video (https://www.youtube.com/embed/…)',
  quote: 'Nhập câu trích dẫn…',
  list: 'Mỗi dòng một ý danh sách…'
};
function hintFor(sel){ return blockHints[sel?.value] || ''; }
function thisFormType(el){ return el?.closest('.block-row')?.querySelector('select[name="block_type[]"]'); }

function syncPreview(ta){
  const row = ta.closest('.block-row');
  const type = row.querySelector('select[name="block_type[]"]').value;
  const pv = row.querySelector('.block-preview');
  const txt = ta.value.trim();
  ta.placeholder = blockHints[type] || '';
  if (!txt){ pv.classList.remove('show'); return; }
  pv.classList.add('show');
  if (type === 'image' || type === 'video'){
    pv.innerHTML = type === 'image'
      ? `<img src="${escapeHtml(txt)}" style="max-width:100%;max-height:160px;border-radius:8px" onerror="this.replaceWith('⚠ Không tải được ảnh')">`
      : `<iframe src="${escapeHtml(txt)}" style="width:100%;aspect-ratio:16/9;border:0;border-radius:8px" loading="lazy"></iframe>`;
  } else if (type === 'heading'){
    pv.innerHTML = `<strong style="color:var(--blue)">${escapeHtml(txt)}</strong>`;
  } else if (type === 'list'){
    pv.innerHTML = '<ul style="margin:0 0 0 18px">' + txt.split('\n').filter(Boolean).map(l=>`<li>${escapeHtml(l)}</li>`).join('') + '</ul>';
  } else {
    pv.textContent = txt.slice(0, 220) + (txt.length > 220 ? '…' : '');
  }
  updateWordCount();
}
function escapeHtml(s){ const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

function addBlock(type){
  const d = document.createElement('div');
  d.className = 'block-row';
  d.innerHTML = `<div class="block-head">
    <span class="drag-handle" title="Kéo để sắp xếp" style="cursor:grab">⠿</span>
    <select class="sel" name="block_type[]" onchange="syncPreview(this.closest('.block-row').querySelector('textarea'))">
      ${Object.entries(blockHints).map(([v])=>`<option value="${v}" ${v===type?'selected':''}>${{paragraph:'📝 Đoạn văn',heading:'🔖 Tiêu đề mục',callout:'🔍 Khối chú ý (cần kiểm tra)',image:'🖼️ Ảnh (URL)',video:'🎬 Video (URL nhúng)',quote:'❝ Trích dẫn',list:'📋 Danh sách (mỗi dòng một ý)'}[v]}</option>`).join('')}
    </select>
    <button type="button" class="btn gray sm" onclick="moveBlock(this,-1)" title="Đưa lên">↑</button>
    <button type="button" class="btn gray sm" onclick="moveBlock(this,1)" title="Đưa xuống">↓</button>
    <button type="button" class="btn red sm" onclick="delBlock(this)">Xóa khối</button>
  </div>
  <textarea class="ta" name="block_text[]" rows="2" style="width:100%;margin-top:8px" oninput="syncPreview(this)"></textarea>
  <div class="block-preview"></div>`;
  document.getElementById('blocks').appendChild(d);
  d.querySelector('textarea').focus();
}
function delBlock(btn){
  if (confirm('Xóa khối này?')) btn.closest('.block-row').remove(), updateWordCount();
}
function moveBlock(btn,dir){
  const row = btn.closest('.block-row');
  const parent = row.parentNode;
  if (dir < 0 && row.previousElementSibling) parent.insertBefore(row, row.previousElementSibling);
  else if (dir > 0 && row.nextElementSibling) parent.insertBefore(row.nextElementSibling, row);
}

function updateWordCount(){
  const total = [...document.querySelectorAll('#blocks textarea')].map(t=>t.value.trim()).filter(Boolean).join(' ');
  const words = total ? total.split(/\s+/).length : 0;
  const el = document.getElementById('wordCount');
  if (el) el.textContent = `Tổng ${words} từ`;
}

// Kéo-thả khối nội dung
document.getElementById('blocks').addEventListener('dragstart', e=>{
  const row = e.target.closest('.block-row'); if (!row) return;
  e.dataTransfer.setData('text/plain','block'); window.__dragRow = row; row.classList.add('dragging');
});
document.getElementById('blocks').addEventListener('dragend', ()=>{
  document.querySelectorAll('.block-row.dragging,.block-row.drag-over').forEach(r=>r.classList.remove('dragging','drag-over'));
});
document.getElementById('blocks').addEventListener('dragover', e=>{
  const row = e.target.closest('.block-row'); if (!row || row === window.__dragRow) return;
  e.preventDefault();
  document.querySelectorAll('.block-row').forEach(r=>r.classList.remove('drag-over'));
  row.classList.add('drag-over');
});
document.getElementById('blocks').addEventListener('drop', e=>{
  const row = e.target.closest('.block-row'); if (!row || !window.__dragRow || row === window.__dragRow) return;
  e.preventDefault();
  row.parentNode.insertBefore(window.__dragRow, row);
  row.classList.remove('drag-over');
});

// Kéo-thả sắp xếp trang (lưu tự động)
const pageList = document.getElementById('pageList');
if (pageList){
  let dragEl = null;
  pageList.addEventListener('dragstart', e=>{
    dragEl = e.target.closest('.page-item'); if (!dragEl) return;
    e.dataTransfer.setData('text/plain','page'); dragEl.classList.add('dragging');
  });
  pageList.addEventListener('dragend', ()=>{
    document.querySelectorAll('.page-item.dragging,.page-item.drag-over').forEach(r=>r.classList.remove('dragging','drag-over'));
    const ids = [...pageList.querySelectorAll('.page-item')].map(el=>el.dataset.id);
    fetch(location.pathname+'?book=<?= $bookId ?>', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'reorder=' + encodeURIComponent(JSON.stringify(ids))
    }).then(r=>r.json()).then(d=>{
      if (d.ok){ [...pageList.querySelectorAll('.page-item')].forEach((el,i)=>{
        const badge = el.querySelector('span[style*="font-weight:700"]');
        if (badge) badge.textContent = 'Bài ' + (i+1);
      }); }
    });
  });
  pageList.addEventListener('dragover', e=>{
    const item = e.target.closest('.page-item'); if (!item || item === dragEl) return;
    e.preventDefault();
    document.querySelectorAll('.page-item').forEach(r=>r.classList.remove('drag-over'));
    item.classList.add('drag-over');
  });
  pageList.addEventListener('drop', e=>{
    const item = e.target.closest('.page-item'); if (!item || !dragEl || item === dragEl) return;
    e.preventDefault();
    item.parentNode.insertBefore(dragEl, item);
    item.classList.remove('drag-over');
  });
}

// Khởi tạo preview các khối có sẵn
document.querySelectorAll('#blocks textarea').forEach(syncPreview);
updateWordCount();
</script>
<?php endif; ?>
<?php admin_footer();
