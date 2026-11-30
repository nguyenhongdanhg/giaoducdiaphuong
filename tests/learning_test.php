<?php
require __DIR__.'/../inc/learning.php';
function check($c,$m){if(!$c)throw new RuntimeException($m);}
check(digital_page_key(['source_type'=>'nguon','grade_id'=>12],['title'=>'Biến đổi khí hậu'])===null,'Never replace source HTML');
check(digital_page_key(['source_type'=>'hop_nhat','grade_id'=>11],['title'=>'Biến đổi khí hậu'])===null,'No cross grade replacement');
check(digital_page_topic(['source_type'=>'hop_nhat','grade_id'=>12],['title'=>'Biến đổi khí hậu và phòng, chống thiên tai'])==='L12-moi-truong','Topic routing');
check(digital_page_key(['source_type'=>'hop_nhat','grade_id'=>12],['title'=>'Ứng phó với biến đổi khí hậu'])==='l12-bdkh','Child lesson routing');
check(learning_same_answer(['type'=>'multiple','answer'=>[0,2,3]],[3,0,2]),'Multiple order');
check(!learning_same_answer(['type'=>'multiple','answer'=>[0,2,3]],[0,2]),'Missing choice');
check(!learning_same_answer(['type'=>'single','answer'=>0],'0'),'Strict type');
check(learning_same_answer(['type'=>'tf','answer'=>['true','false']],['true','false']),'TF');
check(!learning_same_answer(['type'=>'match','answer'=>['1','2','0']],['2','1','0']),'Matching');
check(json_decode(learning_answer_payload(['text'=>'Bài làm','notes'=>['x'=>'Ý kiến']]),true)['text']==='Bài làm','Unicode');
try{learning_answer_payload(['text'=>str_repeat('a',30001)]);throw new Exception('Guard failed');}catch(RuntimeException $e){check($e->getCode()===422,'Length');}
try{learning_answer_payload(['notes'=>['x'=>['injected']]]);throw new Exception('Guard failed');}catch(RuntimeException $e){check($e->getCode()===422,'Structure');}
check(count(learning_data('l12-bdkh')['sections'])===7,'Sections');check(strlen(learning_version('l12-bdkh'))===64,'Version');
check((learning_practice_bank('l12-bdkh')[0]['id']??null)==='q1','Legacy list practice bank');
check((learning_practice_bank('l10-nguon-luc-phat-trien')[0]['id']??null)==='quiz-phan-biet-von','Wrapped practice bank');
echo "PASS original preservation, grade routing, exact grading, input validation and lesson version\n";
