<?php
require_once is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php';

require file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';

$kind=(string)($_GET['loai']??'image');if(!in_array($kind,['image','video','audio'],true))$kind='image';$kindLabel=['image'=>'Hình ảnh','video'=>'Video','audio'=>'Âm thanh'][$kind];
$grade = isset($_GET['lop']) ? (int)$_GET['lop'] : 0;
$bookId = isset($_GET['book']) ? (int)$_GET['book'] : 0;

// Gom toàn bộ ảnh nằm trong nội dung các bài (khối image + gallery) và ảnh tải lên ở thư viện media
$sql = "SELECT p.id, p.book_id, p.page_no, p.title AS topic_title, p.content, b.title AS book_title, b.source_type, b.grade_id, g.name AS grade_name
        FROM pages p
        JOIN books b ON b.id = p.book_id
        LEFT JOIN grades g ON g.id = b.grade_id
        WHERE b.status IN ('da_duyet','da_xuat_ban') AND COALESCE(p.needs_review,0)=0";
$params = [];
if ($grade) { $sql .= " AND b.grade_id = ?"; $params[] = $grade; }
if ($bookId) { $sql .= " AND p.book_id = ?"; $params[] = $bookId; }
$sql .= " ORDER BY b.grade_id, b.title, p.page_no";
$rows=[];if($kind!=='image'){ $st = db()->prepare($sql); $st->execute($params); $rows = $st->fetchAll(); }

$items = [];
foreach ($rows as $r) {
    if(($r['source_type']??'')==='hop_nhat')$r['book_title']=gddp_compilation_title((int)$r['grade_id']);
    $blocks = json_decode((string)$r['content'], true);
    if (!is_array($blocks)) continue;
    foreach ($blocks as $b) {
        $type = $b['type'] ?? '';
        if ($type === $kind && trim((string)($b['url'] ?? '')) !== '') {
            $items[] = ['url' => $b['url'], 'caption' => $b['caption'] ?? '', 'page' => $r];
        } elseif ($type === 'gallery' || $type === 'media_row') {
            foreach ((array)($b['items'] ?? []) as $it) {
                if (($it['type']??'image')!==$kind || trim((string)($it['url'] ?? '')) === '') continue;
                $items[] = ['url' => $it['url'], 'caption' => $it['caption'] ?? ($b['caption'] ?? ''), 'page' => $r];
            }
        }
    }
}

$uploaded = [];
try {
    // Images are exclusively taken from structured merged lessons.
} catch (PDOException $ex) {}

$topicFilter=(string)($_GET['chu-de']??'');$topicGroups=[];
if($kind==='image'){
 require_once is_file(__DIR__.'/inc/digital_lessons.php')?__DIR__.'/inc/digital_lessons.php':dirname(__DIR__).'/inc/digital_lessons.php';
 $seen=[];
 foreach(digital_topics() as $topic){
  if($grade&&(int)$topic['grade']!==$grade)continue;
  foreach(digital_topic_lessons($topic['id']) as $entry){
   $base=__DIR__.'/hoclieu/'.$entry['key'];$file=$base.'/lesson.json';
   if(!is_file($file))continue;
   $lesson=json_decode(file_get_contents($file),true);if(!is_array($lesson))continue;
   $legacy=($entry['renderer']??'')!=='structured';
   $images=[$lesson['hero']??[]];
   if($legacy)foreach($lesson['sections']??[] as $section)foreach($section['blocks']??[] as $block)if(($block['type']??'')==='IMG'&&!empty($block['source'])&&!empty($block['caption'])&&!preg_match('/^Bảng\\s/iu',$block['caption']))$images[]=['path'=>$block['file']??'','caption'=>$block['caption'],'source'=>str_replace(['[1]','[2]'],['TQ12','HG12'],$block['source']),'legacy_crop'=>true];
   foreach($lesson['sections']??[] as $section)foreach($section['blocks']??[] as $block)if(($block['type']??'')==='gallery')foreach($block['items']??[] as $im)$images[]=$im;
   foreach($images as $im){
    $p=(string)($im['path']??'');$box=$im['bbox']??[];
    if(!preg_match('~^assets/[a-zA-Z0-9_.-]+\\.(jpg|jpeg|png|webp)$~iD',$p)||(empty($im['legacy_crop'])&&(count($box)!==4||empty($im['pdf'])))||!is_file($base.'/'.$p)||empty($im['source']))continue;
    $url=$entry['asset_path'].$p;$finger=$topic['id'].'|'.(!empty($im['legacy_crop'])?$url:($im['source'].'|'.$im['pdf'].'|'.json_encode($box)));
    if(isset($seen[$finger]))continue;$seen[$finger]=true;
    $topicGroups[$topic['id']]=['title'=>$topic['title'],'grade'=>$topic['grade']];
    if($topicFilter!==''&&$topicFilter!==$topic['id'])continue;
    $items[]=['url'=>$url,'caption'=>$im['caption']??'','source'=>$im['source'],'pdf'=>$im['pdf']??null,'topic'=>$topic['id'],'page'=>['grade_id'=>$entry['grade'],'topic_title'=>$entry['title'],'lesson_key'=>$entry['key']]];
   }
  }
 }
}

