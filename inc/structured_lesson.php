<?php
require_once __DIR__.'/site_ui.php';
require_once __DIR__.'/reconciliation.php';

require_once __DIR__.'/public_lesson_edits.php';

$source = gddp_lesson_source($key);
if (!$source) {
    http_response_code(503);
    exit('Bài học chưa sẵn sàng.');
}
$lesson = gddp_lesson_public_data($key, $source);
$presentationConfig=json_decode(file_get_contents(__DIR__.'/lessons/presentation.json'),true);
$profileName=(int)$lesson['grade']<=2?'early_primary':((int)$lesson['grade']<=5?'primary':'secondary');
$profile=$presentationConfig['profiles'][$profileName];$presentation=$presentationConfig['stages'];
foreach($profile['stage_labels'] as $stageId=>$label)$presentation[$stageId]['label']=$label;
// Keep authored section order; stages describe presentation, not curriculum order.
$orderedSections=$lesson['sections'];
$navigation=[];$mediaLinks=[];
$extraData=json_decode((string)file_get_contents(__DIR__.'/lessons/extra-reading.json'),true);
$extraReading=$extraData['items'][$key]??[];
foreach($orderedSections as $section){
 if($section['id']==='van-dung')$navigation['luyen-tap']=$presentation['luyen-tap'];
 $navigation[$section['id']]=$presentation[$section['id']]??['label'=>$section['title'],'icon'=>$section['icon']??'book','color'=>$section['color']??'teal'];
 foreach($section['blocks'] as $block)if($block['type']==='gallery')$mediaLinks[]=['id'=>$block['id'],'title'=>$section['title'],'count'=>count($block['items'])];
}
if(!isset($navigation['luyen-tap']))$navigation['luyen-tap']=$presentation['luyen-tap'];
if($extraReading)$navigation['tim-hieu-them']=['label'=>'Tìm hiểu thêm','icon'=>'spark','color'=>'teal'];
$navigation['submissionPanel']=$presentation['submissionPanel'];
if($mediaLinks)$navigation['media']=['label'=>'Hình ảnh và học liệu','icon'=>'book','color'=>'teal'];
$navigation['nguon']=$presentation['nguon'];
$firstSection=$orderedSections[0]['id']??'luyen-tap';
require_once __DIR__.'/public_map_places.php';
$mapData=gddp_map_places();
$hasMap=(bool)array_filter($mapData['places']??[],fn($p)=>in_array($key,$p['lessons']??[],true));
if($hasMap){$sourceStage=$navigation['nguon'];unset($navigation['nguon']);$navigation['bando']=['label'=>'Kết nối địa phương','icon'=>'leaf','color'=>'teal'];$navigation['nguon']=$sourceStage;}

