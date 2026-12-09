<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin','bien_tap','kiem_duyet']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') admin_verify_csrf();

$msg = null; $err = null;
$books = db()->query("SELECT id,title,status FROM books ORDER BY title")->fetchAll();
$bookId = (int)($_GET['book'] ?? ($_POST['book_id'] ?? 0));
$bookStatus = array_column($books, 'status', 'id')[$bookId] ?? null;
$bookInReader = in_array($bookStatus, [STATUS_APPROVED, STATUS_PUBLISHED], true);

// Reorder the complete book inside one transaction, with membership checks.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reorder'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $order = json_decode($_POST['reorder'], true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($order) || !$bookId) throw new RuntimeException('Thiếu sách hoặc danh sách bài.');
        $order = array_map('intval', $order);
        db()->beginTransaction();
        $q = db()->prepare('SELECT id FROM pages WHERE book_id=? ORDER BY page_no FOR UPDATE');
        $q->execute([$bookId]); $actual = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        $check = $order; sort($check); $expected = $actual; sort($expected);
        if ($check !== $expected || count(array_unique($order)) !== count($order)) throw new RuntimeException('Danh sách đã thay đổi. Hãy tải lại trang.');
        $q = db()->prepare('UPDATE pages SET page_no=? WHERE id=? AND book_id=?');
        foreach ($order as $i=>$id) $q->execute([-($i+1), $id, $bookId]);
        foreach ($order as $i=>$id) $q->execute([$i+1, $id, $bookId]);
        audit('sap_xep', 'book', $bookId);
        db()->commit(); echo json_encode(['ok'=>true]);
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        http_response_code(409); echo json_encode(['ok'=>false,'error'=>$ex->getMessage()],JSON_UNESCAPED_UNICODE);
    }
    exit;
}
function page_revision(array $page, string $note): void {
    db()->prepare('INSERT INTO book_versions (book_id,snapshot,note,created_by) VALUES (?,?,?,?)')
       ->execute([$page['book_id'], json_encode(['page'=>$page],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR), $note, $_SESSION['uid']]);
}
function page_fingerprint(array $p): string {
    return hash('sha256', json_encode([$p['title'],$p['content'],(int)$p['needs_review']]));
}

// Chuẩn hóa 1 khối nội dung từ JSON do trình soạn thảo gửi lên; trả về null nếu khối rỗng/không hợp lệ
function block_sanitize($b): ?array {
    if (!is_array($b)) return null;
    $t = (string)($b['type'] ?? '');
    switch ($t) {
        case 'title': case 'heading': case 'paragraph': case 'quote': case 'callout': case 'list': case 'table':
            $text = trim((string)($b['text'] ?? ''));
            if ($text === '') return null;
            return ['type' => $t, 'text' => $text];
        case 'image': case 'video': case 'audio':
            $url = trim((string)($b['url'] ?? ($b['text'] ?? '')));
            if ($url === '') return null;
            return ['type' => $t, 'url' => $url, 'caption' => trim((string)($b['caption'] ?? '')), 'source'=>trim((string)($b['source']??''))];
        case 'media_row':
            $items = [];
            foreach ((array)($b['items'] ?? []) as $it) {
                if (!is_array($it)) continue;
                $url = trim((string)($it['url'] ?? ''));
                if ($url === '') continue;
                if (!preg_match('~^(https?://|/(?!/))~i', $url)) throw new RuntimeException('Media phải dùng URL http(s) hoặc đường dẫn nội bộ.');
                $items[] = ['type'=>in_array($it['type'] ?? '', ['image','video','audio'],true)?$it['type']:'image', 'url'=>$url, 'caption'=>(string)($it['caption'] ?? ''), 'source'=>(string)($it['source'] ?? '')];
            }
            if (!$items) return null;
            return ['type'=>'media_row','columns'=>max(1,min(4,(int)($b['columns'] ?? 2))), 'ratio'=>in_array($b['ratio'] ?? '', ['equal','wide_left','wide_right'],true)?$b['ratio']:'equal', 'fit'=>($b['fit'] ?? '')==='cover'?'cover':'contain', 'caption'=>(string)($b['caption'] ?? ''), 'items'=>$items];
        case 'gallery':
            $items = [];
            foreach ((array)($b['items'] ?? []) as $it) {
                $it = is_array($it) ? $it : [];
                $u = trim((string)($it['url'] ?? ''));
                if ($u === '') continue;
                $items[] = ['url' => $u, 'caption' => trim((string)($it['caption'] ?? ''))];
            }
            if (!$items) return null;
            return ['type' => 'gallery', 'items' => $items, 'caption' => trim((string)($b['caption'] ?? ''))];
        case 'html':
            $html = (string)($b['html'] ?? '');
            if (trim($html) === '') return null;
            return ['type' => 'html', 'html' => $html];
        case 'divider':
            return ['type' => 'divider'];
        case 'quiz':
            $qs = [];
            foreach ((array)($b['questions'] ?? []) as $q) {
                $q = is_array($q) ? $q : [];
                $qt = trim((string)($q['q'] ?? ''));
                if ($qt === '') continue;
                $rawOptions = array_values((array)($q['options'] ?? []));
                $chosen = (int)($q['correct'] ?? -1); $opts=[]; $c=-1;
                foreach ($rawOptions as $optionIndex=>$optionText) {
                    $optionText=trim((string)$optionText);
                    if ($optionText==='') continue;
                    if ($optionIndex===$chosen) $c=count($opts);
                    $opts[]=$optionText;
                }
                if (count($opts)<2 || $c<0) throw new RuntimeException('Mỗi câu hỏi cần ít nhất hai đáp án và một đáp án đúng không để trống.');
                $qs[] = ['q' => $qt, 'options' => $opts, 'correct' => $c, 'explain' => trim((string)($q['explain'] ?? ''))];
            }
            if (!$qs) return null;
            return ['type' => 'quiz', 'title' => trim((string)($b['title'] ?? '')) ?: 'Bộ câu hỏi trắc nghiệm', 'questions' => $qs];
    }
    throw new RuntimeException('Có loại khối chưa được hỗ trợ. Nội dung chưa được lưu để tránh mất dữ liệu.');
}

