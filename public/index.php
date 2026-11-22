<?php
// Tìm config.php: cùng cấp (cPanel) hoặc lùi 1 cấp (local: public/ là docroot)
$__c = file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
require $__c;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Giáo Dục Địa Phương — Thư viện học liệu số Tuyên Quang</title>
<meta name="description" content="Thư viện học liệu số Giáo dục địa phương: sách theo lớp 1–12, bản đồ di sản, ngân hàng câu hỏi — đọc mọi lúc trên mọi thiết bị.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;800&display=swap" rel="stylesheet">
<style>
/* ============ TOKENS ============ */
:root{
  --bg-1:#6d28d9;  /* tím */
  --bg-2:#2563eb;  /* xanh */
  --bg-3:#ec4899;  /* hồng */
  --glass:rgba(255,255,255,.14);
  --glass-strong:rgba(255,255,255,.22);
  --glass-border:rgba(255,255,255,.35);
  --glass-highlight:rgba(255,255,255,.55);
  --text:#ffffff;
  --muted:rgba(255,255,255,.78);
  --radius:20px;
  --radius-sm:14px;
  --shadow:0 18px 40px rgba(31,17,73,.25);
  --sp-1:8px; --sp-2:16px; --sp-3:24px; --sp-4:32px; --sp-5:48px; --sp-6:72px;
  --dur:.28s;
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{
  font-family:'Be Vietnam Pro',system-ui,-apple-system,sans-serif;
  color:var(--text);
  background:#4c1d95;
  min-height:100vh;
  overflow-x:hidden;
  line-height:1.55;
}
/* ============ NỀN AURORA ============ */
.aurora{position:fixed;inset:0;z-index:-2;
  background:linear-gradient(135deg,var(--bg-1) 0%,var(--bg-2) 45%,var(--bg-3) 100%);}
.blob{position:fixed;border-radius:50%;filter:blur(90px);opacity:.55;z-index:-1;
  animation:drift 18s ease-in-out infinite alternate;}
.blob-1{width:420px;height:420px;background:#c084fc;top:-120px;left:-100px}
.blob-2{width:360px;height:360px;background:#60a5fa;top:30%;right:-120px;animation-delay:-6s}
.blob-3{width:320px;height:320px;background:#f9a8d4;bottom:-100px;left:20%;animation-delay:-12s}
@keyframes drift{from{transform:translate(0,0) scale(1)}to{transform:translate(50px,40px) scale(1.12)}}
@media (prefers-reduced-motion:reduce){
  .blob{animation:none}
  *{transition-duration:.01ms!important;animation-duration:.01ms!important}
}
/* ============ THỦY TINH (glass) ============ */
.glass{
  background:var(--glass);
  -webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px);
  border:1px solid var(--glass-border);
  border-radius:var(--radius);
  box-shadow:var(--shadow), inset 0 1px 0 var(--glass-highlight);
}
/* ============ BỐ CỤC ============ */
.wrap{max-width:1120px;margin:0 auto;padding:0 var(--sp-2)}
section{padding:calc(var(--sp-6) + 20px) 0}
section + section{padding-top:calc(var(--sp-6) + 44px)}
#thong-ke{padding-top:calc(var(--sp-3) + 12px)}
.stats{max-width:960px;margin:0 auto}
h1,h2{font-weight:800;letter-spacing:-.02em;line-height:1.18}
h1{font-size:clamp(2rem,6vw,3.4rem)}
h2{font-size:clamp(1.4rem,4.5vw,2.1rem);margin-bottom:var(--sp-3)}
.lead{color:var(--muted);font-size:clamp(1rem,2.5vw,1.15rem);max-width:56ch}
.eyebrow{display:inline-flex;align-items:center;gap:var(--sp-1);
  font-size:.8rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;
  padding:6px 14px;border-radius:999px;margin-bottom:var(--sp-3)}
/* ============ NÚT PILL ============ */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;
  padding:14px 30px;border-radius:999px;font-weight:600;font-size:1rem;
  border:1px solid var(--glass-border);cursor:pointer;text-decoration:none;
  transition:transform var(--dur),background var(--dur),box-shadow var(--dur);
  min-height:44px;white-space:nowrap}
.btn-white{background:rgba(255,255,255,.9);color:#5b21b6;
  box-shadow:0 10px 26px rgba(31,17,73,.3)}
.btn-white:hover{transform:translateY(-2px);background:#fff}
.btn-glass{background:var(--glass);color:var(--text);
  -webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px);
  box-shadow:inset 0 1px 0 var(--glass-highlight)}
.btn-glass:hover{background:var(--glass-strong);transform:translateY(-2px)}
.btn:focus-visible{outline:3px solid #fff;outline-offset:3px}
.btn:active{transform:translateY(0) scale(.98)}
/* ============ HEADER ============ */
header{position:sticky;top:12px;z-index:50;padding:0 var(--sp-2)}
.nav{max-width:1120px;margin:0 auto;display:flex;align-items:center;
  justify-content:space-between;padding:10px 12px 10px 20px}
.brand{font-weight:800;font-size:1.05rem;text-decoration:none;color:var(--text);
  display:flex;align-items:center;gap:10px}
.brand-mark{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;
  background:rgba(255,255,255,.9);color:#6d28d9;font-size:1rem}
.nav-links{display:none;gap:var(--sp-3);list-style:none}
.nav-links a{color:var(--muted);text-decoration:none;font-size:.92rem;font-weight:500;
  padding:8px 4px;transition:color var(--dur)}
.nav-links a:hover,.nav-links a:focus-visible{color:#fff}
.nav-cta{display:none}
/* ============ HERO ============ */
.hero{padding:var(--sp-6) 0;text-align:center}
.hero .eyebrow{background:var(--glass);border:1px solid var(--glass-border);
  -webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px);
  box-shadow:inset 0 1px 0 var(--glass-highlight)}
.hero h1{margin:0 auto var(--sp-3);max-width:18ch;
  text-shadow:0 4px 24px rgba(31,17,73,.35)}
.hero h1 em{font-style:normal;
  background:linear-gradient(90deg,#fbcfe8,#fde68a,#a7f3d0);
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
.hero .lead{margin:0 auto var(--sp-4)}
.hero-actions{display:flex;flex-wrap:wrap;gap:var(--sp-2);justify-content:center}
/* thanh tìm kiếm kính */
.search{display:flex;gap:8px;align-items:center;margin:var(--sp-4) auto var(--sp-5);
  max-width:480px;padding:8px 8px 8px 20px;border-radius:999px}
.search input{flex:1;background:none;border:0;color:#fff;font:inherit;font-size:.95rem;min-width:0}
.search input::placeholder{color:rgba(255,255,255,.6)}
.search input:focus{outline:none}
.search:focus-within{border-color:rgba(255,255,255,.7)}
/* ============ BANNER SLIDER KIỂU HÀNH TRANG SỐ ============ */
.ht-banner{max-width:1200px;margin:18px auto 0;overflow:hidden;
  background:linear-gradient(105deg,#ffd24a 0%,#ffcf3f 55%,#f5b81e 100%);position:relative}
.ht-slide{display:grid;grid-template-columns:1fr 1.1fr;align-items:center;min-height:300px;padding:30px 46px;gap:24px}
.ht-kicker{margin:0 0 8px;font-weight:800;color:#b3530a;letter-spacing:.04em;font-size:.95rem}
.ht-title{margin:0;font-size:2.2rem;line-height:1.15;color:#1d2433;font-weight:900}
.ht-title em{font-style:normal;color:#b3530a}
.ht-sub{margin:10px 0 18px;font-size:1.15rem;color:#1d2433;font-weight:600}
.ht-sub span:nth-child(1){color:#2e9e5b}.ht-sub span:nth-child(2){color:#0f3dba}.ht-sub span:nth-child(3){color:#e0447c}
.ht-cta{display:inline-block;background:#e53935;color:#fff;font-weight:800;padding:12px 34px;border-radius:10px;text-decoration:none;box-shadow:0 6px 16px rgba(180,40,30,.35)}
.ht-covers{display:flex;justify-content:center;align-items:flex-end;gap:10px;perspective:600px}
.ht-book{flex:none;width:104px;height:150px;border-radius:8px;display:grid;place-items:center;text-align:center;
  color:#fff;font-weight:800;font-size:.9rem;line-height:1.3;box-shadow:0 8px 20px rgba(60,40,0,.3);
  transform:rotateY(-14deg);border:2px solid rgba(255,255,255,.55)}
.ht-book.b1{background:linear-gradient(160deg,#2e9e5b,#1d7a43)}.ht-book.b2{background:linear-gradient(160deg,#f5a623,#d67d0a)}
.ht-book.b3{background:linear-gradient(160deg,#0f3dba,#2857c9)}.ht-book.b4{background:linear-gradient(160deg,#e0447c,#b72e5f)}
.ht-book.b5{background:linear-gradient(160deg,#0aa2c0,#087f96)}
.ht-dots{display:flex;justify-content:center;gap:10px;padding:12px 0 14px;background:#fff}
.ht-dots .dot{width:9px;height:9px;border-radius:50%;border:0;background:#cfd6e2;cursor:pointer;padding:0}
.ht-dots .dot.on{background:#0f3dba}
@media (max-width:860px){
  .ht-slide{grid-template-columns:1fr;padding:24px 20px;min-height:0;text-align:center}
  .ht-covers{margin-top:8px}
  .ht-book{width:74px;height:108px;font-size:.72rem}
  .ht-title{font-size:1.5rem}
}
/* ============ DẢI ẢNH CHẠY KIỂU CUỐN PHIM ============ */
.film{overflow:hidden;position:relative;border-radius:var(--radius);
  background:linear-gradient(180deg,#140b30,#241552 55%,#140b30);
  padding:26px 0;box-shadow:var(--shadow)}
.film::before,.film::after{content:'';position:absolute;left:0;right:0;height:12px;
  background:repeating-linear-gradient(90deg,transparent 0 14px,rgba(255,255,255,.5) 14px 30px);
  border-radius:3px;opacity:.75}
.film::before{top:7px}.film::after{bottom:7px}
.film-track{display:flex;gap:20px;width:max-content;animation:scrollx 58s linear infinite}
.film.reverse .film-track{animation-direction:reverse}
.film:hover .film-track{animation-play-state:paused}
.frame{position:relative;border-radius:14px;overflow:hidden;flex:none;
  border:1px solid rgba(255,255,255,.22)}
.frame img{height:240px;width:auto;display:block;background:#1a1040}
.frame figcaption{position:absolute;left:10px;right:10px;bottom:10px;padding:9px 14px;
  border-radius:11px;background:rgba(255,255,255,.14);
  -webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);
  color:#fff;font-size:.86rem;font-weight:500;
  border:1px solid rgba(255,255,255,.25);
  box-shadow:0 4px 18px rgba(20,12,60,.35)}
/* viền mờ mềm quanh khung ảnh */
.frame::after{content:'';position:absolute;inset:0;pointer-events:none;
  box-shadow:inset 0 0 46px 20px rgba(16,9,40,.5);border-radius:14px}
@keyframes scrollx{from{transform:translateX(0)}to{transform:translateX(-50%)}}
/* ============ VIDEO ============ */
.video-frame{max-width:860px;margin:0 auto;border-radius:var(--radius);overflow:hidden}
#video{margin-bottom:calc(var(--sp-6) + 40px)}
#video .video-frame{margin-top:var(--sp-4)}
.video-frame .inner{position:relative;padding-top:56.25%}
.video-frame iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
/* ============ THỐNG KÊ ============ */
.stats{display:grid;grid-template-columns:repeat(2,1fr);gap:var(--sp-2)}
.stat{padding:var(--sp-3);text-align:center}
.stat b{display:block;font-size:clamp(1.5rem,5vw,2.2rem);font-weight:800;
  font-variant-numeric:tabular-nums}
.stat span{font-size:.85rem;color:var(--muted)}
/* ============ KHỐI LỚP ============ */
.grades{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
.grade{min-width:44px;min-height:44px;display:grid;place-items:center;
  padding:8px 16px;border-radius:999px;font-weight:600;font-size:.95rem;
  background:var(--glass);border:1px solid var(--glass-border);color:var(--text);
  -webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px);cursor:pointer;
  text-decoration:none;
  box-shadow:inset 0 1px 0 var(--glass-highlight);
  transition:background var(--dur),transform var(--dur)}
.grade:hover{background:var(--glass-strong);transform:translateY(-2px)}
.grade:focus-visible{outline:3px solid #fff;outline-offset:3px}
.grade[aria-pressed="true"]{background:rgba(255,255,255,.92);color:#5b21b6}
/* ============ SÁCH NỔI BẬT ============ */
.books{display:grid;grid-template-columns:1fr;gap:var(--sp-3)}
.book{padding:var(--sp-3);display:flex;gap:var(--sp-3);align-items:stretch;
  transition:transform var(--dur),background var(--dur)}
.book:hover{transform:translateY(-4px);background:var(--glass-strong)}
.cover{flex:0 0 96px;border-radius:var(--radius-sm);display:grid;place-items:center;
  padding:12px;text-align:center;font-weight:800;font-size:.85rem;line-height:1.3;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.5),0 10px 22px rgba(31,17,73,.28)}
.cover-1{background:linear-gradient(160deg,#7c3aed,#4f46e5)}
.cover-2{background:linear-gradient(160deg,#0ea5e9,#6366f1)}
.cover-3{background:linear-gradient(160deg,#ec4899,#a855f7)}
.book h3{font-size:1.02rem;font-weight:600;margin-bottom:4px}
.book p{font-size:.86rem;color:var(--muted)}
.book .tag{display:inline-block;margin-top:10px;font-size:.75rem;font-weight:600;
  padding:3px 10px;border-radius:999px;background:rgba(255,255,255,.18);
  border:1px solid var(--glass-border)}
/* ============ TÍNH NĂNG ============ */
.features{display:grid;grid-template-columns:1fr;gap:var(--sp-3)}
.feature{padding:var(--sp-3)}
.feature .ico{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;
  font-size:1.2rem;background:rgba(255,255,255,.2);
  border:1px solid var(--glass-border);margin-bottom:var(--sp-2)}
.feature h3{font-size:1.05rem;font-weight:600;margin-bottom:6px}
.feature p{font-size:.9rem;color:var(--muted)}
/* ============ GIỚI THIỆU CÓ ẢNH ============ */
.split{display:grid;grid-template-columns:1fr;gap:var(--sp-4);align-items:center}
.split img{width:100%;height:auto;border-radius:var(--radius);display:block;
  border:1px solid var(--glass-border);box-shadow:var(--shadow)}
.quote{padding:var(--sp-4);font-size:.95rem}
.quote footer{margin-top:var(--sp-2);font-size:.82rem;color:var(--muted)}
/* ============ CTA CUỐI ============ */
.cta{text-align:center;padding:var(--sp-5) var(--sp-3)}
.cta h2{max-width:22ch;margin:0 auto var(--sp-2)}
.cta .lead{margin:0 auto var(--sp-4)}
/* ============ FOOTER ============ */
footer.site{padding:var(--sp-5) 0;text-align:center;font-size:.85rem;color:var(--muted)}
footer.site a{color:#fff}
/* ============ MOBILE MENU ============ */
.menu-btn{display:grid;place-items:center;width:44px;height:44px;border-radius:999px;
  background:var(--glass);border:1px solid var(--glass-border);color:#fff;
  font-size:1.2rem;cursor:pointer;box-shadow:inset 0 1px 0 var(--glass-highlight)}
.mobile-nav{display:none;flex-direction:column;gap:4px;margin-top:8px;padding:var(--sp-2)}
.mobile-nav a{color:#fff;text-decoration:none;font-weight:500;
  padding:12px 16px;border-radius:var(--radius-sm);transition:background var(--dur)}
.mobile-nav a:hover,.mobile-nav a:focus-visible{background:rgba(255,255,255,.15)}
.mobile-nav.open{display:flex}

/* ============ TABLET ≥ 640 ============ */
@media (min-width:640px){
  .wrap{padding:0 var(--sp-3)}
  .books{grid-template-columns:repeat(2,1fr)}
  .features{grid-template-columns:repeat(2,1fr)}
  .stats{grid-template-columns:repeat(4,1fr)}
  .cover{flex-basis:110px}
}
/* ============ DESKTOP ≥ 1024 ============ */
@media (min-width:1024px){
  .nav-links,.nav-cta{display:flex}
  .menu-btn,.mobile-nav{display:none}
  .hero{padding-top:var(--sp-6)}
  .books{grid-template-columns:repeat(3,1fr)}
  .features{grid-template-columns:repeat(3,1fr)}
  .split{grid-template-columns:1.1fr 1fr}
}
@media (max-width:639px){
  .frame img{height:150px}
  .frame figcaption{font-size:.76rem;padding:7px 10px}
  .film{padding:20px 0}
  .video-frame{margin:0 var(--sp-2)}
}
</style>
</head>
<body>
<div class="aurora" aria-hidden="true"></div>
<div class="blob blob-1" aria-hidden="true"></div>
<div class="blob blob-2" aria-hidden="true"></div>
<div class="blob blob-3" aria-hidden="true"></div>

<header>
  <nav class="nav glass" aria-label="Điều hướng chính">
    <a class="brand" href="/"><span class="brand-mark" aria-hidden="true">📚</span> Giáo Dục Địa Phương</a>
    <ul class="nav-links">
      <li><a href="#khoi-lop">Khối lớp</a></li>
      <li><a href="#sach">Sách nổi bật</a></li>
      <li><a href="#tien-ich">Tiện ích</a></li>
      <li><a href="#gioi-thieu">Giới thiệu</a></li>
      <li><a href="/admin/">Đăng nhập</a></li>
    </ul>
    <a class="btn btn-white nav-cta" href="/thu-vien.php">Vào thư viện</a>
    <button class="menu-btn" id="menuBtn" aria-expanded="false" aria-controls="mobileNav" aria-label="Mở menu">☰</button>
  </nav>
  <nav class="mobile-nav glass" id="mobileNav" aria-label="Menu di động">
    <a href="#khoi-lop">Khối lớp</a>
    <a href="#sach">Sách nổi bật</a>
    <a href="#tien-ich">Tiện ích</a>
    <a href="/thu-vien.php">Vào thư viện</a>
    <a href="/admin/">Đăng nhập</a>
  </nav>
</header>

<main>
  <!-- BANNER SLIDER KIỂU HÀNH TRANG SỐ -->
  <section class="ht-banner" id="banner">
    <div class="ht-slide">
      <div class="ht-copy">
        <p class="ht-kicker">BỘ SÁCH GIÁO DỤC ĐỊA PHƯƠNG</p>
        <h2 class="ht-title">QUÊ HƯƠNG <em>TUYÊN QUANG</em></h2>
        <p class="ht-sub"><span>Chuẩn mực</span> · <span>Khoa học</span> · <span>Đậm bản địa</span></p>
        <a class="ht-cta" href="/thu-vien.php?lop=4" id="bannerCta">Xem sách Lớp 4</a>
      </div>
      <div class="ht-covers" aria-hidden="true">
        <span class="ht-book b1">TOÁN<br>4</span><span class="ht-book b2">Tiếng Việt<br>4</span><span class="ht-book b3">Lịch sử<br>4</span><span class="ht-book b4">Địa lý<br>4</span><span class="ht-book b5">Tự nhiên<br>4</span>
      </div>
    </div>
    <div class="ht-dots" role="tablist" aria-label="Chọn lớp xem nhanh">
      <button class="dot on" data-lop="4" aria-label="Lớp 4"></button>
      <button class="dot" data-lop="8" aria-label="Lớp 8"></button>
      <button class="dot" data-lop="11" aria-label="Lớp 11"></button>
    </div>
  </section>

  <!-- HERO -->
  <section class="hero wrap" id="top">
    <span class="eyebrow">✦ Thư viện học liệu số · Tuyên Quang</span>
    <h1>Đưa <em>Giáo dục địa phương</em> đến từng học sinh</h1>
    <p class="lead">Sách Giáo dục địa phương lớp 1–12 dạng số: đọc trực tuyến, tra cứu bản đồ di sản, luyện câu hỏi theo bài — miễn phí cho giáo viên và học sinh tỉnh nhà.</p>
    <div class="hero-actions">
      <a class="btn btn-white" href="#sach">Xem sách nổi bật</a>
      <a class="btn btn-glass" href="#khoi-lop">Chọn khối lớp của bạn</a>
    </div>
    <form class="search glass" role="search" action="/thu-vien.php" method="get">
      <input type="search" name="q" placeholder="Tìm bài học, địa danh, lễ hội… (VD: Đền Thành Yên)" aria-label="Tìm kiếm học liệu">
      <button class="btn btn-glass" type="submit" style="padding:10px 22px">Tìm</button>
    </form>
  </section>

  <!-- DẢI PHIM 1 — NGAY DƯỚI BANNER, XEN ĐỀU TQ–HG -->
  <div class="film" id="phim" aria-label="Di tích thắng cảnh Tuyên Quang — Hà Giang">
    <div class="film-track">
      <figure class="frame"><img src="/stock/tan-trao-di-san.jpg" alt="Đình Tân Trào" loading="lazy"><figcaption>Đình Tân Trào — Tuyên Quang</figcaption></figure>
      <figure class="frame"><img src="/stock/ha-giang-dong-van.jpg" alt="Cao nguyên đá Đồng Văn, Hà Giang" loading="lazy"><figcaption>Cao nguyên đá Đồng Văn — Hà Giang</figcaption></figure>
      <figure class="frame"><img src="/stock/tuyen-quang-1.jpg" alt="Thành phố Tuyên Quang" loading="lazy"><figcaption>Bờ sông Lô — Tuyên Quang</figcaption></figure>
      <figure class="frame"><img src="/stock/lung-cu-co-flag.jpg" alt="Cột cờ Lũng Cú, Hà Giang" loading="lazy"><figcaption>Cột cờ Lũng Cú — Hà Giang</figcaption></figure>
      <figure class="frame"><img src="/stock/da-tan-trao.jpg" alt="Cây đa Tân Trào" loading="lazy"><figcaption>Cây đa Tân Trào — Tuyên Quang</figcaption></figure>
      <figure class="frame"><img src="/stock/na-hang-thac.jpg" alt="Sông nước Tuyên Quang" loading="lazy"><figcaption>Hồ Na Hang — Tuyên Quang</figcaption></figure>
      <figure class="frame" aria-hidden="true"><img src="/stock/tan-trao-di-san.jpg" alt="" loading="lazy"><figcaption>Đình Tân Trào — Tuyên Quang</figcaption></figure>
      <figure class="frame" aria-hidden="true"><img src="/stock/ha-giang-dong-van.jpg" alt="" loading="lazy"><figcaption>Cao nguyên đá Đồng Văn — Hà Giang</figcaption></figure>
      <figure class="frame" aria-hidden="true"><img src="/stock/tuyen-quang-1.jpg" alt="" loading="lazy"><figcaption>Bờ sông Lô — Tuyên Quang</figcaption></figure>
      <figure class="frame" aria-hidden="true"><img src="/stock/lung-cu-co-flag.jpg" alt="" loading="lazy"><figcaption>Cột cờ Lũng Cú — Hà Giang</figcaption></figure>
      <figure class="frame" aria-hidden="true"><img src="/stock/da-tan-trao.jpg" alt="" loading="lazy"><figcaption>Cây đa Tân Trào — Tuyên Quang</figcaption></figure>
      <figure class="frame" aria-hidden="true"><img src="/stock/na-hang-thac.jpg" alt="" loading="lazy"><figcaption>Hồ Na Hang — Tuyên Quang</figcaption></figure>
    </div>
  </div>

  <!-- THỐNG KÊ -->
  <section class="wrap" id="thong-ke" aria-label="Số liệu thư viện">
    <div class="stats">
      <div class="stat glass"><b>12</b><span>khối lớp 1–12</span></div>
      <div class="stat glass"><b>200+</b><span>bài học số hóa</span></div>
      <div class="stat glass"><b>36</b><span>địa danh di sản</span></div>
      <div class="stat glass"><b>1.500+</b><span>lượt đọc tháng này</span></div>
    </div>
  </section>

  <!-- KHỐI LỚP -->
  <section class="wrap" id="khoi-lop">
    <h2 style="text-align:center">Chọn khối lớp của bạn</h2>
    <p class="lead" style="text-align:center;margin:0 auto var(--sp-4)">Mỗi khối lớp có bộ học liệu riêng, bám sát chương trình Giáo dục địa phương của tỉnh.</p>
    <div class="grades" role="group" aria-label="Danh sách khối lớp">
      <?php for ($i = 1; $i <= 12; $i++): ?>
        <a class="grade" href="/thu-vien.php?lop=<?= $i ?>">Lớp <?= $i ?></a>
      <?php endfor; ?>
    </div>
  </section>

  <!-- SÁCH NỔI BẬT -->
  <section class="wrap" id="sach">
    <h2>Sách nổi bật tháng này</h2>
    <div class="books">
      <?php
      $books = db()->query("SELECT b.*, g.name AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id WHERE b.status='da_xuat_ban' ORDER BY b.updated_at DESC LIMIT 3")->fetchAll();
      if (!$books) echo '<p class="lead">Chưa có sách đã xuất bản. Hãy đăng nhập quản trị để nhập học liệu.</p>';
      $c = 1;
      foreach ($books as $b): ?>
        <a class="book glass" href="/doc.php?book=<?= (int)$b['id'] ?>" style="text-decoration:none;color:inherit">
          <div class="cover cover-<?= $c ?>" aria-hidden="true"><?= e(mb_substr($b['title'],0,24)) ?></div>
          <div>
            <h3><?= e($b['title']) ?><?= ($b['grade_name'] && mb_strpos($b['title'], $b['grade_name']) === false) ? ' — ' . e($b['grade_name']) : '' ?></h3>
            <p><?= e(mb_substr($b['description'] ?? '', 0, 120)) ?></p>
            <span class="tag"><?= $b['source_type']==='nguon' ? '📄 Tài liệu nguồn' : '🔀 Nội dung hợp nhất' ?></span>
          </div>
        </a>
      <?php $c++; endforeach; ?>
    </div>
    <p style="text-align:center;margin-top:var(--sp-3)"><a class="btn btn-glass" href="/thu-vien.php">Xem tất cả sách →</a></p>
  </section>

  <!-- VIDEO -->
  <section class="wrap" id="video">
    <h2 style="text-align:center">Khám phá Tuyên Quang qua video</h2>
    <p class="lead" style="text-align:center;margin:0 auto var(--sp-4)">Những địa danh di sản của tỉnh nhà — nguồn học liệu trực quan cho bài Giáo dục địa phương.</p>
    <div class="video-frame glass">
      <div class="inner">
        <iframe src="https://www.youtube-nocookie.com/embed/JT1XWK25L-o" title="Video: Địa điểm du lịch nổi tiếng Tuyên Quang" loading="lazy" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
      </div>
    </div>
  </section>

  <!-- TIỆN ÍCH -->
  <section class="wrap" id="tien-ich">
    <h2>Một thư viện — bốn tiện ích</h2>
    <div class="features">
      <div class="feature glass">
        <div class="ico" aria-hidden="true">📖</div>
        <h3>Trình đọc thân thiện</h3>
        <p>Đọc trực tuyến trên điện thoại, phóng to chữ, lưu vị trí đang đọc và tiếp tục bất cứ lúc nào.</p>
      </div>
      <div class="feature glass">
        <div class="ico" aria-hidden="true">🗺️</div>
        <h3>Bản đồ di sản</h3>
        <p>Mỗi bài học gắn với địa danh thật trên bản đồ tỉnh — từ Thành Tuyên đến các lễ hội vùng cao.</p>
      </div>
      <div class="feature glass">
        <div class="ico" aria-hidden="true">❓</div>
        <h3>Ngân hàng câu hỏi</h3>
        <p>Câu hỏi và đáp án kèm giải thích theo từng trang sách, giúp giáo viên soạn bài nhanh.</p>
      </div>
    </div>
  </section>

  <!-- GIỚI THIỆU CÓ ẢNH -->
  <section class="wrap split" id="gioi-thieu">
    <img src="/stock/hoc-sinh-doc-sach.jpg" alt="Học sinh đọc sách cùng nhau" width="1200" height="800" loading="lazy">
    <div>
      <h2>Dành cho thầy cô và học sinh tỉnh nhà</h2>
      <blockquote class="quote glass">
        “Trước đây giáo viên phải photo từng trang học liệu. Giờ cả tổ chỉ cần một đường link — học sinh mở điện thoại là đọc được ngay.”
        <footer>— Cô Nguyễn Thị Hoa, Trường Tiểu học Kim Xuyên (nội dung minh họa)</footer>
      </blockquote>
    </div>
  </section>

  <!-- CTA -->
  <section class="wrap" id="truy-cap">
    <div class="cta glass">
      <h2>Sẵn sàng khám phá quê hương qua từng trang sách?</h2>
      <p class="lead">Miễn phí hoàn toàn cho học sinh, giáo viên và phụ huynh Tuyên Quang.</p>
      <div class="hero-actions">
        <a class="btn btn-white" href="/thu-vien.php">Vào thư viện ngay</a>
        <a class="btn btn-glass" href="#tien-ich">Xem tiện ích</a>
      </div>
    </div>
  </section>
</main>

<!-- DẢI PHIM 2 — CHÂN TRANG, XEN ĐỀU TQ–HG -->
<div class="film reverse" id="phim-cuoi" aria-label="Thắng cảnh Tuyên Quang — Hà Giang (hàng chân trang)">
  <div class="film-track">
    <figure class="frame"><img src="/stock/tuyen-quang-thien-nhien.jpg" alt="Thiên nhiên Tuyên Quang" loading="lazy"><figcaption>Rừng núi Tuyên Quang</figcaption></figure>
    <figure class="frame"><img src="/stock/ha-giang-dong-van.jpg" alt="Vùng đá vôi Hà Giang" loading="lazy"><figcaption>Cao nguyên đá — Hà Giang</figcaption></figure>
    <figure class="frame"><img src="/stock/na-hang-thac.jpg" alt="Hồ Na Hang" loading="lazy"><figcaption>Hồ Na Hang — Đà Lạt của núi rừng</figcaption></figure>
    <figure class="frame"><img src="/stock/tan-trao-di-san.jpg" alt="Khu di tích Tân Trào" loading="lazy"><figcaption>Khu di tích quốc gia đặc biệt Tân Trào</figcaption></figure>
    <figure class="frame"><img src="/stock/lung-cu-co-flag.jpg" alt="Cột cờ Lũng Cú" loading="lazy"><figcaption>Cột cờ Lũng Cú — Hà Giang</figcaption></figure>
    <figure class="frame"><img src="/stock/tuyen-quang-1.jpg" alt="Thành phố Tuyên Quang" loading="lazy"><figcaption>Thành phố Tuyên Quang</figcaption></figure>
    <figure class="frame" aria-hidden="true"><img src="/stock/tuyen-quang-thien-nhien.jpg" alt="" loading="lazy"><figcaption>Rừng núi Tuyên Quang</figcaption></figure>
    <figure class="frame" aria-hidden="true"><img src="/stock/ha-giang-dong-van.jpg" alt="" loading="lazy"><figcaption>Cao nguyên đá — Hà Giang</figcaption></figure>
    <figure class="frame" aria-hidden="true"><img src="/stock/na-hang-thac.jpg" alt="" loading="lazy"><figcaption>Hồ Na Hang — Đà Lạt của núi rừng</figcaption></figure>
    <figure class="frame" aria-hidden="true"><img src="/stock/tan-trao-di-san.jpg" alt="" loading="lazy"><figcaption>Khu di tích quốc gia đặc biệt Tân Trào</figcaption></figure>
    <figure class="frame" aria-hidden="true"><img src="/stock/lung-cu-co-flag.jpg" alt="" loading="lazy"><figcaption>Cột cờ Lũng Cú — Hà Giang</figcaption></figure>
    <figure class="frame" aria-hidden="true"><img src="/stock/tuyen-quang-1.jpg" alt="" loading="lazy"><figcaption>Thành phố Tuyên Quang</figcaption></figure>
  </div>
</div>

<footer class="site wrap">
  <p>© <?= date('Y') ?> Thư viện học liệu số — Giáo dục địa phương tỉnh Tuyên Quang. Ảnh: White77, Quangpraha / Pixabay; Wikimedia Commons (CC).</p>
  <p><a href="/thu-vien.php">Thư viện</a> · <a href="/admin/">Quản trị</a> · <a href="#top">↑ Về đầu trang</a></p>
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
// Banner slider: đổi lớp khi bấm chấm
const dots=document.querySelectorAll('.ht-dots .dot'),cta=document.getElementById('bannerCta');
const bookNames={4:['TOÁN 4','Tiếng Việt 4','Lịch sử 4','Địa lý 4','Tự nhiên 4'],8:['TOÁN 8','Ngữ văn 8','Lịch sử 8','Địa lý 8','Khoa học 8'],11:['TOÁN 11','Ngữ văn 11','Lịch sử 11','Địa lý 11','Hóa học 11']};
dots.forEach(d=>d.addEventListener('click',()=>{
  dots.forEach(x=>x.classList.remove('on'));d.classList.add('on');
  const lop=d.dataset.lop;
  cta.textContent='Xem sách Lớp '+lop;
  cta.href='/thu-vien.php?lop='+lop;
  document.querySelectorAll('.ht-book').forEach((b,i)=>{b.innerHTML=(bookNames[lop]||[])[i]||('Lớp '+lop);});
}));
document.querySelectorAll('.grade').forEach(g=>g.addEventListener('click',()=>{
  document.querySelectorAll('.grade').forEach(x=>x.setAttribute('aria-pressed','false'));
  g.setAttribute('aria-pressed','true');
}));
</script>
</body>
</html>
