<?php
require __DIR__.'/../inc/learning.php';
function economy_check(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
$cases=[['l12-cac-nganh-dich-vu','HG12.4',39,51,23],['l12-dinh-huong-kinh-te','HG12.5',52,60,17]];
foreach($cases as [$key,$unit,$start,$end,$coverage]){
 $e=digital_lesson($key);$d=learning_data($key);$dir=__DIR__.'/../public/hoclieu/'.$key.'/';economy_check($e['source_units']===[$unit]&&$d['sources'][0]['pdf']===range($start,$end),'Exact independent source unit');
 $blocks=[];$ids=array_column($d['sections'],'id');$images=[];
 foreach($d['sections'] as $s)foreach($s['blocks'] as $b){$blocks[$b['id']]=$b;$ids[]=$b['id'];if($b['type']==='gallery')$images=array_merge($images,$b['items']);if($b['type']==='table')foreach($b['rows'] as $row)economy_check(count($row)===count($b['head']),'Rectangular table');}
 $manifest=json_decode(file_get_contents($dir.'crop-manifest.json'),true,512,JSON_THROW_ON_ERROR);economy_check($manifest['images']===$images&&count($images)===5,'Five figure crops in reading order');
 foreach($images as $im){$svg=file_get_contents($dir.$im['path']);economy_check(preg_match('~data:image/jpeg;base64,([A-Za-z0-9+/=]+)~',$svg,$m)===1,'Crop payload');$sz=getimagesizefromstring(base64_decode($m[1],true));economy_check($sz&&min($sz[0],$sz[1])>150,'Decoded image');[$x0,$y0,$x1,$y1]=$im['bbox'];economy_check(($x1-$x0)*($y1-$y0)<0.55*596*841,'Not whole page');}
 economy_check(in_array($d['hero']['path'],array_column($images,'path'),true),'Hero source');
 economy_check(count($d['coverage'])===$coverage,'Source activity inventory');foreach($d['coverage'] as $c)economy_check($c['unit']===$unit&&isset($blocks[$c['target']]),'Valid activity destination');
 $bank=json_decode(file_get_contents($dir.'practice-bank.json'),true,512,JSON_THROW_ON_ERROR);economy_check($bank['questions']===$d['practice']&&count($d['practice'])===5,'Practice bank consistency');
 foreach($d['practice'] as $quiz){$ids[]=$quiz['id'];economy_check(learning_same_answer($quiz,$quiz['answer'])&&!learning_same_answer($quiz,null),'Correct/missing answers');economy_check(!empty($quiz['source'])&&!empty($quiz['explain']),'Feedback provenance');if(in_array($quiz['type'],['single','multiple'],true)){foreach((array)$quiz['answer'] as $a)economy_check(is_int($a)&&isset($quiz['options'][$a]),'Answer option bounds');}else{economy_check(count($quiz['items'])===count($quiz['answer']),'Mapped answer completeness');foreach($quiz['answer'] as $a)economy_check($quiz['type']==='tf'?in_array($a,['true','false'],true):preg_match('/^\d+$/D',$a)===1&&isset($quiz['choices'][(int)$a]),'Mapped answer valid');}}
 economy_check(count($ids)===count(array_unique($ids))&&count(array_unique(array_column($d['practice'],'type')))===4,'Unique IDs and practice types');
 economy_check(str_contains($d['assignment']['rubric'],'Giáo viên')&&str_contains($d['assignment']['rubric'],'Không AI tự chấm'),'Open answers teacher assessed');
 economy_check(digital_page_key(['source_type'=>'nguon','grade_id'=>12],['title'=>$e['title']])===null,'Source book unchanged');
 if($unit==='HG12.4'){
  economy_check(count($blocks['bang-co-cau']['rows'])===4&&$blocks['bang-co-cau']['rows'][3][1]==='6','Tax slice retained');
  economy_check($blocks['khach-bieu-do']['rows'][1][2]==='0,7'&&$blocks['khach-bieu-do']['rows'][3][2]==='0,71','Original conflicting labels retained');
  economy_check(isset($blocks['can-xac-minh-khach'],$blocks['co-so-nhan-luc'],$blocks['lang-du-lich-nguon'],$blocks['then-doi-chieu'],$blocks['cam-nhan-mon-an'],$blocks['tu-doi-chieu-nghe']),'Separate limitations and all activity branches');
  economy_check($images[4]['bbox'][1]>208,'Export chart excludes overlapping paragraph text');
 }else{
  economy_check($d['practice'][0]['choices'][(int)$d['practice'][0]['answer'][0]]==='Đường và dịch vụ logistics'&&$d['practice'][0]['choices'][(int)$d['practice'][0]['answer'][1]]==='Trải nghiệm nông sản, văn hóa với cộng đồng','Semantic answer mapping');
  foreach(['ho-so-quy-hoach','gdp-2024-doi-chieu','vi-du-xin-man','cau-hoi-doan','cau-hoi-trai-nghiem','tham-gia-tu-van','so-do-xu-huong','yeu-cau-mot-nghe','ke-hoach-nghe-ca-nhan'] as $id)economy_check(isset($blocks[$id]),'Retained scope/activity: '.$id);
 }
 echo "PASS $key source, crop, activity, answer and teacher submission checks\n";
}
economy_check(digital_grade_release(12),'Complete grade technical coverage gate');