// Save with conflict protection and a snapshot of the exact previous content.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_page'])) {
    try {
        $pid = (int)($_POST['page_id'] ?? 0);
        $wasNew=$pid===0;
        if (!$bookId) throw new RuntimeException('Chưa chọn sách.');
        if ((int)($_POST['block_count']??-1)!==count((array)($_POST['block_json']??[]))) throw new RuntimeException('Dữ liệu bài chưa đầy đủ. Giữ bản nháp và kiểm tra giới hạn max_input_vars của hosting.');
        $blocks = [];
        foreach ((array)($_POST['block_json'] ?? []) as $raw) {
            $block = block_sanitize(json_decode((string)$raw,true,512,JSON_THROW_ON_ERROR));
            if ($block !== null) $blocks[] = $block;
        }
        $json = json_encode($blocks, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $title = trim($_POST['title'] ?? '');
        if ($title === '' || mb_strlen($title)>200) throw new RuntimeException('Tiêu đề cần từ 1 đến 200 ký tự.');
        $needs = isset($_POST['needs_review']) ? 1 : 0;
        db()->beginTransaction();
        $lock = db()->prepare('SELECT id FROM books WHERE id=? FOR UPDATE'); $lock->execute([$bookId]);
        if (!$lock->fetch()) throw new RuntimeException('Không tìm thấy sách.');
        if ($pid) {
            $q=db()->prepare('SELECT * FROM pages WHERE id=? AND book_id=? FOR UPDATE'); $q->execute([$pid,$bookId]); $old=$q->fetch();
            if (!$old || !hash_equals(page_fingerprint($old),(string)($_POST['version_token'] ?? ''))) throw new RuntimeException('Bài đã được sửa ở cửa sổ khác. Bản nháp của bạn được giữ trên trình duyệt; hãy tải lại và đối chiếu trước khi lưu.');
            page_revision($old,'page_edit:'.$pid);
            db()->prepare('UPDATE pages SET title=?,content=?,needs_review=? WHERE id=? AND book_id=?')->execute([$title,$json,$needs,$pid,$bookId]);
        } else {
            $q=db()->prepare('SELECT COALESCE(MAX(page_no),0)+1 FROM pages WHERE book_id=?'); $q->execute([$bookId]); $no=(int)$q->fetchColumn();
            db()->prepare("INSERT INTO pages (book_id,page_no,title,content,needs_review,status) VALUES (?,?,?,?,?,'nhap')")->execute([$bookId,$no,$title,$json,$needs]);
            $pid=(int)db()->lastInsertId();
        }
        db()->prepare('UPDATE books SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$bookId]);
        audit('luu_bai','page',$pid,$title); db()->commit();
        header('Location: pages.php?book='.$bookId.'&edit='.$pid.'&saved=1'.($wasNew?'&from_new=1':'')); exit;
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        $err=$ex instanceof PDOException?'Không lưu được. Vui lòng kiểm tra dữ liệu và thử lại; bản nháp vẫn được giữ.':$ex->getMessage();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_page'])) {
    require_role(['admin']);
    try {
        db()->beginTransaction();
        $q=db()->prepare('SELECT * FROM pages WHERE id=? AND book_id=? FOR UPDATE'); $q->execute([(int)$_POST['delete_page'],$bookId]); $old=$q->fetch();
        if (!$old) throw new RuntimeException('Không tìm thấy bài.');
        page_revision($old,'page_delete:'.$old['id']);
        db()->prepare('DELETE FROM pages WHERE id=? AND book_id=?')->execute([$old['id'],$bookId]);
        audit('xoa','page',$old['id']); db()->commit();
        header('Location: pages.php?book='.$bookId); exit;
    } catch (Throwable $ex) { if(db()->inTransaction())db()->rollBack(); $err='Không xóa được bài.'; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_revision'])) {
    try {
        db()->beginTransaction();
        $q=db()->prepare('SELECT * FROM book_versions WHERE id=? AND book_id=?'); $q->execute([(int)$_POST['restore_revision'],$bookId]); $v=$q->fetch();
        $snapshot=$v?json_decode($v['snapshot'],true):null; $restore=$snapshot['page']??null;
        if (!$restore || (int)$restore['book_id']!==$bookId) throw new RuntimeException('Phiên bản không hợp lệ.');
        $q=db()->prepare('SELECT * FROM pages WHERE id=? AND book_id=? FOR UPDATE'); $q->execute([(int)$restore['id'],$bookId]); $old=$q->fetch();
        if (!$old || !hash_equals(page_fingerprint($old),(string)($_POST['version_token']??''))) throw new RuntimeException('Bài đã thay đổi. Tải lại trước khi khôi phục.');
        page_revision($old,'page_restore:'.$old['id']);
        db()->prepare('UPDATE pages SET title=?,content=?,needs_review=? WHERE id=? AND book_id=?')->execute([$restore['title'],$restore['content'],$restore['needs_review'],$old['id'],$bookId]);
        db()->prepare('UPDATE books SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$bookId]);
        audit('khoi_phuc','page',$old['id']);db()->commit();
        header('Location: pages.php?book='.$bookId.'&edit='.$old['id'].'&saved=1');exit;
    }catch(Throwable $ex){if(db()->inTransaction())db()->rollBack();$err='Không khôi phục được: '.$ex->getMessage();}
}

$editPage = null; $pages = [];
if ($bookId) {
    $st = db()->prepare("SELECT * FROM pages WHERE book_id=? ORDER BY page_no"); $st->execute([$bookId]); $pages = $st->fetchAll();
    if (isset($_GET['edit'])) {
        foreach ($pages as $p) if ((int)$p['id'] === (int)$_GET['edit']) $editPage = $p;
    }
}
// Keep submitted edits visible after a validation error.
if ($err && isset($_POST['save_page'])) {
    $editPage = $editPage ?: ['id'=>(int)($_POST['page_id']??0),'page_no'=>(int)($_POST['page_no']??1),'content'=>'[]'];
    $editPage['title']=$_POST['title']??'';
    $editPage['needs_review']=isset($_POST['needs_review'])?1:0;
    $editPage['content']='['.implode(',',(array)($_POST['block_json']??[])).']';
}
admin_header('Biên soạn bài & trang sách','pages');
flash($err,true);
if (isset($_GET['saved'])) flash('Đã lưu bài. Phiên bản trước được giữ trong lịch sử.');
// Khối cũ lưu dạng {type,text} → quy về dạng mới để trình soạn thảo hiểu
$blocks = $editPage ? (json_decode($editPage['content'], true) ?: []) : [];
$blocks = array_map(function ($b) {
    if (!is_array($b)) return $b;
    if (in_array($b['type'] ?? '', ['image','video'], true) && isset($b['text']) && !isset($b['url'])) {
        $b['url'] = $b['text']; unset($b['text']);
    }
    return $b;
}, $blocks);

// Loại khối hiển thị trên bảng chọn
$blockTypes = [
    'title'     => '🏷️ Tiêu đề bài',
    'heading'   => '🔖 Tiêu đề mục',
    'paragraph' => '📝 Đoạn văn',
    'image'     => '🖼️ Ảnh (kèm chú thích)',
    'video'     => '🎬 Video (kèm chú thích)',
    'audio'     => '🎧 Âm thanh (kèm chú thích)',
    'media_row' => '▦ Hàng media (1–4 cột)',
    'gallery'   => '🖼️ Thư viện ảnh (nhiều ảnh)',
    'html'      => '🧩 HTML tự do',
    'quiz'      => '❓ Bộ câu hỏi trắc nghiệm',
    'list'      => '📋 Danh sách (mỗi dòng một ý)',
    'quote'     => '❝ Trích dẫn',
    'table'     => '📊 Bảng (ô cells ngăn bằng |)',
    'callout'   => '🔍 Khối chú ý (cần kiểm tra)',
    'divider'   => '➖ Đường kẻ ngắn',
];
// Thư viện media cho nút "Chọn từ thư viện" (tối đa 300 mục gần nhất)
$mediaAll = [];
try { $mediaAll = db()->query("SELECT id,url,type,caption FROM media ORDER BY id DESC LIMIT 300")->fetchAll(); } catch (PDOException $ex) {}
?>
<div class="panel book-selector">
  <h2>Chọn sách để soạn trang</h2>
  <form method="get" class="toolbar">
    <input class="txt" id="bookSearch" type="search" placeholder="Gõ tên sách để lọc…" aria-label="Lọc sách"><select class="sel" id="bookSelect" name="book" onchange="this.form.submit()">
      <option value="">— Chọn sách —</option>
      <?php foreach ($books as $b): ?><option value="<?= $b['id'] ?>" <?= $bookId===(int)$b['id']?'selected':'' ?>><?= e($b['title']) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>

<?php if ($bookId): ?>
<div class="panel">
  <h2><?= $editPage ? '✏️ Sửa bài #'.(int)$editPage['page_no'] : '➕ Thêm bài mới' ?></h2>
  <?php if ($bookStatus !== null): ?>
    <p class="help"><?= $bookInReader
      ? 'Sách đang mở trong trình đọc. Nội dung lưu vào sách có thể xuất hiện ngay trên website.'
      : 'Sách đang biên tập. Dùng chế độ xem trước để kiểm tra nội dung đã lưu.' ?>
      <a href="/doc.php?book=<?= $bookId ?><?= $bookInReader ? '' : '&amp;preview=1' ?>"><?= $bookInReader ? 'Mở trình đọc' : 'Xem trước sách' ?></a>
    </p>
  <?php endif; ?>
  <form method="post" id="pageForm">
    <?= admin_csrf_field() ?>
    <input type="hidden" name="block_count" value="0">
    <input type="hidden" name="version_token" value="<?= e($err ? (string)($_POST['version_token']??'') : ($editPage ? page_fingerprint($editPage) : '')) ?>">
    <div class="editor-commandbar"><span id="draftStatus" role="status">Sẵn sàng soạn thảo</span><div class="toolbar"><button type="button" class="btn gray sm" id="previewDraft">Xem trước bản đang sửa</button><button class="btn" name="save_page" value="1">Lưu bài <kbd>⌘/Ctrl S</kbd></button></div></div>
    <input type="hidden" name="book_id" value="<?= $bookId ?>">
    <input type="hidden" name="page_id" value="<?= (int)($editPage['id'] ?? 0) ?>">
    <div class="form-grid">
      <label class="f">Số thứ tự (tự động) <input class="txt" type="number" name="page_no" value="<?= (int)($editPage['page_no'] ?? (count($pages)+1)) ?>" readonly></label>
      <label class="f">Tiêu đề bài <input class="txt" name="title" maxlength="200" value="<?= e($editPage['title'] ?? '') ?>" required></label>
    </div>
    <p style="margin:14px 0 6px;font-weight:600;font-size:13.5px">Nội dung dạng khối — bấm nút để chèn khối mới, kéo biểu tượng ⠿ để sắp xếp lại:</p>
    <div class="editor-tools toolbar"><button type="button" class="btn gray sm" id="collapseBlocks">Thu gọn khối</button><button type="button" class="btn gray sm" id="expandBlocks">Mở tất cả</button><button type="button" class="btn gray sm" onclick="addBlock('media_row')">▦ Thêm hàng media</button></div><div class="blocks-editor" id="blocks"></div>
    <div class="toolbar" style="flex-wrap:wrap;gap:8px;border:1px dashed var(--line);border-radius:12px;padding:10px;background:var(--bg,#f6f8fc)">
      <span style="font-weight:600;font-size:13px;color:var(--muted)">➕ Chèn khối:</span>
      <?php foreach ($blockTypes as $v=>$l): ?>
      <button type="button" class="btn gray sm" onclick="addBlock('<?= $v ?>')"><?= e($l) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <label style="font-weight:600;font-size:13.5px"><input type="checkbox" name="needs_review" <?= ($editPage['needs_review'] ?? 0)?'checked':'' ?>> 🔍 Nội dung chưa rõ — cần kiểm tra</label>
      <span id="wordCount" style="color:var(--muted);font-size:13px;margin-left:auto"></span>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="save_page" value="1">💾 Lưu bài</button>
      <?php if ($editPage): ?><a class="btn gray" href="pages.php?book=<?= $bookId ?>">Bỏ sửa</a><?php endif; ?>
      <?php if ($editPage): ?><a class="btn gray" href="/doc.php?book=<?= $bookId ?>&p=<?= (int)$editPage['page_no'] ?>&preview=1" target="_blank" rel="noopener">Mở bản đã lưu trên website</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="panel" id="pageListPanel">
  <h2>Mục lục sách · <?= count($pages) ?> bài</h2><a class="btn sm" href="pages.php?book=<?= $bookId ?>">＋ Thêm bài mới</a><input class="txt" id="pageSearch" type="search" placeholder="Tìm bài theo tên hoặc số bài…" aria-label="Tìm bài trong sách">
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
      <?php if ($U['role']==='admin'): ?><form method="post" onsubmit="return confirm('Xóa bài này?')"><?= admin_csrf_field() ?><input type="hidden" name="book_id" value="<?= $bookId ?>"><button class="btn red sm" name="delete_page" value="<?= $p['id'] ?>">Xóa</button></form><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  </div>
</div>

<?php if ($editPage && !$err): $revisions=db()->prepare("SELECT id,snapshot,created_at FROM book_versions WHERE book_id=? AND note IN (?,?) ORDER BY id DESC LIMIT 12");$revisions->execute([$bookId,'page_edit:'.$editPage['id'],'page_restore:'.$editPage['id']]); ?>
<details class="panel revision-panel"><summary>Lịch sử bài · khôi phục phiên bản trước</summary><p class="help">Mỗi lần lưu đều giữ nguyên bản trước. Khôi phục cũng tạo một bản sao lưu.</p>
<?php foreach($revisions->fetchAll() as $revision): ?><form method="post" class="toolbar"><?= admin_csrf_field() ?><input type="hidden" name="book_id" value="<?= $bookId ?>"><input type="hidden" name="version_token" value="<?= e(page_fingerprint($editPage)) ?>"><span><?= e($revision['created_at']) ?></span><button class="btn gray sm" name="restore_revision" value="<?= (int)$revision['id'] ?>" onclick="return confirm('Khôi phục nội dung bản này? Bản hiện tại sẽ được sao lưu.');">Khôi phục bản này</button></form><?php endforeach; ?></details>
<?php endif; ?>
<style>
.block-row{border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px;background:#fff;transition:box-shadow .15s,border-color .15s}
.block-row.dragging{opacity:.45;border-style:dashed}
.block-row.drag-over{border-color:var(--blue);box-shadow:0 0 0 3px rgba(15,61,186,.15)}
.block-head{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.block-head .sel{flex:1;min-width:180px}
.block-body{margin-top:8px;display:flex;flex-direction:column;gap:8px}
.block-body input.txt,.block-body textarea.ta{width:100%}
.block-preview{padding:10px 12px;background:var(--bg,#f6f8fc);border-radius:8px;font-size:13.5px;color:#333;display:none}
.block-preview.show{display:block}
.qz-item{border:1px solid var(--line);border-radius:10px;padding:10px;background:#fbfcff}
.qz-item .f{display:block;font-size:12.5px;color:var(--muted);margin:6px 0 3px;font-weight:600}
.opt-row{display:flex;gap:6px;align-items:center;margin:4px 0}
.opt-row input[type=radio]{accent-color:var(--blue)}
.page-item.dragging{opacity:.45;border-style:dashed}
.page-item.drag-over{border-top:3px solid var(--blue)}
#pageList .page-item{padding:10px 12px}
</style>

<script>
const EDITOR_CSRF=<?= json_encode(admin_csrf_token()) ?>;
const EDITOR_CONTEXT=<?= json_encode(['uid'=>$_SESSION['uid'],'book'=>$bookId,'page'=>(int)($editPage['id']??0),'columns'=>(int)setting('editor_columns','2'),'saved'=>isset($_GET['saved']),'fromNew'=>isset($_GET['from_new'])],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
</script><script src="/assets/js/editor-workspace.js?v=1"></script>
<script>
const BLOCK_LABELS = {
  title:'🏷️ Tiêu đề bài', heading:'🔖 Tiêu đề mục', paragraph:'📝 Đoạn văn',
  image:'🖼️ Ảnh (kèm chú thích)', video:'🎬 Video (kèm chú thích)', audio:'🎧 Âm thanh (kèm chú thích)',
  media_row:'▦ Hàng media (1–4 cột)', gallery:'🖼️ Thư viện ảnh (nhiều ảnh)', html:'🧩 HTML tự do',
  quiz:'❓ Bộ câu hỏi trắc nghiệm', list:'📋 Danh sách (mỗi dòng một ý)', quote:'❝ Trích dẫn',
  table:'📊 Bảng (ô cells ngăn bằng |)', callout:'🔍 Khối chú ý (cần kiểm tra)', divider:'➖ Đường kẻ ngắn'
};
const HINTS = {
  title:'Nhập tiêu đề lớn của bài…', heading:'Nhập tiêu đề mục…', paragraph:'Nhập nội dung đoạn văn…',
  quote:'Nhập câu trích dẫn…', callout:'Ghi chú nội dung chưa rõ, cần đối chiếu nguồn…',
  list:'Mỗi dòng một ý danh sách…', table:'Mỗi dòng một hàng, các ô ngăn bằng | (hàng đầu là tiêu đề cột)…'
};

function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}

// ----- thư viện media -----
const MEDIA = <?= json_encode($mediaAll, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function pickMedia(cb, multi){
  let box = document.getElementById('mediaPicker');
  if (!box) {
    box = document.createElement('div');
    box.id = 'mediaPicker';
    box.style.cssText = 'position:fixed;inset:0;background:rgba(9,17,35,.6);z-index:99;display:grid;place-items:center;padding:16px';
    box.innerHTML = '<div style="background:#fff;border-radius:14px;max-width:860px;width:100%;max-height:86vh;overflow:auto;padding:16px">'
      + '<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px">'
      + '<strong style="color:var(--blue)">Thư viện media</strong>'
      + '<button type="button" class="btn gray sm" id="mpClose">Xong / Đóng</button></div>'
      + '<div id="mpGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:8px"></div></div>';
    document.body.appendChild(box);
    box.addEventListener('click', e => {
      if (e.target === box || e.target.id === 'mpClose') { box.remove(); return; }
      const cell = e.target.closest('[data-mp-url]');
      if (!cell) return;
      box.onPick(cell.dataset.mpUrl, cell.dataset.mpCaption || '', cell.dataset.mpType || 'image');
      if (!box.dataset.multi) box.remove();
    });
  }
  box.onPick=cb;
  box.dataset.multi = multi ? '1' : '';
  setupMediaPicker(box);
  const grid = box.querySelector('#mpGrid');
  if (!MEDIA.length) {
    grid.innerHTML = '<div style="color:#667">Thư viện đang trống — vào mục <b>Media &amp; tài nguyên</b> để tải ảnh/video/âm thanh lên.</div>';
    return;
  }
  grid.innerHTML = MEDIA.map(m => `<button type="button" data-mp-url="${esc(m.url)}" data-mp-caption="${esc(m.caption||'')}" data-mp-type="${esc(m.type)}"
    style="border:1px solid var(--line);border-radius:10px;background:#fff;padding:6px;text-align:left;cursor:pointer">
    ${m.type==='image' ? `<img src="${esc(m.url)}" alt="" style="width:100%;height:76px;object-fit:cover;border-radius:6px">` : `<div style="height:76px;display:grid;place-items:center;font-size:22px">${m.type==='video'?'🎬':'🎧'}</div>`}
    <div style="font-size:11px;color:#556;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(m.caption || m.url.split('/').pop())}</div></button>`).join('');
}

function buildGalRow(it){
  const div = document.createElement('div');
  div.className = 'gal-item';
  div.style.cssText = 'display:flex;gap:6px;align-items:center;margin:6px 0';
  div.innerHTML = `
    <input class="txt" data-gurl placeholder="URL ảnh…" value="${esc(it.url||'')}" style="flex:2">
    <input class="txt" data-gcap placeholder="Chú thích ảnh…" value="${esc(it.caption||'')}" style="flex:2">
    <button type="button" class="btn gray sm" data-act="gimg" title="Chọn từ thư viện">🗂</button>
    <button type="button" class="btn red sm" data-act="delimg" title="Bỏ ảnh">✕</button>`;
  div.querySelector('[data-act=gimg]').addEventListener('click', () => {
    pickMedia((url, cap) => { div.querySelector('[data-gurl]').value = url; if (cap && !div.querySelector('[data-gcap]').value) div.querySelector('[data-gcap]').value = cap; div.closest('.block-row').dispatchEvent(new Event('input', {bubbles:true})); });
  });
  return div;
}
function ytEmbed(url){
  const m = String(url||'').match(/(?:youtube\.com\/(?:embed\/|watch\?v=)|youtu\.be\/)([\w-]{6,})/);
  return m ? 'https://www.youtube.com/embed/'+m[1] : url;
}

// ----- dựng giao diện cho 1 khối theo dữ liệu -----
function buildRow(block){
  const d = document.createElement('div');
  d.className = 'block-row';
  d.draggable = false;
  d.dataset.kind = block.type || 'paragraph';
  const t = block.type || 'paragraph';
  let body = '';

  if (['title','heading','paragraph','quote','callout','list','table'].includes(t)) {
    body = `<textarea class="ta" data-field="text" rows="${t==='paragraph'?4:2}" placeholder="${esc(HINTS[t]||'')}">${esc(block.text||'')}</textarea>`;
  } else if (t === 'image' || t === 'video' || t === 'audio') {
    const hint = t==='image' ? 'ảnh' : (t==='video' ? 'nhúng video (YouTube…)' : 'tệp âm thanh (mp3/m4a…)');
    body = `
      <input class="txt" data-field="url" placeholder="Dán URL ${hint} (https://…) hoặc chọn từ thư viện" value="${esc(block.url||'')}">
      <input class="txt" data-field="caption" placeholder="Chú thích dưới ${hint} (không bắt buộc)" value="${esc(block.caption||'')}">
      <input class="txt" data-field="source" placeholder="Nguồn ảnh, trang sách hoặc tác giả" value="${esc(block.source||'')}">
      <div><button type="button" class="btn gray sm" data-act="pick">🗂 Chọn từ thư viện media</button></div>`;
  } else if (t === 'media_row') {
    body = mediaRowFields(block);
  } else if (t === 'gallery') {
    body = `
      <input class="txt" data-field="caption" placeholder="Ghi chú chung dưới thư viện ảnh (không bắt buộc)" value="${esc(block.caption||'')}">
      <div class="gal-list"></div>
      <div>
        <button type="button" class="btn gray sm" data-act="addimg">➕ Thêm ảnh</button>
        <button type="button" class="btn gray sm" data-act="pickmulti">🗂 Chọn nhiều ảnh từ thư viện</button>
      </div>`;
  } else if (t === 'html') {
    body = `<textarea class="ta" data-field="html" rows="5" style="font-family:monospace" placeholder="Dán mã HTML tự do (iframe, bảng, nút, slideshow…)…">${esc(block.html||'')}</textarea>`;
  } else if (t === 'quiz') {
    body = `
      <input class="txt" data-field="qtitle" placeholder="Tên bộ câu hỏi (mặc định: Bộ câu hỏi trắc nghiệm)" value="${esc(block.title||'')}">
      <div class="qz-list"></div>
      <div><button type="button" class="btn gray sm" data-act="addq">➕ Thêm câu hỏi</button></div>`;
  }
  // divider: không có thân

  d.innerHTML = `
    <input type="hidden" name="block_json[]">
    <div class="block-head">
      <span class="drag-handle" title="Kéo để sắp xếp" style="cursor:grab">⠿</span>
      <select class="sel">${Object.entries(BLOCK_LABELS).map(([v,l])=>`<option value="${v}" ${v===t?'selected':''}>${l}</option>`).join('')}</select>
      <button type="button" class="btn gray sm" data-act="up" title="Đưa lên">↑</button>
      <button type="button" class="btn gray sm" data-act="down" title="Đưa xuống">↓</button>
      <button type="button" class="btn gray sm" data-act="duplicate">Nhân bản</button><button type="button" class="btn gray sm" data-act="insert">Chèn dưới</button><button type="button" class="btn red sm" data-act="del">Xóa khối</button>
    </div>
    <div class="block-body">${body}</div>
    <div class="block-preview"></div>`;

  d.querySelector('.drag-handle').draggable=true;
  d.querySelector('select').value = t;
  d.querySelector('select').addEventListener('change', () => {const next=d.querySelector('select').value;d.querySelector('select').value=t;if(confirm('Đổi loại khối sẽ thay nội dung khối này. Tiếp tục?'))rebuildRow(d,{type:next});});
  d.querySelector('[data-act=up]').addEventListener('click', () => moveRow(d, -1));
  d.querySelector('[data-act=down]').addEventListener('click', () => moveRow(d, 1));
  d.querySelector('[data-act=del]').addEventListener('click', () => { if (confirm('Xóa khối này?')) d.remove(), updateWordCount(), markDirty(); });

  d.querySelector('[data-act=duplicate]').addEventListener('click',()=>{d.after(buildRow(collectBlock(d)));markDirty();});
  d.querySelector('[data-act=insert]').addEventListener('click',()=>{d.after(buildRow({type:'paragraph',text:''}));markDirty();});
  if (t === 'media_row') initMediaRow(d,block);
  if (t === 'quiz') {
    const list = d.querySelector('.qz-list');
    (block.questions && block.questions.length ? block.questions : [{q:'',options:['','','',''],correct:0,explain:''}])
      .forEach(q => list.appendChild(buildQuestion(q)));
    list.addEventListener('input', () => syncPreview(d));
    list.addEventListener('click', e => {
      if (e.target.dataset.act === 'addq') { list.appendChild(buildQuestion({q:'',options:['','','',''],correct:0,explain:''})); syncPreview(d); }
      if (e.target.dataset.act === 'delq') { e.target.closest('.qz-item').remove(); syncPreview(d); }
      if (e.target.dataset.act === 'addopt') {
        const item = e.target.closest('.qz-item');
        const opts = item.querySelector('.opts'); const n = opts.children.length;
        if (n < 6) { const opt=buildOpt('', 0, n);opt.querySelector('input[type=radio]').name=item.dataset.radioName;opts.appendChild(opt); syncPreview(d); }
      }
      if (e.target.dataset.act === 'delopt') { const opts = e.target.closest('.opts'); if (opts.children.length > 2) { e.target.closest('.opt-row').remove(); renumberOpts(opts); syncPreview(d); } }
    });
  }
  if (t === 'gallery') {
    const list = d.querySelector('.gal-list');
    (block.items || []).forEach(it => list.appendChild(buildGalRow(it)));
    list.addEventListener('input', () => syncPreview(d));
    list.addEventListener('click', e => {
      if (e.target.dataset.act === 'delimg') { const it = e.target.closest('.gal-item'); if (it) it.remove(); syncPreview(d); }
    });
  }
  d.querySelector('.block-body').addEventListener('click', e => {
    const act = e.target.dataset.act;
    if (act === 'addq') { d.querySelector('.qz-list').appendChild(buildQuestion({q:'',options:['','','',''],correct:0,explain:''})); syncPreview(d); }
    if (act === 'pick') pickMedia((url, cap) => {
      d.querySelector('[data-field=url]').value = url;
      const c = d.querySelector('[data-field=caption]'); if (cap && !c.value) c.value = cap;
      syncPreview(d);
    });
    if (act === 'addimg') { d.querySelector('.gal-list').appendChild(buildGalRow({})); syncPreview(d); }
    if (act === 'pickmulti') pickMedia((url, cap) => { d.querySelector('.gal-list').appendChild(buildGalRow({url, caption: cap})); syncPreview(d); }, true);
  });
  d.addEventListener('input', () => syncPreview(d));
  d.dataset.block = JSON.stringify(block);
  syncPreview(d);
  return d;
}

function buildOpt(val, correct, idx){
  const div = document.createElement('div');
  div.className = 'opt-row';
  div.innerHTML = `
    <input type="radio" name="opt-correct" title="Chọn đáp án đúng" ${correct?'checked':''}>
    <span style="font-weight:700;color:var(--blue);font-size:12.5px">${String.fromCharCode(65+idx)}</span>
    <input class="txt" data-opt placeholder="Nội dung đáp án ${String.fromCharCode(65+idx)}…" value="${esc(val)}" style="flex:1">
    <button type="button" class="btn red sm" data-act="delopt" title="Xóa đáp án">✕</button>`;
  return div;
}
function renumberOpts(opts){
  [...opts.children].forEach((r,i)=>{ r.querySelector('span').textContent = String.fromCharCode(65+i); r.querySelector('[data-opt]').placeholder = 'Nội dung đáp án '+String.fromCharCode(65+i)+'…'; });
}
let questionSerial=0;
function buildQuestion(q){
  const div = document.createElement('div');
  div.className = 'qz-item';
  const opts = q.options && q.options.length ? q.options : ['','','',''];
  div.innerHTML = `
    <label class="f">Câu hỏi</label>
    <input class="txt" data-q placeholder="Nhập nội dung câu hỏi…" value="${esc(q.q||'')}">
    <label class="f">Các đáp án — đánh dấu ◉ vào đáp án đúng:</label>
    <div class="opts"></div>
    <button type="button" class="btn gray sm" data-act="addopt">➕ Thêm đáp án</button>
    <label class="f">Giải thích (hiện sau khi chấm, không bắt buộc)</label>
    <input class="txt" data-explain value="${esc(q.explain||'')}">
    <div style="margin-top:6px;text-align:right"><button type="button" class="btn red sm" data-act="delq">Xóa câu hỏi</button></div>`;
  const box = div.querySelector('.opts');
  div.dataset.radioName='answer-'+(++questionSerial);
  opts.forEach((o,i)=> box.appendChild(buildOpt(o, (q.correct|0)===i, i)));
  box.querySelectorAll('input[type=radio]').forEach(r=>r.name=div.dataset.radioName);
  return div;
}

function rebuildRow(row, block){ const fresh=buildRow(block);row.replaceWith(fresh);updateWordCount();markDirty(); }
function moveRow(row, dir){
  markDirty();
  if (dir < 0 && row.previousElementSibling) row.parentNode.insertBefore(row, row.previousElementSibling);
  else if (dir > 0 && row.nextElementSibling) row.parentNode.insertBefore(row.nextElementSibling, row);
}

// ----- dữ liệu khối ← giao diện -----
function collectBlock(row){
  const t = row.querySelector('select').value;
  const get = f => row.querySelector(`[data-field="${f}"]`)?.value ?? '';
  if (['title','heading','paragraph','quote','callout','list','table'].includes(t)) return {type:t, text:get('text')};
  if (t === 'image' || t === 'video' || t === 'audio') return {type:t, url:get('url'), caption:get('caption'), source:get('source')};
  if (t === 'media_row') return collectMediaRow(row);
  if (t === 'gallery') {
    return {type:t, caption:get('caption'),
      items: [...row.querySelectorAll('.gal-item')].map(it => ({
        url: it.querySelector('[data-gurl]').value.trim(),
        caption: it.querySelector('[data-gcap]').value.trim()
      })).filter(it => it.url)};
  }
  if (t === 'html') return {type:t, html:get('html')};
  if (t === 'quiz') {
    const questions = [...row.querySelectorAll('.qz-item')].map(item => ({
      q: item.querySelector('[data-q]').value,
      options: [...item.querySelectorAll('[data-opt]')].map(o=>o.value),
      correct: [...item.querySelectorAll('.opts input[type=radio]')].findIndex(r=>r.checked),
      explain: item.querySelector('[data-explain]').value
    }));
    return {type:t, title:get('qtitle'), questions};
  }
  return {type:t};
}
function writeJson(row){
  row.querySelector('input[name="block_json[]"]').value = JSON.stringify(collectBlock(row));
}

// ----- xem trước -----
function syncPreview(row){
  const t = row.querySelector('select').value;
  const pv = row.querySelector('.block-preview');
  const b = collectBlock(row);
  row.dataset.block = JSON.stringify(b);
  let html = '';
  if (t === 'image' && (b.url||'').trim()) {
    html = `<img src="${esc(b.url)}" style="max-width:100%;max-height:180px;border-radius:8px" onerror="this.replaceWith('⚠ Không tải được ảnh')">` + (b.caption?`<div style="color:#667">🖼 ${esc(b.caption)}</div>`:'');
  } else if (t === 'video' && (b.url||'').trim()) {
    html = `<iframe src="${esc(ytEmbed(b.url))}" style="width:100%;aspect-ratio:16/9;border:0;border-radius:8px" loading="lazy"></iframe>` + (b.caption?`<div style="color:#667">🎬 ${esc(b.caption)}</div>`:'');
  } else if (t === 'audio' && (b.url||'').trim()) {
    html = `<audio controls src="${esc(b.url)}" style="width:100%"></audio>` + (b.caption?`<div style="color:#667">🎧 ${esc(b.caption)}</div>`:'');
  } else if (t === 'media_row') {
    html = previewMediaRow(b);
  } else if (t === 'gallery') {
    const its = b.items || [];
    html = its.length
      ? `<div style="display:flex;gap:6px;flex-wrap:wrap">` + its.slice(0,8).map(it => `<img src="${esc(it.url)}" title="${esc(it.caption)}" style="width:74px;height:56px;object-fit:cover;border-radius:6px">`).join('') + `</div>
         <div style="color:#667">🖼 ${its.length} ảnh</div>` + (b.caption?`<div style="color:#667">${esc(b.caption)}</div>`:'')
      : '<div style="color:#a00">Chưa có ảnh nào trong thư viện ảnh</div>';
  } else if (t === 'html' && (b.html||'').trim()) {
    html = `<iframe sandbox srcdoc="${esc(b.html)}" style="width:100%;min-height:120px;border:1px dashed var(--line);border-radius:8px;background:#fff"></iframe>`;
  } else if (t === 'table' && (b.text||'').trim()) {
    const rows = b.text.split('\n').filter(Boolean).map(r=>r.split('|').map(c=>c.trim()));
    html = '<table style="border-collapse:collapse">' + rows.map((r,i)=>'<tr>'+r.map(c=>`<${i?'td':'th'} style="border:1px solid #ccd;padding:4px 8px">${esc(c)}</${i?'td':'th'}>`).join('')+'</tr>').join('') + '</table>';
  } else if (t === 'quiz') {
    const qs = (b.questions||[]).filter(q => (q.q||'').trim() && q.options.filter(o=>(o||'').trim()).length >= 2);
    html = `<strong style="color:var(--blue)">${esc(b.title||'Bộ câu hỏi trắc nghiệm')}</strong> — ${qs.length} câu hỏi hợp lệ` +
      (qs.length ? '<ul style="margin:6px 0 0 18px">'+qs.map(q=>`<li>${esc(q.q)} <em style="color:#889">(${q.options.length} đáp án, đúng: ${String.fromCharCode(65+q.correct)})</em></li>`).join('')+'</ul>' : '<div style="color:#a00;margin-top:4px">Chưa có câu hỏi hợp lệ (cần câu hỏi + ít nhất 2 đáp án)</div>');
  } else if (t === 'divider') {
    html = '<hr style="border:0;border-top:2px dashed var(--line)">';
  } else if (t === 'title' && (b.text||'').trim()) {
    html = `<strong style="font-size:17px">${esc(b.text)}</strong>`;
  } else if (t === 'heading' && (b.text||'').trim()) {
    html = `<strong style="color:var(--blue)">${esc(b.text)}</strong>`;
  } else if (t === 'list' && (b.text||'').trim()) {
    html = '<ul style="margin:0 0 0 18px">' + b.text.split('\n').filter(Boolean).map(l=>`<li>${esc(l)}</li>`).join('') + '</ul>';
  } else if ((b.text||'').trim()) {
    pv.textContent = b.text.slice(0, 220) + (b.text.length > 220 ? '…' : '');
    pv.classList.add('show'); writeJson(row); updateWordCount(); return;
  }
  if (html) { pv.innerHTML = html; pv.classList.add('show'); } else { pv.innerHTML=''; pv.classList.remove('show'); }
  writeJson(row); updateWordCount();
}

function addBlock(type){
  const seeds = {
    title:{type:'title',text:''}, heading:{type:'heading',text:''}, paragraph:{type:'paragraph',text:''},
    image:{type:'image',url:'',caption:''}, video:{type:'video',url:'',caption:''}, html:{type:'html',html:''},
    quiz:{type:'quiz',title:'',questions:[]}, list:{type:'list',text:''}, quote:{type:'quote',text:''},
    table:{type:'table',text:''}, callout:{type:'callout',text:''}, divider:{type:'divider'}
  };
  const row = buildRow(seeds[type] || {type});
  document.getElementById('blocks').appendChild(row);
  markDirty();
  row.scrollIntoView({behavior:'smooth', block:'center'});
  const first = row.querySelector('textarea,input.txt');
  if (first) first.focus();
}

function updateWordCount(){
  const total = [...document.querySelectorAll('#blocks .block-row')]
    .map(r => { const b = JSON.parse(r.dataset.block || '{}');
      return [b.text, b.caption, b.html, (b.questions||[]).map(q=>q.q+' '+(q.options||[]).join(' ')).join(' ')].filter(Boolean).join(' '); })
    .join(' ');
  const words = total.trim() ? total.trim().split(/\s+/).length : 0;
  const el = document.getElementById('wordCount');
  if (el) el.textContent = `Tổng ${words} từ`;
}

// Kéo-thả khối nội dung (HTML5 drag trên chính .block-row)
const blocksEl = document.getElementById('blocks');
blocksEl.addEventListener('dragstart', e => {
  const row = e.target.closest('.block-row'); if (!row || !e.target.closest('.drag-handle')) return;
  e.dataTransfer.effectAllowed = 'move';
  e.dataTransfer.setData('text/plain','block'); window.__dragRow = row; row.classList.add('dragging');
});
blocksEl.addEventListener('dragend', () => {
  document.querySelectorAll('.block-row.dragging,.block-row.drag-over').forEach(r=>r.classList.remove('dragging','drag-over'));
  window.__dragRow = null;
});
blocksEl.addEventListener('dragover', e => {
  const row = e.target.closest('.block-row'); if (!row || row === window.__dragRow) return;
  e.preventDefault();
  document.querySelectorAll('.block-row').forEach(r=>r.classList.remove('drag-over'));
  row.classList.add('drag-over');
});
blocksEl.addEventListener('drop', e => {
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
      body:'_csrf='+encodeURIComponent(EDITOR_CSRF)+'&reorder=' + encodeURIComponent(JSON.stringify(ids))
    }).then(r=>r.json()).then(d=>{
      if(!d.ok)throw new Error(d.error||'Không lưu được thứ tự');
      if (d.ok){ [...pageList.querySelectorAll('.page-item')].forEach((el,i)=>{
        const badge = el.querySelector('span[style*="font-weight:700"]');
        if (badge) badge.textContent = 'Bài ' + (i+1);
      }); }
    }).catch(()=>alert('Chưa lưu được thứ tự bài. Tải lại trang để kiểm tra.'));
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

// Khởi tạo: dựng giao diện cho các khối đã lưu
const __initBlocks = <?= json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]' ?>;
__initBlocks.forEach(b => blocksEl.appendChild(buildRow(b)));
if (!__initBlocks.length) addBlock('paragraph');
updateWordCount();
initWorkspace();
</script>
<?php endif; ?>
<?php admin_footer(); ?>

