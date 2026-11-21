<?php
require __DIR__.'/config/config.php';
$grade = isset($_GET['lop']) ? (int)$_GET['lop'] : null;
$q = trim($_GET['q'] ?? '');

$sql = "SELECT b.*, g.name AS grade_name, t.title AS topic_title
        FROM books b LEFT JOIN grades g ON g.id=b.grade_id LEFT JOIN topics t ON t.id=b.topic_id
        WHERE b.status IN ('da_duyet','da_xuat_ban')";
$params = [];
if ($grade) { $sql .= " AND b.grade_id=?"; $params[] = $grade; }
if ($q !== '') { $sql .= " AND b.title LIKE ?"; $params[] = "%$q%"; }
$sql .= " ORDER BY b.grade_id, b.title";
$st = db()->prepare($sql); $st->execute($params); $books = $st->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Thư viện sách — <?= e(SITE_NAME) ?></title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<header class="site-header"><div class="container">
  <a class="logo" href="/"><span class="mark">📖</span> Giáo dục địa phương</a>
  <nav class="main">
    <a href="/">Trang chủ</a>
    <a href="/thu-vien.php" class="active">Thư viện sách</a>
    <a href="/admin/" class="btn-login">Đăng nhập</a>
  </nav>
</div></header>

<main class="container">
  <section class="section">
    <div class="section-h"><h2>Thư viện sách</h2></div>
    <form method="get" class="filters">
      <input type="search" name="q" placeholder="🔎 Tìm sách theo tên..." value="<?= e($q) ?>">
      <select name="lop" onchange="this.form.submit()">
        <option value="">Tất cả các lớp</option>
        <?php for ($i=1; $i<=12; $i++): ?>
          <option value="<?= $i ?>" <?= $grade===$i?'selected':'' ?>>Lớp <?= $i ?></option>
        <?php endfor; ?>
      </select>
      <button type="submit">Tìm sách</button>
    </form>

    <div class="book-grid">
    <?php if (!$books) echo '<p>Không tìm thấy sách phù hợp.</p>'; $c = 1;
    foreach ($books as $b): ?>
      <a class="book-card" href="/doc.php?book=<?= $b['id'] ?>">
        <div class="cover c<?= ($c++ % 4) + 1 ?>"><?= e(mb_substr($b['title'],0,50)) ?></div>
        <div class="body">
          <h3><?= e($b['title']) ?></h3>
          <div class="meta"><?= e($b['grade_name'] ?: 'Đang cập nhật') ?><?= $b['topic_title'] ? ' · '.e($b['topic_title']) : '' ?></div>
          <span class="tag <?= $b['source_type']==='nguon'?'tag-nguon':'tag-hopnhat' ?>">
            <?= $b['source_type']==='nguon' ? '📄 Tài liệu nguồn' : '🔀 Nội dung hợp nhất' ?>
          </span>
        </div>
      </a>
    <?php endforeach; ?>
    </div>
  </section>
</main>

<footer class="site-footer"><div class="container">
  <div class="bottom">© <?= date('Y') ?> Giaoducdiaphuong.com · Mọi học liệu đều ghi nguồn đối chiếu</div>
</div></footer>
</body></html>
