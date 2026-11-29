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
$st = db()->prepare($sql); $st->execute($params); $rows = $st->fetchAll();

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
    if($kind==='image'&&!$grade&&!$bookId)$uploaded = db()->query("SELECT url, caption FROM media WHERE type='image' ORDER BY id DESC LIMIT 200")->fetchAll();
} catch (PDOException $ex) {}

$books = db()->query("SELECT id, title, source_type, grade_id FROM books WHERE status IN ('da_duyet','da_xuat_ban') ORDER BY grade_id, title")->fetchAll();
$books=array_map('gddp_present_book',$books);
$grades = db()->query("SELECT id, name FROM grades ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bộ sưu tập hình ảnh — <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<?php if (function_exists('brand_asset') && ($lg = brand_asset('favicon.svg'))): ?><link rel="icon" href="<?= e($lg) ?>" type="image/svg+xml"><?php endif; ?>
<style>
.gal-hero{background:linear-gradient(135deg,#0f3dba,#2b5fd0 55%,#7c3aed);color:#fff;padding:38px 0 34px}
.gal-hero h1{margin:0 0 8px;font-size:clamp(1.6rem,3.4vw,2.3rem)}
.gal-hero p{margin:0;opacity:.9;max-width:680px}
.gal-bar{display:flex;gap:8px;flex-wrap:wrap;margin:20px 0 6px}
.gal-bar a{padding:8px 14px;border-radius:999px;border:1px solid var(--line);background:#fff;
  color:#41506b;text-decoration:none;font-weight:700;font-size:.86rem}
.gal-bar a.on{background:var(--blue);border-color:var(--blue);color:#fff}
.gal-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:16px;margin:22px 0 60px}
.gal-card{margin:0;background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;
  box-shadow:0 6px 16px rgba(16,24,40,.06);display:flex;flex-direction:column}
.gal-card img{width:100%;height:170px;object-fit:cover;cursor:zoom-in;display:block;transition:transform .25s}
.gal-card:hover img{transform:scale(1.03)}
.gal-meta{padding:9px 11px;font-size:.8rem;color:var(--muted)}
.gal-meta b{display:block;color:var(--text);font-size:.85rem;margin-bottom:2px}
.gal-meta a{color:var(--blue);text-decoration:none;font-weight:700}
.gal-empty{padding:40px;text-align:center;color:var(--muted)}
</style>
<link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"></head>
<body class="ht-body">
<?php gddp_header(""); ?>

<section class="gal-hero"><div class="wrap">
  <h1>Bộ sưu tập <?= e($kindLabel) ?></h1>
  <p>Tư liệu đa phương tiện từ các bài học đã duyệt, sắp xếp theo lớp và chủ đề.</p>
</div></section>

<main class="wrap">
  <div class="gal-bar"><?php foreach(["image"=>"Hình ảnh","video"=>"Video","audio"=>"Âm thanh"] as $k=>$label):?><a class="<?= $kind===$k?'on':'' ?>" href="?loai=<?= e($k) ?>"><?= e($label) ?></a><?php endforeach;?></div><div class="gal-bar">
    <a href="?loai=<?= e($kind) ?>" class="<?= !$grade && !$bookId ? 'on' : '' ?>">Tất cả</a>
    <?php foreach ($grades as $g): ?>
      <a href="?loai=<?= e($kind) ?>&amp;lop=<?= (int)$g['id'] ?>" class="<?= $grade === (int)$g['id'] && !$bookId ? 'on' : '' ?>"><?= e($g['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if ($bookId): ?>
    <p style="margin:10px 0 0;color:var(--muted);font-size:.9rem">Đang lọc theo một sách — <a href="?loai=<?= e($kind) ?>&amp;lop=<?= $grade ?>" style="color:var(--blue)">bỏ lọc sách</a></p>
  <?php endif; ?>

  <?php if (!$items && !$uploaded): ?>
    <div class="gal-empty">Chưa có tư liệu nào trong phạm vi này.</div>
  <?php endif; ?>

  <div class="gal-grid">
    <?php foreach ($items as $it): $pg = $it['page']; if(!preg_match('~^(https?://|/(?!/))~i',(string)$it['url']))continue; ?>
      <figure class="gal-card">
        <?php if($kind==='audio'):?><audio controls preload="none" src="<?= e($it['url']) ?>"></audio><?php elseif($kind==='video'):?><?php if(preg_match('~\\.(mp4|webm)(?:[?#]|$)~i',$it['url'])):?><video controls preload="none" style="width:100%" src="<?= e($it['url']) ?>"></video><?php elseif(preg_match('~^https?://~i',$it['url'])):?><a href="<?= e($it['url']) ?>" target="_blank" rel="noopener noreferrer">Xem video nguồn</a><?php endif;?><?php else:?><img class="media-zoom" src="<?= e($it['url']) ?>" alt="<?= e($it['caption']) ?>" loading="lazy"
             data-caption="<?= e($it['caption']) ?>" data-full="<?= e($it['url']) ?>"><?php endif;?>
        <figcaption class="gal-meta">
          <b><?= e($it['caption'] !== '' ? $it['caption'] : 'Hình minh hoạ') ?></b>
          <a href="/doc.php?book=<?= (int)$pg['book_id'] ?>&p=<?= (int)$pg['page_no'] ?>"><?= e($pg['grade_name'] ?: 'Lớp ?') ?> · <?= e($pg['book_title']) ?> — <?= e($pg['topic_title']) ?></a>
        </figcaption>
      </figure>
    <?php endforeach; ?>
    <?php foreach ($uploaded as $u): ?>
      <figure class="gal-card">
        <img class="media-zoom" src="<?= e($u['url']) ?>" alt="<?= e((string)$u['caption']) ?>" loading="lazy"
             data-caption="<?= e((string)$u['caption']) ?>" data-full="<?= e($u['url']) ?>">
        <figcaption class="gal-meta"><b><?= e($u['caption'] ?: 'Ảnh tải lên') ?></b>Thư viện media</figcaption>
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

