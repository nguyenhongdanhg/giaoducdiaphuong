<?php
// Tìm config.php: cùng cấp (cPanel) hoặc lùi 1 cấp (local)
$__c = file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
require $__c;


// Đăng xuất
if (isset($_GET['logout'])) { session_destroy(); header('Location: /admin/'); exit; }

// Đã đăng nhập → bảng điều khiển
if (isset($_SESSION['uid'])) {
    $st = db()->query("SELECT b.*, g.name AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id ORDER BY b.updated_at DESC");
    $books = $st->fetchAll();

    // Thao tác đổi trạng thái (quy trình duyệt)
    if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['book_id'], $_POST['action'])) {
        $allowed = [
            'gui_duyet' => ['nhap', 'cho_duyet'],
            'duyet'     => ['cho_duyet', 'da_duyet'],
            'xuat_ban'  => ['da_duyet', 'da_xuat_ban'],
            'tra_lai'   => ['cho_duyet', 'nhap'],
        ];
        $act = $_POST['action'];
        if (isset($allowed[$act])) {
            [$from, $to] = $allowed[$act];
            $u = db()->prepare("UPDATE books SET status=? WHERE id=? AND status=?");
            $u->execute([$to, (int)$_POST['book_id'], $from]);
            db()->prepare("INSERT INTO audit_log (user_id, action, entity, entity_id) VALUES (?,?, 'book', ?)")
               ->execute([$_SESSION['uid'], $act, (int)$_POST['book_id']]);
        }
        header('Location: .'); exit;
    }
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quản trị — <?= e(SITE_NAME) ?></title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<header class="site-header"><div class="container">
  <a class="logo" href="/">📗 Quản trị</a>
  <nav><a href="/">Xem trang chủ</a> <a href="/admin/?logout=1">Đăng xuất (<?= e($_SESSION['name']) ?>)</a></nav>
</div></header>
<main class="container">
  <h1>Sách</h1>
  <table class="list">
    <tr><th>Tên sách</th><th>Lớp</th><th>Loại</th><th>Trạng thái</th><th>Thao tác</th></tr>
    <?php foreach ($books as $b): ?>
    <tr>
      <td><?= e($b['title']) ?></td>
      <td><?= e($b['grade_name'] ?: '—') ?></td>
      <td><?= $b['source_type']==='nguon' ? 'Nguồn' : 'Hợp nhất' ?></td>
      <td><span class="badge badge-<?= $b['status'] ?>"><?= e($b['status']) ?></span></td>
      <td class="toolbar">
        <?php if ($b['status']==='nhap'): ?>
          <form method="post"><input type="hidden" name="book_id" value="<?= $b['id'] ?>"><button class="btn" name="action" value="gui_duyet">Gửi duyệt</button></form>
        <?php elseif ($b['status']==='cho_duyet'): ?>
          <form method="post"><input type="hidden" name="book_id" value="<?= $b['id'] ?>"><button class="btn green" name="action" value="duyet">Duyệt</button>
          <button class="btn gray" name="action" value="tra_lai">Trả lại</button></form>
        <?php elseif ($b['status']==='da_duyet'): ?>
          <form method="post"><input type="hidden" name="book_id" value="<?= $b['id'] ?>"><button class="btn green" name="action" value="xuat_ban">Xuất bản</button></form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</main>
</body></html>
<?php exit; }

// Chưa đăng nhập → form
$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $st = db()->prepare("SELECT * FROM users WHERE username=?");
    $st->execute([trim($_POST['username'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        $_SESSION['uid'] = $u['id']; $_SESSION['name'] = $u['full_name']; $_SESSION['role'] = $u['role'];
        header('Location: .'); exit;
    }
    $error = 'Sai tên đăng nhập hoặc mật khẩu.';
}
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập quản trị</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body>
<div class="login-box">
  <h2>Đăng nhập quản trị</h2>
  <?php if ($error): ?><p style="color:#b91c1c"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <input name="username" placeholder="Tên đăng nhập" required autofocus>
    <input name="password" type="password" placeholder="Mật khẩu" required>
    <button>Đăng nhập</button>
  </form>
  <p style="margin-top:12px;font-size:13px;color:var(--muted)">Tài khoản mẫu: admin / matkhau1</p>
</div>
</body></html>
