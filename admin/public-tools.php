<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin','bien_tap','kiem_duyet']);

$views = ['games'=>'Chơi mà học', 'speech'=>'Giọng đọc bài học', 'utilities'=>'Tiện ích lớp học'];
$view = filter_input(INPUT_GET, 'view') ?? 'games';
if (!isset($views[$view])) {
    http_response_code(404);
    exit('Không tìm thấy chức năng.');
}
$grade = filter_input(INPUT_GET, 'grade', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>12]]) ?: 1;
admin_header($views[$view], $view);
?>
<?php if ($view === 'games'): ?>
    <?php require_once __DIR__.'/../inc/lesson_play.php'; ?>
    <section class="panel">
        <form method="get" class="workspace-filter">
            <input type="hidden" name="view" value="games">
            <label>Khối lớp
                <select name="grade" class="sel">
                    <?php for ($i=1; $i<=12; $i++): ?>
                        <option value="<?= $i ?>"<?= $grade === $i ? ' selected' : '' ?>>Lớp <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <button class="btn sm">Lọc</button>
        </form>
        <ul class="workspace-list">
            <?php foreach (lesson_play_games() as $id => $game): ?>
                <li><div><strong><?= e($game['title']) ?></strong><small><?= e(implode(' · ', $game['stages'])) ?></small></div>
                    <a href="/choi-tro.php?tro=<?= rawurlencode($id) ?>&amp;lop=<?= $grade ?>">Chạy thử trò chơi</a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="panel">
        <h2>Bài tập đang dùng trong trò chơi lớp <?= $grade ?></h2>
        <ul class="workspace-list">
            <?php foreach (lesson_play_lessons($grade) as $lesson): ?>
                <li><strong><?= e($lesson['title']) ?></strong>
                    <a href="public-lesson-edit.php?lesson=<?= rawurlencode($lesson['key']) ?>&amp;view=materials"><?= count($lesson['questions']) ?> câu hỏi</a></li>
            <?php endforeach; ?>
        </ul>
        <div class="workspace-actions">
            <a href="/choi-ma-hoc.php?lop=<?= $grade ?>">Danh mục công khai</a>
            <a href="questions.php">Ngân hàng câu hỏi của sách</a>
        </div>
    </section>
<?php elseif ($view === 'speech'): ?>
    <?php
    require_once __DIR__.'/../inc/lesson_speech.php';
    $speechConfig = lesson_speech_payload('');
    ?>
    <section class="panel">
        <h2>Giọng đọc từ văn bản công khai</h2>
        <p><?= lesson_speech_key() !== '' ? 'Máy chủ đã cấu hình dịch vụ tạo giọng đọc.' : 'Máy chủ chưa cấu hình dịch vụ tạo giọng đọc.' ?></p>
        <p>Model <?= e($speechConfig['model']) ?> · Giọng <?= e($speechConfig['generation_config']['speech_config'][0]['voice']) ?></p>
        <p>Mở học liệu trong từng bài để xem số đoạn đọc. Văn bản đã xuất bản được dùng cho cả trình đọc và giọng đọc.</p>
        <a class="btn sm" href="public-lessons.php">Chọn bài học</a>
    </section>
    <?php if ($U['role'] === 'admin'): ?>
    <section class="panel">
        <h2>Tệp âm thanh đính kèm</h2>
        <div class="workspace-actions">
            <a href="site-sync.php?view=media&amp;kind=audio">Âm thanh công khai</a>
            <a href="media.php">Kho tệp đa phương tiện</a>
        </div>
    </section>
    <?php endif; ?>
<?php else: ?>
    <section class="panel">
        <h2>Công cụ sử dụng trực tiếp trên website</h2>
        <p>Vòng quay, rút thăm, chia nhóm, đồng hồ, gọi tên học sinh và trò chơi trí nhớ chạy trong trình duyệt của người dùng.</p>
        <a class="btn sm" href="/tien-ich.php">Mở tiện ích lớp học</a>
        <?php if ($U['role'] === 'admin'): ?>
            <p><a href="learning.php">Quản lý lớp học và bài nộp</a></p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php admin_footer(); ?>
