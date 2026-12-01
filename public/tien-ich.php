<?php
/** Trang tiện ích lớp học: vòng quay may mắn gọi tên ngẫu nhiên, đếm ngược, bấm giờ. Không ghi dữ liệu. */
require __DIR__.'/../inc/site_ui.php';
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tiện ích lớp học — Học liệu số giáo dục địa phương</title>
<meta name="description" content="Vòng quay may mắn gọi tên học sinh ngẫu nhiên, đồng hồ đếm ngược và bấm giờ cho giáo viên.">
<style>
:root{--brand:#1535e1;--brand-dark:#1a2c8f;--brand-light:#8eb5ff;--accent:#fe4a16;--accent-light:#ffa070;--ink:#fff}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Be Vietnam Pro',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;line-height:1.55;-webkit-font-smoothing:antialiased;
  min-height:100vh;color:var(--ink);
  background:linear-gradient(135deg,#1a2c8f 0%,#1535e1 45%,#7e1b11 100%);background-attachment:fixed}
.wrap{max-width:1200px;margin:0 auto;padding:32px 16px 64px}
.hero{text-align:center;margin-bottom:28px}
.hero h1{font-size:clamp(1.8rem,4vw,2.6rem);font-weight:800;
  background:linear-gradient(135deg,#fff 0%,#bcd3ff 50%,#ffc7a8 100%);background-size:200% auto;
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  animation:shimmerText 4s linear infinite}
@keyframes shimmerText{0%{background-position:0% 50%}100%{background-position:200% 50%}}
.hero p{color:rgba(255,255,255,.7);margin-top:10px;font-size:1.05rem}
.tabs{display:flex;justify-content:center;gap:10px;margin-bottom:28px;flex-wrap:wrap}
.tab-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 22px;border-radius:14px;cursor:pointer;
  font:500 1rem 'Be Vietnam Pro',sans-serif;border:1px solid rgba(255,255,255,.3);color:#fff;
  background:rgba(255,255,255,.12);backdrop-filter:blur(8px);transition:.2s}
.tab-btn:hover{background:rgba(255,255,255,.22)}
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
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 30px;border-radius:14px;cursor:pointer;
  font:500 1.05rem 'Be Vietnam Pro',sans-serif;border:0;transition:.2s}
.btn-dark{background:var(--brand);color:#fff;box-shadow:0 8px 20px rgba(21,53,225,.4)}
.btn-dark:hover{background:var(--brand-dark);transform:translateY(-2px)}
.btn-dark:disabled{opacity:.4;cursor:not-allowed;transform:none}
.btn-ghost{background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3)}
.btn-ghost:hover{background:rgba(255,255,255,.25)}
.btn-sm{padding:7px 14px;border-radius:10px;font-size:.9rem}
.winner{margin-top:18px;text-align:center;animation:fadeUp .5s cubic-bezier(.16,1,.3,1)}
.winner .label{color:rgba(255,255,255,.6);font-size:.95rem}
.winner .name{font-size:1.7rem;font-weight:800;margin-top:4px;
  background:linear-gradient(135deg,#fff,#bcd3ff,#ffc7a8);background-size:200% auto;
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  animation:shimmerText 4s linear infinite}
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
.dial .time.done{color:#4ade80}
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
.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
</style>
</head>
<body>
<?php gddp_header('tien-ich'); ?>
<div class="wrap">
  <div class="hero">
    <h1>Tiện ích lớp học</h1>
    <p>Vòng quay may mắn gọi tên học sinh ngẫu nhiên, đồng hồ đếm ngược và bấm giờ hỗ trợ dạy học.</p>
  </div>

  <div class="tabs" role="tablist">
    <button class="tab-btn active" id="tab-wheel" role="tab" aria-selected="true" aria-controls="panel-wheel" onclick="switchTab('wheel')">🎡 Vòng quay may mắn</button>
    <button class="tab-btn" id="tab-timer" role="tab" aria-selected="false" aria-controls="panel-timer" onclick="switchTab('timer')">⏱️ Đồng hồ</button>
  </div>

  <!-- ============ VÒNG QUAY ============ -->
  <section class="panel active" id="panel-wheel" role="tabpanel" aria-labelledby="tab-wheel">
    <div class="grid">
      <div class="card wheel-box">
        <div class="pointer" aria-hidden="true"></div>
        <canvas id="wheel" width="380" height="380" aria-label="Vòng quay may mắn"></canvas>
        <button class="btn btn-dark" id="spinBtn" style="margin-top:24px" onclick="spin()">Quay ngay</button>
        <div class="winner" id="winnerBox" hidden>
          <div class="label">Người được chọn là:</div>
          <div class="name" id="winnerName"></div>
        </div>
        <div class="hint">Mẹo: bấm F11 để chiếu toàn màn hình trước khi quay cho học sinh dễ xem.</div>
      </div>
      <div class="card">
        <div class="name-input">
          <input id="nameInput" placeholder="Nhập tên học sinh…" maxlength="60"
                 onkeydown="if(event.key==='Enter'){addName()}">
          <button class="btn btn-dark btn-sm" onclick="addName()">＋ Thêm</button>
        </div>
        <div class="chips" id="chips"></div>
        <label class="field-label" for="bulkNames">Danh sách nhanh (mỗi tên một dòng)</label>
        <textarea id="bulkNames" rows="6" placeholder="Nguyễn Văn A&#10;Trần Thị B&#10;Lê Văn C" oninput="onBulkChange()"></textarea>
        <div class="count-note" id="countNote"></div>
      </div>
    </div>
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
          <button class="btn btn-dark btn-sm" id="cdToggle" onclick="cdToggle()">▶ Bắt đầu</button>
          <button class="btn btn-ghost btn-sm" onclick="cdReset()">↺ Đặt lại</button>
        </div>
      </div>
      <!-- Bấm giờ -->
      <div class="card">
        <div class="tool-title">⏱️ Bấm giờ</div>
        <div class="sw-display" id="swDisplay">00:00.00</div>
        <div class="controls">
          <button class="btn btn-dark btn-sm" id="swToggle" onclick="swToggle()">▶ Bắt đầu</button>
          <button class="btn btn-ghost btn-sm" id="swLapBtn" onclick="swLap()" disabled>Lap</button>
          <button class="btn btn-ghost btn-sm" onclick="swReset()">↺ Đặt lại</button>
        </div>
        <div class="laps" id="lapsBox" hidden>
          <table><tbody id="lapsBody"></tbody></table>
        </div>
      </div>
    </div>
  </section>
</div>

<script>
'use strict';
/* ===== Tabs ===== */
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

/* ===== Vòng quay may mắn ===== */
var WHEEL_COLORS=['#1535e1','#fe4a16','#1a2c8f','#ffa070','#3266ff','#c62309','#8eb5ff','#7e1b11'];
var entries=[],spinning=false,rotation=0;

function loadNames(){
  try{
    var raw=localStorage.getItem('gddp_wheel_names')||'';
    document.getElementById('bulkNames').value=raw;
    parseNames(raw);
  }catch(e){parseNames('');}
  drawWheel(0);
}
function parseNames(raw){
  entries=raw.split(/[\n,;]+/).map(function(s){return s.trim()}).filter(Boolean);
}
function onBulkChange(){
  var raw=document.getElementById('bulkNames').value;
  parseNames(raw);
  try{localStorage.setItem('gddp_wheel_names',raw)}catch(e){}
  drawWheel(0);
  renderChips();
  setWinner(null);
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
function removeName(i){
  var list=entries.slice();
  list.splice(i,1);
  document.getElementById('bulkNames').value=list.join('\n');
  onBulkChange();
}
function renderChips(){
  var box=document.getElementById('chips');
  box.innerHTML='';
  entries.forEach(function(name,i){
    var chip=document.createElement('span');
    chip.className='chip';
    chip.textContent=name+' ';
    var x=document.createElement('button');
    x.type='button';x.textContent='✕';x.setAttribute('aria-label','Xoá '+name);
    x.onclick=function(){removeName(i)};
    chip.appendChild(x);
    box.appendChild(chip);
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
function spin(){
  if(spinning||!entries.length)return;
  spinning=true;setWinner(null);renderChips();
  document.getElementById('spinBtn').disabled=true;
  var winIdx=Math.floor(Math.random()*entries.length);
  var arc=360/entries.length;
  var target=360*6+(360-(winIdx*arc+arc/2));
  var startRot=rotation%360,duration=4500,t0=performance.now();
  function frame(now){
    var p=Math.min((now-t0)/duration,1);
    var eased=1-Math.pow(1-p,5);
    rotation=startRot+(target-startRot)*eased;
    drawWheel(rotation*Math.PI/180);
    if(p<1){requestAnimationFrame(frame);}
    else{spinning=false;setWinner(entries[winIdx]);
      document.getElementById('spinBtn').disabled=entries.length===0;}
  }
  requestAnimationFrame(frame);
}

/* ===== Đếm ngược ===== */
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
  if(cdLeft<=0){cdLeft=0;cdStop();cdBeep();}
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
function cdBeep(){
  try{
    var ctx=new (window.AudioContext||window.webkitAudioContext)();
    var osc=ctx.createOscillator(),gain=ctx.createGain();
    osc.connect(gain);gain.connect(ctx.destination);
    osc.frequency.value=880;
    gain.gain.setValueAtTime(.3,ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(.01,ctx.currentTime+1);
    osc.start();osc.stop(ctx.currentTime+1);
  }catch(e){}
}
document.getElementById('cdPresets').addEventListener('click',function(e){
  var btn=e.target.closest('.preset');if(!btn||cdRunning)return;
  document.querySelectorAll('.preset').forEach(function(b){b.classList.remove('active')});
  btn.classList.add('active');
  cdMinutes=parseInt(btn.getAttribute('data-m'),10);
  cdLeft=cdMinutes*60;cdPaint();
});

/* ===== Bấm giờ ===== */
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

/* ===== Khởi tạo ===== */
loadNames();
renderChips();
cdPaint();
</script>
</body>
</html>