$asset=$entry['asset_path'];$topic=digital_topic((string)($entry['topic_id']??''));
require_once __DIR__.'/lesson_icons.php';
function sl_date(string $value): string {return preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)?implode('/',array_reverse(explode('-',$value))):$value;}
function sl_source(?string $text): string {return $text?'<small class="sl-source">Nguồn: '.e(preg_replace_callback('/\b(HG|TQ)(1[0-2]|[1-9])\b/u',fn($m)=>'sách GDĐP '.($m[1]==='HG'?'Hà Giang':'Tuyên Quang').' cũ, lớp '.$m[2],$text)).'</small>':'';}
function sl_figure(array $image,string $asset): string {
 $url=$asset.$image['path'];return '<figure><button class="sl-image" data-full="'.e($url).'" type="button" aria-label="Phóng to: '.e($image['caption']).'"><img src="'.e($url).'" alt="'.e($image['caption']).'" loading="lazy"></button><figcaption>'.e($image['caption']).sl_source($image['source'].', trang PDF '.$image['pdf']).'</figcaption></figure>';
}
function sl_block(array $b,string $asset,string $fallbackId): string {
 $blockId=$b['id']??null;
 $id=e(is_string($blockId)&&trim($blockId)!==''?$blockId:$fallbackId);$text=e($b['text']??'');$source=sl_source($b['source']??'');
 switch($b['type']){
 case 'p':return '<div id="'.$id.'" data-lesson-prose><p>'.$text.'</p>'.$source.'</div>';
 case 'source_note':return '<details class="sl-evidence sl-history" id="'.$id.'"><summary>'.sl_icon('source').' Bối cảnh tư liệu nguồn</summary><p>'.$text.'</p>'.$source.'</details>';
 case 'question':
  global $profileName;
  $input='<textarea id="answer-'.$id.'" rows="2" data-note="'.$id.'" aria-label="'.e($b['text']??'Câu trả lời').'" placeholder="Ghi câu trả lời…"></textarea>';
  return '<div class="sl-question" id="'.$id.'"><p class="sl-question-title">'.$text.'</p>'.$source.'<details class="sl-write-option"><summary>Ghi câu trả lời</summary>'.$input.'</details></div>';
 case 'discussion':return '<div class="sl-discussion" id="'.$id.'"><strong>'.sl_icon('chat').' Trao đổi với bạn</strong><p>'.$text.'</p>'.$source.'</div>';
 case 'updated_evidence':
  $url=(string)($b['source_url']??'');$link=preg_match('~^https?://~i',$url)?'<a href="'.e($url).'" target="_blank" rel="noopener">'.e($b['source_name']??'Nguồn chính thức').'</a>':e($b['source_name']??'');
  return '<aside class="sl-official" id="'.$id.'"><strong>'.sl_icon('source').' '.e($b['title']??'Thông tin đối chiếu').'</strong><p>'.$text.'</p><small>Nguồn: '.$link.' · Đối chiếu: '.e(sl_date($b['checked_at']??'')).'</small></aside>';
 case 'place_cards':
  $h='<section class="sl-official" id="'.$id.'"><h3>'.sl_icon('source').' '.e($b['title']).'</h3><div class="sl-place-cards">';
  foreach($b['items'] as $place){
   $query=rawurlencode($place['name'].', '.$place['locality']);
   $h.='<article><h4>'.e($place['name']).'</h4><p>'.e($place['locality']).'</p><a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query='.$query.'">Tra cứu vị trí ↗</a>';
   $url=(string)$place['source_url'];
   if(preg_match('~^https?://~i',$url))$h.='<small class="sl-source">Nguồn: <a target="_blank" rel="noopener" href="'.e($url).'">'.e($place['source_name']).'</a> · Đối chiếu '.e(sl_date($place['checked_at'])).'</small>';
   $h.='</article>';
  }return $h.'</div></section>';
 case 'gallery':$h='<div id="'.$id.'" class="sl-gallery '.(($b['layout']??'')==='slides'?'sl-slides':'').'" tabindex="0" aria-label="Bộ ảnh; vuốt hoặc dùng phím mũi tên để xem">';foreach($b['items'] as $x)$h.=sl_figure($x,$asset);return $h.'</div>';
 case 'table':$h='<div class="sl-table" id="'.$id.'"><table><thead><tr>';foreach($b['head'] as $v)$h.='<th scope="col">'.e($v).'</th>';$h.='</tr></thead><tbody>';foreach($b['rows'] as $r){$h.='<tr>';foreach($r as $v)$h.='<td>'.e($v).'</td>';$h.='</tr>';}return $h.'</tbody></table></div>'.$source;
 default:return '';
 }
}
require_once __DIR__.'/lesson_speech.php';
$readingParts = lesson_speech_parts($lesson);
$speech = null;
if (lesson_speech_key() !== '') {
    $_SESSION['lesson_speech_csrf'] ??= bin2hex(random_bytes(32));
    $speech = ['parts'=>count($readingParts), 'csrf'=>$_SESSION['lesson_speech_csrf']];
}
header('Cache-Control: no-store');
?><!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($lesson['title']) ?> — Học liệu số GDĐP</title><link rel="stylesheet" href="/assets/css/digital-lesson.css"><link rel="stylesheet" href="/assets/css/lesson-typography.css"><link rel="stylesheet" href="/assets/css/lesson-layout.css?v=20261203-compact"><link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"></head><body class="sl-body" data-layout="l12-bdkh" data-profile="<?= e($profileName) ?>" data-grade="<?= (int)$lesson['grade'] ?>">
<?php gddp_header("lessons"); ?>
<a class="sl-skip" href="#<?= e($firstSection) ?>">Đến nội dung bài học</a><main><?php if($topic): ?><nav class="sl-heading-path" aria-label="Vị trí bài học"><a href="/bai-hoc-so.php?lop=<?= (int)$lesson['grade'] ?>">Lớp <?= (int)$lesson['grade'] ?></a><span>›</span><a class="sl-topic-link" href="/bai-hoc-so.php?chu-de=<?= e($topic['id']) ?>"><?= e($topic['title']) ?></a><span>›</span><span><?= e($entry['title']) ?></span></nav><?php endif; ?><section class="sl-hero"><div><span class="sl-eyebrow">LỚP <?= (int)$lesson['grade'] ?> · <?= e(trim((string)($lesson['category']??'')) ?: ($topic['title']??'KHÁM PHÁ QUÊ HƯƠNG')) ?></span><h1 id="lessonTitle"><?= e($lesson['title']) ?></h1><p><?= e($lesson['subtitle']) ?></p><div class="sl-actions"><a class="button dark" href="#<?= e($firstSection) ?>">Bắt đầu bài học</a><button type="button" class="button outline" id="shareLesson">Chia sẻ</button><button type="button" class="button outline" id="readLesson" aria-pressed="false"><?= sl_icon('audio') ?> <?= $speech ? 'Nghe bài học' : 'Nghe đọc trên thiết bị' ?></button><button type="button" class="button outline" id="watchLesson">▶ Xem video bài học</button></div><span class="sl-source" id="speechStatus" role="status"></span></div><div><?= sl_figure($lesson['hero'],$asset) ?></div></section>
<nav class="sl-learning-strip" aria-label="Các hoạt động trong bài"><a href="#<?= e($firstSection) ?>"><b>Khám phá</b><span>qua nội dung và hình ảnh</span></a><a href="#luyen-tap"><b>Luyện tập</b><span>tự kiểm tra, có phản hồi</span></a><a href="#submissionPanel"><b>Vận dụng</b><span>thực hiện và nộp bài</span></a><a href="#nguon"><b>Đối chiếu</b><span>tìm hiểu tài liệu nguồn</span></a></nav>
<nav class="sl-quick-tools" aria-label="Tiện ích của bài học"><strong>Tiện ích bài học</strong><a href="<?= e($offlineHref) ?>" download>Tải HTML dùng offline</a><a href="/tro-ly-ai.php?lesson=<?= e($key) ?>">Hỏi trợ lý AI</a><a href="#<?= e($firstSection) ?>">Nội dung</a><?php if($mediaLinks): ?><a href="#media">Hình ảnh</a><?php endif; ?><?php if($hasMap): ?><a href="#bando">Bản đồ 3D</a><?php endif; ?><a href="#luyen-tap">Luyện tập</a><a href="#submissionPanel">Nộp bài</a><a href="#nguon">Đối chiếu nguồn</a><a href="/thu-vien.php?lop=<?= (int)$lesson['grade'] ?>">Về học liệu lớp <?= (int)$lesson['grade'] ?></a></nav>
<style>.sl-quick-tools{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:16px 0;padding:12px;border:1px solid #dce6e9;border-radius:14px;background:#fff;color:#102f3c;font-size:.85rem}.sl-quick-tools a{padding:7px 11px;border-radius:8px;background:#edf6f2;color:#176951;text-decoration:none}.sl-quick-tools a:focus-visible{outline:2px solid #007b76;outline-offset:2px}.sl-quick-tools a:hover{background:#dceee5}</style>
<div class="sl-workspace"><aside class="sl-contents"><div class="sl-contents-inner"><details class="sl-class-lessons"><summary>Danh sách bài · Lớp <?= (int)$lesson['grade'] ?></summary><nav aria-label="Chọn bài trong lớp"><?php foreach(digital_topics() as $classTopic): if($classTopic['grade']!==(int)$lesson['grade'])continue;$classLessons=digital_topic_lessons($classTopic['id']);if(!$classLessons)continue; ?><strong><?= e($classTopic['title']) ?></strong><?php foreach($classLessons as $classLesson): ?><a href="/bai-hoc.php?lesson=<?= e($classLesson['key']) ?>" <?= $classLesson['key']===$key?'aria-current="page"':'' ?>><?= e($classLesson['title']) ?></a><?php endforeach;endforeach; ?></nav></details><p class="sl-eyebrow">HÀNH TRÌNH BÀI HỌC</p><nav class="sl-stages" aria-label="Tiến trình bài học"><?php foreach($navigation as $stageId=>$stage): ?><a href="#<?= e($stageId) ?>" class="<?= e($stage['color']) ?>"><span class="sl-icon"><?= sl_icon($stage['icon']) ?></span><span><?= e($stage['label']) ?></span></a><?php endforeach; ?></nav><div class="sl-read-progress"><label for="lessonProgress">Vị trí đọc <span id="lessonPercent">0%</span></label><progress id="lessonProgress" max="100" value="0"></progress></div></div></aside><div class="sl-reading-column">
<div class="sl-toolbar"><div class="sl-view-links"><a class="button dark" href="#<?= e($firstSection) ?>">Bài học</a><a class="button outline" href="#nguon">Nguồn &amp; đối chiếu</a></div><button class="button outline" id="toggleGallery" type="button">Ảnh: chuyển sang dạng lưới</button><div class="sl-font-tools" aria-label="Điều chỉnh cỡ chữ"><button type="button" id="fontDown" aria-label="Giảm cỡ chữ">A−</button><button type="button" id="fontUp" aria-label="Tăng cỡ chữ">A+</button></div><button class="button outline" id="toggleSections" type="button">Thu gọn các phần</button></div>
<?php $practiceShown=false;foreach($orderedSections as $s): if($s['id']==='van-dung'){ ?><details class="sl-section violet" id="luyen-tap"><summary><span class="sl-icon"><?= sl_icon('quiz') ?></span><h2><?= e($presentation['luyen-tap']['label']) ?></h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Tự kiểm tra và làm lại. Kết quả luyện tập không thay thế đánh giá của giáo viên.</p><div id="practiceWorkspace"></div><p id="practiceScore" role="status"></p><button class="button outline" type="button" id="resetPractice">Làm lại các câu luyện tập</button></div></details>
<?php $practiceShown=true;} $stage=$presentation[$s['id']]??['label'=>$s['title'],'icon'=>$s['icon'],'color'=>$s['color']]; ?><details class="sl-section <?= e($stage['color']) ?>" id="<?= e($s['id']) ?>" open><summary><span class="sl-icon"><?= sl_icon($stage['icon']) ?></span><div><h2><?= e($s['title']) ?></h2></div><span class="sl-chevron">⌄</span></summary><div class="sl-content"><?php foreach(array_values($s['blocks']) as $index=>$b)echo sl_block($b,$asset,'sl-fallback-'.$s['id'].'-'.($index+1)); ?></div></details><?php endforeach; ?>
<?php if(!$practiceShown): ?><details class="sl-section violet" id="luyen-tap"><summary><span class="sl-icon"><?= sl_icon('quiz') ?></span><h2><?= e($presentation['luyen-tap']['label']) ?></h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Tự kiểm tra và làm lại. Kết quả luyện tập không thay thế đánh giá của giáo viên.</p><div id="practiceWorkspace"></div><p id="practiceScore" role="status"></p><button class="button outline" type="button" id="resetPractice">Làm lại các câu luyện tập</button></div></details>
<?php endif; ?>
<?php if($extraReading): ?><details class="sl-section teal" id="tim-hieu-them"><summary><span class="sl-icon"><?= sl_icon('spark') ?></span><div><h2>Tìm hiểu thêm – Thông tin cập nhật</h2></div><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Thông tin bổ sung ngoài sách giáo dục địa phương, không thay thế kiến thức chính khóa.</p><?php foreach($extraReading as $extra): ?><article class="sl-official"><h3><?= e($extra['title']) ?></h3><p><?= e($extra['text']) ?></p><p><strong>Liên hệ:</strong> <?= e($extra['question']) ?></p><small class="sl-source">Nguồn: <a href="<?= e($extra['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($extra['source']) ?></a> · Đối chiếu <?= e(sl_date($extraData['checked_at'])) ?></small></article><?php endforeach; ?></div></details><?php endif; ?>
<details class="sl-section rose" id="submissionPanel"><summary><span class="sl-icon"><?= sl_icon('pencil') ?></span><h2>Bài nộp cho giáo viên</h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><h3><?= e($lesson['assignment']['title']) ?></h3><p><?= e($lesson['assignment']['prompt']) ?></p><?= sl_source($lesson['assignment']['source']) ?><p class="activity-note">Đăng nhập tài khoản học tập để lưu nháp và nộp bài.</p><form id="submissionForm"><div class="sl-ident"><label>Học sinh<input id="studentName" readonly></label><label>Lớp<input id="studentClass" readonly></label></div><label for="submissionText">Nội dung bài làm</label><textarea id="submissionText" rows="5" maxlength="30000"></textarea><div class="sl-actions"><button class="button dark" id="submitLocal" type="submit" disabled>Nộp bài cho giáo viên</button><button id="exportSubmission" type="button" class="button outline">Tải bài làm</button><button id="editSubmission" type="button" hidden>Sửa bài</button></div><p id="submissionStatus" role="status"></p><p id="submissionReceipt" class="sl-evidence" hidden></p></form><div class="submission-rubric"><h3>Tiêu chí đánh giá</h3><?php $rubric=$lesson['assignment']['rubric']; if(is_array($rubric)): ?><ul><?php foreach($rubric as $criterion): ?><li><?= e($criterion) ?></li><?php endforeach; ?></ul><?php else: ?><p><?= e($rubric) ?></p><?php endif; ?></div></div></details>
<?php if($mediaLinks): ?><details class="sl-section teal" id="media"><summary><span class="sl-icon"><?= sl_icon('book') ?></span><div><h2>Quan sát để kết nối kiến thức</h2></div><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Chọn bộ ảnh để trở lại đúng phần kiến thức liên quan. Bấm vào ảnh trong bài để xem lớn; dùng công cụ ảnh để đổi giữa lưới và trượt ngang.</p><div class="sl-media-index"><?php foreach($mediaLinks as $media): ?><a href="#<?= e($media['id']) ?>"><?= sl_icon('book') ?><span><?= e($media['title']) ?><small><?= (int)$media['count'] ?> hình ảnh</small></span></a><?php endforeach; ?></div></div></details><?php endif; ?>
<?php if($hasMap): ?><details class="sl-section teal" id="bando"><summary><span class="sl-icon"><?= sl_icon('leaf') ?></span><h2>Kết nối địa phương trên bản đồ</h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Quan sát ảnh vệ tinh, đổi sang địa hình 3D để xem địa hình. Các điểm từ kho bản đồ là tọa độ tham khảo, chưa xác minh thực địa.</p><button type="button" class="button dark" data-load-lesson-map="<?= e($key) ?>">Tải bản đồ vệ tinh / 3D</button><iframe title="Bản đồ địa điểm trong bài" data-lesson-map hidden style="width:100%;height:550px;border:0;border-radius:14px" allow="fullscreen" allowfullscreen></iframe></div></details><?php endif; ?>
<details class="sl-section teal" id="nguon"><summary><span class="sl-icon"><?= sl_icon('source') ?></span><h2>Nguồn và hồ sơ đối chiếu</h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><?php foreach($lesson['sources'] as $s): ?><h3><?= e($s['title']) ?></h3><p>Trang in <?= e($s['pages']) ?>. Mở trang đối chiếu: <?php foreach($s['pdf'] as $n): ?><a target="_blank" rel="noopener" href="<?= e(reconciliation_source_image($s['id'],(int)$n)) ?>">PDF <?= $n ?></a> · <?php endforeach; ?></p><?php endforeach; ?><details><summary>Cách xử lý các hoạt động nguồn</summary><table><thead><tr><th>Nguồn</th><th>Hoạt động</th><th>Nơi giữ nội dung</th></tr></thead><tbody><?php foreach($lesson['coverage'] as $row): ?><tr><td><?= e($row['unit']) ?></td><td><?= e($row['source_activity']) ?></td><td><a href="#<?= e($row['target']) ?>"><?= e($row['target']) ?></a></td></tr><?php endforeach; ?></tbody></table></details><?php if(!empty($lesson['additional_sources'])): ?><details><summary>Nguồn đối chiếu bổ sung</summary><?php foreach($lesson['additional_sources'] as $reference): ?><p><strong><?= e($reference['title']) ?></strong><br><?= e($reference['agency']) ?><?php if(preg_match('~^https?://~i',$reference['url'])): ?> · <a href="<?= e($reference['url']) ?>" target="_blank" rel="noopener">Mở nguồn</a><?php endif; ?><small class="sl-source">Đối chiếu <?= e(sl_date($reference['checked_at'])) ?> · <?= e($reference['scope']) ?></small></p><?php endforeach; ?></details><?php endif; ?><details><summary>Ghi chú biên tập</summary><ul><?php foreach($lesson['editorial_notes'] as $note): ?><li><?= e($note) ?></li><?php endforeach; ?></ul></details></div></details>
<?php if(in_array($key,['l1-le-hoi','l2-le-hoi'],true)): ?><aside class="sl-official" style="margin:18px 0"><h2>📚 Khám phá thêm · Nếp sống văn minh</h2><p><a href="/nep-song-van-minh.php?bai=777">Lễ hội Lồng tồng của dân tộc Tày, Nùng</a></p><p><em>Nội dung tham khảo thêm, được biên tập dựa trên tài liệu tuyên truyền bài trừ hủ tục dành cho các cấp học của tỉnh Hà Giang (trước sáp nhập).</em></p></aside><?php endif; ?></div></div><p id="shareStatus" class="sl-source" role="status"></p></main><dialog id="imageDialog"><button class="button outline" id="closeImage" type="button">Đóng ảnh ×</button><img alt=""><p></p></dialog><footer class="sl-footer">Học liệu số giáo dục địa phương · <a href="/bai-hoc-so.php">Danh mục bài học</a></footer>
<script>window.GDDP_LESSON=<?= json_encode(['key'=>$key,'grade'=>$lesson['grade'],'title'=>$entry['title'],'topicTitle'=>$topic['title']??'','profile'=>$profileName,'defaultGallery'=>$profile['gallery'],'practiceView'=>$profile['practice'],'speech'=>$speech,'readingParts'=>$readingParts],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) ?>;window.GDDP_LEARNER=<?= (int)($_SESSION['learning_uid']??0) ?>;window.GDDP_PRACTICE=<?= json_encode($lesson['practice'],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) ?>;</script><script src="/assets/js/digital-lesson.js?v=20261209-video-v2" defer></script><script src="/assets/js/learning-server.js" defer></script><link rel="stylesheet" href="/assets/css/lesson-video.css?v=4"><script src="/assets/js/lesson-video.js?v=4" defer></script></body></html>


