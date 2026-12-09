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
