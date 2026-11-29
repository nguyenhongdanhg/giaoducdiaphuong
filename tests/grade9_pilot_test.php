<?php
require __DIR__.'/../inc/learning.php';
function g9check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$keys=['l9-ngon-ngu-dan-toc','l9-di-san-phi-vat-the','l9-thuong-mai-giao-thong-du-lich','l9-cong-nghiep-che-bien-go','l9-co-so-dao-tao-huong-nghiep','l9-doan-ket-doi-song-van-hoa','l9-tri-an-nguoi-co-cong','l9-phong-chong-mua-ban-nguoi','l9-bao-ve-moi-truong','l9-dan-cu-lao-dong-do-thi','l9-dia-li-kinh-te','l9-van-hoc-hien-dai','l9-lich-su-que-huong'];$units=[];$photos=0;$questions=0;
foreach($keys as $key){
 $e=digital_lesson($key);$l=learning_data($key);g9check($e&&$e['grade']===9,'Registry grade');$units=array_merge($units,$e['source_units']);$ids=[];$images=[];
 foreach($l['sections']as $s)foreach($s['blocks']as $b){g9check(!isset($ids[$b['id']]),'Unique block');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['coverage']as $c)g9check(isset($ids[$c['target']]),'Source activity target');
 foreach($l['practice']as $q){$v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);g9check(learning_same_answer($q,$v),'Browser answer payload');if(isset($q['image']))g9check(isset($images[$q['image']]),'Traced quiz image');$questions++;}
 foreach($images as $i)g9check(count($i['bbox'])===4&&is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$i['path']),'Crop trace');$photos+=count($images);
 g9check(isset($images[$l['hero']['path']])&&is_string($l['assignment']['rubric']),'Hero and teacher rubric');
 g9check(digital_page_key(['source_type'=>'nguon','grade_id'=>9],['title'=>$e['title']])===null,'Original preserved');
 if($key==='l9-ngon-ngu-dan-toc'){
  g9check($l['sources'][0]['pdf']===range(6,14)&&$l['sources'][0]['pages']==='5–13','Language page mapping');
  g9check(count($l['coverage'])===6,'Language activities retained');
 }
 if($key==='l9-di-san-phi-vat-the'){
  g9check($l['sources'][0]['pdf']===range(15,21)&&$l['sources'][0]['pages']==='14–20','Heritage page mapping');
  $txt=json_encode($l,JSON_UNESCAPED_UNICODE);g9check(str_contains($txt,'Thọ Vực')&&!str_contains($l['title'],'Tọ Vực'),'Scan-corrected name');
  g9check(count($l['coverage'])===8,'Heritage activities retained');
 }
 if($key==='l9-thuong-mai-giao-thong-du-lich'){
  $bs=[];foreach($l['sections']as $sec)foreach($sec['blocks']as $b)$bs[$b['id']]=$b;
  g9check($bs['ban-le']['rows'][1][1]==='17.565,3','Retail2019 scan value');
  g9check(count($bs['khach-du-lich']['head'])===7&&!in_array('2022',$bs['khach-du-lich']['head'],true),'Missing tourism2022 not fabricated');
 }
 if($key==='l9-cong-nghiep-che-bien-go'){
  $bs=[];foreach($l['sections']as $sec)foreach($sec['blocks']as $b)$bs[$b['id']]=$b;
  g9check($bs['bang-san-xuat']['rows'][2][4]==='1.953,4','Printed period mean preserved');
  g9check(count($bs['bang-so-sanh']['rows'])===11,'Ten historical provinces and printed total retained');
 }

 if($key==='l9-co-so-dao-tao-huong-nghiep'){
  g9check($l['sources'][0]['pdf']===range(66,73),'HG career includes final evaluation/application page73');
  $bs=[];foreach($l['sections']as $sec)foreach($sec['blocks']as $b)$bs[$b['id']]=$b;
  g9check(count($bs['lien-ket-hg']['rows'])===6,'Six source partner programs retained');
  g9check(str_contains($bs['kiem-dem-tq']['text'],'14'),'Source institutional count conflict explicitly retained');
  g9check(isset($bs['bao-cao-trai-nghiem'],$bs['danh-gia-ho-so'],$bs['lua-chon-ca-nhan']),'Open report/evaluation/application retained');
 }

 if($key==='l9-dia-li-kinh-te'){
  $bs=[];foreach($l['sections']as $sec)foreach($sec['blocks']as $b)$bs[$b['id']]=$b;
  g9check(count($bs['dien-tich-ngo']['rows'])===12,'All eleven old localities plus maize total');
  g9check($bs['khoang-san-san-luong']['rows'][1][1]==='152.562','Fired iron2015 read from scan');
  g9check($bs['rung-trong-moi']['rows'][0][1]==='15.073,4','Forest newplanting2015 scan value');
  g9check(!in_array('2019',$bs['co-cau']['head'],true),'No invented missing chart label');
 }

}
$expected=array_merge(array_map(fn($i)=>'HG9.'.$i,range(1,8)),array_map(fn($i)=>'TQ9.'.$i,range(1,9)));sort($units);sort($expected);g9check($units===$expected,'All17 source units exactly once');g9check($photos===139&&$questions===56,'Media and question inventory');g9check(digital_grade_release(9)&&!digital_grade_release(10),'Only complete grade released');$h=learning_data('l9-lich-su-que-huong');g9check($h['sources'][2]['pdf']===range(22,35)&&$h['sources'][3]['pdf']===range(36,43),'Actual history boundaries include final application pages');g9check(count($h['coverage'])===30,'History activity trace');echo "PASS grade9 technical pilot:17 units,139 crops,56 questions;grade10 remains gated\n";
