<?php
/** Trang tiện ích lớp học: vòng quay, rút thăm, chia nhóm, đồng hồ, bấm giờ, trí nhớ + nhạc nền tổng hợp (không bản quyền). Không ghi dữ liệu. */
require __DIR__.'/inc/site_ui.php';
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tiện ích lớp học — Học liệu số giáo dục địa phương</title>
<meta name="description" content="Vòng quay may mắn, rút thăm, chia nhóm, đồng hồ đếm ngược, bấm giờ và trò chơi trí nhớ cho giáo viên.">
<style>
:root{--brand:#1535e1;--brand-dark:#1a2c8f;--brand-light:#8eb5ff;--accent:#fe4a16;--accent-light:#ffa070;--ink:#fff;--gold:#fbbf24;--green:#4ade80}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Be Vietnam Pro',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;line-height:1.55;-webkit-font-smoothing:antialiased;
  min-height:100vh;color:var(--ink);
  background:linear-gradient(135deg,#1a2c8f 0%,#1535e1 45%,#7e1b11 100%);background-attachment:fixed}
.toolkit-wrap{max-width:1200px;margin:0 auto;padding:32px 16px 64px}
.hero{text-align:center;margin-bottom:24px}
.hero h1{font-size:clamp(1.8rem,4vw,2.6rem);font-weight:800;
  background:linear-gradient(135deg,#fff 0%,#bcd3ff 50%,#ffc7a8 100%);background-size:200% auto;
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  animation:shimmerText 4s linear infinite}
@keyframes shimmerText{0%{background-position:0% 50%}100%{background-position:200% 50%}}
.hero p{color:rgba(255,255,255,.7);margin-top:10px;font-size:1.05rem}
.tabs{display:flex;justify-content:center;gap:10px;margin-bottom:28px;flex-wrap:wrap}
.tab-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:14px;cursor:pointer;
  font:500 .98rem 'Be Vietnam Pro',sans-serif;border:1px solid rgba(255,255,255,.3);color:#fff;
  background:rgba(255,255,255,.12);backdrop-filter:blur(8px);transition:.2s}
.tab-btn:hover{background:rgba(255,255,255,.22);transform:translateY(-2px)}
.tab-btn.active{background:#fff;color:var(--brand);box-shadow:0 10px 25px rgba(0,0,0,.25)}
.panel{display:none;animation:fadeUp .45s cubic-bezier(.16,1,.3,1)}
.panel.active{display:block}
@keyframes fadeUp{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
.card{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:20px;
  backdrop-filter:blur(12px);padding:24px;transition:.3s}
.grid{display:grid;grid-template-columns:3fr 2fr;gap:24px;align-items:start}
@media(max-width:900px){.grid{grid-template-columns:1fr}}
.wheel-box{display:flex;flex-direction:column;align-items:center}
.pointer{width:0;height:0;border-left:13px solid transparent;border-right:13px solid transparent;
  border-top:22px solid var(--accent);filter:drop-shadow(0 3px 5px rgba(0,0,0,.4));margin-bottom:-4px;z-index:2}
canvas{max-width:100%;height:auto;border-radius:50%;box-shadow:0 20px 50px rgba(0,0,0,.35)}
.toolkit-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 30px;border-radius:14px;cursor:pointer;
  font:500 1.05rem 'Be Vietnam Pro',sans-serif;border:0;transition:.2s}
.btn-dark{background:var(--brand);color:#fff;box-shadow:0 8px 20px rgba(21,53,225,.4)}
.btn-dark:hover{background:var(--brand-dark);transform:translateY(-2px)}
.btn-dark:disabled{opacity:.4;cursor:not-allowed;transform:none}
.btn-ghost{background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3)}
.btn-ghost:hover{background:rgba(255,255,255,.25)}
.btn-gold{background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#3b1d00;box-shadow:0 8px 20px rgba(251,191,36,.35)}
.btn-gold:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(251,191,36,.5)}
.btn-green{background:linear-gradient(135deg,#16a34a,#4ade80);color:#03210f;box-shadow:0 8px 20px rgba(74,222,128,.35)}
.btn-green:hover{transform:translateY(-2px)}
.btn-sm{padding:7px 14px;border-radius:10px;font-size:.9rem}
.winner{margin-top:18px;text-align:center;animation:fadeUp .5s cubic-bezier(.16,1,.3,1)}
.winner .label{color:rgba(255,255,255,.6);font-size:.95rem}
.winner .name{font-size:1.7rem;font-weight:800;margin-top:4px;
  background:linear-gradient(135deg,#fff,#bcd3ff,#ffc7a8);background-size:200% auto;
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  animation:shimmerText 4s linear infinite}
.history{margin-top:14px;display:flex;flex-wrap:wrap;gap:6px;justify-content:center}
.history span{padding:4px 12px;border-radius:999px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.25);font-size:.85rem}
.hint{margin-top:16px;font-size:.8rem;color:rgba(255,255,255,.45);text-align:center}
.name-input{display:flex;gap:10px;margin-bottom:14px}
.name-input input{flex:1;padding:11px 16px;border-radius:12px;border:1px solid rgba(255,255,255,.25);
  background:rgba(255,255,255,.95);color:#1e293b;font:400 .95rem 'Be Vietnam Pro',sans-serif;outline:0;transition:.2s}
.name-input input:focus{border-color:var(--brand-light);box-shadow:0 0 0 3px rgba(142,181,255,.35)}
.chips{display:flex;flex-wrap:wrap;gap:8px;max-height:190px;overflow-y:auto;margin-bottom:14px}
.chips::-webkit-scrollbar{width:6px}
.chips::-webkit-scrollbar-thumb{background:rgba(255,255,255,.25);border-radius:3px}
.chip{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;
  background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.25);font-size:.88rem;color:#fff}
.chip button{background:0;border:0;color:rgba(255,255,255,.55);cursor:pointer;font-size:.95rem;line-height:1;padding:0}
.chip button:hover{color:#fff}
textarea{width:100%;padding:12px 14px;border-radius:12px;border:1px solid rgba(255,255,255,.25);
  background:rgba(255,255,255,.95);color:#1e293b;font:400 .9rem 'Be Vietnam Pro',sans-serif;resize:vertical;outline:0}
textarea:focus{border-color:var(--brand-light);box-shadow:0 0 0 3px rgba(142,181,255,.35)}
.field-label{display:block;font-size:.88rem;color:rgba(255,255,255,.75);margin-bottom:6px}
.count-note{margin-top:10px;font-size:.8rem;color:rgba(255,255,255,.45)}
.clock-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px}
@media(max-width:900px){.clock-grid{grid-template-columns:1fr}}
.tool-title{display:flex;align-items:center;gap:8px;font-weight:600;margin-bottom:22px}
.dial{position:relative;width:210px;height:210px;margin:0 auto}
.dial svg{width:100%;height:100%;transform:rotate(-90deg)}
.dial .time{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;
  font-size:2.3rem;font-weight:800;font-variant-numeric:tabular-nums}
.dial .time.low{color:var(--accent-light);animation:pulse 1s infinite}
.dial .time.done{color:var(--green)}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.55}}
.presets{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:22px}
.preset{padding:7px 14px;border-radius:10px;border:0;cursor:pointer;background:rgba(255,255,255,.1);
  color:rgba(255,255,255,.75);font:500 .9rem 'Be Vietnam Pro',sans-serif;transition:.15s}
.preset:hover{background:rgba(255,255,255,.2)}
.preset.active{background:#fff;color:var(--brand)}
.controls{display:flex;gap:12px;justify-content:center;margin-top:20px;flex-wrap:wrap}
.sw-display{font-size:3rem;font-weight:800;text-align:center;font-variant-numeric:tabular-nums;letter-spacing:-.02em}
.laps{width:100%;margin-top:18px;max-height:170px;overflow-y:auto}
.laps::-webkit-scrollbar{width:6px}
.laps::-webkit-scrollbar-thumb{background:rgba(255,255,255,.25);border-radius:3px}
.laps table{width:100%;border-collapse:collapse;font-size:.9rem}
.laps td{padding:6px 4px;border-bottom:1px solid rgba(255,255,255,.1)}
.laps td:first-child{color:rgba(255,255,255,.6)}
.laps td:last-child{text-align:right;font-variant-numeric:tabular-nums}
/* ===== Rút thăm ===== */
.lot-box{position:relative;width:240px;height:280px;margin:0 auto;display:flex;align-items:flex-end;justify-content:center}
.lot{width:150px;height:210px;background:linear-gradient(160deg,#fff 0%,#f1f5f9 55%,#dbe4f3 100%);border-radius:16px;
  box-shadow:0 18px 40px rgba(0,0,0,.4);display:flex;flex-direction:column;align-items:center;justify-content:center;
  color:#1e293b;transform-style:preserve-3d;position:relative;overflow:hidden}
.lot::before{content:'';position:absolute;inset:8px;border:2px dashed rgba(21,53,225,.25);border-radius:10px}
.lot .glyph{font-size:3.4rem;line-height:1;filter:drop-shadow(0 3px 4px rgba(0,0,0,.15))}
.lot .who{margin-top:10px;font:700 1.15rem 'Be Vietnam Pro',sans-serif;text-align:center;padding:0 12px;word-break:break-word}
.lot.shake{animation:shake .45s cubic-bezier(.36,.07,.19,.97) infinite}
@keyframes shake{0%,100%{transform:rotate(0)}20%{transform:rotate(-6deg) translateY(-6px)}40%{transform:rotate(5deg) translateY(-12px)}60%{transform:rotate(-4deg) translateY(-7px)}80%{transform:rotate(4deg) translateY(-3px)}}
.lot.pop{animation:pop .5s cubic-bezier(.16,1,.3,1)}
@keyframes pop{0%{transform:scale(.6)}70%{transform:scale(1.08)}100%{transform:scale(1)}}
.lot-ribbon{position:absolute;top:16px;left:50%;transform:translateX(-50%);width:56px;height:14px;border-radius:4px;
  background:linear-gradient(135deg,#fe4a16,#ffa070)}
/* ===== Chia nhóm ===== */
.team-card{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:16px;padding:16px;animation:fadeUp .4s}
.team-card h4{display:flex;align-items:center;gap:8px;font-size:1rem;margin-bottom:10px}
.team-card .dot{width:12px;height:12px;border-radius:50%}
.team-card ul{list-style:none}
.team-card li{padding:5px 8px;border-bottom:1px dashed rgba(255,255,255,.15);font-size:.95rem}
.team-card li:last-child{border-bottom:0}
.team-size{display:flex;align-items:center;gap:10px;margin:14px 0}
.team-size input{width:90px;padding:9px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.25);
  background:rgba(255,255,255,.95);color:#1e293b;font:600 1rem 'Be Vietnam Pro',sans-serif;outline:0;text-align:center}
.seg{display:inline-flex;border:1px solid rgba(255,255,255,.3);border-radius:12px;overflow:hidden}
.seg button{padding:8px 16px;border:0;cursor:pointer;background:rgba(255,255,255,.1);color:#fff;
  font:500 .9rem 'Be Vietnam Pro',sans-serif;transition:.15s}
.seg button.active{background:#fff;color:var(--brand)}
/* ===== Trí nhớ ===== */
.mem-stats{display:flex;justify-content:space-between;align-items:center;max-width:560px;margin:0 auto 18px;font-weight:600}
.mem-board{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;max-width:560px;margin:0 auto}
.mem-card{aspect-ratio:1;border-radius:14px;cursor:pointer;position:relative;transform-style:preserve-3d;transition:transform .45s cubic-bezier(.16,1,.3,1)}
.mem-card.flip{transform:rotateY(180deg)}
.mem-face{position:absolute;inset:0;border-radius:14px;display:flex;align-items:center;justify-content:center;backface-visibility:hidden;
  font-size:clamp(1.6rem,4.5vw,2.4rem)}
.mem-back{background:linear-gradient(135deg,var(--brand),var(--brand-dark));border:2px solid rgba(255,255,255,.35);
  box-shadow:0 8px 18px rgba(0,0,0,.3);color:#fff}
.mem-front{background:rgba(255,255,255,.95);transform:rotateY(180deg);box-shadow:0 8px 18px rgba(0,0,0,.25)}
.mem-card.matched .mem-front{background:linear-gradient(135deg,#dcfce7,#bbf7d0);border:2px solid var(--green)}
.mem-card.matched{cursor:default;animation:pop .4s}
/* ===== Nhạc nền ===== */
.music-bar{position:fixed;right:16px;bottom:16px;z-index:60;display:flex;align-items:center;gap:10px;
  padding:10px 16px;border-radius:999px;background:rgba(15,23,42,.75);backdrop-filter:blur(10px);
  border:1px solid rgba(255,255,255,.2);box-shadow:0 12px 30px rgba(0,0,0,.35)}
.music-bar .note-icon{font-size:1.2rem;animation:musicFloat 2s ease-in-out infinite}
.music-bar.playing .note-icon{animation:none}
@keyframes musicFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)}}
.music-bar button{display:flex;align-items:center;gap:8px;border:0;cursor:pointer;background:0;color:#fff;
  font:500 .9rem 'Be Vietnam Pro',sans-serif;padding:0}
.eq{display:inline-flex;align-items:flex-end;gap:2px;height:14px}
.eq i{width:3px;background:var(--gold);border-radius:1px;animation:eqBounce .9s ease-in-out infinite}
.eq i:nth-child(2){animation-delay:.15s}.eq i:nth-child(3){animation-delay:.3s}.eq i:nth-child(4){animation-delay:.45s}
.music-bar:not(.playing) .eq i{animation:none;height:3px;opacity:.4}
@keyframes eqBounce{0%,100%{height:4px}50%{height:14px}}
/* ===== Confetti ===== */
.confetti-layer{position:fixed;inset:0;pointer-events:none;z-index:70;overflow:hidden}
.confetti{position:absolute;top:-14px;width:9px;height:14px;border-radius:2px;opacity:.95;animation:confettiFall linear forwards}
@keyframes confettiFall{to{transform:translateY(105vh) rotate(720deg)}}
@media(prefers-reduced-motion:reduce){.confetti{display:none}.lot.shake{animation:none}}
.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
</style>
<style>
/* New scoped toolkit presentation: avoids shared-header .wrap and .btn collisions. */
body{background:radial-gradient(circle at 0 12%,#ddfaf0 0,transparent 30%),radial-gradient(circle at 100% 45%,#e7e8ff 0,transparent 34%),linear-gradient(155deg,#f7fbff,#eef7ff 58%,#fff9f1);background-attachment:fixed;color:#183b50}
.toolkit-app .toolkit-wrap{max-width:1320px;padding:24px 20px 54px;margin:auto}
.toolkit-app .hero{margin:0 0 20px;text-align:left;background:linear-gradient(110deg,#124c65,#087d82 70%,#3b749a);border-radius:24px;padding:26px 28px;color:#fff;box-shadow:0 14px 35px #1d567e25}
.toolkit-app .hero h1{font-size:clamp(26px,3vw,39px);background:none;-webkit-text-fill-color:#fff;color:#fff;animation:none}
.toolkit-app .hero p{font-size:.96rem;color:#d8f4f3;max-width:800px;margin-top:4px}
.toolkit-kicker{display:block;font-size:11px;letter-spacing:.13em;font-weight:800;color:#b9f5da;margin-bottom:4px}
.calling-games{margin:0 0 22px}.calling-head{display:flex;align-items:end;justify-content:space-between;gap:18px;margin:0 0 12px}.calling-head h2{font-size:clamp(18px,2.2vw,25px);color:#214e63}.calling-head .toolkit-kicker{color:#177b79}.calling-head p{font-size:13px;color:#5b7182;max-width:320px}
.calling-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.calling-card{display:flex;align-items:center;gap:15px;padding:18px;border-radius:20px;min-height:140px;text-decoration:none;color:#143b4f;border:1px solid #d5e8e8;box-shadow:0 10px 25px #194f6910;transition:transform .2s,box-shadow .2s}
.calling-card:hover{transform:translateY(-4px);box-shadow:0 16px 32px #194f6928}.calling-card:focus-visible{outline:3px solid #f4a532;outline-offset:3px}
.calling-card.dog{background:linear-gradient(115deg,#ffecc2,#fff5e1)}
.calling-card.egg{background:linear-gradient(115deg,#f9ddf0,#fff3fa)}
.calling-card.ufo{background:linear-gradient(115deg,#dfe4ff,#eff3ff)}
.calling-emoji{display:grid;place-items:center;flex:none;width:74px;height:74px;border-radius:22px;background:#ffffffb8;font-size:42px;box-shadow:inset 0 0 0 1px #ffffffa0}
.calling-body{display:grid;gap:5px;min-width:0}.calling-body strong{font-size:17px;font-weight:800}.calling-body small{font-size:12px;color:#577084;line-height:1.5}.calling-body b{font-size:12px;color:#08766e;margin-top:4px}
.toolkit-section-title{display:flex;justify-content:space-between;align-items:center;margin:16px 0 10px;gap:12px;flex-wrap:wrap}
.toolkit-section-title h2{font-size:20px}.toolkit-section-title span{font-size:12px;color:#648092}
.toolkit-app .tabs{justify-content:flex-start;gap:8px;margin-bottom:17px}
.toolkit-app .tab-btn{background:#fff;color:#315d75;border:1px solid #d3e5ef;padding:10px 15px;font-weight:750;font-size:14px;box-shadow:0 5px 14px #2154770c}
.toolkit-app .tab-btn:hover{background:#e7f7f4;transform:translateY(-2px)}
.toolkit-app .tab-btn.active{background:#087a79;color:white;box-shadow:0 8px 20px #087a7930;border-color:#087a79}
.toolkit-app .card{background:rgba(255,255,255,.95);color:#214354;border:1px solid #d9e7f1;box-shadow:0 12px 30px #234e7110;padding:20px;border-radius:20px;backdrop-filter:none}
.toolkit-app .grid{gap:18px}.toolkit-app .clock-grid{gap:18px}
.toolkit-app .toolkit-btn{font-weight:750;font-size:14px;min-height:41px;padding:10px 18px}
.toolkit-app .btn-dark{background:#087c78;color:white;box-shadow:0 8px 16px #087c7820}
.toolkit-app .btn-dark:hover{background:#056662}
.toolkit-app .btn-ghost{background:#eef6fb;color:#285774;border:1px solid #bdd9e8}.toolkit-app .btn-ghost:hover{background:#ddecf5}
.toolkit-app .tool-title{font-weight:800;color:#29546a;margin-bottom:16px}
.toolkit-app .hint,.toolkit-app .count-note{color:#607889}
.toolkit-app .field-label{color:#466b83;font-weight:700}
.toolkit-app .chip{background:#e7f6f4;color:#175c61;border:1px solid #cee7e4}
.toolkit-app .chip button{color:#0a777b}.toolkit-app .chip button:hover{color:#9b251f}
.toolkit-app .winner .label{color:#56778a}.toolkit-app .winner .name{background:none;-webkit-text-fill-color:#007879;color:#007879}
.toolkit-app .history span{background:#e7f5f2;border-color:#c6e5e0;color:#256260}
.toolkit-app .dial .time{color:#145976}.toolkit-app .dial .time.low{color:#d14a34}.toolkit-app .dial .time.done{color:#178248}
.toolkit-app .dial svg circle:first-child{stroke:#e6edf5}
.toolkit-app .preset{background:#e8f1fb;color:#315d73}.toolkit-app .preset.active{background:#007e79;color:#fff}
.toolkit-app .sw-display{color:#125a78;font-size:clamp(2.3rem,5vw,3rem)}
.toolkit-app .laps td{border-color:#e2ebf1}.toolkit-app .laps td:first-child{color:#58778a}
.toolkit-app .team-card{background:#f0f8fd;border-color:#d9e9f3;color:#21485f}.toolkit-app .team-card li{border-color:#dbe9f1}
.toolkit-app .seg{border-color:#c9e0e8}.toolkit-app .seg button{background:#eff6fa;color:#295b72}.toolkit-app .seg button.active{background:#007e79;color:#fff}
.toolkit-app .mem-back{background:linear-gradient(135deg,#087d83,#385dab)}
.toolkit-app .card textarea,.toolkit-app .card input[type=text]{border-color:#c1dae6}
.toolkit-app button:focus-visible{outline:3px solid #f2a11b;outline-offset:3px}
@media(max-width:1050px){.calling-grid{gap:10px}.calling-card{padding:12px;gap:9px}.calling-emoji{width:56px;height:56px;font-size:32px}}
@media(max-width:780px){.toolkit-app .toolkit-wrap{padding:16px 12px 45px}.toolkit-app .hero{padding:20px;border-radius:18px}.calling-head{display:block}.calling-head p{margin-top:6px;max-width:600px}.calling-grid{grid-template-columns:1fr}.calling-card{min-height:88px}.toolkit-app .tabs{display:flex;flex-wrap:nowrap;overflow-x:auto;padding:4px 0 10px;scroll-snap-type:x mandatory}.toolkit-app .tab-btn{flex:none;scroll-snap-align:center}.toolkit-app .card{padding:15px}}
@media(prefers-reduced-motion:reduce){.toolkit-app .hero h1,.toolkit-app .winner .name{animation:none}}
</style>
</head>
<body>
<?php gddp_header('tien-ich'); ?>
<main class="toolkit-app"><div class="toolkit-wrap">
  <div class="hero">
    <span class="toolkit-kicker">HỌC VUI · TƯƠNG TÁC · SÁNG TẠO</span><h1>Tiện ích lớp học</h1>
    <p>Bộ công cụ tương tác, gọi học sinh lên bảng và tổ chức hoạt động lớp học sinh động.</p>
  </div>

<section id="goi-ten" class="calling-games" aria-labelledby="callingTitle">
  <div class="calling-head"><div><span class="toolkit-kicker">TRÒ CHƠI GỌI TÊN HỌC SINH</span><h2 id="callingTitle">Ai sẽ được gọi lên bảng hôm nay?</h2></div><p>Nhập danh sách một lần, dùng chung với vòng quay và các trò chơi. Không yêu cầu đăng nhập.</p></div>
  <div class="calling-grid">
    <a class="calling-card dog" href="/tien-ich-muc.php"><span class="calling-emoji" aria-hidden="true">🐕</span><span class="calling-body"><strong>Mực ơi đừng dậy!</strong><small>Rón rén qua sân trường, rồi chạy trốn chú chó Mực.</small><b>Vào sân chơi <span aria-hidden="true">→</span></b></span></a>
    <a class="calling-card egg" href="/tien-ich-goi-ten.php?game=egg"><span class="calling-emoji" aria-hidden="true">🥚</span><span class="calling-body"><strong>Trộm trứng</strong><small>Gà mẹ thức giấc, một bạn sẽ được chọn bất ngờ.</small><b>Khám phá trò chơi <span aria-hidden="true">→</span></b></span></a>
    <a class="calling-card ufo" href="/tien-ich-goi-ten.php?game=ufo"><span class="calling-emoji" aria-hidden="true">🛸</span><span class="calling-body"><strong>UFO gọi tên</strong><small>Đĩa bay xuất hiện, chiếu tia sáng và chọn người may mắn.</small><b>Bắt đầu hành trình <span aria-hidden="true">→</span></b></span></a>
  </div>
</section>
<div class="toolkit-section-title"><h2>⏱ Công cụ lớp học</h2><span>Vòng quay · Rút thăm · Chia nhóm · Đồng hồ · Trí nhớ</span></div>
  <div class="tabs" role="tablist">
    <button class="tab-btn active" id="tab-wheel" role="tab" aria-selected="true" aria-controls="panel-wheel" onclick="switchTab('wheel')">🎡 Vòng quay</button>
    <button class="tab-btn" id="tab-lot" role="tab" aria-selected="false" aria-controls="panel-lot" onclick="switchTab('lot')">🎴 Rút thăm</button>
    <button class="tab-btn" id="tab-team" role="tab" aria-selected="false" aria-controls="panel-team" onclick="switchTab('team')">👥 Chia nhóm</button>
    <button class="tab-btn" id="tab-timer" role="tab" aria-selected="false" aria-controls="panel-timer" onclick="switchTab('timer')">⏱️ Đồng hồ</button>
    <button class="tab-btn" id="tab-memory" role="tab" aria-selected="false" aria-controls="panel-memory" onclick="switchTab('memory')">🧠 Trí nhớ</button>
  </div>

  <!-- ============ VÒNG QUAY ============ -->
  <section class="panel active" id="panel-wheel" role="tabpanel" aria-labelledby="tab-wheel">
    <div class="grid">
      <div class="card wheel-box">
        <div class="pointer" aria-hidden="true"></div>
        <canvas id="wheel" width="380" height="380" aria-label="Vòng quay may mắn"></canvas>
        <button class="toolkit-btn btn-dark" id="spinBtn" style="margin-top:24px" onclick="spin()">Quay ngay</button>
        <div class="winner" id="winnerBox" hidden>
          <div class="label">Người được chọn là:</div>
          <div class="name" id="winnerName"></div>
        </div>
        <div class="history" id="wheelHistory"></div>
        <div class="hint">Mẹo: bấm F11 để chiếu toàn màn hình trước khi quay cho học sinh dễ xem.</div>
      </div>
      <div class="card">
        <div class="name-input">
          <input id="nameInput" placeholder="Nhập tên học sinh…" maxlength="60"
                 onkeydown="if(event.key==='Enter'){addName()}">
          <button class="toolkit-btn btn-dark btn-sm" onclick="addName()">＋ Thêm</button>
        </div>
        <div class="chips" id="chips"></div>
        <label class="field-label" for="bulkNames">Danh sách nhanh (mỗi tên một dòng)</label>
        <textarea id="bulkNames" rows="6" placeholder="Nguyễn Văn A&#10;Trần Thị B&#10;Lê Văn C" oninput="onBulkChange()"></textarea>
        <div class="count-note" id="countNote"></div>
      </div>
    </div>
  </section>

  <!-- ============ RÚT THĂM ============ -->
  <section class="panel" id="panel-lot" role="tabpanel" aria-labelledby="tab-lot">
    <div class="grid">
      <div class="card" style="display:flex;flex-direction:column;align-items:center">
        <div class="lot-box">
          <div class="lot" id="lotCard">
            <div class="lot-ribbon" aria-hidden="true"></div>
            <div class="glyph" id="lotGlyph">🎴</div>
            <div class="who" id="lotWho">Sẵn sàng rút thăm</div>
          </div>
        </div>
        <div class="controls">
          <button class="toolkit-btn btn-gold" id="lotBtn" onclick="drawLot()">🎴 Rút thăm</button>
          <button class="toolkit-btn btn-ghost btn-sm" onclick="lotReset()">↺ Đặt lại</button>
        </div>
        <div class="winner" id="lotResultBox" hidden>
          <div class="label">Thẻ may mắn thuộc về:</div>
          <div class="name" id="lotResultName"></div>
        </div>
        <div class="history" id="lotHistory"></div>
        <div class="hint">Mỗi lần rút, thẻ được xáo trộn ngẫu nhiên. Danh sách người rút dùng chung với vòng quay.</div>
      </div>
      <div class="card">
        <div class="name-input">
          <input id="lotNameInput" placeholder="Nhập tên học sinh…" maxlength="60"
                 onkeydown="if(event.key==='Enter'){addLotName()}">
          <button class="toolkit-btn btn-dark btn-sm" onclick="addLotName()">＋ Thêm</button>
        </div>
        <div class="chips" id="lotChips"></div>
        <label class="field-label" for="lotBulk">Danh sách nhanh (mỗi tên một dòng)</label>
        <textarea id="lotBulk" rows="6" placeholder="Nguyễn Văn A&#10;Trần Thị B" oninput="onLotBulkChange()"></textarea>
        <div class="count-note" id="lotCountNote"></div>
      </div>
    </div>
  </section>

  <!-- ============ CHIA NHÓM ============ -->
  <section class="panel" id="panel-team" role="tabpanel" aria-labelledby="tab-team">
    <div class="grid">
      <div class="card">
        <div class="tool-title">👥 Chia nhóm ngẫu nhiên</div>
        <div class="seg" role="group" aria-label="Kiểu chia nhóm">
          <button id="modeGroup" class="active" onclick="setTeamMode('group')">Số nhóm</button>
          <button id="modeSize" onclick="setTeamMode('size')">Số người/nhóm</button>
        </div>
        <div class="team-size">
          <label class="sr-only" for="teamCount">Giá trị</label>
          <input id="teamCount" type="number" min="2" max="20" value="4">
          <span id="teamCountLabel">số nhóm</span>
        </div>
        <div class="controls" style="justify-content:flex-start">
          <button class="toolkit-btn btn-green" onclick="makeTeams()">⚡ Chia nhóm</button>
          <button class="toolkit-btn btn-ghost btn-sm" onclick="teamReset()">↺ Đặt lại</button>
        </div>
        <div class="count-note" id="teamNote" style="margin-top:12px"></div>
      </div>
      <div class="card">
        <div class="name-input">
          <input id="teamNameInput" placeholder="Nhập tên học sinh…" maxlength="60"
                 onkeydown="if(event.key==='Enter'){addTeamName()}">
          <button class="toolkit-btn btn-dark btn-sm" onclick="addTeamName()">＋ Thêm</button>
        </div>
        <div class="chips" id="teamChips"></div>
        <label class="field-label" for="teamBulk">Danh sách nhanh (mỗi tên một dòng)</label>
        <textarea id="teamBulk" rows="6" placeholder="Nguyễn Văn A&#10;Trần Thị B" oninput="onTeamBulkChange()"></textarea>
        <div class="count-note" id="teamCountNote"></div>
      </div>
    </div>
    <div id="teamsBox" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px;margin-top:24px"></div>
  </section>

  <!-- ============ ĐỒNG HỒ ============ -->
  <section class="panel" id="panel-timer" role="tabpanel" aria-labelledby="tab-timer">
    <div class="clock-grid">
      <!-- Đếm ngược -->
      <div class="card">
        <div class="tool-title">⏳ Đếm ngược</div>
        <div class="dial">
          <svg viewBox="0 0 100 100" aria-hidden="true">
            <circle cx="50" cy="50" r="45" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="6"/>
            <circle id="cdRing" cx="50" cy="50" r="45" fill="none" stroke="#598dff" stroke-width="6"
                    stroke-linecap="round" stroke-dasharray="282.74" stroke-dashoffset="0"
                    style="transition:stroke-dashoffset 1s linear,stroke .3s"/>
          </svg>
          <div class="time" id="cdDisplay">05:00</div>
        </div>
        <div class="presets" id="cdPresets">
          <button class="preset" data-m="1">1p</button>
          <button class="preset" data-m="3">3p</button>
          <button class="preset active" data-m="5">5p</button>
          <button class="preset" data-m="10">10p</button>
          <button class="preset" data-m="15">15p</button>
        </div>
        <div class="controls">
          <button class="toolkit-btn btn-dark btn-sm" id="cdToggle" onclick="cdToggle()">▶ Bắt đầu</button>
          <button class="toolkit-btn btn-ghost btn-sm" onclick="cdReset()">↺ Đặt lại</button>
        </div>
      </div>
      <!-- Bấm giờ -->
      <div class="card">
        <div class="tool-title">⏱️ Bấm giờ</div>
        <div class="sw-display" id="swDisplay">00:00.00</div>
        <div class="controls">
          <button class="toolkit-btn btn-dark btn-sm" id="swToggle" onclick="swToggle()">▶ Bắt đầu</button>
          <button class="toolkit-btn btn-ghost btn-sm" id="swLapBtn" onclick="swLap()" disabled>Lap</button>
          <button class="toolkit-btn btn-ghost btn-sm" onclick="swReset()">↺ Đặt lại</button>
        </div>
        <div class="laps" id="lapsBox" hidden>
          <table><tbody id="lapsBody"></tbody></table>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ TRÍ NHỚ ============ -->
  <section class="panel" id="panel-memory" role="tabpanel" aria-labelledby="tab-memory">
    <div class="card" style="max-width:640px;margin:0 auto">
      <div class="tool-title">🧠 Trò chơi lật thẻ trí nhớ</div>
      <div class="mem-stats">
        <span id="memMoves">Lượt lật: 0</span>
        <span id="memPairs">Cặp: 0/8</span>
        <button class="toolkit-btn btn-green btn-sm" onclick="memInit()">↺ Chơi lại</button>
      </div>
      <div class="mem-board" id="memBoard"></div>
      <div class="hint">Lật 2 thẻ cùng loại để ghép cặp. Cố gắng hết ít lượt nhất!</div>
    </div>
  </section>
</div></main>

<!-- Lớp hiệu ứng giấy sắc màu -->
<div class="confetti-layer" id="confettiLayer" aria-hidden="true"></div>

<!-- Nhạc nền -->
<div class="music-bar" id="musicBar">
  <span class="note-icon" aria-hidden="true">🎵</span>
  <button id="musicBtn" onclick="toggleMusic()" aria-pressed="false" aria-label="Bật hoặc tắt nhạc nền">
    Nhạc nền
    <span class="eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
  </button>
</div>

<script>
'use strict';
/* ================= Âm thanh chung (Web Audio, tổng hợp — không dùng file nhạc) ================= */
var audioCtx=null,musicOn=false,musicTimer=null,musicStep=0;
function getAudio(){
  if(!audioCtx){
    try{audioCtx=new (window.AudioContext||window.webkitAudioContext)();}catch(e){return null;}
  }
  if(audioCtx.state==='suspended')audioCtx.resume();
  return audioCtx;
}
function tone(freq,dur,vol,type,when){
  var ctx=getAudio();if(!ctx)return;
  var t=ctx.currentTime+(when||0);
  var osc=ctx.createOscillator(),gain=ctx.createGain();
  osc.type=type||'sine';osc.frequency.value=freq;
  gain.gain.setValueAtTime(vol||.2,t);
  gain.gain.exponentialRampToValueAtTime(.001,t+dur);
  osc.connect(gain);gain.connect(ctx.destination);
  osc.start(t);osc.stop(t+dur);
}
/* Vòng hợp âm nhẹ nhàng lặp vô hạn — tự tổng hợp, không bản quyền */
var MUSIC_CHORDS=[
  [261.63,329.63,392.00],[220.00,261.63,329.63],[174.61,220.00,261.63],[196.00,246.94,293.66]
];
function musicBar(){
  var bar=document.getElementById('musicBar');
  bar.classList.toggle('playing',musicOn);
  document.getElementById('musicBtn').setAttribute('aria-pressed',musicOn?'true':'false');
}
function toggleMusic(){
  musicOn=!musicOn;
  if(musicOn){
    playChord();
    musicTimer=setInterval(playChord,3200);
  }else if(musicTimer){clearInterval(musicTimer);musicTimer=null;}
  musicBar();
}
function playChord(){
  var chord=MUSIC_CHORDS[musicStep%MUSIC_CHORDS.length];musicStep++;
  chord.forEach(function(f,i){tone(f,3.0,.05,'sine',i*.04);});
  var melody=[523.25,587.33,659.25,783.99];
  var note=melody[Math.floor(Math.random()*melody.length)];
  tone(note,1.2,.045,'triangle',.6+Math.random()*.8);
}
/* Hiệu ứng âm ngắn */
function sfxTick(){tone(880,.05,.06,'square');}
function sfxWin(){[523.25,659.25,783.99,1046.50].forEach(function(f,i){tone(f,.35,.18,'triangle',i*.12);});}
function sfxFlip(){tone(440,.08,.08,'sine');}
function sfxMatch(){[659.25,880].forEach(function(f,i){tone(f,.2,.14,'triangle',i*.1);});}
function sfxBeep(){tone(880,1,.3,'sine');}

/* ================= Confetti ================= */
var CONFETTI_COLORS=['#1535e1','#fe4a16','#fbbf24','#4ade80','#8eb5ff','#fff'];
function confetti(){
  var layer=document.getElementById('confettiLayer');
  for(var i=0;i<60;i++){
    var c=document.createElement('i');
    c.className='confetti';
    c.style.left=Math.random()*100+'%';
    c.style.background=CONFETTI_COLORS[i%CONFETTI_COLORS.length];
    c.style.animationDuration=(2+Math.random()*1.6)+'s';
    c.style.animationDelay=(Math.random()*.5)+'s';
    c.style.width=(6+Math.random()*7)+'px';
    c.style.height=(9+Math.random()*9)+'px';
    layer.appendChild(c);
    setTimeout(function(el){return function(){el.remove();};}(c),4200);
  }
}

/* ================= Tabs ================= */
function switchTab(t){
  document.querySelectorAll('.tab-btn').forEach(function(b){
    var on=b.id==='tab-'+t;
    b.classList.toggle('active',on);
    b.setAttribute('aria-selected',on?'true':'false');
  });
  document.querySelectorAll('.panel').forEach(function(p){
    p.classList.toggle('active',p.id==='panel-'+t);
  });
}

/* ================= Trợ dùng chung ================= */
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function parseList(raw){return raw.split(/[\n,;]+/).map(function(s){return s.trim()}).filter(Boolean);}
function chipBox(box,list,onChange){
  box.innerHTML='';
  list.forEach(function(name,i){
    var chip=document.createElement('span');
    chip.className='chip';
    chip.textContent=name+' ';
    var x=document.createElement('button');
    x.type='button';x.textContent='✕';x.setAttribute('aria-label','Xoá '+name);
    x.onclick=function(){var l=list.slice();l.splice(i,1);onChange(l);};
    chip.appendChild(x);
    box.appendChild(chip);
  });
}

/* ================= Vòng quay may mắn ================= */
var WHEEL_COLORS=['#1535e1','#fe4a16','#1a2c8f','#ffa070','#3266ff','#c62309','#8eb5ff','#7e1b11'];
var entries=[],spinning=false,rotation=0;
function loadNames(){
  var raw='';
  try{raw=localStorage.getItem('gddp_wheel_names')||'';}catch(e){}
  document.getElementById('bulkNames').value=raw;
  entries=parseList(raw);
  document.getElementById('lotBulk').value=raw;lotList=entries.slice();
  drawWheel(0);
}
function onBulkChange(){
  var raw=document.getElementById('bulkNames').value;
  entries=parseList(raw);
  try{localStorage.setItem('gddp_wheel_names',raw)}catch(e){}
  document.getElementById('lotBulk').value=raw;lotList=entries.slice();
  drawWheel(0);renderChips();setWinner(null);
}
function addName(){
  var inp=document.getElementById('nameInput');
  var v=inp.value.trim();
  if(!v)return;
  var ta=document.getElementById('bulkNames');
  ta.value=ta.value?(ta.value.replace(/\s+$/,'')+'\n'+v):v;
  inp.value='';
  onBulkChange();
}
function renderChips(){
  chipBox(document.getElementById('chips'),entries,function(l){
    document.getElementById('bulkNames').value=l.join('\n');onBulkChange();
  });
  document.getElementById('countNote').textContent=
    entries.length?entries.length+' tên trong vòng quay. Danh sách được lưu tự động trên máy bạn.':'Chưa có tên nào. Nhập từng tên hoặc dán danh sách vào ô bên dưới.';
  document.getElementById('spinBtn').disabled=spinning||entries.length===0;
}
function drawWheel(currentRotation){
  var canvas=document.getElementById('wheel');
  if(!canvas)return;
  var ctx=canvas.getContext('2d');if(!ctx)return;
  var size=canvas.width,center=size/2,radius=center-8;
  ctx.clearRect(0,0,size,size);
  if(!entries.length){
    ctx.beginPath();ctx.arc(center,center,radius,0,Math.PI*2);
    ctx.fillStyle='rgba(255,255,255,.1)';ctx.fill();
    ctx.fillStyle='rgba(255,255,255,.5)';
    ctx.font='16px "Be Vietnam Pro",sans-serif';ctx.textAlign='center';
    ctx.fillText('Thêm tên để bắt đầu',center,center);
    return;
  }
  var arc=Math.PI*2/entries.length;
  for(var i=0;i<entries.length;i++){
    var start=currentRotation+i*arc-Math.PI/2;
    ctx.beginPath();ctx.moveTo(center,center);
    ctx.arc(center,center,radius,start,start+arc);ctx.closePath();
    ctx.fillStyle=WHEEL_COLORS[i%WHEEL_COLORS.length];ctx.fill();
    ctx.strokeStyle='rgba(255,255,255,.25)';ctx.lineWidth=1;ctx.stroke();
    ctx.save();ctx.translate(center,center);ctx.rotate(start+arc/2);
    ctx.textAlign='right';ctx.fillStyle='#fff';
    ctx.font='600 '+(entries.length>16?11:14)+'px "Be Vietnam Pro",sans-serif';
    var label=entries[i].length>18?entries[i].slice(0,17)+'…':entries[i];
    ctx.fillText(label,radius-14,5);ctx.restore();
  }
  ctx.beginPath();ctx.arc(center,center,radius,0,Math.PI*2);
  ctx.strokeStyle='rgba(255,255,255,.4)';ctx.lineWidth=4;ctx.stroke();
  ctx.beginPath();ctx.arc(center,center,26,0,Math.PI*2);
  ctx.fillStyle='rgba(255,255,255,.92)';ctx.fill();
  ctx.fillStyle='#1a2c8f';ctx.font='bold 13px "Be Vietnam Pro",sans-serif';
  ctx.textAlign='center';ctx.textBaseline='middle';ctx.fillText('QUAY',center,center);
}
function setWinner(name){
  var box=document.getElementById('winnerBox');
  if(!name){box.hidden=true;return;}
  document.getElementById('winnerName').textContent=name;
  box.hidden=false;
}
function pushHistory(id,name){
  var h=document.getElementById(id);
  var s=document.createElement('span');
  s.textContent=name;
  h.insertBefore(s,h.firstChild);
}
function spin(){
  if(spinning||!entries.length)return;
  spinning=true;setWinner(null);renderChips();
  document.getElementById('spinBtn').disabled=true;
  var winIdx=Math.floor(Math.random()*entries.length);
  var arc=360/entries.length;
  var target=360*6+(360-(winIdx*arc+arc/2));
  var startRot=rotation%360,duration=4500,t0=performance.now(),lastTick=0;
  function frame(now){
    var p=Math.min((now-t0)/duration,1);
    var eased=1-Math.pow(1-p,5);
    var deg=startRot+(target-startRot)*eased;
    if(Math.floor(deg/30)!==lastTick&&p<.9){lastTick=Math.floor(deg/30);sfxTick();}
    rotation=deg;
    drawWheel(rotation*Math.PI/180);
    if(p<1){requestAnimationFrame(frame);}
    else{spinning=false;setWinner(entries[winIdx]);
      document.getElementById('spinBtn').disabled=entries.length===0;
      pushHistory('wheelHistory','🎡 '+entries[winIdx]);
      sfxWin();confetti();}
  }
  requestAnimationFrame(frame);
}

/* ================= Rút thăm ================= */
var lotList=[],lotDrawing=false;
var LOT_GLYPHS=['🎴','🎁','⭐','🍀','🎈','🌟'];
function onLotBulkChange(){
  var raw=document.getElementById('lotBulk').value;
  lotList=parseList(raw);
  try{localStorage.setItem('gddp_wheel_names',raw)}catch(e){}
  document.getElementById('bulkNames').value=raw;entries=lotList.slice();
  drawWheel(0);renderLotChips();lotSetResult(null);
}
function addLotName(){
  var inp=document.getElementById('lotNameInput');
  var v=inp.value.trim();
  if(!v)return;
  var ta=document.getElementById('lotBulk');
  ta.value=ta.value?(ta.value.replace(/\s+$/,'')+'\n'+v):v;
  inp.value='';
  onLotBulkChange();
}
function renderLotChips(){
  chipBox(document.getElementById('lotChips'),lotList,function(l){
    document.getElementById('lotBulk').value=l.join('\n');onLotBulkChange();
  });
  document.getElementById('lotCountNote').textContent=
    lotList.length?lotList.length+' người trong danh sách rút thăm.':'Chưa có tên nào. Hãy nhập hoặc dán danh sách.';
  document.getElementById('lotBtn').disabled=lotDrawing||lotList.length===0;
}
function lotSetResult(name){
  var box=document.getElementById('lotResultBox');
  if(!name){box.hidden=true;return;}
  document.getElementById('lotResultName').textContent=name;
  box.hidden=false;
}
function lotReset(){
  var card=document.getElementById('lotCard');
  card.classList.remove('shake','pop');
  document.getElementById('lotGlyph').textContent='🎴';
  document.getElementById('lotWho').textContent='Sẵn sàng rút thăm';
  lotSetResult(null);
}
function drawLot(){
  if(lotDrawing||!lotList.length)return;
  lotDrawing=true;lotSetResult(null);renderLotChips();
  var card=document.getElementById('lotCard');
  card.classList.add('shake');
  var ticks=0;
  var tickTimer=setInterval(function(){sfxTick();if(++ticks>10)clearInterval(tickTimer);},350);
  setTimeout(function(){
    clearInterval(tickTimer);
    card.classList.remove('shake');
    card.classList.add('pop');
    var winIdx=Math.floor(Math.random()*lotList.length);
    var name=lotList[winIdx];
    document.getElementById('lotGlyph').textContent=LOT_GLYPHS[winIdx%LOT_GLYPHS.length];
    document.getElementById('lotWho').textContent=name;
    pushHistory('lotHistory','🎴 '+name);
    lotSetResult(name);
    sfxWin();confetti();
    setTimeout(function(){card.classList.remove('pop');},600);
    lotDrawing=false;
    document.getElementById('lotBtn').disabled=lotList.length===0;
  },2200);
}

/* ================= Chia nhóm ================= */
var teamList=[],teamMode='group';
function onTeamBulkChange(){
  teamList=parseList(document.getElementById('teamBulk').value);
  renderTeamChips();
}
function addTeamName(){
  var inp=document.getElementById('teamNameInput');
  var v=inp.value.trim();
  if(!v)return;
  var ta=document.getElementById('teamBulk');
  ta.value=ta.value?(ta.value.replace(/\s+$/,'')+'\n'+v):v;
  inp.value='';
  onTeamBulkChange();
}
function renderTeamChips(){
  chipBox(document.getElementById('teamChips'),teamList,function(l){
    document.getElementById('teamBulk').value=l.join('\n');onTeamBulkChange();
  });
  document.getElementById('teamCountNote').textContent=
    teamList.length?teamList.length+' người trong danh sách.':'Chưa có tên nào. Hãy nhập hoặc dán danh sách.';
}
function setTeamMode(m){
  teamMode=m;
  document.getElementById('modeGroup').classList.toggle('active',m==='group');
  document.getElementById('modeSize').classList.toggle('active',m==='size');
  document.getElementById('teamCountLabel').textContent=(m==='group')?'số nhóm':'người mỗi nhóm';
}
var TEAM_DOT=['#fbbf24','#4ade80','#8eb5ff','#ffa070','#f472b6','#34d399'];
var TEAM_ICON=['🟡','🟢','🔵','🟠','🌸','📗'];
function makeTeams(){
  var note=document.getElementById('teamNote');
  if(teamList.length<2){note.textContent='Cần ít nhất 2 tên để chia nhóm.';return;}
  var n=parseInt(document.getElementById('teamCount').value,10);
  if(!n||n<2||n>20){note.textContent='Giá trị phải từ 2 đến 20.';return;}
  var shuffled=teamList.slice();
  for(var i=shuffled.length-1;i>0;i--){var j=Math.floor(Math.random()*(i+1));var t=shuffled[i];shuffled[i]=shuffled[j];shuffled[j]=t;}
  var groups=[];
  if(teamMode==='group'){
    for(var g=0;g<n;g++)groups.push([]);
    shuffled.forEach(function(name,idx){groups[idx%n].push(name);});
  }else{
    for(var s=0;s<shuffled.length;s+=n)groups.push(shuffled.slice(s,s+n));
  }
  groups=groups.filter(function(g){return g.length;});
  var box=document.getElementById('teamsBox');
  box.innerHTML='';
  groups.forEach(function(members,gi){
    var card=document.createElement('div');
    card.className='team-card';
    var h=document.createElement('h4');
    var dot=document.createElement('span');dot.className='dot';dot.style.background=TEAM_DOT[gi%TEAM_DOT.length];
    h.appendChild(dot);h.appendChild(document.createTextNode(' '+TEAM_ICON[gi%TEAM_ICON.length]+' Nhóm '+(gi+1)));
    var ul=document.createElement('ul');
    members.forEach(function(name){
      var li=document.createElement('li');li.textContent=name;ul.appendChild(li);
    });
    card.appendChild(h);card.appendChild(ul);
    box.appendChild(card);
  });
  note.textContent='Đã chia '+teamList.length+' người thành '+groups.length+' nhóm.';
  sfxWin();confetti();
}
function teamReset(){
  document.getElementById('teamsBox').innerHTML='';
  document.getElementById('teamNote').textContent='';
}

/* ================= Đếm ngược ================= */
var cdMinutes=5,cdLeft=300,cdRunning=false,cdTimer=null;
function pad(n){return String(n).padStart(2,'0')}
function fmtClock(s){return pad(Math.floor(s/60))+':'+pad(s%60)}
function cdPaint(){
  var disp=document.getElementById('cdDisplay');
  disp.textContent=fmtClock(cdLeft);
  var done=cdLeft===0,low=cdLeft<=30&&cdLeft>0;
  disp.className='time'+(done?' done':low?' low':'');
  var ring=document.getElementById('cdRing');
  var progress=cdMinutes>0?cdLeft/(cdMinutes*60):0;
  ring.style.strokeDashoffset=String(282.74*(1-progress));
  ring.style.stroke=done?'#4ade80':low?'#fe4a16':'#598dff';
  var toggle=document.getElementById('cdToggle');
  toggle.textContent=(cdRunning?'❚❚ Tạm dừng':'▶ Bắt đầu');
  toggle.disabled=done;
}
function cdTick(){
  cdLeft--;
  if(cdLeft<=30&&cdLeft>0)sfxTick();
  if(cdLeft<=0){cdLeft=0;cdStop();sfxBeep();confetti();}
  cdPaint();
}
function cdStart(){
  if(cdRunning||cdLeft===0)return;
  cdRunning=true;cdTimer=setInterval(cdTick,1000);cdPaint();
}
function cdStop(){
  cdRunning=false;
  if(cdTimer){clearInterval(cdTimer);cdTimer=null;}
  cdPaint();
}
function cdToggle(){cdRunning?cdStop():cdStart();}
function cdReset(){
  cdStop();cdLeft=cdMinutes*60;cdPaint();
}
document.getElementById('cdPresets').addEventListener('click',function(e){
  var btn=e.target.closest('.preset');if(!btn||cdRunning)return;
  document.querySelectorAll('.preset').forEach(function(b){b.classList.remove('active')});
  btn.classList.add('active');
  cdMinutes=parseInt(btn.getAttribute('data-m'),10);
  cdLeft=cdMinutes*60;cdPaint();
});

/* ================= Bấm giờ ================= */
var swRunning=false,swElapsed=0,swStart=0,swTimer=null,swLaps=[];
function fmtSw(ms){
  var t=Math.floor(ms/1000);
  return pad(Math.floor(t/60))+':'+pad(t%60)+'.'+pad(Math.floor((ms%1000)/10));
}
function swPaint(){
  document.getElementById('swDisplay').textContent=fmtSw(swElapsed);
  document.getElementById('swToggle').textContent=swRunning?'❚❚ Dừng':(swElapsed>0?'▶ Tiếp tục':'▶ Bắt đầu');
}
function swTick(){
  swElapsed=performance.now()-swStart;
  swPaint();
}
function swStart(){
  if(swRunning)return;
  swRunning=true;
  swStart=performance.now()-swElapsed;
  swTimer=setInterval(swTick,50);
  document.getElementById('swLapBtn').disabled=false;
  swPaint();
}
function swStop(){
  swRunning=false;
  if(swTimer){clearInterval(swTimer);swTimer=null;}
  swPaint();
}
function swToggle(){swRunning?swStop():swStart();}
function swLap(){
  if(!swRunning&&!swElapsed)return;
  swLaps.unshift(swElapsed);
  var box=document.getElementById('lapsBox');
  box.hidden=false;
  document.getElementById('lapsBody').innerHTML=swLaps.map(function(t,i){
    return '<tr><td>Lap '+(swLaps.length-i)+'</td><td>'+fmtSw(t)+'</td></tr>';
  }).join('');
}
function swReset(){
  swStop();swElapsed=0;swLaps=[];
  document.getElementById('lapsBody').innerHTML='';
  document.getElementById('lapsBox').hidden=true;
  document.getElementById('swLapBtn').disabled=true;
  swPaint();
}

/* ================= Trí nhớ ================= */
var MEM_ICONS=['🌟','🎈','🍀','⭐','🎵','🎨','⚽','🌻'];
var memDeck=[],memFirst=null,memLock=false,memMoves=0,memFound=0;
function shuffle(a){for(var i=a.length-1;i>0;i--){var j=Math.floor(Math.random()*(i+1));var t=a[i];a[i]=a[j];a[j]=t;}return a;}
function memInit(){
  memDeck=shuffle(MEM_ICONS.concat(MEM_ICONS).map(function(icon,i){return{id:i,icon:icon}}));
  memFirst=null;memLock=false;memMoves=0;memFound=0;
  document.getElementById('memMoves').textContent='Lượt lật: 0';
  document.getElementById('memPairs').textContent='Cặp: 0/8';
  var board=document.getElementById('memBoard');
  board.innerHTML='';
  memDeck.forEach(function(card){
    var el=document.createElement('div');
    el.className='mem-card';
    el.setAttribute('role','button');
    el.setAttribute('tabindex','0');
    el.setAttribute('aria-label','Thẻ lật úp');
    el.dataset.icon=card.icon;
    el.innerHTML='<div class="mem-face mem-back">❓</div><div class="mem-face mem-front">'+esc(card.icon)+'</div>';
    el.onclick=function(){memFlip(el);};
    el.onkeydown=function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();memFlip(el);}};
    board.appendChild(el);
  });
}
function memFlip(el){
  if(memLock||el.classList.contains('flip')||el.classList.contains('matched'))return;
  el.classList.add('flip');sfxFlip();
  if(!memFirst){memFirst=el;return;}
  memMoves++;
  document.getElementById('memMoves').textContent='Lượt lật: '+memMoves;
  var a=memFirst,b=el;memFirst=null;
  if(a.dataset.icon===b.dataset.icon){
    a.classList.add('matched');b.classList.add('matched');
    memFound++;
    document.getElementById('memPairs').textContent='Cặp: '+memFound+'/8';
    sfxMatch();
    if(memFound===8){sfxWin();confetti();}
  }else{
    memLock=true;
    setTimeout(function(){
      a.classList.remove('flip');b.classList.remove('flip');memLock=false;
    },800);
  }
}

/* ================= Khởi tạo ================= */
loadNames();
renderChips();
renderLotChips();
renderTeamChips();
cdPaint();
memInit();
</script>
</body>
</html>
