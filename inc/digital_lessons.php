<?php
function digital_lessons(): array {static $rows;if($rows===null)$rows=json_decode(file_get_contents(__DIR__.'/lessons/registry.json'),true,512,JSON_THROW_ON_ERROR)['lessons'];return $rows;}
function digital_lesson(string $key): ?array {foreach(digital_lessons() as $l)if($l['key']===$key&&$l['enabled']&&digital_lesson_structure_valid($l))return $l;return null;}
function digital_topics(): array {static $rows;if($rows===null)$rows=json_decode(file_get_contents(__DIR__.'/lessons/topics.json'),true,512,JSON_THROW_ON_ERROR)['topics'];return $rows;}
function digital_topic(string $id): ?array {foreach(digital_topics() as $t)if($t['id']===$id)return $t;return null;}
function digital_topic_for_group(string $id): ?array {foreach(digital_topics() as $t)if(in_array($id,$t['groups'],true))return $t;return null;}
function digital_lesson_structure_valid(array $lesson): bool {
 $topic=digital_topic((string)($lesson['topic_id']??''));
 if(!$topic||(int)($lesson['grade']??0)!==$topic['grade']||!in_array($lesson['group']??'',$topic['groups'],true))return false;
 static $plans;if($plans===null)$plans=array_column(json_decode(file_get_contents(__DIR__.'/lessons/topics.json'),true,512,JSON_THROW_ON_ERROR)['plans'],null,'group');
 $sources=$lesson['source_units']??[];$expected=$plans[$lesson['group']]['source_units']??[];
 return is_array($sources)&&$sources!==[]&&!array_diff($sources,$expected);
}
function digital_topic_lessons(string $topic): array {
 $rows=array_values(array_filter(digital_lessons(),fn($l)=>$l['enabled']&&($l['topic_id']??'')===$topic&&digital_lesson_structure_valid($l)));
 usort($rows,fn($a,$b)=>($a['order']??0)<=>($b['order']??0)?:strcmp($a['key'],$b['key']));return $rows;
}
function digital_heading(string $s): string {return mb_strtolower(trim(preg_replace('/\s+/u',' ',strip_tags($s))));}
function digital_page_topic(array $book,array $page): ?string {
 if(($book['source_type']??'')!=='hop_nhat')return null;
 foreach(digital_topics() as $t)if((int)$book['grade_id']===$t['grade']&&digital_topic_lessons($t['id'])){
  foreach(array_unique(array_merge([$t['title']],$t['legacy_aliases'])) as $alias)if(digital_heading((string)$page['title'])===digital_heading($alias))return $t['id'];
 }return null;
}
function digital_page_key(array $book,array $page): ?string {
 if(($book['source_type']??'')!=='hop_nhat')return null;
 if(digital_page_topic($book,$page)!==null)return null;
 foreach(digital_lessons() as $l)if($l['enabled']&&digital_lesson_structure_valid($l)&&(int)$book['grade_id']===$l['grade']&&preg_match('~'.$l['replace_title_pattern'].'~iu',(string)$page['title']))return $l['key'];
 return null;
}

/** Technical coverage gate only; does not imply pedagogical acceptance. */
function digital_grade_release(int $grade): bool {
 $file=__DIR__.'/lessons/releases.json';if(!is_file($file))return false;
 $release=json_decode(file_get_contents($file),true)['grades'][(string)$grade]??null;
 if(!$release||($release['status']??'')!=='pilot_test')return false;
 $plans=json_decode(file_get_contents(__DIR__.'/lessons/topics.json'),true)['plans'];$expected=[];$actual=[];
 foreach($plans as $p)if(str_starts_with($p['group'],'L'.$grade.'-'))$expected=array_merge($expected,$p['source_units']);
 foreach($release['lessons'] as $key){$l=digital_lesson($key);if(!$l||(int)$l['grade']!==$grade)return false;$actual=array_merge($actual,$l['source_units']);}
 sort($expected);sort($actual);return $expected!==[]&&$expected===$actual;
}
