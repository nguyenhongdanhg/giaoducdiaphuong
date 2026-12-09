<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin','bien_tap','kiem_duyet']);
require_once __DIR__.'/../inc/digital_lessons.php';
require_once __DIR__.'/../inc/public_lesson_edits.php';

$key = filter_input(INPUT_GET, 'lesson') ?? '';
$entry = digital_lesson($key);
$source = $entry ? gddp_lesson_source($key) : null;
if (!$source) {
    http_response_code(404);
    exit('Không tìm thấy bài học có thể biên tập.');
}
$lesson = $source['lesson'];
$fields = gddp_lesson_edit_fields($lesson);
if (!$fields) {
    http_response_code(404);
    exit('Bài học chưa có mục văn bản để biên tập.');
}
$canEdit = in_array($U['role'], ['admin','bien_tap'], true);
$canPublish = in_array($U['role'], ['admin','kiem_duyet'], true);
$page = 'public-lesson-edit.php?lesson='.rawurlencode($key);
$error = null;
gddp_lesson_edit_schema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = $_POST['action'] ?? '';
    if (!(($action === 'save' && $canEdit) || ($action === 'publish' && $canPublish))) {
        http_response_code(403);
        exit('Không có quyền thực hiện thao tác này.');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT IGNORE INTO public_lesson_edits (lesson_key,source_hash) VALUES (?,?)')
            ->execute([$key,$source['hash']]);
        $row = gddp_lesson_edit_row($key, true);
        if ((string)$row['revision'] !== ($_POST['revision'] ?? null)
            || $source['hash'] !== ($_POST['source_hash'] ?? null)) {
            throw new DomainException('Bài học đã được cập nhật. Vui lòng kiểm tra lại phiên bản hiện tại.');
        }
        $sameSource = $row['source_hash'] === $source['hash'];
        if ($action === 'save') {
            $field = (string)($_POST['field'] ?? '');
            $value = trim(str_replace(["\r\n","\r"], "\n", (string)($_POST['value'] ?? '')));
            if (!array_key_exists($field,$fields) || $value === '' || !mb_check_encoding($value,'UTF-8') || mb_strlen($value) > 12000) {
                throw new DomainException('Nội dung phải có từ 1 đến 12.000 ký tự.');
            }
            $draft = $sameSource ? json_decode($row['draft'] ?? $row['published'] ?? '{}',true) : [];
            if ($value === $fields[$field]) unset($draft[$field]);
            else $draft[$field] = $value;
            $pdo->prepare('UPDATE public_lesson_edits SET source_hash=?, draft=?, published=?, revision=revision+1 WHERE lesson_key=?')
                ->execute([$source['hash'],json_encode($draft,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$sameSource?$row['published']:null,$key]);
        } else {
            if (!$sameSource || $row['draft'] === null) throw new DomainException('Chưa có bản nháp phù hợp để xuất bản.');
            $pdo->prepare('UPDATE public_lesson_edits SET published=draft, draft=NULL, revision=revision+1 WHERE lesson_key=?')
                ->execute([$key]);
        }
        audit('public_lesson_'.$action,'public_lesson',null,$key);
        $pdo->commit();
        header('Location: '.$page.'&done='.$action, true, 303);
        exit;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        if (!$ex instanceof DomainException) error_log($ex->getMessage());
        $error = $ex instanceof DomainException ? $ex->getMessage() : 'Không lưu được thay đổi.';
    }
}

