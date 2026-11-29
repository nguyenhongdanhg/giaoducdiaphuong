<?php
require __DIR__.'/../inc/learning.php';
function g8check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$keys=['l8-nhac-cu-truyen-thong','l8-phong-tuc-tap-quan','l8-hoa-van-trang-phuc','l8-lich-su-the-ki-xvi-1918','l8-nhan-vat-lich-su','l8-ca-khuc-que-huong','l8-tu-nhien-tai-nguyen','l8-truyen-thong-du-lich','l8-nong-lam-thuy-san','l8-cong-nghiep','l8-cay-lau-nam-trai-nghiem','l8-lao-dong-dao-tao','l8-phong-tranh-te-nan','l8-truyen-thong-doan-ket','l8-khi-hau-thien-tai','l8-bao-ve-moi-truong'];$units=[];$photos=0;$questions=0;
foreach($keys as $key){
 $e=digital_lesson($key);$l=learning_data($key);g8check($e['grade']===8,'Registry');$units=array_merge($units,$e['source_units']);$ids=[];$images=[];
 foreach($l['sections']as $s)foreach($s['blocks']as $b){g8check(!isset($ids[$b['id']]),'Unique block');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['coverage']as $c)g8check(isset($ids[$c['target']]),'Coverage target');
 foreach($l['practice']as $q){$v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);g8check(learning_same_answer($q,$v),'Browser payload type');if(isset($q['image']))g8check(isset($images[$q['image']]),'Image question traced');$questions++;}
 foreach($images as $i)g8check(count($i['bbox'])===4&&is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$i['path']),'Crop trace');$photos+=count($images);
 g8check(isset($images[$l['hero']['path']]),'Hero trace');g8check(is_string($l['assignment']['rubric']),'Teacher rubric');g8check(digital_page_key(['source_type'=>'nguon','grade_id'=>8],['title'=>$e['title']])===null,'Original preserved');
 if($key==='l8-nhac-cu-truyen-thong')g8check($l['sources'][0]['pages']==='5–12'&&$l['sources'][0]['pdf']===range(8,15),'Printed PDF mapping');
 if($key==='l8-phong-tuc-tap-quan')g8check($l['sources'][0]['pages']==='12–17'&&$l['sources'][0]['pdf']===range(12,17),'HG page mapping');
if($key==='l8-hoa-van-trang-phuc')g8check($l['sources'][0]['pages']==='13–21'&&$l['sources'][0]['pdf']===range(16,24),'Dress chapter mapping');
if($key==='l8-hoa-van-trang-phuc')g8check(count($l['coverage'])===7,'Dress activities mapped');

 if($key==='l8-nong-lam-thuy-san'){
  $blocks=[];foreach($l['sections']as $sec)foreach($sec['blocks']as $b)$blocks[$b['id']]=$b;
  g8check($blocks['bang-51']['rows'][0][4]==='62,3','Cereal2018 scan correction');
  g8check($blocks['bang-53']['rows'][1][2]==='33,5','Cattle2017 scan correction');
  g8check($l['sources'][0]['pages']==='41–52'&&$l['sources'][0]['pdf']===range(44,55),'Agriculture mapping');
 }
 if($key==='l8-truyen-thong-du-lich'){
  foreach($l['sections']as $sec)foreach($sec['blocks']as $b)if($b['id']==='danh-muc-tham-khao')g8check(count($b['rows'])===31,'Complete directory');
 }

 if($key==='l8-cay-lau-nam-trai-nghiem'){
  $bs=[];foreach($l['sections']as $sec)foreach($sec['blocks']as $b)$bs[$b['id']]=$b;
  g8check($bs['bang-buoi']['rows'][0][2]==='1,9','Pomelo2019 scan value');
  g8check(count($l['sources'])===2&&count($images)===16,'Merged scopes retain figures');
 }

 if($key==='l8-lao-dong-dao-tao'){
  g8check(count($images)===13&&$l['sources'][0]['pages']==='68–74','Labour source photos and page mapping');
  foreach($l['sections']as $sec)foreach($sec['blocks']as $b)if($b['id']==='so-lieu')g8check($b['rows'][0][1]==='379.000 người','Historical labour force');
 }
 if($key==='l8-phong-tranh-te-nan'){
  g8check(count($images)===4&&count($l['coverage'])===10,'Social figures and source activities');
  $all=json_encode($l,JSON_UNESCAPED_UNICODE);g8check(str_contains($all,'417')&&str_contains($all,'776'),'Unresolved source discrepancy visible');
 }

 if($key==='l8-khi-hau-thien-tai'){
  $bs=[];foreach($l['sections']as $sec)foreach($sec['blocks']as $b)$bs[$b['id']]=$b;
  g8check($l['sources'][1]['pdf']===range(86,95),'TQ final chapter excludes glossary and credits');
  g8check($bs['bang-nang-mua']['rows'][10][4]==='315,5','October2021 rainfall scan');
  g8check(str_contains($bs['bang-khi-hau-hg']['rows'][5][0],'2022'),'Conflicting final period preserved');
 }
 if($key==='l8-bao-ve-moi-truong')g8check($l['sources'][0]['pdf']===range(71,75),'HG final chapter excludes publication page');

}
g8check($photos===151&&$questions===59,'Exact selected media and question inventory');

$expected=array_merge(array_map(fn($i)=>'HG8.'.$i,range(1,10)),array_map(fn($i)=>'TQ8.'.$i,range(1,10)));sort($units);sort($expected);g8check($units===$expected,'Exact20 source units once');g8check(digital_grade_release(8)&&!digital_grade_release(10),'Release completeness');echo "PASS grade8 technical pilot:20 units,$photos crops,$questions questions;grade10 remains gated\n";
