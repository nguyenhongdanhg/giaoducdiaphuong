<?php
require_once __DIR__.'/offline_lesson.php';

function generated_text($value, int $limit): string {
    return is_string($value) ? trim(mb_substr($value, 0, $limit, 'UTF-8')) : '';
}

function generated_parse(array $response): array {
    $parts = [];
    $sources = [];
    $searched = false;
    $addSource = static function (array $source) use (&$sources): void {
        $url = generated_text($source['url'] ?? '', 1800);
        if (!preg_match('~^https?://~i', $url) || !offline_url($url)) return;
        $label = generated_text($source['title'] ?? '', 200);
        if ($label !== '' || !isset($sources[$url])) $sources[$url] = $label ?: parse_url($url, PHP_URL_HOST);
    };
    foreach ($response['output'] ?? [] as $item) {
        if (($item['type'] ?? '') === 'web_search_call' && ($item['status'] ?? '') === 'completed') {
            $searched = true;
            foreach ($item['action']['sources'] ?? [] as $source) $addSource($source);
        }
        foreach ($item['content'] ?? [] as $content) {
            if (($content['type'] ?? '') !== 'output_text') continue;
            $parts[] = $content['text'];
            foreach ($content['annotations'] ?? [] as $annotation) {
                if (($annotation['type'] ?? '') === 'url_citation') $addSource($annotation);
            }
        }
    }
    if (!$searched || !$sources) throw new RuntimeException('Chưa tìm được nguồn web phù hợp để biên soạn. Hãy diễn đạt chủ đề cụ thể hơn.');
    $raw = trim(implode("\n", $parts));
    $raw = preg_replace('/^\x60{3}(?:json)?\s*|\s*\x60{3}$/i', '', $raw) ?? '';
    $json = json_decode($raw, true);
    if (!is_array($json)) throw new RuntimeException('Nội dung trả về chưa đúng cấu trúc. Hãy thử tạo lại.');
    $lesson = [
        'title' => generated_text($json['title'] ?? '', 180),
        'opening' => generated_text($json['opening'] ?? '', 1400),
        'application' => generated_text($json['application'] ?? '', 1400),
        'objectives' => [], 'knowledge' => [], 'practice' => [], 'sources' => array_slice($sources, 0, 12, true),
    ];
    foreach (array_slice((array)($json['objectives'] ?? []), 0, 5) as $objective) {
        if ($text = generated_text($objective, 350)) $lesson['objectives'][] = $text;
    }
    foreach (array_slice((array)($json['knowledge'] ?? []), 0, 6) as $item) {
        if (!is_array($item)) continue;
        $heading = generated_text($item['heading'] ?? '', 170);
        $text = generated_text($item['text'] ?? '', 2300);
        if ($heading !== '' && $text !== '') $lesson['knowledge'][] = ['heading' => $heading, 'text' => $text];
    }
    foreach (array_slice((array)($json['practice'] ?? []), 0, 6) as $item) {
        if (!is_array($item)) continue;
        $question = generated_text($item['q'] ?? '', 500);
        $options = array_map(fn($x) => generated_text($x, 300), array_slice((array)($item['options'] ?? []), 0, 4));
        $answer = $item['correct'] ?? null;
        if ($question !== '' && count($options) >= 2 && !in_array('', $options, true)
            && is_int($answer) && isset($options[$answer])) {
            $lesson['practice'][] = ['q' => $question, 'options' => $options, 'correct' => $answer,
                'explain' => generated_text($item['explain'] ?? '', 700)];
        }
    }
    foreach (['title','opening','application','objectives','knowledge','practice'] as $field) {
        if (!$lesson[$field]) throw new RuntimeException('Nguồn hoặc nội dung chưa đủ để tạo bài hoàn chỉnh. Hãy thử một chủ đề cụ thể hơn.');
    }
    return $lesson;
}

function generated_body(array $lesson): string {
    $body = offline_section('muc-tieu', 'Mục tiêu', offline_list($lesson['objectives']));
    $body .= offline_section('mo-dau', 'Mở đầu', '<p>'.nl2br(offline_text($lesson['opening'])).'</p>');
    $knowledge = '';
    foreach ($lesson['knowledge'] as $item) {
        $knowledge .= '<h3>'.offline_text($item['heading']).'</h3><p>'.nl2br(offline_text($item['text'])).'</p>';
    }
    $remaining = 0;
    $body .= offline_section('kien-thuc', 'Khám phá kiến thức', $knowledge);
    $body .= offline_section('luyen-tap', 'Luyện tập', offline_practice($lesson['practice'], '', $remaining));
    $body .= offline_section('van-dung', 'Vận dụng', '<p>'.nl2br(offline_text($lesson['application'])).'</p><textarea rows="4" aria-label="Bài làm"></textarea>');
    $sources = '';
    foreach ($lesson['sources'] as $url=>$label) $sources .= '<li>'.offline_link($url, $label).'</li>';
    return $body.offline_section('nguon', 'Nguồn web tham khảo', '<ul>'.$sources.'</ul>');
}
