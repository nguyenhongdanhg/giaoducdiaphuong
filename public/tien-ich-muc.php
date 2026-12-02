<?php
/** Public classroom calling game; no authentication and no server-side roster access. */
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mực ơi đừng dậy! — Tiện ích lớp học</title>
<meta name="description" content="Trò chơi gọi tên học sinh Mực ơi đừng dậy! dùng danh sách lưu trong trình duyệt.">
<style>
:root{font-family:'Be Vietnam Pro',system-ui,sans-serif;color:#15344a;background:#f0f8ff}
*{box-sizing:border-box}body{margin:0;background:linear-gradient(145deg,#eaf8f5,#eaf2ff 60%,#fff2de);min-height:100vh}
a{color:inherit}.top{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px max(20px,calc((100vw - 1320px)/2));background:#12394e;color:white;flex-wrap:wrap}.top a{text-decoration:none;font-weight:750}.top strong{font-size:clamp(15px,2vw,21px)}
.layout{max-width:1360px;margin:0 auto;padding:22px 20px 48px}.heading{text-align:center;margin:0 0 20px}.heading h1{font-size:clamp(25px,4vw,44px);margin:0;color:#124f56}.heading p{margin:6px 0;color:#5b7682}.switcher{display:flex;flex-wrap:wrap;justify-content:center;gap:9px;margin-bottom:20px}.switcher a{border:1px solid #c9dfef;border-radius:12px;padding:9px 15px;background:#fff;text-decoration:none;font-weight:700;font-size:14px}.switcher .selected{background:#0e6b68;color:#fff}
.columns{display:grid;grid-template-columns:minmax(0,1.9fr) minmax(280px,1fr);gap:20px;align-items:start}
.card{background:#fff;border:1px solid #d7e8ec;box-shadow:0 13px 34px #24506414;border-radius:22px;padding:18px}.stage{position:relative;overflow:hidden;border-radius:15px;background:#83d6ff}.stage canvas{display:block;width:100%;height:auto;aspect-ratio:16/9}
.status{min-height:44px;font-weight:700;color:#246577;margin-top:10px}.result{margin-top:14px;background:#fff0b5;border:2px solid #edc66f;border-radius:15px;padding:15px;text-align:center}.result strong{display:block;font-size:clamp(22px,3.3vw,35px);color:#9a3f15;overflow-wrap:anywhere}.result[hidden]{display:none}
.controls{display:flex;gap:10px;flex-wrap:wrap;align-items:center}.btn{border:0;border-radius:12px;padding:12px 17px;background:#e9f2f6;color:#204658;font:700 14px inherit;cursor:pointer}.btn.primary{background:linear-gradient(110deg,#007d77,#19a88e);color:white}.btn.gold{background:#ffe49a;color:#653b11}.btn:disabled{opacity:.45;cursor:not-allowed}.btn:focus-visible,a:focus-visible,textarea:focus-visible,input:focus-visible{outline:3px solid #f4a61a;outline-offset:2px}
h2{margin:0 0 12px;font-size:18px}.field{font-weight:700;font-size:14px;display:flex;align-items:center;gap:8px;margin:9px 0}.field select{margin-left:auto;border:1px solid #cadee4;border-radius:9px;padding:9px;background:#fff}.names{display:block;width:100%;min-height:170px;resize:vertical;border:1px solid #bcd3de;border-radius:12px;padding:12px;font:500 14px/1.6 inherit;color:#204054}.muted{font-size:13px;color:#627a84;line-height:1.6}.history{display:flex;gap:6px;flex-wrap:wrap;list-style:none;padding:0;margin:12px 0}.history li{background:#e8f6f2;padding:5px 10px;border-radius:20px;font-weight:650;font-size:13px}
.count{background:#eaf4ff;border-radius:10px;padding:9px 12px;font-weight:700;margin:10px 0}.help{margin-top:14px}
@media(max-width:870px){.columns{grid-template-columns:1fr}.layout{padding:14px 12px 36px}.card{padding:13px;border-radius:17px}}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important}}
</style>
</head><body>
<header class="top"><a href="/tien-ich.php#goi-ten">← Tiện ích lớp học</a><strong>🐕 MỰC ƠI ĐỪNG DẬY!</strong><a href="/tien-ich-goi-ten.php?game=egg">Trò chơi khác →</a></header>
<main class="layout">
  <div class="heading"><h1>🐕 Mực ơi đừng dậy!</h1><p>Rón rén qua sân trường, Mực thức giấc và chọn một bạn bất ngờ.</p></div>
  <nav class="switcher" aria-label="Chọn trò chơi"><a class="selected" aria-current="page" href="/tien-ich-muc.php">🐕 Mực ơi đừng dậy!</a><a href="/tien-ich-goi-ten.php?game=egg">🥚 Trộm trứng</a><a href="/tien-ich-goi-ten.php?game=ufo">🛸 UFO</a></nav>
  <div class="columns"><section class="card" aria-label="Sân chơi">
    <div class="stage"><canvas id="mucStage" width="1000" height="562" aria-label="Hoạt hình chú chó Mực rượt đuổi các bạn học sinh"></canvas></div>
    <p class="status" id="mucStatus" role="status" aria-live="polite">Nhập tên học sinh và bấm Bắt đầu chơi.</p>
    <div class="controls"><button id="mucStart" class="btn primary" type="button">▶ Bắt đầu chơi</button><button id="mucPause" class="btn" type="button" disabled>⏸ Tạm dừng</button><button id="mucStop" class="btn" type="button" disabled>■ Kết thúc lượt</button><button id="mucFull" class="btn" type="button">⛶ Toàn màn hình</button></div>
    <div id="mucResult" class="result" hidden><span>MỰC ĐÃ CHỌN</span><strong id="mucWinner"></strong><p id="mucRemaining"></p><button id="mucNext" class="btn gold" type="button">▶ Gọi tiếp</button></div>
    <div class="help"><strong>Đã được gọi</strong><ul class="history" id="mucHistory"><li>Chưa có ai</li></ul></div>
  </section>
  <aside class="card"><h2>Danh sách học sinh</h2><p class="muted">Dán mỗi tên trên một dòng. Danh sách dùng chung với Vòng quay, Rút thăm và Trộm trứng, chỉ lưu trên thiết bị này.</p>
    <label for="mucNames" class="field">Tên học sinh</label><textarea id="mucNames" class="names" placeholder="Nguyễn Văn A&#10;Trần Thị B&#10;Lê Văn C"></textarea>
    <div id="mucCount" class="count">0 học sinh</div>
    <label class="field"><input type="checkbox" id="mucNoRepeat" checked> Không gọi trùng trong một vòng</label>
    <label class="field">Thời gian mỗi lượt<select id="mucDuration"><option value="12">Nhanh · 12 giây</option><option value="20" selected>Vui nhộn · 20 giây</option><option value="30">Hồi hộp · 30 giây</option></select></label>
    <label class="field"><input id="mucSound" type="checkbox" checked> Hiệu ứng âm thanh</label>
    <div class="controls" style="margin-top:14px"><button id="mucReset" class="btn" type="button">↺ Vòng mới</button></div>
    <p class="muted">Khi đang chơi, danh sách tạm khóa để không đổi kết quả. Hết lượt mới ghi tên vào lịch sử. Chuyển tab tự tạm dừng; không cần tài khoản hay tải dữ liệu học sinh lên máy chủ.</p>
  </aside></div>
</main><script src="/assets/js/gddp-muc-game.js?v=1"></script></body></html>
