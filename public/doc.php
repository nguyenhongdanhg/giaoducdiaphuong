<?php
// Tìm config.php: cùng cấp (cPanel) hoặc lùi 1 cấp (local)
$__c = file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
require $__c;

$bookId = (int)($_GET['book'] ?? 0);
$st = db()->prepare("SELECT b.*, g.name AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id WHERE b.id=?");
$st->execute([$bookId]); $book = $st->fetch();
if (!$book || !in_array($book['status'], ['da_duyet','da_xuat_ban'])) { http_response_code(404); exit('Không tìm thấy sách hoặc sách chưa được duyệt.'); }

$st = db()->prepare("SELECT id, page_no, title, content, needs_review FROM pages WHERE book_id=? ORDER BY page_no");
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

function render_blocks(string $json): string {
    $blocks = json_decode($json, true);
    if (!is_array($blocks)) return '<p class="warn">⚠ Nội dung trang ở dạng chưa rõ cấu trúc — cần kiểm tra.</p>';
    $html = '';
    foreach ($blocks as $b) {
        switch ($b['type'] ?? '') {
            case 'paragraph': $html .= '<p>'.e($b['text'] ?? '').'</p>'; break;
            case 'heading':   $html .= '<h3>'.e($b['text'] ?? '').'</h3>'; break;
            case 'callout':   $html .= '<div class="callout">🔍 '.e($b['text'] ?? '').'</div>'; break;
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
  <?php if ($book['source_ref']): ?><span class="sourceref">Nguồn: <?= e($book['source_ref']) ?></span><?php endif; ?>
</header>

<div class="reader-layout">
  <aside class="toc">
    <h4>Mục lục</h4>
    <?php foreach ($pages as $pg): ?>
      <a class="<?= (int)$pg['page_no']===$cur?'active':'' ?>" href="?book=<?= $bookId ?>&p=<?= $pg['page_no'] ?>">
        <?= (int)$pg['page_no'] ?>. <?= e($pg['title'] ?: '(không tiêu đề)') ?>
        <?= $pg['needs_review'] ? ' 🔍' : '' ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <main class="reader-page">
    <?php if ($page['needs_review']): ?>
      <div class="callout">🔍 Trang này có nội dung <strong>chưa rõ</strong> — cần đối chiếu với nguồn gốc.</div>
    <?php endif; ?>
    <h2><?= e($page['title']) ?></h2>
    <div class="page-content"><?= render_blocks($page['content'] ?? '') ?></div>

    <?php if ($media): ?>
      <section class="media-list">
        <?php foreach ($media as $m): ?>
          <figure>
            <?php if ($m['type']==='image'): ?><img src="<?= e($m['url']) ?>" alt="<?= e($m['caption'] ?? '') ?>" loading="lazy">
            <?php elseif ($m['type']==='video'): ?><video controls src="<?= e($m['url']) ?>"></video>
            <?php else: ?><audio controls src="<?= e($m['url']) ?>"></audio><?php endif; ?>
            <figcaption><?= e($m['caption'] ?? '') ?><?= $m['is_original'] ? '' : ' · <em>phần bổ sung, không có trong nguyên bản</em>' ?>
              <?= $m['source'] ? ' — Nguồn: '.e($m['source']) : '' ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <nav class="pager">
      <?= $prev ? '<a href="?book='.$bookId.'&p='.$prev.'">← Trang trước</a>' : '<span></span>' ?>
      <span>Trang <?= (int)$page['page_no'] ?></span>
      <?= $next ? '<a href="?book='.$bookId.'&p='.$next.'">Trang sau →</a>' : '<span></span>' ?>
    </nav>
  </main>
</div>
<footer class="site-footer" style="padding:16px"><div class="bottom">© <?= date('Y') ?> Giaoducdiaphuong.com — Nguồn học liệu được ghi rõ trên từng trang</div></footer>
</body></html>
