<?php
require __DIR__.'/../inc/learning.php';
function g3check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$r=json_decode(file_get_contents(__DIR__.'/../inc/lessons/releases.json'),true);$units=[];$photos=0;$questions=0;
foreach($r['grades']['3']['lessons'] as $key){
 $entry=digital_lesson($key);g3check($entry&&$entry['grade']===3,'Registry '.$key);$units=array_merge($units,$entry['source_units']);$l=learning_data($key);$ids=[];$images=[];
 foreach($l['sections'] as $s)foreach($s['blocks'] as $b){g3check(!isset($ids[$b['id']]),'Block collision');$ids[$b['id']]=true;foreach($b['items']??[] as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['practice'] as $q){g3check(!isset($ids[$q['id']]),'Question collision');$ids[$q['id']]=true;g3check(learning_same_answer($q,$q['answer']),'Answer '.$q['id']);$questions++;}
 foreach($l['coverage'] as $c)g3check(isset($ids[$c['target']]),'Coverage target '.$key);
 foreach($images as $path=>$i)g3check(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$path)&&count($i['bbox'])===4,'Crop provenance');
 $photos+=count($images);g3check(isset($images[$l['hero']['path']]),'Hero');g3check($l['review_status']==='pilot_test','Review status');
 g3check(digital_page_key(['source_type'=>'nguon','grade_id'=>3],['title'=>$entry['title']])===null,'Original reference preserved');
}
$expected=array_merge(array_map(fn($i)=>'HG3.'.$i,range(1,8)),array_map(fn($i)=>'TQ3.'.$i,range(1,7)));sort($units);sort($expected);g3check($units===$expected,'All 15 units exactly once');g3check(digital_grade_release(3)&&!digital_grade_release(10),'Release routing');echo "PASS grade3: 10 lessons, 15 units, $photos crops, $questions questions\n";
