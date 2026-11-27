<?php
function digital_lessons(): array { return json_decode(file_get_contents(__DIR__.'/lessons/registry.json'),true,512,JSON_THROW_ON_ERROR)['lessons']; }
function digital_lesson(string $key): ?array {foreach(digital_lessons() as $l)if($l['key']===$key&&$l['enabled'])return $l;return null;}
function digital_page_key(array $book,array $page): ?string {
 if(($book['source_type']??'')!=='hop_nhat')return null;
 foreach(digital_lessons() as $l)if($l['enabled']&&(int)$book['grade_id']===$l['grade']&&preg_match('~'.$l['replace_title_pattern'].'~iu',(string)$page['title']))return $l['key'];
 return null;
}
