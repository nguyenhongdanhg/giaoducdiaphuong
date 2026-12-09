<?php
$root = is_file(__DIR__.'/inc/site_ui.php') ? __DIR__ : dirname(__DIR__);
require_once $root.'/config/config.php';
require_once $root.'/inc/site_ui.php';

$directory = json_decode(file_get_contents($root.'/inc/provinces.json'), true, 512, JSON_THROW_ON_ERROR);
$provinces = $directory['provinces'];
$sources = $directory['sources'];
$key = is_string($_GET['tinh'] ?? null) ? $_GET['tinh'] : '';
$selected = $provinces[$key] ?? null;
if ($key !== '' && !$selected) http_response_code(404);
$title = 'Thông tin cơ bản 34 tỉnh, thành phố sau sáp nhập';

function province_source(array $source): void {
    ?>
    <a href="<?= e($source['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($source['label']) ?> <span aria-hidden="true">↗</span></a>
    <?php
}

function province_name(array $row): string {
    return ($row['city'] ? 'Thành phố ' : 'Tỉnh ').$row['name'];
}

function province_profile(array $row, array $sources, string $headingId): void {
    $merged = $row['merged_from'];
    $total = $row['communes'] + $row['wards'] + $row['special_zones'];
    $area = number_format($row['area'], 2, ',', '.');
    $population = number_format($row['population'], 0, ',', '.');
    ?>
    <header class="province-profile-header">
        <p><?= $merged ? 'Hình thành sau sắp xếp' : 'Giữ nguyên ở cấp tỉnh' ?></p>
        <h2 id="<?= e($headingId) ?>"><?= e(province_name($row)) ?></h2>
    </header>
    <div class="province-profile-content">
        <section>
            <h3>Sắp xếp hành chính</h3>
            <?php if ($merged): ?>
                <p>Hợp nhất từ <strong><?= e(implode(', ', $merged)) ?></strong>.</p>
                <p>Nghị quyết có hiệu lực <time datetime="2025-06-12">12/06/2025</time>. Chính quyền mới hoạt động từ <time datetime="2025-07-01">01/07/2025</time>.</p>
            <?php else: ?>
                <p>Giữ nguyên đơn vị hành chính cấp tỉnh theo nghị quyết ngày <time datetime="2025-06-12">12/06/2025</time>. Số đơn vị cấp xã được ghi theo mốc <time datetime="2025-07-01">01/07/2025</time>.</p>
            <?php endif; ?>
            <dl class="province-stats">
                <div><dt>Diện tích tự nhiên</dt><dd><?= e($area) ?> <small>km²</small></dd></div>
                <div><dt><?= $merged ? 'Quy mô dân số' : 'Dân số tham chiếu' ?></dt><dd><?= e($population) ?> <small>người</small></dd></div>
                <div><dt>Đơn vị cấp xã</dt><dd><?= $total ?></dd><small><?= $row['communes'] ?> xã · <?= $row['wards'] ?> phường<?= $row['special_zones'] > 0 ? ' · '.$row['special_zones'].' đặc khu' : '' ?></small></div>
            </dl>
            <ul class="province-source-list" aria-label="Nguồn hành chính và số liệu">
                <li><?php province_source($sources['law']); ?></li>
                <?php if (!$merged): ?><li><?php province_source($sources['reference']); ?></li><?php endif; ?>
                <li><?php province_source($sources['communes']); ?></li>
            </ul>
        </section>
        <section class="province-local">
            <div><h3>Văn hóa địa phương</h3><p><?= e($row['culture']) ?></p></div>
            <div><h3>Điểm đến tiêu biểu</h3><p><?= e($row['tourism']) ?></p></div>
        </section>
        <ul class="province-source-list" aria-label="Nguồn văn hóa và du lịch">
            <?php foreach ($row['tourism_sources'] as $source): ?><li><?php province_source($source); ?></li><?php endforeach; ?>
        </ul>
    </div>
    <?php
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($selected ? province_name($selected).' · '.$title : $title) ?></title>
    <meta name="description" content="Tra cứu địa phương trước và sau sắp xếp, diện tích, dân số, số xã, phường, đặc khu và các điểm văn hóa, du lịch của 34 tỉnh, thành phố Việt Nam.">
    <link rel="stylesheet" href="/assets/css/site-ui.css">
    <link rel="stylesheet" href="/assets/css/province-directory.css?v=1">
    <script defer src="/assets/js/province-directory.js?v=1"></script>
</head>
<body>
<?php gddp_header(); ?>
<main class="province-page">
    <header class="province-hero">
        <a class="province-back" href="/">← Trang chủ</a>
        <h1><?= e($title) ?></h1>
        <p>Hướng phát triển bộ học liệu giáo dục địa phương cho tất cả các tỉnh, thành phố.</p>
    </header>
    <?php if ($selected): ?>
        <article class="province-selected" aria-labelledby="province-selected-title">
            <?php province_profile($selected, $sources, 'province-selected-title'); ?>
        </article>
    <?php elseif ($key !== ''): ?>
        <p class="province-message">Không tìm thấy hồ sơ này. Hãy chọn một địa phương trong danh sách.</p>
    <?php endif; ?>
    <div class="province-directory-head">
        <div>
            <h2>Danh sách tỉnh, thành phố</h2>
            <p>Số liệu hành chính theo đợt sắp xếp năm 2025.</p>
        </div>
        <div class="province-search" hidden>
            <label for="province-search">Tìm tên hiện nay hoặc trước sáp nhập</label>
            <input type="search" id="province-search" placeholder="Ví dụ: Hà Giang, Đà Nẵng" autocomplete="off" aria-describedby="province-result-count">
            <span id="province-result-count" role="status">34 địa phương</span>
        </div>
    </div>
    <p class="province-message" id="province-empty" hidden>Không tìm thấy địa phương theo từ khóa này.</p>
    <?php foreach ($directory['regions'] as $region=>$label): ?>
        <section class="province-region" aria-labelledby="region-<?= e($region) ?>">
            <h3 id="region-<?= e($region) ?>"><?= e($label) ?></h3>
            <ul class="province-grid">
                <?php foreach ($provinces as $slug=>$row): ?>
                    <?php if ($row['region'] !== $region) continue; ?>
                    <li>
                        <a class="province-card" href="?tinh=<?= e($slug) ?>" data-province="<?= e($slug) ?>" data-search="<?= e(implode('|', array_merge([province_name($row)], $row['merged_from']))) ?>">
                            <div>
                                <strong><?= e(province_name($row)) ?></strong>
                                <span><?= $row['merged_from'] ? e(implode(' · ', $row['merged_from'])) : 'Giữ nguyên ở cấp tỉnh' ?></span>
                            </div>
                            <span class="province-arrow" aria-hidden="true">↗</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</main>
<dialog id="province-dialog" class="province-dialog" aria-labelledby="province-dialog-title">
    <form method="dialog" class="province-dialog-actions">
        <button type="submit" aria-label="Đóng hồ sơ" autofocus>×</button>
    </form>
    <div id="province-dialog-body"></div>
</dialog>
<?php foreach ($provinces as $slug=>$row): ?>
    <template id="province-<?= e($slug) ?>">
        <?php province_profile($row, $sources, 'province-dialog-title'); ?>
    </template>
<?php endforeach; ?>
</body>
</html>
