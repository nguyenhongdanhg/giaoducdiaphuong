<?php

require_once __DIR__.'/digital_lessons.php';
require_once __DIR__.'/public_lesson_edits.php';

function lesson_play_index($value, int $limit): ?int
{
    if (!is_int($value) && !(is_string($value) && ctype_digit($value))) return null;
    $index = (int)$value;
    return $index >= 0 && $index < $limit ? $index : null;
}

function lesson_play_strings($items): array
{
    if (!is_array($items) || !$items) return [];
    foreach ($items as $item) {
        if (!is_string($item) || trim($item) === '') return [];
    }
    return array_values($items);
}

function lesson_play_question(array $raw, string $asset): ?array
{
    $type = $raw['type'] ?? 'single';
    $prompt = $raw['q'] ?? '';
    if (!is_string($prompt) || trim($prompt) === '') return null;
    $q = [
        'type'=>$type, 'prompt'=>$prompt,
        'explain'=>is_string($raw['explain'] ?? null) ? $raw['explain'] : '',
        'source'=>is_string($raw['source'] ?? null) ? $raw['source'] : '',
    ];
    $answer = $raw['answer'] ?? $raw['correct'] ?? null;
    if (in_array($type, ['single', 'multiple', 'image'], true)) {
        $q['options'] = lesson_play_strings($raw['options'] ?? null);
        if (count($q['options']) < 2) return null;
        if ($type === 'multiple') {
            if (!is_array($answer) || !$answer) return null;
            $q['answer'] = array_map(fn($v) => lesson_play_index($v, count($q['options'])), array_values($answer));
            if (in_array(null, $q['answer'], true)) return null;
            $q['answer'] = array_values(array_unique($q['answer']));
        } else {
            $q['answer'] = lesson_play_index($answer, count($q['options']));
            if ($q['answer'] === null) return null;
        }
        if ($type === 'image') {
            $file = $raw['image'] ?? '';
            if (!is_string($file) || !preg_match('~^assets/[a-zA-Z0-9_/.-]+\.(?:jpe?g|png|webp|gif|svg)$~iD', $file)
                || in_array('..', explode('/', $file), true)) return null;
            $q['image'] = $asset.$file;
            $q['alt'] = 'Ảnh tư liệu dùng để trả lời câu hỏi';
        }
        return $q;
    }
    if (!in_array($type, ['tf', 'match', 'order'], true)) return null;
    $q['items'] = lesson_play_strings($raw['items'] ?? null);
    if (!$q['items'] || !is_array($answer) || count($answer) !== count($q['items'])) return null;
    $q['options'] = match ($type) {
        'tf' => ['Đúng', 'Sai'],
        'match' => lesson_play_strings($raw['choices'] ?? null),
        'order' => $q['items'],
    };
    if (!$q['options']) return null;
    $q['answer'] = [];
    foreach ($answer as $index) {
        $value = $type === 'tf' ? match ($index) {
            'true', true => 0,
            'false', false => 1,
            default => null,
        } : lesson_play_index($index, count($q['options']));
        if ($value === null) return null;
        $q['answer'][] = $value;
    }
    return $q;
}

