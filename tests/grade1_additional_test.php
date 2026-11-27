<?php
require __DIR__.'/../inc/learning.php';
function verify_more($ok,$message){if(!$ok)throw new RuntimeException($message);}
foreach(['l1-cac-dan-toc'=>[20,16,5],'l1-le-hoi'=>[19,17,6]] as $key=>$counts){
 $l=learning_data($key);$ids=[];$images=[];
 foreach($l['sections'] as $s)foreach($s['blocks'] as $b){verify_more(!isset($ids[$b['id']]),'Unique block ID');$ids[$b['id']]=true;foreach($b['items']??[] as $image)if(is_array($image)&&isset($image['path']))$images[$image['path']]=true;}
 foreach($l['practice'] as $q){$ids[$q['id']]=true;verify_more(learning_same_answer($q,$q['answer']),'Server grading '.$q['id']);}
 verify_more(count($images)===$counts[0]&&count($l['coverage'])===$counts[1]&&count($l['practice'])===$counts[2],'Expected source/media coverage');
 foreach(array_keys($images) as $image)verify_more(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$image),'Image exists');
 foreach($l['coverage'] as $row)verify_more(isset($ids[$row['target']]),'Every source activity has a destination');
 verify_more(digital_lesson_structure_valid(digital_lesson($key)),'Correct grade/topic/source structure');
}
$l=learning_data('l1-cac-dan-toc');$blocks=[];foreach($l['sections'] as $s)foreach($s['blocks'] as $b)$blocks[$b['id']]=$b;
verify_more($blocks['hoi-dap']['type']==='discussion','Self-introduction does not create a compulsory stored ethnic category');
verify_more(str_contains($blocks['ten-dan-toc']['text'],'Giáy')&&!str_contains($blocks['ten-dan-toc']['text'],'Giấy'),'Name correction recorded separately from source text');
verify_more(digital_page_topic(['source_type'=>'hop_nhat','grade_id'=>1],['title'=>'Phong tục tập quán'])==='L1-phong-tuc','Legacy topic opens correct container');
verify_more(digital_page_key(['source_type'=>'nguon','grade_id'=>1],['title'=>'Lễ hội quê em'])===null,'Original reference unchanged');
$l=learning_data('l1-le-hoi');$practice=array_column($l['practice'],null,'id');
verify_more(str_contains($practice['mua-le-hoi']['q'],'nhận xét chung'),'Season question remains scoped');
verify_more(!in_array(5,$practice['le-hoi-trong-bai']['answer'],true)&&!in_array(8,$practice['le-hoi-trong-bai']['answer'],true),'Distractors tested only against reading passage');
echo "PASS two lessons, complete activity/crop references, scoped practice and original protection\n";
