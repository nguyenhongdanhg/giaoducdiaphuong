<?php
require_once __DIR__.'/../inc/site_ui.php';
require_once __DIR__.'/../inc/public_images.php';
require_once __DIR__.'/../inc/public_media.php';

$publicRoot = is_dir($root.'/public/hoclieu') ? $root.'/public' : $root;
$grade = filter_input(INPUT_GET, 'grade', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>12]]) ?: 0;
$topic = $kind === 'image' ? (filter_input(INPUT_GET, 'topic') ?? '') : '';
$topics = [];
$videos = [];
if ($kind === 'image') {
    [$items, $topics] = gddp_public_images($publicRoot, $grade, $topic);
} else {
    $items = gddp_public_media($kind, $grade);
    if ($kind === 'video' && !$grade) $videos = require $root.'/inc/collection_videos.php';
}
$total = count($items);
$pages = max(1, (int)ceil($total / 48));
$page = min($pages, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 1);
$items = array_slice($items, ($page - 1) * 48, 48);
$adminQuery = ['view'=>'media','kind'=>$kind,'grade'=>$grade,'topic'=>$topic];
$publicQuery = array_filter(['loai'=>$kind,'lop'=>$grade,'chu-de'=>$topic]);
?>
<section class="panel">
    <nav class="workspace-tabs" aria-label="Loại tư liệu">
        <?php foreach ($mediaKinds as $id => [$label]): ?>
            <a class="btn gray sm" href="?view=media&amp;kind=<?= e($id) ?>&amp;grade=<?= $grade ?>"
                <?= $kind === $id ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="get" class="workspace-filter">
        <input type="hidden" name="view" value="media">
        <input type="hidden" name="kind" value="<?= e($kind) ?>">
        <label>Khối lớp
            <select name="grade" class="sel">
                <option value="0">Tất cả</option>
                <?php for ($i=1; $i<=12; $i++): ?>
                    <option value="<?= $i ?>"<?= $grade === $i ? ' selected' : '' ?>>Lớp <?= $i ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <?php if ($kind === 'image'): ?>
            <label>Chủ đề
                <select name="topic" class="sel">
                    <option value="">Tất cả</option>
                    <?php foreach ($topics as $id => $record): ?>
                        <option value="<?= e($id) ?>"<?= $topic === $id ? ' selected' : '' ?>>Lớp <?= (int)$record['grade'] ?> · <?= e($record['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <button class="btn sm">Lọc</button>
    </form>
    <div class="workspace-actions">
        <a href="<?= e('/bo-suu-tap.php?'.http_build_query($publicQuery)) ?>">Mở bộ sưu tập công khai</a>
        <a href="media.php">Kho tệp đa phương tiện</a>
    </div>
</section>
<?php if ($videos): ?>
<section class="panel">
    <h2>Video theo danh mục nguồn (<?= array_sum(array_map('count', $videos)) ?>)</h2>
    <?php foreach ($videos as $group => $records): ?>
        <details>
            <summary><?= e($group) ?> · <?= count($records) ?> video</summary>
            <ul>
                <?php foreach ($records as $id => $title): ?>
                    <li><a href="<?= e('https://www.youtube.com/watch?v='.rawurlencode($id)) ?>" target="_blank" rel="noopener"><?= e($title) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<section class="panel">
    <h2><?= e($mediaKinds[$kind][0]) ?> theo bài học (<?= $total ?>)</h2>
    <?php if (!$items): ?><p>Không có tư liệu công khai phù hợp.</p><?php elseif ($kind === 'image'): ?>
        <div class="workspace-gallery">
        <?php foreach ($items as $item): ?>
            <figure>
                <a href="<?= e($item['url']) ?>"><img loading="lazy" src="<?= e($item['url']) ?>" alt="<?= e($item['caption']) ?>"></a>
                <figcaption><?= e($item['caption']) ?>
                    <small><?= e($item['source']) ?> · PDF <?= (int)$item['pdf'] ?></small>
                    <br><a href="public-lesson-edit.php?view=materials&amp;lesson=<?= rawurlencode($item['page']['lesson_key']) ?>"><?= e($item['page']['topic_title']) ?></a>
                </figcaption>
            </figure>
        <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="workspace-table"><table class="list">
            <thead><tr><th>Tư liệu</th><th>Bài học công khai</th><th>Biên tập</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): $record = $item['page']; ?>
                <tr>
                    <td><a href="<?= e($item['url']) ?>"><?= e($item['caption'] ?: $mediaKinds[$kind][0]) ?></a></td>
                    <td><a href="/doc.php?book=<?= (int)$record['book_id'] ?>&amp;p=<?= (int)$record['page_no'] ?>">Lớp <?= (int)$record['grade_id'] ?> · <?= e($record['topic_title']) ?></a></td>
                    <td><a href="pages.php?book=<?= (int)$record['book_id'] ?>&amp;edit=<?= (int)$record['id'] ?>">Mở trình soạn thảo</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <?php if ($pages > 1): ?>
        <nav class="workspace-actions" aria-label="Phân trang tư liệu">
            <?php if ($page > 1): ?><a href="?<?= e(http_build_query($adminQuery + ['page'=>$page-1])) ?>">Trang trước</a><?php endif; ?>
            <span>Trang <?= $page ?> / <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="?<?= e(http_build_query($adminQuery + ['page'=>$page+1])) ?>">Trang sau</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
