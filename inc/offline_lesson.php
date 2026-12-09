<?php

function offline_text($value): string {
    return is_string($value) ? htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
}

function offline_url(string $url): string {
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) return 'https://giaoducdiaphuong.com'.$url;
    $parts = parse_url($url);
    return is_array($parts) && !empty($parts['host']) && in_array(strtolower($parts['scheme'] ?? ''), ['https', 'http'], true) ? $url : '';
}

function offline_link(string $url, string $label): string {
    $href = offline_url($url);
    return $href === '' ? offline_text($label) : '<a href="'.offline_text($href).'" rel="noopener noreferrer">'.offline_text($label).'</a>';
}

function offline_list(array $values, string $tag = 'ul'): string {
    return $values ? '<'.$tag.'>'.implode('', array_map(fn($value) => '<li>'.offline_text($value).'</li>', $values)).'</'.$tag.'>' : '';
}

function offline_source($source): string {
    return is_string($source) && trim($source) !== '' ? '<small class="off-source">Nguồn: '.offline_text($source).'</small>' : '';
}

function offline_media(string $url, string $caption, string $asset, int &$remaining): string {
    if ($url === '') return '';
    $path = str_starts_with($url, '/') || preg_match('~^https?://~i', $url) ? $url : $asset.$url;
    $mimes = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif','svg'=>'image/svg+xml',
        'mp3'=>'audio/mpeg','ogg'=>'audio/ogg','wav'=>'audio/wav','mp4'=>'video/mp4','webm'=>'video/webm'];
    $mapped = parse_url($path, PHP_URL_PATH);
    if (is_string($mapped) && str_starts_with($path, '/') && preg_match('~^/(assets|hoclieu)/[A-Za-z0-9_./-]+$~D', $mapped)
        && !in_array('..', explode('/', $mapped), true)) {
        $mime = $mimes[strtolower(pathinfo($mapped, PATHINFO_EXTENSION))] ?? null;
        foreach ([dirname(__DIR__).'/public', dirname(__DIR__)] as $root) {
            $file = $mime ? realpath($root.$mapped) : false;
            if (!$file || !str_starts_with($file, $root.'/') || !is_file($file) || !is_readable($file)) continue;
            $size = filesize($file);
            if (!$size || $size > min(3145728, $remaining)) break;
            $bytes = file_get_contents($file);
            if ($bytes === false) break;
            $remaining -= $size;
            $data = 'data:'.$mime.';base64,'.base64_encode($bytes);
            $tag = explode('/', $mime)[0];
            $element = $tag === 'image' ? '<img src="'.$data.'" alt="'.offline_text($caption).'">'
                : '<'.$tag.' src="'.$data.'" controls preload="none"></'.$tag.'>';
            return '<figure>'.$element.($caption !== '' ? '<figcaption>'.offline_text($caption).'</figcaption>' : '').'</figure>';
        }
    }
    return '<p class="off-source">'.offline_link($path, ($caption !== '' ? $caption.' · ' : '').'Mở tư liệu khi có mạng').'</p>';
}

function offline_table(array $headers, array $rows): string {
    $html = '<div class="off-table"><table><thead><tr>';
    foreach ($headers as $cell) $html .= '<th scope="col">'.offline_text((string)$cell).'</th>';
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($row as $cell) $html .= '<td>'.offline_text((string)$cell).'</td>';
        $html .= '</tr>';
    }
    return $html.'</tbody></table></div>';
}

