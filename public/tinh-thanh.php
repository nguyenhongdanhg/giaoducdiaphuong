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

function province_icon(string $name, string $class = 'province-icon'): string {
    $paths = [
        'map'=>'M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6zm6-3v15m6-12v15',
        'pin'=>'M19 10c0 5-7 10-7 10s-7-5-7-10a7 7 0 1 1 14 0zm-7 2a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
        'city'=>'M3 21h18M5 21V9h5v12m0 0V3h9v18M8 12v1m6-6v1m2-1v1m-2 3v1m2-1v1m-2 3v1m2-1v1',
        'search'=>'M10 3a7 7 0 1 0 0 14 7 7 0 0 0 0-14zm5 12 5 5',
        'right'=>'M5 12h14m-6-6 6 6-6 6',
        'back'=>'M19 12H5m6-6-6 6 6 6',
        'document'=>'M13 3H5v18h14V9l-6-6zm0 0v6h6M8 13h8m-8 4h8',
        'heritage'=>'m3 9 9-6 9 6H3zm2 4v5m5-5v5m4-5v5m5-5v5M3 21h18',
        'mountain'=>'m2 19 7-12 4 6 3-4 6 10H2z',
        'area'=>'M8 3H3v5m13-5h5v5m0 8v5h-5M3 16v5h5M8 16l8-8',
        'people'=>'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm6 8v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2m14-8a3 3 0 0 0 0-6m4 14v-2a4 4 0 0 0-3-4',
        'grid'=>'M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z',
        'food'=>'M4 3v4a3 3 0 0 0 6 0V3M7 3v18M19 3c-3 1-4 5-4 8h4m0-8v18',
        'photo'=>'M3 6h4l2-3h6l2 3h4v14H3zm9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
        'close'=>'m6 6 12 12M18 6 6 18',
    ];
    return '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$paths[$name].'"/></svg>';
}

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
        <h2 id="<?= e($headingId) ?>"><?= province_icon($row['city'] ? 'city' : 'pin') ?><?= e(province_name($row)) ?></h2>
    </header>
    <div class="province-profile-content">
        <section>
            <h3><?= province_icon('document') ?>Sắp xếp hành chính</h3>
            <?php if ($merged): ?>
                <p>Hợp nhất từ <strong><?= e(implode(', ', $merged)) ?></strong>.</p>
                <p>Nghị quyết có hiệu lực <time datetime="2025-06-12">12/06/2025</time>. Chính quyền mới hoạt động từ <time datetime="2025-07-01">01/07/2025</time>.</p>
            <?php else: ?>
                <p>Giữ nguyên đơn vị hành chính cấp tỉnh theo nghị quyết ngày <time datetime="2025-06-12">12/06/2025</time>. Số đơn vị cấp xã được ghi theo mốc <time datetime="2025-07-01">01/07/2025</time>.</p>
            <?php endif; ?>
            <dl class="province-stats">
                <div><dt><?= province_icon('area') ?>Diện tích tự nhiên</dt><dd><?= e($area) ?> <small>km²</small></dd></div>
                <div><dt><?= province_icon('people') ?><?= $merged ? 'Quy mô dân số' : 'Dân số tham chiếu' ?></dt><dd><?= e($population) ?> <small>người</small></dd></div>
                <div><dt><?= province_icon('grid') ?>Đơn vị cấp xã</dt><dd><?= $total ?></dd><small><?= $row['communes'] ?> xã · <?= $row['wards'] ?> phường<?= $row['special_zones'] > 0 ? ' · '.$row['special_zones'].' đặc khu' : '' ?></small></div>
            </dl>
            <p class="province-density">Mật độ ước tính theo số liệu trên: <strong><?= number_format($row['population'] / $row['area'], 0, ',', '.') ?> người/km²</strong>.</p>
            <ul class="province-source-list" aria-label="Nguồn hành chính và số liệu">
                <li><?php province_source($sources['law']); ?></li>
                <?php if (!$merged): ?><li><?php province_source($sources['reference']); ?></li><?php endif; ?>
                <li><?php province_source($sources['communes']); ?></li>
            </ul>
        </section>
        <?php if (!empty($row['photos'])): ?>
            <section class="province-photo-section">
                <h3><?= province_icon('photo') ?>Ảnh điểm đến</h3>
                <div class="province-photo-grid">
                    <?php foreach ($row['photos'] as $photo): ?>
                        <figure class="province-photo">
                            <a class="province-photo-link" href="<?= e($photo['source']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e('Xem ảnh '.$photo['caption'].' trên Wikimedia Commons') ?>">
                                <img src="<?= e($photo['url']) ?>" alt="<?= e($photo['caption']) ?>" width="<?= (int)$photo['width'] ?>" height="<?= (int)$photo['height'] ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                <span class="province-photo-unavailable" hidden>Xem ảnh trên Wikimedia Commons ↗</span>
                            </a>
                            <figcaption>
                                <strong><?= e($photo['caption']) ?></strong>
                                <small><?= e($photo['author']) ?> · <a href="<?= e($photo['source']) ?>" target="_blank" rel="noopener noreferrer">Wikimedia Commons</a> ·
                                    <?php if (!empty($photo['license_url'])): ?><a href="<?= e($photo['license_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($photo['license']) ?></a><?php else: ?><?= e($photo['license']) ?><?php endif; ?>
                                </small>
                            </figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
        <section class="province-local">
            <div><h3><?= province_icon('heritage') ?>Văn hóa địa phương</h3><p><?= e($row['culture']) ?></p></div>
            <div><h3><?= province_icon('mountain') ?>Điểm đến tiêu biểu</h3><p><?= e($row['tourism']) ?></p></div>
            <?php if (!empty($row['food'])): ?>
                <div><h3><?= province_icon('food') ?>Ẩm thực địa phương</h3><p><?= e($row['food']) ?></p></div>
            <?php endif; ?>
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
    <link rel="stylesheet" href="/assets/css/province-directory.css?v=3">
    <script defer src="/assets/js/province-directory.js?v=2"></script>