function lesson_play_review_questions(array $sections, string $baseUrl, array $practice = []): array
{
    $candidates = [];
    $seen = [];
    foreach ($sections as $section) {
        $sectionId = $section['id'] ?? '';
        if ($sectionId === '' || in_array($sectionId, [
            'muctieu', 'muc-tieu', 'khoidong', 'khoi-dong', 'mo-dau',
            'luyentap', 'luyen-tap', 'thuc-hanh', 'vandung', 'van-dung',
            'dulieu', 'du-lieu', 'nguon', 'tai-lieu', 'media',
        ], true)) continue;
        foreach ($section['blocks'] ?? [] as $block) {
            $source = $block['source'] ?? '';
            if (!in_array($block['type'] ?? '', ['p', 'P'], true) || !is_string($source) || trim($source) === '') continue;
            $text = preg_replace('/\s+/u', ' ', trim($block['text'] ?? ''));
            $sentences = preg_split('/(?<=[.!?]) +(?=\p{Lu})/u', $text ?? '') ?: [];
            foreach ($sentences as $sentence) {
                if (!preg_match('/^\p{Lu}[^!?]+\.$/uD', $sentence)
                    || preg_match('/[\[\]<>]|^(?:Lưu ý|Cần|Không|Hãy|Tránh|Đọc|Quan sát)\b/u', $sentence)) continue;
                $words = explode(' ', $sentence);
                if (count($words) < 7 || count($words) > 38) continue;
                $definition = '/\b(?:gồm|là|có|diễn ra|dùng để|gắn với|được gọi là|thuộc|làm bằng|nằm ở|nằm trên|bắt nguồn từ|nhằm|như) ([^,:;().“”]{6,68})(?=[,.;])/u';
                $placeOrName = '/ (?=\p{Lu})(\p{Lu}[\p{L}\p{M}]+(?: \p{Lu}[\p{L}\p{M}]+){1,4})(?=[ .,;])/u';
                $end = '/(?:^| )([\p{L}\p{N}]+(?: [\p{L}\p{N}]+){2,4})\.$/u';
                if (!preg_match($definition, $sentence, $match, PREG_OFFSET_CAPTURE)
                    && !preg_match($placeOrName, $sentence, $match, PREG_OFFSET_CAPTURE)
                    && !preg_match($end, $sentence, $match, PREG_OFFSET_CAPTURE)) continue;
                [$phrase, $offset] = $match[1];
                $phraseWords = count(explode(' ', $phrase));
                if ($phraseWords < 2 || $phraseWords > 9 || $offset < 12
                    || !preg_match('/^\p{L}.*[\p{L}\p{N}]$/uD', $phrase)
                    || preg_match('/^(?:không|thể|thêm|nhiều|ít|những|các|một số|một vài)\b/u', $phrase)) continue;
                $normalized = mb_strtolower($phrase, 'UTF-8');
                if (isset($seen[$normalized])) continue;
                $seen[$normalized] = true;
                $candidates[] = [
                    'phrase'=>$phrase, 'sentence'=>$sentence, 'before'=>substr($sentence, 0, $offset),
                    'after'=>substr($sentence, $offset + strlen($phrase)), 'source'=>$source,
                    'section'=>$sectionId, 'size'=>$phraseWords,
                ];
                if (count($candidates) === 48) break 3;
            }
        }
    }
    $questions = [];
    $usedStems = [];
    $practiceOptions = [];
    foreach ($practice as $question) {
        if (!is_array($question) || ($question['type'] ?? '') !== 'single') continue;
        foreach ($question['options'] as $option) {
            if (preg_match('/^\p{L}[\p{L}\p{N}]{1,25}(?: [\p{L}\p{N}]{1,25}){1,8}$/uD', $option)) $practiceOptions[] = $option;
        }
    }
    foreach ($candidates as $candidate) {
        $stem = $candidate['before'];
        if (isset($usedStems[$stem])) continue;
        $options = [$candidate['phrase']];
        $alternatives = $candidates;
        usort($alternatives, fn($a, $b) => abs($a['size'] - $candidate['size']) <=> abs($b['size'] - $candidate['size']));
        foreach ($alternatives as $other) {
            if ($other['before'] === $stem || mb_stripos($candidate['sentence'], $other['phrase'], 0, 'UTF-8') !== false
                || mb_stripos($other['phrase'], $candidate['phrase'], 0, 'UTF-8') !== false) continue;
            $options[] = $other['phrase'];
            if (count($options) === 4) break;
        }
        if (count($options) < 3) {
            foreach ($practiceOptions as $option) {
                if (mb_stripos($candidate['sentence'], $option, 0, 'UTF-8') !== false
                    || mb_stripos($option, $candidate['phrase'], 0, 'UTF-8') !== false
                    || in_array(mb_strtolower($option, 'UTF-8'), array_map('mb_strtolower', $options), true)) continue;
                $options[] = $option;
                if (count($options) === 3) break;
            }
        }
        if (count($options) < 2) continue;
        $answer = count($questions) % count($options);
        $options[0] = $options[$answer];
        $options[$answer] = $candidate['phrase'];
        $questions[] = [
            'type'=>'single', 'prompt'=>'Theo đúng đoạn học liệu, cụm từ nào điền vào chỗ trống? “'.$stem.'[…]'.$candidate['after'].'”',
            'options'=>$options, 'answer'=>$answer, 'explain'=>$candidate['sentence'],
            'source'=>$candidate['source'], 'reviewUrl'=>$baseUrl.'#'.rawurlencode($candidate['section']),
        ];
        $usedStems[$stem] = true;
        if (count($questions) === 8) break;
    }
    return $questions;
}

