<?php
require __DIR__.'/../inc/learning.php';

function check_grade11(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

$review = json_decode(file_get_contents(__DIR__.'/../docs/GRADE11_SOURCE_REVIEW.json'), true, 512, JSON_THROW_ON_ERROR);
$units = [];
foreach ($review['completed_lessons'] as $key) {
    $entry = digital_lesson($key);
    $lesson = learning_data($key);
    check_grade11($entry && $entry['grade'] === 11 && $lesson['grade'] === 11, 'Grade 11 lesson must be registered');
    $units = array_merge($units, $entry['source_units']);
    foreach ($lesson['sources'] as $source) {
        [$start, $end] = $review['source_page_ranges'][$source['unit']];
        check_grade11($source['pdf'] === range($start, $end), 'Complete PDF range');
    }
    $sectionIds = array_column($lesson['sections'], 'id');
    $blocks = [];
    $images = [];
    foreach ($lesson['sections'] as $section) {
        foreach ($section['blocks'] as $block) {
            check_grade11(!isset($blocks[$block['id']]) && !in_array($block['id'], $sectionIds, true), 'Unique lesson block');
            $blocks[$block['id']] = $block;
            if ($block['type'] !== 'gallery') continue;
            foreach ($block['items'] as $image) {
                check_grade11(count($image['bbox']) === 4, 'Crop has a source rectangle');
                check_grade11(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$image['path']), 'Crop file exists');
                $images[$image['path']] = $image;
            }
        }
    }
    foreach ($lesson['coverage'] as $row) {
        check_grade11(isset($blocks[$row['target']]), 'Source activity has a destination');
    }
    foreach ($lesson['practice'] as $question) {
        check_grade11(learning_same_answer($question, $question['answer']), 'Valid practice answer');
        if (isset($question['image'])) {
            check_grade11(isset($images[$question['image']]), 'Practice image is traced');
        }
    }
    check_grade11(isset($images[$lesson['hero']['path']]), 'Hero image is traced');
    check_grade11(!empty($lesson['assignment']['rubric']), 'Assignment rubric exists');
    check_grade11(digital_page_key(['source_type'=>'nguon','grade_id'=>11], ['title'=>$entry['title']]) === null, 'Keep the original book route');
    if ($key === 'l11-xu-huong-va-yeu-cau-nghe') {
        check_grade11(count($blocks['sau-nhom-holland']['rows']) === 6 && count($blocks['co-cau-nghe-hg']['rows']) === 6, 'Six interest groups and occupation categories');
        check_grade11(str_contains($blocks['phieu-holland']['text'], '54–57'), 'Original questionnaire pages located');
        check_grade11(isset($blocks['phong-van'], $blocks['hoi-nghi-huong-nghiep'], $blocks['trao-doi-gia-dinh']), 'Career tasks from both books');
    }
    if ($key === 'l11-phat-trien-du-lich') {
        check_grade11(count($images) === 21 && count($blocks['di-san-phi-vat-the']['rows']) === 7, 'All tourism figures and heritage groups');
        check_grade11(count($blocks['luot-khach-nguon']['head']) === 10 && $blocks['luot-khach-nguon']['rows'][1][8] === '0', 'Source chart labels and printed zero');
        check_grade11(isset($blocks['khao-sat-du-khach'], $blocks['du-an-du-lich'], $blocks['gioi-han-khach']), 'Survey, project and dataset scope');
    }
    if ($key === 'l11-kinh-te-hoi-nhap') {
        check_grade11($lesson['sources'][1]['pages'] === '34–42', 'Printed economic chapter range');
        check_grade11(count($blocks['so-sanh-khu-vuc']['rows']) === 8 && count($images) === 14, 'Source tables and crop inventory');
        check_grade11($blocks['fdi-tq']['rows'][1][2] === '338,5' && $blocks['fdi-thuc-hien']['rows'][3][2] === '5,6', 'Keep cumulative and period FDI separate');
        check_grade11(isset($blocks['bao-cao-hg'], $blocks['bao-cao-tq'], $blocks['tang-truong-hg']), 'Both applications and timed exercise');
    }
    if ($key === 'l11-van-hoc-trung-dai') {
        check_grade11($lesson['sources'][0]['pages'] === '5–16', 'Printed page offset preserved');
        check_grade11(count($blocks['bon-tac-gia']['rows']) === 4, 'Complete author profiles');
        check_grade11(isset($blocks['mo-dau-kwl'], $blocks['ket-thuc-kwl'], $blocks['bao-vat-quoc-gia']), 'KWL and museum source');
    }
    if ($key === 'l11-bac-ho-voi-tuyen-quang') {
        check_grade11(count($blocks['dia-danh-khang-chien']['rows']) === 14, 'All historic location rows');
        check_grade11(count($blocks['hang-bong-hoat-dong']['rows']) === 9 && count($blocks['khuon-dien-hoat-dong']['rows']) === 7, 'Both activity timelines');
        check_grade11(isset($blocks['doi-chieu-dai-hoi-ii'], $blocks['doi-chieu-thi-dua'], $blocks['bao-ton-di-tich']), 'Date comparisons and final activity');
    }
    if ($key === 'l11-nghi-le-truyen-thong') {
        check_grade11(count($images) === 8, 'Ritual illustrations and diagrams');
        check_grade11(isset($blocks['ba-phan-to-tien'], $blocks['ba-phan-cung-rung'], $blocks['bao-cao-nghi-le']), 'Both scanned diagrams and final activity');
    }
    if ($key === 'l11-lang-xa') {
        check_grade11(count($images) === 3 && count($lesson['practice']) === 4, 'Village lesson assets and practice');
        check_grade11(isset($blocks['chinh-quyen-dia-phuong'], $blocks['sua-doi-huong-uoc'], $blocks['bao-cao-bien-doi']), 'Administrative context and final village activity');
    }
}
$expected = $review['completed_source_units'];
sort($expected);
sort($units);
check_grade11($units === $expected && $units === array_values(array_unique($units)), 'Scope has no missing or repeated source units');
check_grade11(digital_grade_release(11) === (count($units) === $review['total_source_units']), 'Release only when source coverage is complete');
echo 'PASS grade 11: '.count($units).'/'.$review['total_source_units']." source units covered\n";