$grades = db()->query("SELECT id, name FROM grades ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bộ sưu tập <?= e($kindLabel) ?> — <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<?php if (function_exists('brand_asset') && ($lg = brand_asset('favicon.svg'))): ?><link rel="icon" href="<?= e($lg) ?>" type="image/svg+xml"><?php endif; ?>
<style>
.gal-bar{display:flex;gap:8px;flex-wrap:wrap;margin:20px 0 6px}
.gal-bar a{padding:8px 14px;border-radius:999px;border:1px solid var(--line);background:#fff;
  color:#41506b;text-decoration:none;font-weight:700;font-size:.86rem}
.gal-bar a.on{background:var(--blue);border-color:var(--blue);color:#fff}
.gal-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:16px;margin:22px 0 60px}
.gal-card{margin:0;background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;
  box-shadow:0 6px 16px rgba(16,24,40,.06);display:flex;flex-direction:column}
.gal-card img{width:100%;height:170px;object-fit:contain;background:#eef3ef;cursor:zoom-in;display:block;transition:transform .25s}
.gal-card:hover img{transform:scale(1.03)}
.gal-meta{padding:9px 11px;font-size:.8rem;color:var(--muted)}
.gal-meta b{display:block;color:var(--text);font-size:.85rem;margin-bottom:2px}
.gal-meta a{color:var(--blue);text-decoration:none;font-weight:700}
.gal-empty{padding:40px;text-align:center;color:var(--muted)}
.gal-topic{grid-column:1/-1;margin:20px 0 0;padding:12px 16px;border-left:4px solid #187c68;background:#edf6f1;color:#15584b;border-radius:8px}.gal-topic-filter{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin:18px 0}.gal-topic-filter select{max-width:100%;padding:10px;border:1px solid #cbded5;border-radius:8px}.gal-grid{margin-bottom:28px}
</style>
<link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"></head>
<body class="ht-body">
<?php gddp_header(""); ?>



<main class="wrap" style="width:min(1440px,calc(100% - 32px));margin:auto">
  <div class="gal-bar">
    <a href="?loai=<?= e($kind) ?>" class="<?= !$grade && !$bookId ? 'on' : '' ?>">Tất cả</a>
    <?php foreach ($grades as $g): ?>
      <a href="?loai=<?= e($kind) ?>&amp;lop=<?= (int)$g['id'] ?>" class="<?= $grade === (int)$g['id'] && !$bookId ? 'on' : '' ?>">Lớp <?= (int)$g['id'] ?></a>
    <?php endforeach; ?>
  </div>
  <?php if($kind==='image'):?><form class="gal-topic-filter" method="get"><input type="hidden" name="loai" value="image"><input type="hidden" name="lop" value="<?= $grade ?>"><label for="topicFilter">Chủ đề</label><select id="topicFilter" name="chu-de"><option value="">Tất cả chủ đề</option><?php foreach($topicGroups as $id=>$t):?><option value="<?= e($id) ?>" <?= $topicFilter===$id?'selected':'' ?>>Lớp <?= (int)$t['grade'] ?> · <?= e($t['title']) ?></option><?php endforeach;?></select><button type="submit">Lọc</button><span><?= count($items) ?> ảnh minh họa cắt riêng</span></form><?php endif;?>
  <?php if ($bookId&&$kind!=='image'): ?>
    <p style="margin:10px 0 0;color:var(--muted);font-size:.9rem">Đang lọc theo một sách — <a href="?loai=<?= e($kind) ?>&amp;lop=<?= $grade ?>" style="color:var(--blue)">bỏ lọc sách</a></p>
  <?php endif; ?>

  <?php if (!$items && !$uploaded): ?>
    <div class="gal-empty">Chưa có tư liệu nào trong phạm vi này.</div>
  <?php endif; ?>

  <div class="gal-grid">
    <?php  $lastTopic=null;foreach ($items as $it): $pg = $it['page']; if(!preg_match('~^(https?://|/(?!/))~i',(string)$it['url']))continue; ?>
      <?php if($kind==='image'&&$lastTopic!==$it['topic']):$lastTopic=$it['topic'];$t=$topicGroups[$lastTopic];?><h2 class="gal-topic">Lớp <?= (int)$t['grade'] ?> · <?= e($t['title']) ?></h2><?php endif;?>
      <figure class="gal-card">
        <?php if($kind==='audio'):?><audio controls preload="none" src="<?= e($it['url']) ?>"></audio><?php elseif($kind==='video'):?><?php if(preg_match('~\\.(mp4|webm)(?:[?#]|$)~i',$it['url'])):?><video controls preload="none" style="width:100%" src="<?= e($it['url']) ?>"></video><?php elseif(preg_match('~^https?://~i',$it['url'])):?><a href="<?= e($it['url']) ?>" target="_blank" rel="noopener noreferrer">Xem video nguồn</a><?php endif;?><?php else:?><img class="media-zoom" src="<?= e($it['url']) ?>" alt="<?= e($it['caption']) ?>" loading="lazy"
             data-caption="<?= e($it['caption']) ?>" data-full="<?= e($it['url']) ?>"><?php endif;?>
        <figcaption class="gal-meta">
          <b><?= e($it['caption'] !== '' ? $it['caption'] : 'Hình minh hoạ') ?></b>
          <?php if($kind==='image'):?><a href="/bai-hoc.php?lesson=<?= e($pg['lesson_key']) ?>"><?= e($pg['topic_title']) ?> ↗</a><div>Nguồn: <?= e($it['source']) ?><?php if($it['pdf']!==null):?> · trang PDF <?= (int)$it['pdf'] ?><?php endif;?></div><?php else:?><a href="/doc.php?book=<?= (int)$pg['book_id'] ?>&p=<?= (int)$pg['page_no'] ?>">Lớp <?= (int)$pg['grade_id'] ?> · <?= e($pg['book_title']) ?> — <?= e($pg['topic_title']) ?></a><?php endif;?>
        </figcaption>
      </figure>
    <?php endforeach; ?>

  </div>
</main>

<div id="siteModal" hidden>
  <div class="site-modal-card" role="dialog" aria-modal="true">
    <button type="button" class="mm-close" aria-label="Đóng">✕</button>
    <div id="siteModalBody"></div>
  </div>
</div>
<script src="/assets/js/site.js" defer></script>
</body>
</html>

