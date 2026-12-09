<?php
declare(strict_types=1);

require_once is_file(__DIR__.'/config/config.php')
    ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
require_once is_file(__DIR__.'/inc/site_ui.php')
    ? __DIR__.'/inc/site_ui.php' : dirname(__DIR__).'/inc/site_ui.php';
require_once is_file(__DIR__.'/inc/website_survey.php')
    ? __DIR__.'/inc/website_survey.php' : dirname(__DIR__).'/inc/website_survey.php';

$surveyRoot = is_dir(__DIR__.'/inc') ? __DIR__ : dirname(__DIR__);
require_once $surveyRoot.'/inc/research_survey.php';
require_once $surveyRoot.'/inc/research_survey_form.php';

header('Cache-Control: no-store');
$questions = survey_questions();
$forms = research_survey_forms();
$improvements = survey_improvements();
$answers = ['respondent_role' => '', 'improvements' => [], 'comment' => ''];
$errors = [];
$notice = '';
$tab = match ($_GET['tab'] ?? '') {
    'gop-y' => 'gop-y',
    'thong-ke' => $_SERVER['REQUEST_METHOD'] === 'POST' ? 'khao-sat' : 'thong-ke',
    default => 'khao-sat',
};
$showFeedback = $tab === 'gop-y';
$showStats = $tab === 'thong-ke';
$requestedForm = $_GET['phieu'] ?? '01';
$formId = is_string($requestedForm) && isset($forms[$requestedForm]) ? $requestedForm : '01';
$legacyStats = $showStats && $requestedForm === 'gop-y';
$formUrl = $showFeedback ? '/khao-sat.php?tab=gop-y' : '/khao-sat.php?phieu='.$formId;
$researchStats = null;
$summary = null;
$sent = !empty($_SESSION['website_survey_sent']);
unset($_SESSION['website_survey_sent']);
$token = $_SESSION['website_survey_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = false;
    $postedToken = $_POST['_token'] ?? null;
    $attachment = null;
    $attachmentError = '';
    if ($showFeedback && is_string($postedToken) && hash_equals($token, $postedToken)) {
        try {
            $attachment = survey_uploaded_document($_FILES['attachment'] ?? []);
        } catch (InvalidArgumentException $e) {
            $attachmentError = $e->getMessage();
        }
    }
    if ($showFeedback) {
        [$answers, $errors] = survey_validate($_POST, $attachment !== null || $attachmentError !== '');
        if ($attachmentError !== '') $errors['attachment'] = $attachmentError;
        foreach (['feedback_name', 'feedback_contact'] as $field) {
            $value = $_POST[$field] ?? '';
            $answers[$field] = is_string($value) && mb_check_encoding($value) ? trim($value) : '';
            if (!is_string($value) || !mb_check_encoding($value) || mb_strlen($answers[$field]) > 120) {
                $errors[$field] = 'Vui lòng nhập tối đa 120 ký tự.';
            }
        }
    } else {
        [$answers, $errors] = research_survey_validate($formId, $_POST);
    }
    if (!is_string($postedToken) || !hash_equals($token, $postedToken)) {
        http_response_code(403);
        $notice = 'Biểu mẫu đã hết phiên. Vui lòng kiểm tra nội dung và gửi lại.';
    } elseif ($errors) {
        http_response_code(422);
        $notice = isset($errors['response'])
            ? ($showFeedback ? 'Hãy chọn đề xuất, nhập góp ý hoặc đính kèm văn bản.' : 'Hãy chọn vai trò và trả lời các câu hỏi khảo sát.')
            : 'Vui lòng kiểm tra các mục được đánh dấu bên dưới.';
    } elseif (time() - (int)($_SESSION['website_survey_last_sent'] ?? 0) < 15) {
        http_response_code(429);
        header('Retry-After: 15');
        $notice = 'Bạn vừa gửi phản hồi. Vui lòng đợi 15 giây trước khi gửi phiếu khác.';
    } else {
        try {
            if ($showFeedback) {
                $contactLines = [];
                if ($answers['feedback_name'] !== '') $contactLines[] = 'Người góp ý: '.$answers['feedback_name'];
                if ($answers['feedback_contact'] !== '') $contactLines[] = 'Liên hệ: '.$answers['feedback_contact'];
                $savedAnswers = $answers;
                $savedAnswers['comment'] = implode("\n\n", array_filter([$answers['comment'], implode("\n", $contactLines)], fn($text) => $text !== ''));
                survey_save(survey_database(), $token, $savedAnswers, $attachment);
            } else {
                research_survey_save(research_survey_database(), $token, $formId, $answers);
            }
            $_SESSION['website_survey_last_sent'] = time();
            $_SESSION['website_survey_sent'] = true;
            unset($_SESSION['website_survey_token']);
            header('Location: '.$formUrl, true, 303);
            exit;
        } catch (PDOException $e) {
            error_log('Website survey could not save (SQLSTATE '.$e->getCode().')');
            http_response_code(503);
            $notice = 'Chưa lưu được phản hồi. Nội dung vẫn ở bên dưới để bạn có thể thử gửi lại.';
        }
    }
} elseif ($showStats) {
    try {
        if ($legacyStats) $summary = survey_summary(survey_database());
        else $researchStats = research_survey_stats(research_survey_database(), $formId);
    } catch (PDOException $e) {
        error_log('Website survey statistics unavailable (SQLSTATE '.$e->getCode().')');
        http_response_code(503);
    }
}