</head>
<body class="province-directory-body">
<?php gddp_header(); ?>
<main class="province-page">
    <header class="province-hero">
        <div>
            <a class="province-back" href="/"><?= province_icon('back') ?>Trang chủ</a>
            <h1><?= e($title) ?></h1>
            <p>Hướng phát triển bộ học liệu giáo dục địa phương cho tất cả các tỉnh, thành phố.</p>
        </div>
        <?= province_icon('map', 'province-hero-symbol') ?>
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
            <div class="province-search-input">
                <?= province_icon('search') ?>
                <input type="search" id="province-search" placeholder="Ví dụ: Hà Giang, Đà Nẵng" autocomplete="off" aria-describedby="province-result-count">
            </div>
            <span id="province-result-count" role="status">34 địa phương</span>
        </div>
    </div>
    <p class="province-message" id="province-empty" hidden>Không tìm thấy địa phương theo từ khóa này.</p>
    <?php foreach ($directory['regions'] as $region=>$label): ?>
        <section class="province-region" data-region="<?= e($region) ?>" aria-labelledby="region-<?= e($region) ?>">
            <h3 id="region-<?= e($region) ?>"><?= province_icon('map') ?><span><?= e($label) ?></span></h3>
            <ul class="province-grid">
                <?php foreach ($provinces as $slug=>$row): ?>
                    <?php if ($row['region'] !== $region) continue; ?>
                    <li>
                        <a class="province-card" href="?tinh=<?= e($slug) ?>" data-province="<?= e($slug) ?>" data-search="<?= e(implode('|', array_merge([province_name($row)], $row['merged_from']))) ?>">
                            <span class="province-card-icon"><?= province_icon($row['city'] ? 'city' : 'pin') ?></span>
                            <div>
                                <strong><?= e(province_name($row)) ?></strong>
                                <span><?= $row['merged_from'] ? e(implode(' · ', $row['merged_from'])) : 'Giữ nguyên ở cấp tỉnh' ?></span>
                            </div>
                            <?= province_icon('right', 'province-arrow') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</main>
<dialog id="province-dialog" class="province-dialog" aria-labelledby="province-dialog-title">
    <form method="dialog" class="province-dialog-actions">
        <button type="submit" aria-label="Đóng hồ sơ" autofocus><?= province_icon('close') ?></button>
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