function offline_practice(array $questions, string $asset, int &$remaining): string {
    static $group = 0;
    $group++;
    $html = '';
    foreach ($questions as $i=>$q) {
        if (!is_array($q)) continue;
        $type = $q['type'] ?? 'single';
        $items = $q['items'] ?? [];
        $options = $q['options'] ?? [];
        $answer = $q['answer'] ?? $q['correct'] ?? null;
        $key = [];
        if (in_array($type, ['match','tf','order'], true)) {
            foreach ((array)$answer as $j=>$value) {
                if ($type === 'order') $key[] = $items[(int)$value] ?? '';
                elseif ($type === 'tf') $key[] = ($items[$j] ?? '').' — '.(in_array($value, [true,'true',1,'1'], true) ? 'Đúng' : 'Sai');
                else $key[] = ($items[$j] ?? '').' — '.($q['choices'][(int)$value] ?? '');
            }
        } else {
            foreach ((array)$answer as $value) if (isset($options[(int)$value])) $key[] = $options[(int)$value];
        }
        $text = offline_text($q['q'] ?? '');
        if ($text === '') continue;
        $html .= '<fieldset><legend>'.($i+1).'. '.$text.'</legend>';
        if (!empty($q['image'])) $html .= offline_media($q['image'], $q['alt'] ?? '', $asset, $remaining);
        if ($options) {
            foreach ($options as $option) {
                $input = $type === 'multiple' ? 'checkbox' : 'radio';
                $html .= '<label class="off-option"><input type="'.$input.'" name="question-'.$group.'-'.(int)$i.'"> '.offline_text($option).'</label>';
            }
        } else {
            $html .= offline_list($items, 'ol').offline_list($q['choices'] ?? [], 'ol');
            $html .= '<textarea rows="2" aria-label="Câu trả lời"></textarea>';
        }
        $html .= '<details><summary>Xem đáp án và giải thích</summary>'.offline_list($key)
            .'<p>'.offline_text($q['explain'] ?? '').'</p>'.offline_source($q['source'] ?? '').'</details></fieldset>';
    }
    return $html;
}

