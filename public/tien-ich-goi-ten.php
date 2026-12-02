<?php
/** Independent, login-free educational games; no server roster access. */
$game=(($_GET['game']??'egg')==='ufo')?'ufo':'egg';
$title=$game==='ufo'?'UFO – Gọi tên học sinh':'Trộm trứng – Gọi tên học sinh';
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=htmlspecialchars($title,ENT_QUOTES,'UTF-8')?> · Giáo dục địa phương</title><link rel="stylesheet" href="/assets/goi-ten/games.css?v=4"><style>.picker{display:flex;gap:10px;flex-wrap:wrap;margin:14px 0}.game-choice{padding:10px 16px;border-radius:13px;background:#e8f4ff;color:#173b64;text-decoration:none;font-weight:700;border:1px solid #cce3fa}.game-choice:hover,.game-choice:focus-visible{background:#ffefc7}.game-choice[href*=""]{text-decoration:none}</style></head><body data-game="<?=htmlspecialchars($game,ENT_QUOTES,'UTF-8')?>" data-user="gddp-public">
<div class="wrap">
  <header>
    <a class="back" href="/tien-ich.php#goi-ten">← Quay lại tiện ích</a><h1><?=htmlspecialchars($title,ENT_QUOTES,'UTF-8')?></h1>
    <p class="sub">Chọn lớp, kiểm tra danh sách học sinh và bắt đầu gọi tên.</p>
  </header>

  <div class="picker" id="picker" role="group" aria-label="Chọn trò chơi"><a href="?game=egg" class="game-choice">🥚 Trộm trứng</a><a href="?game=ufo" class="game-choice">🛸 UFO</a><a href="/tien-ich-muc.php" class="game-choice">🐕 Mực ơi đừng dậy!</a></div>

  <main class="game-layout"><section class="card game-arena">
    <div class="stagewrap" id="stagewrap">
      <canvas id="game" width="1000" height="600" aria-label="Màn hình trò chơi"></canvas>
      <div class="banner" id="banner" hidden><div class="box"><div class="lbl" id="bLbl"></div><div class="nm" id="bName"></div><div class="stamp" id="bStamp" hidden>NHẦM RỒI!</div><div class="ch" id="bSub" hidden></div><div class="tm" id="bTimer" hidden></div></div></div>
    </div>
    <div class="bar">
      <div class="count" id="count">—</div>
      <button class="go" id="go">Bắt đầu!</button>
    </div>
  </section>
  <aside class="game-settings" aria-label="Tùy chọn trò chơi">  <section class="card" id="participants">
    <label class="roster-label">Chọn lớp<select id="classSelect"><option value="">— Nhập riêng / dùng số thứ tự —</option><option value="my">Danh sách của tôi</option></select></label>
    <h2 class="step">Người chơi <small id="total"></small></h2>
    <details class="roster-editor"><summary>Danh sách / nhập riêng</summary><div class="modes" role="radiogroup" aria-label="Cách nhập người chơi">
      <label><input type="radio" name="mode" id="modeNum" value="num"> Dùng số thứ tự</label>
      <label><input type="radio" name="mode" id="modeName" value="name"> Dùng tên</label>
    </div>
    <div id="numBox" class="numbox">
      <div class="numhead"><span>Số học sinh</span><output id="numOut">20</output></div>
      <input type="range" id="numRange" min="2" max="50" value="20" aria-label="Số học sinh">
      <div class="numstep"><button type="button" class="small" id="numMinus">− 1</button><span class="hint">2–50 học sinh.</span><button type="button" class="small" id="numPlus">+ 1</button></div>
    </div>
    <div id="nameBox" class="namebox">
      <form class="addrow" id="addForm">
        <input id="newName" type="text" placeholder="Thêm tên học sinh" autocomplete="off" aria-label="Tên học sinh">
        <button type="submit" class="add">Thêm</button>
      </form>
      <textarea id="list" spellcheck="false" aria-label="Danh sách tên, mỗi dòng một tên"></textarea>
      <div class="bar">
        <p class="hint">Mỗi dòng một tên; xóa học sinh vắng.</p>
        <button type="button" class="small" id="clearList">Xoá hết tên</button>
      </div>
    </div>
    </details>
  </section>
<section class="card settings-options"><h2 class="step">Tùy chọn</h2>
    <div class="opts">
      <label><input type="checkbox" id="noRepeat" checked> Không gọi lặp</label>
      <label><input type="checkbox" id="mix"> Xáo vị trí</label>
      <label><input type="checkbox" id="twist"> Lật kèo bất ngờ</label>
      <label><input type="checkbox" id="sound" checked> Âm thanh</label>
      <button type="button" class="small" id="testSound">🔊 Thử âm thanh</button>
      <button type="button" class="small" id="fs" hidden>Toàn màn hình</button>
    </div>
    <div class="opts"><label>Nhạc nền <input id="musicVolume" type="range" min="0" max="100" step="1" value="20" aria-label="Âm lượng nhạc nền"></label><label>Hiệu ứng <input id="effectsVolume" type="range" min="0" max="100" step="1" value="55" aria-label="Âm lượng hiệu ứng"></label></div>
    <details class="audio-credits"><summary>Nguồn âm thanh</summary><p>Tiếng gà và giọng người: Breviceps, tonsil5 (Freesound), Joseph SARDIN (BigSoundBank), CC0 1.0. Nhạc Trộm trứng: Sneaky Snitch và Monkeys Spinning Monkeys — Kevin MacLeod (incompetech.com), <a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">CC BY 4.0</a>. Đã cắt 30 giây, chuẩn hóa mức âm và thêm fade. <a href="https://incompetech.com/music/royalty-free/index.html?isrc=USUAN1100772" target="_blank" rel="noopener">Nguồn Sneaky Snitch</a> · <a href="https://incompetech.com/music/royalty-free/index.html?isrc=USUAN1400011" target="_blank" rel="noopener">Nguồn Monkeys Spinning Monkeys</a>. Nhạc không gian và tiếng tia hút UFO: âm thanh tổng hợp được tạo cho CDS. Lời cảm thán tiếng Việt được tổng hợp bằng Piper / VAIS-1000; <a href="https://huggingface.co/rhasspy/piper-voices/tree/main/vi/vi_VN/vais1000/medium" target="_blank" rel="noopener">nguồn mô hình và dữ liệu CC BY 4.0</a>.</p></details>
    <div class="timeset">
      <div class="trow">
        <span class="tl">Thời gian chọn <output id="durOut">20 giây</output></span>
        <input type="range" id="durRange" min="10" max="30" step="1" value="20" aria-label="Thời gian chọn mỗi lượt">

      </div>
      <details class="quick-help"><summary>Hướng dẫn</summary><p class="hint" id="excludeHint"></p><p class="hint">Lật kèo: kết quả có thể đổi ở cuối lượt. Không nghe tiếng? Bấm Thử âm thanh và kiểm tra chế độ im lặng của máy.</p></details>
    </div>
  </section>

  <section class="card">
    <h2 class="step">Đã được gọi <button class="small" id="reset">Làm lại từ đầu</button></h2>
    <ol id="history"><li class="empty">Chưa có ai.</li></ol>
  </section>
  </aside></main>
</div>
<script id="rosterData" type="application/json">{}</script><script src="/assets/js/gddp-calling-roster.js?v=1"></script><script src="/assets/goi-ten/assets.js?v=6"></script><script src="/assets/goi-ten/games.js?v=6"></script></body></html>
