<?php
require __DIR__.'/_bootstrap.php';
require dirname(__DIR__).'/inc/reconciliation.php';
require_role(['admin','bien_tap','kiem_duyet']);
if ($_SERVER['REQUEST_METHOD']==='POST') admin_verify_csrf();

$msg = null; $err = null;
$grades = db()->query("SELECT * FROM grades ORDER BY id")->fetchAll();
$topics = db()->query("SELECT * FROM topics ORDER BY title")->fetchAll();

// ===== Lưu (thêm/sửa) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $id = (int)($_POST['id'] ?? 0);
    $fields = [
        'title' => trim($_POST['title'] ?? ''),
        'source_type' => ($_POST['source_type'] ?? '') === 'nguon' ? 'nguon' : 'hop_nhat',
        'source_ref' => trim($_POST['source_ref'] ?? '') ?: null,
        'grade_id' => ($_POST['grade_id'] ?? '') !== '' ? (int)$_POST['grade_id'] : null,
        'topic_id' => ($_POST['topic_id'] ?? '') !== '' ? (int)$_POST['topic_id'] : null,
        'description' => trim($_POST['description'] ?? '') ?: null,
        'cover_image' => trim($_POST['cover_image'] ?? '') ?: null,
    ];
    if ($fields['title'] === '') {
        $err = 'Tên sách không được để trống.';
    } elseif ($id) {
        $st = db()->prepare("UPDATE books SET title=?,source_type=?,source_ref=?,grade_id=?,topic_id=?,description=?,cover_image=? WHERE id=?");
        $st->execute([...array_values($fields), $id]);
        audit('sua', 'book', $id, $fields['title']);
        $msg = 'Đã cập nhật sách.';
    } else {
        $st = db()->prepare("INSERT INTO books (title,source_type,source_ref,grade_id,topic_id,description,cover_image,status,created_by) VALUES (?,?,?,?,?,?,?, 'nhap', ?)");
        $st->execute([...array_values($fields), $_SESSION['uid']]);
        $id = (int)db()->lastInsertId();
        audit('tao', 'book', $id, $fields['title']);
        $msg = 'Đã tạo sách mới.';
    }
}

// ===== Đổi trạng thái (quy trình) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_id'], $_POST['action'])) {
    $transitions = ['gui_duyet'=>['nhap','cho_duyet'], 'duyet'=>['cho_duyet','da_duyet'], 'xuat_ban'=>['da_duyet','da_xuat_ban'], 'tra_lai'=>['cho_duyet','nhap']];
    $act = $_POST['action'];
    if (isset($transitions[$act])) {
        // duyệt/xuất bản cần quyền kiểm duyệt hoặc admin
        if (in_array($act, ['duyet','xuat_ban'])) require_role(['admin','kiem_duyet']);
        [$from, $to] = $transitions[$act];
        $bid = (int)$_POST['book_id'];
        try {
            db()->beginTransaction();
            $q=db()->prepare('SELECT * FROM books WHERE id=? FOR UPDATE');$q->execute([$bid]);$b=$q->fetch();
            if(!$b||$b['status']!==$from)throw new RuntimeException('Trạng thái sách đã đổi. Tải lại trước khi thao tác.');
            if(in_array($act,['duyet','xuat_ban'],true)){
                $q=db()->prepare('SELECT p.*,b.grade_id FROM pages p JOIN books b ON b.id=p.book_id WHERE p.book_id=? ORDER BY p.page_no FOR UPDATE');$q->execute([$bid]);
                $checks=reconciliation_gate($b,$q->fetchAll(),reconciliation_load($bid));
                if($checks)throw new RuntimeException('Chưa đủ điều kiện nghiệm thu: '.implode(' ',$checks).' Mở Đối chiếu & hợp nhất để xử lý.');
            }
            if($act==='xuat_ban')db()->prepare('INSERT INTO book_versions (book_id,snapshot,note,created_by) VALUES (?,?,?,?)')->execute([$bid,json_encode($b,JSON_UNESCAPED_UNICODE),'xuat_ban',$_SESSION['uid']]);
            db()->prepare('UPDATE books SET status=? WHERE id=? AND status=?')->execute([$to,$bid,$from]);
            audit($act,'book',$bid);db()->commit();$msg='Đã chuyển trạng thái.';
        } catch(Throwable $ex){if(db()->inTransaction())db()->rollBack();$err=$ex instanceof PDOException?'Không chuyển được trạng thái sách.':$ex->getMessage();}

    }
}

