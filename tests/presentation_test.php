<?php
require __DIR__.'/../inc/digital_lessons.php';
if(($argv[1]??'')==='--render'){
 function e($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
 $key=$argv[2];$entry=digital_lesson($key);$_SESSION=[];
 require __DIR__.'/../inc/structured_lesson.php';exit;
}
function presentation_check(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
$config=json_decode(file_get_contents(__DIR__.'/../inc/lessons/presentation.json'),true,512,JSON_THROW_ON_ERROR);
$grades=[];foreach($config['profiles'] as $profile)foreach($profile['grades'] as $grade)$grades[]=$grade;sort($grades);
presentation_check($grades===range(1,12),'Exactly one profile per grade');
foreach(digital_lessons() as $entry){
 if(!$entry['enabled']||($entry['renderer']??'')!=='structured')continue;
 $html=shell_exec(escapeshellarg(PHP_BINARY).' -n '.escapeshellarg(__FILE__).' --render '.escapeshellarg($entry['key']));
 presentation_check(is_string($html)&&!str_contains($html,'Warning:')&&!str_contains($html,'Fatal error:'),'Clean render '.$entry['key']);
 presentation_check((bool)preg_match('/class="sl-eyebrow">LỚP [0-9]+ · \S/u',$html),'Nonempty subject heading');
 $data=json_decode(file_get_contents(__DIR__.'/../public/hoclieu/'.$entry['key'].'/lesson.json'),true);
 $practiceIds=array_column($data['practice'],'id');
 foreach($data['coverage'] as $row)presentation_check(str_contains($html,'id="'.$row['target'].'"')||in_array($row['target'],$practiceIds,true),'Every source activity survives layout change');
 preg_match_all('/\bid="([^"]+)"/',$html,$ids);presentation_check(count($ids[1])===count(array_unique($ids[1])),'Unique interactive IDs');
 presentation_check(str_contains($html,'data-layout="l12-bdkh"')&&str_contains($html,'class="sl-learning-strip"'),'Reference composition');
 preg_match_all('/href="#([^"]+)"/',$html,$anchors);
 foreach($anchors[1] as $anchor)presentation_check((in_array($anchor,$ids[1],true)||in_array($anchor,$practiceIds,true)),'Navigation target exists: '.$anchor);
 $position=-1;foreach($data['sections'] as $section){$next=strpos($html,'id="'.$section['id'].'"');presentation_check($next>$position,'Authored section order preserved');$position=$next;}
 presentation_check(str_contains($html,'id="media"'),'Available image collections have a media entry');
 if((int)$entry['grade']<=2)presentation_check(str_contains($html,'data-profile="early_primary"')&&str_contains($html,'sl-write-option'),'Early primary profile');
 presentation_check(strpos($html,'id="luyen-tap"')<strpos($html,'id="van-dung"'),'Practice before application');
 echo 'PASS '.$entry['key']." presentation and source targets\n";
}
