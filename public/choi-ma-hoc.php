<?php
declare(strict_types=1);
$root = is_file(__DIR__.'/inc/site_ui.php') ? __DIR__ : dirname(__DIR__);
require_once $root.'/config/config.php';
require_once $root.'/inc/site_ui.php';
require_once $root.'/inc/lesson_play.php';

$grade = lesson_play_grade($_GET['lop'] ?? null);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chơi mà học | Học liệu số giáo dục địa phương</title>
    <link rel="stylesheet" href="/assets/css/lesson-play.css?v=6">
</head>
<body class="play-page">
<?php gddp_header('library'); ?>
<main class="play-layout">
    <header class="play-hero">
        <h1>Chơi mà học</h1>
        <p>Ôn tập kiến thức GDĐP qua các chuyến phiêu lưu lấy cảm hứng từ Hà Giang và Tuyên Quang.</p>
    </header>
    <nav class="play-grades" aria-label="Chọn khối lớp">
        <?php foreach (range(1, 12) as $class): ?>
            <a href="/choi-ma-hoc.php?lop=<?= $class ?>"<?= $grade === $class ? ' aria-current="page"' : '' ?>>Lớp <?= $class ?></a>
        <?php endforeach; ?>
    </nav>
    <section class="play-games" aria-label="Chọn trò chơi lớp <?= $grade ?>">
        <?php foreach (lesson_play_games() as $id => $game): ?>
            <a href="/choi-tro.php?tro=<?= e($id) ?>&amp;lop=<?= $grade ?>" class="play-game-card" data-theme="<?= e($id) ?>">
                <img src="/assets/images/lesson-games/<?= e($id) ?>.webp" width="768" height="432" alt="">
                <div class="play-card-copy">
                    <small><?= e($game['alias']) ?></small>
                    <h2><?= e($game['title']) ?></h2>
                    <p><?= e($game['description']) ?></p>
                    <span class="play-card-action"><?= e($game['action']) ?> <span aria-hidden="true">→</span></span>
                </div>
            </a>
        <?php endforeach; ?>
    </section>
</main>
</body>
</html>
