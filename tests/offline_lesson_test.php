<?php
require_once dirname(__DIR__).'/inc/lesson_builder.php';

function verify_offline(bool $test, string $message): void {
    if (!$test) throw new RuntimeException($message);
}

$payload = [
    'title' => 'Di tích Tân Trào <script>alert(1)</script>',
    'objectives' => ['Nhận biết giá trị lịch sử', 'Giới thiệu di tích'], 'opening' => 'Em biết gì về Tân Trào?',
    'knowledge' => [
        ['heading'=>'Di tích','text'=>'Đọc nguồn tham khảo.','source_refs'=>['https://example.org/tang-trao']],
        ['heading'=>'Giá trị lịch sử','text'=>'Nêu ý nghĩa của di tích.','source_refs'=>['https://example.org/tang-trao']],
    ],
    'activity'=>'Tìm ý chính.', 'application' => 'Giới thiệu di tích.', 'assignment'=>'Nộp đoạn giới thiệu.',
    'practice' => [
        ['q'=>'Địa danh nào được đề cập?', 'options'=>['Tân Trào','Địa danh khác'], 'correct'=>0,'explain'=>'Đọc phần kiến thức.'],
        ['q'=>'Em có thể xem nguồn ở đâu?', 'options'=>['Cuối bài','Không có'], 'correct'=>0,'explain'=>'Bài có phần đối chiếu nguồn.'],
        ['q'=>'Nên làm gì khi đến thăm di tích?', 'options'=>['Giữ vệ sinh','Xả rác'], 'correct'=>0,'explain'=>'Giữ gìn không gian di tích.'],
    ],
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
foreach (['muc-tieu','mo-dau','kien-thuc','thuc-hanh','luyen-tap','van-dung','submissionPanel','media','nguon'] as $stage) {
    $position = strpos($document, 'id="'.$stage.'"');
    verify_offline($position !== false && $position > $last, 'Wrong stage order: '.$stage);
    $last = $position;
}
try {
    generated_parse(['output'=>[$response['output'][1]]]);
    throw new LogicException('A generated lesson without successful web search was accepted.');
} catch (RuntimeException $expected) {}

$payload['knowledge'][0]['source_refs'] = ['H1', 'https://not-reviewed.example'];
$payload['knowledge'][1]['source_refs'] = ['H2'];
$payload['image_refs'] = ['H3-I1', 'H2-I1', 'H1-I1'];
$localResponse = ['output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode($payload)]]]]];
$localSources = ['H1'=>['title'=>'Bài hợp nhất','url'=>'/bai-hoc.php?lesson=l1-dan-lat','text'=>'Nội dung học liệu.',
    'images'=>[['url'=>'/hoclieu/l1-dan-lat/assets/tq1-28-2.jpg','caption'=>'Ảnh minh họa trong học liệu','credit'=>'TQ1']]],
    'H2'=>['title'=>'Lớp 5 · Di tích','url'=>'/bai-hoc.php?lesson=l5-tan-trao','text'=>'Tư liệu lớp 5.',
        'images'=>[['url'=>'/hoclieu/l5-tan-trao/assets/cover.jpg','caption'=>'Ảnh Tân Trào','credit'=>'TQ5 · Trang PDF 12']]],
    'H3'=>['title'=>'Ảnh chưa được dẫn','url'=>'/bai-hoc.php?lesson=unused','text'=>'Tư liệu ngoài bài.',
        'images'=>[['url'=>'/hoclieu/unused/assets/cover.jpg','caption'=>'Ảnh chưa được dẫn','credit'=>'Nguồn thử']]]];
$localLesson = generated_parse($localResponse, $localSources, false);
verify_offline($localLesson['sources'] === ['/bai-hoc.php?lesson=l1-dan-lat'=>'Bài hợp nhất',
    '/bai-hoc.php?lesson=l5-tan-trao'=>'Lớp 5 · Di tích'], 'Only cited internal lessons may be linked.');
verify_offline(array_column($localLesson['images'], 'source_url') === ['/bai-hoc.php?lesson=l5-tan-trao', '/bai-hoc.php?lesson=l1-dan-lat'],
    'Keep the requested illustrations in order only when their lessons were cited.');
$online = generated_body($localLesson, false);
verify_offline(str_contains($online, 'Nguồn website · Học liệu hợp nhất') && str_contains($online, 'aria-label="Tiến trình bài học"'), 'Internal source notes and left menu are required.');
verify_offline(str_contains($online, 'src="/hoclieu/l1-dan-lat/assets/tq1-28-2.jpg"'), 'Online lesson illustration missing.');
verify_offline(str_contains($online, 'Ảnh Tân Trào') && str_contains($online, 'Trang PDF 12'), 'Image caption and credit missing.');
$localRequest = generated_openai_request('Đan lát', '', 0, $localSources, 'fixture', false);
$requestData = json_decode($localRequest['input'], true, 512, JSON_THROW_ON_ERROR);
verify_offline($requestData['lop'] === 'Tất cả các lớp' && isset($requestData['hoc_lieu']['H2']['images']['H2-I1']),
    'The all-grades request must include the image references for its sources.');
$webRequest = generated_openai_request('Đan lát', '', 1, $localSources, 'fixture', true);
verify_offline(!isset($localRequest['tools']) && $webRequest['tool_choice'] === 'required', 'Web search must only run on fallback.');
verify_offline(generated_parse(['output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>'{"needs_web":true}']]]]], $localSources, false) === [], 'Insufficient local evidence should trigger fallback.');
verify_offline(generated_source_score('Nghề đan lát', ['nghe','dan','lat']) > generated_source_score('Nghề trồng cam', ['nghe','dan','lat']), 'Relevant local titles should rank higher.');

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
