<?php
require __DIR__.'/../inc/learning.php';
function g10check($ok,$m){if(!$ok)throw new RuntimeException($m);}
$keys=['l10-kien-truc-truyen-thong','l10-tieu-chi-phat-trien-kinh-te','l10-lao-dong-viec-lam','l10-di-tich-danh-thang','l10-van-hoc-dan-gian','l10-bao-ton-canh-quan','l10-nguon-luc-phat-trien','l10-nghe-nghiep-dia-phuong','l10-giao-duc-phap-luat'];$units=[];$photos=0;$questions=0;
foreach($keys as $key){
 $e=digital_lesson($key);$l=learning_data($key);g10check($e&&$e['grade']===10,'Registry grade');$units=array_merge($units,$e['source_units']);$ids=[];$images=[];
 foreach($l['sections']as $s)foreach($s['blocks']as $b){g10check(!isset($ids[$b['id']]),'Unique block');$ids[$b['id']]=true;foreach($b['items']??[]as $i)if(isset($i['path']))$images[$i['path']]=$i;}
 foreach($l['coverage']as $c)g10check(isset($ids[$c['target']]),'Activity trace');
 foreach($l['practice']as $q){$v=in_array($q['type'],['tf','match','order'])?array_map('strval',$q['answer']):($q['type']==='multiple'?array_map('intval',$q['answer']):(int)$q['answer']);g10check(learning_same_answer($q,$v),'Browser answer payload');if(isset($q['image']))g10check(isset($images[$q['image']]),'Image question trace');$questions++;}
 foreach($images as $i)g10check(count($i['bbox'])===4&&is_file(__DIR__.'/../public/hoclieu/'.$key.'/'.$i['path']),'Figure exists and has bbox');$photos+=count($images);
 g10check(isset($images[$l['hero']['path']])&&is_string($l['assignment']['rubric']),'Hero and teacher rubric');
 g10check(digital_page_key(['source_type'=>'nguon','grade_id'=>10],['title'=>$e['title']])===null,'Original preserved');
 $bs=[];foreach($l['sections']as $sec)foreach($sec['blocks']as $b)$bs[$b['id']]=$b;
 if($key==='l10-nghe-nghiep-dia-phuong'){g10check($l['sources'][0]['pdf']===range(50,66)&&$l['sources'][1]['pdf']===range(53,66),'Career source boundaries');g10check(count($bs['co-so-dao-tao']['rows'])===7&&count($bs['ke-hoach-mau']['rows'])===6,'Training programs and both sample plans');g10check(isset($bs['tu-hao-san-pham'],$bs['tu-hao-nghe'],$bs['ren-luyen-tq']),'Distinct source activities');}
 if($key==='l10-giao-duc-phap-luat'){g10check($l['sources'][0]['pdf']===range(67,75)&&$l['sources'][1]['pdf']===range(67,76),'Legal education source boundaries');g10check(str_contains($bs['doi-chieu-luat-2026']['text'],'01/03/2027'),'Effective date distinguished');g10check(isset($bs['khau-hieu-hg'],$bs['ke-hoach-hg'],$bs['ap-phich-tq'],$bs['dong-vai-hg'],$bs['dong-vai-tq']),'Distinct source activities');}
 if($key==='l10-nguon-luc-phat-trien'){g10check($l['sources'][0]['pdf']===range(36,44)&&$l['sources'][1]['pdf']===range(33,48),'Resource source boundaries');g10check(count($bs['fdi-tq']['rows'])===4&&count($bs['bang-doc-dan-cu']['rows'])===5,'Complete FDI and population series');g10check(isset($bs['tranh-luan-vai-tro'],$bs['doan-van-hg'],$bs['tim-hieu-tq']),'Source debate and applications');}
 if($key==='l10-bao-ton-canh-quan'){g10check($l['sources'][0]['pdf']===range(76,87)&&$l['sources'][1]['pdf']===range(77,84),'Exclude glossarycredits');g10check(isset($bs['doi-chieu-unesco'],$bs['doi-chieu-quy-hoach']),'Official evidenceblocks');g10check(count($bs['na-hang-so-loai']['rows'])===8,'All sourcegroup counts retained withlimits');}
 if($key==='l10-van-hoc-dan-gian'){g10check(count($l['coverage'])===26,'All literatureactivitytargets');g10check($l['sources'][0]['pdf']===range(21,35)&&$l['sources'][1]['pdf']===range(12,21),'Literaturefinalpages');$m=end($l['practice']);g10check($m['type']==='match'&&count($m['items'])===3&&count($m['choices'])===3,'Working matching schema');}
 if($key==='l10-di-tich-danh-thang'){g10check($l['sources'][0]['pdf']===range(5,20)&&$l['sources'][1]['pdf']===range(22,32),'Heritage finalactivities included');g10check(count($bs['danh-muc-hg']['rows'])===11,'All historical districtrows');g10check(str_contains($bs['lung-cu-moc']['text'],'2020'),'Printed chronologicalconflict explicit');g10check(isset($bs['du-an-gioi-thieu'],$bs['ke-hoach-truyen-thong'],$bs['poster-hg'],$bs['hoan-thanh-bang-tq']),'Project and sourceactivities retained');}
 if($key==='l10-lao-dong-viec-lam'){g10check(count($bs['bang-nghe']['rows'])===5,'Five occupation groups');g10check($bs['bang-nghe']['rows'][0][3]==='–','Missing notzero');g10check($bs['bang-gioi']['rows'][3][1]==='60,18','Source table value');g10check(str_contains($bs['sai-khac-ti-le']['text'],'60,3%'),'Paragraph conflict explicit');}
 if($key==='l10-kien-truc-truyen-thong'){g10check($l['sources'][0]['pdf']===range(5,11),'Architecture boundary');g10check(count($l['coverage'])===7,'All architecture activities');g10check(str_contains($bs['doi-chieu-dia-danh']['text'],'chia'),'Split locality not assigned speculatively');}
 if($key==='l10-tieu-chi-phat-trien-kinh-te'){g10check(count($bs['bang-so-sanh']['rows'])===8,'Seven historical provinces and national row');g10check($bs['bang-doc-bieu-do']['rows'][4][1]==='44,7','Chart label checked');g10check(count($bs['bang-quy-mo']['rows'])===5,'Five observed years, no fabricated2016');g10check(isset($bs['doi-chieu-khai-niem']),'Income versus product distinction');}
}
$expected=array_merge(array_map(fn($i)=>'HG10.'.$i,range(1,7)),array_map(fn($i)=>'TQ10.'.$i,range(1,8)));
sort($expected);sort($units);
g10check($units===$expected,'All 15 source units exactly once');
g10check($photos===110&&$questions===38,'Media and practice inventory');
g10check(digital_grade_release(10),'Complete grade 10 technical pilot routes from the combined book');
echo "PASS grade 10 technical pilot: 9 lessons, 15 units, 110 crops, 38 questions\n";
