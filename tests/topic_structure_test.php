<?php
require __DIR__.'/../inc/digital_lessons.php';
function expect_topic($condition,$message){if(!$condition)throw new RuntimeException($message);}
$t=json_decode(file_get_contents(__DIR__.'/../inc/lessons/topics.json'),true);
$m=json_decode(file_get_contents(__DIR__.'/../inc/editorial/manifest.json'),true);
$groups=array_column($m['groups'],null,'id');$seen=[];$sourceGroups=[];
foreach($t['plans'] as $p){
 expect_topic(!isset($seen[$p['group']]),'Duplicate group plan');$seen[$p['group']]=true;
 $expected=[];$topic=digital_topic($p['topic_id']);
 foreach($p['merged_groups']??[$p['group']] as $sourceGroup){
  expect_topic(isset($groups[$sourceGroup])&&!isset($sourceGroups[$sourceGroup]),'Source group exactly once');$sourceGroups[$sourceGroup]=true;
  expect_topic($topic['grade']===$groups[$sourceGroup]['grade'],'No cross-grade grouping');$expected=array_merge($expected,$groups[$sourceGroup]['units']);
 }
 expect_topic($p['source_units']===$expected,'Source units preserved');
 expect_topic($p['status']==='awaiting_editorial_review','Metadata never implies acceptance');
}
expect_topic(count($sourceGroups)===count($groups)&&count($sourceGroups)===133,'Every original source group retained through explicit mapping');
foreach(digital_lessons() as $l){$topic=digital_topic($l['topic_id']);expect_topic($topic&&$topic['grade']===$l['grade'],'Published lesson has correct parent');expect_topic(in_array($l['group'],$topic['groups'],true),'Group belongs to parent');}
$invalid=digital_lesson('l1-dan-lat');$invalid['grade']=2;expect_topic(!digital_lesson_structure_valid($invalid),'Reject wrong grade');$invalid=digital_lesson('l1-dan-lat');$invalid['source_units']=['HG2.6'];expect_topic(!digital_lesson_structure_valid($invalid),'Reject source from another grade');
$b=['source_type'=>'hop_nhat','grade_id'=>1];
expect_topic(digital_page_topic($b,['title'=>'LÀNG NGHỀ TRUYỀN THỐNG'])==='L1-lang-nghe','Parent heading opens topic');
expect_topic(digital_page_key($b,['title'=>'Làng nghề truyền thống'])===null,'Parent never selects first child');
expect_topic(digital_page_key($b,['title'=>'Nghề đan lát'])==='l1-dan-lat','Specific child is preserved');
expect_topic(digital_page_topic(['source_type'=>'nguon','grade_id'=>1],['title'=>'Làng nghề truyền thống'])===null,'Source reader untouched');
expect_topic(count(digital_topic('L2-trai-nghiem')['groups'])===2,'Distinct experience groups retained under common topic');
expect_topic(digital_page_topic(['source_type'=>'hop_nhat','grade_id'=>10],['title'=>'Làng nghề truyền thống'])===null,'Unready grade is not redirected');
echo "PASS common topics, distinct child groups, 133 original source groups and original reader protection\n";
