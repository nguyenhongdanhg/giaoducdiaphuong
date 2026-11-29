<?php
require __DIR__.'/../inc/learning.php';
function g7check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$keys=['l7-lich-su-x-xvi','l7-tuc-ngu-ca-dao','l7-nha-o-truyen-thong','l7-le-hoi','l7-mua-dan-gian'];$questions=0;$photos=0;
foreach($keys as $key){
 $e=digital_lesson($key);g7check($e&&$e['grade']===7,'Registry');$l=learning_data($key);$ids=[];$images=[];
 foreach($l['sections']as $s)foreach($s['blocks']as $b){g7check(!isset($ids[$b['id']]),'Block collision');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['practice']as $q){$v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);g7check(learning_same_answer($q,$v),'Browser answer types');$questions++;}
 foreach($l['coverage']as $c)g7check(isset($ids[$c['target']]),'Coverage target');
 foreach($images as $path=>$i){g7check(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$path)&&count($i['bbox'])===4,'Crop traced');$photos++;}
 g7check(isset($images[$l['hero']['path']]),'Hero');g7check(is_string($l['assignment']['rubric']),'Teacher rubric');g7check($l['review_status']==='pilot_test','Pilot status');
 g7check(digital_page_key(['source_type'=>'nguon','grade_id'=>7],['title'=>$e['title']])===null,'Original source remains');
}
g7check(!digital_grade_release(7),'Partial grade must not replace full grade');
echo "PASS grade7 partial: 5 lessons, $photos figures, $questions questions; full-grade release remains disabled\n";
