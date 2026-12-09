<?php
declare(strict_types=1);

require_once is_file(__DIR__.'/config/config.php')
    ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
require_once is_file(__DIR__.'/inc/site_ui.php')
    ? __DIR__.'/inc/site_ui.php' : dirname(__DIR__).'/inc/site_ui.php';
require_once is_file(__DIR__.'/inc/website_survey.php')
    ? __DIR__.'/inc/website_survey.php' : dirname(__DIR__).'/inc/website_survey.php';

header('Cache-Control: no-store');
$questions = survey_questions();
$roles = survey_roles();
$improvements = survey_improvements();
$answers = ['respondent_role' => '', 'improvements' => [], 'comment' => ''];
$errors = [];
$notice = '';
$showStats = $_SERVER['REQUEST_METHOD'] !== 'POST' && ($_GET['tab'] ?? '') === 'thong-ke';
$summary = null;
$sent = !empty($_SESSION['website_survey_sent']);
unset($_SESSION['website_survey_sent']);
$token = $_SESSION['website_survey_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = false;
    $postedToken = $_POST['_token'] ?? null;
    $attachment = null;
    $attachmentError = '';
    if (is_string($postedToken) && hash_equals($token, $postedToken)) {
        try {
            $attachment = survey_uploaded_document($_FILES['attachment'] ?? []);
        } catch (InvalidArgumentException $e) {
            $attachmentError = $e->getMessage();
        }
    }
    [$answers, $errors] = survey_validate($_POST, $attachment !== null || $attachmentError !== '');
    if ($attachmentError !== '') $errors['attachment'] = $attachmentError;
    if (!is_string($postedToken) || !hash_equals($token, $postedToken)) {
        http_response_code(403);
        $notice = 'Biểu mẫu đã hết phiên. Vui lòng kiểm tra nội dung và gửi lại.';
    } elseif ($errors) {
        http_response_code(422);
        $notice = 'Vui lòng kiểm tra các mục được đánh dấu bên dưới.';
    } elseif (time() - (int)($_SESSION['website_survey_last_sent'] ?? 0) < 15) {
        http_response_code(429);
        header('Retry-After: 15');
        $notice = 'Bạn vừa gửi phản hồi. Vui lòng đợi 15 giây trước khi gửi phiếu khác.';
    } else {
        try {
            survey_save(survey_database(), $token, $answers, $attachment);
            $_SESSION['website_survey_last_sent'] = time();
            $_SESSION['website_survey_sent'] = true;
            unset($_SESSION['website_survey_token']);
            header('Location: /khao-sat.php', true, 303);
            exit;
        } catch (PDOException $e) {
            error_log('Website survey could not save (SQLSTATE '.$e->getCode().')');
            http_response_code(503);
            $notice = 'Chưa lưu được phản hồi. Nội dung vẫn ở bên dưới để bạn có thể thử gửi lại.';
        }
    }
} elseif ($showStats) {
    try {
        $summary = survey_summary(survey_database());
    } catch (PDOException $e) {
        error_log('Website survey statistics unavailable (SQLSTATE '.$e->getCode().')');
        http_response_code(503);
    }
}

