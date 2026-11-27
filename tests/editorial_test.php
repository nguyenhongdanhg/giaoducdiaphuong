<?php
require __DIR__.'/../inc/lesson_editorial.php';
function e(string $text):string{return htmlspecialchars($text,ENT_QUOTES,'UTF-8');}
function verify(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo 'PASS '.$label.PHP_EOL;}
verify(str_starts_with(lesson_paragraph_html('organic life'),'<p>'),'Không xóa chữ o ở đầu từ');
verify(!str_contains(lesson_paragraph_html('1.5 triệu đồng.'),'lesson-subheading'),'Không biến số thập phân thành đề mục');
verify(str_contains(lesson_paragraph_html("Câu một.\nCâu hai."),'<br>'),'Giữ dòng thơ / văn bản');
verify(substr_count(lesson_paragraph_html('➢ Ý một ➢ Ý hai'),'<li>')===2,'Tách dấu đầu dòng rõ ràng');
$page=['grade_id'=>6,'title'=>'Bài thử','needs_review'=>1,'content'=>'[]'];
foreach(lesson_verified_rules() as $rule){
    $page['grade_id']=$rule['grade'];$page['content']=json_encode(array_map(fn($t)=>['type'=>'paragraph','text'=>$t],is_array($rule['before'])?$rule['before']:[$rule['before']]),JSON_UNESCAPED_UNICODE);
    $plan=lesson_editorial_plan($page);
    verify($plan['blocks']===$rule['after'],'Khớp bản sửa đã đối chiếu');
    $page['content']=json_encode($plan['blocks'],JSON_UNESCAPED_UNICODE);
    verify(!lesson_editorial_plan($page)['changes'],'Không sửa lặp');
}
$original=['type'=>'unsupported','text'=>'Giữ nguyên','custom'=>['data'=>1]];
$page['content']=json_encode([$original]);verify(lesson_editorial_plan($page)['blocks'][0]===$original,'Không bỏ khối chưa biết');
$page['grade_id']=9;$page['content']=json_encode([['type'=>'callout','text'=>'Gộp từ TQ6 và HG6.']]);verify(count(lesson_editorial_plan($page)['issues'])>0,'Cảnh báo lệch mã lớp nguồn');
$page['content']=json_encode([['type'=>'image','url'=>'/assets/img/gddp/lop6/img-tq6-024-078.jpg','caption'=>'Ảnh minh hoạ từ sách gốc (TQ6, trang tq6)']]);
verify(count(lesson_editorial_plan($page)['changes'])===1,'Sửa chú thích nguồn hỏng theo tên ảnh');
