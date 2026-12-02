<?php
require __DIR__.'/../inc/teacher_drafts.php';
require __DIR__.'/../inc/teacher_draft_exports.php';

function draft_check(bool $condition,string $label): void {
    if (!$condition) throw new RuntimeException($label);
}
function draft_invalid(callable $attempt): void {
    try { $attempt(); } catch (InvalidArgumentException $e) { return; }
    throw new RuntimeException('Dữ liệu sai phải bị từ chối');
}

$sources=['S1'=>[
    'title'=>'Du lịch cộng đồng tại Nặm Đăm','page'=>'trang 58','text'=>'Đọc tư liệu về sinh kế.',
    'url'=>'/bai-hoc.php?lesson=l11-phat-trien-du-lich#thuc-trang',
]];
$raw=[
    'grade'=>11,'title'=>'Du lịch cộng đồng ở Nặm Đăm','objectives'=>'Phân tích tác động đến sinh kế.',
    'opening'=>'Quan sát tư liệu.','application'=>'Thiết kế lịch trình nửa ngày.',
    'assignment'=>'Nộp lịch trình có dẫn nguồn.','rubric'=>'Có dẫn chứng.',
    'sections'=>[['title'=>'Đọc tư liệu','text'=>'Nặm Đăm là ví dụ trong bài học.',
        'source'=>'S1','period'=>'','table'=>[['Địa danh','Hoạt động'],['Nặm Đăm','Du lịch cộng đồng']],
        'table_source'=>'S1','image'=>'']],
    'practice'=>[['question'=>'Câu hỏi đã sửa về Nặm Đăm?','options'=>['Sinh kế','Thời tiết'],
        'answer'=>'0','explanation'=>'Giải thích riêng cho giáo viên.','source'=>'S1']],
];

$doc=teacher_draft_validate($raw,11,$sources);
draft_invalid(fn()=>teacher_draft_validate($raw,12,$sources));
$bad=$raw;
$bad['practice'][0]['answer']=5;
draft_invalid(fn()=>teacher_draft_validate($bad,11,$sources));
$bad=$raw;
$bad['sections'][0]['table_source']='S2';
draft_invalid(fn()=>teacher_draft_validate($bad,11,$sources));
$bad=$raw;
$bad['sections'][0]['image']='S1';
draft_invalid(fn()=>teacher_draft_validate($bad,11,$sources));
$empty=$raw;
$empty['sections'][0]=['title'=>'Tìm hiểu','text'=>'Hãy đặt câu hỏi khảo sát.','source'=>'','table'=>[]];
$empty['practice']=[];
$row=['grade'=>11,'revision'=>2,'sources'=>$sources,'content'=>$doc];
$emptyRow=['grade'=>11,'revision'=>1,'sources'=>[],'content'=>teacher_draft_validate($empty,11,[])];
draft_check(str_contains(json_encode(teacher_draft_preview_data($emptyRow),JSON_UNESCAPED_UNICODE),'Cần bổ sung tư liệu'),'Bản nháp thiếu nguồn được đánh dấu');
draft_check(teacher_draft_source_url('https://tuyenquang.gov.vn/tu-lieu',true),'Nguồn nhà nước');
draft_check(!teacher_draft_source_url('https://tuyenquang.gov.vn.example.org/tu-lieu',true),'Loại tên miền ngoài phạm vi');
draft_check(!teacher_draft_source_url('https://user@tuyenquang.gov.vn/tu-lieu',true),'Không chấp nhận userinfo');
draft_check(!teacher_draft_source_url('//example.org/tu-lieu'),'Không chấp nhận URL tương đối tới tên miền khác');
draft_check(teacher_draft_score('Homestay ở Nặm Đăm',teacher_draft_terms('du lịch cộng đồng Nặm Đăm'))>=5,'Nhận ra địa danh tiếng Việt');
foreach ([false,true] as $answers) {
    $projection=json_encode(teacher_draft_export_blocks($row,$answers),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    draft_check(str_contains($projection,'Câu hỏi đã sửa về Nặm Đăm?'),'Xuất câu đã lưu');
    draft_check(str_contains($projection,'Giải thích riêng cho giáo viên.')===$answers,'Phạm vi đáp án đúng đối tượng');
    if (!is_file(__DIR__.'/../inc/vendor/autoload.php')) continue;
    foreach (['docx','pdf','pptx'] as $format) {
        $file=tempnam(sys_get_temp_dir(),'gddp-export-test-');
        try {
            teacher_draft_make_export($row,$format,$answers,$file);
            $header=file_get_contents($file,false,null,0,5);
            draft_check(str_starts_with($header,$format==='pdf'?'%PDF-':'PK'),'Tệp tải xuống có định dạng thật');
            if ($format==='pdf') continue;
            $zip=new ZipArchive();
            draft_check($zip->open($file)===true,'Gói Office mở được');
            $xml='';
            for ($i=0;$i<$zip->numFiles;$i++) {
                $name=$zip->getNameIndex($i);
                if (str_ends_with($name,'.xml')) $xml.=$zip->getFromIndex($i);
            }
            $zip->close();
            draft_check(str_contains($xml,'Câu hỏi đã sửa về Nặm Đăm?'),'Office giữ chữ và nội dung đã sửa');
            draft_check(str_contains($xml,'Giải thích riêng cho giáo viên.')===$answers,'Office chỉ xuất đáp án trong bản giáo viên');
        } finally {
            unlink($file);
        }
    }
}
echo "PASS cấu trúc, nguồn, câu hỏi đã lưu và phạm vi bản xuất\n";