// ===== Xóa =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_role(['admin']);
    $bid = (int)$_POST['delete'];
    db()->prepare("DELETE FROM books WHERE id=?")->execute([$bid]);
    audit('xoa', 'book', $bid);
    $msg = 'Đã xóa sách.';
}

if (isset($_POST['save']) && !$err && !empty($id)) $_GET['edit']=$id;
$type=in_array($_GET['type']??'', ['nguon','hop_nhat'],true)?$_GET['type']:'';admin_header($type==='nguon'?'Sách HTML nguồn':'Sách & học liệu',$type==='nguon'?'source_books':'books');
$edit = null;
$gradeFilter = filter_input(INPUT_GET, 'grade', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>12]]) ?: 0;
$statusLabels = [
    STATUS_DRAFT => 'Bản nháp',
    STATUS_PENDING => 'Chờ duyệt',
    STATUS_APPROVED => 'Đã duyệt',
    STATUS_PUBLISHED => 'Đã xuất bản',
];
if (isset($_GET['edit'])) {
    $st = db()->prepare("SELECT * FROM books WHERE id=?"); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch();
}
flash($msg); flash($err, true);
?>
<div class="toolbar"><a class="btn gray" href="?type=hop_nhat">Học liệu hợp nhất</a><a class="btn gray" href="?type=nguon">Sách HTML nguồn</a><a class="btn gray" href="?">Tất cả</a></div><div class="admin-intro"><h2>Chọn sách, mở mục lục, bắt đầu chỉnh sửa</h2><p>Mỗi sách có một không gian soạn bài riêng; thay đổi nội dung của sách đang xuất bản có hiệu lực ngay sau khi lưu.</p></div>
<details class="book-details" <?= $edit||isset($_GET['new'])?'open':'' ?>><summary><?= $edit?'Sửa thông tin sách':'＋ Tạo sách mới' ?></summary><div class="panel">
  <h2><?= $edit ? '✏️ Sửa sách' : '➕ Thêm sách mới' ?></h2>
  <form method="post"><?= admin_csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-grid">
      <label class="f full">Tên sách *
        <input class="txt" name="title" required value="<?= e($edit['title'] ?? '') ?>">
      </label>
      <label class="f">Loại học liệu
        <select class="sel" name="source_type">
          <option value="hop_nhat" <?= ($edit['source_type'] ?? ($type?:'hop_nhat'))==='hop_nhat'?'selected':'' ?>>Nội dung hợp nhất</option>
          <option value="nguon" <?= ($edit['source_type'] ?? ($type?:'hop_nhat'))==='nguon'?'selected':'' ?>>Tài liệu nguồn</option>
        </select>
      </label>
      <label class="f">Lớp
        <select class="sel" name="grade_id">
          <option value="">—</option>
          <?php foreach ($grades as $g): ?><option value="<?= $g['id'] ?>" <?= ($edit['grade_id'] ?? '')==$g['id']?'selected':'' ?>>Lớp <?= (int)$g['id'] ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="f">Chủ đề
        <select class="sel" name="topic_id">
          <option value="">—</option>
          <?php foreach ($topics as $t): ?><option value="<?= $t['id'] ?>" <?= ($edit['topic_id'] ?? '')==$t['id']?'selected':'' ?>><?= e($t['title']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="f full">Nguồn đối chiếu (sách / phiên bản / trang)
        <input class="txt" name="source_ref" value="<?= e($edit['source_ref'] ?? '') ?>" placeholder="VD: Bản in GDĐP lớp 4, trang 3-10">
      </label>
      <label class="f full">Ảnh bìa (URL — để trống sẽ tự sinh bìa màu)
        <input class="txt" name="cover_image" value="<?= e($edit['cover_image'] ?? '') ?>" placeholder="https://…/bia-sach.jpg hoặc /stock/tuyen-quang-1.jpg">
      </label>
      <label class="f full">Mô tả
        <textarea class="ta" name="description" rows="2"><?= e($edit['description'] ?? '') ?></textarea>
      </label>
      <?php if (!empty($edit['cover_image'])): ?>
      <label class="f full">Xem trước bìa hiện tại
        <img src="<?= e($edit['cover_image']) ?>" alt="" style="max-width:140px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.15)">
      </label>
      <?php endif; ?>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="save" value="1"><?= $edit ? 'Lưu thay đổi' : 'Tạo sách' ?></button>
      <?php if ($edit): ?><a class="btn green" href="pages.php?book=<?= (int)$edit['id'] ?>">Soạn bài của sách →</a><a class="btn gray" href="books.php">Đóng thông tin</a><?php endif; ?>
    </div>
  </form>
</div></details>
<div class="panel"><div class="toolbar"><input id="librarySearch" class="txt" type="search" placeholder="Tìm tên sách…" aria-label="Tìm sách"><select id="libraryGrade" class="sel" aria-label="Lọc theo lớp"><option value="">Tất cả lớp</option><?php for($i=1;$i<=12;$i++): ?><option value="<?= $i ?>"<?= $gradeFilter === $i ? ' selected' : '' ?>>Lớp <?= $i ?></option><?php endfor; ?></select><select id="libraryStatus" class="sel" aria-label="Lọc trạng thái"><option value="">Mọi trạng thái</option><option value="nhap">Bản nháp</option><option value="cho_duyet">Chờ duyệt</option><option value="da_duyet">Đã duyệt</option><option value="da_xuat_ban">Đã xuất bản</option></select></div><p id="libraryCount" class="help" role="status"></p>
  <h2>Danh sách sách</h2>
  <table class="list">
    <tr><th>Tên sách</th><th>Lớp</th><th>Loại</th><th>Trạng thái</th><th>Thao tác</th></tr>
    <?php
    $rows = db()->query("SELECT b.*, g.name gn,(SELECT COUNT(*) FROM pages p WHERE p.book_id=b.id) page_count FROM books b LEFT JOIN grades g ON g.id=b.grade_id ORDER BY b.id DESC")->fetchAll();
    foreach ($rows as $b):
        if ($type !== '' && $b['source_type'] !== $type) continue;
        $inReader = in_array($b['status'], [STATUS_APPROVED, STATUS_PUBLISHED], true);
    ?>
    <tr data-library-book data-grade="<?= (int)$b['grade_id'] ?>" data-state="<?= e($b['status']) ?>">
      <td><a href="books.php?edit=<?= $b['id'] ?>"><strong><?= e($b['title']) ?></strong></a><small class="help"><?= (int)$b['page_count'] ?> bài / trang</small></td>
      <td><?= $b['grade_id']?'Lớp '.(int)$b['grade_id']:'—' ?></td>
      <td><?= $b['source_type']==='nguon' ? 'Nguồn' : 'Hợp nhất' ?></td>
      <td><span class="badge badge-<?= e($b['status']) ?>"><?= e($statusLabels[$b['status']] ?? $b['status']) ?></span></td>
      <td class="toolbar"><a class="btn sm" href="pages.php?book=<?= (int)$b['id'] ?>">Soạn bài</a><a class="btn gray sm" href="books.php?edit=<?= (int)$b['id'] ?>">Thông tin</a>
        <?php if ($b['status']==='nhap'): ?>
          <form method="post"><?= admin_csrf_field() ?><input type="hidden" name="book_id" value="<?= $b['id'] ?>"><button class="btn sm" name="action" value="gui_duyet">Gửi duyệt</button></form>
        <?php elseif ($b['status']==='cho_duyet'): ?>
          <form method="post" class="toolbar"><?= admin_csrf_field() ?><input type="hidden" name="book_id" value="<?= $b['id'] ?>">
            <button class="btn green sm" name="action" value="duyet">Duyệt</button>
            <button class="btn gray sm" name="action" value="tra_lai">Trả lại</button></form>
        <?php elseif ($b['status']==='da_duyet'): ?>
          <form method="post"><?= admin_csrf_field() ?><input type="hidden" name="book_id" value="<?= $b['id'] ?>"><button class="btn green sm" name="action" value="xuat_ban">Xuất bản</button></form>
        <?php endif; ?>
        <a class="btn gray sm" href="/doc.php?book=<?= (int)$b['id'] ?><?= $inReader ? '' : '&amp;preview=1' ?>" target="_blank" rel="noopener"><?= $inReader ? 'Mở trình đọc' : 'Xem trước' ?></a>
        <?php if ($U['role']==='admin'): ?>
        <form method="post" onsubmit="return confirm('Xóa sách vĩnh viễn?')"><?= admin_csrf_field() ?><button class="btn red sm" name="delete" value="<?= $b['id'] ?>">Xóa</button></form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<script>
(()=>{const q=document.getElementById('librarySearch'),g=document.getElementById('libraryGrade'),st=document.getElementById('libraryStatus');function filter(){let n=0;document.querySelectorAll('[data-library-book]').forEach(row=>{row.hidden=!(row.textContent.toLowerCase().includes(q.value.toLowerCase())&&(!g.value||row.dataset.grade===g.value)&&(!st.value||row.dataset.state===st.value));if(!row.hidden)n++});document.getElementById('libraryCount').textContent=n+' sách phù hợp';}q.oninput=filter;g.onchange=filter;st.onchange=filter;filter()})();
</script>
<?php admin_footer();