function offline_block(array $b, string $asset, int &$remaining): string {
    $type = $b['type'] ?? '';
    $text = offline_text($b['text'] ?? '');
    $body = '';
    switch ($type) {
        case 'IMG': case 'image': case 'audio': case 'video':
            $body = offline_media($b['file'] ?? $b['url'] ?? $b['text'] ?? '', $b['caption'] ?? '', $asset, $remaining);
            break;
        case 'gallery': case 'media_row':
            foreach ($b['items'] ?? [] as $item) {
                if (!is_array($item)) continue;
                $body .= offline_media($item['path'] ?? $item['url'] ?? '', $item['caption'] ?? '', $asset, $remaining)
                    .offline_source($item['source'] ?? '');
            }
            if (!empty($b['caption'])) $body .= '<p>'.offline_text($b['caption']).'</p>';
            break;
        case 'H2': case 'H3': case 'title': case 'heading':
            $body = '<h3>'.$text.'</h3>';
            break;
        case 'Q': case 'question': case 'discussion':
            $body = '<p><strong>'.$text.'</strong></p><textarea rows="2" aria-label="Câu trả lời"></textarea>';
            break;
        case 'TABLE':
            $headers = ($b['text'] ?? '') === 'importance' ? ['Biện pháp ứng phó','Sự cấp bách','Tầm quan trọng']
                : ['STT','Nhiệm vụ','Thời gian thực hiện','Thành viên thực hiện'];
            $body = offline_table($headers, array_fill(0, 3, array_fill(0, count($headers), '')));
            break;
        case 'table':
            $lines = preg_split('/\R/u', (string)($b['text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $rows = array_map(fn($row) => array_map('trim', explode('|', $row)), $lines);
            $headers = $b['head'] ?? (array_shift($rows) ?? []);
            $body = offline_table($headers, $b['rows'] ?? $rows);
            break;
        case 'list':
            $body = offline_list(preg_split('/\R/u', (string)($b['text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: []);
            break;
        case 'place_cards':
            foreach ($b['items'] ?? [] as $place) {
                $body .= '<p><strong>'.offline_text($place['name'] ?? '').'</strong> · '.offline_text($place['locality'] ?? '').'</p>';
                $body .= '<p>'.offline_link($place['source_url'] ?? '', $place['source_name'] ?? 'Nguồn').'</p>';
            }
            break;
        case 'quote':
            $body = '<blockquote>'.$text.'</blockquote>';
            break;
        case 'quiz':
            $body = offline_practice($b['questions'] ?? [], $asset, $remaining);
            break;
        case 'divider':
            $body = '<hr>';
            break;
        case 'html':
            $value = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', (string)($b['html'] ?? '')) ?? '';
            $value = preg_replace('~</(?:p|div|li|tr|h[1-6])>|<br\s*/?>~i', "\n", $value) ?? '';
            $body = '<p>'.nl2br(offline_text(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'))).'</p>';
            break;
        default:
            if ($text !== '') $body = '<p>'.nl2br($text).'</p>';
    }
    $sourceUrl = $b['source_url'] ?? (in_array($type, ['UPDATE','updated_evidence'], true) ? ($b['url'] ?? '') : '');
    if ($sourceUrl !== '') $body .= '<p>'.offline_link($sourceUrl, $b['source_name'] ?? 'Mở nguồn đối chiếu').'</p>';
    return $body.offline_source($b['source'] ?? $b['attribution'] ?? '');
}

function offline_section(string $id, string $heading, string $body): string {
    return '<section id="'.offline_text($id).'"><h2>'.offline_text($heading).'</h2>'.$body.'</section>';
}

function offline_document(string $title, string $body, string $label, string $stylesheet = ''): string {
    $safeTitle = offline_text($title);
    return '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        .'<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src data:; media-src data:; base-uri \'none\'; form-action \'none\'">'
        .'<title>'.$safeTitle.'</title><style>'
        .'*{box-sizing:border-box}body{margin:0;background:#edf5f2;color:#193c37;font:17px/1.65 system-ui,sans-serif}'
        .'main{max-width:920px;margin:auto;padding:clamp(14px,4vw,42px)}header,section{padding:clamp(16px,4vw,30px);background:white;border:1px solid #d5e4de;border-radius:18px;margin-bottom:14px}'
        .'header{background:#16564b;color:white}h1,h2,h3{line-height:1.25;overflow-wrap:anywhere}h1,h2{margin-top:0}a{color:#126455;overflow-wrap:anywhere}'
        .'img,audio,video{max-width:100%}figure{margin:14px 0}figcaption,.off-source{color:#506762;font-size:.87rem;display:block}summary{cursor:pointer;font-weight:700}'
        .'fieldset{border:1px solid #d5e4de;border-radius:12px;margin:18px 0;min-width:0}textarea{font:inherit;width:100%;padding:8px;border:1px solid #92aaa4;border-radius:8px}'
        .'.off-option{display:block;padding:5px 0}.off-table{overflow:auto}table{width:100%;border-collapse:collapse}th,td{padding:8px;border:1px solid #d5e4de}'
        .'@media print{body{background:white}header{background:white;color:#193c37}main{padding:0}section{break-inside:auto}}'
        .$stylesheet.'</style></head><body><main><header><small>'.offline_text($label).'</small><h1>'.$safeTitle.'</h1></header>'.$body.'</main></body></html>';
}

function offline_send(string $filename, string $document): void {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    echo $document;
}

function offline_existing_lesson(array $lesson, string $asset): string {
    $remaining = 12 * 1024 * 1024;
    $body = '';
    if (!empty($lesson['subtitle'])) $body .= '<p>'.offline_text($lesson['subtitle']).'</p>';
    if (!empty($lesson['hero']['path'])) $body .= offline_media($lesson['hero']['path'], $lesson['hero']['caption'] ?? '', $asset, $remaining);
    $practice = offline_practice($lesson['practice'] ?? $lesson['quiz'] ?? [], $asset, $remaining);
    foreach ($lesson['sections'] as $section) {
        if ($practice !== '' && in_array($section['id'], ['van-dung','vandung'], true)) {
            $body .= offline_section('luyen-tap-tu-kiem-tra', 'Tự kiểm tra', $practice);
            $practice = '';
        }
        $blocks = '';
        foreach ($section['blocks'] as $block) $blocks .= offline_block($block, $asset, $remaining);
        $body .= offline_section($section['id'], $section['title'], $blocks);
    }
    if ($practice !== '') $body .= offline_section('luyen-tap-tu-kiem-tra', 'Tự kiểm tra', $practice);
    if (!empty($lesson['assignment'])) {
        $a = $lesson['assignment'];
        $body .= offline_section('bai-nop', 'Bài làm cá nhân', '<h3>'.offline_text($a['title'] ?? '').'</h3><p>'.offline_text($a['prompt'] ?? '').'</p>'
            .offline_source($a['source'] ?? '').'<textarea rows="5" aria-label="Bài làm"></textarea><p>Ghi bài làm tại đây hoặc trong vở. Mở bài trực tuyến khi cần nộp.</p>');
    }
    $sources = '';
    foreach ($lesson['sources'] ?? [] as $source) {
        $sources .= '<p>'.offline_text($source['title'] ?? '').' · Trang '.offline_text($source['pages'] ?? '').'</p>';
    }
    if ($sources !== '') $body .= offline_section('nguon-tham-khao', 'Nguồn và đối chiếu', $sources);
    return offline_document($lesson['title'], $body, 'Học liệu số · Lớp '.(int)$lesson['grade']);
}
