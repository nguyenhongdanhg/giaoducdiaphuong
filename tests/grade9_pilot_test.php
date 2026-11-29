<?php
require __DIR__.'/../inc/learning.php';
function g9check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$keys=['l9-ngon-ngu-dan-toc','l9-di-san-phi-vat-the'];$units=[];$photos=0;$questions=0;
foreach($keys as $key){
 $e=digital_lesson($key);$l=learning_data($key);g9check($e&&$e['grade']===9,'Registry grade');$units=array_merge($units,$e['source_units']);$ids=[];$images=[];
 foreach($l['sections']as $s)foreach($s['blocks']as $b){g9check(!isset($ids[$b['id']]),'Unique block');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['coverage']as $c)g9check(isset($ids[$c['target']]),'Source activity target');
 foreach($l['practice']as $q){$v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);g9check(learning_same_answer($q,$v),'Browser answer payload');if(isset($q['image']))g9check(isset($images[$q['image']]),'Traced quiz image');$questions++;}
 foreach($images as $i)g9check(count($i['bbox'])===4&&is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$i['path']),'Crop trace');$photos+=count($images);
 g9check(isset($images[$l['hero']['path']])&&is_string($l['assignment']['rubric']),'Hero and teacher rubric');
 g9check(digital_page_key(['source_type'=>'nguon','grade_id'=>9],['title'=>$e['title']])===null,'Original preserved');
 if($key==='l9-ngon-ngu-dan-toc'){
  g9check($l['sources'][0]['pdf']===range(6,14)&&$l['sources'][0]['pages']==='5–13','Language page mapping');
  g9check(count($l['coverage'])===6,'Language activities retained');
 }
 if($key==='l9-di-san-phi-vat-the'){
  g9check($l['sources'][0]['pdf']===range(15,21)&&$l['sources'][0]['pages']==='14–20','Heritage page mapping');
  $txt=json_encode($l,JSON_UNESCAPED_UNICODE);g9check(str_contains($txt,'Thọ Vực')&&!str_contains($l['title'],'Tọ Vực'),'Scan-corrected name');
  g9check(count($l['coverage'])===8,'Heritage activities retained');
 }
}
sort($units);g9check($units===['TQ9.1','TQ9.2'],'Partial coverage exact');g9check($photos===11&&$questions===8,'Selected media and question inventory');g9check(!digital_grade_release(9),'Incomplete grade stays gated');echo "PASS grade9 partial:2 units,11 crops,8 questions;full grade remains gated\n";
