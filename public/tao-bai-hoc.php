<?php
$root = is_file(__DIR__.'/inc/ai_assistant.php') ? __DIR__ : dirname(__DIR__);
require_once $root.'/config/config.php';
require_once $root.'/inc/site_ui.php';
require_once $root.'/inc/ai_assistant.php';
require_once $root.'/inc/digital_lessons.php';
require_once $root.'/inc/lesson_builder.php';

header('Cache-Control: private, no-store');
$_SESSION['ai_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['ai_csrf'];
$topic = is_string($_POST['topic'] ?? null) ? trim($_POST['topic']) : '';
$focus = is_string($_POST['focus'] ?? null) ? trim($_POST['focus']) : '';
$gradeInput = $_POST['grade'] ?? '0';
$grade = is_string($gradeInput) && preg_match('/^(?:[0-9]|1[0-2])$/D', $gradeInput) ? (int)$gradeInput : -1;
$id = is_string($_GET['id'] ?? null) && preg_match('/^[a-f0-9]{24}$/D', $_GET['id']) ? $_GET['id'] : '';
$result = $_SESSION['generated_lessons'][$id] ?? null;
$error = '';

if (($_GET['offline'] ?? '') === '1') {
    if (!$result) { http_response_code(404); exit('Không tìm thấy bài tự tạo trong phiên này.'); }
    offline_send('bai-hoc-tu-tao.html', offline_document($result['title'], generated_body($result),
        'Bản dự thảo tự tạo · '.generated_grade_label((int)$result['grade']), generated_styles()));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) throw new RuntimeException('Phiên đã hết hạn. Hãy tải lại trang.');
        if (mb_strlen($topic) < 3 || mb_strlen($topic) > 240) throw new RuntimeException('Nhập chủ đề từ 3 đến 240 ký tự.');
        if ($grade < 0) throw new RuntimeException('Chọn Tất cả các lớp hoặc một lớp từ 1 đến 12.');
        if (time() - (int)($_SESSION['ai_last'] ?? 0) < 10) throw new RuntimeException('Vui lòng đợi 10 giây trước khi tạo lại.');
        if (mb_strlen($focus) > 500) throw new RuntimeException('Yêu cầu bổ sung tối đa 500 ký tự.');
        $settings = ai_settings();
        $apiKey = ai_effective_key($settings);
        if (!$apiKey) throw new RuntimeException('Tính năng tạo bài chưa được cấu hình. Vui lòng báo quản trị viên.');
        if (!ai_guest_reserve() || !ai_reserve((int)$settings['daily_limit'])) throw new RuntimeException('Đã hết lượt sử dụng AI hôm nay.');
        $_SESSION['ai_last'] = time();
        session_write_close();
        $local = generated_local_sources($topic, $grade);
        $lesson = [];
        if ($local) {
            $response = ai_responses(generated_openai_request($topic, $focus, $grade, $local, $settings['model'], false), $apiKey);
            $lesson = generated_parse($response, $local, false);
            if (!$lesson && !ai_reserve((int)$settings['daily_limit'])) throw new RuntimeException('Đã hết lượt dùng AI để tra cứu bổ sung hôm nay.');
        }
        if (!$lesson) {
            $response = ai_responses(generated_openai_request($topic, $focus, $grade, $local, $settings['model'], true), $apiKey);
            $lesson = generated_parse($response, $local);
        }
        session_start();
        $id = bin2hex(random_bytes(12));
        $lesson['grade'] = $grade;
        $_SESSION['generated_lessons'] = array_slice(($_SESSION['generated_lessons'] ?? []) + [$id=>$lesson], -3, null, true);
        header('Location: /tao-bai-hoc.php?id='.$id, true, 303);
        exit;
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        error_log('GDDP lesson generation failed: '.get_class($ex));
        $error = 'Chưa tạo được bài. Vui lòng thử lại sau.';
    }
}
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tạo nội dung chủ đề tuỳ ý</title><link rel="stylesheet" href="/assets/css/site-ui.css"><link rel="stylesheet" href="/assets/css/digital-lesson.css"><link rel="stylesheet" href="/assets/css/lesson-typography.css">
<style>
*{box-sizing:border-box}body{margin:0;background:#edf5f2;color:#193c37;font:16px/1.65 system-ui,sans-serif}
.builder{max-width:1280px;margin:auto;padding:clamp(14px,4vw,40px)}.builder-panel{border:1px solid #d5e4de;border-radius:18px;background:#fff;padding:clamp(16px,3vw,28px);margin-bottom:16px}
.builder h1,.builder h2,.builder h3{line-height:1.25}.builder h1,.builder h2{margin:0 0 12px}.builder form{display:grid;gap:12px}.builder label{font-weight:650}
.builder input[type=text],.builder select,.builder textarea{width:100%;font:inherit;padding:9px 11px;border:1px solid #92aaa4;border-radius:8px;background:#fff;color:inherit}
.builder-action{display:inline-block;width:fit-content;color:white;background:#176553;font:inherit;font-weight:700;border:0;border-radius:9px;padding:10px 18px;text-decoration:none;cursor:pointer}
.builder a:not(.builder-action){color:#126455;overflow-wrap:anywhere}.builder-error{color:#842526;background:#fff2eb;padding:12px;border-radius:8px}
.builder-note,.off-source{color:#526b65;font-size:.9rem}.builder summary{cursor:pointer;font-weight:700}
.builder fieldset{border:1px solid #d5e4de;border-radius:10px;margin:12px 0;min-width:0}.off-option{display:block;padding:4px 0}
<?= generated_styles() ?>
.builder-guide{background:#eef7f3;border-radius:11px;padding:12px 16px;margin:12px 0}.builder-guide ol{margin:6px 0 10px;padding-left:22px}.builder-examples{display:flex;flex-wrap:wrap;gap:7px}.builder-examples button{font:inherit;color:#195c4d;background:white;border:1px solid #b7d5c9;border-radius:8px;cursor:pointer;padding:5px 9px}.generated-content .sl-section h2{margin:0}
</style></head><body class="sl-body"><?php gddp_header(); ?>
<main class="builder">
<section class="builder-panel"><h1>Tạo nội dung chủ đề tuỳ ý</h1>
<p>AI ưu tiên bài và tư liệu trong học liệu hợp nhất của website. Nguồn ngoài chỉ được tra cứu để bổ sung khi học liệu chưa đủ. Nguồn sử dụng được chú thích ngay dưới từng mục kiến thức.</p>
<div class="builder-guide" id="topic-help">
<strong>Cách nhập để bài sát yêu cầu</strong>
<ol><li>Ghi rõ đối tượng và phạm vi. Ví dụ “Nghề dệt thổ cẩm của người Mông ở Tuyên Quang”.</li>
<li>Mặc định là <strong>Tất cả các lớp</strong>. AI đối chiếu các bài cùng chủ đề từ lớp 1 đến lớp 12. Chọn một lớp nếu muốn điều chỉnh cách giải thích và độ khó cho lớp đó.</li>
<li>Ở ô yêu cầu bổ sung, ghi điều muốn học sinh làm được hoặc nội dung cần nhấn mạnh.</li></ol>
<div class="builder-examples" aria-label="Chủ đề mẫu">
<button type="button" data-topic="Nghề dệt thổ cẩm của người Mông ở Tuyên Quang" data-focus="Nhận biết nguyên liệu, quy trình dệt và ý nghĩa của nghề truyền thống.">Nghề dệt thổ cẩm</button>
<button type="button" data-topic="Di tích lịch sử Tân Trào" data-focus="Giúp học sinh giới thiệu một địa điểm và nêu cách giữ gìn di tích.">Di tích Tân Trào</button>
<button type="button" data-topic="Ứng phó với biến đổi khí hậu ở Tuyên Quang" data-focus="Liên hệ thiên tai tại địa phương và lập một phương án ứng phó.">Biến đổi khí hậu</button>
</div></div>
<?php if($error !== ''): ?><p class="builder-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="/tao-bai-hoc.php" id="builder-form">
<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
<label for="topic">Chủ đề</label><input id="topic" name="topic" type="text" minlength="3" maxlength="240" required aria-describedby="topic-help" placeholder="Ví dụ: Nghề dệt thổ cẩm của người Mông ở Tuyên Quang" value="<?= e(mb_substr($topic, 0, 240, 'UTF-8')) ?>">
<label for="grade">Khối lớp</label><select id="grade" name="grade" required><option value="0"<?= $grade <= 0 ? ' selected' : '' ?>>Tất cả các lớp</option><?php for($i=1;$i<=12;$i++): ?><option value="<?= $i ?>"<?= $grade===$i?' selected':'' ?>>Lớp <?= $i ?></option><?php endfor; ?></select>
<label for="focus">Yêu cầu bổ sung <span class="builder-note">(không bắt buộc)</span></label><textarea id="focus" name="focus" rows="2" maxlength="500" placeholder="Ví dụ: Giải thích quy trình dệt bằng từ ngữ dễ hiểu và cho học sinh so sánh hai sản phẩm."><?= e(mb_substr($focus, 0, 500, 'UTF-8')) ?></textarea>
<button type="submit" class="builder-action">Tạo bài học</button>
<p class="builder-note">Chủ đề và yêu cầu bổ sung được gửi đến OpenAI để biên soạn. Không nhập thông tin cá nhân. Kiểm tra nguồn trước khi dùng bài dự thảo để dạy học.</p>
</form></section>
<?php if($result): ?><article class="lesson-result">
<section class="sl-hero"><div><span class="sl-eyebrow">Bản dự thảo tự tạo · <?= e(generated_grade_label((int)$result['grade'])) ?></span><h1><?= e($result['title']) ?></h1>
<div class="sl-actions"><a class="button dark" href="#muc-tieu">Bắt đầu bài học</a><a class="button outline" href="?id=<?= e($id) ?>&amp;offline=1" download>Tải HTML dùng offline</a></div></div></section>
<nav class="sl-learning-strip" aria-label="Các hoạt động trong bài"><a href="#kien-thuc"><b>Khám phá</b></a><a href="#luyen-tap"><b>Luyện tập</b></a><a href="#van-dung"><b>Vận dụng</b></a><a href="#nguon"><b>Đối chiếu nguồn</b></a></nav>
<?= generated_body($result, false) ?></article><?php endif; ?>
</main><script>
document.querySelectorAll('[data-topic]').forEach(function (example) {
  example.addEventListener('click', function () {
    document.getElementById('topic').value = example.dataset.topic;
    document.getElementById('focus').value = example.dataset.focus;
    document.getElementById('topic').focus();
  });
});
document.getElementById('builder-form').addEventListener('submit', function () {
  const button = this.querySelector('button[type="submit"]');
  button.disabled = true;
  button.textContent = 'Đang đối chiếu học liệu và biên soạn…';
});
</script></body></html>
