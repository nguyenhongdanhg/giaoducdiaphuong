<?php
require_once file_exists(__DIR__.'/config/config.php')?__DIR__.'/config/config.php':dirname(__DIR__).'/config/config.php';
require_once file_exists(__DIR__.'/inc/digital_lessons.php')?__DIR__.'/inc/digital_lessons.php':dirname(__DIR__).'/inc/digital_lessons.php';
$key=(string)($_GET['lesson']??'l12-bdkh');$entry=digital_lesson($key);if(!$entry){http_response_code(404);exit('Không tìm thấy bài học.');}
if(($entry['renderer']??'')==='structured'){require dirname(__FILE__).(is_file(__DIR__.'/inc/structured_lesson.php')?'/inc/structured_lesson.php':'/../inc/structured_lesson.php');exit;}
$html=file_get_contents(__DIR__.'/hoclieu/'.$key.'/index.html');
$html=str_replace('<head>','<head><base href="'.e($entry['asset_path']).'">',$html);
$html=str_replace('<head>','<head><script>window.GDDP_LEARNER='.json_encode((int)($_SESSION['learning_uid']??0)).';</script>',$html);
$html=str_replace('</body>','<script src="/assets/js/learning-server.js" defer></script></body>',$html);
header('Cache-Control: no-store');echo $html;
