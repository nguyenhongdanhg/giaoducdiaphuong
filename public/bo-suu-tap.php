<?php
require_once is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php';

require file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';

$kind=(string)($_GET['loai']??'image');if(!in_array($kind,['image','video','audio'],true))$kind='image';$kindLabel=['image'=>'Hình ảnh','video'=>'Video','audio'=>'Âm thanh'][$kind];
$grade = isset($_GET['lop']) ? (int)$_GET['lop'] : 0;
$bookId = isset($_GET['book']) ? (int)$_GET['book'] : 0;

$mediaDirectory = (is_file(__DIR__.'/inc/public_media.php') ? __DIR__ : dirname(__DIR__)).'/inc';
require_once $mediaDirectory.'/public_media.php';
$topicFilter = (string)($_GET['chu-de'] ?? '');
$topicGroups = [];
$videoGroups = [];
if ($kind === 'image') {
    require_once (is_file(__DIR__.'/inc/public_images.php') ? __DIR__ : dirname(__DIR__)).'/inc/public_images.php';
    [$items, $topicGroups] = gddp_public_images(__DIR__, $grade, $topicFilter);
} else {
    $items = gddp_public_media($kind, $grade, $bookId);
    if ($kind === 'video' && !$grade && !$bookId) {
        $videoGroups = require $mediaDirectory.'/collection_videos.php';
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
.gal-video-link{display:block;height:100%;color:var(--text);text-decoration:none}
.gal-video-link:focus-visible{outline:3px solid #265ee8;outline-offset:-3px}
.gal-video-preview{position:relative;display:grid;place-items:center;aspect-ratio:16/9;background:#172134;overflow:hidden}
.gal-video-preview img{position:absolute;inset:0;height:100%;object-fit:cover;cursor:pointer}
.gal-video-play{position:relative;display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:#172134;color:#fff;font-size:1.1rem;pointer-events:none}
.gal-video-title{display:block;padding:10px 12px;font-size:.85rem;font-weight:700}
.gal-video-dialog{box-sizing:border-box;width:min(960px,calc(100% - 24px));max-height:calc(100% - 24px);padding:0;border:0;border-radius:14px;background:#172134;color:#fff}
.gal-video-dialog::backdrop{background:rgba(10,16,28,.84)}
.gal-video-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px}
.gal-video-toolbar h2{margin:0;font-size:clamp(.9rem,2.2vw,1.1rem)}
.gal-video-toolbar button{flex-shrink:0;padding:7px 10px;border:1px solid #aab7cc;border-radius:6px;background:transparent;color:#fff;cursor:pointer}
.gal-video-stage{display:grid;place-items:center;background:#000}
.gal-video-stage iframe{display:block;width:100%;height:auto;aspect-ratio:16/9;border:0}
.gal-video-stage:fullscreen iframe{width:min(100%,177.78vh)}
.gal-video-source{color:#d6e4fc;font-size:.85rem}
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

  <?php if (!$items && !$videoGroups): ?>
    <div class="gal-empty">Chưa có tư liệu nào trong phạm vi này.</div>
  <?php endif; ?>

  <div class="gal-grid">
    <?php foreach ($videoGroups as $group => $videos): ?>
      <h2 class="gal-topic"><?= e($group) ?></h2>
      <?php foreach ($videos as $id => $title): ?>
        <figure class="gal-card">
          <a class="gal-video-link" href="https://www.youtube.com/watch?v=<?= e($id) ?>"
             data-video-id="<?= e($id) ?>" aria-haspopup="dialog">
            <span class="gal-video-preview">
              <img src="https://i.ytimg.com/vi/<?= e($id) ?>/hqdefault.jpg" alt="" loading="lazy" width="480" height="360">
              <span class="gal-video-play" aria-hidden="true">▶</span>
            </span>
            <span class="gal-video-title"><?= e($title) ?></span>
          </a>
        </figure>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <?php if ($videoGroups && $items): ?><h2 class="gal-topic">Video theo bài học</h2><?php endif; ?>
    <?php  $lastTopic=null;foreach ($items as $it): $pg = $it['page']; ?>
      <?php if($kind==='image'&&$lastTopic!==$it['topic']):$lastTopic=$it['topic'];$t=$topicGroups[$lastTopic];?><h2 class="gal-topic">Lớp <?= (int)$t['grade'] ?> · <?= e($t['title']) ?></h2><?php endif;?>
      <figure class="gal-card">
        <?php if($kind==='audio'):?><audio controls preload="none" src="<?= e($it['url']) ?>"></audio><?php elseif($kind==='video'):?><?php if(preg_match('~\.(mp4|webm)(?:[?#]|$)~i',$it['url'])):?><video controls preload="none" style="width:100%" src="<?= e($it['url']) ?>"></video><?php elseif(preg_match('~^https?://~i',$it['url'])):?><a href="<?= e($it['url']) ?>" target="_blank" rel="noopener noreferrer">Xem video nguồn</a><?php endif;?><?php else:?><img class="media-zoom" src="<?= e($it['url']) ?>" alt="<?= e($it['caption']) ?>" loading="lazy"
             data-caption="<?= e($it['caption']) ?>" data-full="<?= e($it['url']) ?>"><?php endif;?>
        <figcaption class="gal-meta">
          <b><?= e($it['caption'] !== '' ? $it['caption'] : 'Hình minh hoạ') ?></b>
          <?php if($kind==='image'):?><a href="/bai-hoc.php?lesson=<?= e($pg['lesson_key']) ?>"><?= e($pg['topic_title']) ?> ↗</a><div>Nguồn: <?= e($it['source']) ?> · trang PDF <?= (int)$it['pdf'] ?></div><?php else:?><a href="/doc.php?book=<?= (int)$pg['book_id'] ?>&p=<?= (int)$pg['page_no'] ?>">Lớp <?= (int)$pg['grade_id'] ?> · <?= e($pg['book_title']) ?> — <?= e($pg['topic_title']) ?></a><?php endif;?>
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
<?php if ($videoGroups): ?>
<dialog id="collectionVideo" class="gal-video-dialog" aria-labelledby="collectionVideoTitle">
  <div class="gal-video-toolbar">
    <h2 id="collectionVideoTitle"></h2>
    <button type="button" data-video-close autofocus>Đóng</button>
  </div>
  <div class="gal-video-stage" data-video-stage></div>
  <div class="gal-video-toolbar">
    <a class="gal-video-source" data-video-source target="_blank" rel="noopener noreferrer">Mở trên YouTube ↗</a>
    <button type="button" data-video-fullscreen hidden>Toàn màn hình</button>
  </div>
</dialog>
<script src="/assets/js/collection-video.js" defer></script>
<?php endif; ?>
<script src="/assets/js/site.js" defer></script>
</body>
</html>

