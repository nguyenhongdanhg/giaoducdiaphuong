<?php
require __DIR__.'/_bootstrap.php';
admin_header('Người dùng', 'users');
require_role(['admin']);

$msg = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $id = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $role = in_array($_POST['role'] ?? '', ['admin','bien_tap','kiem_duyet']) ? $_POST['role'] : 'bien_tap';
    $pass = $_POST['password'] ?? '';
    if ($username === '' || $fullName === '') {
        flash('Tên đăng nhập và họ tên là bắt buộc.', true);
    } elseif ($id) {
        if ($pass !== '') {
            db()->prepare("UPDATE users SET username=?, full_name=?, role=?, password_hash=? WHERE id=?")
               ->execute([$username, $fullName, $role, password_hash($pass, PASSWORD_DEFAULT), $id]);
        } else {
            db()->prepare("UPDATE users SET username=?, full_name=?, role=? WHERE id=?")->execute([$username, $fullName, $role, $id]);
        }
        audit('sua', 'user', $id, $username);
        $msg = 'Đã cập nhật người dùng.';
    } else {
        if (strlen($pass) < 8) { flash('Mật khẩu tối thiểu 8 ký tự.', true); }
        else {
            db()->prepare("INSERT INTO users (username,password_hash,full_name,role) VALUES (?,?,?,?)")
               ->execute([$username, password_hash($pass, PASSWORD_DEFAULT), $fullName, $role]);
            audit('tao', 'user', (int)db()->lastInsertId(), $username);
            $msg = 'Đã thêm người dùng.';
        }
    }
    if ($msg) { flash($msg); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $did = (int)$_POST['delete_user'];
    if ($did === (int)$_SESSION['uid']) {
        flash('Không thể tự xóa chính mình.', true);
    } else {
        db()->prepare("DELETE FROM users WHERE id=?")->execute([$did]);
        audit('xoa', 'user', $did);
        flash('Đã xóa người dùng.');
    }
}

$edit = null;
if (isset($_GET['edit'])) { $st = db()->prepare("SELECT * FROM users WHERE id=?"); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch(); }
$roleVn = ['admin'=>'Quản trị','bien_tap'=>'Biên tập','kiem_duyet'=>'Kiểm duyệt'];
?>
<div class="panel">
  <h2><?= $edit ? '✏️ Sửa người dùng' : '➕ Thêm người dùng' ?></h2>
  <form method="post">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-grid">
      <label class="f">Tên đăng nhập * <input class="txt" name="username" required value="<?= e($edit['username'] ?? '') ?>"></label>
      <label class="f">Họ tên * <input class="txt" name="full_name" required value="<?= e($edit['full_name'] ?? '') ?>"></label>
      <label class="f">Quyền
        <select class="sel" name="role">
          <?php foreach ($roleVn as $k => $v): ?><option value="<?= $k ?>" <?= ($edit['role'] ?? '')===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="f">Mật khẩu <?= $edit ? '(bỏ trống nếu giữ nguyên)' : '*' ?>
        <input class="txt" type="password" name="password" <?= $edit?'':'required' ?> minlength="8">
      </label>
    </div>
    <div class="toolbar" style="margin-top:14px">
      <button class="btn" name="save_user" value="1"><?= $edit ? 'Lưu' : 'Thêm' ?></button>
      <?php if ($edit): ?><a class="btn gray" href="users.php">Bỏ sửa</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="panel">
  <h2>Danh sách người dùng</h2>
  <table class="list">
    <tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Quyền</th><th>Thao tác</th></tr>
    <?php foreach (db()->query("SELECT * FROM users ORDER BY id")->fetchAll() as $u): ?>
    <tr>
      <td><strong><?= e($u['username']) ?></strong></td>
      <td><?= e($u['full_name']) ?></td>
      <td><span class="badge badge-da_duyet"><?= e($roleVn[$u['role']] ?? $u['role']) ?></span></td>
      <td class="toolbar">
        <a class="btn sm" href="users.php?edit=<?= $u['id'] ?>">Sửa</a>
        <?php if ((int)$u['id'] !== (int)$_SESSION['uid']): ?>
        <form method="post" onsubmit="return confirm('Xóa người dùng này?')"><button class="btn red sm" name="delete_user" value="<?= $u['id'] ?>">Xóa</button></form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer();
