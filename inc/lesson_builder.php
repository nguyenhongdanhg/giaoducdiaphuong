<?php
require_once __DIR__.'/offline_lesson.php';
require_once __DIR__.'/lesson_icons.php';
require_once __DIR__.'/lesson_builder_sources.php';

function generated_text($value, int $limit): string {
    return is_string($value) ? trim(mb_substr($value, 0, $limit, 'UTF-8')) : '';
}

function generated_grade_label(int $grade): string {
    return $grade === 0 ? 'Tất cả các lớp' : 'Lớp '.$grade;
}

function generated_parse(array $response, array $local = [], bool $requireWeb = true): array {
    $parts = [];
    $webSources = [];
    $searched = false;
    $addSource = static function (array $source) use (&$webSources): void {
        $url = generated_text($source['url'] ?? '', 1800);
        if (!preg_match('~^https?://~i', $url) || !offline_url($url)) return;
        $label = generated_text($source['title'] ?? '', 200);
        if ($label !== '' || !isset($webSources[$url])) $webSources[$url] = $label ?: parse_url($url, PHP_URL_HOST);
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
    if ($requireWeb && (!$searched || !$webSources)) throw new RuntimeException('Chưa tìm được nguồn ngoài phù hợp. Hãy nhập chủ đề cụ thể hơn.');
    $raw = trim(implode("\n", $parts));
    $raw = preg_replace('/^\x60{3}(?:json)?\s*|\s*\x60{3}$/i', '', $raw) ?? '';
    $json = json_decode($raw, true);
    if (!is_array($json)) throw new RuntimeException('Nội dung trả về chưa đúng cấu trúc. Hãy thử tạo lại.');
    if (!$requireWeb && (($json['needs_web'] ?? false) === true || !$json)) return [];
    $lesson = [
        'title'=>generated_text($json['title'] ?? '', 180),
        'opening'=>generated_text($json['opening'] ?? '', 1400),
        'activity'=>generated_text($json['activity'] ?? '', 1400),
        'application'=>generated_text($json['application'] ?? '', 1400),
        'assignment'=>generated_text($json['assignment'] ?? '', 1400),
        'objectives'=>[], 'knowledge'=>[], 'practice'=>[], 'sources'=>[], 'images'=>[],
    ];
    foreach (array_slice((array)($json['objectives'] ?? []), 0, 5) as $objective) {
        if ($text = generated_text($objective, 350)) $lesson['objectives'][] = $text;
    }
    $usedLocal = [];
    foreach (array_slice((array)($json['knowledge'] ?? []), 0, 6) as $item) {
        if (!is_array($item)) continue;
        $heading = generated_text($item['heading'] ?? '', 170);
        $text = generated_text($item['text'] ?? '', 2300);
        if ($heading === '' || $text === '') continue;
        $refs = [];
        foreach (array_slice((array)($item['source_refs'] ?? []), 0, 6) as $ref) {
            if (!is_string($ref)) continue;
            if (isset($local[$ref])) {
                $url = $local[$ref]['url'];
                $refs[$url] = $local[$ref]['title'];
                $usedLocal[$ref] = true;
            } elseif ($requireWeb && isset($webSources[$ref])) {
                $refs[$ref] = $webSources[$ref];
            }
        }
        if (!$refs) {
            if (!$requireWeb) return [];
            throw new RuntimeException('Có mục kiến thức chưa gắn được nguồn đã tra cứu. Hãy thử tạo lại.');
        }
        $lesson['knowledge'][] = ['heading'=>$heading, 'text'=>$text, 'sources'=>$refs];
        $lesson['sources'] += $refs;
    }
    foreach (array_slice((array)($json['practice'] ?? []), 0, 6) as $item) {
        if (!is_array($item)) continue;
        $question = generated_text($item['q'] ?? '', 500);
        $options = array_map(fn($x) => generated_text($x, 300), array_values(array_slice((array)($item['options'] ?? []), 0, 4)));
        $answer = $item['correct'] ?? null;
        $explain = generated_text($item['explain'] ?? '', 700);
        if ($question !== '' && $explain !== '' && count($options) >= 2 && !in_array('', $options, true)
            && is_int($answer) && isset($options[$answer])) {
            $lesson['practice'][] = ['q'=>$question, 'options'=>$options, 'correct'=>$answer, 'explain'=>$explain];
        }
    }
    $complete = $lesson['title'] && $lesson['opening'] && $lesson['activity'] && $lesson['application'] && $lesson['assignment']
        && count($lesson['objectives']) >= 2 && count($lesson['knowledge']) >= 2 && count($lesson['practice']) >= 3;
    if (!$complete) {
        if (!$requireWeb) return [];
        throw new RuntimeException('Nguồn hoặc nội dung chưa đủ để tạo bài hoàn chỉnh. Hãy thử một chủ đề cụ thể hơn.');
    }
    $localImages = [];
    foreach (array_keys($usedLocal) as $ref) {
        foreach ($local[$ref]['images'] ?? [] as $index=>$image) {
            $localImages[$ref.'-I'.($index+1)] = $image + ['source_url'=>$local[$ref]['url'], 'source_title'=>$local[$ref]['title']];
        }
    }
    foreach (array_slice((array)($json['image_refs'] ?? []), 0, 4) as $ref) {
        if (!is_string($ref)) continue;
        if (isset($localImages[$ref])) {
            $image = $localImages[$ref];
            $lesson['images'][$image['url']] = $image;
        } elseif ($requireWeb && isset($webSources[$ref])) {
            $url = parse_url($ref);
            if (($url['host'] ?? '') !== 'commons.wikimedia.org' || !str_starts_with($url['path'] ?? '', '/wiki/File:')) continue;
            $name = rawurldecode(substr($url['path'], strlen('/wiki/File:')));
            if (!preg_match('~^[^/\\\\<>]{1,200}\.(?:jpe?g|png|webp|gif)$~iuD', $name)) continue;
            $imageUrl = 'https://commons.wikimedia.org/wiki/Special:FilePath/'.rawurlencode($name).'?width=800';
            $lesson['images'][$imageUrl] = ['url'=>$imageUrl, 'caption'=>str_replace('_', ' ', pathinfo($name, PATHINFO_FILENAME)),
                'credit'=>'Wikimedia Commons · Xem tác giả và giấy phép', 'source_url'=>$ref];
            $lesson['sources'][$ref] = $webSources[$ref];
        }
    }
    if (!$lesson['images']) {
        foreach (array_keys($usedLocal) as $ref) {
            $image = $localImages[$ref.'-I1'] ?? null;
            if ($image) $lesson['images'][$image['url']] = $image;
        }
    }
    $lesson['images'] = array_values(array_slice($lesson['images'], 0, 4));
    return $lesson;
}

function generated_source_label(string $url): string {
    return str_starts_with($url, '/') ? 'Nguồn website · Học liệu hợp nhất' : 'Nguồn ngoài · '.(parse_url($url, PHP_URL_HOST) ?: 'Web');
}

function generated_note(array $sources): string {
    if (!$sources) return '';
    $entries = [];
    foreach ($sources as $url=>$title) $entries[] = offline_link($url, generated_source_label($url).' — '.$title);
    return '<small class="sl-source off-source generated-source">'.implode(' · ', $entries).'</small>';
}

function generated_images(array $lesson, bool $offline): string {
    $body = '';
    $remaining = 12 * 1024 * 1024;
    foreach ($lesson['images'] ?? [] as $image) {
        $url = $image['url'];
        $caption = $image['caption'];
        if ($offline) {
            $media = str_starts_with($url, '/') ? offline_media($url, $caption, '', $remaining) : '<p>'.offline_link($image['source_url'], $caption.' · Mở ảnh khi có mạng').'</p>';
        } else {
            $media = '<figure><img src="'.offline_text($url).'" alt="'.offline_text($caption).'" loading="lazy" referrerpolicy="no-referrer"><figcaption>'.offline_text($caption).'</figcaption></figure>';
        }
        $citation = isset($image['source_title']) ? $image['source_title'].' · '.$image['credit'] : $image['credit'];
        $body .= '<article class="generated-figure">'.$media.generated_note([$image['source_url']=>$citation]).'</article>';
    }
    if ($body !== '') return '<div class="generated-gallery">'.$body.'</div>';
    $headings = array_column($lesson['knowledge'], 'heading');
    return '<p class="sl-source off-source">Chưa có ảnh minh họa có nguồn phù hợp cho bài này.</p>'
        .'<figure class="generated-outline" aria-label="Sơ đồ tóm tắt chủ đề"><figcaption>Sơ đồ tóm tắt chủ đề</figcaption>'
        .'<strong>'.offline_text($lesson['title']).'</strong>'.offline_list($headings).'</figure>';
}

function generated_stages(array $lesson, bool $offline): array {
    $config = json_decode(file_get_contents(__DIR__.'/lessons/presentation.json'), true, 512, JSON_THROW_ON_ERROR);
    $grade = (int)($lesson['grade'] ?? 6);
    $profile = $grade >= 1 && $grade <= 2 ? 'early_primary' : ($grade >= 3 && $grade <= 5 ? 'primary' : 'secondary');
    $stages = $config['stages'];
    foreach ($config['profiles'][$profile]['stage_labels'] as $id=>$label) $stages[$id]['label'] = $label;
    $knowledge = '';
    foreach ($lesson['knowledge'] as $item) {
        $knowledge .= '<h3>'.offline_text($item['heading']).'</h3><p>'.nl2br(offline_text($item['text'])).'</p>'.generated_note($item['sources'] ?? []);
    }
    $sources = '';
    foreach ($lesson['sources'] as $url=>$label) {
        $sources .= '<li>'.offline_link($url, $label).'<small class="sl-source off-source">'.offline_text(generated_source_label($url)).'</small></li>';
    }
    $remaining = 0;
    $prompt = static fn($value, int $rows) => '<p>'.nl2br(offline_text($value)).'</p><textarea rows="'.$rows.'" aria-label="Phần trả lời"></textarea>';
    return [
        'muc-tieu'=>['label'=>'Mục tiêu','icon'=>'quiz','color'=>'teal','body'=>offline_list($lesson['objectives'])],
        'mo-dau'=>$stages['mo-dau']+['body'=>$prompt($lesson['opening'], 2)],
        'kien-thuc'=>$stages['kien-thuc']+['body'=>$knowledge],
        'thuc-hanh'=>$stages['thuc-hanh']+['body'=>$prompt($lesson['activity'] ?? 'Đọc lại nội dung và ghi những ý chính bằng lời của em.', 3)],
        'luyen-tap'=>$stages['luyen-tap']+['body'=>offline_practice($lesson['practice'], '', $remaining)],
        'van-dung'=>$stages['van-dung']+['body'=>$prompt($lesson['application'], 4)],
        'submissionPanel'=>$stages['submissionPanel']+['body'=>$prompt($lesson['assignment'] ?? 'Soạn một sản phẩm ngắn từ phần vận dụng và chia sẻ với giáo viên.', 5)
            .'<p class="sl-source off-source">Sao chép phần bài làm hoặc ghi ra vở để gửi cho giáo viên.</p>'],
        'media'=>['label'=>'Hình ảnh và học liệu','icon'=>'book','color'=>'teal','body'=>generated_images($lesson, $offline)],
        'nguon'=>$stages['nguon']+['body'=>'<ul>'.$sources.'</ul>'],
    ];
}

function generated_body(array $lesson, bool $offline = true): string {
    $stages = generated_stages($lesson, $offline);
    $menu = '';
    $body = '';
    foreach ($stages as $id=>$stage) {
        $icon = '<span class="sl-icon">'.sl_icon($stage['icon']).'</span>';
        $label = offline_text($stage['label']);
        $color = offline_text($stage['color']);
        $menu .= '<a class="'.$color.'" href="#'.$id.'">'.$icon.'<span>'.$label.'</span></a>';
        $body .= '<details open class="sl-section '.$color.'" id="'.$id.'"><summary>'.$icon.'<h2>'.$label.'</h2><span class="sl-chevron">⌄</span></summary><div class="sl-content">'
            .$stage['body'].'</div></details>';
    }
    return '<div class="sl-workspace generated-workspace"><aside class="sl-contents"><div class="sl-contents-inner"><p class="sl-eyebrow">HÀNH TRÌNH BÀI HỌC</p>'
        .'<nav class="sl-stages" aria-label="Tiến trình bài học">'.$menu.'</nav></div></aside><div class="sl-main generated-content">'.$body.'</div></div>';
}

function generated_styles(): string {
    return '.generated-workspace{display:grid;grid-template-columns:220px minmax(0,1fr);align-items:start;gap:16px}.generated-workspace .sl-contents{position:sticky;top:12px}.generated-workspace .sl-contents-inner,.generated-workspace .sl-section{background:#fff;border:1px solid #d5e4de;border-radius:14px;padding:12px;margin-top:0}.generated-workspace .sl-section{margin-bottom:12px}.generated-workspace .sl-stages{display:grid;gap:5px}.generated-workspace .sl-stages a,.generated-workspace summary{display:flex;align-items:center;gap:8px}.generated-workspace .sl-stages a{padding:5px 7px;border-radius:7px;background:#edf7f1;text-decoration:none}.generated-workspace .sl-icon{display:inline-grid;place-items:center;width:30px;height:30px;flex:none;border-radius:8px;color:#176553;background:#e3f2ea}.generated-workspace .sl-icon svg{width:18px;height:18px}.generated-workspace .sl-section h2{margin:0;font-size:1.25rem}.generated-workspace .sl-chevron{margin-left:auto}.generated-workspace .sl-content{padding-top:10px}.generated-source{display:block;margin-top:-5px;margin-bottom:12px}.generated-gallery{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:10px}.generated-figure{min-width:0}.generated-figure img{max-width:100%;height:auto;border-radius:10px}.generated-outline{padding:14px;background:#edf6f1;border-radius:12px}.generated-outline li{padding:5px}.generated-workspace textarea{width:100%}@media(max-width:760px){.generated-workspace{grid-template-columns:1fr}.generated-workspace .sl-contents{position:static}.generated-workspace .sl-stages{grid-template-columns:repeat(2,minmax(0,1fr))}}';
}
