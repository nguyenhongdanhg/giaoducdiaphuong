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
    <link rel="stylesheet" href="/assets/css/lesson-play.css?v=1">
</head>
<body class="play-page">
<?php gddp_header('library'); ?>
<main class="play-layout">
    <header class="play-hero">
        <h1>Chơi mà học</h1>
        <p>Chọn lớp và thử sức với câu hỏi từ phần luyện tập của các bài học.</p>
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
            <label for="play-lesson">Bài học lớp <?= $grade ?></label>
            <select id="play-lesson">
                <option value="">Tất cả bài học</option>
                <?php foreach ($lessons as $lesson): ?>
                    <option value="<?= e($lesson['key']) ?>"><?= e($lesson['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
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
            <div id="play-board" class="play-board"></div>
            <form id="play-question" hidden>
                <h3 id="play-prompt" tabindex="-1"></h3>
                <div id="play-choices"></div>
                <button type="submit" class="play-action">Kiểm tra đáp án</button>
                <div id="play-feedback" aria-live="polite"></div>
            </form>
            <div id="play-finish" hidden aria-live="polite"></div>
        </section>
        <noscript><p class="play-surface">Bật JavaScript để chơi và kiểm tra đáp án.</p></noscript>
        <script type="application/json" id="play-bank"><?= json_encode($lessons, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
        <script src="/assets/js/lesson-play.js?v=1" defer></script>
    <?php endif; ?>
</main>
</body>
</html>