function lesson_play_lessons(int $grade): array
{
    $extra = json_decode(file_get_contents(__DIR__.'/lesson-play-extra.json'), true, 512, JSON_THROW_ON_ERROR);
    $result = [];
    foreach (digital_lessons() as $entry) {
        if ((int)$entry['grade'] !== $grade || !$entry['enabled'] || !digital_lesson_structure_valid($entry)) continue;
        $key = $entry['key'];
        $lesson = gddp_lesson_source($key)['lesson'] ?? [];
        if (!$lesson) continue;
        $practice = $lesson['practice'] ?? [];
        if (!$practice && ($entry['renderer'] ?? '') !== 'structured') {
            $bank = dirname(__DIR__).$entry['asset_path'].'practice-bank.json';
            if (!is_file($bank)) $bank = dirname(__DIR__).'/public'.$entry['asset_path'].'practice-bank.json';
            $practice = is_file($bank) ? json_decode((string)file_get_contents($bank), true) ?? [] : [];
        }
        $questions = [];
        foreach ($practice as $raw) {
            if (is_array($raw) && ($question = lesson_play_question($raw, $entry['asset_path']))) $questions[] = $question;
        }
        $baseUrl = '/bai-hoc.php?lesson='.rawurlencode($key);
        if (isset($extra[$key])) {
            $blocks = [];
            foreach ($lesson['sections'] as $section) {
                foreach ($section['blocks'] as $block) {
                    if (isset($block['id'])) $blocks[$block['id']] = [$section['id'], $block['source'] ?? ''];
                }
            }
            foreach ($extra[$key] as $raw) {
                $source = $blocks[$raw['anchor']] ?? null;
                if (!$source) continue;
                [$sectionId, $raw['source']] = $source;
                $question = lesson_play_question($raw, $entry['asset_path']);
                if ($question) {
                    $question['reviewUrl'] = $baseUrl.'#'.rawurlencode($sectionId);
                    $questions[] = $question;
                }
            }
        }
        $questions = array_merge($questions, lesson_play_review_questions($lesson['sections'] ?? [], $baseUrl, $questions));
        if (!$questions) continue;
        $result[] = [
            'key'=>$key, 'title'=>$entry['title'],
            'url'=>$baseUrl.(($entry['renderer'] ?? '') === 'structured' ? '#luyen-tap' : '#luyentap'),
            'questions'=>$questions,
        ];
    }
    usort($result, fn($a, $b) => strnatcasecmp($a['title'], $b['title']));
    return $result;
}

function lesson_play_grade($value): int
{
    return is_string($value) && preg_match('/^(?:[1-9]|1[0-2])$/D', $value) ? (int)$value : 1;
}

function lesson_play_games(): array
{
    return [
        'doors'=>[
            'title'=>'Giải mã lâu đài thần bí', 'alias'=>'Ô cửa bí mật',
            'description'=>'Thu thập chìa khóa vàng qua năm căn phòng phép thuật.',
            'place'=>'Phố cổ Đồng Văn · Hà Giang cũ', 'action'=>'Khám phá lâu đài',
            'stages'=>['Cổng phép thuật', 'Phòng ánh sáng', 'Tháp bản đồ', 'Phòng tinh thể', 'Điện vương miện'],
            'icons'=>['🗝️', '✨', '🗺️', '🔮', '👑'], 'prize'=>'Vương miện tri thức', 'reward'=>'🗝️',
        ],
        'race'=>[
            'title'=>'Đường đua siêu trí tuệ', 'alias'=>'Đường đua tri thức',
            'description'=>'Đưa xe qua bốn chặng đèo và tranh cúp vàng.',
            'place'=>'Mã Pì Lèng – sông Nho Quế · Hà Giang cũ', 'action'=>'Vào đường đua',
            'stages'=>['Vạch xuất phát', 'Khúc cua Nho Quế', 'Dốc Mã Pì Lèng', 'Cờ ca rô'],
            'icons'=>['🚦', '🏞️', '⛰️', '🏁'], 'prize'=>'Cúp Đường đua siêu trí tuệ', 'reward'=>'🏁',
        ],
        'treasure'=>[
            'title'=>'Truy tìm kho báu', 'alias'=>'Săn kho báu',
            'description'=>'Vượt mê cung trên đảo, mở rương và gom kim cương.',
            'place'=>'Na Hang – Lâm Bình · Tuyên Quang cũ', 'action'=>'Lên đường thám hiểm',
            'stages'=>['Bãi biển bí ẩn', 'Rừng thần kỳ', 'Cây cầu thử thách', 'Hang động kim cương', 'Kho báu tri thức'],
            'icons'=>['🏝️', '🌳', '🌉', '💎', '🧰'], 'prize'=>'Nhà thám hiểm tri thức', 'reward'=>'💎',
        ],
        'peak'=>[
            'title'=>'Chinh phục đỉnh Chiêu Lầu Thi', 'alias'=>'Thử thách leo núi',
            'description'=>'Tích lũy sao, vượt bốn chặng để chạm tới đỉnh núi.',
            'place'=>'Chiêu Lầu Thi · Hà Giang cũ', 'action'=>'Bắt đầu leo núi',
            'stages'=>['Khởi động', 'Vượt chướng ngại vật', 'Tăng tốc', 'Về đích'],
            'icons'=>['🥾', '🧗', '⚡', '🏔️'], 'prize'=>'Chinh phục kiến thức – Tự tin về đích cuối kì I', 'reward'=>'⭐',
        ],
    ];
}
