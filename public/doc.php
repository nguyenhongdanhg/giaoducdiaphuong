<?php
require __DIR__.'/config/config.php';
$bookId = (int)($_GET['book'] ?? 0);
$st = db()->prepare("SELECT b.*, g.name AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id WHERE b.id=?");
$st->execute([$bookId]); $book = $st->fetch();
if (!$book || !in_array($book['status'], ['da_duyet','da_xuat_ban'])) { http_response_code(404); exit('Không tìm thấy sách hoặc sách chưa được duyệt.'); }

$st = db()->prepare("SELECT id,page_no,title,content,needs_review FROM pages WHERE book_id=? ORDER BY page_no");
$st->execute([$bookId]); $pages = $st->fetchAll();
if (!$pages) exit('Sách chưa có trang nào.');

$cur = (int)($_GET['p'] ?? 0);
$overview = $cur === 0;
if (!$cur) $cur = $pages[0]['page_no'];
$page = null;
foreach ($pages as $pg) if ((int)$pg['page_no'] === $cur) $page = $pg;
if (!$page) $page = $pages[0];
$idx = array_search($page, $pages, true);
$prev = $pages[$idx-1]['page_no'] ?? null;
$next = $pages[$idx+1]['page_no'] ?? null;

$st = db()->prepare("SELECT * FROM media WHERE page_id=?");
$st->execute([$page['id']]); $media = $st->fetchAll();

// địa điểm gắn với trang này
$st = db()->prepare("SELECT p.* FROM places p JOIN page_places pp ON pp.place_id=p.id WHERE pp.page_id=?");
$st->execute([$page['id']]); $places = $st->fetchAll();

// câu hỏi luyện tập (chỉ đã duyệt)
$st = db()->prepare("SELECT * FROM questions WHERE (page_id=? OR book_id=?) AND status='da_duyet' ORDER BY id");
$st->execute([$page['id'], $bookId]); $quiz = $st->fetchAll();

