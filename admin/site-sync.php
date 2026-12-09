<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin']);
require_once __DIR__.'/../inc/digital_lessons.php';

$view = filter_input(INPUT_GET, 'view') ?? '';
$root = dirname(__DIR__);
$mediaKinds = ['image'=>['Hình ảnh','gallery'], 'video'=>['Video','videos'], 'audio'=>['Âm thanh','audio']];
$kind = filter_input(INPUT_GET, 'kind') ?? 'image';
if (!isset($mediaKinds[$kind])) $kind = 'image';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    // Retain the existing banner form and its field validation.
    $title = trim((string)($_POST['title'] ?? ''));
    $domain = trim((string)($_POST['domain'] ?? ''));
    if ($title !== '' && mb_strlen($title) <= 100 && $domain !== '' && mb_strlen($domain) <= 80) {
        setting_set('public_banner_title', $title);
        setting_set('public_banner_domain', $domain);
        audit('cai_dat', 'public_banner');
        $msg = 'Đã lưu banner chung.';
    } else {
        $msg = 'Tên hoặc dòng phụ không hợp lệ.';
    }
}
[$title, $active] = match ($view) {
    'map' => ['Bản đồ số và liên kết bài học','map_data'],
    'media' => $mediaKinds[$kind],
    'brand' => ['Banner chung','banner'],
    default => ['Đối chiếu website','sync'],
};
admin_header($title, $active);
flash($msg ?? null);
?>
<?php if ($view === 'brand'): ?>
    <form class="panel" method="post">
        <?= admin_csrf_field() ?>
        <h2>Banner dùng chung</h2>
        <img src="/assets/img/brand-gddp-transparent.webp?v=4" alt="Logo hiện tại" width="100">
        <div class="form-grid">
            <label class="f">Tên hiển thị
                <input class="txt" name="title" maxlength="100" required value="<?= e(setting('public_banner_title','HỌC LIỆU SỐ GIÁO DỤC ĐỊA PHƯƠNG')) ?>">
            </label>
            <label class="f">Dòng phụ
                <input class="txt" name="domain" maxlength="80" required value="<?= e(setting('public_banner_domain','giaoducdiaphuong.com')) ?>">
            </label>
        </div>
        <button class="btn">Lưu banner</button>
    </form>
<?php elseif ($view === 'map'): ?>
    <?php require __DIR__.'/_map-overview.php'; ?>
<?php elseif ($view === 'media'): ?>
    <?php require __DIR__.'/_collection.php'; ?>
<?php else: ?>
    <?php $groups = admin_navigation($U['role']); ?>
    <div class="workspace-cards">
    <?php foreach (gddp_public_navigation() as [$label, $url]): ?>
        <section class="panel">
            <h2><?= e($label) ?></h2>
            <a href="<?= e($url) ?>">Mở trang công khai</a>
            <ul>
                <?php foreach ($groups[$label] ?? [] as [, $name, $href]): ?>
                    <li><a href="<?= e($href) ?>"><?= e($name) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
    </div>
<?php endif; admin_footer(); ?>
