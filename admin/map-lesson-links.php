<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin']);
require_once __DIR__.'/../inc/public_map_places.php';

$places = array_column(gddp_map_places()['places'], null, 'id');
$place = $places[(string)($_GET['place'] ?? '')] ?? null;
if (!$place) {
    http_response_code(404);
    exit('Không tìm thấy địa danh.');
}
$lessons = [];
foreach (digital_topics() as $topic) {
    foreach (digital_topic_lessons($topic['id']) as $lesson) $lessons[$lesson['key']] = $lesson;
}
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $selected = $_POST['lessons'] ?? [];
    if (!is_array($selected) || array_filter($selected, fn($key) => !is_string($key) || !isset($lessons[$key]))) {
        $error = 'Danh sách bài học đã thay đổi. Vui lòng chọn lại.';
    } else {
        settings_table_ensure();
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)')
                ->execute(['map.lesson-links.'.$place['id'], json_encode(array_values(array_unique($selected)),JSON_THROW_ON_ERROR)]);
            audit('cai_dat','map_lesson_links',null,$place['id']);
            $pdo->commit();
            header('Location: site-sync.php?view=map&saved=1', true, 303);
            exit;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            error_log($ex->getMessage());
            $error = 'Không lưu được liên kết bài học.';
        }
    }
}
admin_header('Liên kết bài học với địa danh','map_data');
flash($error, true);
?>
<section class="panel">
  <h2><?= e($place['name']) ?></h2>
  <p><a href="site-sync.php?view=map">Danh sách địa danh</a> · <a href="/ban-do.php?tab=related">Xem bản đồ công khai</a></p>
  <form method="post">
    <?= admin_csrf_field() ?>
    <label for="map-lessons">Bài học công khai liên quan</label>
    <select id="map-lessons" class="txt" name="lessons[]" multiple size="14">
      <?php foreach ($lessons as $key=>$lesson): ?>
      <option value="<?= e($key) ?>" <?= in_array($key,$place['lessons'],true) ? 'selected' : '' ?>>Lớp <?= (int)$lesson['grade'] ?> · <?= e($lesson['title']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn">Lưu và cập nhật bản đồ</button>
  </form>
</section>
<?php admin_footer(); ?>
