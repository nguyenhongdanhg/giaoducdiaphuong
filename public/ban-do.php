<?php
require_once is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php';

require_once is_file(__DIR__.'/config/config.php')?__DIR__.'/config/config.php':dirname(__DIR__).'/config/config.php';
require_once is_file(__DIR__.'/inc/digital_lessons.php')?__DIR__.'/inc/digital_lessons.php':dirname(__DIR__).'/inc/digital_lessons.php';
require_once (is_file(__DIR__.'/inc/public_map_places.php') ? __DIR__ : dirname(__DIR__)).'/inc/public_map_places.php';
header('Cache-Control: no-store');
$data=gddp_map_places();$links=[];
foreach($data['places']??[] as $place){$lessons=[];foreach($place['lessons']??[] as $key){$l=digital_lesson($key);if($l)$lessons[]=['key'=>$key,'title'=>$l['title'],'grade'=>(int)$l['grade']];}if($lessons)$links[]=['name'=>$place['name'],'lessons'=>$lessons];}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bản đồ số · Học liệu số giáo dục địa phương</title><link rel="stylesheet" href="/assets/css/map-hub.css?v=20261129-4"><link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"></head><body>
<?php gddp_header(); ?>
<main><iframe id="fullMap" data-src="/bandoso/index.html?v=20261129-4" title="Bản đồ số đầy đủ: địa điểm, ảnh, video, âm thanh, chỉ đường và công cụ khám phá" allow="fullscreen; geolocation; microphone" allowfullscreen></iframe><aside id="relatedPanel" hidden><header><h1>Bài học liên quan</h1><button id="closeRelated" type="button" aria-label="Đóng bài học liên quan">×</button></header><p id="relatedContext">Chọn một địa điểm trên bản đồ để xem bài học đã liên kết.</p><label for="relatedSearch">Tìm địa danh hoặc bài học</label><input id="relatedSearch" type="search" placeholder="Nhập từ khóa…"><button id="relatedAll" type="button">Tất cả địa điểm</button><div id="relatedLessons"></div><a href="/ban-do-tra-cuu.php">Tra cứu địa điểm theo lớp</a><details><summary>Nguồn và trạng thái đối chiếu</summary><p>Bản đồ đầy đủ sử dụng các kho dữ liệu và dịch vụ của bản đồ gốc. Thông tin địa danh, mô tả, tọa độ và nội dung AI chưa được xác nhận đồng nhất với bản biên tập bài học. Nguồn tham khảo: <a href="https://noitruxinman.edu.vn/bandoso/" target="_blank" rel="noopener">Bản đồ số Xín Mần</a>.</p></details></aside></main>
<script id="mapLessonLinks" type="application/json"><?= json_encode($links,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><script src="/assets/js/map-hub.js?v=20261129-4" defer></script></body></html>

