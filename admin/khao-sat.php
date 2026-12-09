<?php
declare(strict_types=1);

require __DIR__.'/_bootstrap.php';
require_role(['admin']);
require_once dirname(__DIR__).'/inc/website_survey.php';

header('Cache-Control: no-store');
if (isset($_GET['tep'])) {
    $id = filter_input(INPUT_GET, 'tep', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        http_response_code(404);
        exit;
    }
    try {
        $pdo = survey_database();
        survey_attachment_table($pdo);
        $file = $pdo->prepare('SELECT filename, document FROM website_survey_attachments WHERE response_id = ?');
        $file->execute([$id]);
        $attachment = $file->fetch();
    } catch (PDOException $e) {
        error_log('Website survey attachment unavailable (SQLSTATE '.$e->getCode().')');
        http_response_code(503);
        exit;
    }
    if (!$attachment) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: application/octet-stream');
    header('X-Content-Type-Options: nosniff');
    header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($attachment['filename']));
    echo $attachment['document'];
    exit;
}
$questions = survey_questions();
$roles = survey_roles();
$improvements = survey_improvements();
$requestedRole = $_GET['vai_tro'] ?? '';
$role = is_string($requestedRole) && isset($roles[$requestedRole]) ? $requestedRole : '';
$requestedPage = filter_input(INPUT_GET, 'trang', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
try {
    [$summary, $responses, $page, $pages] = survey_report(survey_database(), $role, $requestedPage);
} catch (PDOException $e) {
    error_log('Website survey report unavailable (SQLSTATE '.$e->getCode().')');
    http_response_code(503);
    admin_header('Khảo sát – Góp ý', 'survey');
    flash('Chưa tải được dữ liệu khảo sát. Vui lòng thử lại sau.', true);
    admin_footer();
    exit;
}
$total = (int)$summary['total'];
$paginationUrl = static fn(int $target): string => '/admin/khao-sat.php?'.http_build_query(['vai_tro' => $role, 'trang' => $target]);
admin_header('Khảo sát – Góp ý', 'survey');
?>
<div class="panel survey-admin-filter">
    <form method="get" action="/admin/khao-sat.php" class="toolbar">
        <label for="survey-role-filter">Nhóm người trả lời</label>
        <select id="survey-role-filter" name="vai_tro">
            <option value="">Tất cả</option>
            <?php foreach ($roles as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $role === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn primary sm" type="submit">Xem kết quả</button>
        <a class="btn gray sm" href="/khao-sat.php">Mở biểu mẫu</a>
    </form>
</div>

<div class="cards">
    <div class="stat"><div class="num"><?= $total ?></div><div class="lbl">Phiếu phản hồi</div></div>
    <div class="stat"><div class="num"><?= (int)$summary['with_comment'] ?></div><div class="lbl">Phiếu có góp ý bằng lời</div></div>
</div>
<?php if ($total === 0): ?>
    <div class="panel">Chưa có phản hồi cho nhóm đã chọn.</div>
<?php else: ?>
    <section class="survey-admin-grid" aria-label="Phân bố câu trả lời">
        <?php foreach ($questions as $key => $question): ?>
            <article class="panel survey-admin-rating">
                <h2><?= e($question['label']) ?></h2>
                <?php $ratingTotal = (int)$summary[$key.'_total']; ?>
                <?php if ($ratingTotal === 0): ?>
                    <p>Chưa có đánh giá.</p>
                <?php else: ?>
                <p>Trung bình <strong><?= number_format((float)$summary[$key.'_average'], 2, ',', '.') ?>/5</strong></p>
                <ul>
                    <?php foreach ($question['scale'] as $index => $label):
                        $count = (int)$summary[$key.'_'.($index + 1)];
                        $percent = round(100 * $count / $ratingTotal, 1);
                    ?>
                        <li>
                            <span><?= e($label) ?></span>
                            <span><?= $count ?> (<?= number_format($percent, 1, ',', '.') ?>%)</span>
                            <div class="survey-admin-meter" aria-hidden="true"><span style="width:<?= $percent ?>%"></span></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="panel survey-admin-priorities">
        <h2>Nội dung cần ưu tiên cải tiến</h2>
        <p>Mỗi phiếu có thể chọn nhiều nội dung.</p>
        <ul>
            <?php foreach ($improvements as $key => $label): ?>
                <li><span><?= e($label) ?></span><strong><?= (int)$summary['improve_'.$key] ?> phiếu</strong></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel survey-admin-responses">
        <h2>Phản hồi chi tiết</h2>
        <p>Điểm đánh giá theo thang 1–5.</p>
        <?php foreach ($responses as $response): ?>
            <article class="survey-admin-response">
                <h3><?= e($roles[$response['respondent_role']] ?? 'Người dùng khác') ?></h3>
                <time><?= e($response['created_at']) ?></time>
                <?php if ((int)$response['necessity'] !== 0): ?>
                <dl>
                    <?php foreach ($questions as $key => $question): ?>
                        <div><dt><?= e($question['label']) ?></dt><dd><?= (int)$response[$key] ?>/5</dd></div>
                    <?php endforeach; ?>
                </dl>
                <?php endif; ?>
                <?php
                $priorities = array_intersect_key($improvements, array_flip(explode(',', $response['improvements'])));
                if ($priorities):
                ?>
                    <p><strong>Đề xuất ưu tiên:</strong> <?= e(implode(', ', $priorities)) ?></p>
                <?php endif; ?>
                <?php if ($response['comment'] !== ''): ?>
                    <p class="survey-admin-comment"><?= e($response['comment']) ?></p>
                <?php endif; ?>
                <?php if ($response['filename'] !== null): ?>
                    <p><a href="/admin/khao-sat.php?tep=<?= (int)$response['id'] ?>">Tải văn bản góp ý: <?= e($response['filename']) ?></a></p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>

        <?php if ($pages > 1): ?>
            <nav class="toolbar survey-admin-pagination" aria-label="Trang phản hồi">
                <?php if ($page > 1): ?><a class="btn gray sm" href="<?= e($paginationUrl($page - 1)) ?>">Trang trước</a><?php endif; ?>
                <span>Trang <?= $page ?> / <?= $pages ?></span>
                <?php if ($page < $pages): ?><a class="btn gray sm" href="<?= e($paginationUrl($page + 1)) ?>">Trang sau</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php admin_footer(); ?>
