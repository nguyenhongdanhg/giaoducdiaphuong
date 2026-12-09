<?php
require_once __DIR__.'/../inc/public_map_places.php';
$places = gddp_map_places()['places'];
flash(isset($_GET['saved']) ? 'Đã cập nhật liên kết bài học.' : null);
?>
<section class="panel">
    <h2>Dữ liệu hành chính và địa danh</h2>
    <p>Bản đồ hành chính lấy ranh giới từ nguồn GeoJSON. Bản đồ kiến thức lấy địa danh từ dữ liệu nguồn và đọc các liên kết bài học đã lưu.</p>
    <div class="workspace-actions">
        <a href="/tra-cuu-xa-phuong.php">Tra cứu hành chính 124 xã, phường</a>
        <a href="/ban-do.php">Bản đồ tra cứu lớp kiến thức</a>
        <a href="/ban-do.php?tab=related">Bài học liên quan</a>
        <a href="/du-lieu-hanh-chinh.php">Nguồn ranh giới GeoJSON</a>
    </div>
</section>
<section class="panel workspace-table">
    <h2>Địa danh và liên kết đang công khai (<?= count($places) ?>)</h2>
    <table class="list">
        <thead><tr><th>Địa danh</th><th>Loại</th><th>Bài học đang liên kết</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($places as $place): ?>
            <tr>
                <th scope="row"><?= e($place['name']) ?></th>
                <td><?= e($place['category'] ?? '') ?></td>
                <td>
                    <?php foreach ($place['lessons'] as $lessonKey): $lesson = digital_lesson($lessonKey); ?>
                        <a href="/bai-hoc.php?lesson=<?= rawurlencode($lessonKey) ?>"><?= e($lesson['title']) ?></a><br>
                    <?php endforeach; ?>
                </td>
                <td><a href="map-lesson-links.php?place=<?= rawurlencode($place['id']) ?>">Sửa liên kết</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
