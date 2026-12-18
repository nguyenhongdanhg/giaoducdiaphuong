<?php
require_once is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php';

require file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
$sections = home_sections();
$byType = [];
foreach ($sections as $section) $byType[$section['type']][] = $section;
$books = db()->query("SELECT books.*, CONCAT('Lớp ',grade_id) AS grade_label FROM books WHERE "
    . GDDP_PUBLIC_COMPILATION_FILTER . " ORDER BY updated_at DESC LIMIT 6")->fetchAll();
$books=array_map('gddp_present_book',$books);
$bookCount = (int)db()->query("SELECT COUNT(*) FROM books WHERE " . GDDP_PUBLIC_COMPILATION_FILTER)->fetchColumn();
$logo = function_exists('brand_asset') ? brand_asset('logo.svg') : null;
$frames = [];
foreach ($byType['film'] ?? [] as $film) {
    foreach (json_decode((string)$film['body'], true) ?: [] as $frame) {
        if (is_array($frame) && !empty($frame[0])) $frames[$frame[0]] = $frame;
    }
}
if (!$frames) $frames = [
    ['/stock/tan-trao-di-san.jpg','Tân Trào','Khu di tích Tân Trào'],
    ['/stock/ha-giang-dong-van.jpg','Đồng Văn','Cao nguyên đá Đồng Văn'],
    ['/stock/na-hang-thac.jpg','Na Hang','Cảnh quan Na Hang'],
];
$frames = array_slice(array_values($frames),0,6);
$video = $byType['video'][0] ?? null;
$videoUrl = trim((string)($video['video_url'] ?? ''));
if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=))([A-Za-z0-9_-]{11})(?:[^A-Za-z0-9_-]|$)~', $videoUrl, $match)) {
    $videoUrl = 'https://www.youtube-nocookie.com/embed/'.$match[1];
} else $videoUrl = '';
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Giáo dục địa phương Tuyên Quang — Kết nối tri thức quê hương</title>
<meta name="description" content="Bộ học liệu số Giáo dục địa phương tỉnh Tuyên Quang hợp nhất từ lớp 1 đến lớp 12, kết nối tài liệu nguồn và học liệu theo bài.">
<meta name="theme-color" content="#082f3b">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,600;0,700;1,600;1,700&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#102f3c;--muted:#526b76;--teal:#007b76;--lime:#dbff78;--paper:#f5f8fa;--line:#dce6e9;--radius:24px}
*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:100px}body{margin:0;font-family:'Be Vietnam Pro',system-ui,sans-serif;color:var(--ink);background:var(--paper);line-height:1.65}a{color:inherit;text-decoration:none}button,input{font:inherit}button,a,input{-webkit-tap-highlight-color:transparent}button{cursor:pointer}img{max-width:100%;display:block}h1,h2,h3,p{margin:0}h1,h2,h3{line-height:1.25;letter-spacing:-.035em}h1{font-size:clamp(2.25rem,4.4vw,4rem);font-weight:800}h2{font-size:clamp(1.65rem,3vw,2.4rem)}h3{font-size:1.08rem}.wrap{width:min(1180px,calc(100% - 48px));margin:auto}.section{padding:68px 0}.muted{color:var(--muted)}.eyebrow{text-transform:uppercase;letter-spacing:.14em;font-weight:700;font-size:.73rem;color:var(--teal);display:block;margin-bottom:12px}.intro{max-width:630px;color:var(--muted);margin-top:14px}.head{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:28px}.text-link{color:var(--teal);font-weight:700;font-size:.9rem;white-space:nowrap}.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;border-radius:13px;padding:13px 20px;min-height:48px;font-weight:700;font-size:.88rem;border:1px solid transparent;transition:transform .2s,box-shadow .2s}.btn:hover{transform:translateY(-3px);box-shadow:0 12px 24px #001c2620}.primary{background:var(--teal);color:#fff}.light{background:var(--lime);color:#15343b}.outline{border-color:#ffffff45;color:#fff;background:#ffffff08}.skip{position:fixed;top:-100px;left:20px;z-index:100;background:#fff;padding:12px}.skip:focus{top:10px}:focus-visible{outline:3px solid #d98613;outline-offset:5px}
.site-header{position:sticky;top:0;z-index:50;background:#ffffffed;backdrop-filter:blur(18px);border-bottom:1px solid var(--line)}.nav{display:flex;align-items:center;gap:28px;min-height:80px}.brand{flex:none;max-width:265px}.brand img{width:245px;height:46px;object-fit:contain;object-position:left}.brand-text{display:flex;gap:10px;align-items:center;font-size:.92rem;font-weight:800}.brand-text b{display:grid;place-items:center;background:var(--teal);width:40px;height:40px;border-radius:13px;color:#fff}.brand-text small{display:block;color:var(--teal);font-size:.65rem;letter-spacing:.14em}.nav-links{display:flex;gap:24px;margin-left:auto;align-items:center;font-size:.85rem;font-weight:600;white-space:nowrap}.nav-links a:hover{color:var(--teal)}.nav-action{padding:10px 15px;min-height:42px}.menu-toggle{display:none;margin-left:auto;border:1px solid var(--line);background:white;width:44px;height:44px;border-radius:12px}.mobile-nav{display:none;padding:12px 0 20px}.mobile-nav a{padding:12px 4px;display:block;border-bottom:1px solid var(--line)}
.hero-shell{position:relative;overflow:hidden;background:#082f3b;color:#fff}.hero-shell:before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 75% 20%,#008c8159,transparent 55%),linear-gradient(90deg,#ffffff06 1px,transparent 1px),linear-gradient(#ffffff06 1px,transparent 1px);background-size:auto,56px 56px,56px 56px;pointer-events:none}.hero{position:relative;display:grid;grid-template-columns:1fr 1fr;align-items:center;gap:54px;padding:64px 0 52px}.hero .eyebrow{color:#b6f4dc;display:flex;align-items:center;gap:9px}.status-dot{height:7px;width:7px;background:var(--lime);border-radius:50%;box-shadow:0 0 0 5px #dbff7815;animation:pulse 3s infinite}.hero h1 em{font-style:normal;color:var(--lime)}.hero-copy>p{color:#c4d9df;font-size:1rem;max-width:52ch;margin:22px 0}.hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:26px}.hero-note{font-size:.76rem;color:#adced2;margin-top:20px;display:flex;gap:8px;align-items:center}.hero-visual{position:relative;padding:14px 10px 32px 10px;min-width:0}.trust-row{position:relative;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border-top:1px solid #ffffff20;padding:18px 0 22px;gap:14px}.trust-row>:is(div,a){display:flex;gap:12px;align-items:center;font-size:.78rem;color:#d4e6eb}.trust-row b{background:#ffffff10;border:1px solid #ffffff15;border-radius:10px;padding:8px;color:var(--lime);font-size:1rem}.trust-row strong{color:#fff;display:block;font-size:.86rem}
.search-bar{margin-top:28px;display:flex;gap:8px;background:#fff;padding:7px;border-radius:15px;max-width:510px;border:1px solid #ffffff30}.search-bar label{display:grid;place-items:center;padding-left:10px;color:var(--teal)}.search-bar input{flex:1;min-width:0;border:0;padding:8px;background:transparent;color:var(--ink);font-size:.85rem}.search-bar button{border:0}.search-bar input:focus{outline:none}.search-bar:focus-within{outline:3px solid #dbff78;outline-offset:3px}
.grades-section{background:#fff}.level-tabs{display:flex;gap:8px;margin:22px 0;flex-wrap:wrap}.level-tab{padding:9px 17px;border:1px solid var(--line);border-radius:999px;background:#fff;color:var(--muted);font-size:.82rem;font-weight:600}.level-tab[aria-pressed=true]{background:var(--ink);border-color:var(--ink);color:#fff}.grades{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:13px}.grade{position:relative;display:flex;align-items:center;gap:13px;padding:18px 14px;background:#f1f9f6;border:1px solid #d9eee5;border-radius:17px;transition:transform .2s,box-shadow .2s}.grade:hover{transform:translateY(-4px);box-shadow:0 12px 22px #123c4212}.grade>strong{font-size:1.65rem;color:#087258;width:35px;letter-spacing:-.06em}.grade span{font-size:.8rem;font-weight:700}.grade small{display:block;font-weight:500;font-size:.65rem;color:var(--muted);margin-top:4px}.grade[data-level=thcs]{background:#eef4ff;border-color:#dce7ff}.grade[data-level=thcs]>strong{color:#3759a9}.grade[data-level=thpt]{background:#fff4e9;border-color:#f4e4cc}.grade[data-level=thpt]>strong{color:#9e5f1d}.grade[hidden]{display:none}
.books{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}.book{display:flex;gap:18px;background:#fff;border:1px solid var(--line);padding:20px;border-radius:20px;transition:transform .25s,box-shadow .25s;min-width:0}.book:hover{transform:translateY(-5px);box-shadow:0 16px 35px #0c354713}.book-cover{width:102px;height:142px;flex:none;display:grid;place-items:center;border-radius:6px 12px 12px 6px;background:linear-gradient(145deg,#096a75,#194867);color:#fff;overflow:hidden;box-shadow:5px 6px 0 #dce8e9;border-left:5px solid #ffffff25}.book-cover img{height:100%;width:100%;object-fit:contain;background:#eaf1f3}.book-cover span{text-align:center;font-size:.75rem;padding:8px}.book-info{min-width:0;display:flex;flex-direction:column;align-items:start}.tag{font-size:.62rem;padding:4px 8px;border-radius:6px;background:#edf6f2;color:#176951;margin-bottom:10px;font-weight:600}.book h3{font-size:.9rem;line-height:1.6;letter-spacing:-.02em;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}.book-info p{color:var(--muted);font-size:.72rem;margin:8px 0}.book-info .read{color:var(--teal);font-size:.75rem;font-weight:700;margin-top:auto}.empty{background:#fff;border:1px dashed #a7c5c7;padding:28px;border-radius:18px;grid-column:1/-1;color:var(--muted)}
.discovery{background:#eaf1f3}.discovery-grid{display:grid;grid-template-columns:1.1fr 1fr;gap:32px;align-items:center}.discovery-card{position:relative;aspect-ratio:1.55;border-radius:24px;overflow:hidden;background:#174852}.discovery-card img{width:100%;height:100%;object-fit:cover;transition:transform .8s}.discovery-card:hover img{transform:scale(1.04)}.discovery-card:after{content:'';position:absolute;inset:0;background:linear-gradient(0deg,#082f3bd9,transparent)}.discovery-caption{position:absolute;bottom:25px;left:25px;right:25px;color:white;z-index:1;font-size:1.3rem;font-weight:700}.topic-tags{display:flex;flex-wrap:wrap;gap:8px;margin:22px 0}.topic-tags span{padding:7px 12px;border-radius:9px;border:1px solid #bfcfd4;background:#ffffff80;font-size:.75rem}.discovery-copy .intro{font-size:.9rem}.gallery-strip{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;padding:8px 0 12px;margin-top:26px}.gallery-item{flex:0 0 calc((100% - 42px)/4);border-radius:17px;background:white;overflow:hidden;scroll-snap-align:start}.gallery-item img{height:128px;width:100%;object-fit:cover}.gallery-item span{display:block;padding:11px 14px;font-size:.75rem;font-weight:600}
.features{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.feature{border:1px solid var(--line);border-radius:22px;padding:27px;background:#fff;position:relative;overflow:hidden}.feature .icon{display:grid;place-items:center;width:49px;height:49px;border-radius:15px;background:#e9f5ef;font-size:1.45rem;margin-bottom:24px}.feature:nth-child(2) .icon{background:#eaf0ff}.feature:nth-child(3) .icon{background:#fff0df}.feature p{font-size:.83rem;color:var(--muted);margin-top:12px}.feature a{display:inline-block;font-size:.8rem;color:var(--teal);font-weight:700;margin-top:20px}.roadmap{margin-top:22px;border:1px solid #d9dff1;background:#eef0fa;border-radius:18px;padding:19px 22px;display:flex;align-items:center;gap:16px}.roadmap>b{font-size:1.4rem}.roadmap p{font-size:.8rem;color:#475573}.roadmap strong{color:#263e6a}.roadmap .pill{font-size:.64rem;white-space:nowrap;padding:5px 9px;border:1px solid #bdc8e0;border-radius:999px;margin-left:auto;color:#364e7a}
.video-section{padding-top:0}.video-layout{display:grid;grid-template-columns:1fr 1.3fr;align-items:center;gap:40px;background:white;border:1px solid var(--line);border-radius:24px;padding:30px}.video-box{aspect-ratio:16/9;border-radius:17px;overflow:hidden;background:#082f3b}.video-box iframe{width:100%;height:100%;border:0}.video-layout p{font-size:.87rem}.about{background:#082f3b;color:#fff;border-radius:30px;padding:40px;display:grid;grid-template-columns:1fr 1.1fr;gap:40px;align-items:start}.about h2{font-size:1.9rem}.about .eyebrow{color:var(--lime)}.about p{color:#c4d9df;font-size:.87rem;margin-top:16px}.steps{display:grid;gap:16px}.step{display:flex;align-items:start;gap:14px;border-bottom:1px solid #ffffff20;padding-bottom:16px}.step:last-child{border:0;padding:0}.step b{display:grid;place-items:center;flex:none;width:32px;height:32px;background:#ffffff12;border-radius:9px;color:var(--lime);font-size:.8rem}.step strong{display:block;font-size:.86rem}.step span{font-size:.75rem;color:#bdd3da;display:block;margin-top:5px}.footer{padding:36px 0;border-top:1px solid var(--line);font-size:.76rem;color:var(--muted)}.footer-inner{display:flex;justify-content:space-between;gap:25px}.footer-links{display:flex;gap:20px;flex-wrap:wrap}.footer small{display:block;font-size:.65rem;margin-top:7px}.custom-section{overflow-wrap:anywhere}.custom-section img,.custom-section iframe{max-width:100%}
@keyframes pulse{50%{box-shadow:0 0 0 9px #dbff7808}}@keyframes float{50%{transform:translateY(-7px)}}.visual-foot{animation:float 6s ease-in-out infinite}.reveal{opacity:1;transform:none}.motion-ready .reveal{opacity:0;transform:translateY(18px);transition:opacity .65s,transform .65s}.motion-ready .reveal.visible{opacity:1;transform:none}
@media(min-width:761px) and (max-width:1099px){.nav-links{gap:15px;font-size:.77rem}.brand{max-width:200px}.brand img{width:200px}.nav-action{display:none}.hero{gap:30px}.books{grid-template-columns:repeat(2,minmax(0,1fr))}.grades{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:760px){.wrap{width:calc(100% - 32px)}.section{padding:42px 0}.nav{min-height:70px}.brand img{width:220px;max-width:100%;height:42px}.brand{max-width:calc(100% - 65px)}.nav-links,.nav-action{display:none}.menu-toggle{display:block}.mobile-nav.open{display:block}.hero{grid-template-columns:1fr;gap:32px;padding:38px 0 34px}.hero h1{max-width:16ch}.hero-copy>p{font-size:.92rem}.hero-visual{max-width:540px;width:100%;margin:auto;padding-left:12px;padding-right:12px}.trust-row{gap:10px;grid-template-columns:repeat(2,minmax(0,1fr))}.trust-row>:is(div,a){font-size:.74rem}.head{align-items:start;gap:16px}.head .text-link{font-size:.75rem;white-space:normal;text-align:right}.grades{grid-template-columns:repeat(3,minmax(0,1fr));gap:9px}.grade{padding:13px 10px;gap:8px}.grade>strong{font-size:1.35rem;width:auto}.grade small{font-size:.58rem}.grade span{font-size:.7rem}.books,.features{grid-template-columns:1fr}.book{padding:18px}.book-cover{width:98px;height:136px}.book h3{font-size:.9rem}.discovery-grid,.video-layout,.about{grid-template-columns:1fr;gap:25px}.discovery-caption{font-size:1rem}.gallery-item{flex-basis:66%}.gallery-item img{height:145px}.video-layout{padding:20px}.about{padding:25px;border-radius:22px}.roadmap{align-items:start;flex-wrap:wrap}.roadmap .pill{margin-left:0}.footer-inner{flex-direction:column;gap:18px}.feature{padding:23px}.feature .icon{margin-bottom:18px}.search-bar .btn{padding:10px 14px}.video-section{padding-top:0}}
@media(max-width:400px){.grade{flex-direction:column;align-items:flex-start;gap:3px}.grade small{line-height:1.5}.hero-actions .btn{width:100%}.visual-foot{max-width:100%}.visual-badge strong{font-size:1.35rem}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*:before,*:after{animation:none!important;transition:none!important}.motion-ready .reveal{opacity:1;transform:none}}

/* Transparent identity: compact emblem and one-line metallic wordmark. */
html{scroll-padding-top:100px}
.site-header{background:linear-gradient(110deg,#02232f,#083c48);border-bottom:1px solid #51c9cc30;box-shadow:0 6px 24px #001c2915}
.nav{min-height:84px;gap:20px}
.brand-heritage{display:flex;align-items:center;gap:11px;width:auto;max-width:none;flex-shrink:0;position:relative;background:none;border:0;border-radius:0;overflow:visible}
.brand-heritage:after{content:none;animation:none}
.brand-emblem{display:block;position:relative;width:58px;height:58px;flex:none;background:none}
.brand-emblem img{width:100%;height:100%;max-height:none;object-fit:contain}
.brand-emblem svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
.brand-wordmark{display:flex;flex-direction:column;gap:4px;min-width:0}
.brand-title{display:block;white-space:nowrap;font-size:clamp(15px,1.4vw,20px);font-weight:800;line-height:1.4;letter-spacing:0;position:relative;color:#f7e7b5;background:linear-gradient(110deg,#dfb65a 0%,#fff8df 15%,#c7d8e0 27%,#fff 36%,#d8ad51 48%,#fff8df 62%,#d5e8ed 75%,#fff 83%,#ddb45d 100%);background-size:240% 100%;background-clip:text;-webkit-background-clip:text;-webkit-text-fill-color:transparent;animation:metallic-flow 8s ease-in-out infinite;text-shadow:0 1px 8px #dbeeff12}
.brand-title:after{content:attr(data-label);position:absolute;inset:0;white-space:nowrap;background:linear-gradient(110deg,transparent 35%,#fff8c34d 45%,#fff 50%,#ffffff55 55%,transparent 65%);background-size:350% 100%;background-position:150% 0;background-clip:text;-webkit-background-clip:text;color:transparent;-webkit-text-fill-color:transparent;animation:letter-glint 5.6s ease-in-out infinite;pointer-events:none}
.brand-domain{color:#cce7eb;font-size:12px;font-weight:500;line-height:1.4;letter-spacing:.08em}
.site-header .nav-links{gap:18px;color:#e4f3f6;font-size:.8rem}
.site-header .nav-links a:hover{color:#f3d68a}
.site-header .nav-action{background:linear-gradient(120deg,#e6c16c,#fff0b8,#dcb663);color:#15343b;border-color:#f4d47d}
.site-header .menu-toggle{background:#ffffff0c;border-color:#ffffff40;color:#fff}
.site-header .mobile-nav a{color:#e6f3f5;border-color:#ffffff20}
.flag-cloth{transform-box:fill-box;transform-origin:left center;animation:flag-wave 1.9s ease-in-out infinite alternate}
@keyframes metallic-flow{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
@keyframes letter-glint{0%,12%{background-position:150% 0}65%,100%{background-position:-50% 0}}
@keyframes flag-wave{0%{transform:skewY(-3deg) scaleX(.92)}50%{transform:skewY(2deg) scaleX(.98)}100%{transform:skewY(-1deg) scaleX(1)}}
@media(max-width:1199px){.site-header .nav-links,.site-header .nav-action{display:none}.site-header .menu-toggle{display:block}.site-header .mobile-nav.open{display:block}.nav{min-height:80px}.brand-heritage{max-width:calc(100% - 62px)}}
@media(max-width:760px){html{scroll-padding-top:88px}.nav{min-height:74px;gap:8px}.brand-heritage{gap:7px;max-width:calc(100% - 52px)}.brand-emblem{width:44px;height:44px}.brand-title{font-size:clamp(8.5px,2.18vw,16px)}.brand-domain{font-size:clamp(8px,1.8vw,11px);letter-spacing:.035em}.brand-wordmark{gap:3px}.site-header .menu-toggle{flex-shrink:0;width:38px;height:38px}}
@media(prefers-reduced-motion:reduce){.brand-title,.brand-title:after,.flag-cloth{animation:none}.brand-title:after{display:none}}

/* Alternating topic gradients and restrained moving edge highlights. */
.site-header{background:linear-gradient(115deg,#062a46 0%,#09535a 48%,#15376a 100%);border-bottom-color:#70e8d34d}
.site-header:after{content:'';position:absolute;left:0;right:0;bottom:0;height:2px;background:linear-gradient(90deg,transparent 15%,#74f2d8 40%,#fff0be 50%,#72baff 60%,transparent 85%);background-size:240% 100%;animation:theme-streak 10s linear infinite;pointer-events:none}
.hero-shell{background:radial-gradient(ellipse at 85% 35%,#5743a355,transparent 58%),linear-gradient(120deg,#172e56 0%,#16375d 45%,#292c60 100%)}
.hero-shell:before{background:radial-gradient(ellipse at 70% 15%,#7d8eff20,transparent 60%),linear-gradient(90deg,#ffffff05 1px,transparent 1px),linear-gradient(#ffffff05 1px,transparent 1px);background-size:auto,56px 56px,56px 56px}
.hero h1 em{color:#e5ef9a}.hero .eyebrow{color:#c6f1ea}
.section{position:relative;isolation:isolate;border-top:1px solid #ffffff80}
.section>.wrap{position:relative;z-index:1}
.section:before{content:'';position:absolute;inset:0 0 auto;height:2px;background:linear-gradient(90deg,transparent 20%,var(--section-glint,#74cfc6) 45%,#fff 50%,var(--section-glint,#74cfc6) 55%,transparent 80%);background-size:280% 100%;animation:theme-streak 12s linear infinite;opacity:.8;pointer-events:none}
.section:after{content:'';position:absolute;right:-90px;top:40px;width:260px;height:260px;border-radius:50%;background:var(--section-glow,#a1e6db);filter:blur(65px);opacity:.24;pointer-events:none;z-index:0}
#khoi-lop{background:linear-gradient(120deg,#e7faf4 0%,#f5fff9 48%,#e4f3ed 100%);--section-glint:#51b99d;--section-glow:#89dcb4}
#sach{background:linear-gradient(125deg,#edf1ff 0%,#f5f4ff 48%,#e6effa 100%);--section-glint:#8a9de6;--section-glow:#b8a5f2}
#kham-pha{background:linear-gradient(120deg,#0b4656 0%,#125b67 55%,#164668 100%);color:#fff;--section-glint:#85e5e0;--section-glow:#61c0d8}
#kham-pha .eyebrow{color:#a5f1da}#kham-pha .intro{color:#d2e7ed}
#kham-pha .topic-tags span{color:#ecf8fb;border-color:#ffffff40;background:#ffffff0c}
#kham-pha .primary{background:linear-gradient(115deg,#d8f5d7,#9ee8d5);color:#123e4b}
#kham-pha .gallery-item{background:#f5fbfe;color:#174254}
#tien-ich{background:linear-gradient(125deg,#fff3e5 0%,#fff8ef 48%,#fbe9de 100%);--section-glint:#e3b56e;--section-glow:#f4c69b}
#tien-ich .feature{background:linear-gradient(145deg,#fffffff5,#fffaf4);border-color:#e5d9ce;box-shadow:0 9px 28px #875e2c08}
#tien-ich .roadmap{background:linear-gradient(110deg,#f3efff,#eaf0ff);border-color:#d5d9ef}
#video{padding-top:54px;padding-bottom:54px;background:linear-gradient(120deg,#e9edfb,#f4edff 55%,#e7f1fa);--section-glint:#ac99df;--section-glow:#c1a4e6}
#video .video-layout{background:#ffffffdb;border-color:#ffffff;box-shadow:0 12px 36px #514b8110}
#du-an{background:linear-gradient(120deg,#15364e 0%,#184e59 55%,#243857 100%);--section-glint:#a7d9d4;--section-glow:#83bbc2}
#du-an .about{background:transparent;border-radius:0;padding:0}
.custom-section:nth-of-type(even){background:linear-gradient(120deg,#edf5fb,#f4f0fc)}
.custom-section:nth-of-type(odd){background:linear-gradient(120deg,#f2fbf7,#eaf5f3)}
.footer{background:linear-gradient(110deg,#edf4f8,#e3eff1);border-color:#cfdee5}
.footer-identity {
  min-width: 0;
}
.footer-award {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-items: start;
  gap: 14px;
  margin-bottom: 14px;
  max-width: 42rem;
  padding: 14px 16px;
  border: 1px solid #e6d5a4;
  border-left: 4px solid #b77e24;
  border-radius: 14px;
  background: linear-gradient(115deg, #fff4d8, #fffdf7 76%);
}
.footer-award-medal {
  display: grid;
  place-items: center;
  width: 40px;
  aspect-ratio: 1;
  border: 1px solid #c49549;
  border-radius: 50%;
  background: #f4d994;
  box-shadow: inset 0 0 0 3px #fff0c9;
  color: #634011;
  font-size: .95rem;
  font-weight: 800;
}
.footer-award h2 {
  margin: 0 0 4px;
  color: #704510;
  font-size: clamp(1.05rem, 1.6vw, 1.3rem);
  letter-spacing: -.02em;
}
.footer-award p {
  color: #463a27;
  font-size: .8rem;
  line-height: 1.55;
}
.footer-award .footer-award-school {
  margin-top: 5px;
  color: #1c4b54;
  font-weight: 700;
}
.grade,.book,.feature{transition:transform .25s,box-shadow .25s,border-color .25s}
.book:hover,.feature:hover{border-color:#8ebbc1;box-shadow:0 15px 30px #23495c15}
.flag-cloth{animation:flag-wave 1.7s ease-in-out infinite alternate;will-change:transform}
@keyframes flag-wave{0%{transform:skewY(-5deg) scaleX(.9)}35%{transform:skewY(3deg) scaleX(.97)}70%{transform:skewY(-2deg) scaleX(.94)}100%{transform:skewY(4deg) scaleX(1)}}
@keyframes theme-streak{0%{background-position:150% 0}100%{background-position:-130% 0}}
@media(max-width:760px){#video{padding-top:36px;padding-bottom:36px}.section:after{width:170px;height:170px;filter:blur(50px);opacity:.18}}
@media(prefers-reduced-motion:reduce){.section:before,.site-header:after,.flag-cloth{animation:none}.flag-cloth{will-change:auto}}

/* Warm opening scene, transparent flying birds and unobstructed photo captions. */
.hero-shell{background:radial-gradient(ellipse at 90% 15%,#e9d5f373,transparent 55%),linear-gradient(125deg,#fff4e6 0%,#fbe9dc 48%,#f4e4ea 100%);color:#293342}
.hero-shell:before{background:linear-gradient(90deg,#9b708909 1px,transparent 1px),linear-gradient(#9b708909 1px,transparent 1px);background-size:64px 64px}
.hero h1{color:#303547}.hero h1 em{color:#8f4b55}
.hero .eyebrow{color:#78516a}.hero-copy>p{color:#5f5964}
.hero .status-dot{background:#a85e53;box-shadow:0 0 0 5px #ad675317}
.hero .light{background:linear-gradient(115deg,#954f59,#75475f);color:#fff;box-shadow:0 8px 22px #7d435a1c}
.hero .outline{color:#70475b;background:#ffffff55;border-color:#bda2ae}
.hero-note{color:#70616c}
.hero-shell .trust-row{border-color:#cbb4bc80}
.hero-shell .trust-row>:is(div,a){color:#6e5d67}.hero-shell .trust-row strong{color:#44394a}
.hero-shell .trust-row b{color:#87525b;background:#ffffff80;border-color:#d7bdc6}
.trust-row .trust-provinces{border-radius:12px;transition:background .18s,color .18s}
.trust-row .trust-provinces:hover,.trust-row .trust-provinces:focus-visible{background:#e0f1e7}
.trust-row .trust-provinces:focus-visible{outline:2px solid #186e60;outline-offset:4px}
.trust-row .trust-provinces svg{display:block;width:20px;height:20px}
.trust-row b{flex:none}
@media(max-width:460px){.trust-row>:is(div,a){gap:7px}.trust-row b{padding:6px}.trust-row strong{font-size:.76rem}}
.search-bar{padding:5px 6px 5px 10px;min-height:52px;max-width:480px;border:1px solid #d7c3ca;background:#ffffffdf;border-radius:999px;box-shadow:0 6px 20px #6740560a;margin-top:24px}
.search-bar label{color:#8b5867;padding-left:8px;font-size:1.1rem}
.search-bar input{padding:7px 5px;font-size:.83rem}
.search-bar .btn{background:linear-gradient(115deg,#815061,#60485f);min-height:40px;padding:9px 18px;border-radius:999px;font-size:.8rem}
.search-bar:focus-within{outline:2px solid #b17d8d;outline-offset:3px}
.hero-visual{display:flex;flex-direction:column;gap:13px;padding-bottom:0}

.visual-foot{position:static;animation:none;transform:none;box-shadow:none;border:1px solid #ffffff90;background:#ffffff99;backdrop-filter:blur(8px);padding:11px 16px;border-radius:13px;font-size:.76rem;gap:10px;align-self:stretch}
.visual-foot small{font-size:.69rem}.visual-foot span:first-child{font-size:1.2rem}
.visual-badge{top:1px;right:0;background:linear-gradient(130deg,#f6dda8,#fbeecb);color:#65472d;transform:rotate(3deg);padding:10px 14px;border:1px solid #fff3d6}
.visual-badge strong{font-size:1.4rem}


.site-header{isolation:isolate}.site-header>.wrap{position:relative;z-index:2}
.header-flock{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:1}
.flight{position:absolute;left:0;top:10%;width:28px;height:18px;opacity:0;animation:bird-flight 18s linear infinite;filter:drop-shadow(0 0 3px #dbfaff55)}
.flight svg{display:block;width:100%;height:100%}
.flight-1{top:30%;width:22px;animation-delay:-3.5s}.flight-2{top:56%;width:25px;animation-delay:-7s}.flight-3{top:19%;width:18px;animation-delay:-10.5s}.flight-4{top:67%;width:20px;animation-delay:-14s}
.bird-wing{transform-box:fill-box;transform-origin:100% 100%;animation:wing-beat .65s ease-in-out infinite alternate}
.wing-right{transform-origin:0 100%;animation-delay:-.32s}
@keyframes bird-flight{0%{transform:translate(92vw,4px) scale(.7);opacity:0}8%{opacity:.7}70%{opacity:.75}93%{opacity:0}100%{transform:translate(20vw,-9px) scale(.45);opacity:0}}
@keyframes wing-beat{from{transform:scaleY(1) rotate(-8deg)}to{transform:scaleY(.32) rotate(12deg)}}
@media(max-width:760px){.search-bar{max-width:100%}.search-bar .btn{padding:9px 14px}.hero-visual{padding-left:0;padding-right:0;gap:10px}.visual-foot{max-width:none}.visual-badge{right:0}.flight{width:19px}.header-flock{opacity:.6}}
@media(prefers-reduced-motion:reduce){.flight,.bird-wing{animation:none}.header-flock{display:none}}

/* Slow depth-layered flock and a decorative bronze-drum-inspired backdrop. */
.site-header{overflow:visible}
.site-header .nav,.site-header .mobile-nav{position:relative;z-index:2}
.header-drum{position:absolute;left:29px;top:42px;width:330px;height:330px;transform:translate(-50%,-50%);color:#e3bd77;opacity:.105;pointer-events:none;z-index:0}
.header-drum svg{display:block;width:100%;height:100%;animation:drum-turn 180s linear infinite}
@keyframes drum-turn{to{transform:rotate(-360deg)}}
.flight{width:29px;height:20px;--bird-scale:.9;--bird-opacity:.7;animation:bird-depth-flight 62s linear infinite}
.flight-0{top:16%;animation-duration:62s;animation-delay:-8s}
.flight-1{top:37%;width:17px;height:12px;--bird-scale:.6;--bird-opacity:.38;animation-duration:88s;animation-delay:-45s}
.flight-2{top:60%;width:34px;height:23px;--bird-scale:1;--bird-opacity:.8;animation-duration:54s;animation-delay:-24s}
.flight-3{top:12%;width:14px;height:10px;--bird-scale:.52;--bird-opacity:.3;animation-duration:96s;animation-delay:-69s}
.flight-4{top:71%;width:23px;height:16px;--bird-scale:.78;--bird-opacity:.55;animation-duration:74s;animation-delay:-53s}
.bird-wing{animation-duration:1.3s}.flight-1 .bird-wing{animation-duration:1.7s}.flight-2 .bird-wing{animation-duration:1.1s}.flight-3 .bird-wing{animation-duration:1.9s}.flight-4 .bird-wing{animation-duration:1.5s}
.wing-right{animation-delay:-.65s}
@keyframes bird-depth-flight{0%{transform:translate(96vw,5px) scale(var(--bird-scale));opacity:0}8%,78%{opacity:var(--bird-opacity)}94%{opacity:0}100%{transform:translate(13vw,-8px) scale(calc(var(--bird-scale)*.82));opacity:0}}
.hero-title{font-family:'Noto Serif',Georgia,serif;font-weight:600;letter-spacing:-.055em;line-height:1.23}
.hero-title .headline-opening{display:block;font-size:clamp(2.2rem,4.2vw,3.65rem);color:#343645;letter-spacing:-.055em}
.hero-title .headline-accent{display:block;font-size:clamp(2.45rem,4.7vw,4.15rem);font-family:'Noto Serif',Georgia,serif;font-style:italic;font-weight:700;line-height:1.28;padding:5px 2px 12px;color:#8b465a;letter-spacing:-.065em;background:linear-gradient(110deg,#683955,#a9555d,#96612e);background-clip:text;-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.hero-title:after{content:'';display:block;width:74px;height:3px;border-radius:999px;margin-top:7px;background:linear-gradient(90deg,#b8805e,#deb57b,transparent)}
.hero-copy>p{margin-top:24px;line-height:1.85}
.visual-foot{display:none}
.hero .btn,.site-header .nav-action,.discovery-copy .btn{position:relative;isolation:isolate;overflow:hidden;box-shadow:0 7px 18px #3d244c14;transition:transform .25s,box-shadow .25s,filter .25s}
.hero .btn:before,.site-header .nav-action:before,.discovery-copy .btn:before{content:'';position:absolute;top:-40%;bottom:-40%;left:-70%;width:38%;transform:skewX(-22deg);background:linear-gradient(90deg,transparent,#ffffff42,transparent);pointer-events:none;animation:button-glint 9s ease-in-out infinite}
.hero .outline{border-color:#b58f9e;background:linear-gradient(115deg,#ffffffa6,#fff4ed80)}
.btn:hover{filter:brightness(1.045);transform:translateY(-3px);box-shadow:0 13px 25px #4d304c26}
.btn:active{transform:translateY(-1px) scale(.985)}
@keyframes button-glint{0%,65%{left:-70%}88%,100%{left:150%}}
.section:before{height:3px;opacity:.95;animation-duration:16s}
.hero-shell:after{content:'';position:absolute;left:-20%;right:-20%;top:0;height:2px;background:linear-gradient(90deg,transparent,#b68c7733,#fffaf3,#c58a9a55,transparent);background-size:250% 100%;animation:theme-streak 17s linear infinite;pointer-events:none}
.section:after{animation:section-glow-drift 22s ease-in-out infinite alternate}
@keyframes section-glow-drift{from{transform:translate(0,0)}to{transform:translate(-75px,35px)}}
@media(max-width:760px){.header-drum{left:22px;top:37px;width:240px;height:240px;opacity:.09}.hero-title .headline-opening{font-size:clamp(2rem,7vw,3rem)}.hero-title .headline-accent{font-size:clamp(2.15rem,7.9vw,3.4rem)}.hero h1{max-width:none}.flight-2{width:25px}}
@media(prefers-reduced-motion:reduce){.header-drum svg,.flight,.bird-wing,.btn:before,.section:before,.section:after,.hero-shell:after{animation:none!important}.header-flock{display:none}}

/* Museum reference replaces invented drum ornament; birds fly in side profile. */
.header-drum{opacity:.12;mix-blend-mode:screen;color:inherit}
.header-drum img{display:block;width:100%;height:auto;max-width:100%;animation:drum-turn 120s linear infinite;transform-origin:50% 50%}
.bird-profile{transform:rotate(-5deg);transform-origin:30px 25px}
.bird-wing{transform-origin:28px 27px;transform-box:view-box;animation:profile-wing 1.6s ease-in-out infinite}
.wing-far{animation-delay:-.8s;opacity:.68}
.flight-1 .bird-wing{animation-duration:1.95s}.flight-2 .bird-wing{animation-duration:1.45s}.flight-3 .bird-wing{animation-duration:2.2s}.flight-4 .bird-wing{animation-duration:1.8s}
.flight-1 .wing-far{animation-delay:-.97s}.flight-2 .wing-far{animation-delay:-.72s}.flight-3 .wing-far{animation-delay:-1.1s}.flight-4 .wing-far{animation-delay:-.9s}
@keyframes profile-wing{0%,100%{transform:rotate(-8deg) scaleY(.95)}48%{transform:rotate(13deg) scaleY(.24)}72%{transform:rotate(3deg) scaleY(.6)}}
@media(prefers-reduced-motion:reduce){.header-drum img,.bird-wing{animation:none!important}}

/* Original transparent drum decoration; approaching fork-tailed swallow silhouettes. */
.header-drum{color:#e7bf70;opacity:.085;mix-blend-mode:normal;background:none;border:none;box-shadow:none}
.header-drum svg{display:block;width:100%;height:100%;animation:drum-turn 120s linear infinite}
.flight{left:0;top:50%;width:21px;height:15px;color:#fff;filter:none;opacity:0;animation:swallow-arrival 24s linear infinite;--swallow-y:0px;--swallow-size:1}
.flight-0{animation-delay:-3s;--swallow-y:-15px;--swallow-size:.85}
.flight-1{animation-delay:-7.8s;--swallow-y:13px;--swallow-size:.58}
.flight-2{animation-delay:-12.6s;--swallow-y:-5px;--swallow-size:1}
.flight-3{animation-delay:-17.4s;--swallow-y:21px;--swallow-size:.5}
.flight-4{animation-delay:-22.2s;--swallow-y:-22px;--swallow-size:.7}
.swallow-body{transform:rotate(-28deg);transform-origin:32px 22px}
.swallow-wing{transform-box:view-box;transform-origin:32px 23px;animation:swallow-flap .9s ease-in-out infinite}
.swallow-right{animation-delay:-.07s}
.flight-1 .swallow-wing{animation-duration:1.05s}.flight-3 .swallow-wing{animation-duration:1.15s}
@keyframes swallow-arrival{
0%{transform:translate(92vw,calc(var(--swallow-y) + 12px)) scale(calc(var(--swallow-size)*.22));opacity:0}
8%{opacity:.45}
35%{transform:translate(65vw,calc(var(--swallow-y) - 7px)) scale(calc(var(--swallow-size)*.85));opacity:.8}
65%{transform:translate(37vw,calc(var(--swallow-y) + 5px)) scale(var(--swallow-size));opacity:.8}
90%{transform:translate(15vw,calc(var(--swallow-y)*.4 - 12px)) scale(calc(var(--swallow-size)*.35));opacity:.35}
100%{transform:translate(8vw,-14px) scale(.08);opacity:0}}
@keyframes swallow-flap{0%,100%{transform:scaleY(.95)}44%{transform:scaleY(.16)}70%{transform:scaleY(.7)}}
@media(max-width:760px){.flight{width:16px;height:12px}.header-drum{opacity:.07}}
@media(prefers-reduced-motion:reduce){.flight,.swallow-wing,.header-drum svg{animation:none!important}.header-flock{display:none}}

/* Sky atmosphere sits below all interactive header content. */
.site-header{background:linear-gradient(115deg,#12394e,#1a5c68 52%,#254e73)}
.banner-sky{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:0}
.sky-cloud{position:absolute;inset:-60% -20%;opacity:.13;filter:blur(7px);background:radial-gradient(ellipse 160px 32px at 20% 50%,#e5f3ef 15%,transparent 75%),radial-gradient(ellipse 210px 40px at 55% 40%,#dce8ed 15%,transparent 75%),radial-gradient(ellipse 180px 30px at 85% 65%,#c5d9e4 15%,transparent 75%);animation:cloud-drift 80s ease-in-out infinite alternate}
.cloud-back{opacity:.08;animation-duration:110s;animation-delay:-40s;transform:scale(1.4)}
.sky-sun{position:absolute;inset:-150px 10% -150px 40%;background:radial-gradient(ellipse at 60% 35%,#ffedaf35,transparent 57%);opacity:.7;animation:sun-breathe 18s ease-in-out infinite alternate}
.banner-bamboo{position:absolute;right:0;bottom:-20px;width:210px;height:170px;color:#c1dfce;opacity:.16;pointer-events:none;z-index:0;transform-origin:bottom right;animation:bamboo-sway 12s ease-in-out infinite alternate}
@keyframes cloud-drift{from{translate:8% 3px}to{translate:-14% -4px}}
@keyframes sun-breathe{from{opacity:.35}to{opacity:.8}}
@keyframes bamboo-sway{from{transform:rotate(-2deg)}to{transform:rotate(2deg)}}
.flag-cloth{animation:none!important;transform:none!important;will-change:auto}
.swallow-wing{animation:none!important;transform:none!important}
.swallow-body{animation:swallow-body-beat .85s ease-in-out infinite}
@keyframes swallow-body-beat{0%,100%{transform:rotate(-28deg) translateY(0)}48%{transform:rotate(-25deg) translateY(1.3px)}}
.flight{animation-duration:21s;animation-timing-function:linear}
.flight-1{animation-duration:25s}.flight-2{animation-duration:19s}.flight-3{animation-duration:28s}.flight-4{animation-duration:23s}
@media(max-width:760px){.banner-bamboo{width:140px;opacity:.12}.sky-cloud{filter:blur(5px)}}
@media(prefers-reduced-motion:reduce){.sky-cloud,.sky-sun,.banner-bamboo,.swallow-body{animation:none!important}}

/* Natural bamboo cutout on the existing gradient; no cloud or sunlight layers. */
.banner-bamboo.bamboo-natural{position:absolute;right:0;top:0;bottom:auto;width:270px;height:100%;object-fit:cover;object-position:right 35%;opacity:.14;pointer-events:none;z-index:0;animation:none;transform:none;filter:saturate(.8)}
@media(max-width:760px){.banner-bamboo.bamboo-natural{width:155px;opacity:.1;object-position:right 35%}}
.hero .heritage-visual{
  display:grid;align-self:start;position:relative;isolation:isolate;
  width:100%;max-width:none;min-width:0;aspect-ratio:16/9;margin:0;padding:0
}
.heritage-slide{
  grid-area:1/1;width:100%;height:100%;min-width:0;min-height:0;
  object-fit:contain;object-position:center;opacity:0;transition:opacity 650ms ease-in-out
}
.heritage-slide.is-active{opacity:1}
@media(prefers-reduced-motion:reduce){.heritage-slide{transition:none}}
@media(max-width:760px){.hero .heritage-visual{max-width:540px;margin-inline:auto}}
</style>
<link rel="stylesheet" href="/assets/css/civil-nav.css?v=20261128-2"><style>
.collection-shelves{display:grid;gap:30px}.collection-shelf[hidden]{display:none}.collection-shelf h3{display:flex;align-items:center;gap:12px;margin:0 0 18px;font-size:1.2rem}.collection-shelf h3 small{font-size:.72rem;color:var(--muted);font-weight:500}.collection-shelf .grades{grid-template-columns:repeat(5,minmax(0,1fr));gap:18px}.collection-shelf .collection-grade{display:flex;flex-direction:column;align-items:stretch;text-align:center;padding:14px;gap:15px;min-width:0;border-radius:20px;perspective:800px}.collection-shelf .collection-grade[hidden]{display:none}.collection-cover{width:100%;aspect-ratio:3/4;border-radius:5px 11px 11px 5px;overflow:hidden;box-shadow:5px 6px 0 #c5d4d6,8px 12px 18px #123c4226;transition:transform .3s ease,box-shadow .3s ease;background:#eaf1f3}.collection-cover img{width:100%;height:100%;object-fit:contain}.collection-grade:hover .collection-cover,.collection-grade:focus-visible .collection-cover{transform:rotateY(-8deg) translateY(-5px);box-shadow:8px 10px 0 #c5d4d6,12px 18px 25px #123c4233}.collection-grade span{font-size:1rem}.collection-grade small{font-size:.72rem}.utility-links{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}.utility-links a{border:1px solid var(--line);background:white;padding:10px 14px;border-radius:12px;font-size:.8rem;font-weight:600;color:var(--teal)}.utility-links a:hover{background:#e9f5ef}.hero .hero-title{font-size:clamp(1.8rem,3.4vw,3.2rem);line-height:1.22}.hero .hero-title span,.hero .hero-title em{display:block}.grades-section{padding-top:42px}.grades-section .head{margin-bottom:14px}@media(max-width:800px){.collection-shelf .grades{grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}}@media(max-width:480px){.collection-shelf .grades{grid-template-columns:repeat(2,minmax(0,1fr))}.collection-shelf .collection-grade{padding:10px}}@media(prefers-reduced-motion:reduce){.collection-cover{transition:none}.collection-grade:hover .collection-cover{transform:none}}
</style><style>
/* Compact editorial homepage */
.hero-shell{background:radial-gradient(ellipse at 85% 10%,#d9eee4,transparent 58%),linear-gradient(125deg,#fffaf0,#f5f8f3);color:#173b3a}
.hero{
  --hero-columns:minmax(0,1.08fr) minmax(0,1fr);
  --hero-column-gap:clamp(22px,4vw,56px);
  grid-template-columns:var(--hero-columns);
  column-gap:var(--hero-column-gap);
  row-gap:clamp(15px,2.2vw,31px);
  padding:clamp(14px,1.4vw,22px) 0 clamp(14px,1.2vw,18px);
  align-items:start
}
.hero-intro{grid-column:1/-1;min-width:0;container-type:inline-size}
.hero-copy{min-width:0;container-type:inline-size}
.hero .hero-title{display:flex;align-items:baseline;gap:.34em}
.hero .hero-title::after{display:none}
.hero-title .headline-opening,.hero-title .headline-accent{white-space:nowrap}
.hero-title .headline-opening{
  font:800 min(2.25vw,2.8rem)/1.25 'Be Vietnam Pro',system-ui,sans-serif;
  font-size:min(2.85cqi,3.05rem);letter-spacing:-.05em;color:#123c37
}
.hero-title .headline-accent{
  font-size:min(2.65vw,3.3rem);font-size:min(3.1cqi,4.1rem);
  letter-spacing:-.045em;line-height:1.2;padding:0 0 .13em;
  background:linear-gradient(105deg,#075d4d 15%,#286651 60%,#77551e 97%);
  background-clip:text;-webkit-background-clip:text;-webkit-text-fill-color:transparent
}
.hero-highlights h2{
  margin-bottom:14px;color:#183d36;font-size:clamp(1rem,5.25cqi,2rem);
  font-weight:800;line-height:1.22;letter-spacing:-.045em;white-space:nowrap
}
.hero-highlights h2 span{
  display:inline-block;color:#a71e30;font:italic 700 1.31em/1.28 'Noto Serif',Georgia,serif;letter-spacing:-.048em;
  padding-block-end:.07em
}
.hero-highlights h2::after{
  content:'';display:block;width:68px;height:3px;margin-top:8px;border-radius:3px;background:linear-gradient(90deg,#a46a31,#e2bf83,transparent)
}
@supports (background-clip:text){
  @media(prefers-reduced-motion:no-preference){
    .hero-highlights h2 span{
      background-image:linear-gradient(105deg,#a71e30 41%,#c83a38 46%,#f39a77 50%,#c83a38 54%,#a71e30 59%);
      background-size:260% 100%;background-position:100% 0;background-clip:text;color:transparent;
      animation:hero-highlight-shine 2.4s ease-in-out 2
    }
  }
}
@keyframes hero-highlight-shine{0%,15%{background-position:100% 0}78%,100%{background-position:0 0}}
.hero-highlights-graphic{display:none;width:100%;height:auto}
@container (min-width:460px){
  .hero-highlights.has-graphic .hero-highlights-graphic{display:block}
  .hero-highlights.has-graphic .hero-highlights-copy{
    position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;
    clip-path:inset(50%);white-space:nowrap;border:0
  }
}
.hero-highlights ul{display:grid;gap:7px;list-style:none;margin:0;padding:0}
.hero-feature{
  --feature-ink:#176852;--feature-tint:#e0f1e8;
  display:grid;grid-template-columns:30px minmax(0,1fr);align-items:center;gap:10px;
  color:#23433b;font-size:clamp(.82rem,2.58cqi,1.04rem);font-weight:650;line-height:1.45
}
.hero-feature:first-child{color:#124a3e;font-weight:800}
.hero-feature:first-child .hero-feature-icon{background:#196c56;color:#fff}
.hero-feature--media,.hero-feature--tools{--feature-ink:#815520;--feature-tint:#f9edda}
.hero-feature--practice{--feature-ink:#315372;--feature-tint:#e6f0f8}
.hero-feature--create,.hero-feature--ai{--feature-ink:#694889;--feature-tint:#f0e9f8}
.hero-feature-icon{display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:var(--feature-tint);color:var(--feature-ink)}
.hero-feature-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.75;stroke-linecap:round;stroke-linejoin:round}
.hero-feature-tail{white-space:nowrap}
.hero-feature-new{
  position:relative;top:-4px;display:inline-block;vertical-align:super;margin-inline-start:4px;padding:2px 4px;
  border-radius:4px;background:#a3491d;color:#fff;font-size:.55rem;font-weight:800;line-height:1.05;letter-spacing:.075em
}
@media(prefers-reduced-motion:no-preference){
  .hero-feature-new{animation:hero-new-pulse 1.5s ease-in-out 3}
}
@keyframes hero-new-pulse{0%,100%{opacity:1}50%{opacity:.58;box-shadow:0 0 8px #e89754a0}}
@media(max-width:760px){
  .hero{--hero-columns:minmax(0,1fr)}
  .hero .hero-title{flex-direction:column;align-items:flex-start;gap:5px}
  .hero-title .headline-opening{font-size:min(4.9cqi,2.8rem)}
  .hero-title .headline-accent{font-size:min(6.55cqi,3.3rem)}
}
.hero .eyebrow{color:#49766b}.hero .light{background:linear-gradient(115deg,#0c675b,#238577)}.hero .outline{color:#17685c;border-color:#a8c9bc;background:#ffffffa6}
.hero-actions{margin-top:0;gap:10px}.hero-note{margin-top:12px}
@media(min-width:1200px){.hero-actions .btn{padding-inline:12px;font-size:.84rem;white-space:nowrap}}
.hero-actions .btn.hero-create{color:#402d13;background:linear-gradient(118deg,#ffeab5,#efba53);border-color:#e1aa41;box-shadow:0 7px 19px #8f531f29}
.hero-create svg{width:18px;height:18px;flex:none;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.hero-search{align-self:start;justify-self:center;width:100%;max-width:510px;margin:0}
.hero-search-icon{display:grid;place-items:center;padding-inline-start:8px;color:#8b5867;font-size:1.1rem}
@media(max-width:760px){.hero-actions-group{grid-row:3}.hero-search{max-width:540px}}
.section{padding:clamp(28px,4vw,48px) 0}.head{margin-bottom:20px}.head h2{font-size:clamp(1.5rem,2.6vw,2.2rem)}
.collection-shelves{gap:16px}.collection-shelf{padding:18px;border:1px solid #dce8df;border-radius:20px;background:linear-gradient(145deg,#fff,#f5faf6);box-shadow:0 5px 18px #143e3310}
.collection-shelf h3{margin-bottom:12px;color:#205e51}.collection-shelf .grades{gap:12px}
.home-tools{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.home-tool{display:flex;align-items:center;gap:14px;padding:17px;border:1px solid #dce8e2;border-radius:18px;background:#fff;color:#23483f;text-decoration:none;transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease;min-width:0}.home-tool:hover,.home-tool:focus-visible{transform:translateY(-4px);box-shadow:0 12px 26px #164c3820;border-color:#8bbba9}.home-tool-icon{width:48px;height:48px;flex:0 0 48px;display:grid;place-items:center;border-radius:14px;background:#e5f4eb;color:#16725c}.home-tool-icon svg{width:26px;height:26px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.home-tool strong{display:block;font-size:1rem}.home-tool small{display:block;font-size:.8rem;color:#526b64;line-height:1.4;margin-top:3px}.home-tool:first-child{background:linear-gradient(135deg,#e6f7ee,#fff);border-color:#a8d4c1}.home-tool:nth-child(2n) .home-tool-icon{background:#e9effa;color:#395e91}.home-tool:nth-child(3n) .home-tool-icon{background:#fff0d9;color:#9b692c}
@media(max-width:760px){.hero{grid-template-columns:minmax(0,1fr);padding-block:14px;gap:20px}.home-tools{grid-template-columns:repeat(2,minmax(0,1fr))}.home-tool{padding:12px;gap:9px}.home-tool-icon{width:36px;height:36px;flex-basis:36px}.home-tool-icon svg{width:22px;height:22px}.collection-shelf{padding:12px}}
@media(max-width:420px){.home-tools{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.home-tool{transition:none}.home-tool:hover{transform:none}}
</style></head>
<body>
<a class="skip" href="#noi-dung">Đến nội dung chính</a>
<?php require_once (is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php'); gddp_header(); ?>
<main id="noi-dung">
<div class="hero-shell"><div class="wrap"><section class="hero" aria-labelledby="hero-title">
<div class="hero-intro">
  <span class="eyebrow"><i class="status-dot" aria-hidden="true"></i>Không gian học liệu số · Tuyên Quang</span>
  <h1 id="hero-title" class="hero-title">
    <span class="headline-opening">Bộ học liệu số giáo dục địa phương</span>
    <em class="headline-accent">tỉnh Tuyên Quang hợp nhất</em>
  </h1>
</div>
<div class="hero-copy">
<section class="hero-highlights" aria-labelledby="hero-highlights-title">
  <img class="hero-highlights-graphic" src="/assets/img/hoc-tat-ca-trong-mot.webp" width="1280" height="680" alt="" decoding="async">
  <div class="hero-highlights-copy">
    <h2 id="hero-highlights-title">Học <span>tất cả trong một</span></h2>
    <ul>
      <li class="hero-feature">
        <span class="hero-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h4a4 4 0 0 1 4 4v6a4 4 0 0 0 4 4h4m-4-4 4 4-4 4M4 19h4a4 4 0 0 0 4-4V9a4 4 0 0 1 4-4h4m-4-4 4 4-4 4"/></svg></span>
        <span>Hợp nhất chủ đề và địa danh hành chính sau sáp <span class="hero-feature-tail">nhập<sup class="hero-feature-new" lang="en">NEW</sup></span></span>
      </li>
      <li class="hero-feature hero-feature--media">
        <span class="hero-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x='3' y='3' width='18' height='18' rx='3'/><circle cx='8' cy='8' r='2'/><path d='m3 17 6-6 4 4 3-3 5 5'/></svg></span>
        <span>Nội dung đa phương tiện, cập nhật</span>
      </li>
      <li class="hero-feature hero-feature--create">
        <span class="hero-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6M8 9h4m-4 4h3m-3 4h5m5-14v6m-3-3h6"/></svg></span>
        <span>Tạo nội dung học chủ đề bất kỳ</span>
      </li>
      <li class="hero-feature hero-feature--practice">
        <span class="hero-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4v2h6V4m-6 9 2 2 4-4"/></svg></span>
        <span>Luyện tập, củng cố linh hoạt</span>
      </li>
      <li class="hero-feature hero-feature--map">
        <span class="hero-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d='m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15'/></svg></span>
        <span>Tra cứu bản đồ thuận tiện</span>
      </li>
      <li class="hero-feature hero-feature--ai">
        <span class="hero-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x='4' y='6' width='16' height='14' rx='4'/><path d='M12 2v4M8 12h.01M16 12h.01M9 16h6'/></svg></span>
        <span>Trợ lý AI tiện lợi</span>
      </li>
      <li class="hero-feature hero-feature--tools">
        <span class="hero-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M17.5 14v7M14 17.5h7"/></svg></span>
        <span>Tiện ích học tập thú vị.</span>
      </li>
    </ul>
  </div>
</section>
</div>
<?php $heritageFile=null; $heritageRoots=[__DIR__.'/assets/img',dirname(__DIR__).'/assets/img']; if(!empty($_SERVER['DOCUMENT_ROOT']))$heritageRoots[]=rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/assets/img'; foreach(['heritage-hero.webp','heritage-hero.gif','heritage-hero.png'] as $candidate){foreach($heritageRoots as $dir){if(is_file($dir.'/'.$candidate)&&is_readable($dir.'/'.$candidate)){$heritageFile='/assets/img/'.$candidate.'?v='.filemtime($dir.'/'.$candidate);break 2;}}} ?>
<div class="hero-visual heritage-visual" role="group" aria-label="Hình ảnh Tuyên Quang">
  <img class="heritage-slide is-active" src="<?= e($heritageFile ?? $frames[0][0]) ?>" alt="<?= e($heritageFile ? 'Cây đa, mái đình và cột cờ Lũng Cú' : ($frames[0][2] ?? $frames[0][1] ?? 'Cảnh quan Tuyên Quang')) ?>" width="1280" height="720" fetchpriority="high">
  <img class="heritage-slide" src="/assets/img/hero-ban-do-tuyen-quang.webp" alt="Hai bạn trẻ giới thiệu bản đồ tỉnh Tuyên Quang" width="1280" height="720" aria-hidden="true" decoding="async">
  <img class="heritage-slide" src="/assets/img/hero-van-hoa-tuyen-quang.webp" alt="Trang phục và nhạc cụ truyền thống bên cây hoa đào" width="1280" height="720" aria-hidden="true" decoding="async">
</div>
<div class="hero-actions-group">
<div class="hero-actions"><a class="btn light" href="#khoi-lop">Khám phá học liệu số <span aria-hidden="true">↗</span></a><a class="btn outline" href="/thu-vien.php">Vào thư viện →</a><a class="btn hero-create" href="/tao-bai-hoc.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6M8 9h4m-4 4h3m-3 4h5m5-14v6m-3-3h6"/></svg>Tạo nội dung chủ đề tuỳ ý</a></div>
<div class="hero-note"><span aria-hidden="true">▣</span>Mở trang sách · Chạm miền di sản</div>
</div>
<form class="search-bar hero-search" role="search" aria-label="Tìm trong học liệu hợp nhất" action="/thu-vien.php" method="get">
  <span class="hero-search-icon" aria-hidden="true">⌕</span>
  <input id="book-search" type="search" name="q" maxlength="120" placeholder="Tìm tên bài, chủ đề hoặc lớp…" aria-label="Tên bài, chủ đề hoặc lớp">
  <button class="btn primary" type="submit">Tìm kiếm</button>
</form>
</section><div class="trust-row"><div><b aria-hidden="true">12</b><span><strong>Từ lớp 1 đến lớp 12</strong>Lựa chọn theo cấp học</span></div><div><b aria-hidden="true">▤</b><span><strong><?= $bookCount ?> bộ học liệu trong thư viện</strong>Nội dung tổng hợp theo lớp</span></div><div><b aria-hidden="true">↗</b><span><strong>Kết nối hai bộ tài liệu nguồn</strong>Hà Giang cũ &amp; Tuyên Quang cũ</span></div><a class="trust-provinces" href="/tinh-thanh.php"><b aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Zm6-3v15m6-12v15"/></svg></b><span><strong>Xem các tỉnh, thành phố khác</strong>Tra cứu 34 địa phương</span></a></div></div></div>
<section class="section grades-section" id="khoi-lop"><div class="wrap"><div class="head reveal"><div><span class="eyebrow">Bắt đầu hành trình</span><h2>Bộ học liệu số lớp 1–12</h2><p class="intro">Chọn cấp học và khối lớp để mở học liệu tổng hợp, mục lục bài học và nội dung đối chiếu.</p></div><a href="/thu-vien.php" class="text-link">Toàn bộ thư viện ↗</a></div>
<div class="level-tabs" role="group" aria-label="Lọc khối lớp theo cấp học"><button class="level-tab" data-filter="all" aria-pressed="true">Tất cả</button><button class="level-tab" data-filter="th" aria-pressed="false">Tiểu học · 1–5</button><button class="level-tab" data-filter="thcs" aria-pressed="false">THCS · 6–9</button><button class="level-tab" data-filter="thpt" aria-pressed="false">THPT · 10–12</button></div>
<div class="collection-shelves"><?php foreach(['th'=>['Tiểu học',1,5],'thcs'=>['Trung học cơ sở',6,9],'thpt'=>['Trung học phổ thông',10,12]] as $level=>$group): ?><div class="collection-shelf" data-shelf="<?= e($level) ?>"><h3><?= e($group[0]) ?> <small>Lớp <?= $group[1] ?>–<?= $group[2] ?></small></h3><div class="grades"><?php for($i=$group[1];$i<=$group[2];$i++): ?><a class="grade collection-grade" data-level="<?= e($level) ?>" href="/thu-vien.php?lop=<?= $i ?>" aria-label="Học liệu số Giáo dục địa phương lớp <?= $i ?>"><div class="collection-cover"><img src="<?= e(gddp_compilation_cover($i)) ?>" alt="" width="900" height="1200" loading="lazy"></div><span>Lớp <?= $i ?><small>Truy cập học liệu →</small></span></a><?php endfor; ?></div></div><?php endforeach; ?></div></div></section>
<section class="section" id="sach"><div class="wrap"><div class="head reveal"><div><span class="eyebrow">Tủ sách quê hương</span><h2>Học liệu mới cập nhật</h2><p class="intro">Nội dung tổng hợp mới cập nhật trong thư viện. Xem nguồn và trạng thái đối chiếu của từng bài trước khi sử dụng.</p></div><a class="text-link" href="/thu-vien.php">Xem tất cả sách ↗</a></div>
<div class="books"><?php foreach($books as $book): ?><a class="book reveal" href="/thu-vien.php?lop=<?= (int)$book['grade_id'] ?>"><div class="book-cover"><?php if(!empty($book['cover_image'])): ?><img src="<?= e($book['cover_image']) ?>" alt="Bìa <?= e($book['title']) ?>" width="102" height="142" loading="lazy"><?php else: ?><span>GIÁO DỤC<br>ĐỊA PHƯƠNG<br><br><?= e($book['grade_label'] ?? '') ?></span><?php endif; ?></div><div class="book-info"><span class="tag"><?= $book['source_type']==='nguon'?'Tài liệu nguồn':'Nội dung tổng hợp (Tham khảo)' ?></span><h3><?= e($book['title']) ?></h3><p><?= e($book['grade_label'] ?? '') ?> · Đọc trực tuyến</p><span class="read">Mở sách →</span></div></a><?php endforeach; ?><?php if(!$books): ?><div class="empty">Sách đang được chuẩn bị. Bạn có thể chọn lớp trong thư viện để xem các bản scan tài liệu nguồn.</div><?php endif; ?></div></div></section>
<section class="section discovery" id="kham-pha"><div class="wrap"><div class="discovery-grid"><a class="discovery-card reveal" href="/bo-suu-tap.php"><img src="<?= e($frames[0][0]) ?>" alt="<?= e($frames[0][2] ?? $frames[0][1] ?? 'Cảnh quan địa phương') ?>" width="720" height="460" loading="lazy"><span class="discovery-caption">Quê hương hiện lên<br>qua những góc nhìn.</span></a><div class="discovery-copy reveal"><span class="eyebrow">Từ trang sách đến cuộc sống</span><h2>Hiểu nơi mình sống.<br>Yêu điều mình biết.</h2><p class="intro">Tra cứu địa điểm trên bản đồ và mở những bài học liên quan. Kết nối kiến thức trong sách với cảnh quan, lịch sử và văn hóa quê hương.</p><div class="topic-tags"><span>Lịch sử</span><span>Văn hóa</span><span>Thiên nhiên</span><span>Con người</span></div><a class="btn primary" href="/ban-do.php">Mở bản đồ tra cứu</a><a class="btn secondary" href="/nep-song-van-minh.php">Xây dựng nếp sống văn minh</a></div></div>
<div class="gallery-strip" aria-label="Hình ảnh địa phương"><?php foreach(array_slice($frames,1,4) as $frame): ?><a class="gallery-item" href="/bo-suu-tap.php"><img src="<?= e($frame[0]) ?>" alt="<?= e($frame[2] ?? $frame[1] ?? '') ?>" width="300" height="180" loading="lazy"><span><?= e($frame[1] ?? 'Hình ảnh địa phương') ?></span></a><?php endforeach; ?></div></div></section>
<section class="section" id="tien-ich"><div class="wrap"><div class="head reveal"><div><span class="eyebrow">Học tập trong không gian số</span><h2>Tiện ích học tập</h2><p class="intro">Truy cập độc lập hoặc khai thác học liệu bổ sung ngay trong bài học tương ứng.</p></div></div><div class="features">
<article class="feature reveal"><div class="icon" aria-hidden="true">📚</div><h3>Sách điện tử theo lớp</h3><p>Mục lục theo bài, nội dung tổng hợp (Tham khảo) và các bản scan tài liệu gốc để tham khảo, đối chiếu.</p><a href="/thu-vien.php">Tìm sách của bạn →</a></article>
<article class="feature reveal"><div class="icon" aria-hidden="true">🧭</div><h3>Hình ảnh &amp; địa điểm</h3><p>Xem bộ sưu tập ảnh; tìm hiểu vị trí của các địa điểm được gắn với bài học.</p><a href="/bo-suu-tap.php">Mở bộ sưu tập →</a></article>
<article class="feature reveal"><div class="icon" aria-hidden="true">💡</div><h3>Câu hỏi theo bài</h3><p>Củng cố kiến thức bằng câu hỏi và trắc nghiệm ở những bài đã có học liệu luyện tập.</p><a href="/thu-vien.php">Chọn sách để luyện tập →</a></article></div>
<nav class="home-tools" aria-label="Tiện ích học tập"><a class="home-tool" href="/tro-ly-ai.php"><span class="home-tool-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x='4' y='6' width='16' height='14' rx='4'/><path d='M12 2v4M8 12h.01M16 12h.01M9 16h6'/></svg></span><span><strong>Trợ lý AI</strong><small>Hỏi đáp, tra cứu có nguồn</small></span></a><a class="home-tool" href="/ban-do.php"><span class="home-tool-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d='m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15'/></svg></span><span><strong>Bản đồ số</strong><small>Khám phá địa danh</small></span></a><a class="home-tool" href="/bo-suu-tap.php"><span class="home-tool-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x='3' y='3' width='18' height='18' rx='3'/><circle cx='8' cy='8' r='2'/><path d='m3 17 6-6 4 4 3-3 5 5'/></svg></span><span><strong>Hình ảnh và tư liệu</strong><small>Di sản, cảnh quan quê hương</small></span></a><a class="home-tool" href="/bai-hoc-so.php"><span class="home-tool-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x='3' y='4' width='18' height='14' rx='2'/><path d='M8 22h8M12 18v4m-2-14 5 3-5 3z'/></svg></span><span><strong>Bài học số</strong><small>Học tập tương tác</small></span></a><a class="home-tool" href="/tham-khao-html.php"><span class="home-tool-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d='M12 5c-3-2-6-2-9-1v15c3-1 6-1 9 1 3-2 6-2 9-1V4c-3-1-6-1-9 1zm0 0v15'/></svg></span><span><strong>Tài liệu gốc</strong><small>Tra cứu và đối chiếu</small></span></a><a class="home-tool" href="/nep-song-van-minh.php"><span class="home-tool-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d='M20 4C8 3 3 8 5 16c8 3 15-2 15-12ZM4 21 15 10'/></svg></span><span><strong>Nếp sống văn minh</strong><small>Gìn giữ giá trị tốt đẹp</small></span></a></nav><div class="roadmap"><b aria-hidden="true">✦</b><p><strong>Tiếp tục phát triển: trò chơi học tập &amp; trợ lý AI.</strong><br>Định hướng hỗ trợ tìm hiểu kiến thức có dẫn nguồn, phân biệt nội dung sách và phần tham khảo bổ sung.</p><span class="pill">Định hướng dự án</span></div></div></section>
<?php if($videoUrl): ?><section class="section video-section" id="video"><div class="wrap"><div class="video-layout reveal"><div><span class="eyebrow">Học liệu đa phương tiện</span><h2>Thêm một cách<br>khám phá quê hương.</h2><p class="intro"><?= e($video['subtitle'] ?: 'Video giới thiệu được tuyển chọn để bổ sung góc nhìn trực quan cho việc học tập.') ?></p></div><div class="video-box"><iframe src="<?= e($videoUrl) ?>" title="<?= e($video['title'] ?: 'Video giới thiệu địa phương') ?>" loading="lazy" allowfullscreen allow="encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin"></iframe></div></div></div></section><?php endif; ?>
<section class="section" id="du-an"><div class="wrap"><div class="about reveal"><div><span class="eyebrow">Về dự án</span><h2>Kết nối tri thức.<br>Gìn giữ giá trị quê hương.</h2><p>Dự án sách điện tử Giáo dục địa phương Tuyên Quang hướng tới tổ chức học liệu lớp 1–12 từ hai bộ tài liệu Hà Giang cũ và Tuyên Quang cũ, phục vụ việc dạy và học trong bối cảnh mới.</p></div><div class="steps"><div class="step"><b>01</b><div><strong>Tài liệu gốc là nền tảng</strong><span>Lưu giữ bản nguồn để đối chiếu; không tự ý cắt, thêm hoặc suy diễn kiến thức.</span></div></div><div class="step"><b>02</b><div><strong>Hợp nhất có kiểm chứng</strong><span>Nhóm chủ đề liên quan, rà soát địa danh và ghi nhận các nội dung cần kiểm tra trước khi sử dụng.</span></div></div><div class="step"><b>03</b><div><strong>Học liệu bổ sung có phân biệt</strong><span>Ảnh, video, bản đồ và câu hỏi hỗ trợ học tập được tách rõ với nội dung nguyên bản.</span></div></div></div></div></div></section>
<?php foreach($byType['html'] ?? [] as $custom): ?><section class="section custom-section"><div class="wrap"><?= $custom['body'] /* Content authored by administrators. */ ?></div></section><?php endforeach; ?>
</main>
<footer class="footer">
  <div class="wrap footer-inner">
    <div class="footer-identity">
      <section class="footer-award" aria-labelledby="footer-award-title">
        <span class="footer-award-medal" aria-hidden="true">II</span>
        <div>
          <h2 id="footer-award-title">Dự án đạt Giải Nhì</h2>
          <p>Cuộc thi khoa học kỹ thuật cấp tỉnh dành cho học sinh trung học, năm học 2026–2027.</p>
          <p class="footer-award-school">Đơn vị: Trường PTDTNT THCS&amp;THPT Xín Mần, Tuyên Quang</p>
        </div>
      </section>
      <strong>Giáo dục địa phương · Tuyên Quang</strong>
      <small>© <?= date('Y') ?> Giaoducdiaphuong.com · Kết nối tri thức quê hương.</small>
      <small>Ảnh minh họa: Pixabay, Wikimedia Commons. Họa tiết nền cách điệu từ mỹ thuật trống đồng Đông Sơn.</small>
    </div>
    <div class="footer-links">
      <a href="/thu-vien.php">Thư viện</a>
      <a href="/khao-sat.php">Khảo sát – Góp ý</a>
      <a href="#du-an">Về dự án</a>
      <a href="/admin/">Quản trị</a>
      <a href="#noi-dung">Về đầu trang ↑</a>
    </div>
  </div>
</footer>
<script>
(()=>{
const highlightsImage=document.querySelector('.hero-highlights-graphic');
function showHighlightsImage(){
  if(highlightsImage.naturalWidth>0)highlightsImage.closest('.hero-highlights').classList.add('has-graphic');
}
if(highlightsImage.complete)showHighlightsImage();
else highlightsImage.addEventListener('load',showHighlightsImage,{once:true});
const menu=document.getElementById('menuBtn'),nav=document.getElementById('mobileNav');
function closeMenu(){nav.classList.remove('open');menu.setAttribute('aria-expanded','false');menu.setAttribute('aria-label','Mở menu')}
menu.addEventListener('click',()=>{const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));menu.setAttribute('aria-label',open?'Đóng menu':'Mở menu')});
nav.addEventListener('click',e=>{if(e.target.closest('a'))closeMenu()});document.addEventListener('keydown',e=>{if(e.key==='Escape'){closeMenu()}});
document.querySelectorAll('.level-tab').forEach(btn=>btn.addEventListener('click',()=>{document.querySelectorAll('.level-tab').forEach(b=>b.setAttribute('aria-pressed',String(b===btn)));document.querySelectorAll('.grade').forEach(g=>g.hidden=btn.dataset.filter!=='all'&&g.dataset.level!==btn.dataset.filter);document.querySelectorAll('[data-shelf]').forEach(g=>g.hidden=btn.dataset.filter!=='all'&&g.dataset.shelf!==btn.dataset.filter)}));
const reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
const slides=[...document.querySelectorAll('.heritage-slide')];
let activeSlide=0, slideTimer;
function advanceSlide(){
  if(reduced.matches||document.hidden)return;
  for(let step=1;step<slides.length;step++){
    const next=(activeSlide+step)%slides.length;
    if(!slides[next].complete||!slides[next].naturalWidth)continue;
    slides[activeSlide].classList.remove('is-active');
    slides[activeSlide].setAttribute('aria-hidden','true');
    slides[next].classList.add('is-active');
    slides[next].removeAttribute('aria-hidden');
    activeSlide=next;
    break;
  }
}
function scheduleSlides(){
  clearInterval(slideTimer);
  if(!reduced.matches&&!document.hidden&&slides.length>1)slideTimer=setInterval(advanceSlide,3000);
}
document.addEventListener('visibilitychange',scheduleSlides);
reduced.addEventListener('change',scheduleSlides);
scheduleSlides();
if('IntersectionObserver'in window&&!reduced.matches){document.documentElement.classList.add('motion-ready');const observer=new IntersectionObserver(items=>items.forEach(item=>{if(item.isIntersecting){item.target.classList.add('visible');observer.unobserve(item.target)}}),{threshold:.08});document.querySelectorAll('.reveal').forEach(el=>observer.observe(el))}
})();
</script>
<script>
(()=>{const mq=matchMedia('(prefers-reduced-motion: reduce)');function sync(){document.querySelectorAll('.animated-flag,.header-flock svg').forEach(svg=>{if(typeof svg.pauseAnimations==='function'){if(mq.matches)svg.pauseAnimations();else svg.unpauseAnimations()}})}sync();mq.addEventListener('change',sync)})();
</script></body></html>


