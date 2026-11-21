<?php
require __DIR__.'/_bootstrap.php';
admin_header('Câu hỏi luyện tập', 'questions');

$msg = null; $err = null;
$books = db()->query("SELECT id,title FROM books ORDER BY title")->fetchAll();
$bookId = (int)($_GET['book'] ?? $_POST['book_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_q'])) {
    $qid = (int)($_POST['q_id'] ?? 0);
    $question = trim($_POST['question'] ?? '');
    $answer = trim($_POST['answer'] ?? '');
    $explanation = trim($_POST['explanation'] ?? '') ?: null;
    $source = trim($_POST['source'] ?? '') ?: null;
    $pageId = ($_POST['page_id'] ?? '') !== '' ? (int)$_POST['page_id'] : null;
    if ($question === '' || $answer === '') $err = 'Câu hỏi và đáp án là bắt buộc.';
    elseif ($qid) {
        db()->prepare("UPDATE questions SET question=?,answer=?,explanation=?,source=?,page_id=? WHERE id=?")
           ->execute([$question,$answer,$explanation,$source,$pageId,$qid]);
        audit('sua','question',$qid); $msg = 'Đã cập nhật câu hỏi.';
    } else {
        db()->prepare("INSERT INTO questions (book_id,page_id,question,answer,explanation,source,status) VALUES (?,?,?,?,?,?,'nhap')")
           ->execute([$bookId,$pageId,$question,$answer,$explanation,$source]);
        audit('tao','question',(int)db()->lastInsertId()); $msg = 'Đã thêm câu hỏi.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['q_action'], $_POST['q_id'])) {
    require_role(['admin','kiem_duyet']);
    $t = ['duyet'=>'da_duyet','tra_lai'=>'nhap'][$_POST['q_action']] ?? null;
    if ($t) { db()->prepare("UPDATE questions SET status=? WHERE id=?")->execute([$t,(int)$_POST['q_id']]); audit($_POST['q_action'],'question',(int)$_POST['q_id']); $msg='Đã cập nhật.'; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_q'])) {
    db()->prepare("DELETE FROM questions WHERE id=?")->execute([(int)$_POST['delete_q']]);
    audit('xoa','question',(int)$_POST['delete_q']); $msg='Đã xóa câu hỏi.';
}

flash($msg); flash($err, true);
$editQ = null; $qs = [];
if ($bookId) {
    $st = db()->prepare("SELECT q.*, p.page_no FROM questions q LEFT JOIN pages p ON p.id=q.page_id WHERE q.book_id=? ORDER BY q.id DESC");
    $st->execute([$bookId]); $qs = $st->fetchAll();
    if (isset($_GET['edit'])) { foreach ($qs as $q) if ($q['id']===(int)$_GET['edit']) $editQ = $q; }
    $pages = db()->prepare("SELECT id,page_no,title FROM pages WHERE book_id=? ORDER BY page_no");
    $pages->execute([$bookId]); $pages = $pages->fetchAll();
}
?>
<div class="panel">
  <h2>Chọn sách</h2>
  <form method="get" class="toolbar">
    <select class="sel" name="book" onchange="this.form.submit()">
      <option value="">— Chọn sách —</option>
      <?php foreach ($books as $b): ?><option value="<?= $b['id'] ?>" <?= $bookId===(int)$b['id']?'selected':'' ?>><?= e($b['title']) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>

<?php if ($bookId): ?>
<div class="panel">
  <h2><?= $editQ ? '✏️ Sửa câu hỏi' : '➕ Thêm câu hỏi' ?></h2>
  <form method="post">
    <input type="hidden" name="book_id" value="<?= $bookId ?>">
    <input type="hidden" name="q_id" value="<?= (int)($editQ['id'] ?? 0) ?>">
    <div class="form-grid">
      <label class="f full">Câu hỏi * <textarea class="ta" name="question" rows="2" required><?= e($editQ['question'] ?? '') ?></textarea></label>
      <label class="f full">Đáp án đúng * <textarea class="ta" name="answer" rows="2" required><?= e($editQ['answer'] ?? '') ?></textarea></label>
      <label class="f full">Giải thích <textarea class="ta" name="explanation" rows="2"><?= e($editQ['explanation'] ?? '') ?></textarea></label>
      <label class="f">Nguồn đối chiếu <input class="txt" name="source" value="<?= e($editQ['source'] ?? '') ?>"></label>
      <label class="f">Trang liên quan
        <select class="sel" name="page_id"><option value="">—</option>
        <?php foreach (($pages ?? []) as $p): ?><option value="<?= $p['id'] ?>" <?= ($editQ['page_id'] ?? '')==$p['id']?'selected':'' ?>>Trang <?= (int)$p['page_no'] ?> — <?= e($p['title'] ?: '') ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="save_q" value="1">💾 Lưu</button>
      <?php if ($editQ): ?><a class="btn gray" href="questions.php?book=<?= $bookId ?>">Bỏ sửa</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Ngân hàng câu hỏi (<?= count($qs) ?>)</h2>
  <table class="list">
    <tr><th>Câu hỏi</th><th>Trạng thái</th><th>Thao tác</th></tr>
    <?php foreach ($qs as $q): ?>
    <tr>
      <td><?= e(mb_substr($q['question'],0,80)) ?><?= mb_strlen($q['question'])>80?'…':'' ?></td>
      <td><span class="badge badge-<?= e($q['status']) ?>"><?= e($q['status']) ?></span></td>
      <td class="toolbar">
        <a class="btn sm" href="questions.php?book=<?= $bookId ?>&edit=<?= $q['id'] ?>">Sửa</a>
        <?php if ($q['status']==='nhap'): ?><form method="post"><input type="hidden" name="q_id" value="<?= $q['id'] ?>"><button class="btn green sm" name="q_action" value="duyet">Duyệt</button></form><?php endif; ?>
        <?php if ($q['status']==='da_duyet'): ?><form method="post"><input type="hidden" name="q_id" value="<?= $q['id'] ?>"><button class="btn gray sm" name="q_action" value="tra_lai">Trả lại</button></form><?php endif; ?>
        <form method="post" onsubmit="return confirm('Xóa câu hỏi?')"><button class="btn red sm" name="delete_q" value="<?= $q['id'] ?>">Xóa</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>
<?php admin_footer();
