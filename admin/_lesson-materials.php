<?php
require_once __DIR__.'/../inc/lesson_play.php';
require_once __DIR__.'/../inc/lesson_speech.php';

$liveLesson = gddp_lesson_public_data($key, $source);
$images = [];
$tables = [];
$prompts = [];
if (!empty($liveLesson['hero']['path'])) $images[] = $liveLesson['hero'];
foreach ($liveLesson['sections'] as $section) {
    foreach ($section['blocks'] as $block) {
        switch ($block['type']) {
            case 'gallery':
                foreach ($block['items'] as $image) $images[] = $image;
                break;
            case 'IMG':
                $images[] = ['path'=>$block['file'], 'caption'=>$block['caption'], 'source'=>$block['source'] ?? ''];
                break;
            case 'table':
            case 'TABLE':
                $tables[] = [$section, $block];
                break;
            case 'question':
            case 'discussion':
            case 'Q':
                $prompts[] = [$section['title'], $block];
                break;
        }
    }
}
$gameQuestions = array_column(lesson_play_lessons((int)$entry['grade']), 'questions', 'key')[$key] ?? [];
$lessonQuestions = [];
foreach ($liveLesson['practice'] ?? $liveLesson['quiz'] ?? [] as $raw) {
    if ($question = lesson_play_question($raw, $entry['asset_path'])) $lessonQuestions[] = $question;
}
$lessonUrl = '/bai-hoc.php?lesson='.rawurlencode($key);
?>
<section class="panel">
    <p class="help">Hình ảnh, bảng và bài tập lấy từ học liệu đang mở trên website. Dùng thẻ Văn bản và bản nháp để biên tập câu hỏi và đoạn văn.</p>
    <h2>Hình ảnh trong bài (<?= count($images) ?>)</h2>
    <?php if (!$images): ?><p>Bài học chưa có hình ảnh.</p><?php endif; ?>
    <div class="workspace-gallery">
    <?php foreach ($images as $image): $url = $entry['asset_path'].$image['path']; ?>
        <figure>
            <a href="<?= e($url) ?>"><img loading="lazy" src="<?= e($url) ?>" alt="<?= e($image['caption'] ?? '') ?>"></a>
            <figcaption><?= e($image['caption'] ?? '') ?>
                <small><?= e($image['source'] ?? '') ?><?= isset($image['pdf']) ? ' · Trang PDF '.(int)$image['pdf'] : '' ?></small>
            </figcaption>
        </figure>
    <?php endforeach; ?>
    </div>
</section>
<section class="panel">
    <h2>Bảng biểu (<?= count($tables) ?>)</h2>
    <?php if (!$tables): ?><p>Bài học chưa có bảng biểu.</p><?php endif; ?>
    <?php foreach ($tables as [$section, $block]): ?>
        <details>
            <summary><?= e($section['title']) ?> · <?= e($block['source'] ?? 'Bảng trong bài') ?></summary>
            <?php if ($block['type'] === 'table'): ?>
                <div class="workspace-table"><table class="list">
                    <thead><tr><?php foreach ($block['head'] as $heading): ?><th scope="col"><?= e($heading) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                    <?php foreach ($block['rows'] as $cells): ?>
                        <tr><?php foreach ($cells as $cell): ?><td><?= e($cell) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php else: ?>
                <a href="<?= e($lessonUrl.'#'.rawurlencode($block['id'])) ?>">Mở bảng tương tác trong bài học</a>
            <?php endif; ?>
        </details>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2>Câu hỏi và thảo luận (<?= count($prompts) ?>)</h2>
    <?php if (!$prompts): ?><p>Bài học chưa có câu hỏi trong nội dung.</p><?php endif; ?>
    <ul class="workspace-list">
    <?php foreach ($prompts as [$sectionTitle, $prompt]): ?>
        <li><div><?= e($prompt['text']) ?><small><?= e($sectionTitle) ?> · <?= e($prompt['source'] ?? 'Câu hỏi trong bài') ?></small></div></li>
    <?php endforeach; ?>
    </ul>
</section>
<section class="panel">
    <h2>Bài tập</h2>
    <p><a href="<?= e($lessonUrl.(($entry['renderer'] ?? '') === 'structured' ? '#luyen-tap' : '#luyentap')) ?>">Mở luyện tập trong bài</a>
    · <a href="public-tools.php?view=games&amp;grade=<?= (int)$entry['grade'] ?>">Xem trò chơi của lớp</a></p>
    <?php foreach (['Luyện tập trong bài'=>$lessonQuestions, 'Chơi mà học'=>$gameQuestions] as $label => $questions): ?>
    <h3><?= e($label) ?> (<?= count($questions) ?>)</h3>
    <?php if (!$questions): ?><p>Chưa có câu hỏi.</p><?php endif; ?>
    <?php foreach ($questions as $question): ?>
        <details>
            <summary><?= e($question['prompt']) ?></summary>
            <?php if (isset($question['image'])): ?>
                <p><a href="<?= e($question['image']) ?>">Xem ảnh câu hỏi</a></p>
            <?php endif; ?>
            <?php if (isset($question['items'])): ?>
                <ul><?php foreach ($question['items'] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
            <ol><?php foreach ($question['options'] as $option): ?><li><?= e($option) ?></li><?php endforeach; ?></ol>
            <p><strong>Đáp án</strong> <?= e(implode(' · ', array_map(
                fn($index) => $question['options'][$index], (array)$question['answer']))) ?></p>
            <?php if ($question['explain']): ?><p><?= e($question['explain']) ?></p><?php endif; ?>
            <small><?= e($question['source']) ?></small>
            <?php if (isset($question['reviewUrl'])): ?><a href="<?= e($question['reviewUrl']) ?>">Xem tư liệu</a><?php endif; ?>
        </details>
    <?php endforeach; ?>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2>Giọng đọc</h2>
    <p><?= count(lesson_speech_parts($liveLesson)) ?> đoạn đọc từ văn bản đang công khai.
        <a href="<?= e($lessonUrl) ?>">Mở trình đọc trong bài học</a></p>
</section>
