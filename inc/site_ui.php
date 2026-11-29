<?php
/** Shared public identity and compilation display metadata. No database writes. */
function gddp_compilation_title(int $grade): string {return 'Nội dung tổng hợp (Tham khảo) giáo dục địa phương lớp '.$grade;}
function gddp_compilation_cover(int $grade): string {return '/assets/img/compilation-covers/lop-'.max(1,min(12,$grade)).'.svg?v=20261128-2';}
function gddp_present_book(array $book): array {if(($book['source_type']??'')==='hop_nhat'&&(int)($book['grade_id']??0)>=1&&(int)$book['grade_id']<=12){$book['title']=gddp_compilation_title((int)$book['grade_id']);$book['cover_image']=gddp_compilation_cover((int)$book['grade_id']);}return $book;}
function gddp_brand(): void {?><a class="gddp-brand" href="/" aria-label="Học liệu số giáo dục địa phương · Trang chủ"><span class="gddp-emblem" aria-hidden="true"><img src="/assets/img/brand-gddp-transparent.webp?v=4" alt="" width="1254" height="1254" fetchpriority="high"><svg class="animated-flag" viewBox="0 0 1254 1254" focusable="false" aria-hidden="true"><defs><linearGradient id="flagRed" x1="0" x2="1"><stop stop-color="#bd0715"/><stop offset=".4" stop-color="#ff3342"/><stop offset=".72" stop-color="#c90b1d"/><stop offset="1" stop-color="#ed2637"/></linearGradient></defs><g transform="translate(936 156) scale(1.22) translate(-936 -156)"><g class="flag-cloth"><path d="M936 156 C1000 136 1040 181 1095 164 S1164 140 1200 156 L1200 306 C1142 286 1104 324 1057 306 S982 292 936 306 Z" fill="url(#flagRed)"><animate attributeName="d" values="M936 156 C1000 136 1040 181 1095 164 S1164 140 1200 156 L1200 306 C1142 286 1104 324 1057 306 S982 292 936 306 Z;M936 156 C1000 174 1040 134 1095 151 S1164 180 1200 164 L1200 314 C1142 330 1104 284 1057 301 S982 324 936 306 Z;M936 156 C1000 148 1040 168 1095 176 S1164 146 1200 147 L1200 297 C1142 296 1104 329 1057 318 S982 296 936 306 Z;M936 156 C1000 136 1040 181 1095 164 S1164 140 1200 156 L1200 306 C1142 286 1104 324 1057 306 S982 292 936 306 Z" dur="2.8s" repeatCount="indefinite"/></path><g><animateTransform attributeName="transform" type="translate" values="0 0;1 -3;-1 2;0 0" dur="2.8s" repeatCount="indefinite"/><path d="M1058 191 L1071 228 L1110 228 L1078 251 L1090 289 L1058 266 L1026 289 L1038 251 L1006 228 L1045 228 Z" fill="#ffe641"/></g></g></g></svg></span><span class="gddp-wordmark"><strong>HỌC LIỆU SỐ GIÁO DỤC ĐỊA PHƯƠNG</strong><small>giaoducdiaphuong.com</small></span></a><script src="/assets/js/site-ui.js?v=20261128-1" defer></script><?php }
function gddp_header(string $active='',string $extra=''): void {
 echo '<link rel="stylesheet" href="/assets/css/unified-header.css?v=2">';
 require __DIR__.'/public_banner.php';
 echo '<script src="/assets/js/unified-header.js?v=2" defer></script>';
 $page=basename($_SERVER['SCRIPT_NAME']??'');
 $tabs=match($page){
 'thu-vien.php','tham-khao-html.php','doc.php','bai-hoc.php','bai-hoc-so.php'=>['Học liệu hợp nhất'=>'/thu-vien.php','Sách HTML'=>'/tham-khao-html.php'],
 'kham-pha.php','nep-song-van-minh.php'=>['Các lễ hội'=>'/kham-pha.php?nhom=le-hoi','Phong tục tập quán'=>'/kham-pha.php?nhom=phong-tuc','Đất và người'=>'/kham-pha.php?nhom=dat-nguoi','Xóa bỏ hủ tục'=>'/kham-pha.php?nhom=hu-tuc'],
 'tra-cuu-xa-phuong.php','ban-do.php'=>['Tra cứu hành chính 124 xã, phường'=>'/tra-cuu-xa-phuong.php','Bản đồ tra cứu lớp kiến thức'=>'/ban-do.php'],
 'bo-suu-tap.php'=>['Hình ảnh'=>'/bo-suu-tap.php?loai=image','Video'=>'/bo-suu-tap.php?loai=video','Âm thanh'=>'/bo-suu-tap.php?loai=audio'],
 'tro-ly-ai.php'=>['Hỏi đáp kiến thức'=>'/tro-ly-ai.php','Biên soạn theo chủ đề'=>'/tro-ly-ai.php?task=compile'],default=>[]};
 if($tabs){$current='/'.$page;if($page==='kham-pha.php')$current.='?nhom='.($_GET['nhom']??'le-hoi');if($page==='nep-song-van-minh.php')$current='/kham-pha.php?nhom='.($_GET['tab']??'hu-tuc');if($page==='bo-suu-tap.php')$current.='?loai='.($_GET['loai']??'image');if($page==='tro-ly-ai.php'&&($_POST['task']??$_GET['task']??'')==='compile')$current.='?task=compile';echo '<div class="gddp-tabs-shell"><nav id="gddpCategoryTabs" class="gddp-category-tabs" aria-label="Danh mục con">';foreach($tabs as $label=>$url)echo '<a href="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'"'.($url===$current?' aria-current="page"':'').'>'.htmlspecialchars($label,ENT_QUOTES,'UTF-8').'</a>';echo '</nav><button class="gddp-tabs-toggle" type="button" aria-controls="gddpCategoryTabs" aria-expanded="true" aria-label="Thu gọn danh mục" title="Thu gọn danh mục">⌃</button></div>';}
 if($extra!=='')echo '<div class="gddp-header-extra">'.$extra.'</div>';
}

function gddp_source_cover(string $series,int $grade): ?string {static $covers;$covers??=json_decode(file_get_contents(__DIR__.'/source_covers.json'),true);return $covers[$series.$grade]??null;}
function gddp_reference_thumbnail(array $book): ?string {
 $text=(string)($book['title']??'').' '.(string)($book['source_ref']??'');$hg=mb_stripos($text,'Hà Giang')!==false||preg_match('/\bHG(?:1[0-2]|[1-9])?\b/i',$text);$tq=mb_stripos($text,'Tuyên Quang')!==false||preg_match('/\bTQ(?:1[0-2]|[1-9])?\b/i',$text);
 if($hg xor $tq)return gddp_source_cover($hg?'hg':'tq',(int)($book['grade_id']??0));
 $cover=(string)($book['cover_image']??'');return preg_match('~^(?:https?://|/)~i',$cover)?$cover:null;
}
