<?php
require __DIR__.'/../inc/digital_lessons.php';
if(($argv[1]??'')==='--render'){
 function e(string $value): string {return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
 function db(): object {
  return new class {
   public function prepare(string $sql): self {return $this;}
   public function query(string $sql): self {return $this;}
   public function execute(array $params): void {}
   public function fetch(): bool {return false;}
   public function fetchAll(int $mode): array {return [];}
  };
 }
 $key=$argv[2];$entry=digital_lesson($key);
 if($entry===null){
  foreach(digital_lessons() as $draft){
   if($draft['key']===$key&&($draft['review_status']??'')==='editorial_review'){
    $entry=$draft;
    break;
   }
  }
 }
 $_SESSION=[];
 require __DIR__.'/../inc/structured_lesson.php';exit;
}
function presentation_check(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
$config=json_decode(file_get_contents(__DIR__.'/../inc/lessons/presentation.json'),true,512,JSON_THROW_ON_ERROR);
$grades=[];foreach($config['profiles'] as $profile)foreach($profile['grades'] as $grade)$grades[]=$grade;sort($grades);
presentation_check($grades===range(1,12),'Exactly one profile per grade');
$editorialUnits=[11=>[],12=>[]];
foreach(digital_lessons() as $entry){
 $grade=(int)$entry['grade'];
 $editorialGrade=isset($editorialUnits[$grade]);
 if($editorialGrade)$editorialUnits[$grade]=array_merge($editorialUnits[$grade],$entry['source_units']);
 $draft=($entry['review_status']??'')==='editorial_review';
 if(($entry['renderer']??'')!=='structured'||(!$entry['enabled']&&!$draft))continue;
 if($draft)presentation_check(!$entry['enabled']&&digital_lesson($entry['key'])===null,'Editorial draft remains gated');
 presentation_check(digital_lesson_structure_valid($entry),'Lesson belongs to its source grade and topic');
 $html=shell_exec(escapeshellarg(getenv('PHP_BIN') ?: PHP_BINARY).' '.escapeshellarg(__FILE__).' --render '.escapeshellarg($entry['key']));
 presentation_check(is_string($html)&&!str_contains($html,'Warning:')&&!str_contains($html,'Fatal error:'),'Clean render '.$entry['key']);
 presentation_check((bool)preg_match('/class="sl-eyebrow">LỚP [0-9]+ · \S/u',$html),'Nonempty subject heading');
 $data=json_decode(file_get_contents(__DIR__.'/../public/hoclieu/'.$entry['key'].'/lesson.json'),true);
 $practiceIds=array_column($data['practice'],'id');
 foreach((array)$data['assignment']['rubric'] as $criterion){
  presentation_check(str_contains($html,htmlspecialchars($criterion,ENT_QUOTES,'UTF-8')),'Assignment rubric is rendered');
 }
 if($editorialGrade){
  presentation_check(array_column($data['sources'],'unit')===$entry['source_units'],'Lesson and registry source units agree');
  foreach($data['sources'] as $source){
   $pages=[];
   foreach($data['coverage'] as $row){
    if($row['unit']!==$source['unit'])continue;
    if(preg_match('/\b(?:PDF|tr\.) (\d+)\b/u',$row['source_activity'],$match))$pages[]=(int)$match[1];
   }
   presentation_check(!array_diff($source['pdf'],$pages),'Every source page is traced in '.$entry['key']);
  }
 }
 foreach($data['coverage'] as $row)presentation_check(str_contains($html,'id="'.$row['target'].'"')||in_array($row['target'],$practiceIds,true),'Every source activity survives layout change');
 preg_match_all('/\bid="([^"]+)"/',$html,$ids);presentation_check(count($ids[1])===count(array_unique($ids[1])),'Unique interactive IDs in '.$entry['key']);
 presentation_check(str_contains($html,'data-layout="l12-bdkh"')&&str_contains($html,'class="sl-learning-strip"'),'Reference composition');
 preg_match_all('/href="#([^"]+)"/',$html,$anchors);
 foreach($anchors[1] as $anchor)presentation_check((in_array($anchor,$ids[1],true)||in_array($anchor,$practiceIds,true)),'Navigation target exists: '.$anchor);
 $position=-1;foreach($data['sections'] as $section){$next=strpos($html,'id="'.$section['id'].'"');presentation_check($next>$position,'Authored section order preserved');$position=$next;}
 presentation_check(str_contains($html,'id="media"'),'Available image collections have a media entry');
 if((int)$entry['grade']<=2)presentation_check(str_contains($html,'data-profile="early_primary"')&&str_contains($html,'sl-write-option'),'Early primary profile');
 presentation_check(strpos($html,'id="luyen-tap"')<strpos($html,'id="van-dung"'),'Practice before application');
 echo 'PASS '.$entry['key']." presentation and source targets\n";
}
$expectedUnits=[11=>[],12=>[]];
$plans=json_decode(file_get_contents(__DIR__.'/../inc/lessons/topics.json'),true,512,JSON_THROW_ON_ERROR)['plans'];
foreach($plans as $plan){
 if(!preg_match('/^L(11|12)-/',$plan['group'],$match))continue;
 $grade=(int)$match[1];
 $expectedUnits[$grade]=array_merge($expectedUnits[$grade],$plan['source_units']);
}
foreach($editorialUnits as $grade=>$units){
 sort($units);
 sort($expectedUnits[$grade]);
 presentation_check($units===$expectedUnits[$grade],'Every source unit appears exactly once for grade '.$grade);
 presentation_check(digital_grade_release($grade),'Complete grade opens its digital lessons: '.$grade);
}
