<?php
require __DIR__.'/../inc/learning.php';
function g4check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$r=json_decode(file_get_contents(__DIR__.'/../inc/lessons/releases.json'),true);$units=[];$photos=0;$questions=0;$types=[];$hasImage=false;
foreach($r['grades']['4']['lessons'] as $key){
 $e=digital_lesson($key);g4check($e&&$e['grade']===4,'Registry '.$key);$units=array_merge($units,$e['source_units']);$l=learning_data($key);$ids=[];$images=[];
 foreach($l['sections']as $s)foreach($s['blocks']as $b){g4check(!isset($ids[$b['id']]),'Block collision');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['practice']as $q){g4check(!isset($ids[$q['id']]),'Question collision');$ids[$q['id']]=true;$types[$q['type']]=true;
 // Reproduce the browser payload types, rather than comparing a key with itself.
 $v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);
 g4check(learning_same_answer($q,$v),'Browser/server answer types '.$key.' '.$q['id']);$questions++;
 if(isset($q['image'])){$hasImage=true;g4check(isset($images[$q['image']]),'Quiz image source');}}
 foreach($l['coverage']as $c)g4check(isset($ids[$c['target']]),'Coverage target '.$key);
 foreach($images as $path=>$i)g4check(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$path)&&count($i['bbox'])===4,'Crop exists and traced');
 $photos+=count($images);g4check(isset($images[$l['hero']['path']]),'Hero belongs to lesson');g4check(is_string($l['assignment']['rubric']),'Rubric render type');g4check($l['review_status']==='pilot_test','Status');
 g4check(digital_page_key(['source_type'=>'nguon','grade_id'=>4],['title'=>$e['title']])===null,'Source reference preserved');
}
$expected=array_merge(array_map(fn($i)=>'HG4.'.$i,range(1,8)),array_map(fn($i)=>'TQ4.'.$i,range(1,6)));sort($expected);sort($units);g4check($units===$expected,'All14 source units exactly once');g4check(count($types)===5&&$hasImage,'Six question formats');g4check(digital_grade_release(4)&&!digital_grade_release(10),'Release gate');
$m=json_decode(file_get_contents(__DIR__.'/../inc/editorial/manifest.json'),true);$u=array_column($m['units'],null,'id');g4check(end($u['HG4.8']['segments'])['pdf']===59&&end($u['TQ4.6']['segments'])['pdf']===41,'Source boundaries exclude appendices');
echo "PASS grade4: 13 lessons, 14 source units, $photos figures, $questions questions, six formats\n";
