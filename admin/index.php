<?php
session_start();
require __DIR__ . '/../config/config.php';

// Đăng xuất
if (isset($_GET['logout'])) { session_destroy(); header('Location: index.php'); exit; }

// Đã đăng nhập → chuyển thẳng tới dashboard
if (isset($_SESSION['uid'])) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare("SELECT * FROM users WHERE username=?");
    $st->execute([trim($_POST['username'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id']; $_SESSION['name'] = $u['full_name']; $_SESSION['role'] = $u['role'];
        db()->prepare("INSERT INTO audit_log (user_id, action, entity) VALUES (?, 'dang_nhap', 'user')")->execute([$u['id']]);
        header('Location: dashboard.php'); exit;
    }
    $error = 'Sai tên đăng nhập hoặc mật khẩu.';
}
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập quản trị</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body>
<div class="login-box">
  <h2>📖 Đăng nhập quản trị</h2>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input class="txt" name="username" placeholder="Tên đăng nhập" required autofocus>
    <input class="txt" name="password" type="password" placeholder="Mật khẩu" required>
    <button class="btn">Đăng nhập</button>
  </form>
</div>
</body></html>
