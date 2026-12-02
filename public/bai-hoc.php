<?php
require_once is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php';
require_once file_exists(__DIR__.'/config/config.php')?__DIR__.'/config/config.php':dirname(__DIR__).'/config/config.php';
require_once file_exists(__DIR__.'/inc/digital_lessons.php')?__DIR__.'/inc/digital_lessons.php':dirname(__DIR__).'/inc/digital_lessons.php';
$key=(string)($_GET['lesson']??'l12-bdkh');$entry=digital_lesson($key);if(!$entry){http_response_code(404);exit('Không tìm thấy bài học.');}
if(($entry['renderer']??'')==='structured'){require dirname(__FILE__).(is_file(__DIR__.'/inc/structured_lesson.php')?'/inc/structured_lesson.php':'/../inc/structured_lesson.php');exit;}
$html=file_get_contents(__DIR__.'/hoclieu/'.$key.'/index.html');
require_once (is_file(__DIR__.'/inc/public_lesson_edits.php') ? __DIR__ : dirname(__DIR__)).'/inc/public_lesson_edits.php';
$lessonSource = gddp_lesson_source($key);
if ($lessonSource) {
    $lessonData = json_encode(gddp_lesson_public_data($key, $lessonSource), JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    $html = str_replace('</head>', '<script type="application/json" id="publicLessonData">'.$lessonData.'</script></head>', $html);
}
$html=str_replace('<head>','<head><base href="'.e($entry['asset_path']).'">',$html);
$html=str_replace('<head>','<head><script>window.GDDP_LESSON='.json_encode(['key'=>$key,'grade'=>$entry['grade'],'title'=>$entry['title'],'topicTitle'=>digital_topic((string)($entry['topic_id']??''))['title']??''],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG).';window.GDDP_LEARNER='.json_encode((int)($_SESSION['learning_uid']??0)).';</script>',$html);
$html=str_replace('app.js?v=20261128-map3d', 'app.js?v=20261202-public-edit', $html);
$topic=digital_topic((string)($entry['topic_id']??''));
$html=str_replace('</head>','<link rel="stylesheet" href="/assets/css/lesson-typography.css"></head>',$html);
$html=str_replace('<body>','<body data-grade="'.(int)$entry['grade'].'">'.($topic?'<nav class="sl-heading-path" aria-label="Vị trí bài học" style="padding:12px 24px"><a href="/bai-hoc-so.php?lop='.(int)$entry['grade'].'">Lớp '.(int)$entry['grade'].'</a><span>›</span><a href="/bai-hoc-so.php?chu-de='.e($topic['id']).'">'.e($topic['title']).'</a><span>›</span><span>'.e($entry['title']).'</span></nav>':''),$html);
ob_start();gddp_brand();$sharedBrand=ob_get_clean();
$html=preg_replace('~<a class="brand"[^>]*>.*?</a>~s',$sharedBrand,$html,1);
$html=str_replace('<header class="topbar">','<header class="topbar gddp-legacy-header">',$html);
$html=str_replace('</head>','<link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"></head>',$html);
$html=str_replace('</body>','<aside style="padding:16px;text-align:center"><a href="/tro-ly-ai.php?lesson='.rawurlencode($key).'">Hỏi trợ lý AI về bài học này</a></aside></body>',$html);
$html=str_replace('</body>','<script src="/assets/js/learning-server.js" defer></script></body>',$html);
header('Cache-Control: no-store');echo $html;
