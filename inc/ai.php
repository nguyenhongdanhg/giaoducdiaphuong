<?php
// Lõi tính năng AI: cấu hình khoá, gọi API tương thích OpenAI, chuẩn hoá JSON chủ đề.
// Khoá KHÔNG bao giờ được in ra giao diện hay ghi log; chỉ đọc từ bảng settings.

function ai_config(): array {
    return [
        'base_url' => rtrim((string)(setting('ai_base_url', 'https://api.openai.com/v1')), '/'),
        'model'    => (string)setting('ai_model', 'gpt-4o-mini'),
        'key'      => (string)setting('ai_key', ''),
        'timeout'  => (int)setting('ai_timeout', '90'),
    ];
}

function ai_key_hint(string $key): string {
    if ($key === '') return '';
    return strlen($key) <= 8 ? '••••' : '••••••••' . substr($key, -4);
}

function ai_request(array $cfg, array $messages, float $temperature = 0.6): array {
    if ($cfg['key'] === '') return ['ok' => false, 'error' => 'Chưa cấu hình khoá AI. Dán khoá vào ô "Khoá API" rồi bấm Lưu.'];
    if (!function_exists('curl_init')) return ['ok' => false, 'error' => 'Máy chủ chưa bật extension cURL của PHP.'];

    $body = json_encode([
        'model' => $cfg['model'],
        'temperature' => $temperature,
        'messages' => $messages,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($cfg['base_url'] . '/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $cfg['key'],
        ],
        CURLOPT_TIMEOUT => max(15, $cfg['timeout']),
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) return ['ok' => false, 'error' => 'Không kết nối được API: ' . $err];
    $data = json_decode($raw, true);
    if ($code < 200 || $code >= 300) {
        $msg = $data['error']['message'] ?? mb_substr(strip_tags((string)$raw), 0, 300);
        return ['ok' => false, 'error' => "API trả về HTTP $code: $msg"];
    }
    $content = $data['choices'][0]['message']['content'] ?? '';
    if (!is_string($content) || trim($content) === '') return ['ok' => false, 'error' => 'API không trả về nội dung.'];
    return ['ok' => true, 'content' => $content, 'usage' => $data['usage'] ?? []];
}

// Bỏ rào ```json … ``` rồi giải mã; trả về null nếu không phải JSON hợp lệ.
function ai_parse_topics(string $content): ?array {
    $t = trim($content);
    $t = preg_replace('/^```[a-zA-Z]*\s*/', '', $t);
    $t = preg_replace('/\s*```$/', '', $t);
    $data = json_decode($t, true);
    if (!is_array($data)) {
        $s = strpos($t, '{'); $e = strrpos($t, '}');
        if ($s !== false && $e !== false && $e > $s) $data = json_decode(substr($t, $s, $e - $s + 1), true);
    }
    if (!is_array($data) || !isset($data['topics']) || !is_array($data['topics'])) return null;

    $out = [];
    foreach ($data['topics'] as $tp) {
        if (!is_array($tp)) continue;
        $title = trim((string)($tp['title'] ?? ''));
        if ($title === '') continue;
        $sections = [];
        foreach ((array)($tp['sections'] ?? []) as $s) {
            if (!is_array($s)) continue;
            $body = trim((string)($s['body'] ?? ''));
            if ($body === '') continue;
            $sections[] = ['heading' => trim((string)($s['heading'] ?? '')), 'body' => $body];
        }
        $questions = [];
        foreach ((array)($tp['questions'] ?? []) as $q) {
            if (!is_array($q) || empty($q['q'])) continue;
            $opts = array_values(array_filter(array_map(fn($o) => trim((string)$o), (array)($q['options'] ?? []))));
            if (count($opts) < 2) continue;
            $questions[] = [
                'q' => trim((string)$q['q']),
                'options' => $opts,
                'correct' => max(0, min(count($opts) - 1, (int)($q['correct'] ?? 0))),
                'explain' => trim((string)($q['explain'] ?? '')),
            ];
        }
        $out[] = [
            'title' => $title,
            'summary' => trim((string)($tp['summary'] ?? '')),
            'sections' => $sections,
            'questions' => $questions,
        ];
    }
    return $out;
}

// Lưu các chủ đề thành sách nháp của lớp tương ứng để biên tập viên duyệt lại.
function ai_save_topics(array $topics, int $gradeId, string $bookTitle): array {
    $st = db()->prepare("INSERT INTO books (title, grade_id, status, source_type, description) VALUES (?,?,?,?,?)");
    $st->execute([$bookTitle, $gradeId ?: null, 'nhap', 'nguon', 'Chủ đề do AI soạn từ dữ liệu sách — cần biên tập duyệt.']);
    $bookId = (int)db()->lastInsertId();

    $ins = db()->prepare("INSERT INTO pages (book_id, page_no, title, content, status, needs_review) VALUES (?,?,?,?,?,?)");
    $no = 0;
    foreach ($topics as $tp) {
        $no++;
        $blocks = [];
        $blocks[] = ['type' => 'title', 'text' => $tp['title']];
        if ($tp['summary'] !== '') $blocks[] = ['type' => 'callout', 'text' => $tp['summary']];
        foreach ($tp['sections'] as $s) {
            if ($s['heading'] !== '') $blocks[] = ['type' => 'heading', 'text' => $s['heading']];
            $blocks[] = ['type' => 'paragraph', 'text' => $s['body']];
        }
        if ($tp['questions']) {
            $blocks[] = ['type' => 'heading', 'text' => 'Luyện tập nhanh'];
            $blocks[] = ['type' => 'quiz', 'questions' => $tp['questions']];
        }
        $ins->execute([$bookId, $no, $tp['title'], json_encode($blocks, JSON_UNESCAPED_UNICODE), 'nhap', 1]);
    }
    return ['book_id' => $bookId, 'pages' => $no];
}
