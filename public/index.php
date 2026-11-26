<?php
// Tìm config.php: cùng cấp (cPanel) hoặc lùi 1 cấp (local: public/ là docroot)
$__c = file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
require $__c;
$sections = home_sections();
$types = array_column($sections, 'type');
$bookTarget = in_array('books', $types, true) ? '#sach' : '/thu-vien.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Giáo dục địa phương — Thư viện học liệu số Tuyên Quang</title>
<meta name="description" content="Thư viện học liệu số Giáo dục địa phương: sách theo lớp 1–12, bản đồ di sản, ngân hàng câu hỏi — đọc mọi lúc trên mọi thiết bị.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ============ TOKENS — biên tập hiện đại, nền sáng ============ */
:root{
  --paper:#f7f5f0;      /* nền giấy ấm */
  --paper-2:#efede5;
  --ink:#17251f;        /* chữ chính, xanh rêu đậm */
  --ink-soft:#4c5c54;
  --green:#0e5a4a;      /* xanh hệ danh mục */
  --green-deep:#0a3f34;
  --terra:#d96c3d;      /* cam đất — điểm nhấn */
  --gold:#c9a227;
  --card:#ffffff;
  --line:#e3dfd4;
  --radius:18px;
  --radius-sm:12px;
  --shadow-1:0 2px 8px rgba(23,37,31,.06);
  --shadow-2:0 16px 40px rgba(23,37,31,.12);
  --sp-1:8px; --sp-2:16px; --sp-3:24px; --sp-4:32px; --sp-5:48px; --sp-6:88px;
  --dur:.25s;
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{
  font-family:'Be Vietnam Pro',system-ui,-apple-system,sans-serif;
  color:var(--ink);background:var(--paper);
  min-height:100vh;overflow-x:hidden;line-height:1.6;
  -webkit-font-smoothing:antialiased;
}
@media (prefers-reduced-motion:reduce){*{transition-duration:.01ms!important;animation-duration:.01ms!important}}
.wrap{max-width:1160px;margin:0 auto;padding:0 var(--sp-3)}
section{padding:calc(var(--sp-5) + 16px) 0}
section + section{padding-top:0}
h1,h2{font-weight:800;letter-spacing:-.025em;line-height:1.12;color:var(--ink)}
h1{font-size:clamp(2.1rem,5.5vw,3.5rem)}
h2{font-size:clamp(1.5rem,4vw,2.3rem);margin-bottom:var(--sp-2)}
h3{font-size:1.06rem;font-weight:700}
.lead{color:var(--ink-soft);font-size:clamp(1rem,2.2vw,1.13rem);max-width:58ch}
.kicker{display:inline-flex;align-items:center;gap:8px;font-size:.78rem;font-weight:700;
  letter-spacing:.12em;text-transform:uppercase;color:#b8500f;margin-bottom:var(--sp-3)}
.kicker::before{content:"";width:28px;height:2px;background:var(--terra);border-radius:2px}
/* ============ NÚT ============ */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;
  padding:13px 26px;border-radius:999px;font-weight:600;font-size:.98rem;
  border:1.5px solid transparent;cursor:pointer;text-decoration:none;min-height:46px;
  transition:transform var(--dur),box-shadow var(--dur),background var(--dur),border-color var(--dur);white-space:nowrap}
.btn-dark{background:var(--green);color:#fff;box-shadow:0 10px 24px rgba(14,90,74,.28)}
.btn-dark:hover{transform:translateY(-2px);background:var(--green-deep)}
.btn-terra{background:#a8470f;color:#fff;box-shadow:0 10px 24px rgba(217,108,61,.3)}
.btn-terra:hover{transform:translateY(-2px);filter:brightness(1.05)}
.btn-ghost{background:transparent;color:var(--green);border-color:var(--green)}
.btn-ghost:hover{background:var(--green);color:#fff}
/* ============ HEADER ============ */
header{position:sticky;top:0;z-index:50;background:rgba(247,245,240,.86);
  -webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);
  border-bottom:1px solid var(--line)}
.nav{max-width:1160px;margin:0 auto;padding:12px var(--sp-3);
  display:flex;align-items:center;gap:var(--sp-3)}
.brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:1.02rem;
  color:var(--ink);text-decoration:none;letter-spacing:-.01em}
.brand-mark{display:grid;place-items:center;width:38px;height:38px;border-radius:11px;
  background:linear-gradient(135deg,var(--green),#157f68);color:#fff;font-size:1.05rem;
  box-shadow:var(--shadow-1)}
.nav-links{display:none;list-style:none;gap:var(--sp-3);margin-left:auto}
.nav-links a{color:var(--ink-soft);text-decoration:none;font-weight:500;font-size:.94rem;
  transition:color var(--dur)}
.nav-links a:hover{color:var(--green)}
.nav-cta{display:none;margin-left:var(--sp-2);padding:10px 22px;min-height:42px}
.menu-btn{display:grid;place-items:center;width:44px;height:44px;border-radius:999px;
  margin-left:auto;background:var(--card);border:1px solid var(--line);color:var(--ink);
  font-size:1.15rem;cursor:pointer;box-shadow:var(--shadow-1)}
.mobile-nav{display:none;flex-direction:column;gap:2px;padding:var(--sp-2) var(--sp-3) var(--sp-3);
  border-bottom:1px solid var(--line);background:var(--paper)}
.mobile-nav a{color:var(--ink);text-decoration:none;font-weight:600;padding:12px 14px;
  border-radius:var(--radius-sm);transition:background var(--dur)}
.mobile-nav a:hover,.mobile-nav a:focus-visible{background:var(--paper-2)}
.mobile-nav.open{display:flex}
/* ============ HERO ============ */
.hero{display:grid;gap:var(--sp-5);align-items:center;padding-top:var(--sp-5)}
.hero h1 em{font-style:normal;color:var(--green)}
.hero .lead{margin:var(--sp-3) 0 var(--sp-4)}
.hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:var(--sp-4)}
.search{display:flex;gap:8px;align-items:center;background:var(--card);border:1px solid var(--line);
  border-radius:999px;padding:6px 6px 6px 20px;box-shadow:var(--shadow-1);max-width:560px}
.search input{flex:1;min-width:0;border:0;outline:0;background:transparent;font:inherit;
  color:var(--ink);min-height:40px}
.search input::placeholder{color:#9aa69f}
.search .btn{padding:10px 22px;min-height:40px}
/* collage ảnh hero */
.hero-media{position:relative;display:grid;grid-template-columns:1.4fr 1fr;grid-template-rows:200px 200px;gap:12px}
.hero-media img{width:100%;height:100%;object-fit:cover;border-radius:var(--radius);
  box-shadow:var(--shadow-2)}
.hero-media img:first-child{grid-row:1/3}
.badge-float{position:absolute;left:-14px;bottom:22px;background:var(--card);border:1px solid var(--line);
  border-radius:14px;padding:12px 18px;box-shadow:var(--shadow-2);display:flex;gap:12px;align-items:center}
.badge-float b{display:block;font-size:1.35rem;color:var(--green);line-height:1.1}
.badge-float span{font-size:.78rem;color:var(--ink-soft)}
/* ============ DÃI PHIM DI TÍCH ============ */
.film{background:var(--paper-2);border-block:1px solid var(--line);padding:var(--sp-4) 0;overflow:hidden}
.film-track{display:flex;gap:16px;width:max-content;animation:slide 46s linear infinite}
.film:hover .film-track{animation-play-state:paused}
@keyframes slide{from{transform:translateX(0)}to{transform:translateX(-50%)}}
.frame{flex:none;width:270px;background:var(--card);border-radius:var(--radius-sm);overflow:hidden;
  box-shadow:var(--shadow-1);border:1px solid var(--line)}
.frame img{width:100%;height:170px;object-fit:cover;display:block}
.frame figcaption{padding:10px 14px;font-size:.84rem;font-weight:600;color:var(--ink-soft)}
/* ============ SỐ LIỆU ============ */
.stats-band{background:var(--green-deep);border-radius:calc(var(--radius) + 6px);
  padding:var(--sp-5) var(--sp-3);color:#fff;box-shadow:var(--shadow-2)}
.stats{display:grid;grid-template-columns:repeat(2,1fr);gap:var(--sp-4);max-width:980px;margin:0 auto;text-align:center}
.stat b{display:block;font-size:clamp(1.7rem,4vw,2.5rem);font-weight:800;color:#f2c94c;line-height:1.1}
.stat span{font-size:.9rem;color:rgba(255,255,255,.75)}
/* ============ KHỐI LỚP ============ */
.grades{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.grade{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;
  padding:18px 8px;border-radius:var(--radius-sm);background:var(--card);border:1px solid var(--line);
  text-decoration:none;color:var(--ink);font-weight:700;font-size:.94rem;
  box-shadow:var(--shadow-1);transition:transform var(--dur),border-color var(--dur),background var(--dur)}
.grade small{font-weight:500;color:var(--ink-soft);font-size:.72rem}
.grade:hover{transform:translateY(-3px);border-color:var(--green);background:#f0f7f4}
.grade[aria-pressed="true"]{background:var(--green);color:#fff;border-color:var(--green)}
.grade[aria-pressed="true"] small{color:rgba(255,255,255,.75)}
/* ============ SÁCH ============ */
.books{display:grid;grid-template-columns:1fr;gap:var(--sp-3)}
.book{display:flex;gap:var(--sp-3);align-items:stretch;background:var(--card);
  border:1px solid var(--line);border-radius:var(--radius);padding:var(--sp-3);
  box-shadow:var(--shadow-1);transition:transform var(--dur),box-shadow var(--dur)}
.book:hover{transform:translateY(-4px);box-shadow:var(--shadow-2)}
.cover{flex:none;width:104px;aspect-ratio:3/4;border-radius:10px;display:grid;place-items:center;
  text-align:center;color:#fff;font-weight:800;font-size:.85rem;padding:10px;line-height:1.3;
  box-shadow:var(--shadow-1)}
.cover-1{background:linear-gradient(150deg,#0e5a4a,#157f68)}
.cover-2{background:linear-gradient(150deg,#b34a22,#d96c3d)}
.cover-3{background:linear-gradient(150deg,#8a6d0d,#c9a227)}
.book h3{margin-bottom:4px}
.book p{font-size:.88rem;color:var(--ink-soft);margin-bottom:8px}
.tag{display:inline-block;font-size:.74rem;font-weight:600;color:var(--green);
  background:#e7f2ee;border-radius:999px;padding:4px 12px}
/* ============ VIDEO ============ */
.video-frame{max-width:880px;margin:0 auto;border-radius:var(--radius);overflow:hidden;
  box-shadow:var(--shadow-2);border:1px solid var(--line);background:var(--card)}
.video-frame .inner{position:relative;padding-top:56.25%}
.video-frame iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
/* ============ TIỆN ÍCH ============ */
.features{display:grid;grid-template-columns:1fr;gap:var(--sp-3)}
.feature{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);
  padding:var(--sp-4) var(--sp-3);box-shadow:var(--shadow-1);
  transition:transform var(--dur),border-color var(--dur)}
.feature:hover{transform:translateY(-3px);border-color:var(--terra)}
.feature .ico{display:grid;place-items:center;width:52px;height:52px;border-radius:14px;
  background:#e7f2ee;font-size:1.5rem;margin-bottom:var(--sp-2)}
.feature h3{margin-bottom:6px}
.feature p{font-size:.92rem;color:var(--ink-soft)}
/* ============ TRÍCH DẪN ============ */
.split{display:grid;gap:var(--sp-4);align-items:center}
.split>img{width:100%;border-radius:var(--radius);box-shadow:var(--shadow-2);aspect-ratio:4/3;object-fit:cover}
.quote{background:var(--card);border:1px solid var(--line);border-left:5px solid var(--terra);
  border-radius:var(--radius);padding:var(--sp-4);font-size:1.05rem;font-style:italic;
  color:var(--ink);box-shadow:var(--shadow-1)}
.quote footer{margin-top:var(--sp-2);font-size:.86rem;font-style:normal;font-weight:600;color:var(--ink-soft)}
/* ============ CTA + FOOTER ============ */
.cta{background:linear-gradient(140deg,var(--green-deep),var(--green));border-radius:calc(var(--radius) + 6px);
  text-align:center;padding:var(--sp-6) var(--sp-3);color:#fff;box-shadow:var(--shadow-2)}
.cta h2{color:#fff;max-width:24ch;margin:0 auto var(--sp-2)}
.cta .lead{color:rgba(255,255,255,.8);margin:0 auto var(--sp-4)}
.cta .btn-dark{background:#fff;color:var(--green-deep);box-shadow:none}
.cta .btn-ghost{border-color:rgba(255,255,255,.5);color:#fff}
.cta .btn-ghost:hover{background:rgba(255,255,255,.14)}
.cta-actions{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
footer.site{background:var(--green-deep);color:rgba(255,255,255,.72);
  padding:var(--sp-5) 0 var(--sp-4);margin-top:var(--sp-6);font-size:.88rem;text-align:center}
footer.site a{color:#fff;text-decoration:none;font-weight:600}
footer.site a:hover{text-decoration:underline}
footer.site .foot-links{display:flex;gap:var(--sp-3);justify-content:center;margin-top:var(--sp-2)}
/* ============ TABLET ≥ 640 ============ */
@media (min-width:640px){
  .wrap{padding:0 var(--sp-4)}
  .nav{padding:14px var(--sp-4)}
  .grades{grid-template-columns:repeat(6,1fr)}
  .books{grid-template-columns:1fr}
  .features{grid-template-columns:repeat(2,1fr)}
  .stats{grid-template-columns:repeat(4,1fr)}
  .mobile-nav{padding:0 var(--sp-4) var(--sp-3)}
}
/* ============ DESKTOP ≥ 1024 ============ */
@media (min-width:1024px){
  .nav-links,.nav-cta{display:flex}
  .nav-links{margin-left:auto}
  .menu-btn,.mobile-nav{display:none}
  .hero{grid-template-columns:1.05fr 1fr;padding-top:var(--sp-6)}
  .books{grid-template-columns:repeat(3,1fr);align-items:stretch}
  .book{flex-direction:column}
  .features{grid-template-columns:repeat(4,1fr)}
  .split{grid-template-columns:1fr 1.1fr}
  .stats-band{padding:var(--sp-5) var(--sp-5)}
}
@media (max-width:639px){
  .hero-media{grid-template-rows:160px 160px}
  .frame{width:220px}
  .frame img{height:140px}
  .grades{grid-template-columns:repeat(3,1fr)}
  .badge-float{left:10px}
}

/* Layout corrections: bounded logo, balanced cards and clear section spacing. */
.brand{flex-shrink:0;max-width:280px}
.brand-logo{display:block;width:260px;max-width:100%;height:auto;max-height:52px;object-fit:contain}
.nav-links{gap:16px;align-items:center}
.nav-links a{white-space:nowrap}
.nav-cta{margin-left:0;padding:10px 16px}
main>section{padding-top:48px;padding-bottom:48px}
main>.film+section{padding-top:48px}
.hero-media{grid-template-columns:1.4fr 1fr;grid-template-rows:200px 200px}
.hero-media img:nth-child(2){grid-row:1/3}
.features{grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr))}
section[id]{scroll-margin-top:90px}
a:focus-visible,button:focus-visible,input:focus-visible{outline:3px solid #b8500f;outline-offset:4px}
@media(min-width:1024px) and (max-width:1199px){
.nav-links,.nav-cta{display:none}.menu-btn{display:grid}.mobile-nav.open{display:flex}
}
@media(max-width:639px){
.brand{max-width:calc(100% - 60px)}.brand-logo{width:240px;max-height:44px}
.hero-media{grid-template-rows:150px 150px}
.hero-actions .btn{white-space:normal;text-align:center}
main>section{padding-top:32px;padding-bottom:32px}
}
</style>
</head>
<body>

<header>
  <nav class="nav" aria-label="Điều hướng chính">
    <a class="brand" href="/"><?php if (function_exists('brand_asset') && ($logo = brand_asset('logo.svg'))): ?><img src="<?= e($logo) ?>" alt="<?= e(SITE_NAME) ?>" class="brand-logo"><?php else: ?><span class="brand-mark" aria-hidden="true">📚</span> Giáo Dục Địa Phương<?php endif; ?></a>
    <ul class="nav-links">
      <li><a href="#khoi-lop">Khối lớp</a></li>
      <li><a href="<?= e($bookTarget) ?>">Sách nổi bật</a></li>
      <li><a href="/thu-vien.php">Thư viện</a></li>
      <li><a href="/bo-suu-tap.php">Bộ sưu tập ảnh</a></li>
      <li><a href="#tien-ich">Tiện ích</a></li>
      <?php if (in_array('quote', $types, true)): ?><li><a href="#gioi-thieu">Giới thiệu</a></li><?php endif; ?>
      <li><a href="/admin/">Đăng nhập</a></li>
    </ul>
    <a class="btn btn-dark nav-cta" href="/thu-vien.php">Vào thư viện</a>
    <button class="menu-btn" id="menuBtn" aria-expanded="false" aria-controls="mobileNav" aria-label="Mở menu">☰</button>
  </nav>
  <nav class="mobile-nav" id="mobileNav" aria-label="Menu di động">
    <a href="#khoi-lop">Khối lớp</a>
    <a href="<?= e($bookTarget) ?>">Sách nổi bật</a>
    <a href="/bo-suu-tap.php">Bộ sưu tập ảnh</a>
    <a href="#tien-ich">Tiện ích</a>
    <a href="/thu-vien.php">Vào thư viện</a>
    <a href="/admin/">Đăng nhập</a>
  </nav>
</header>

<main>
<?php foreach ($sections as $s): $t = $s['type']; $body = (string)($s['body'] ?? ''); ?>
<?php if ($t === 'html'): ?>
  <?= $body /* HTML tự do, soạn trong quản trị */ ?>
<?php elseif ($t === 'banner'): ?>
  <!-- BANNER NHANH CHỌN LỚP -->
  <section class="wrap" id="banner" style="padding-top:var(--sp-4)">
    <div class="cta" style="display:grid;grid-template-columns:1fr;gap:var(--sp-3);text-align:left;padding:var(--sp-4)">
      <p class="kicker" style="color:#ffd76e;margin:0"><?= e($s['title'] ?? '') ?></p>
      <h2 style="margin:0"><?= str_replace(['&lt;em&gt;','&lt;/em&gt;'],['<em style="color:#f2c94c;font-style:normal">','</em>'], e($s['subtitle'] ?? '')) ?></h2>
      <p class="lead" style="margin:0"><?= e($s['body'] ?? '') ?></p>
      <?php if ($s['link_url']): ?><div><a class="btn btn-terra" href="<?= e($s['link_url']) ?>" id="bannerCta"><?= e($s['link_text'] ?: 'Xem thêm') ?></a></div><?php endif; ?>
    </div>
  </section>
<?php elseif ($t === 'film'): ?>
  <div class="film" id="phim-<?= (int)$s['id'] ?>" aria-label="Di tích thắng cảnh Tuyên Quang — Hà Giang">
    <div class="film-track">
      <?php $frames = json_decode($body, true) ?: []; $loop = array_merge($frames, $frames); foreach ($loop as $i => $f): ?>
      <figure class="frame" <?= $i >= count($frames) ? 'aria-hidden="true"' : '' ?>><img src="<?= e($f[0]) ?>" alt="<?= e($f[2] ?? '') ?>" loading="lazy"><figcaption><?= e($f[1] ?? '') ?></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
<?php elseif ($t === 'hero'): ?>
  <!-- HERO: chữ trái, ảnh phải, tìm kiếm nổi bật -->
  <section class="hero wrap" id="top">
    <div>
      <span class="kicker"><?= e($s['title'] ?? '') ?></span>
      <h1><?= str_replace(['&lt;em&gt;','&lt;/em&gt;'],['<em>','</em>'], e($s['subtitle'] ?? '')) ?></h1>
      <?php $h = array_pad(explode('|', $body), 5, ''); ?>
      <p class="lead"><?= e($h[0]) ?></p>
      <div class="hero-actions">
        <?php if ($h[1] !== ''): ?><a class="btn btn-dark" href="<?= e($h[1] === '#sach' ? $bookTarget : $h[1]) ?>"><?= e($h[2]) ?></a><?php endif; ?>
        <?php if ($h[3] !== ''): ?><a class="btn btn-ghost" href="<?= e($h[3]) ?>"><?= e($h[4]) ?></a><?php endif; ?>
      </div>
      <form class="search" role="search" action="/thu-vien.php" method="get">
        <input type="search" name="q" placeholder="Tìm sách theo tên…" aria-label="Tìm kiếm học liệu">
        <button class="btn btn-dark" type="submit" style="padding:10px 24px">Tìm</button>
      </form>
    </div>
    <div class="hero-media">
      <img src="/stock/tuyen-quang-1.jpg" alt="Thành phố Tuyên Quang bên sông Lô" width="640" height="640" fetchpriority="high">
      <img src="/stock/lung-cu-co-flag.jpg" alt="Cột cờ Lũng Cú, Hà Giang" width="320" height="320" loading="lazy">
      <div class="badge-float"><b>12</b><span>khối lớp<br>1 → 12</span></div>
    </div>
  </section>
<?php elseif ($t === 'stats'): ?>
  <section class="wrap" id="thong-ke" aria-label="Thông tin giới thiệu thư viện">
    <div class="stats-band">
      <div class="stats">
        <?php foreach (array_filter(array_map('trim', explode("\n", $body))) as $line): $p = array_pad(array_map('trim', explode('|', $line)), 2, ''); ?>
        <div class="stat"><b><?= e($p[0]) ?></b><span><?= e($p[1]) ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php elseif ($t === 'grades'): ?>
  <section class="wrap" id="khoi-lop">
    <h2 style="text-align:center"><?= e($s['title'] ?? '') ?></h2>
    <p class="lead" style="text-align:center;margin:0 auto var(--sp-4)"><?= e($s['subtitle'] ?? '') ?></p>
    <div class="grades" role="group" aria-label="Danh sách khối lớp">
      <?php for ($i = 1; $i <= 12; $i++): ?>
        <a class="grade" href="/thu-vien.php?lop=<?= $i ?>"><span>Lớp <?= $i ?></span><small><?= $i <= 5 ? 'Tiểu học' : ($i <= 9 ? 'THCS' : 'THPT') ?></small></a>
      <?php endfor; ?>
    </div>
  </section>
<?php elseif ($t === 'books'): ?>
  <section class="wrap" id="sach">
    <span class="kicker">Học liệu đã xuất bản</span>
    <h2><?= e($s['title'] ?? '') ?></h2>
    <div class="books">
      <?php
      $books = db()->query("SELECT b.*, g.name AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id WHERE b.status='da_xuat_ban' ORDER BY b.updated_at DESC LIMIT 3")->fetchAll();
      if (!$books) echo '<p class="lead">Chưa có sách đã xuất bản. Hãy đăng nhập quản trị để nhập học liệu.</p>';
      $c = 1;
      foreach ($books as $b): ?>
        <a class="book" href="/doc.php?book=<?= (int)$b['id'] ?>" style="text-decoration:none;color:inherit">
          <div class="cover cover-<?= $c ?>" aria-hidden="true"><?= e(mb_substr($b['title'],0,24)) ?></div>
          <div>
            <h3><?= e($b['title']) ?><?= ($b['grade_name'] && mb_strpos($b['title'], $b['grade_name']) === false) ? ' — ' . e($b['grade_name']) : '' ?></h3>
            <p><?= e(mb_substr($b['description'] ?? '', 0, 120)) ?></p>
            <span class="tag"><?= $b['source_type']==='nguon' ? '📄 Tài liệu nguồn' : '🔀 Nội dung hợp nhất' ?></span>
          </div>
        </a>
      <?php $c++; endforeach; ?>
    </div>
    <?php if ($s['link_url']): ?><p style="text-align:center;margin-top:var(--sp-4)"><a class="btn btn-ghost" href="<?= e($s['link_url']) ?>"><?= e($s['link_text'] ?: 'Xem thêm') ?></a></p><?php endif; ?>
  </section>
<?php elseif ($t === 'video'): ?>
  <section class="wrap" id="video">
    <h2 style="text-align:center"><?= e($s['title'] ?? '') ?></h2>
    <p class="lead" style="text-align:center;margin:0 auto var(--sp-4)"><?= e($s['subtitle'] ?? '') ?></p>
    <?php $vu = preg_replace('#youtu\.be/|watch\?v=#', 'embed/', $s['video_url'] ?? ''); if ($vu): ?>
    <div class="video-frame">
      <div class="inner">
        <iframe src="<?= e($vu) ?>" title="Video: <?= e($s['title'] ?? 'Video') ?>" loading="lazy" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
      </div>
    </div>
    <?php endif; ?>
  </section>
<?php elseif ($t === 'features'): ?>
  <section class="wrap" id="tien-ich">
    <span class="kicker">Vì sao chọn thư viện</span>
    <h2>Các tiện ích học tập</h2>
    <div class="features">
      <?php foreach (array_filter(array_map('trim', explode("\n", $body))) as $line): $p = array_pad(array_map('trim', explode('|', $line)), 3, ''); ?>
      <div class="feature">
        <div class="ico" aria-hidden="true"><?= e($p[0]) ?></div>
        <h3><?= e($p[1]) ?></h3>
        <p><?= e($p[2]) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php elseif ($t === 'quote'): ?>
  <section class="wrap split" id="gioi-thieu">
    <?php if ($s['image']): ?><img src="<?= e($s['image']) ?>" alt="<?= e($s['title'] ?? '') ?>" width="1200" height="800" loading="lazy"><?php endif; ?>
    <div>
      <span class="kicker">Cảm nhận người dùng</span>
      <h2><?= e($s['title'] ?? '') ?></h2>
      <blockquote class="quote">
        <?= e($body) ?>
        <footer><?= e($s['subtitle'] ?? '') ?></footer>
      </blockquote>
    </div>
  </section>
<?php elseif ($t === 'cta'): ?>
  <section class="wrap" id="truy-cap">
    <div class="cta">
      <h2><?= e($s['title'] ?? '') ?></h2>
      <p class="lead"><?= e($s['subtitle'] ?? '') ?></p>
      <div class="cta-actions">
        <?php if ($s['link_url']): ?><a class="btn btn-dark" href="<?= e($s['link_url']) ?>"><?= e($s['link_text'] ?: 'Xem thêm') ?></a><?php endif; ?>
        <a class="btn btn-ghost" href="#tien-ich">Xem tiện ích</a>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php endforeach; ?>
</main>

<footer class="site">
  <div class="wrap">
    <p>© <?= date('Y') ?> Thư viện học liệu số — Giáo dục địa phương tỉnh Tuyên Quang. Ảnh: White77, Quangpraha / Pixabay; Wikimedia Commons (CC).</p>
    <div class="foot-links">
      <a href="/thu-vien.php">Thư viện</a> · <a href="/admin/">Quản trị</a> · <a href="#top">↑ Về đầu trang</a>
    </div>
  </div>
</footer>

<script>
const btn=document.getElementById('menuBtn'),nav=document.getElementById('mobileNav');
btn.addEventListener('click',()=>{
  const open=nav.classList.toggle('open');
  btn.setAttribute('aria-expanded',open);
  btn.setAttribute('aria-label',open?'Đóng menu':'Mở menu');
});
nav.addEventListener('click',e=>{
  if(e.target.tagName==='A'){nav.classList.remove('open');btn.setAttribute('aria-expanded','false');}
});
// Banner: đổi lớp khi bấm chấm (giữ tương thích quản trị)
const dots=document.querySelectorAll('.ht-dots .dot'),cta=document.getElementById('bannerCta');
const bookNames={4:['TOÁN 4','Tiếng Việt 4','Lịch sử 4','Địa lý 4','Tự nhiên 4'],8:['TOÁN 8','Ngữ văn 8','Lịch sử 8','Địa lý 8','Khoa học 8'],11:['TOÁN 11','Ngữ văn 11','Lịch sử 11','Địa lý 11','Hóa học 11']};
dots.forEach(d=>d.addEventListener('click',()=>{
  dots.forEach(x=>x.classList.remove('on'));d.classList.add('on');
  const lop=d.dataset.lop;
  cta.textContent='Xem sách Lớp '+lop;
  cta.href='/thu-vien.php?lop='+lop;
}));
document.querySelectorAll('.grade').forEach(g=>g.addEventListener('click',()=>{
  document.querySelectorAll('.grade').forEach(x=>x.setAttribute('aria-pressed','false'));
  g.setAttribute('aria-pressed','true');
}));
</script>
</body>
</html>
