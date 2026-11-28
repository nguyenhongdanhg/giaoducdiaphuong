<?php
require_once is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php';

require file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';

// Sách tham khảo gốc (bản scan PDF cũ): HG / TQ theo từng lớp
$grade = isset($_GET['lop']) ? (int)$_GET['lop'] : 1;
if ($grade < 1 || $grade > 12) $grade = 1;

$seri = trim($_GET['seri'] ?? 'hg');
if (!in_array($seri, ['hg','tq'], true)) $seri = 'hg';

$slug = $seri.$grade;
$rootAssets = is_dir(__DIR__.'/assets') ? __DIR__.'/assets' : dirname(__DIR__).'/assets';
$dir = $rootAssets.'/tham-khao/'.$slug;
$pages = [];
if (is_dir($dir)) {
    $files = glob($dir.'/p-*.jpg');
    natsort($files);
    foreach ($files as $f) $pages[] = 'assets/tham-khao/'.$slug.'/'.basename($f);
}
if (!$pages) { http_response_code(404); exit('Không tìm thấy bản scan sách tham khảo này.'); }

// Keep original files and source page numbering; hide the approval sheet in normal reading.
$decisionPage=null;
if(in_array($slug,['tq8','tq11'],true)&&count($pages)>1){$decisionPage=$pages[0];if(($_GET['phuluc']??'')!=='1')array_shift($pages);}
$names = ['hg' => 'Hà Giang cũ', 'tq' => 'Tuyên Quang cũ'];
$total = count($pages);
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sách tham khảo <?= e($names[$seri]) ?> — Lớp <?= $grade ?> — <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
.tk-body{background:#1c2433;color:#e8ecf4;min-height:100vh;overflow-x:hidden}
.tk-bar{background:#141b28;border-bottom:1px solid #2c3648;position:sticky;top:0;z-index:40}
.tk-bar .row{max-width:1100px;margin:0 auto;padding:10px 16px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.tk-bar a{color:#9fb3d9;text-decoration:none;font-weight:700}
.tk-bar a:hover{color:#fff}
.tk-bar .title{font-weight:800;color:#fff}
.flip-stage{perspective:2400px;max-width:900px;margin:22px auto;padding:0 12px}
.flip-frame{position:relative;width:100%;max-width:820px;aspect-ratio:2/1.46;margin:0 auto}
.leaf{position:absolute;top:0;width:50%;height:100%;background:#fff;overflow:hidden;backface-visibility:hidden}
.leaf.left{left:0;border-radius:8px 2px 2px 8px;box-shadow:inset -14px 0 22px -14px rgba(0,0,0,.35)}
.leaf.right{right:0;border-radius:2px 8px 8px 2px;box-shadow:inset 14px 0 22px -14px rgba(0,0,0,.35)}
.leaf img{width:100%;height:100%;object-fit:contain;display:block;background:#fff}
.leaf.flip-out{transform-origin:right center;animation:flipOut .6s ease-in forwards}
.leaf.flip-in{transform-origin:left center;animation:flipIn .6s ease-out forwards}
.leaf.back-flip-out{transform-origin:left center;animation:backOut .6s ease-in forwards}
.leaf.back-flip-in{transform-origin:right center;animation:backIn .6s ease-out forwards}
@keyframes flipOut{from{transform:rotateY(0)}to{transform:rotateY(-180deg)}}
@keyframes flipIn{from{transform:rotateY(180deg)}to{transform:rotateY(0)}}
@keyframes backOut{from{transform:rotateY(0)}to{transform:rotateY(180deg)}}
@keyframes backIn{from{transform:rotateY(-180deg)}to{transform:rotateY(0)}}
.page-num{position:absolute;bottom:6px;font-size:.72rem;color:#6b7686;background:rgba(255,255,255,.85);padding:1px 8px;border-radius:8px;z-index:5}
.leaf.left .page-num{left:8px}.leaf.right .page-num{right:8px}
.tk-ctrl{display:flex;justify-content:center;align-items:center;gap:14px;margin:18px 0 40px;flex-wrap:wrap}
.tk-ctrl button{padding:10px 22px;border:0;border-radius:10px;background:#0f3dba;color:#fff;font-weight:800;cursor:pointer;font-size:1rem}
.tk-ctrl button:hover{background:#2857c9}
.tk-ctrl button:disabled{background:#4a5870;color:#c7d3e6;cursor:not-allowed}
.tk-ctrl .pos{font-weight:700;color:#c6d2e6}
.tk-spine{position:absolute;left:50%;top:0;width:2px;height:100%;background:rgba(0,0,0,.25);transform:translateX(-50%);z-index:6;pointer-events:none}
.tk-note{max-width:820px;margin:0 auto;color:#8ea0bf;font-size:.9rem;text-align:center;padding:0 16px}
@media (max-width:640px){
  .flip-frame{aspect-ratio:auto;min-height:64vh}
  .leaf{position:static;width:100%;border-radius:8px!important;margin-bottom:8px;box-shadow:0 4px 14px rgba(0,0,0,.4)!important;display:none}
  .leaf.single{display:block}
  .tk-spine{display:none}
}
</style>
<link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"></head>
<body class="tk-body"><?php gddp_header("library"); ?>
<div class="tk-bar"><div class="row">
  <a href="/thu-vien.php?lop=<?= $grade ?>">← Thư viện lớp <?= $grade ?></a>
  <span class="title">Sách tham khảo: <?= e($names[$seri]) ?> — Lớp <?= $grade ?></span>
  <span style="margin-left:auto;display:flex;gap:8px">
    <?php foreach (range(1, 12) as $g): ?>
      <a href="/sach-tham-khao.php?lop=<?= $g ?>&seri=<?= $seri ?>" style="<?= $g===$grade?'color:#fff;text-decoration:underline':'' ?>">L<?= $g ?></a>
    <?php endforeach; ?>
  </span>
</div></div>

<?php if ($total): ?>
<?php if($decisionPage): ?><p class="tk-note"><a style="color:#b5d2ff" href="<?= e($decisionPage) ?>" target="_blank" rel="noopener">Xem trang quyết định của tài liệu gốc</a> · <a style="color:#b5d2ff" href="?lop=<?= $grade ?>&amp;seri=<?= e($seri) ?>&amp;phuluc=1">Xem đủ trang gốc</a></p><?php endif; ?>
<div class="flip-stage">
  <div class="flip-frame" id="frame"><div class="tk-spine"></div></div>
</div>
<div class="tk-ctrl">
  <button id="prev">← Trang trước</button>
  <span class="pos" id="pos"></span>
  <button id="next">Trang sau →</button>
</div>
<p class="tk-note">Bản scan nguyên bản sách Giáo dục địa phương <?= e($names[$seri]) ?> lớp <?= $grade ?> (<?= $total ?> trang) — chỉ dùng để đối chiếu tham khảo.</p>
<?php endif; ?>

<script>
const pages = <?= json_encode(array_values($pages)) ?>;
const N = pages.length;
const mobile = window.matchMedia('(max-width:640px)').matches;
let spread = 0;                 // index of left page of the opened spread
const maxSpread = Math.floor((N - 1) / 2); // page 0 = bìa, hiển thị một mình bên phải

const frame = document.getElementById('frame');
function img(i){ if(i < 0 || i >= N) return null; const im = new Image(); im.src = '/'+pages[i]; im.loading='eager'; return im; }
function pageNum(i){ return i === null ? '' : '<span class="page-num">'+(i+1)+'/'+N+'</span>'; }

function leaf(cls, i){
  const d = document.createElement('div');
  d.className = 'leaf '+cls;
  if (i !== null) { const im = img(i); d.appendChild(im); d.insertAdjacentHTML('beforeend', pageNum(i)); d.dataset.pg = i; }
  else d.style.visibility = 'hidden';
  return d;
}

function render(){
  frame.innerHTML = '<div class="tk-spine"></div>';
  if (mobile) { // single-page mode
    const i = spread === 0 ? 0 : spread * 2; // đơn giản: 1 trang/lượt
    const d = leaf('left single', Math.min(i, N-1));
    frame.appendChild(d); updatePos(i); return;
  }
  const L = spread === 0 ? null : spread * 2 - 1;
  const R = spread === 0 ? 0 : spread * 2;
  frame.appendChild(leaf('left', L));
  frame.appendChild(leaf('right', R));
  updatePos(R);
}
function updatePos(i){ document.getElementById('pos').textContent = (i===null||i<0) ? 'Bìa' : ('Trang '+Math.min(i+1,N)+' / '+N);
  document.getElementById('prev').disabled = spread === 0;
  document.getElementById('next').disabled = mobile ? (spread*1 >= N-1) : (spread >= maxSpread); }

function next(){
  if (document.getElementById('next').disabled) return;
  const right = frame.querySelector('.leaf.right');
  if (right && !mobile) {
    const rPg = parseInt(right.dataset.pg, 10);
    const nl = leaf('left', rPg === 0 ? null : rPg + 1);
    nl.classList.add('back-flip-in'); // trang mới bên trái xoay vào
    frame.appendChild(nl);
    right.classList.add('flip-out');
    setTimeout(() => { spread = Math.min(spread + 1, maxSpread); render(); }, 600);
  } else { spread = Math.min(spread + 1, mobile ? N-1 : maxSpread); render(); }
}
function prev(){
  if (document.getElementById('prev').disabled) return;
  if (!mobile) { const left = frame.querySelector('.leaf.left');
    if (left) { left.classList.add('back-flip-out'); }
    setTimeout(() => { spread = Math.max(spread - 1, 0); render(); }, 600);
  } else { spread = Math.max(spread - 1, 0); render(); }
}
document.getElementById('next').onclick = next;
document.getElementById('prev').onclick = prev;
document.addEventListener('keydown', e => { if (e.key === 'ArrowRight') next(); if (e.key === 'ArrowLeft') prev(); });
render();
</script>
</body></html>