function survey_public_percent(string $label, int $value, int $total, int $tone = 4): void
{
    $percent = $total > 0 ? round($value * 100 / $total, 1) : 0;
    ?>
    <li class="survey-percent research-tone-<?= $tone ?>">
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
    <link rel="stylesheet" href="/assets/css/website-survey.css?v=4">
</head>
<body class="survey-page">
<?php gddp_header('survey'); ?>
<main class="survey-layout">
    <div class="survey-intro">
        <h1>Khảo sát – Góp ý</h1>
        <p>Chia sẻ trải nghiệm của bạn để Học liệu số Giáo dục địa phương Tuyên Quang phục vụ việc dạy, học và tra cứu tốt hơn.</p>
        <small>Xin chân thành cảm ơn bạn đã dành thời gian chia sẻ!</small>
    </div>
    <nav class="survey-tabs" aria-label="Khảo sát và thống kê">
        <a href="/khao-sat.php"<?= $tab === 'khao-sat' ? ' aria-current="page"' : '' ?>>Khảo sát</a>
        <a href="/khao-sat.php?tab=gop-y"<?= $showFeedback ? ' aria-current="page"' : '' ?>>Góp ý</a>
        <a href="/khao-sat.php?tab=thong-ke"<?= $showStats ? ' aria-current="page"' : '' ?>>Thống kê</a>
    </nav>
    <?php if (!$showFeedback): ?>
        <nav class="research-form-tabs" aria-label="<?= $showStats ? 'Chọn phiếu để xem thống kê' : 'Chọn phiếu khảo sát' ?>">
            <?php foreach ($forms as $key => $form): ?>
                <a href="/khao-sat.php?<?= $showStats ? 'tab=thong-ke&amp;' : '' ?>phieu=<?= e($key) ?>"<?= !$legacyStats && $key === $formId ? ' aria-current="page"' : '' ?>><?= e($form['label']) ?></a>
            <?php endforeach; ?>
            <?php if ($showStats): ?><a href="/khao-sat.php?tab=thong-ke&amp;phieu=gop-y"<?= $legacyStats ? ' aria-current="page"' : '' ?>>Góp ý và khảo sát trước đây</a><?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php if ($showStats && !$legacyStats): ?>
        <?php if ($researchStats === null): ?>
            <p class="survey-alert" role="alert">Chưa tải được thống kê. Vui lòng thử lại sau.</p>
        <?php elseif (!$researchStats): ?>
            <p class="survey-card">Chưa có dữ liệu thống kê cho phiếu này.</p>
        <?php else: ?>
            <section class="survey-results research-results">
                <h2>Kết quả <?= e($forms[$formId]['label']) ?></h2>
                <p class="survey-help">Tỷ lệ được tính trên các câu trả lời hợp lệ của từng mục. Chọn một câu để xem biểu đồ.</p>
                <?php foreach ($forms[$formId]['sections'] as $section) {
                    foreach ($section['questions'] as $q) research_survey_chart($q, $researchStats[$q['id']] ?? []);
                } ?>
            </section>
        <?php endif; ?>
    <?php elseif ($showStats): ?>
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
                                    survey_public_percent($label, (int)$summary[$key.'_'.($index + 1)], (int)$summary[$key.'_total'], $index + 1);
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
            <a href="/khao-sat.php?tab=thong-ke&amp;phieu=<?= $showFeedback ? 'gop-y' : e($formId) ?>">Xem thống kê</a>
        </div>
    <?php else: ?>
        <?php if ($notice !== ''): ?><p class="survey-alert" role="alert"><?= e($notice) ?></p><?php endif; ?>
        <form action="<?= e($formUrl) ?>" method="post"<?= $showFeedback ? ' enctype="multipart/form-data"' : '' ?> class="survey-form<?= $showFeedback ? ' survey-form-feedback' : '' ?>">
            <input type="hidden" name="_token" value="<?= e($token) ?>">
            <?php if (!$showFeedback): ?>
            <section class="survey-card" aria-labelledby="research-title">
                <p class="research-current"><?= e($forms[$formId]['label']) ?></p>
                <h2 id="research-title"><?= e(mb_strtoupper(mb_substr($forms[$formId]['title'], 0, 1)).mb_strtolower(mb_substr($forms[$formId]['title'], 1))) ?></h2>
                <h3>Thông tin chung</h3>
                <div class="research-meta">
                    <?php foreach (['school'=>['Trường', 160], 'grade'=>[$forms[$formId]['grade_label'], 60]] as $id => [$label, $limit]): ?>
                        <div><label class="survey-role" for="<?= $id ?>"><?= e($label) ?> <small>(không bắt buộc)</small></label>
                        <input type="text" id="<?= $id ?>" name="<?= $id ?>" maxlength="<?= $limit ?>" value="<?= e($answers[$id] ?? '') ?>">
                        <?php research_survey_error($errors, $id); ?></div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php foreach ($forms[$formId]['sections'] as $index => $section): ?>
                <section class="survey-card research-section">
                    <h3><?= e($section['title']) ?></h3>
                    <?php foreach ($section['questions'] as $q): ?>
                        <?php $skipAllowed = $formId === '03' && $q['id'] !== 'q1'; ?>
                        <?php if ($skipAllowed): ?><div data-research-after-use><?php endif; ?>
                        <?php research_survey_question($q, $answers, $errors); ?>
                        <?php if ($skipAllowed): ?></div><?php endif; ?>
                        <?php if ($formId === '03' && $q['id'] === 'q1'): ?>
                            <p class="survey-help">Nếu em chọn “Chưa sử dụng”, hãy gửi phiếu sau câu này.</p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
            <?php else: ?>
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
            </section>
            <section class="survey-card" aria-labelledby="survey-feedback-title">
                <h2 id="survey-feedback-title">Nội dung góp ý</h2>
                <label class="survey-role" for="comment">Nhập góp ý <small>(không bắt buộc)</small></label>
                <textarea id="comment" name="comment" maxlength="1500" rows="3" aria-describedby="survey-comment-help<?= isset($errors['comment']) ? ' error-comment' : '' ?>"<?= isset($errors['comment']) ? ' aria-invalid="true"' : '' ?> placeholder="Bạn muốn thay đổi hoặc bổ sung điều gì?"><?= e($answers['comment']) ?></textarea>
                <p class="survey-help" id="survey-comment-help">Tối đa 1.500 ký tự. Vui lòng tránh ghi tên riêng, số điện thoại hoặc thông tin của học sinh.</p>
                <?php if (isset($errors['comment'])): ?><p class="survey-error" id="error-comment"><?= e($errors['comment']) ?></p><?php endif; ?>
                <label class="survey-role" for="survey-attachment">Đính kèm văn bản <small>(không bắt buộc)</small></label>
                <input id="survey-attachment" name="attachment" type="file" accept=".pdf,.docx,.txt" aria-describedby="survey-attachment-help<?= isset($errors['attachment']) ? ' error-attachment' : '' ?>"<?= isset($errors['attachment']) ? ' aria-invalid="true"' : '' ?>>
                <p class="survey-help" id="survey-attachment-help">PDF, DOCX hoặc TXT (UTF-8), tối đa 2 MB. Có thể gửi tệp, nhập góp ý hoặc dùng cả hai.</p>
                <?php if (isset($errors['attachment'])): ?><p class="survey-error" id="error-attachment"><?= e($errors['attachment']) ?></p><?php endif; ?>
                <fieldset class="research-contact">
                    <legend>Thông tin người góp ý (không bắt buộc)</legend>
                    <div class="research-meta">
                        <?php foreach (['feedback_name'=>'Họ và tên', 'feedback_contact'=>'Email hoặc số điện thoại'] as $id => $label): ?>
                            <div><label class="survey-role" for="<?= $id ?>"><?= e($label) ?></label>
                            <input type="text" id="<?= $id ?>" name="<?= $id ?>" maxlength="120" value="<?= e($answers[$id] ?? '') ?>">
                            <?php research_survey_error($errors, $id); ?></div>
                        <?php endforeach; ?>
                    </div>
                    <p class="survey-help">Chỉ nhóm phụ trách website xem thông tin này để liên hệ khi cần.</p>
                </fieldset>
            </section>
            <?php endif; ?>
            <button class="survey-submit" type="submit"><?= $showFeedback ? 'Gửi góp ý' : 'Gửi khảo sát' ?></button>
        </form>
    <?php endif; ?>
</main>
<?php if (!$showFeedback && !$showStats && !$sent && $formId === '03'): ?>
<script src="/assets/js/research-survey.js?v=1" defer></script>
<?php endif; ?>
</body>
</html>
