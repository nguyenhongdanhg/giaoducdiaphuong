<?php
require __DIR__.'/grade11_pilot_test.php';

$expected = [
    'l11-binh-dang-gioi' => ['figures'=>18, 'questions'=>6, 'units'=>['HG11.6','TQ11.5']],
    'l11-nong-nghiep-xanh' => ['figures'=>28, 'questions'=>6, 'units'=>['HG11.7','TQ11.6']],
];
foreach ($expected as $key => $counts) {
    $lesson = learning_data($key);
    $dir = __DIR__.'/../public/hoclieu/'.$key.'/';
    $manifest = json_decode(file_get_contents($dir.'crop-manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    $bank = json_decode(file_get_contents($dir.'practice-bank.json'), true, 512, JSON_THROW_ON_ERROR);
    check_grade11($bank['questions'] === $lesson['practice'], 'Practice bank matches rendered lesson');
    check_grade11(array_column($lesson['sources'], 'unit') === $counts['units'], 'Exact source pair');
    check_grade11(count($manifest['images']) === $counts['figures'] && count($lesson['practice']) === $counts['questions'], 'Complete new crop and practice inventory');
    $allIds = array_column($lesson['sections'], 'id');
    $blocks = [];
    $gallery = [];
    foreach ($lesson['sections'] as $section) foreach ($section['blocks'] as $block) {
        $allIds[] = $block['id'];
        $blocks[$block['id']] = $block;
        if ($block['type'] === 'table') foreach ($block['rows'] as $row) check_grade11(count($row) === count($block['head']), 'Rectangular table');
        if ($block['type'] === 'gallery') $gallery = array_merge($gallery, $block['items']);
    }
    $paths = array_column($gallery, 'path');
    check_grade11(count($paths) === count(array_unique($paths)), 'Every curated image appears once in authored sections');
    check_grade11($paths === array_column($manifest['images'], 'path') || count(array_diff($paths, array_column($manifest['images'], 'path'))) === 0, 'Gallery paths exist in crop manifest');
    check_grade11(count($paths) === $counts['figures'], 'All source illustrations retained');
    foreach ($manifest['images'] as $im) {
        $svg = file_get_contents($dir.$im['path']);
        check_grade11(preg_match('~data:image/jpeg;base64,([A-Za-z0-9+/=]+)~', $svg, $m) === 1, 'Self-contained cropped image');
        $bytes = base64_decode($m[1], true);
        $size = $bytes === false ? false : getimagesizefromstring($bytes);
        check_grade11($size && $size[0] > 150 && $size[1] > 150, 'Crop payload decodes to an image');
        [$x0,$y0,$x1,$y1] = $im['bbox'];
        check_grade11($x0 >= 0 && $y0 >= 0 && $x1 > $x0 && $y1 > $y0, 'Valid source crop rectangle');
        check_grade11(($x1-$x0)*($y1-$y0) < 0.55*596*841, 'Do not embed a whole textbook page');
    }
    foreach ($lesson['practice'] as $quiz) {
        $allIds[] = $quiz['id'];
        check_grade11(!empty($quiz['source']) && !empty($quiz['explain']), 'Practice feedback has source');
        check_grade11(in_array($quiz['type'], ['single','multiple','tf','match','order'], true), 'Supported shared practice type');
        if (in_array($quiz['type'], ['single','multiple'], true)) {
            foreach ((array)$quiz['answer'] as $answer) check_grade11(is_int($answer) && array_key_exists($answer, $quiz['options']), 'Answer option exists');
        } else {
            check_grade11(count($quiz['answer']) === count($quiz['items']), 'All practice rows have answers');
            foreach ($quiz['answer'] as $answer) check_grade11($quiz['type']==='tf' ? in_array($answer,['true','false'],true) : preg_match('/^\d+$/D', $answer) === 1 && (int)$answer < count($quiz['type']==='match' ? $quiz['choices'] : $quiz['items']), 'Practice mapping is valid');
        }
        check_grade11(!learning_same_answer($quiz, null), 'Missing response cannot pass');
    }
    check_grade11(count($allIds) === count(array_unique($allIds)), 'Unique section, block and practice IDs');
    check_grade11(count(array_unique(array_column($lesson['practice'], 'type'))) >= 4, 'Varied practice types');
    check_grade11(str_contains($lesson['assignment']['rubric'], 'Giáo viên'), 'Open assignment evaluated by teacher');
    if ($key === 'l11-binh-dang-gioi') {
        check_grade11($blocks['nu-dai-bieu-hg']['rows'][0][1] === '20', 'First chart column reviewed from scan');
        check_grade11($blocks['quy-hoach-tq']['rows'][0][1] === '21,6' && $blocks['tham-gia-tq']['rows'][0][1] === '29,09', 'Planning and participation remain separate');
        check_grade11(count($blocks['can-bo-nu-hg']['rows']) === 7 && count($blocks['chi-tieu-lao-dong']['rows']) === 3, 'Source data groups retained');
        check_grade11(isset($blocks['tinh-huong-chu'],$blocks['tinh-huong-hoa'],$blocks['tinh-huong-may'],$blocks['tinh-huong-lan-son'],$blocks['tinh-huong-chi-m'],$blocks['tinh-huong-va'],$blocks['tinh-huong-bo-nhiem'],$blocks['trach-nhiem-anh-k']), 'All distinct scenarios from both books');
    } else {
        check_grade11(count($blocks['sau-buoc-ke-hoach']['rows']) === 6 && count($blocks['mau-khoi-nghiep']['rows']) === 3, 'Both full project frameworks');
        check_grade11($blocks['mau-ke-hoach-tq']['head'] === ['Thời gian','Nội dung thực hiện','Người thực hiện'], 'Scanned plan table restored');
        check_grade11($blocks['du-lieu-lua-2022']['rows'][0][1] === '16,22 ha; 136 hộ', 'Historical rice project scope');
        check_grade11(str_contains($blocks['du-lieu-cu-cai']['source'], 'không suy ra năng suất'), 'Ambiguous radish scope excluded from derived answers');
        check_grade11(max($lesson['sources'][0]['pdf']) === 120, 'Bibliography excluded from chapter boundary');
    }
    $payload = json_decode(learning_answer_payload(['text'=>'Bản báo cáo thử','notes'=>[$lesson['coverage'][0]['target']=>'Nội dung thử']]), true, 512, JSON_THROW_ON_ERROR);
    check_grade11($payload['text'] === 'Bản báo cáo thử', 'Submission payload preserves Vietnamese');
    echo 'PASS '.$key." final-unit content, crop, answer and payload checks\n";
}
