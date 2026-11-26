<?php
require file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';

$grade = isset($_GET['lop']) ? (int)$_GET['lop'] : 0;
$bookId = isset($_GET['book']) ? (int)$_GET['book'] : 0;

// Gom toàn bộ ảnh nằm trong nội dung các bài (khối image + gallery) và ảnh tải lên ở thư viện media
$sql = "SELECT p.id, p.book_id, p.page_no, p.content, b.title AS book_title, b.grade_id, g.name AS grade_name
        FROM pages p
        JOIN books b ON b.id = p.book_id
        LEFT JOIN grades g ON g.id = b.grade_id
        WHERE b.status IN ('da_duyet','da_xuat_ban')";
$params = [];
if ($grade) { $sql .= " AND b.grade_id = ?"; $params[] = $grade; }
if ($bookId) { $sql .= " AND p.book_id = ?"; $params[] = $bookId; }
$sql .= " ORDER BY b.grade_id, b.title, p.page_no";
$st = db()->prepare($sql); $st->execute($params); $rows = $st->fetchAll();

$items = [];
foreach ($rows as $r) {
    $blocks = json_decode((string)$r['content'], true);
    if (!is_array($blocks)) continue;
    foreach ($blocks as $b) {
        $type = $b['type'] ?? '';
        if ($type === 'image' && trim((string)($b['url'] ?? '')) !== '') {
            $items[] = ['url' => $b['url'], 'caption' => $b['caption'] ?? '', 'page' => $r];
        } elseif ($type === 'gallery') {
            foreach ((array)($b['items'] ?? []) as $it) {
                if (trim((string)($it['url'] ?? '')) === '') continue;
                $items[] = ['url' => $it['url'], 'caption' => $it['caption'] ?? ($b['caption'] ?? ''), 'page' => $r];
            }
        }
    }
}

$uploaded = [];
try {
    $uploaded = db()->query("SELECT url, caption FROM media WHERE type='image' ORDER BY id DESC LIMIT 200")->fetchAll();
} catch (PDOException $ex) {}

$books = db()->query("SELECT id, title FROM books WHERE status IN ('da_duyet','da_xuat_ban') ORDER BY grade_id, title")->fetchAll();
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
</head>
<body class="ht-body">
<header class="site-header"><div class="wrap nav">
  <a class="brand" href="/"><?php if (function_exists('brand_asset') && ($logo = brand_asset('logo.svg'))): ?><img src="<?= e($logo) ?>" alt="" style="height:38px;vertical-align:middle"><?php else: ?>Giaoducdiaphuong<span>.com</span><?php endif; ?></a>
  <a class="btn small" href="/thu-vien.php" style="text-decoration:none">📚 Thư viện sách</a>
</div></header>

<section class="gal-hero"><div class="wrap">
  <h1>Bộ sưu tập hình ảnh</h1>
  <p>Toàn bộ ảnh minh hoạ, bản đồ và ảnh tư liệu đang dùng trong các bài học — bấm vào ảnh để xem lớn, bấm tên bài để mở đúng trang sách.</p>
</div></section>

<main class="wrap">
  <div class="gal-bar">
    <a href="?" class="<?= !$grade && !$bookId ? 'on' : '' ?>">Tất cả</a>
    <?php foreach ($grades as $g): ?>
      <a href="?lop=<?= (int)$g['id'] ?>" class="<?= $grade === (int)$g['id'] && !$bookId ? 'on' : '' ?>"><?= e($g['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if ($bookId): ?>
    <p style="margin:10px 0 0;color:var(--muted);font-size:.9rem">Đang lọc theo một sách — <a href="?lop=<?= $grade ?>" style="color:var(--blue)">bỏ lọc sách</a></p>
  <?php endif; ?>

  <?php if (!$items && !$uploaded): ?>
    <div class="gal-empty">Chưa có ảnh nào trong phạm vi này.</div>
  <?php endif; ?>

  <div class="gal-grid">
    <?php foreach ($items as $it): $pg = $it['page']; ?>
      <figure class="gal-card">
        <img class="media-zoom" src="<?= e($it['url']) ?>" alt="<?= e($it['caption']) ?>" loading="lazy"
             data-caption="<?= e($it['caption']) ?>" data-full="<?= e($it['url']) ?>">
        <figcaption class="gal-meta">
          <b><?= e($it['caption'] !== '' ? $it['caption'] : 'Hình minh hoạ') ?></b>
          <a href="/doc.php?book=<?= (int)$pg['book_id'] ?>&p=<?= (int)$pg['page_no'] ?>"><?= e($pg['grade_name'] ?: 'Lớp ?') ?> · <?= e($pg['book_title']) ?> — bài <?= (int)$pg['page_no'] ?></a>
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
