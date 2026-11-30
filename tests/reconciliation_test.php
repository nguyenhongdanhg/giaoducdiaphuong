<?php
require __DIR__.'/../inc/reconciliation.php';
function check(bool $ok,string $label):void {if(!$ok)throw new RuntimeException('FAIL '.$label);echo 'PASS '.$label.PHP_EOL;}
$cat=reconciliation_catalog();check(count($cat['sources'])===24,'24 authoritative books');check(count($cat['units'])===190,'190 inventoried source topics');check(count($cat['groups'])===133,'133 proposed same-grade groups');
$units=reconciliation_index($cat['units']);$assigned=[];$sources=reconciliation_index($cat['sources'],'key');
foreach($cat['groups'] as $group){foreach($group['units'] as $uid){check(isset($units[$uid])&&$units[$uid]['grade']===$group['grade'],'source assigned within its own grade');$assigned[]=$uid;}$blocks=reconciliation_draft_blocks($group);check($blocks[0]['type']==='title','draft title exists');}
check(count($assigned)===190&&count(array_unique($assigned))===190,'no source topic omitted or silently repeated');
foreach($units as $u){check($u['pdf_start']>=1&&$u['pdf_end']>=$u['pdf_start']&&$u['pdf_end']<=$sources[$u['source']]['pages'],'source bounds within supplied PDF');}
check(reconciliation_source_image('HG1',3)==='/assets/tham-khao/hg1/p-03.jpg','two-digit source filename');
foreach(['HG11','TQ8'] as $source){
    $path=reconciliation_source_image($source,7);
    check(str_ends_with($path,'/p-007.jpg')&&is_file(__DIR__.'/..'.$path),'three-digit source filename for '.$source);
}
try{reconciliation_source_image('../HG1',1);throw new RuntimeException('path validation failed');}catch(InvalidArgumentException $e){echo 'PASS path validation'.PHP_EOL;}
$g=8;$gradeUnits=reconciliation_grade_units($g);$book=['grade_id'=>$g,'source_type'=>'hop_nhat'];$p=['id'=>1,'grade_id'=>$g,'title'=>'Bài đã biên tập','content'=>'[{"type":"paragraph","text":"Nội dung bài học đã biên tập và đối chiếu đủ với tài liệu nguồn."}]','needs_review'=>0];$pages=[1=>$p];$r=['catalog_hash'=>reconciliation_catalog_hash(),'units'=>[]];
check(count(reconciliation_gate($book,[$p],$r))>0,'missing topics block acceptance');
foreach($gradeUnits as $u)$r['units'][$u['id']]=['catalog_hash'=>reconciliation_catalog_hash(),'page_id'=>1,'treatment'=>'integrated','note'=>'Giữ tại mục II, đối chiếu đầy đủ nguồn.','hash'=>reconciliation_page_hash($p),'checks'=>array_fill_keys(['text','media','activities','administration'],true)];
check(!reconciliation_gate($book,[$p],$r),'complete current records pass');
$empty=$p;$empty['content']='[]';$emptyReview=$r;foreach($emptyReview['units'] as &$x)$x['hash']=reconciliation_page_hash($empty);unset($x);check(count(reconciliation_gate($book,[$empty],$emptyReview))>0,'empty or image-only lesson cannot be approved despite checked boxes');

$changed=$p;$changed['content']='[{"type":"paragraph","text":"Bản mới"}]';check(count(reconciliation_gate($book,[$changed],$r))>0,'content edits invalidate previous acceptance');
$wrong=$p;$wrong['grade_id']=9;check(!reconciliation_record_valid($gradeUnits[0],$r['units'][$gradeUnits[0]['id']],[1=>$wrong]),'wrong-grade mapping rejected');
$rec=$r['units'][$gradeUnits[0]['id']];$rec['checks']['media']=false;check(!reconciliation_record_valid($gradeUnits[0],$rec,$pages),'missing image check rejected');
$rec['checks']['media']=true;$rec['note']='';check(!reconciliation_record_valid($gradeUnits[0],$rec,$pages),'unexplained deduplication or annotation rejected');
$pending=$p;$pending['needs_review']=1;check(count(reconciliation_gate($book,[$pending],$r))>0,'unresolved lesson blocks acceptance');
$scan=$p;$scan['content']='BẢN ĐỐI CHIẾU ĐANG BIÊN TẬP';foreach($r['units'] as &$rec)$rec['hash']=reconciliation_page_hash($scan);unset($rec);check(count(reconciliation_gate($book,[$scan],$r))>0,'facsimile reference draft cannot be approved as finished prose');
check(!reconciliation_gate(['source_type'=>'nguon'],[],[]),'original books remain available outside merged-book gate');
$old=$r;$old['catalog_hash']='old';check(count(reconciliation_gate($book,[$p],$old))>0,'changed catalogue requires recheck');
echo 'ALL RECONCILIATION TESTS PASSED'.PHP_EOL;