function render_blocks(string $json): string {
    $blocks = json_decode($json, true);
    if (!is_array($blocks)) return '<div class="callout">⚠ Nội dung trang ở dạng chưa rõ cấu trúc — cần kiểm tra.</div>';
    $html = '';
    foreach ($blocks as $b) {
        switch ($b['type'] ?? '') {
            case 'paragraph': $html .= '<p>'.e($b['text'] ?? '').'</p>'; break;
            case 'heading':   $html .= '<h3 style="color:var(--blue);margin:18px 0 8px">'.e($b['text'] ?? '').'</h3>'; break;
            case 'callout':   $html .= '<div class="callout">🔍 <strong>Điểm cần kiểm tra:</strong> '.e($b['text'] ?? '').'</div>'; break;
            case 'image':     $html .= '<figure style="margin:18px 0"><img src="'.e($b['text'] ?? '').'" alt="" loading="lazy" style="width:100%;border-radius:12px"></figure>'; break;
            case 'video':     $html .= '<figure style="margin:18px 0;position:relative;padding-top:56.25%;border-radius:12px;overflow:hidden"><iframe src="'.e($b['text'] ?? '').'" style="position:absolute;inset:0;width:100%;height:100%;border:0" allowfullscreen loading="lazy"></iframe></figure>'; break;
            case 'quote':     $html .= '<blockquote style="margin:18px 0;padding:14px 20px;border-left:4px solid var(--blue);background:var(--blue-soft);border-radius:0 12px 12px 0;font-style:italic">'.e($b['text'] ?? '').'</blockquote>'; break;
            case 'list':
                $items = array_filter(array_map('trim', explode("\n", $b['text'] ?? '')));
                $html .= '<ul style="margin:12px 0 12px 22px">'.implode('', array_map(fn($it) => '<li style="margin:6px 0">'.e($it).'</li>', $items)).'</ul>';
                break;
            default:          $html .= '<div class="callout">⚠ Khối chưa hỗ trợ: '.e($b['type'] ?? '?').'</div>';
        }
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($book['title']) ?> — Trình đọc</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body class="reader-body">
<header class="reader-header">
  <a class="back" href="/thu-vien.php">← Thư viện</a>
  <strong><?= e($book['title']) ?></strong>
  <?php if ($book['source_ref']): ?><span class="sourceref">📄 Nguồn: <?= e($book['source_ref']) ?></span><?php endif; ?>
</header>

<?php if ($overview): ?>
<main style="max-width:1080px;margin:0 auto;padding:28px 18px 40px">
  <section style="border-radius:18px;padding:34px 30px;color:#fff;background:linear-gradient(135deg,#0f3dba,#1e63d0 55%,#7c3aed);box-shadow:0 18px 40px rgba(15,61,186,.28)">
    <p style="margin:0 0 6px;opacity:.85;font-size:.9rem;font-weight:600;letter-spacing:.04em">SÁCH GIÁO DỤC ĐỊA PHƯƠNG<?= $book['grade_name'] ? ' · '.e($book['grade_name']) : '' ?></p>
    <h1 style="margin:0 0 10px;font-size:1.7rem"><?= e($book['title']) ?></h1>
    <p style="margin:0;opacity:.92"><?= e($book['description'] ?: 'Thư viện học liệu số — nội dung bám sát chương trình Giáo dục địa phương.') ?></p>
    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:18px">
      <span style="background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);border-radius:999px;padding:6px 14px;font-size:.85rem">📖 <?= count($pages) ?> bài học</span>
      <span style="background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);border-radius:999px;padding:6px 14px;font-size:.85rem"><?= $book['source_type']==='nguon' ? '📄 Tài liệu nguồn' : '🔀 Nội dung hợp nhất' ?></span>
      <?php if ($book['source_ref']): ?><span style="background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);border-radius:999px;padding:6px 14px;font-size:.85rem">Nguồn: <?= e($book['source_ref']) ?></span><?php endif; ?>
    </div>
    <a href="?book=<?= $bookId ?>&p=<?= $pages[0]['page_no'] ?>" style="display:inline-block;margin-top:20px;background:#fff;color:var(--blue);font-weight:700;padding:11px 26px;border-radius:999px;text-decoration:none">📖 Đọc từ đầu</a>
  </section>

  <h2 style="color:var(--blue);margin:30px 0 6px">Nội dung sách</h2>
  <p style="color:var(--muted);margin:0 0 18px">Chọn một chủ đề để bắt đầu học.</p>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px">
    <?php foreach ($pages as $i => $pg): ?>
    <a href="?book=<?= $bookId ?>&p=<?= $pg['page_no'] ?>" style="display:flex;gap:14px;align-items:flex-start;text-decoration:none;color:inherit;background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;box-shadow:0 4px 14px rgba(20,40,90,.07);transition:transform .18s,box-shadow .18s" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 10px 24px rgba(20,40,90,.13)'" onmouseout="this.style.transform='';this.style.boxShadow='0 4px 14px rgba(20,40,90,.07)'">
      <span style="flex:none;width:44px;height:44px;display:grid;place-items:center;border-radius:12px;font-weight:800;color:#fff;background:linear-gradient(135deg,var(--blue),#7c3aed)"><?= $i+1 ?></span>
      <span>
        <strong style="display:block;margin-bottom:4px"><?= e($pg['title'] ?: '(chưa có tiêu đề)') ?></strong>
        <span style="color:var(--muted);font-size:.85rem">Bài <?= $i+1 ?> · <?= mb_strlen(trim(strip_tags(render_blocks($pg['content'] ?? '')))) > 0 ? 'có nội dung' : 'chưa soạn' ?></span>
        <?php if ($pg['needs_review']): ?><span style="display:inline-block;margin-top:6px;background:#fff7ed;color:#b45309;border:1px solid #fdba74;border-radius:999px;padding:2px 10px;font-size:.78rem">🔍 cần kiểm tra</span><?php endif; ?>
      </span>
    </a>
    <?php endforeach; ?>
  </div>
</main>
<?php else: ?>
<div class="reader-layout">
  <aside class="toc">
    <h4>Nội dung sách</h4>
    <?php foreach ($pages as $pg): ?>
      <a class="<?= (int)$pg['page_no']===$cur?'active':'' ?>" href="?book=<?= $bookId ?>&p=<?= $pg['page_no'] ?>">
        <?= (int)$pg['page_no'] ?>. <?= e($pg['title'] ?: '(không tiêu đề)') ?><?= $pg['needs_review'] ? ' 🔍' : '' ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <main class="reader-page">
    <a href="?book=<?= $bookId ?>" style="display:inline-block;margin-bottom:14px;font-size:.9rem;color:var(--blue);text-decoration:none">← Về trang chủ đề sách</a>
    <?php if ($page['needs_review']): ?>
      <div class="callout">🔍 Bài này có nội dung <strong>chưa rõ</strong> — cần đối chiếu với nguồn gốc trước khi tin cậy.</div>
    <?php endif; ?>
    <h2 style="color:var(--blue);margin-bottom:16px">Bài <?= $page['page_no'] ?>: <?= e($page['title']) ?></h2>
    <div class="page-content"><?= render_blocks($page['content'] ?? '') ?></div>

    <?php if ($media): ?>
      <section class="media-list">
        <?php foreach ($media as $m): ?>
          <figure style="margin:18px 0">
            <?php if ($m['type']==='image'): ?><img src="<?= e($m['url']) ?>" alt="<?= e($m['caption'] ?? '') ?>" loading="lazy">
            <?php elseif ($m['type']==='video'): ?><video controls src="<?= e($m['url']) ?>" style="width:100%"></video>
            <?php else: ?><audio controls src="<?= e($m['url']) ?>" style="width:100%"></audio><?php endif; ?>
            <figcaption><?= e($m['caption'] ?? '') ?><?= $m['is_original']?'':' · <em>phần bổ sung, không có trong nguyên bản</em>' ?><?= $m['source'] ? ' — Nguồn: '.e($m['source']) : '' ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <?php if ($places): ?>
      <section class="callout" style="background:var(--blue-soft);border-left-color:var(--blue)">
        <strong>🗺️ Địa điểm liên quan:</strong>
        <ul style="margin:8px 0 0 20px">
        <?php foreach ($places as $pl): ?>
          <li><?= e($pl['name']) ?> — <code><?= e($pl['lat']) ?>, <?= e($pl['lng']) ?></code>
          <?= $pl['verified'] ? '✅' : '⚠ chưa kiểm chứng' ?>
          <?= $pl['address'] ? ' · '.e($pl['address']) : '' ?></li>
        <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php if ($quiz): ?>
      <section class="panel" style="margin-top:22px">
        <h2>❓ Luyện tập</h2>
        <?php foreach ($quiz as $i => $q): ?>
          <div style="border:1px solid var(--line);border-radius:10px;padding:14px;margin-bottom:10px">
            <p><strong>Câu <?= $i+1 ?>.</strong> <?= e($q['question']) ?></p>
            <details style="margin-top:8px">
              <summary style="cursor:pointer;color:var(--blue);font-weight:600">Xem đáp án</summary>
              <p style="margin-top:8px"><strong>Đáp án:</strong> <?= e($q['answer']) ?></p>
              <?php if ($q['explanation']): ?><p><strong>Giải thích:</strong> <?= e($q['explanation']) ?></p><?php endif; ?>
              <?php if ($q['source']): ?><p style="color:var(--muted);font-size:13px">📄 Nguồn: <?= e($q['source']) ?></p><?php endif; ?>
            </details>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <nav class="pager">
      <?= $prev ? '<a href="?book='.$bookId.'&p='.$prev.'">← Bài trước</a>' : '<span></span>' ?>
      <a href="?book=<?= $bookId ?>" style="color:var(--blue);font-weight:600;text-decoration:none">☰ Nội dung sách</a>
      <?= $next ? '<a href="?book='.$bookId.'&p='.$next.'">Bài sau →</a>' : '<span></span>' ?>
    </nav>
  </main>
</div>
<?php endif; ?>

<footer class="site-footer" style="padding:16px"><div class="bottom">© <?= date('Y') ?> Giaoducdiaphuong.com — Nguồn học liệu được ghi rõ trên từng trang</div></footer>
</body></html>
