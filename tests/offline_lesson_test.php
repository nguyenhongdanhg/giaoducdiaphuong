<?php
require_once dirname(__DIR__).'/inc/lesson_builder.php';

function verify_offline(bool $test, string $message): void {
    if (!$test) throw new RuntimeException($message);
}

$payload = [
    'title' => 'Di tích Tân Trào <script>alert(1)</script>',
    'objectives' => ['Nhận biết giá trị lịch sử'], 'opening' => 'Em biết gì về Tân Trào?',
    'knowledge' => [['heading'=>'Di tích','text'=>'Đọc nguồn tham khảo.']], 'application' => 'Giới thiệu di tích.',
    'practice' => [['q'=>'Địa danh nào được đề cập?', 'options'=>['Tân Trào','Địa danh khác'], 'correct'=>0,'explain'=>'Đọc phần kiến thức.']],
];
$response = ['output'=>[
    ['type'=>'web_search_call','status'=>'completed','action'=>['sources'=>[['url'=>'https://example.org/tang-trao'],['url'=>'javascript:alert(1)']]]],
    ['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode($payload),'annotations'=>[
        ['type'=>'url_citation','url'=>'https://example.org/tang-trao','title'=>'Tư liệu thử nghiệm'],
    ]]]],
]];
$lesson = generated_parse($response);
verify_offline($lesson['sources'] === ['https://example.org/tang-trao'=>'Tư liệu thử nghiệm'], 'Sources must be returned by web search and safe.');
$document = offline_document($lesson['title'], generated_body($lesson), 'Bản thử nghiệm');
verify_offline(!str_contains($document, '<script>') && str_contains($document, '&lt;script&gt;'), 'Generated markup must be escaped.');
verify_offline(!str_contains($document, '<iframe') && !str_contains($document, '<link rel='), 'HTML must stand alone.');
verify_offline(str_contains($document, 'Xem đáp án') && str_contains($document, 'https://example.org/tang-trao'), 'Practice and sources must survive export.');
$last = -1;
foreach (['muc-tieu','mo-dau','kien-thuc','luyen-tap','van-dung','nguon'] as $stage) {
    $position = strpos($document, 'id="'.$stage.'"');
    verify_offline($position !== false && $position > $last, 'Wrong stage order: '.$stage);
    $last = $position;
}
try {
    generated_parse(['output'=>[$response['output'][1]]]);
    throw new LogicException('A generated lesson without successful web search was accepted.');
} catch (RuntimeException $expected) {}

$root = dirname(__DIR__).'/public/hoclieu/';
foreach (['l1-dan-lat','l12-bdkh'] as $key) {
    $data = json_decode(file_get_contents($root.$key.'/lesson.json'), true, 512, JSON_THROW_ON_ERROR);
    $export = offline_existing_lesson($data, '/hoclieu/'.$key.'/');
    verify_offline(str_contains($export, offline_text($data['title'])), 'Existing title missing: '.$key);
    verify_offline(str_contains($export, 'Xem đáp án') && str_contains($export, 'Tự kiểm tra'), 'Existing practice missing: '.$key);
    foreach ($data['sections'] as $section) {
        verify_offline(str_contains($export, 'id="'.$section['id'].'"'), 'Existing section missing: '.$section['id']);
    }
}
echo "PASS: web source provenance, generated stage order, escaped HTML, legacy and structured offline lesson exports.\n";
