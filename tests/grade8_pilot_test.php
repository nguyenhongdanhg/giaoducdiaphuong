<?php
require __DIR__.'/../inc/learning.php';
function g8check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$key='l8-nhac-cu-truyen-thong';$e=digital_lesson($key);$l=learning_data($key);g8check($e['grade']===8&&$e['source_units']===['TQ8.1'],'Registry');$ids=[];$images=[];
foreach($l['sections']as $s)foreach($s['blocks']as $b){g8check(!isset($ids[$b['id']]),'Unique block');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
foreach($l['coverage']as $c)g8check(isset($ids[$c['target']]),'Coverage target');
foreach($l['practice']as $q){$v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);g8check(learning_same_answer($q,$v),'Browser payload type');if(isset($q['image']))g8check(isset($images[$q['image']]),'Image question traced');}
foreach($images as $i)g8check(count($i['bbox'])===4&&is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$i['path']),'Crop trace');
g8check(count($images)===10&&count($l['practice'])===4,'Expected pilot content');g8check($l['sources'][0]['pages']==='5–12'&&$l['sources'][0]['pdf']===range(8,15),'Printed PDF mapping');g8check(is_string($l['assignment']['rubric']),'Teacher rubric');g8check(!digital_grade_release(8),'Incomplete grade remains gated');g8check(digital_page_key(['source_type'=>'nguon','grade_id'=>8],['title'=>$e['title']])===null,'Original preserved');echo "PASS grade8 partial: one source unit,10 crops,4 questions; no full-grade release\n";
