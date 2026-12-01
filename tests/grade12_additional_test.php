<?php
require __DIR__.'/../inc/learning.php';
function check_grade12(bool $ok, string $message): void {if (!$ok) throw new RuntimeException($message);}
$review=json_decode(file_get_contents(__DIR__.'/../docs/GRADE12_SOURCE_REVIEW.json'),true,512,JSON_THROW_ON_ERROR);
$registered=[];
foreach(digital_lessons() as $entry) if($entry['enabled'] && $entry['grade']===12) $registered=array_merge($registered,$entry['source_units']);
$units=$review['completed_source_units'];sort($units);sort($registered);
check_grade12($registered===$units && count($units)===count(array_unique($units)), 'Exact source-unit coverage');
check_grade12(count($units)===$review['total_source_units'] && digital_grade_release(12), 'Complete grade technical coverage gate');
$sample=digital_lesson('l12-bdkh');
check_grade12($sample && ($sample['renderer']??'')!=='structured' && $sample['asset_path']==='/hoclieu/l12-bdkh/' && $sample['source_units']===['HG12.8','TQ12.6'],'Keep original climate sample renderer, ID and scope');
$key='l12-doi-moi-hoi-nhap';$entry=digital_lesson($key);$lesson=learning_data($key);
check_grade12($entry['topic_id']==='L12-doimoi' && $entry['source_units']===['HG12.2'], 'Independent renewal topic');
check_grade12($lesson['sources'][0]['pdf']===range(14,21), 'Exact source chapter range');
$dir=__DIR__.'/../public/hoclieu/'.$key.'/';
$manifest=json_decode(file_get_contents($dir.'crop-manifest.json'),true,512,JSON_THROW_ON_ERROR);
$bank=json_decode(file_get_contents($dir.'practice-bank.json'),true,512,JSON_THROW_ON_ERROR);
check_grade12($bank['questions']===$lesson['practice'] && count($bank['questions'])===5, 'Matching practice bank');
$blocks=[];$images=[];$ids=array_column($lesson['sections'],'id');
foreach($lesson['sections'] as $section)foreach($section['blocks'] as $block){
 $ids[]=$block['id'];$blocks[$block['id']]=$block;
 if($block['type']==='gallery')$images=array_merge($images,$block['items']);
 if($block['type']==='table')foreach($block['rows'] as $row)check_grade12(count($row)===count($block['head']),'Rectangular data table');
}
check_grade12(count($images)===6 && count($manifest['images'])===6,'Six source figures retained');
$paths=array_column($images,'path');check_grade12(count(array_unique($paths))===6 && in_array($lesson['hero']['path'],$paths,true),'Unique images and traced hero');
foreach($manifest['images'] as $im){
 check_grade12(in_array($im['path'],$paths,true),'Crop appears in lesson');
 $svg=file_get_contents($dir.$im['path']);check_grade12(preg_match('~data:image/jpeg;base64,([A-Za-z0-9+/=]+)~',$svg,$m)===1,'Embedded crop data');
 $size=getimagesizefromstring(base64_decode($m[1],true));check_grade12($size && $size[0]>150 && $size[1]>150,'Decoded crop dimensions');
 [$x0,$y0,$x1,$y1]=$im['bbox'];check_grade12($x1>$x0 && $y1>$y0 && ($x1-$x0)*($y1-$y0)<0.55*596*841,'Figure crop, not whole page');
}
foreach($lesson['coverage'] as $row)check_grade12($row['unit']==='HG12.2' && isset($blocks[$row['target']]),'Every source activity has a target');
foreach($lesson['practice'] as $quiz){
 $ids[]=$quiz['id'];check_grade12(learning_same_answer($quiz,$quiz['answer'])&&!learning_same_answer($quiz,null),'Correct and missing response checks');
 check_grade12(!empty($quiz['source'])&&!empty($quiz['explain']),'Sourced feedback');
 if(in_array($quiz['type'],['single','multiple'],true))foreach((array)$quiz['answer'] as $a)check_grade12(is_int($a)&&array_key_exists($a,$quiz['options']),'Valid answer option');
 else {check_grade12(count($quiz['items'])===count($quiz['answer']),'Complete response mapping');foreach($quiz['answer'] as $a)check_grade12($quiz['type']==='tf'?in_array($a,['true','false'],true):preg_match('/^\d+$/D',$a)===1&&(int)$a<count($quiz['choices']),'Valid mapped answer');}
}
check_grade12(count($ids)===count(array_unique($ids)),'Unique section, block and quiz IDs');
check_grade12(count(array_unique(array_column($lesson['practice'],'type')))===4,'Varied practice');
check_grade12(count($blocks['chi-tieu-kinh-te-nguon']['rows'])===4 && count($blocks['chi-tieu-xa-hoi-nguon']['rows'])===3,'Historical figures retained with scope');
check_grade12(isset($blocks['phong-van-doi-thay'],$blocks['tham-quan-du-an'],$blocks['bao-cao-mot-linh-vuc']),'Both applications and group report');
check_grade12(str_contains($lesson['assignment']['rubric'],'Giáo viên'),'Teacher evaluates open submission');
$payload=json_decode(learning_answer_payload(['text'=>'Báo cáo đổi mới','notes'=>['hieu-doi-moi'=>'Ý kiến thử']]),true,512,JSON_THROW_ON_ERROR);
check_grade12($payload['text']==='Báo cáo đổi mới','Vietnamese submission payload');
check_grade12(digital_page_key(['source_type'=>'nguon','grade_id'=>12],['title'=>$entry['title']])===null,'Original book route unchanged');
echo 'PASS grade 12 additional lesson: '.count($units).'/'.$review['total_source_units']." source units, sample preserved, technical coverage gate complete\n";
