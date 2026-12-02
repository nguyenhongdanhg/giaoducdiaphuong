<?php
require_once __DIR__.'/site_ui.php';
require_once __DIR__.'/reconciliation.php';

require_once __DIR__.'/public_lesson_edits.php';

$isDraftPreview = isset($teacherDraftPreview);
if ($isDraftPreview) {
    $lesson = $teacherDraftPreview;
} else {
    $source = gddp_lesson_source($key);
    if (!$source) {
        http_response_code(503);
        exit('Bài học chưa sẵn sàng.');
    }
    $lesson = gddp_lesson_public_data($key, $source);
}
$presentationConfig=json_decode(file_get_contents(__DIR__.'/lessons/presentation.json'),true);
$profileName=(int)$lesson['grade']<=2?'early_primary':((int)$lesson['grade']<=5?'primary':'secondary');
$profile=$presentationConfig['profiles'][$profileName];$presentation=$presentationConfig['stages'];
foreach($profile['stage_labels'] as $stageId=>$label)$presentation[$stageId]['label']=$label;
// Keep authored section order; stages describe presentation, not curriculum order.
$orderedSections=$lesson['sections'];
$navigation=[];$mediaLinks=[];
foreach($orderedSections as $section){
 if($section['id']==='van-dung')$navigation['luyen-tap']=$presentation['luyen-tap'];
 $navigation[$section['id']]=$presentation[$section['id']]??['label'=>$section['title'],'icon'=>$section['icon']??'book','color'=>$section['color']??'teal'];
 foreach($section['blocks'] as $block)if($block['type']==='gallery')$mediaLinks[]=['id'=>$block['id'],'title'=>$section['title'],'count'=>count($block['items'])];
}
if(!isset($navigation['luyen-tap']))$navigation['luyen-tap']=$presentation['luyen-tap'];
$navigation['submissionPanel']=$presentation['submissionPanel'];
if($mediaLinks)$navigation['media']=['label'=>'Hình ảnh và học liệu','icon'=>'book','color'=>'teal'];
$navigation['nguon']=$presentation['nguon'];
$firstSection=$orderedSections[0]['id']??'luyen-tap';
require_once __DIR__.'/public_map_places.php';
$mapData=$isDraftPreview?[]:gddp_map_places();
$hasMap=!$isDraftPreview&&(bool)array_filter($mapData['places']??[],fn($p)=>in_array($key,$p['lessons']??[],true));
if($hasMap){$sourceStage=$navigation['nguon'];unset($navigation['nguon']);$navigation['bando']=['label'=>'Kết nối địa phương','icon'=>'leaf','color'=>'teal'];$navigation['nguon']=$sourceStage;}

