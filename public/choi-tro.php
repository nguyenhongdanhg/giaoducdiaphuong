<?php
declare(strict_types=1);
$root = is_file(__DIR__.'/inc/site_ui.php') ? __DIR__ : dirname(__DIR__);
require_once $root.'/config/config.php';
require_once $root.'/inc/lesson_play.php';

$games = lesson_play_games();
$mode = $_GET['tro'] ?? null;
if (!is_string($mode) || !isset($games[$mode])) {
    header('Location: /choi-ma-hoc.php', true, 302);
    exit;
}
$game = $games[$mode];
$grade = lesson_play_grade($_GET['lop'] ?? null);
$offline = ($_GET['offline'] ?? null) === '1';
$lessons = lesson_play_lessons($grade);
$cover = '/assets/images/lesson-games/'.$mode.'.webp';
$defaultTime = 45;
$defaultLimit = 16;
$defaultTeams = 1;
$defaultNames = [];
if ($offline) {
    $selected = $_GET['bai'] ?? null;
    if (is_array($selected)) {
        $lessons = array_values(array_filter($lessons, fn($lesson) => in_array($lesson['key'], $selected, true)));
    }
    $defaultTime = in_array($_GET['giay'] ?? null, ['0', '30', '45', '60', '90'], true) ? (int)$_GET['giay'] : 45;
    $defaultLimit = in_array($_GET['cau'] ?? null, ['0', '8', '12', '16', '20'], true) ? (int)$_GET['cau'] : 16;
    $defaultTeams = in_array($_GET['doi'] ?? null, ['1', '2', '3', '4'], true) ? (int)$_GET['doi'] : 1;
    $names = $_GET['ten'] ?? [];
    for ($i = 0; is_array($names) && $i < $defaultTeams; $i++) {
        if (is_string($names[$i] ?? null) && mb_check_encoding($names[$i], 'UTF-8')) {
            $defaultNames[$i] = mb_substr($names[$i], 0, 28, 'UTF-8');
        }
    }
    $images = [];
    $embed = static function (string $path) use ($root, &$images): string {
        if (array_key_exists($path, $images)) return $images[$path];
        $mime = ['png'=>'image/png', 'jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg', 'webp'=>'image/webp', 'gif'=>'image/gif', 'svg'=>'image/svg+xml'][strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? '';
        foreach ([$root, $root.'/public'] as $dir) {
            if ($mime !== '' && is_file($dir.$path)) {
                $bytes = file_get_contents($dir.$path);
                if ($bytes !== false) return $images[$path] = 'data:'.$mime.';base64,'.base64_encode($bytes);
            }
        }
        return $images[$path] = '';
    };
    if (!$lessons) {
        http_response_code(400);
        exit('Hãy chọn ít nhất một bài để tải trò chơi.');
    }
    $cover = $embed($cover);
    foreach ($lessons as &$lesson) {
        foreach ($lesson['questions'] as &$question) {
            if (isset($question['image'])) {
                $path = $question['image'];
                $question['offlineImage'] = $path;
                unset($question['image']);
                $embed($path);
            }
        }
        unset($question);
    }
    unset($lesson);
    unset($images['/assets/images/lesson-games/'.$mode.'.webp']);
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="gddp-'.$mode.'-lop-'.$grade.'.html"');
}
$timeChoices = [30=>'30 giây', 45=>'45 giây', 60=>'60 giây', 90=>'90 giây', 0=>'Không giới hạn'];
$limitChoices = [8=>'8 câu', 12=>'12 câu', 16=>'16 câu', 20=>'20 câu', 0=>'Tất cả câu'];
$teamChoices = [1=>'Cả lớp chơi chung', 2=>'Thi đua 2 đội', 3=>'Thi đua 3 đội', 4=>'Thi đua 4 đội'];
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($game['title']) ?> | Chơi mà học</title>
    <?php if ($offline): ?>
        <style><?= file_get_contents($root.'/assets/css/lesson-play.css') ?></style>
    <?php else: ?>
        <link rel="stylesheet" href="/assets/css/lesson-play.css?v=6">
    <?php endif; ?>
</head>
<body class="play-page play-room" data-theme="<?= e($mode) ?>">
<main class="play-layout">
    <?php if (!$offline): ?><a class="play-back" href="/choi-ma-hoc.php?lop=<?= $grade ?>">← Danh sách trò chơi</a><?php endif; ?>
    <header class="play-room-hero">
        <?php if ($cover): ?><img src="<?= e($cover) ?>" alt="" width="768" height="432"><?php endif; ?>
        <div>
            <p class="play-eyebrow">Lớp <?= $grade ?> · <?= e($game['place']) ?></p>
            <h1><?= e($game['title']) ?></h1>
            <p><?= e($game['description']) ?></p>
            <small>Bối cảnh và trang phục được minh họa cách điệu.</small>
        </div>
    </header>
    <?php if (!$offline): ?>
        <nav class="play-grades" aria-label="Đổi khối lớp">
            <?php foreach (range(1, 12) as $class): ?>
                <a href="/choi-tro.php?tro=<?= e($mode) ?>&amp;lop=<?= $class ?>"<?= $grade === $class ? ' aria-current="page"' : '' ?>>Lớp <?= $class ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <?php if (!$lessons): ?>
        <p class="play-surface">Lớp <?= $grade ?> chưa có câu hỏi phù hợp. Hãy chọn một khối lớp khác.</p>
    <?php else: ?>
        <form class="play-surface play-setup" id="play-setup">
            <h2>Thiết lập lượt chơi</h2>
            <details class="play-picker">
                <summary id="play-scope">Tất cả bài đã nạp</summary>
                <label class="play-pick-all"><input id="play-all" type="checkbox" checked> Tất cả bài đã nạp</label>
                <div id="play-lessons">
                <?php foreach ($lessons as $lesson): ?>
                    <label><input type="checkbox" value="<?= e($lesson['key']) ?>"><span><?= e($lesson['title']) ?></span><small><?= count($lesson['questions']) ?> câu</small></label>
                <?php endforeach; ?>
                </div>
            </details>
            <div class="play-settings">
                <?php foreach ([
                    'play-team-count'=>['Chế độ chơi', $teamChoices, $defaultTeams],
                    'play-limit'=>['Số câu mỗi lượt', $limitChoices, $defaultLimit],
                    'play-time'=>['Thời gian mỗi câu', $timeChoices, $defaultTime],
                ] as $id => [$label, $options, $default]): ?>
                    <label><?= e($label) ?><select id="<?= e($id) ?>">
                    <?php foreach ($options as $value => $name): ?>
                        <option value="<?= $value ?>"<?= $value === $default ? ' selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                    </select></label>
                <?php endforeach; ?>
            </div>
            <div id="play-team-names" class="play-settings">
                <?php foreach (['Sao Vàng', 'Cầu Vồng', 'Mây Xanh', 'Núi Hồng'] as $i => $name): ?>
                    <label hidden>Tên đội <?= $i + 1 ?><input maxlength="28" data-default="Đội <?= e($name) ?>" value="<?= e($defaultNames[$i] ?? 'Đội '.$name) ?>"></label>
                <?php endforeach; ?>
            </div>
            <p id="play-selection-note" role="status" hidden>Hãy chọn ít nhất một bài.</p>
            <div class="play-tools">
                <button type="submit" class="play-action">Bắt đầu lượt chơi</button>
                <button id="play-sound" type="button" data-sound aria-pressed="false">Bật âm thanh</button>
                <?php if (!$offline): ?><button id="play-download" type="button">Tải HTML ngoại tuyến</button><?php endif; ?>
            </div>
        </form>
        <section id="play-arena" class="play-surface play-arena" hidden aria-labelledby="play-title">
            <div class="play-round-head">
                <h2 id="play-title" tabindex="-1"><?= e($game['alias']) ?></h2>
                <div class="play-tools">
                    <button type="button" data-sound aria-pressed="false">Bật âm thanh</button>
                    <button id="play-reset" type="button">Thiết lập</button><button id="play-fullscreen" type="button" hidden>⛶ Toàn màn hình</button>
                </div>
            </div>
            <div id="play-scoreboard" class="play-scoreboard"></div>
            <p id="play-progress" role="status"></p>
            <div class="play-scene">
                <?php if ($cover): ?><img class="play-scene-bg" src="<?= e($cover) ?>" alt=""><?php endif; ?>
                <ol id="play-board" class="play-board"></ol>
                <div id="play-lanes" class="play-lanes"></div>
            </div>
            <div id="play-finish" class="play-finish" hidden aria-live="polite"></div>
            <div id="play-confetti" class="play-confetti" aria-hidden="true"></div>
            <dialog id="play-dialog" aria-labelledby="play-prompt">
                <div class="play-dialog-body">
                    <div class="play-modal-head"><p id="play-context" class="play-eyebrow"></p><button id="play-close" type="button" aria-label="Đóng câu hỏi">×</button></div>
                    <div id="play-clock" class="play-clock" hidden>
                        <span>Thời gian còn lại</span><strong id="play-seconds"></strong>
                        <meter id="play-time-meter" min="0" max="45" value="45" aria-label="Thời gian còn lại"></meter>
                    </div>
                    <form id="play-question">
                        <h3 id="play-prompt" tabindex="-1"></h3>
                        <div id="play-choices"></div>
                        <button type="submit" class="play-action">Chốt đáp án</button>
                        <div id="play-feedback" aria-live="polite"></div><div id="play-next"></div>
                    </form>
                </div>
                <div id="play-dialog-confetti" class="play-confetti" aria-hidden="true"></div>
            </dialog>
        </section>
        <noscript><p>Bật JavaScript để chơi và chấm điểm.</p></noscript>
        <script type="application/json" id="play-data"><?= json_encode([
            'lessons'=>$lessons, 'game'=>$game, 'mode'=>$mode, 'offline'=>$offline, 'images'=>$images ?? [],
        ], $jsonFlags) ?></script>
        <?php if ($offline): ?>
            <script><?= file_get_contents($root.'/assets/js/lesson-play.js') ?></script>
        <?php else: ?>
            <script src="/assets/js/lesson-play.js?v=6" defer></script>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
