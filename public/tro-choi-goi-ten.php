<?php
/** Trò chơi gọi tên độc lập, không truy cập học sinh hoặc thông tin đăng nhập CDS. */
$game=in_array($_GET['game']??'muc',['muc','egg','ufo'],true)?$_GET['game']:'muc';
$title=['muc'=>'Mực ơi đừng dậy!','egg'=>'Trộm trứng – Gọi tên học sinh','ufo'=>'UFO – Gọi tên học sinh'][$game];
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?> · Học liệu số giáo dục địa phương</title>
<link rel="stylesheet" href="<?= $game==='muc'?'/assets/cds-muc.css?v=20261202-1':'/assets/goi-ten/games.css?v=20261202-1' ?>">
<style>
.classroom-roster{display:flex;flex-wrap:wrap;gap:8px;align-items:center;border:1px solid #9fced6;border-radius:13px;padding:12px;background:#e5f5fa;color:#163947;margin:0 0 14px}
.classroom-roster label{font-weight:700;font-size:.85rem}
.classroom-roster input{min-width:120px;max-width:250px}
.classroom-roster textarea{width:100%;min-height:82px;font-size:.85rem;padding:8px;border:1px solid #aacbd2;border-radius:8px;background:#fff;color:#123}
.classroom-roster button{padding:8px 12px;background:#08717c;color:#fff;border:0;border-radius:8px;cursor:pointer;font-weight:700}
.classroom-roster p{margin:0;color:#52727c;font-size:.78rem}
</style></head><body data-game="<?= htmlspecialchars($game,ENT_QUOTES,'UTF-8') ?>" data-user="gddp-local" data-user-key="gddp-local">
<?php if($game==='muc'): ?>
<header class="muc-header"><a href="/tien-ich.php#call" class="back">← Trò chơi</a><div><h1>Mực ơi đừng dậy!</h1><p>Đi nhẹ, nói khẽ… ai sẽ được Mực gọi tên?</p></div><button id="fullscreen" type="button">⛶ Toàn màn hình</button></header>
<main class="muc-layout"><section class="arena" aria-label="Sân chơi Mực ơi đừng dậy">
<div class="stage" id="stage"><canvas id="scene" width="1600" height="900" aria-label="Hoạt hình học sinh rón rén qua chó Mực rồi chạy trốn. Kết quả được thông báo bằng văn bản bên dưới."></canvas>
<div class="scene-top"><span class="class-badge" id="classBadge">Sân trường thân quen</span><div class="scene-controls"><button id="sound" type="button" aria-pressed="true" aria-label="Bật tắt âm thanh">♫ Âm thanh</button><button id="rosterNames" type="button" aria-controls="nameWall" aria-expanded="false" hidden>Đủ họ tên</button><button id="pause" type="button" disabled>Tạm dừng</button><button id="end" type="button" disabled>Kết thúc lượt</button><button id="exitFullscreen" type="button" hidden>⛶ Thoát</button></div></div>
<div class="scene-caption" id="caption" hidden>Suỵt… Mực đang ngủ!</div>
<div class="intro" id="intro"><span class="eyebrow">TRÒ CHƠI GỌI TÊN HỌC SINH</span><h2>Mực ơi<br><em>đừng dậy!</em></h2><p>Chọn lớp, cùng rón rén đi qua Mực.<br>Ai sẽ được gọi tên trong cuộc rượt đuổi?</p><button id="startScene" type="button" disabled>▶ Bắt đầu chơi</button><small id="assetStatus" role="status">Đang chuẩn bị sân trường…</small></div>
<button id="startFloating" class="floating-start" type="button" hidden>▶ Bắt đầu chơi</button>
<div class="pause-overlay" id="pauseOverlay" hidden><strong>Suỵt… nghỉ một chút!</strong><button id="resume" type="button">▶ Tiếp tục</button><button id="stopPaused" type="button">Kết thúc lượt này</button></div>
<div class="result" id="result" hidden><span>MỰC ĐÃ CHỌN</span><h2 id="winnerName"></h2><p id="winnerClass"></p><p id="remaining"></p><div><button id="next" type="button">▶ Gọi tiếp</button><button id="closeResult" class="secondary" type="button">Danh sách</button></div></div>
<div class="scene-bottom"><span id="sceneCount">Chọn lớp để các bạn vào sân</span><span>Giáo dục địa phương · Sân trường vui vẻ</span></div></div>
<div class="playbar"><button class="primary" id="start" type="button" disabled>▶ Bắt đầu chơi</button><button id="showResult" type="button" hidden>Xem kết quả</button><p id="status" role="status" aria-live="polite">Chọn lớp trong danh sách học sinh để bắt đầu.</p></div>
<details class="name-wall" id="nameWall" open><summary>Đủ họ tên học sinh trên sân (<span id="castCount">0</span>)</summary><div id="castNames" class="cast-names"></div></details>
<div class="history-wrap"><strong>Đã được gọi</strong><div id="history" class="history"></div></div>
</section>
<aside class="settings"><details id="rosterPanel" open><summary>Danh sách học sinh <span id="selectedCount">0</span></summary><div class="settings-body"><div class="classroom-roster"><label for="className">Tên lớp</label><input id="className" type="text" maxlength="70" placeholder="Ví dụ: 10A1"><label for="classNames">Danh sách học sinh (mỗi dòng một tên)</label><textarea id="classNames" rows="4" placeholder="Nguyễn Văn A&#10;Trần Thị B"></textarea><button type="button" id="saveClass">Lưu danh sách lớp</button><p>Danh sách lưu trên trình duyệt hiện tại, không gửi lên máy chủ. Không nhập thông tin nhạy cảm.</p></div><label class="field">Chọn lớp<select id="classSelect"><option value="">— Chọn hoặc tạo lớp —</option></select></label><div class="options"><label><input id="noRepeat" type="checkbox" checked> Không gọi lại em đã được chọn</label><label class="field">Thời gian mỗi lượt<select id="duration"><option value="24">Nhanh · 24 giây</option><option value="32" selected>Vui nhộn · 32 giây</option><option value="44">Hồi hộp · 44 giây</option></select></label></div><button id="testBark" class="test-bark" type="button">🔊 Thử tiếng chó</button><p class="help" id="audioStatus" role="status">Âm thanh phát sau khi bấm Bắt đầu hoặc Thử tiếng chó.</p><label class="voice-option"><input id="voiceOn" type="checkbox" checked> Lời thoại tiếng Việt</label><button id="testVoice" class="test-bark" type="button">🗣 Thử lời thoại</button><p class="help" id="voiceStatus" role="status">Đang kiểm tra giọng đọc tiếng Việt…</p><div class="list-tools"><button id="selectAll" type="button">Chọn tất cả</button><button id="selectNone" type="button">Bỏ chọn</button><button id="reset" type="button">↻ Vòng mới</button></div><label class="field">Tìm học sinh<input id="search" type="search" placeholder="Nhập tên hoặc số thứ tự" autocomplete="off"></label><div id="students" class="student-list"></div><p class="help">Bỏ chọn học sinh vắng. Mỗi bạn được chọn có cơ hội như nhau. Hiện đủ nhân vật và họ tên học sinh được tích chọn; sân chơi giữ khung 16:9 với đội hình xếp tầng trước sau. Mực thức giấc và rượt đuổi tự động; thầy cô không cần điều khiển nhân vật.</p><p class="help">Lịch sử được lưu riêng theo tài khoản và lớp trên trình duyệt này. Kết thúc giữa lượt sẽ không tính là đã gọi.</p></div></details></aside></main>

<?php else: ?>
<div class="wrap">
  <header>
    <a class="back" href="/tien-ich.php#call">← Tiện ích gọi tên</a><h1><?= htmlspecialchars($title,ENT_QUOTES,'UTF-8') ?></h1>
    <p class="sub">Chọn lớp, kiểm tra danh sách học sinh và bắt đầu gọi tên.</p>
  </header>

  <div class="picker" id="picker" role="group" aria-label="Chọn trò chơi"></div>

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
  <aside class="game-settings" aria-label="Tùy chọn trò chơi">  <section class="card" id="participants"><div class="classroom-roster"><label for="className">Tên lớp</label><input id="className" type="text" maxlength="70" placeholder="Ví dụ: 10A1"><label for="classNames">Danh sách học sinh (mỗi dòng một tên)</label><textarea id="classNames" rows="4" placeholder="Nguyễn Văn A&#10;Trần Thị B"></textarea><button type="button" id="saveClass">Lưu danh sách lớp</button><p>Danh sách lưu trên trình duyệt hiện tại, không gửi lên máy chủ. Không nhập thông tin nhạy cảm.</p></div>
    <label class="roster-label">Chọn lớp<select id="classSelect"><option value="">— Nhập danh sách riêng —</option></select></label>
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

<?php endif; ?>
<script id="rosterData" type="application/json">{}</script>
<script src="/assets/js/classroom-roster.js?v=20261202-1"></script>
<?php if($game==='muc'): ?>
<script src="/assets/cds-muc-engine.js?v=20261202-1"></script>
<script src="/assets/cds-muc-motion.js?v=20261202-1"></script>
<script src="/assets/cds-muc-voice.js?v=20261202-1"></script>
<script src="/assets/cds-muc-audio.js?v=20261202-1"></script>
<script src="/assets/cds-muc-scene.js?v=20261202-1"></script>
<script src="/assets/cds-muc.js?v=20261202-1"></script>
<?php else: ?>
<script src="/assets/goi-ten/assets.js?v=20261202-1"></script>
<script src="/assets/goi-ten/audio.js?v=20261202-1"></script>
<script src="/assets/goi-ten/games.js?v=20261202-1"></script>
<?php endif; ?>
</body></html>