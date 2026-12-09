<?php

function lesson_speech_setting(string $name, string $default = ''): string {
    return trim((string)(defined($name) ? constant($name) : (getenv($name) ?: $default)));
}

function lesson_speech_key(): string {
    return lesson_speech_setting('GDDP_GEMINI_TTS_API_KEY');
}

function lesson_speech_parts(array $lesson, array $extraReading = []): array {
    $blocks = [$lesson['title'] ?? '', $lesson['subtitle'] ?? ''];
    $practice = [];
    foreach ($lesson['practice'] ?? [] as $question) {
        $practice[] = $question['q'] ?? '';
        foreach (['options','items','choices'] as $field) {
            foreach ($question[$field] ?? [] as $item) $practice[] = $item;
        }
    }
    if ($practice) array_unshift($practice, 'Luyện tập');
    foreach ($lesson['sections'] ?? [] as $section) {
        if (($section['id'] ?? '') === 'van-dung' && $practice) {
            $blocks = array_merge($blocks, $practice);
            $practice = [];
        }
        $blocks[] = $section['title'] ?? '';
        foreach ($section['blocks'] ?? [] as $block) {
            $blocks[] = $block['title'] ?? '';
            $blocks[] = $block['text'] ?? '';
            if (($block['type'] ?? '') === 'gallery') {
                foreach ($block['items'] ?? [] as $image) $blocks[] = $image['caption'] ?? '';
            }
            if (($block['type'] ?? '') === 'place_cards') {
                foreach ($block['items'] ?? [] as $place) {
                    $blocks[] = $place['name'] ?? '';
                    $blocks[] = $place['locality'] ?? '';
                }
            }
            if (($block['type'] ?? '') === 'table') {
                foreach (array_merge([$block['head'] ?? []], $block['rows'] ?? []) as $row) {
                    $blocks[] = implode(', ', array_map('strval', $row));
                }
            }
        }
    }
    $blocks = array_merge($blocks, $practice);
    if ($extraReading) $blocks[] = 'Tìm hiểu thêm';
    foreach ($extraReading as $extra) {
        $blocks[] = $extra['title'] ?? '';
        $blocks[] = $extra['text'] ?? '';
        $blocks[] = $extra['question'] ?? '';
    }
    if (!empty($lesson['assignment']['prompt'])) {
        $blocks[] = 'Bài nộp cho giáo viên';
        $blocks[] = $lesson['assignment']['title'] ?? '';
        $blocks[] = $lesson['assignment']['prompt'];
    }

    $parts = [];
    $part = '';
    $limit = 1500;
    foreach ($blocks as $block) {
        if (!is_string($block)) continue;
        $block = trim(preg_replace('/\s+/u', ' ', strip_tags($block)) ?? '');
        if ($block === '') continue;
        preg_match_all('/.{1,1500}(?:\s|$)|.{1,1500}/us', $block, $pieces);
        foreach ($pieces[0] as $piece) {
            $piece = trim($piece);
            if ($part !== '' && mb_strlen($part) + mb_strlen($piece) + 2 > $limit) {
                $parts[] = $part;
                $part = '';
            }
            $part .= ($part === '' ? '' : "\n\n").$piece;
        }
    }
    if ($part !== '') $parts[] = $part;
    return $parts;
}

function lesson_speech_payload(string $text): array {
    return [
        'model'=>lesson_speech_setting('GDDP_GEMINI_TTS_MODEL', 'gemini-3.8-flash-tts'),
        'store'=>false,
        'input'=>[['type'=>'user_input','content'=>[[
            'type'=>'text','text'=>$text,
            'annotations'=>[['type'=>'speech_metadata',
                'style'=>'Đọc nguyên văn bằng tiếng Việt, giọng nữ miền Bắc, ấm và rõ như giáo viên đọc cho học sinh. Nhịp vừa chậm, đều, nghỉ nhẹ ở dấu phẩy và nghỉ rõ giữa các câu hoặc đoạn. Phát âm đầy đủ dấu thanh và từng tiếng trong địa danh. Không thêm lời dẫn.']],
        ]]]],
        'response_format'=>['type'=>'audio','mime_type'=>'audio/wav','sample_rate'=>24000],
        'generation_config'=>['speech_config'=>[['voice'=>lesson_speech_setting('GDDP_GEMINI_TTS_VOICE', 'Sulafat')]]],
    ];
}