$asset=$entry['asset_path'];$topic=digital_topic((string)($entry['topic_id']??''));
function sl_icon(string $name): string {
 $paths=['chat'=>'M4 4h16v12H9l-5 4ZM8 8h8M8 12h5','spark'=>'m12 3 2.6 6.4L21 12l-6.4 2.6L12 21l-2.6-6.4L3 12l6.4-2.6Z','book'=>'M12 6v15M3 3c4 0 6 1 9 3 3-2 5-3 9-3v15c-4 0-6 1-9 3-3-2-5-3-9-3Z','pencil'=>'m4 15 11-11 5 5L9 20l-6 1ZM13 6l5 5','leaf'=>'M20 3C9 3 3 7 3 13c0 5 4 8 8 7 6-1 9-8 9-17ZM4 20 16 8','quiz'=>'M5 3h14v18H5ZM8 8l1 1 2-2m2 1h3M8 14l1 1 2-2m2 1h3','source'=>'M8 3h9l4 4v14H3V3Zm9 0v5h4M7 12h10M7 16h7','audio'=>'m3 10 4 0 5-5v14l-5-5H3Zm12-3c3 3 3 7 0 10m3-13c5 5 5 11 0 16'];
 return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.($paths[$name]??$paths['book']).'"/></svg>';
}
function sl_date(string $value): string {return preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)?implode('/',array_reverse(explode('-',$value))):$value;}
function sl_source(?string $text): string {return $text?'<small class="sl-source">Nguồn: '.e(preg_replace_callback('/\b(HG|TQ)(1[0-2]|[1-9])\b/u',fn($m)=>'sách GDĐP '.($m[1]==='HG'?'Hà Giang':'Tuyên Quang').' cũ, lớp '.$m[2],$text)).'</small>':'';}
function sl_draft_source_link(array $block): string {
 return empty($block['draft_source_url'])?'':'<a class="sl-source" href="'.e($block['draft_source_url']).'" target="_blank" rel="noopener noreferrer">Mở nguồn đối chiếu</a>';
}
function sl_figure(array $image,string $asset): string {
 $url=$asset.$image['path'];return '<figure><button class="sl-image" data-full="'.e($url).'" type="button" aria-label="Phóng to: '.e($image['caption']).'"><img src="'.e($url).'" alt="'.e($image['caption']).'" loading="lazy"></button><figcaption>'.e($image['caption']).sl_source($image['credit']??($image['source'].', trang PDF '.$image['pdf'])).sl_draft_source_link($image).'</figcaption></figure>';
}
function sl_block(array $b,string $asset): string {
 $id=e($b['id']);$text=e($b['text']??'');$source=sl_source($b['source']??'').sl_draft_source_link($b);
 switch($b['type']){
 case 'draft_heading':return '<h3 id="'.$id.'">'.$text.'</h3>';
 case 'p':return '<div id="'.$id.'" data-lesson-prose><p>'.$text.'</p>'.$source.'</div>';
 case 'source_note':return '<details class="sl-evidence sl-history" id="'.$id.'"><summary>'.sl_icon('source').' Bối cảnh tư liệu nguồn</summary><p>'.$text.'</p>'.$source.'</details>';
 case 'question':
  global $profileName;
  $input='<textarea id="answer-'.$id.'" rows="2" data-note="'.$id.'" aria-label="'.e($b['text']??'Câu trả lời').'" placeholder="Ghi câu trả lời…"></textarea>';
  if($profileName==='early_primary')return '<div class="sl-question" id="'.$id.'"><p class="sl-question-title">'.$text.'</p>'.$source.'<details class="sl-write-option"><summary>Ghi câu trả lời (nếu cần)</summary>'.$input.'</details></div>';
  return '<div class="sl-question" id="'.$id.'"><label for="answer-'.$id.'">'.$text.'</label>'.$source.$input.'</div>';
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
header('Cache-Control: no-store');
?><!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($lesson['title']) ?> — Học liệu số GDĐP</title><link rel="stylesheet" href="/assets/css/digital-lesson.css"><link rel="stylesheet" href="/assets/css/lesson-typography.css"><link rel="stylesheet" href="/assets/css/lesson-layout.css?v=20261202-1"><link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"></head><body class="sl-body" data-layout="l12-bdkh" data-profile="<?= e($profileName) ?>" data-grade="<?= (int)$lesson['grade'] ?>">
<?php gddp_header("lessons"); ?>
<?php if($isDraftPreview): ?><div class="sl-toolbar" style="max-width:1180px;margin:1rem auto"><strong>Xem trước bản nháp riêng</strong><a class="button outline" href="<?= e($teacherDraftEditUrl) ?>">Quay lại chỉnh sửa và xuất bài</a></div><?php endif; ?>
<a class="sl-skip" href="#<?= e($firstSection) ?>">Đến nội dung bài học</a><main><?php if($topic): ?><nav class="sl-heading-path" aria-label="Vị trí bài học"><a href="/bai-hoc-so.php?lop=<?= (int)$lesson['grade'] ?>">Lớp <?= (int)$lesson['grade'] ?></a><span>›</span><a class="sl-topic-link" href="/bai-hoc-so.php?chu-de=<?= e($topic['id']) ?>"><?= e($topic['title']) ?></a><span>›</span><span><?= e($entry['title']) ?></span></nav><?php endif; ?><section class="sl-hero<?= $isDraftPreview&&!$lesson['hero']?' sl-hero-text':'' ?>"><div><span class="sl-eyebrow">LỚP <?= (int)$lesson['grade'] ?> · <?= e(trim((string)($lesson['category']??'')) ?: ($topic['title']??'KHÁM PHÁ QUÊ HƯƠNG')) ?></span><h1 id="lessonTitle"><?= e($lesson['title']) ?></h1><p><?= e($lesson['subtitle']) ?></p><div class="sl-actions"><a class="button dark" href="#<?= e($firstSection) ?>">Bắt đầu bài học</a><?php if(!$isDraftPreview): ?><button type="button" class="button outline" id="shareLesson">Chia sẻ</button><?php endif; ?><button type="button" class="button outline" id="readLesson"><?= sl_icon('audio') ?> Nghe đọc trên thiết bị</button></div><span class="sl-source" id="speechStatus" role="status"></span></div><div><?php if($lesson['hero']): ?><?= sl_figure($lesson['hero'],$asset) ?><?php endif; ?></div></section>
<nav class="sl-learning-strip" aria-label="Các hoạt động trong bài"><a href="#<?= e($firstSection) ?>"><b>Khám phá</b><span>qua nội dung và hình ảnh</span></a><a href="#luyen-tap"><b>Luyện tập</b><span>tự kiểm tra, có phản hồi</span></a><a href="#submissionPanel"><b>Vận dụng</b><span>thực hiện và nộp bài</span></a><a href="#nguon"><b>Đối chiếu</b><span>tìm hiểu tài liệu nguồn</span></a></nav>
<nav class="sl-quick-tools" aria-label="Tiện ích của bài học"><strong>Tiện ích bài học</strong><?php if(!$isDraftPreview): ?><a href="/tro-ly-ai.php?lesson=<?= e($key) ?>">Hỏi trợ lý AI</a><?php endif; ?><a href="#<?= e($firstSection) ?>">Nội dung</a><?php if($mediaLinks): ?><a href="#media">Hình ảnh</a><?php endif; ?><?php if($hasMap): ?><a href="#bando">Bản đồ 3D</a><?php endif; ?><a href="#luyen-tap">Luyện tập</a><a href="#submissionPanel">Nộp bài</a><a href="#nguon">Đối chiếu nguồn</a><a href="/thu-vien.php?lop=<?= (int)$lesson['grade'] ?>">Về học liệu lớp <?= (int)$lesson['grade'] ?></a></nav>
<style>.sl-quick-tools{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:16px 0;padding:12px;border:1px solid #dce6e9;border-radius:14px;background:#fff;color:#102f3c;font-size:.85rem}.sl-quick-tools a{padding:7px 11px;border-radius:8px;background:#edf6f2;color:#176951;text-decoration:none}.sl-quick-tools a:focus-visible{outline:2px solid #007b76;outline-offset:2px}.sl-quick-tools a:hover{background:#dceee5}</style>
<div class="sl-workspace"><aside class="sl-contents"><div class="sl-contents-inner"><details class="sl-class-lessons"><summary>Danh sách bài · Lớp <?= (int)$lesson['grade'] ?></summary><nav aria-label="Chọn bài trong lớp"><?php foreach(digital_topics() as $classTopic): if($classTopic['grade']!==(int)$lesson['grade'])continue;$classLessons=digital_topic_lessons($classTopic['id']);if(!$classLessons)continue; ?><strong><?= e($classTopic['title']) ?></strong><?php foreach($classLessons as $classLesson): ?><a href="/bai-hoc.php?lesson=<?= e($classLesson['key']) ?>" <?= $classLesson['key']===$key?'aria-current="page"':'' ?>><?= e($classLesson['title']) ?></a><?php endforeach;endforeach; ?></nav></details><p class="sl-eyebrow">HÀNH TRÌNH BÀI HỌC</p><nav class="sl-stages" aria-label="Tiến trình bài học"><?php foreach($navigation as $stageId=>$stage): ?><a href="#<?= e($stageId) ?>" class="<?= e($stage['color']) ?>"><span class="sl-icon"><?= sl_icon($stage['icon']) ?></span><span><?= e($stage['label']) ?></span></a><?php endforeach; ?></nav><div class="sl-read-progress"><label for="lessonProgress">Vị trí đọc <span id="lessonPercent">0%</span></label><progress id="lessonProgress" max="100" value="0"></progress></div></div></aside><div class="sl-reading-column">
<div class="sl-toolbar"><div class="sl-view-links"><a class="button dark" href="#<?= e($firstSection) ?>">Bài học</a><a class="button outline" href="#nguon">Nguồn &amp; đối chiếu</a></div><button class="button outline" id="toggleGallery" type="button">Ảnh: chuyển sang dạng lưới</button><div class="sl-font-tools" aria-label="Điều chỉnh cỡ chữ"><button type="button" id="fontDown" aria-label="Giảm cỡ chữ">A−</button><button type="button" id="fontUp" aria-label="Tăng cỡ chữ">A+</button></div><button class="button outline" id="toggleSections" type="button">Thu gọn các phần</button></div>
<?php $practiceShown=false;foreach($orderedSections as $s): if($s['id']==='van-dung'){ ?><details class="sl-section violet" id="luyen-tap" open><summary><span class="sl-icon"><?= sl_icon('quiz') ?></span><h2><?= e($presentation['luyen-tap']['label']) ?></h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Tự kiểm tra và làm lại. Kết quả luyện tập không thay thế đánh giá của giáo viên.</p><?php if($isDraftPreview&&!$lesson['practice']): ?><p>Cần bổ sung tư liệu để tạo câu luyện tập có đáp án.</p><?php endif; ?><div id="practiceWorkspace"></div><p id="practiceScore" role="status"></p><button class="button outline" type="button" id="resetPractice">Làm lại các câu luyện tập</button></div></details>
<?php $practiceShown=true;} $stage=$presentation[$s['id']]??['label'=>$s['title'],'icon'=>$s['icon'],'color'=>$s['color']]; ?><details class="sl-section <?= e($stage['color']) ?>" id="<?= e($s['id']) ?>" open><summary><span class="sl-icon"><?= sl_icon($stage['icon']) ?></span><div><span class="sl-stage-label"><?= e($stage['label']) ?></span><h2><?= e($s['title']) ?></h2></div><span class="sl-chevron">⌄</span></summary><div class="sl-content"><?php foreach($s['blocks'] as $b)echo sl_block($b,$asset); ?></div></details><?php endforeach; ?>
<?php if(!$practiceShown): ?><details class="sl-section violet" id="luyen-tap" open><summary><span class="sl-icon"><?= sl_icon('quiz') ?></span><h2><?= e($presentation['luyen-tap']['label']) ?></h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Tự kiểm tra và làm lại. Kết quả luyện tập không thay thế đánh giá của giáo viên.</p><?php if($isDraftPreview&&!$lesson['practice']): ?><p>Cần bổ sung tư liệu để tạo câu luyện tập có đáp án.</p><?php endif; ?><div id="practiceWorkspace"></div><p id="practiceScore" role="status"></p><button class="button outline" type="button" id="resetPractice">Làm lại các câu luyện tập</button></div></details>
<?php endif; ?>
<details class="sl-section rose" id="submissionPanel" open><summary><span class="sl-icon"><?= sl_icon('pencil') ?></span><h2>Bài nộp cho giáo viên</h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><h3><?= e($lesson['assignment']['title']) ?></h3><p><?= e($lesson['assignment']['prompt']) ?></p><?= sl_source($lesson['assignment']['source']) ?><?php if($isDraftPreview): ?><p class="activity-note">Xem trước yêu cầu và tiêu chí bài nộp.</p><?php else: ?><p class="activity-note">Đăng nhập tài khoản học tập để lưu nháp và nộp bài.</p><form id="submissionForm"><div class="sl-ident"><label>Học sinh<input id="studentName" readonly></label><label>Lớp<input id="studentClass" readonly></label></div><label for="submissionText">Nội dung bài làm</label><textarea id="submissionText" rows="5" maxlength="30000"></textarea><div class="sl-actions"><button class="button dark" id="submitLocal" type="submit" disabled>Nộp bài cho giáo viên</button><button id="exportSubmission" type="button" class="button outline">Tải bài làm</button><button id="editSubmission" type="button" hidden>Sửa bài</button></div><p id="submissionStatus" role="status"></p><p id="submissionReceipt" class="sl-evidence" hidden></p></form><?php endif; ?><div class="submission-rubric"><h3>Tiêu chí đánh giá</h3><?php $rubric=$lesson['assignment']['rubric']; if(is_array($rubric)): ?><ul><?php foreach($rubric as $criterion): ?><li><?= e($criterion) ?></li><?php endforeach; ?></ul><?php else: ?><p><?= e($rubric) ?></p><?php endif; ?></div></div></details>
<?php if($mediaLinks): ?><details class="sl-section teal" id="media" open><summary><span class="sl-icon"><?= sl_icon('book') ?></span><div><span class="sl-stage-label">HỌC QUA HÌNH ẢNH</span><h2>Quan sát để kết nối kiến thức</h2></div><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Chọn bộ ảnh để trở lại đúng phần kiến thức liên quan. Bấm vào ảnh trong bài để xem lớn; dùng công cụ ảnh để đổi giữa lưới và trượt ngang.</p><div class="sl-media-index"><?php foreach($mediaLinks as $media): ?><a href="#<?= e($media['id']) ?>"><?= sl_icon('book') ?><span><?= e($media['title']) ?><small><?= (int)$media['count'] ?> hình ảnh</small></span></a><?php endforeach; ?></div></div></details><?php endif; ?>
<?php if($hasMap): ?><details class="sl-section teal" id="bando"><summary><span class="sl-icon"><?= sl_icon('leaf') ?></span><h2>Kết nối địa phương trên bản đồ</h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><p>Quan sát ảnh vệ tinh, đổi sang địa hình 3D để xem địa hình. Các điểm từ kho bản đồ là tọa độ tham khảo, chưa xác minh thực địa.</p><button type="button" class="button dark" data-load-lesson-map="<?= e($key) ?>">Tải bản đồ vệ tinh / 3D</button><iframe title="Bản đồ địa điểm trong bài" data-lesson-map hidden style="width:100%;height:550px;border:0;border-radius:14px" allow="fullscreen" allowfullscreen></iframe></div></details><?php endif; ?>
<details class="sl-section teal" id="nguon"><summary><span class="sl-icon"><?= sl_icon('source') ?></span><h2>Nguồn và hồ sơ đối chiếu</h2><span class="sl-chevron">⌄</span></summary><div class="sl-content"><?php if($isDraftPreview): ?>
<?php foreach($lesson['draft_references'] as $ref): ?><p><a href="<?= e($ref['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($ref['title']) ?></a> <?= e($ref['page']) ?></p><?php endforeach; ?>
<?php if(!$lesson['draft_references']): ?><p>Cần bổ sung tư liệu.</p><?php endif; ?>
<?php else: foreach($lesson['sources'] as $s): ?><h3><?= e($s['title']) ?></h3><p>Trang in <?= e($s['pages']) ?>. Mở trang đối chiếu: <?php foreach($s['pdf'] as $n): ?><a target="_blank" rel="noopener" href="<?= e(reconciliation_source_image($s['id'],(int)$n)) ?>">PDF <?= $n ?></a> · <?php endforeach; ?></p><?php endforeach; ?><details><summary>Cách xử lý các hoạt động nguồn</summary><table><thead><tr><th>Nguồn</th><th>Hoạt động</th><th>Nơi giữ nội dung</th></tr></thead><tbody><?php foreach($lesson['coverage'] as $row): ?><tr><td><?= e($row['unit']) ?></td><td><?= e($row['source_activity']) ?></td><td><a href="#<?= e($row['target']) ?>"><?= e($row['target']) ?></a></td></tr><?php endforeach; ?></tbody></table></details><?php if(!empty($lesson['additional_sources'])): ?><details><summary>Nguồn đối chiếu bổ sung</summary><?php foreach($lesson['additional_sources'] as $reference): ?><p><strong><?= e($reference['title']) ?></strong><br><?= e($reference['agency']) ?><?php if(preg_match('~^https?://~i',$reference['url'])): ?> · <a href="<?= e($reference['url']) ?>" target="_blank" rel="noopener">Mở nguồn</a><?php endif; ?><small class="sl-source">Đối chiếu <?= e(sl_date($reference['checked_at'])) ?> · <?= e($reference['scope']) ?></small></p><?php endforeach; ?></details><?php endif; ?><details><summary>Ghi chú biên tập</summary><ul><?php foreach($lesson['editorial_notes'] as $note): ?><li><?= e($note) ?></li><?php endforeach; ?></ul></details><?php endif; ?></div></details>
<?php if(in_array($key,['l1-le-hoi','l2-le-hoi'],true)): ?><aside class="sl-official" style="margin:18px 0"><h2>📚 Khám phá thêm · Nếp sống văn minh</h2><p><a href="/nep-song-van-minh.php?bai=777">Lễ hội Lồng tồng của dân tộc Tày, Nùng</a></p><p><em>Nội dung tham khảo thêm, được biên tập dựa trên tài liệu tuyên truyền bài trừ hủ tục dành cho các cấp học của tỉnh Hà Giang (trước sáp nhập).</em></p></aside><?php endif; ?></div></div><p id="shareStatus" class="sl-source" role="status"></p></main><dialog id="imageDialog"><button class="button outline" id="closeImage" type="button">Đóng ảnh ×</button><img alt=""><p></p></dialog><footer class="sl-footer">Học liệu số giáo dục địa phương · <a href="/bai-hoc-so.php">Danh mục bài học</a></footer>
<script>window.GDDP_LESSON=<?= json_encode(['key'=>$key,'grade'=>$lesson['grade'],'title'=>$entry['title'],'topicTitle'=>$topic['title']??'','profile'=>$profileName,'defaultGallery'=>$profile['gallery'],'practiceView'=>$profile['practice'],'draftPreview'=>$isDraftPreview],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) ?>;window.GDDP_LEARNER=<?= (int)($_SESSION['learning_uid']??0) ?>;window.GDDP_PRACTICE=<?= json_encode($lesson['practice'],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) ?>;</script><script src="/assets/js/digital-lesson.js?v=20261202-1" defer></script><?php if(!$isDraftPreview): ?><script src="/assets/js/learning-server.js" defer></script><?php endif; ?></body></html>