function survey_public_percent(string $label, int $value, int $total): void
{
    $percent = $total > 0 ? round($value * 100 / $total, 1) : 0;
    ?>
    <li class="survey-percent">
        <span><?= e($label) ?></span>
        <strong><?= number_format($percent, 1, ',', '.') ?>%</strong>
        <meter min="0" max="100" value="<?= $percent ?>" aria-hidden="true"></meter>
    </li>
    <?php
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Khảo sát – Góp ý | Học liệu số giáo dục địa phương</title>
    <link rel="stylesheet" href="/assets/css/website-survey.css?v=2">
</head>
<body class="survey-page">
<?php gddp_header('survey'); ?>
<main class="survey-layout">
    <div class="survey-intro">
        <h1>Khảo sát – Góp ý</h1>
        <p>Chia sẻ trải nghiệm của bạn để Học liệu số Giáo dục địa phương Tuyên Quang phục vụ việc dạy, học và tra cứu tốt hơn.</p>
        <small>Khoảng 2 phút · Không cần đăng nhập</small>
    </div>
    <nav class="survey-tabs" aria-label="Khảo sát và thống kê">
        <a href="/khao-sat.php"<?= !$showStats ? ' aria-current="page"' : '' ?>>Khảo sát &amp; Góp ý</a>
        <a href="/khao-sat.php?tab=thong-ke"<?= $showStats ? ' aria-current="page"' : '' ?>>Thống kê</a>
    </nav>
    <?php if ($showStats): ?>
        <?php if ($summary === null): ?>
            <p class="survey-alert" role="alert">Chưa tải được thống kê. Vui lòng thử lại sau.</p>
        <?php elseif ((int)$summary['total'] === 0): ?>
            <p class="survey-card">Chưa có dữ liệu thống kê.</p>
        <?php else: ?>
            <section class="survey-results" aria-labelledby="survey-results-title">
                <h2 id="survey-results-title">Kết quả khảo sát</h2>
                <?php if ((int)$summary['necessity_total'] === 0): ?>
                    <p class="survey-card">Chưa có câu trả lời đánh giá.</p>
                <?php else: ?>
                    <div class="survey-results-grid">
                        <?php foreach ($questions as $key => $question): ?>
                            <article class="survey-card">
                                <h3><?= e($question['label']) ?></h3>
                                <ul><?php foreach ($question['scale'] as $index => $label) {
                                    survey_public_percent($label, (int)$summary[$key.'_'.($index + 1)], (int)$summary[$key.'_total']);
                                } ?></ul>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <section class="survey-card survey-results" aria-labelledby="survey-priorities-title">
                <h2 id="survey-priorities-title">Góp ý cải tiến</h2>
                <p class="survey-help">Tỷ lệ phản hồi chọn từng đề xuất. Mỗi phản hồi có thể chọn nhiều mục.</p>
                <ul><?php foreach ($improvements as $key => $label) {
                    survey_public_percent($label, (int)$summary['improve_'.$key], (int)$summary['total']);
                } ?></ul>
            </section>
        <?php endif; ?>
    <?php elseif ($sent): ?>
        <div class="survey-card survey-success" role="status">
            <h2>Cảm ơn bạn đã gửi phản hồi!</h2>
            <p>Ý kiến của bạn đã được lưu để nhóm phụ trách website xem xét.</p>
            <a href="/khao-sat.php?tab=thong-ke">Xem thống kê</a>
        </div>
    <?php else: ?>
        <?php if ($notice !== ''): ?><p class="survey-alert" role="alert"><?= e($notice) ?></p><?php endif; ?>
        <?php if (isset($errors['response'])): ?><p class="survey-alert" role="alert"><?= e($errors['response']) ?></p><?php endif; ?>
        <form action="/khao-sat.php" method="post" enctype="multipart/form-data" class="survey-form">
            <input type="hidden" name="_token" value="<?= e($token) ?>">
            <section class="survey-card" aria-labelledby="survey-evaluation">
                <h2 id="survey-evaluation">Trải nghiệm của bạn</h2>
                <p class="survey-help">Bạn có thể trả lời khảo sát, gửi góp ý hoặc làm cả hai.</p>
                <label class="survey-role" for="respondent_role">Bạn sử dụng website với vai trò nào?</label>
                <select id="respondent_role" name="respondent_role"<?= isset($errors['respondent_role']) ? ' aria-invalid="true" aria-describedby="error-respondent_role"' : '' ?>>
                    <option value="">Chọn vai trò</option>
                    <?php foreach ($roles as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $key === $answers['respondent_role'] ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['respondent_role'])): ?><p class="survey-error" id="error-respondent_role"><?= e($errors['respondent_role']) ?></p><?php endif; ?>

                <?php foreach ($questions as $key => $question): ?>
                    <div class="survey-question">
                        <label for="<?= e($key) ?>"><?= e($question['prompt']) ?></label>
                        <select id="<?= e($key) ?>" name="<?= e($key) ?>"<?= isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="error-'.e($key).'"' : '' ?>>
                            <option value="">Chọn mức đánh giá</option>
                            <?php foreach ($question['scale'] as $index => $label): $rating = $index + 1; ?>
                                <option value="<?= $rating ?>"<?= ($answers[$key] ?? 0) === $rating ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors[$key])): ?><p class="survey-error" id="error-<?= e($key) ?>"><?= e($errors[$key]) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="survey-card" aria-labelledby="survey-improvement-title">
                <h2 id="survey-improvement-title">Góp ý cải tiến</h2>
                <fieldset class="survey-priorities">
                    <legend>Website nên ưu tiên cải thiện nội dung nào?</legend>
                    <p class="survey-help">Có thể chọn nhiều mục hoặc bỏ qua.</p>
                    <div class="survey-checkboxes">
                        <?php foreach ($improvements as $key => $label): ?>
                            <label><input type="checkbox" name="improvements[]" value="<?= e($key) ?>"<?= in_array($key, $answers['improvements'], true) ? ' checked' : '' ?>> <?= e($label) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['improvements'])): ?><p class="survey-error"><?= e($errors['improvements']) ?></p><?php endif; ?>
                </fieldset>
                <label class="survey-role" for="comment">Nhập góp ý <small>(không bắt buộc)</small></label>
                <textarea id="comment" name="comment" maxlength="1500" rows="3" aria-describedby="survey-comment-help<?= isset($errors['comment']) ? ' error-comment' : '' ?>"<?= isset($errors['comment']) ? ' aria-invalid="true"' : '' ?> placeholder="Bạn muốn thay đổi hoặc bổ sung điều gì?"><?= e($answers['comment']) ?></textarea>
                <p class="survey-help" id="survey-comment-help">Tối đa 1.500 ký tự. Vui lòng tránh ghi tên riêng, số điện thoại hoặc thông tin của học sinh.</p>
                <?php if (isset($errors['comment'])): ?><p class="survey-error" id="error-comment"><?= e($errors['comment']) ?></p><?php endif; ?>
                <label class="survey-role" for="survey-attachment">Đính kèm văn bản <small>(không bắt buộc)</small></label>
                <input id="survey-attachment" name="attachment" type="file" accept=".pdf,.docx,.txt" aria-describedby="survey-attachment-help<?= isset($errors['attachment']) ? ' error-attachment' : '' ?>"<?= isset($errors['attachment']) ? ' aria-invalid="true"' : '' ?>>
                <p class="survey-help" id="survey-attachment-help">PDF, DOCX hoặc TXT (UTF-8), tối đa 2 MB. Có thể gửi tệp, nhập góp ý hoặc dùng cả hai.</p>
                <?php if (isset($errors['attachment'])): ?><p class="survey-error" id="error-attachment"><?= e($errors['attachment']) ?></p><?php endif; ?>
            </section>
            <button class="survey-submit" type="submit">Gửi phản hồi</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
