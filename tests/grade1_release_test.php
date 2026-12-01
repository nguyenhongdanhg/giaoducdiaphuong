<?php
require __DIR__.'/../inc/learning.php';
function check_release($ok,$message){if(!$ok)throw new RuntimeException($message);}
foreach(['l1-que-huong'=>[46,14,4],'l1-canh-dep'=>[32,15,4],'l1-di-tich'=>[7,11,5]] as $key=>$counts){
 $l=learning_data($key);$ids=[];$images=[];
 foreach($l['sections'] as $s)foreach($s['blocks'] as $b){check_release(!isset($ids[$b['id']]),'Unique blocks');$ids[$b['id']]=true;foreach($b['items']??[] as $i)if(isset($i['path']))$images[$i['path']]=true;}
 foreach($l['practice'] as $q){$ids[$q['id']]=true;check_release(learning_same_answer($q,$q['answer']),'Answer key');}
 check_release([count($images),count($l['coverage']),count($l['practice'])]===$counts,'Source coverage counts '.$key);
 foreach($l['coverage'] as $c)check_release(isset($ids[$c['target']]),'Source destination');
 foreach(array_keys($images) as $i)check_release(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$i),'Image exists');
}
check_release(digital_grade_release(1),'Complete 15 source units, eight grade-one lessons');
check_release(!digital_grade_release(0),'Unknown grade remains unavailable');
echo "PASS complete grade-one release and three remaining lesson references/answer keys\n";