function lesson_speech_wav(array $response): string {
    $data = null;
    foreach ($response['steps'] ?? [] as $step) {
        if (($step['type'] ?? '') !== 'model_output') continue;
        foreach ($step['content'] ?? [] as $part) {
            if (($part['type'] ?? '') === 'audio' && is_string($part['data'] ?? null)) $data = $part['data'];
        }
    }
    $wav = $data !== null && strlen($data) < 16 * 1024 * 1024 ? base64_decode($data, true) : false;
    if ($wav === false || strlen($wav) <= 44 || substr($wav, 0, 4) !== 'RIFF' || substr($wav, 8, 4) !== 'WAVE') {
        throw new RuntimeException('Gemini không trả về âm thanh WAV hợp lệ.');
    }
    return $wav;
}

function lesson_speech_generate(array $payload, string $key): string {
    if (!function_exists('curl_init')) throw new RuntimeException('Máy chủ chưa hỗ trợ kết nối Gemini.');
    $body = '';
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/interactions');
    curl_setopt_array($ch, [
        CURLOPT_POST=>true, CURLOPT_CONNECTTIMEOUT=>7, CURLOPT_TIMEOUT=>40,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json', 'x-goog-api-key: '.$key],
        CURLOPT_POSTFIELDS=>json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_WRITEFUNCTION=>static function ($ch, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > 17 * 1024 * 1024) return 0;
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!$ok || $status !== 200) throw new RuntimeException('Gemini TTS không phản hồi thành công (HTTP '.$status.').');
    return lesson_speech_wav(json_decode($body, true, 512, JSON_THROW_ON_ERROR));
}

function lesson_speech_cache_dir(): string {
    $suffix = substr(hash('sha256', dirname(__DIR__)), 0, 20);
    // The deployed site's parent directory is the hosting account home, outside the web root.
    $dir = lesson_speech_setting('GDDP_GEMINI_TTS_CACHE_DIR', dirname(__DIR__, 2).'/.gddp-speech-'.$suffix);
    if ((!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) || !is_writable($dir)) {
        throw new RuntimeException('Không mở được thư mục âm thanh.');
    }
    return rtrim($dir, '/');
}

function lesson_speech_cached(array $payload, string $dir, callable $generate, ?string $legacyDir = null): string {
    $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    $path = $dir.'/'.$hash.'.wav';
    if (is_file($path)) return $path;
    $lock = fopen($dir.'/generate.lock', 'c');
    if (!$lock) throw new RuntimeException('Không mở được kho âm thanh.');
    try {
        if (!flock($lock, LOCK_EX)) throw new RuntimeException('Không khóa được kho âm thanh.');
        clearstatcache(true, $path);
        if (is_file($path)) return $path;
        // Preserve recordings made before the cache moved out of the temporary directory.
        $legacyDir ??= sys_get_temp_dir().'/gddp-speech-'.substr(hash('sha256', dirname(__DIR__)), 0, 20);
        $legacyPath = rtrim($legacyDir, '/').'/'.$hash.'.wav';
        $wav = '';
        if ($legacyPath !== $path && is_file($legacyPath) && is_readable($legacyPath)) {
            $old = @file_get_contents($legacyPath, false, null, 0, 12 * 1024 * 1024);
            if (is_string($old) && strlen($old) > 44 && substr($old, 0, 4) === 'RIFF'
                && substr($old, 8, 4) === 'WAVE' && unpack('Vsize', substr($old, 4, 4))['size'] + 8 === strlen($old)) {
                $wav = $old;
            }
        }
        // A cached recording never consumes the site's shared AI allowance.
        if ($wav === '') $wav = $generate($payload);
        if ($wav === '') throw new RuntimeException('Đã hết lượt tạo âm thanh hôm nay.');
        $tmp = tempnam($dir, 'tts-');
        if ($tmp === false) throw new RuntimeException('Không tạo được tệp âm thanh.');
        try {
            if (file_put_contents($tmp, $wav) !== strlen($wav) || !rename($tmp, $path)) {
                throw new RuntimeException('Không lưu được tệp âm thanh.');
            }
        } finally {
            if (is_file($tmp)) unlink($tmp);
        }
        return $path;
    } finally {
        fclose($lock);
    }
}
