<?php
require_once __DIR__.'/digital_lessons.php';
/** Exact shared public image catalogue, without legacy database images. */
function gddp_public_images(string $publicRoot,int $grade=0,string $topicFilter=''): array {
$seen=[];
 $items=[];
 $topicGroups=[];
 foreach(digital_topics() as $topic){
  if($grade&&(int)$topic['grade']!==$grade)continue;
  foreach(digital_topic_lessons($topic['id']) as $entry){
   if(($entry['renderer']??'')!=='structured')continue;
   $base=$publicRoot.'/hoclieu/'.$entry['key'];$file=$base.'/lesson.json';
   if(!is_file($file))continue;
   $lesson=json_decode(file_get_contents($file),true);if(!is_array($lesson))continue;
   $images=[$lesson['hero']??[]];
   foreach($lesson['sections']??[] as $section)foreach($section['blocks']??[] as $block)if(($block['type']??'')==='gallery')foreach($block['items']??[] as $im)$images[]=$im;
   foreach($images as $im){
    $p=(string)($im['path']??'');$box=$im['bbox']??[];
    if(!preg_match('~^assets/[a-zA-Z0-9_.-]+\.(jpg|jpeg|png|webp|svg)$~iD',$p)||!is_array($box)||count($box)!==4||!is_file($base.'/'.$p)||empty($im['source'])||empty($im['pdf']))continue;
    $url=$entry['asset_path'].$p;$finger=$topic['id'].'|'.$im['source'].'|'.$im['pdf'].'|'.json_encode($box);
    if(isset($seen[$finger]))continue;$seen[$finger]=true;
    $topicGroups[$topic['id']]=['title'=>$topic['title'],'grade'=>$topic['grade']];
    if($topicFilter!==''&&$topicFilter!==$topic['id'])continue;
    $items[]=['url'=>$url,'caption'=>$im['caption']??'','source'=>$im['source'],'pdf'=>$im['pdf'],'topic'=>$topic['id'],'page'=>['grade_id'=>$entry['grade'],'topic_title'=>$entry['title'],'lesson_key'=>$entry['key']]];
   }
  }
 }
 return [$items,$topicGroups];
}
