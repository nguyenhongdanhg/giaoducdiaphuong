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

<div class="reader-layout">
  <aside class="toc">
    <h4>Mục lục</h4>
    <?php foreach ($pages as $pg): ?>
      <a class="<?= (int)$pg['page_no']===$cur?'active':'' ?>" href="?book=<?= $bookId ?>&p=<?= $pg['page_no'] ?>">
        <?= (int)$pg['page_no'] ?>. <?= e($pg['title'] ?: '(không tiêu đề)') ?><?= $pg['needs_review'] ? ' 🔍' : '' ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <main class="reader-page">
    <?php if ($page['needs_review']): ?>
      <div class="callout">🔍 Trang này có nội dung <strong>chưa rõ</strong> — cần đối chiếu với nguồn gốc trước khi tin cậy.</div>
    <?php endif; ?>
    <h2 style="color:var(--blue);margin-bottom:16px"><?= e($page['title']) ?></h2>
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
      <?= $prev ? '<a href="?book='.$bookId.'&p='.$prev.'">← Trang trước</a>' : '<span></span>' ?>
      <span style="color:var(--muted)">Trang <?= (int)$page['page_no'] ?></span>
      <?= $next ? '<a href="?book='.$bookId.'&p='.$next.'">Trang sau →</a>' : '<span></span>' ?>
    </nav>
  </main>
</div>

<footer class="site-footer" style="padding:16px"><div class="bottom">© <?= date('Y') ?> Giaoducdiaphuong.com — Nguồn học liệu được ghi rõ trên từng trang</div></footer>
</body></html>
