<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin','bien_tap','kiem_duyet']);
require_once __DIR__.'/../inc/digital_lessons.php';
require_once __DIR__.'/../inc/public_lesson_edits.php';

$grade = filter_input(INPUT_GET, 'grade', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>12]]) ?: 0;
$search = mb_substr(trim(filter_input(INPUT_GET, 'q') ?? ''), 0, 120);
$state = filter_input(INPUT_GET, 'state') ?? '';
$states = [
    'source' => 'Đang dùng nội dung nguồn',
    'published' => 'Có văn bản đã xuất bản',
    'draft' => 'Có bản nháp hiện hành',
    'outdated' => 'Phiên bản biên tập theo nguồn cũ',
];
$canEdit = in_array($U['role'], ['admin','bien_tap'], true);
try {
    $edits = db()->query('SELECT lesson_key, source_hash, draft IS NOT NULL AS has_draft,
        published IS NOT NULL AS has_published FROM public_lesson_edits')->fetchAll(PDO::FETCH_UNIQUE);
} catch (PDOException $error) {
    if ($error->getCode() !== '42S02') throw $error;
    $edits = [];
}
$groups = [];
$count = 0;
foreach (digital_topics() as $topic) {
    if ($grade && $topic['grade'] !== $grade) continue;
    $lessons = [];
    foreach (digital_topic_lessons($topic['id']) as $lesson) {
        if ($search !== '' && mb_stripos($topic['title'].' '.$lesson['title'].' '.$lesson['key'], $search) === false) continue;
        $edit = $edits[$lesson['key']] ?? null;
        $current = $edit && $edit['source_hash'] === (gddp_lesson_source($lesson['key'])['hash'] ?? null);
        $live = $current && $edit['has_published'] ? 'published' : 'source';
        $draft = $current && $edit['has_draft'];
        $outdated = $edit && !$current;
        $tags = [$live];
        if ($draft) $tags[] = 'draft';
        if ($outdated) $tags[] = 'outdated';
        if (isset($states[$state]) && !in_array($state, $tags, true)) continue;
        $lessons[] = [$lesson, $tags];
        $count++;
    }
    if ($lessons) $groups[] = [$topic, $lessons];
}
admin_header('Chủ đề và bài học lớp 1–12', 'public_lessons');
?>
<section class="panel">
    <form method="get" class="workspace-filter">
        <label>Khối lớp
            <select name="grade" class="sel">
                <option value="0">Tất cả lớp</option>
                <?php for ($i=1; $i<=12; $i++): ?>
                    <option value="<?= $i ?>"<?= $grade === $i ? ' selected' : '' ?>>Lớp <?= $i ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label>Tìm chủ đề hoặc bài học
            <input type="search" name="q" class="txt" maxlength="120" value="<?= e($search) ?>">
        </label>
        <label>Trạng thái biên tập
            <select name="state" class="sel">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($states as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $state === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn sm">Lọc</button>
    </form>
    <div class="workspace-actions">
        <a href="/bai-hoc-so.php<?= $grade ? '?lop='.$grade : '' ?>">Danh mục công khai</a>
        <a href="books.php?type=hop_nhat&amp;grade=<?= $grade ?>">Học liệu hợp nhất</a>
        <a href="books.php?type=nguon&amp;grade=<?= $grade ?>">Sách HTML nguồn</a>
    </div>
    <p class="help"><?= $count ?> bài học · <?= count($groups) ?> chủ đề</p>
    <?php if (!$groups): ?><p>Không tìm thấy bài học phù hợp.</p><?php endif; ?>
</section>
<?php foreach ($groups as [$topic, $lessons]): ?>
    <section class="panel workspace-topic">
        <h2>Lớp <?= (int)$topic['grade'] ?> · <?= e($topic['title']) ?></h2>
        <a href="/bai-hoc-so.php?chu-de=<?= rawurlencode($topic['id']) ?>">Xem chủ đề công khai</a>
        <ul class="workspace-list">
        <?php foreach ($lessons as [$lesson, $tags]): $key = rawurlencode($lesson['key']); ?>
            <li>
                <div><strong><?= e($lesson['title']) ?></strong>
                    <small><?= e(implode(' · ', array_map(fn($tag) => $states[$tag], $tags))) ?></small></div>
                <div class="workspace-actions">
                    <a class="btn gray sm" href="/bai-hoc.php?lesson=<?= $key ?>">Xem công khai</a>
                    <a class="btn gray sm" href="public-lesson-edit.php?lesson=<?= $key ?>&amp;view=materials">Học liệu trong bài</a>
                    <a class="btn sm" href="public-lesson-edit.php?lesson=<?= $key ?><?= $canEdit ? '&amp;edit=1#lesson-text' : '' ?>"><?= $canEdit ? 'Sửa bài' : 'Kiểm duyệt' ?></a>
                </div>
            </li>
        <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>
<?php admin_footer(); ?>
