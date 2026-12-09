<?php
declare(strict_types=1);
$root = is_file(__DIR__.'/inc/site_ui.php') ? __DIR__ : dirname(__DIR__);
require_once $root.'/config/config.php';
require_once $root.'/inc/site_ui.php';
require_once $root.'/inc/lesson_play.php';

$requestedGrade = $_GET['lop'] ?? '1';
$grade = is_string($requestedGrade) && preg_match('/^(?:[1-9]|1[0-2])$/D', $requestedGrade) ? (int)$requestedGrade : 1;
$lessons = lesson_play_lessons($grade);
$questionCount = array_sum(array_map(fn($lesson) => count($lesson['questions']), $lessons));
$games = [
    'doors'=>['Ô cửa bí mật', 'Mở ô, giải câu đố và ghi điểm cho đội.', 'Khám phá ô cửa'],
    'race'=>['Đường đua tri thức', 'Mỗi câu đúng đưa xe tiến gần hơn tới đích.', 'Vào đường đua'],
    'treasure'=>['Săn kho báu', 'Giải câu hỏi để mở rương và sưu tập đá quý.', 'Đi tìm kho báu'],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chơi mà học | Học liệu số giáo dục địa phương</title>
    <link rel="stylesheet" href="/assets/css/lesson-play.css?v=3">
</head>
<body class="play-page">
<?php gddp_header('library'); ?>
<main class="play-layout">
    <header class="play-hero">
        <h1>Chơi mà học</h1>
        <p>Chọn khối lớp, chọn bài và thử sức với câu hỏi từ nội dung bài học và phần luyện tập.</p>
    </header>
    <nav class="play-grades" aria-label="Chọn khối lớp">
        <?php foreach (range(1, 12) as $class): ?>
            <a href="/choi-ma-hoc.php?lop=<?= $class ?>"<?= $grade === $class ? ' aria-current="page"' : '' ?>>Lớp <?= $class ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if (!$lessons): ?>
        <p class="play-surface">Lớp <?= $grade ?> chưa có câu hỏi phù hợp. Hãy chọn một lớp khác.</p>
    <?php else: ?>
        <div class="play-setup">
            <details class="play-picker">
                <summary id="play-scope">Tất cả bài học · <?= $questionCount ?> câu</summary>
                <label class="play-pick-all"><input id="play-all" type="checkbox" checked> Tất cả bài học</label>
                <div id="play-lessons">
                <?php foreach ($lessons as $lesson): ?>
                    <label><input type="checkbox" value="<?= e($lesson['key']) ?>"><span><?= e($lesson['title']) ?></span><small><?= count($lesson['questions']) ?> câu</small></label>
                <?php endforeach; ?>
                </div>
            </details>
            <div class="play-settings">
                <label>Thời gian mỗi câu <select id="play-time">
                    <option value="45">45 giây</option>
                    <option value="90">90 giây</option>
                    <option value="0">Không giới hạn</option>
                </select></label>
                <label>Số câu mỗi lượt <select id="play-limit">
                    <option value="8">8 câu</option>
                    <option value="12">12 câu</option>
                    <option value="16" selected>16 câu</option>
                    <option value="0">Tất cả câu</option>
                </select></label>
                <button id="play-sound" type="button" aria-pressed="false">🔇 Bật nhạc</button>
            </div>
        </div>
        <p id="play-selection-note" role="status" hidden>Hãy chọn ít nhất một bài hoặc chọn tất cả.</p>
        <section class="play-games" aria-label="Chọn trò chơi">
            <?php foreach ($games as $id => [$name, $description, $action]): ?>
                <article class="play-game-card" data-theme="<?= e($id) ?>">
                    <button type="button" data-game="<?= e($id) ?>" class="play-game" aria-pressed="false">
                        <img src="/assets/images/lesson-games/<?= e($id) ?>.webp" width="768" height="432" alt="">
                        <span class="play-card-copy">
                            <strong><?= e($name) ?></strong>
                            <span><?= e($description) ?></span>
                            <span class="play-card-action"><?= e($action) ?> <span aria-hidden="true">→</span></span>
                        </span>
                    </button>
                    <?php if ($id === 'doors'): ?>
                        <label class="play-team-setting">Cách chơi <select id="play-team-count">
                            <option value="1">Cá nhân</option>
                            <option value="2" selected>2 đội</option>
                            <option value="3">3 đội</option>
                            <option value="4">4 đội</option>
                        </select></label>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
        <section id="play-arena" class="play-surface play-arena" hidden aria-labelledby="play-title">
            <div class="play-round-head">
                <h2 id="play-title" tabindex="-1"></h2>
                <div class="play-round-tools">
                    <button id="play-arena-sound" type="button" aria-pressed="false">🔇 Bật nhạc</button>
                    <button id="play-fullscreen" type="button" hidden>⛶ Toàn màn hình</button>
                </div>
            </div>
            <div id="play-scoreboard" class="play-scoreboard" hidden></div>
            <p id="play-progress" role="status"></p>
            <div id="play-clock" class="play-clock" hidden>
                <span>Thời gian còn lại</span> <strong id="play-seconds"></strong>
                <meter id="play-time-meter" min="0" max="45" value="45" aria-label="Thời gian còn lại"></meter>
            </div>
            <div id="play-board" class="play-board"></div>
            <form id="play-question" hidden>
                <h3 id="play-prompt" tabindex="-1"></h3>
                <div id="play-choices"></div>
                <button type="submit" class="play-action">Kiểm tra đáp án</button>
                <div id="play-feedback" aria-live="polite"></div>
            </form>
            <div id="play-finish" hidden aria-live="polite"></div>
            <div id="play-confetti" aria-hidden="true"></div>
        </section>
        <noscript><p class="play-surface">Bật JavaScript để chơi và kiểm tra đáp án.</p></noscript>
        <script type="application/json" id="play-bank"><?= json_encode($lessons, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
        <script src="/assets/js/lesson-play.js?v=3" defer></script>
    <?php endif; ?>
</main>
</body>
</html>
