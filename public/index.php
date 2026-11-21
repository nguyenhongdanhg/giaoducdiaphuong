<?php
// Tìm config.php: cùng cấp (cPanel) hoặc lùi 1 cấp (local: public/ là docroot)
$__c = file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
require $__c;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(SITE_NAME) ?> — Sách điện tử tương tác</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container">
    <a class="logo" href="/"><span class="mark">📖</span> Giáo dục địa phương</a>
    <nav class="main">
      <a href="/" class="active">Trang chủ</a>
      <a href="/thu-vien.php">Thư viện sách</a>
      <a href="/admin/" class="btn-login">Đăng nhập</a>
    </nav>
  </div>
</header>

<section class="hero">
  <div class="container">
    <div class="hero-text">
      <h1>Sách điện tử tương tác<br><span>Giáo dục địa phương Tuyên Quang</span></h1>
      <p>Nền tảng học liệu lớp 1–12, hợp nhất từ hai bộ học liệu, mỗi nội dung đều đối chiếu với nguồn gốc. Học sinh đọc sách, xem bản đồ, luyện tập trực tuyến.</p>
      <div class="hero-actions">
        <a class="btn primary" href="/thu-vien.php">📚 Vào thư viện</a>
        <a class="btn accent" href="#lop">Chọn lớp của bạn</a>
      </div>
    </div>
    <div class="hero-art" aria-hidden="true"></div>
  </div>
</section>

<section class="grades container" id="lop">
  <div class="head"><h2>Chọn lớp</h2><div class="line"></div></div>
  <div class="grade-grid">
    <?php for ($i = 1; $i <= 12; $i++): ?>
      <a class="grade-btn" href="/thu-vien.php?lop=<?= $i ?>"><?= $i ?><small>Lớp <?= $i ?></small></a>
    <?php endfor; ?>
  </div>
</section>

<section class="section container">
  <div class="section-h">
    <h2>Sách nổi bật</h2>
    <a href="/thu-vien.php">Xem tất cả →</a>
  </div>
  <div class="book-grid">
  <?php
  $books = db()->query("SELECT b.*, g.name AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id WHERE b.status='da_xuat_ban' ORDER BY b.updated_at DESC LIMIT 8")->fetchAll();
  if (!$books) echo '<p>Chưa có sách đã xuất bản. Hãy đăng nhập quản trị để nhập học liệu.</p>';
  $c = 1;
  foreach ($books as $b): ?>
    <a class="book-card" href="/doc.php?book=<?= $b['id'] ?>">
      <div class="cover c<?= ($c++ % 4) + 1 ?>"><?= e(mb_substr($b['title'],0,50)) ?></div>
      <div class="body">
        <h3><?= e($b['title']) ?></h3>
        <div class="meta"><?= e($b['grade_name'] ?: 'Đang cập nhật') ?></div>
        <span class="tag <?= $b['source_type']==='nguon'?'tag-nguon':'tag-hopnhat' ?>">
          <?= $b['source_type']==='nguon' ? '📄 Tài liệu nguồn' : '🔀 Nội dung hợp nhất' ?>
        </span>
      </div>
    </a>
  <?php endforeach; ?>
  </div>
</section>

<footer class="site-footer">
  <div class="container">
    <div class="cols">
      <div>
        <h4>📖 Giáo dục địa phương</h4>
        <p>Nền tảng sách điện tử tương tác giáo dục địa phương Tuyên Quang, phục vụ học sinh lớp 1–12 và dự án khoa học kỹ thuật.</p>
      </div>
      <div>
        <h4>Liên kết</h4>
        <p><a href="/thu-vien.php">Thư viện sách</a><br><a href="/admin/">Quản trị</a></p>
      </div>
      <div>
        <h4>Nguyên tắc nội dung</h4>
        <p>Mọi học liệu đều ghi nguồn đối chiếu. Nội dung chưa rõ được đánh dấu kiểm tra minh bạch.</p>
      </div>
    </div>
    <div class="bottom">© <?= date('Y') ?> Giaoducdiaphuong.com · Dự án KHKT</div>
  </div>
</footer>
</body>
</html>
