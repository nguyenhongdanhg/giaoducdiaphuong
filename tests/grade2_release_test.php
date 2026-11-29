<?php
require __DIR__.'/../inc/learning.php';
function check_g2(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
$expected=['l2-nha-o'=>[20,13],'l2-le-hoi'=>[15,13],'l2-nghe-thuat-khen'=>[4,6],'l2-ruong-bac-thang'=>[4,6],'l2-dong-tien'=>[7,7],'l2-pho-co'=>[7,8],'l2-cham-bac-giay-ban'=>[14,6],'l2-det-tho-cam'=>[11,6],'l2-trang-phuc-dao-do'=>[11,9],'l2-que-huong'=>[25,16],'l2-trai-nghiem-nghe'=>[4,5],'l2-trai-nghiem-nghe-thuat'=>[4,4]];
$allUnits=[];$practiceCount=0;
foreach($expected as $key=>$counts){
 $entry=digital_lesson($key);check_g2($entry!==null&&$entry['grade']===2,'Grade and topic '.$key);$allUnits=array_merge($allUnits,$entry['source_units']);
 $l=learning_data($key);$ids=[];$images=[];
 foreach($l['sections'] as $s)foreach($s['blocks'] as $b){check_g2(!isset($ids[$b['id']]),'Unique block ID');$ids[$b['id']]=true;foreach($b['items']??[] as $image)if(isset($image['path']))$images[$image['path']]=true;}
 foreach($l['practice'] as $q){check_g2(!isset($ids[$q['id']]),'Practice ID collision');$ids[$q['id']]=true;check_g2(learning_same_answer($q,$q['answer']),'Server answer key '.$q['id']);$practiceCount++;}
 check_g2(count($images)===$counts[0]&&count($l['coverage'])===$counts[1],'Expected crop/activity counts '.$key);
 foreach($l['coverage'] as $row)check_g2(isset($ids[$row['target']]),'Every source activity has a block or practice target');
 foreach(array_keys($images) as $path)check_g2(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$path),'Crop file exists');
 check_g2(count($l['hero'])>0&&isset($images[$l['hero']['path']]),'Hero belongs to lesson');
 check_g2(digital_page_key(['source_type'=>'nguon','grade_id'=>2],['title'=>$entry['title']])===null,'Original reference stays unchanged');
}
check_g2(count($allUnits)===15&&count(array_unique($allUnits))===15,'Exactly 15 HG2/TQ2 units, no dropped or duplicate sources');
check_g2(digital_grade_release(2)&&!digital_grade_release(10),'Only the completed technical pilot batch is routed');
check_g2(count(digital_topic_lessons('L2-canhdep'))===2,'Landscapes retain two separate lessons');
check_g2(count(digital_topic_lessons('L2-lang-nghe'))===2,'Craft topic keeps separate crafts');
$l=learning_data('l2-pho-co');$blocks=[];foreach($l['sections'] as $s)foreach($s['blocks'] as $b)$blocks[$b['id']]=$b;
check_g2(str_contains($blocks['moc-nam-sach']['text'],'2019')&&str_contains($blocks['moc-nam-doi-chieu']['text'],'16/11/2009'),'Conflicting source date traced explicitly');
foreach($l['practice'] as $q)check_g2(!str_contains($q['q'],'năm nào'),'No automatic grading of conflicting year');
$m=json_decode(file_get_contents(__DIR__.'/../inc/editorial/manifest.json'),true);$units=array_column($m['units'],null,'id');check_g2(end($units['HG2.8']['segments'])['pdf']===37&&end($units['TQ2.7']['segments'])['pdf']===39,'No glossary or credits imported as lesson');
echo "PASS 12 grade-two pilots, 15 source units, 126 crops, ".$practiceCount." practices and discrepancy trace\n";
