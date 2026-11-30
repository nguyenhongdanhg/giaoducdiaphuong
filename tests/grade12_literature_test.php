<?php
require __DIR__.'/../inc/learning.php';
function literary_check(bool $ok,string $msg): void {if(!$ok)throw new RuntimeException($msg);}
$key='l12-van-hoc-hien-dai';$e=digital_lesson($key);$d=learning_data($key);$dir=__DIR__.'/../public/hoclieu/'.$key.'/';
literary_check($e['source_units']===['HG12.3','TQ12.1']&&$e['topic_id']==='L12-vanhoc','Same-grade pair and common topic');
literary_check($d['sources'][0]['pdf']===range(22,38)&&$d['sources'][1]['pdf']===range(6,24),'Correct source boundaries, no glossary/credits');
$blocks=[];$ids=array_column($d['sections'],'id');$images=[];
foreach($d['sections'] as $s)foreach($s['blocks'] as $b){$blocks[$b['id']]=$b;$ids[]=$b['id'];if($b['type']==='gallery')$images=array_merge($images,$b['items']);if($b['type']==='table')foreach($b['rows'] as $r)literary_check(count($r)===count($b['head']),'Table shape');}
foreach(['truyen-cau-','tho-da-cau-','bong-benh-cau-'] as $prefix)for($i=1;$i<=6;$i++)literary_check(($blocks[$prefix.$i]['type']??null)==='question','All open reading tasks retained');
foreach(['khoi-dong-kwl','hoan-thanh-kwl','tho-thieu-nhi','dang-nui-doc-them','nhat-ki-doc','bao-cao-hg','quy-trinh-bao-cao','so-do-tien-trinh','so-do-bong-benh','lich-su-van-hoc'] as $id)literary_check(isset($blocks[$id]),'Required source activity: '.$id);
literary_check(count($blocks['tq-ki']['rows'])===9,'Nine distinct memoir/reportage entries');
literary_check(str_contains($blocks['tq-ki']['rows'][1][1],'Song Hào kể, Hồ Phương ghi'),'Narrator/recorder attribution');
literary_check(str_contains($blocks['mai-lieu-nam-xuat-ban']['text'],'2009')&&str_contains($blocks['mai-lieu-nam-xuat-ban']['text'],'2005'),'Conflicting publication dates visible');
foreach($d['coverage'] as $c)literary_check(in_array($c['unit'],$e['source_units'],true)&&isset($blocks[$c['target']]),'Valid source activity target');
$manifest=json_decode(file_get_contents($dir.'crop-manifest.json'),true,512,JSON_THROW_ON_ERROR);
literary_check(count($images)===3&&$manifest['images']===$images,'Full figure inventory and manifest equality');
foreach($images as $im){$svg=file_get_contents($dir.$im['path']);literary_check(preg_match('~data:image/jpeg;base64,([A-Za-z0-9+/=]+)~',$svg,$m)===1,'Embedded crop');$size=getimagesizefromstring(base64_decode($m[1],true));literary_check($size&&min($size[0],$size[1])>150,'Decode image payload');[$x0,$y0,$x1,$y1]=$im['bbox'];literary_check(($x1-$x0)*($y1-$y0)<0.55*596*841,'No whole-page image');}
literary_check(in_array($d['hero']['path'],array_column($images,'path'),true),'Traced hero');
$bank=json_decode(file_get_contents($dir.'practice-bank.json'),true,512,JSON_THROW_ON_ERROR);literary_check($bank['questions']===$d['practice'],'Bank matches lesson');
foreach($d['practice'] as $quiz){$ids[]=$quiz['id'];literary_check(learning_same_answer($quiz,$quiz['answer'])&&!learning_same_answer($quiz,null),'Answer handling');literary_check(!empty($quiz['source'])&&!empty($quiz['explain']),'Feedback and source');
 if(in_array($quiz['type'],['single','multiple'],true))foreach((array)$quiz['answer'] as $a)literary_check(is_int($a)&&isset($quiz['options'][$a]),'Option bounds');
 else {literary_check(count($quiz['items'])===count($quiz['answer']),'Complete mapped answers');foreach($quiz['answer'] as $a)literary_check($quiz['type']==='tf'?in_array($a,['true','false'],true):preg_match('/^\d+$/D',$a)===1&&isset($quiz['choices'][(int)$a]),'Mapped answer bounds');}
 literary_check(!str_contains($quiz['q'],'xuất bản năm nào')&&!str_contains($quiz['q'],'Đường lên cánh'),'Unresolved items excluded from recall keys');
}
literary_check(count($ids)===count(array_unique($ids))&&count(array_unique(array_column($d['practice'],'type')))>=4,'IDs and varied practice');
literary_check(str_contains($d['assignment']['rubric'],'Giáo viên')&&str_contains($d['assignment']['rubric'],'không AI tự chấm'),'Open submission teacher assessed');
$payload=json_decode(learning_answer_payload(['text'=>'So sánh mạch cảm xúc','notes'=>['truyen-cau-1'=>'Điểm nhìn Lìn']]),true,512,JSON_THROW_ON_ERROR);literary_check($payload['text']==='So sánh mạch cảm xúc','Vietnamese submission payload');
literary_check(digital_page_key(['source_type'=>'nguon','grade_id'=>12],['title'=>$e['title']])===null,'Source book routing preserved');
echo "PASS grade12 literature: 2 units, 3 source crops, 18 reading questions, 47 activity mappings, varied practice and teacher submission\n";
