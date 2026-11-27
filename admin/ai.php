<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin', 'bien_tap']);
require dirname(__DIR__).'/inc/ai.php';
if (!function_exists('setting')) {
    echo '<p style="padding:24px;font-family:sans-serif">Máy chủ đang dùng <code>config/config.php</code> cũ (thiếu hàm <code>setting()</code>). '
       . 'Hãy chép lại thư mục <code>config/</code> từ kho mã nguồn lên thư mục web rồi tải lại trang.</p>';
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') admin_verify_csrf();
admin_header('AI — tự soạn chủ đề từ sách', 'ai');

$msg = null; $err = null;
$cfg = ai_config();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_ai'])) {
    $base = trim($_POST['base_url'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $key = trim($_POST['api_key'] ?? '');
    if ($base === '' || !preg_match('#^https?://#i', $base)) $err = 'Base URL phải bắt đầu bằng http:// hoặc https://';
    elseif ($model === '') $err = 'Cần nhập tên model.';
    else {
        setting_set('ai_base_url', rtrim($base, '/'));
        setting_set('ai_model', $model);
        if ($key !== '') setting_set('ai_key', $key);
        if (isset($_POST['clear_key'])) setting_set('ai_key', '');
        audit('sua', 'settings', null, 'Cập nhật cấu hình AI');
        $msg = 'Đã lưu cấu hình AI.';
        $cfg = ai_config();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_ai'])) {
    $r = ai_request($cfg, [
        ['role' => 'system', 'content' => 'Trả lời ngắn gọn.'],
        ['role' => 'user', 'content' => 'Chào bạn, trả lời đúng một câu: OK'],
    ], 0);
    if ($r['ok']) $msg = 'Kết nối thành công. Phản hồi: ' . mb_substr(trim($r['content']), 0, 120);
    else $err = $r['error'];
}

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $ids = array_values(array_filter(array_map('intval', (array)($_POST['books'] ?? []))));
    $prompt = trim($_POST['prompt'] ?? '');
    $count = max(1, min(5, (int)($_POST['count'] ?? 1)));
    $gradeId = (int)($_POST['grade_id'] ?? 0);

    if (!$ids) $err = 'Chọn ít nhất một sách làm nguồn dữ liệu.';
    elseif ($prompt === '') $err = 'Nhập yêu cầu cho AI (ví dụ: soạn chủ đề về lễ hội và trò chơi dân gian).';
    else {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT p.title, p.content FROM pages p WHERE p.book_id IN ($in) ORDER BY p.book_id, p.page_no");
        $st->execute($ids);
        $corpus = '';
        foreach ($st->fetchAll() as $row) {
            $blocks = json_decode((string)$row['content'], true);
            $text = '';
            foreach ((array)$blocks as $b) {
                foreach (['text', 'caption'] as $k) {
                    if (!empty($b[$k]) && is_string($b[$k])) $text .= $b[$k] . "\n";
                }
            }
            if (trim($text) === '') continue;
            $corpus .= "### " . $row['title'] . "\n" . trim($text) . "\n\n";
            if (mb_strlen($corpus) > 15000) break;
        }
        if (mb_strlen(trim($corpus)) < 200) $err = 'Các sách đã chọn chưa có đủ văn bản để làm nguồn (cần ít nhất vài trăm ký tự).';
        else {
            $corpus = mb_substr($corpus, 0, 15000);
            $sys = "Bạn là biên tập viên sách Giáo dục địa phương. Chỉ dùng dữ liệu được cung cấp, không bịa thêm địa danh hay số liệu. "
                 . "Trả về DUY NHẤT một đối tượng JSON, không kèm chữ nào khác, đúng cấu trúc:\n"
                 . '{"topics":[{"title":"...","summary":"1-2 câu","sections":[{"heading":"...","body":"2-4 đoạn văn"}],'
                 . '"questions":[{"q":"...","options":["A","B","C"],"correct":0,"explain":"..."}]}]}';
            $usr = "Dữ liệu nguồn:\n$corpus\n\nYêu cầu: $prompt\nSố chủ đề: $count. Mỗi chủ đề 2-4 mục, mỗi mục tối đa 250 từ, 2-3 câu hỏi ôn tập.";
            $r = ai_request($cfg, [
                ['role' => 'system', 'content' => $sys],
                ['role' => 'user', 'content' => $usr],
            ]);
            if (!$r['ok']) $err = $r['error'];
            else {
                $topics = ai_parse_topics($r['content']);
                if ($topics === null) $err = 'API trả về không đúng cấu trúc JSON mong đợi.';
                elseif (!$topics) $err = 'API không soạn được chủ đề nào.';
                else {
                    $title = 'Chủ đề AI — ' . mb_substr($prompt, 0, 60);
                    $saved = ai_save_topics($topics, $gradeId, $title);
                    audit('tao', 'book', $saved['book_id'], 'AI tạo ' . $saved['pages'] . ' chủ đề');
                    $result = ['topics' => $topics, 'saved' => $saved];
                    $msg = 'Đã tạo sách nháp gồm ' . $saved['pages'] . ' chủ đề. Mở Trang sách để biên tập và duyệt.';
                }
            }
        }
    }
}

flash($msg); flash($err, true);
$books = db()->query("SELECT b.id, b.title, b.grade_id, g.name AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id ORDER BY b.grade_id, b.title")->fetchAll();
$grades = db()->query("SELECT id, name FROM grades ORDER BY id")->fetchAll();
$cfg = ai_config();
?>
<div class="panel">
  <h2>🔑 Cấu hình khoá AI</h2>
  <p style="color:var(--muted);font-size:.88rem;margin:0 0 10px">
    Dùng được mọi dịch vụ tương thích OpenAI (OpenAI, Groq, Together, OpenRouter, mô hình tự dựng…).
    Khoá lưu trong bảng <code>settings</code> của database và chỉ hiển thị 4 ký tự cuối. Không khoá nào bị ghi ra file hay log.
  </p>
  <form method="post"><?= admin_csrf_field() ?>
    <div class="form-grid">
      <label class="f">Base URL <input class="txt" name="base_url" value="<?= e($cfg['base_url']) ?>" placeholder="https://api.openai.com/v1"></label>
      <label class="f">Model <input class="txt" name="model" value="<?= e($cfg['model']) ?>" placeholder="gpt-4o-mini"></label>
      <label class="f">Khoá API <input class="txt" type="password" name="api_key" autocomplete="off" placeholder="<?= $cfg['key'] !== '' ? 'Đã lưu (' . e(ai_key_hint($cfg['key'])) . ') — để trống nếu không đổi' : 'sk-…' ?>"></label>
      <label class="f" style="display:flex;align-items:end;gap:8px;font-weight:600">
        <span><input type="checkbox" name="clear_key" <?= $cfg['key'] === '' ? 'disabled' : '' ?>> Xoá khoá đã lưu</span>
      </label>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="save_ai" value="1">💾 Lưu cấu hình</button>
      <button class="btn gray" name="test_ai" value="1">🔌 Kiểm tra kết nối</button>
      <span style="color:var(--muted);font-size:.85rem">Trạng thái: <?= $cfg['key'] !== '' ? 'đã có khoá ' . e(ai_key_hint($cfg['key'])) : 'chưa có khoá' ?></span>
    </div>
  </form>
</div>

<div class="panel">
  <h2>🤖 Soạn chủ đề mới từ dữ liệu sách</h2>
  <form method="post"><?= admin_csrf_field() ?>
    <label class="f full" style="display:block;margin-bottom:10px">Sách làm nguồn dữ liệu
      <div style="max-height:240px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:10px;margin-top:6px">
        <?php $lastGrade = null; foreach ($books as $b): ?>
          <?php if ($b['grade_id'] !== $lastGrade): $lastGrade = $b['grade_id']; ?>
            <div style="font-weight:800;color:var(--blue);margin:8px 0 4px;font-size:.85rem"><?= e($b['grade_id'] ? 'Lớp '.(int)$b['grade_id'] : 'Chưa gán lớp') ?></div>
          <?php endif; ?>
          <label style="display:flex;gap:8px;align-items:center;font-weight:500;font-size:.9rem;padding:2px 0">
            <input type="checkbox" name="books[]" value="<?= (int)$b['id'] ?>"> <?= e($b['title']) ?>
          </label>
        <?php endforeach; ?>
      </div>
    </label>
    <div class="form-grid">
      <label class="f full">Yêu cầu cho AI
        <textarea class="ta" name="prompt" rows="3" placeholder="Ví dụ: soạn chủ đề về lễ hội, trò chơi dân gian và nghề truyền thống của địa phương, giọng văn gần gũi học sinh tiểu học."><?= e($_POST['prompt'] ?? '') ?></textarea>
      </label>
      <label class="f">Xếp vào lớp
        <select class="txt" name="grade_id">
          <option value="0">— không gán —</option>
          <?php foreach ($grades as $g): ?>
            <option value="<?= (int)$g['id'] ?>" <?= (int)($_POST['grade_id'] ?? 0) === (int)$g['id'] ? 'selected' : '' ?>><?= e('Lớp '.(int)$g['id']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="f">Số chủ đề <input class="txt" type="number" name="count" min="1" max="5" value="<?= (int)($_POST['count'] ?? 1) ?>"></label>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="generate" value="1">✨ Soạn chủ đề</button>
      <span style="color:var(--muted);font-size:.85rem">Kết quả được lưu thành sách nháp, chờ biên tập duyệt.</span>
    </div>
  </form>
</div>

<?php if ($result): ?>
<div class="panel">
  <h2>✅ Kết quả</h2>
  <p>Sách nháp <a href="pages.php?book=<?= (int)$result['saved']['book_id'] ?>">#<?= (int)$result['saved']['book_id'] ?></a> — <?= (int)$result['saved']['pages'] ?> chủ đề.</p>
  <?php foreach ($result['topics'] as $tp): ?>
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px;margin:10px 0">
      <strong style="color:var(--blue)"><?= e($tp['title']) ?></strong>
      <?php if ($tp['summary'] !== ''): ?><p style="margin:6px 0;color:var(--muted)"><?= e($tp['summary']) ?></p><?php endif; ?>
      <?php foreach ($tp['sections'] as $s): ?>
        <p style="margin:6px 0 2px"><strong><?= e($s['heading']) ?></strong></p>
        <p style="margin:0 0 6px;color:var(--text)"><?= nl2br(e(mb_substr($s['body'], 0, 400))) ?><?= mb_strlen($s['body']) > 400 ? '…' : '' ?></p>
      <?php endforeach; ?>
      <div style="font-size:.85rem;color:var(--muted)"><?= count($tp['questions']) ?> câu hỏi ôn tập kèm theo</div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php admin_footer();

