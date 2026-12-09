<?php
declare(strict_types=1);
$root = is_file(__DIR__.'/inc/site_ui.php') ? __DIR__ : dirname(__DIR__);
require_once $root.'/config/config.php';
require_once $root.'/inc/site_ui.php';
require_once $root.'/inc/lesson_play.php';

$requestedGrade = $_GET['lop'] ?? '1';
$grade = is_string($requestedGrade) && preg_match('/^(?:[1-9]|1[0-2])$/D', $requestedGrade) ? (int)$requestedGrade : 1;
$lessons = lesson_play_lessons($grade);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chơi mà học | Học liệu số giáo dục địa phương</title>
    <link rel="stylesheet" href="/assets/css/lesson-play.css?v=2">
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
                <summary id="play-scope">Lớp <?= $grade ?> · Tất cả bài học</summary>
                <label class="play-pick-all"><input id="play-all" type="checkbox" checked> Tất cả bài học</label>
                <div id="play-lessons">
                <?php foreach ($lessons as $lesson): ?>
                    <label><input type="checkbox" value="<?= e($lesson['key']) ?>"> <?= e($lesson['title']) ?></label>
                <?php endforeach; ?>
                </div>
            </details>
            <div class="play-settings">
                <label for="play-time">Thời gian mỗi câu</label>
                <select id="play-time">
                    <option value="45">45 giây</option>
                    <option value="90">90 giây</option>
                    <option value="0">Không giới hạn</option>
                </select>
                <button id="play-sound" type="button" aria-pressed="false">🔇 Bật nhạc</button>
            </div>
        </div>
        <p id="play-selection-note" role="status" hidden>Hãy chọn ít nhất một bài hoặc chọn tất cả.</p>
        <section class="play-games" aria-label="Chọn trò chơi">
            <button type="button" data-game="doors" class="play-game play-purple">
                <span aria-hidden="true" class="play-game-icon">🚪</span>
                <strong>Ô cửa bí mật</strong>
                <span>Chọn cửa, mở câu hỏi phía sau.</span>
            </button>
            <button type="button" data-game="race" class="play-game play-blue">
                <span aria-hidden="true" class="play-game-icon">🏁</span>
                <strong>Đường đua tri thức</strong>
                <span>Trả lời đúng để tiến về đích.</span>
            </button>
            <button type="button" data-game="treasure" class="play-game play-gold">
                <span aria-hidden="true" class="play-game-icon">💎</span>
                <strong>Săn kho báu</strong>
                <span>Mỗi đáp án đúng mở một rương quà.</span>
            </button>
        </section>
        <section id="play-arena" class="play-surface play-arena" hidden aria-labelledby="play-title">
            <div class="play-round-head">
                <h2 id="play-title" tabindex="-1"></h2>
                <p id="play-progress" role="status"></p>
            </div>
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
        <script src="/assets/js/lesson-play.js?v=2" defer></script>
    <?php endif; ?>
</main>
</body>
</html>
