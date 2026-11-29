<?php
require __DIR__.'/../inc/learning.php';
function g7check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$keys=['l7-lich-su-x-xvi','l7-tuc-ngu-ca-dao','l7-mua-dan-gian','l7-nha-o-truyen-thong','l7-le-hoi','l7-di-tich-danh-thang','l7-dan-cu-lao-dong','l7-kinh-te','l7-nghe-nghiep','l7-phong-chong-bao-luc','l7-an-toan-giao-thong','l7-truyen-thong-gia-dinh','l7-uong-nuoc-nho-nguon','l7-da-dang-sinh-hoc','l7-tai-nguyen-rung'];$questions=0;$photos=0;
foreach($keys as $key){
 $e=digital_lesson($key);g7check($e&&$e['grade']===7,'Registry');$l=learning_data($key);$ids=[];$images=[];
 foreach($l['sections']as $s)foreach($s['blocks']as $b){g7check(!isset($ids[$b['id']]),'Block collision');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['practice']as $q){$v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);g7check(learning_same_answer($q,$v),'Browser answer types');$questions++;}
 foreach($l['coverage']as $c)g7check(isset($ids[$c['target']]),'Coverage target');
 foreach($images as $path=>$i){g7check(is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$path)&&count($i['bbox'])===4,'Crop traced');$photos++;}
 g7check(isset($images[$l['hero']['path']]),'Hero');g7check(is_string($l['assignment']['rubric']),'Teacher rubric');g7check($l['review_status']==='pilot_test','Pilot status');
 g7check(digital_page_key(['source_type'=>'nguon','grade_id'=>7],['title'=>$e['title']])===null,'Original source remains');
}
$expected=array_merge(array_map(fn($i)=>'HG7.'.$i,range(1,10)),array_map(fn($i)=>'TQ7.'.$i,range(1,9)));$actual=[];
foreach($keys as $k)$actual=array_merge($actual,digital_lesson($k)['source_units']);sort($expected);sort($actual);g7check($expected===$actual,'All19 source units exactly once');
g7check(digital_grade_release(7)&&!digital_grade_release(10),'Release completeness');
$m=json_decode(file_get_contents(__DIR__.'/../inc/editorial/manifest.json'),true);$u=array_column($m['units'],null,'id');g7check(end($u['HG7.10']['segments'])['pdf']===74&&end($u['TQ7.9']['segments'])['pdf']===75,'Body excludes appendices');
echo "PASS grade7 pilot: 15 lessons, $photos figures, $questions questions; 19 source units; technical pilot only\n";
