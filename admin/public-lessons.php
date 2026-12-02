<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin','bien_tap','kiem_duyet']);
require_once __DIR__.'/../inc/digital_lessons.php';

$grade = max(0, min(12, (int)($_GET['grade'] ?? 0)));
$canEdit = in_array($U['role'], ['admin','bien_tap'], true);
$rows = [];
foreach (digital_topics() as $topic) {
    if ($grade && (int)$topic['grade'] !== $grade) continue;
    foreach (digital_topic_lessons($topic['id']) as $lesson) {
        $rows[] = ['topic'=>$topic, 'lesson'=>$lesson];
    }
}
admin_header('Học liệu số đang công khai','public_lessons');
?>
<style>
.public-lesson-toolbar,.public-lesson-actions{display:flex;align-items:center;flex-wrap:wrap;gap:.5rem}
.public-lesson-toolbar{margin-bottom:.75rem}
.public-lesson-toolbar form{display:flex;align-items:center;gap:.5rem;margin:0}
.public-lesson-list{margin:0;padding:0;list-style:none}
.public-lesson-list li{display:flex;justify-content:space-between;align-items:center;gap:.5rem 1rem;padding:.65rem 0;border-top:1px solid var(--line,#dae5ea)}
.public-lesson-list small{display:block;color:var(--muted,#4d6471);margin-top:.2rem}
@media(max-width:600px){.public-lesson-list li{align-items:flex-start;flex-direction:column}}
</style>
<section class="panel">
  <div class="public-lesson-toolbar">
    <form method="get">
      <label for="lesson-grade">Khối lớp</label>
      <select id="lesson-grade" name="grade" class="txt">
        <option value="0">Tất cả</option>
        <?php for ($i=1; $i<=12; $i++): ?>
        <option value="<?= $i ?>" <?= $grade===$i ? 'selected' : '' ?>>Lớp <?= $i ?></option>
        <?php endfor; ?>
      </select>
      <button class="btn sm">Lọc</button>
    </form>
    <a class="btn gray sm" href="/bai-hoc-so.php<?= $grade ? '?lop='.$grade : '' ?>" target="_blank" rel="noopener">Danh mục công khai</a>
  </div>
  <?php if (!$rows): ?><p>Chưa có bài học công khai trong khối đã chọn.</p><?php else: ?>
  <ul class="public-lesson-list">
  <?php foreach ($rows as ['topic'=>$topic, 'lesson'=>$lesson]): $key = rawurlencode($lesson['key']); ?>
    <li>
      <div><strong><?= e($lesson['title']) ?></strong><small>Lớp <?= (int)$topic['grade'] ?> · <?= e($topic['title']) ?></small></div>
      <div class="public-lesson-actions">
        <a class="btn gray sm" href="/bai-hoc.php?lesson=<?= $key ?>" target="_blank" rel="noopener">Xem công khai</a>
        <a class="btn sm" href="public-lesson-edit.php?lesson=<?= $key ?><?= $canEdit ? '&amp;edit=1#lesson-text' : '' ?>"><?= $canEdit ? 'Sửa bài' : 'Kiểm duyệt' ?></a>
      </div>
    </li>
  <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
<?php admin_footer(); ?>
