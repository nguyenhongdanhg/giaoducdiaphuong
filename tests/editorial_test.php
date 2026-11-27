<?php
require __DIR__.'/../inc/learning.php';
function must($ok,$message){if(!$ok)throw new RuntimeException($message);}
$l=learning_data('l1-dan-lat');
must(count($l['coverage'])===16,'Every numbered source activity accounted for');
$ids=[];$images=[];foreach($l['sections'] as $s)foreach($s['blocks'] as $b){must(!isset($ids[$b['id']]),'Unique block IDs');$ids[$b['id']]=true;foreach($b['items']??[] as $image)if(is_array($image)&&isset($image['path']))$images[$image['path']]=true;}
foreach($l['practice'] as $q){$ids[$q['id']]=true;must(learning_same_answer($q,$q['answer']),'Server answer grading '.$q['id']);}
foreach($l['coverage'] as $c)must(isset($ids[$c['target']]),'Coverage destination exists');
must(count($images)===30,'Every crop used');
foreach(array_keys($images) as $image)must(is_file(__DIR__.'/../public/hoclieu/l1-dan-lat/'.$image),'Crop exists');
must(digital_page_topic(['source_type'=>'hop_nhat','grade_id'=>1],['title'=>'Làng nghề truyền thống'])==='L1-lang-nghe','Common topic routing');
must(digital_page_key(['source_type'=>'hop_nhat','grade_id'=>1],['title'=>'Làng nghề truyền thống'])===null,'Never select first child for whole topic');
must(digital_page_key(['source_type'=>'hop_nhat','grade_id'=>1],['title'=>'Nghề đan lát'])==='l1-dan-lat','Child article routing');
must(digital_page_key(['source_type'=>'nguon','grade_id'=>1],['title'=>'Nghề đan lát'])===null,'Original references unchanged');
must(digital_page_key(['source_type'=>'hop_nhat','grade_id'=>2],['title'=>'Nghề đan lát'])===null,'Do not replace another grade');
$arts=learning_data('l1-nghe-thuat');must(count($arts['coverage'])===20,'Arts source activity/subquestion coverage');$artsIds=[];$artsImages=[];foreach($arts['sections'] as $section)foreach($section['blocks'] as $b){$artsIds[$b['id']]=true;foreach($b['items']??[] as $image)if(is_array($image)&&isset($image['path']))$artsImages[$image['path']]=true;}foreach($arts['practice'] as $q){$artsIds[$q['id']]=true;must(learning_same_answer($q,$q['answer']),'Arts answer key');}foreach($arts['coverage'] as $c)must(isset($artsIds[$c['target']]),'Arts destination');must(count($artsImages)===24,'All arts crops used');foreach(array_keys($artsImages) as $image)must(is_file(__DIR__.'/../public/hoclieu/l1-nghe-thuat/'.$image),'Arts crop exists');must(digital_page_key(['source_type'=>'nguon','grade_id'=>1],['title'=>'Nghệ thuật truyền thống'])===null,'Arts original preserved');
$visit=learning_data('l1-tham-quan');must(count($visit['coverage'])===13,'Visit source actions');$visitIds=[];$visitImages=[];foreach($visit['sections'] as $section)foreach($section['blocks'] as $b){$visitIds[$b['id']]=true;foreach($b['items']??[] as $image)if(is_array($image)&&isset($image['path']))$visitImages[$image['path']]=true;}foreach($visit['coverage'] as $c)must(isset($visitIds[$c['target']]),'Visit destination');must(count($visitImages)===15,'All visit crops used');foreach($visit['practice'] as $q)must(learning_same_answer($q,$q['answer']),'Visit answer key');
$m=json_decode(file_get_contents(__DIR__.'/../inc/editorial/manifest.json'),true);
must($m['counts']===['sources'=>24,'groups'=>133,'units'=>190],'Whole corpus inventory');
foreach($m['groups'] as $group)must($group['status']==='pending','Never auto-accept extraction');
$units=array_column($m['units'],null,'id');
must($units['HG1.1']['segments'][0]===['pdf'=>3,'side'=>'R'],'Exclude preface on shared spread');
must(end($units['HG1.8']['segments'])===['pdf'=>24,'side'=>''],'Exclude publisher credits');
must(end($units['TQ1.7']['segments'])===['pdf'=>38,'side'=>''],'Exclude glossary/credits');
$private=getenv('GDDP_EDITORIAL_SOURCE_DIR');if($private)foreach($m['sources'] as $source){$data=json_decode(file_get_contents(rtrim($private,'/').'/'.$source['key'].'.json'),true);must(count($data['pages'])===$source['pages'],'All pages preserved');if(in_array($source['key'],['TQ3','TQ4','TQ5','HG7','HG8','TQ8','HG9','TQ11'],true))foreach($data['pages'] as $p)must($p['method']==='ocr-unverified'&&$p['confidence']!==null,'OCR remains unverified');}
echo "PASS coverage, crop references, routing, corpus completeness and unverified OCR guards\n";
