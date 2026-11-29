<?php
require __DIR__.'/../inc/learning.php';
function g6check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$r=json_decode(file_get_contents(__DIR__.'/../inc/lessons/releases.json'),true);$units=[];$photos=0;$questions=0;$types=[];$hasImage=false;
foreach($r['grades']['6']['lessons'] as $key){
 $e=digital_lesson($key);g6check($e&&$e['grade']===6,'Registry '.$key);$units=array_merge($units,$e['source_units']);$l=learning_data($key);$ids=[];$images=[];
 foreach($l['sections']as $s)foreach($s['blocks']as $b){g6check(!isset($ids[$b['id']]),'Block collision');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['practice']as $q){g6check(!isset($ids[$q['id']]),'Question collision');$ids[$q['id']]=true;$types[$q['type']]=true;
 // Reproduce the browser payload types, rather than comparing a key with itself.
 $v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);
 g6check(learning_same_answer($q,$v),'Browser/server answer types '.$key.' '.$q['id']);$questions++;
 if(isset($q['image'])){$hasImage=true;g6check(isset($images[$q['image']]),'Quiz image source');}}
 foreach($l['coverage']as $c)g6check(isset($ids[$c['target']]),'Coverage target '.$key);
 foreach($images as $path=>$i)g6check(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$path)&&count($i['bbox'])===4,'Crop exists and traced');
 $photos+=count($images);g6check(isset($images[$l['hero']['path']]),'Hero belongs to lesson');g6check(is_string($l['assignment']['rubric']),'Rubric render type');g6check($l['review_status']==='pilot_test','Status');
 g6check(digital_page_key(['source_type'=>'nguon','grade_id'=>6],['title'=>$e['title']])===null,'Source reference preserved');
}
$expected=array_merge(array_map(fn($i)=>'HG6.'.$i,range(1,9)),array_map(fn($i)=>'TQ6.'.$i,range(1,10)));sort($expected);sort($units);g6check($units===$expected,'All19 source units exactly once');g6check(count($types)===5&&$hasImage,'Six question formats');g6check(digital_grade_release(6)&&!digital_grade_release(10),'Release gate');
$m=json_decode(file_get_contents(__DIR__.'/../inc/editorial/manifest.json'),true);$u=array_column($m['units'],null,'id');g6check(end($u['HG6.9']['segments'])['pdf']===73&&end($u['TQ6.10']['segments'])['pdf']===83,'Source boundaries exclude appendices');
echo "PASS grade6: 16 lessons, 19 source units, $photos figures, $questions questions, six formats\n";
