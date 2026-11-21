<?php
// Tìm config.php: cùng cấp (cPanel) hoặc lùi 1 cấp (local)
$__c = file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
require $__c;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container">
    <a class="logo" href="/">📗 <?= e(SITE_NAME) ?></a>
    <nav>
      <a href="/thu-vien.php">Thư viện sách</a>
      <a href="/admin/">Quản trị</a>
    </nav>
  </div>
</header>

<section class="hero">
  <div class="container">
    <h1>Sách điện tử giáo dục địa phương<br>Tuyên Quang · Lớp 1–12</h1>
    <p><?= e(SITE_DESC) ?></p>
    <div class="grade-picker">
      <?php for ($i = 1; $i <= 12; $i++): ?>
        <a class="grade-btn" href="/thu-vien.php?lop=<?= $i ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  </div>
</section>

<section class="container featured">
  <h2>Sách nổi bật</h2>
  <div class="book-grid">
  <?php
  $books = db()->query("SELECT b.*, g.name AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id WHERE b.status='da_xuat_ban' ORDER BY b.updated_at DESC LIMIT 8")->fetchAll();
  if (!$books) echo '<p>Chưa có sách đã xuất bản. Hãy đăng nhập quản trị để nhập học liệu.</p>';
  foreach ($books as $b): ?>
    <a class="book-card" href="/doc.php?book=<?= $b['id'] ?>">
      <div class="cover"><?= e(mb_substr($b['title'],0,40)) ?></div>
      <div class="meta"><?= e($b['grade_name'] ?: '—') ?> · <?= $b['source_type']==='nguon' ? 'Tài liệu nguồn' : 'Nội dung hợp nhất' ?></div>
    </a>
  <?php endforeach; ?>
  </div>
</section>

<footer class="site-footer container">
  <p>Giáo dục địa phương Tuyên Quang · Dữ liệu học liệu phải đối chiếu với nguồn gốc trước khi sử dụng.</p>
</footer>
</body>
</html>
