<?php
require file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
$grade = isset($_GET['lop']) ? (int)$_GET['lop'] : 0;
$q = trim($_GET['q'] ?? '');

$sql = "SELECT b.*, CONCAT('Lớp ', g.id) AS grade_name, t.title AS topic_title
        FROM books b LEFT JOIN grades g ON g.id=b.grade_id LEFT JOIN topics t ON t.id=b.topic_id
        WHERE b.status IN ('da_duyet','da_xuat_ban') AND b.source_type='hop_nhat'";
$params = [];
if ($grade) { $sql .= " AND b.grade_id=?"; $params[] = $grade; }
if ($q !== '') { $sql .= " AND b.title LIKE ?"; $params[] = "%$q%"; }
$sql .= " ORDER BY b.grade_id, b.title";
$st = db()->prepare($sql); $st->execute($params); $books = $st->fetchAll();

function pub_year(?string $s): string { return $s ? (int)substr($s, 0, 4) . '' : '2026'; }
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Thư viện sách — <?= e(SITE_NAME) ?></title><link rel="stylesheet" href="/assets/css/style.css">
<style>
/* ====== phong cách Hành trang số ====== */
.ht-body{background:#fff;color:#29303e;overflow-x:hidden}
.ht-wrap{max-width:1200px;margin:0 auto;padding:0 20px}
.ht-gradebar{border-bottom:1px solid #eceef2;background:#fff;position:sticky;top:0;z-index:30}
.ht-gradebar .row{display:flex;align-items:center;gap:6px;max-width:1200px;margin:0 auto;padding:10px 20px;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none}
.ht-gradebar .row::-webkit-scrollbar{display:none}
.ht-gradebar .lbl{font-weight:800;color:#5f6d7d;font-size:1.15rem;flex:none}
.ht-gradebar a{flex:none;min-width:44px;text-align:center;padding:8px 10px;border-radius:12px;
  font-weight:800;font-size:1.25rem;color:#5b6a7d;text-decoration:none}
.ht-gradebar a:hover{color:#0f3dba}
.ht-gradebar a.on{background:#e8edfb;color:#0f3dba;border-radius:14px}
.ht-tabs{display:flex;gap:28px;border-bottom:1px solid #eceef2;margin-top:6px;overflow-x:auto;scrollbar-width:none;white-space:nowrap}
.ht-tabs::-webkit-scrollbar{display:none}
.ht-tabs a{padding:14px 2px;font-weight:700;color:#667085;text-decoration:none;border-bottom:3px solid transparent}
.ht-tabs a.on{color:#0f3dba;border-color:#0f3dba}
.ht-search{display:flex;gap:10px;align-items:center;margin:18px 0}
.ht-search input{flex:1;max-width:420px;padding:11px 16px;border:1.5px solid #dfe3ea;border-radius:10px;font:inherit}
.ht-search button{padding:11px 22px;border:0;border-radius:10px;background:#0f3dba;color:#fff;font-weight:700;cursor:pointer}
.bookshelf{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:26px;margin:26px 0 60px}
.shelf-book{text-decoration:none;color:inherit;display:block}
.shelf-cover{aspect-ratio:3/4;border-radius:10px;overflow:hidden;box-shadow:0 6px 18px rgba(30,40,80,.16);
  display:grid;place-items:center;color:#fff;font-weight:800;font-size:1.05rem;text-align:center;padding:14px;
  transition:transform .18s,box-shadow .18s}
.shelf-book:hover .shelf-cover{transform:translateY(-6px);box-shadow:0 14px 30px rgba(30,40,80,.24)}
.shelf-cover img{width:100%;height:100%;object-fit:cover}
.shelf-book h3{margin:12px 0 3px;font-size:1rem;line-height:1.35}
.shelf-book .yr{color:#56657a;font-size:.85rem}
.cov-1{background:linear-gradient(160deg,#2e9e5b,#1d7a43)}.cov-2{background:linear-gradient(160deg,#f5a623,#d67d0a)}
.cov-3{background:linear-gradient(160deg,#0f3dba,#2857c9)}.cov-4{background:linear-gradient(160deg,#e0447c,#b72e5f)}
.cov-5{background:linear-gradient(160deg,#7c3aed,#5a21b0)}.cov-6{background:linear-gradient(160deg,#0aa2c0,#087f96)}
/* video row */
.vid-row{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:20px;margin:14px 0 46px}
.vid-card{display:block;text-decoration:none;color:inherit}
.vid-thumb{aspect-ratio:16/9;border-radius:12px;overflow:hidden;position:relative;background:linear-gradient(135deg,#dbe4ff,#f3e8ff)}
.vid-thumb img{width:100%;height:100%;object-fit:cover}
.vid-thumb .pl{position:absolute;inset:0;display:grid;place-items:center;color:#fff;font-size:2.4rem;
  background:rgba(20,30,70,.25);text-shadow:0 2px 12px rgba(0,0,0,.4)}
.vid-card h4{margin:10px 0 4px;font-size:.98rem;line-height:1.3}
.vid-card .meta{color:#56657a;font-size:.82rem}
@media (max-width:640px){.ht-gradebar a{font-size:1.05rem;min-width:38px}}
</style>
</head>
<body class="ht-body">
<header class="site-header"><div class="container">
  <a class="logo" href="/"><?php if (function_exists('brand_asset') && ($logo = brand_asset('logo.svg'))): ?><img src="<?= e($logo) ?>" alt="<?= e(SITE_NAME) ?>" style="height:38px;width:auto"><?php else: ?><span class="mark">📖</span> Giáo dục địa phương<?php endif; ?></a>
  <nav class="main">
    <a href="/">Trang chủ</a>
    <a href="/thu-vien.php" class="active">Sách điện tử</a>
    <a href="/bo-suu-tap.php">Bộ sưu tập ảnh</a>
    <a href="/doc.php">Trình đọc</a>
    <a href="/admin/" class="btn-login">Đăng nhập</a>
  </nav>
</div></header>

<div class="ht-gradebar">
  <div class="row">
    <span class="lbl">Lớp</span>
    <a href="/thu-vien.php" class="<?= $grade===0?'on':'' ?>">Tất cả</a>
    <?php for ($i=1; $i<=12; $i++): ?>
      <a href="/thu-vien.php?lop=<?= $i ?>" class="<?= $grade===$i?'on':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <div class="ht-wrap" style="padding:0 20px">
    <nav class="ht-tabs">
      <a href="#sach" class="on">Sách giáo trình địa phương</a>
      <a href="#tham-khao">Sách tham khảo</a>
      <a href="#video">Video bài giảng</a>
    </nav>
  </div>
</div>

<main class="ht-wrap">
  <aside style="margin:22px 0;padding:18px;border:1px solid #c7dfdc;background:linear-gradient(110deg,#e7f3ec,#eef2ff);border-radius:16px"><strong>Bài học số đã biên tập để kiểm thử</strong><p style="margin:8px 0"><a href="/bai-hoc-so.php">Mở các bài mới: Nghề đan lát lớp 1 · Ứng phó với biến đổi khí hậu lớp 12 ↗</a></p></aside>
  <form method="get" class="ht-search" role="search">
    <input type="search" name="q" placeholder="🔎 Tìm sách theo tên…" value="<?= e($q) ?>">
    <?php if ($grade): ?><input type="hidden" name="lop" value="<?= $grade ?>"><?php endif; ?>
    <button type="submit">Tìm</button>
  </form>

  <?php $hasTk = $grade >= 1 && $grade <= 12 && (is_dir((is_dir(__DIR__.'/assets') ? __DIR__.'/assets' : dirname(__DIR__).'/assets').'/tham-khao/hg'.$grade) || is_dir((is_dir(__DIR__.'/assets') ? __DIR__.'/assets' : dirname(__DIR__).'/assets').'/tham-khao/tq'.$grade)); ?>
  <?php if (!$books && $hasTk): // lớp 1-5: chưa có sách hợp nhất, sách gốc là mục chính ?>
  <h2 id="sach" style="margin:8px 0 4px">Sách GDĐP gốc<?= $grade ? ' — Lớp '.$grade : '' ?> (bản scan lật trang)</h2>
  <p style="color:#56657a;margin:4px 0 14px">Lớp <?= $grade ?> hiện mới chỉ có sách gốc Hà Giang (HG) và Tuyên Quang (TQ) — xem dạng lật trang. Sách hợp nhất sẽ được cập nhật sau.</p>
  <div class="bookshelf">
    <?php foreach (['hg' => 'Hà Giang', 'tq' => 'Tuyên Quang'] as $tk => $tkName): ?>
      <a class="shelf-book" href="/sach-tham-khao.php?lop=<?= $grade ?>&seri=<?= $tk ?>">
        <div class="shelf-cover" style="background:linear-gradient(160deg,#37507b,#1c2433)">📘<br><?= e($tkName) ?><br>Lớp <?= $grade ?></div>
        <h3>Sách GDĐP <?= e($tkName) ?> — Lớp <?= $grade ?> (bản scan)</h3>
        <div class="yr">Xem dạng lật trang</div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <h2 id="sach" style="margin:8px 0 4px">Sách giáo trình địa phương<?= $grade ? ' — Lớp '.$grade : '' ?></h2>

  <div class="bookshelf">
    <?php if (!$books) echo '<p style="grid-column:1/-1;color:#98a2b3">Chưa có sách ở mục này.</p>'; $c = 0;
    foreach ($books as $b): $c++; ?>
      <a class="shelf-book" href="/doc.php?book=<?= $b['id'] ?>">
        <div class="shelf-cover cov-<?= ($c % 6) + 1 ?>">
          <?php if ($b['cover_image']): ?><img src="<?= e($b['cover_image']) ?>" alt="Bìa <?= e($b['title']) ?>" loading="lazy">
          <?php else: ?><?= e(mb_substr($b['title'],0,42)) ?><?php endif; ?>
        </div>
        <h3><?= e($b['title']) ?></h3>
        <div class="yr">Năm cập nhật: <?= pub_year($b['updated_at']) ?><?= $b['grade_name'] ? ' · '.e($b['grade_name']) : '' ?></div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!($books || $hasTk) || !$hasTk || $books): ?><p><a href="/tham-khao-html.php">Sách HTML gốc — tham khảo và đối chiếu</a></p><h2 id="tham-khao" style="margin:34px 0 4px">Sách tham khảo — bản scan nguyên bản</h2>
  <p style="color:#56657a;margin:4px 0 14px">Bản scan sách Giáo dục địa phương cũ của Hà Giang (HG) và Tuyên Quang (TQ), xem dạng lật trang.</p>
  <div class="bookshelf" style="margin-top:10px">
    <?php if ($grade >= 1 && $grade <= 12):
      foreach (['hg' => 'Hà Giang', 'tq' => 'Tuyên Quang'] as $tk => $tkName):
        $g0 = $grade ?: 1;
        if (!is_dir((is_dir(__DIR__.'/assets') ? __DIR__.'/assets' : dirname(__DIR__).'/assets').'/tham-khao/'.$tk.$g0)) continue; ?>
        <a class="shelf-book" href="/sach-tham-khao.php?lop=<?= $g0 ?>&seri=<?= $tk ?>">
          <div class="shelf-cover" style="background:linear-gradient(160deg,#37507b,#1c2433)">📘<br><?= e($tkName) ?><br>Lớp <?= $g0 ?></div>
          <h3>Sách GDĐP <?= e($tkName) ?> — Lớp <?= $g0 ?> (bản scan)</h3>
          <div class="yr">Xem dạng lật trang</div>
        </a>
      <?php endforeach;
      if ($grade === 0): ?>
        <a class="shelf-book" href="/thu-vien.php?lop=1#tham-khao">
          <div class="shelf-cover" style="background:linear-gradient(160deg,#0aa2c0,#087f96)">▶ Xem các lớp khác</div>
          <h3>Sách tham khảo lớp 1 → 12</h3>
          <div class="yr">Chọn lớp ở thanh trên</div>
        </a>
      <?php endif;
    else: ?>
      <p style="grid-column:1/-1;color:#98a2b3">Chưa có bản scan sách tham khảo cho lớp này.</p>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <h2 id="video" style="margin:8px 0 0">Video bài giảng & giới thiệu</h2>
  <div class="vid-row">
    <a class="vid-card" href="https://www.youtube.com/watch?v=JT1XWK25L-o" target="_blank" rel="noopener">
      <div class="vid-thumb"><span class="pl">▶</span><img src="/stock/na-hang-thac.jpg" alt="" loading="lazy"></div>
      <h4>Video: Địa điểm du lịch nổi tiếng Tuyên Quang</h4>
      <div class="meta">Tham quan · Giáo dục địa phương tỉnh nhà</div>
    </a>
    <a class="vid-card" href="https://www.youtube.com/results?search_query=l%E1%BB%85+h%E1%BB%99i+th%C3%A0nh+tuy%C3%AAn" target="_blank" rel="noopener">
      <div class="vid-thumb"><span class="pl">▶</span><img src="/stock/tan-trao-di-san.jpg" alt="" loading="lazy"></div>
      <h4>Lễ hội Thành Tuyên — truyền thống tỉnh nhà</h4>
      <div class="meta">Văn hóa · Lễ hội truyền thống</div>
    </a>
    <a class="vid-card" href="https://www.youtube.com/results?search_query=t%C3%A2n+tr%C3%A0o" target="_blank" rel="noopener">
      <div class="vid-thumb"><span class="pl">▶</span><img src="/stock/da-tan-trao.jpg" alt="" loading="lazy"></div>
      <h4>Khu di tích Tân Trào — lịch sử cách mạng</h4>
      <div class="meta">Lịch sử · Di tích quốc gia đặc biệt</div>
    </a>
    <a class="vid-card" href="https://www.youtube.com/results?search_query=cao+nguy%C3%AAn+%C4%91%C3%A1+%C4%91%E1%BB%93ng+v%C4%83n" target="_blank" rel="noopener">
      <div class="vid-thumb"><span class="pl">▶</span><img src="/stock/ha-giang-dong-van.jpg" alt="" loading="lazy"></div>
      <h4>Cao nguyên đá Đồng Văn — Hà Giang</h4>
      <div class="meta">Địa lý · Công viên địa chất toàn cầu</div>
    </a>
  </div>
</main>

<footer class="site-footer"><div class="container">
  <div class="bottom">© <?= date('Y') ?> Giaoducdiaphuong.com · Mọi học liệu đều ghi nguồn đối chiếu</div>
</div></footer>
</body></html>