$row = gddp_lesson_edit_row($key);
$current = ($row['source_hash'] ?? null) === $source['hash'];
$published = $current ? json_decode($row['published'] ?? '{}',true) : [];
$draft = $current && isset($row['draft']) ? json_decode($row['draft'],true) : null;
$materials = ($_GET['view'] ?? '') === 'materials';
$field = (string)($_GET['field'] ?? (isset($_GET['edit']) && $canEdit ? array_key_first($fields) : ''));
admin_header('Biên tập học liệu công khai','public_lessons');
flash($error,true);
flash(['save'=>'Đã lưu bản nháp.','publish'=>'Đã xuất bản nội dung.'][$_GET['done'] ?? ''] ?? null);
?>
<section class="panel">
  <h2><?= e($entry['title']) ?></h2>
  <p><a href="public-lessons.php?grade=<?= (int)$entry['grade'] ?>">Danh mục học liệu</a>
  · <a href="/bai-hoc.php?lesson=<?= rawurlencode($key) ?>">Mở bài công khai</a></p>
  <nav class="workspace-tabs" aria-label="Nội dung bài học">
    <a class="btn gray sm" href="<?= e($page) ?>"<?= !$materials ? ' aria-current="page"' : '' ?>>Văn bản và bản nháp</a>
    <a class="btn gray sm" href="<?= e($page.'&view=materials') ?>"<?= $materials ? ' aria-current="page"' : '' ?>>Hình ảnh, bảng và bài tập</a>
  </nav>
  <p><strong>Nguồn</strong> · <?= e(implode(', ', $entry['source_units'])) ?>
    · <a href="editorial-corpus.php?grade=<?= (int)$entry['grade'] ?>&amp;group=<?= rawurlencode($entry['group']) ?>">Đối chiếu sách nguồn</a></p>
  <p><strong>Đang công khai</strong> · <?= $current && $row['published'] !== null ? 'Văn bản đã xuất bản kết hợp với học liệu nguồn' : 'Nội dung nguồn' ?>
  <br><strong>Bản nháp</strong> · <?= $draft !== null ? 'Có bản nháp văn bản' : 'Chưa có bản nháp hiện hành' ?></p>
  <?php if ($row && !$current): ?><p>Tệp nguồn đã cập nhật. Website đang dùng phiên bản nguồn mới. Bản nháp mới sẽ dựa trên phiên bản này.</p><?php endif; ?>
  <?php if (!$materials && $canPublish && $draft !== null): ?>
  <form method="post">
    <?= admin_csrf_field() ?>
    <input type="hidden" name="revision" value="<?= (int)$row['revision'] ?>">
    <input type="hidden" name="source_hash" value="<?= e($source['hash']) ?>">
    <button class="btn" name="action" value="publish">Xuất bản bản nháp</button>
  </form>
  <?php endif; ?>
</section>
<?php
if ($materials) {
    require __DIR__.'/_lesson-materials.php';
    admin_footer();
    return;
}
?>
<?php if ($canEdit && array_key_exists($field,$fields)): ?>
<form method="post" class="panel">
  <?= admin_csrf_field() ?>
  <input type="hidden" name="revision" value="<?= (int)($row['revision'] ?? 0) ?>">
  <input type="hidden" name="source_hash" value="<?= e($source['hash']) ?>">
  <input type="hidden" name="field" value="<?= e($field) ?>">
  <label for="lesson-text">Nội dung bản nháp</label>
  <textarea id="lesson-text" class="txt" name="value" rows="8" style="display:block;width:100%;margin:.5rem 0" maxlength="12000" required><?= e($error ? (string)($_POST['value'] ?? '') : ($draft !== null ? ($draft[$field] ?? $fields[$field]) : ($published[$field] ?? $fields[$field]))) ?></textarea>
  <button class="btn" name="action" value="save">Lưu bản nháp</button>
  <a href="<?= e($page) ?>">Quay lại</a>
</form>
<?php endif; ?>
<section class="panel workspace-table">
  <table class="list">
    <thead><tr><th>Mục</th><th>Nội dung nguồn</th><th>Đang công khai</th><?php if ($draft !== null): ?><th>Bản nháp</th><?php endif; ?><?php if ($canEdit): ?><th>Thao tác</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($fields as $name=>$original):
        $parts = explode(':',$name);
        $label = $parts[0] === 'subtitle' ? 'Giới thiệu' : 'Phần '.((int)$parts[1]+1);
        if (isset($parts[2])) $label .= ' · Đoạn '.((int)$parts[2]+1);
        $live = $published[$name] ?? $original;
        $pending = $draft[$name] ?? $original;
    ?>
    <tr><th scope="row"><?= e($label) ?></th><td><?= nl2br(e($original)) ?></td><td><?= nl2br(e($live)) ?></td>
    <?php if ($draft !== null): ?><td><?= $pending === $live ? 'Giống bản công khai' : nl2br(e($pending)) ?></td><?php endif; ?>
    <?php if ($canEdit): ?><td><a class="btn gray sm" href="<?= e($page.'&field='.rawurlencode($name).'#lesson-text') ?>">Sửa đoạn</a></td><?php endif; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php admin_footer(); ?>
