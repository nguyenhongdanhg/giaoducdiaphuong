<?php
// Khung quản trị chung: bắt buộc đăng nhập
require __DIR__ . '/../config/config.php';
if (!isset($_SESSION['uid'])) { header('Location: index.php'); exit; }
$U = ['name' => $_SESSION['name'], 'role' => $_SESSION['role']];

function admin_header(string $title, string $active) {
    $U = $GLOBALS['U'];
    $items = [
        'dashboard' => ['📊', 'Tổng quan', 'index.php'],
        'home'      => ['🏠', 'Trang chủ', 'home.php'],
        'books'     => ['📚', 'Sách', 'books.php'],
        'pages'     => ['📝', 'Trang sách', 'pages.php'],
        'media'     => ['🖼️', 'Media', 'media.php'],
        'places'    => ['🗺️', 'Địa điểm', 'places.php'],
        'ai'        => ['🤖', 'AI tạo chủ đề', 'ai.php'],
        'brand'     => ['🎨', 'Bộ nhận diện', 'brand.php'],
        'questions' => ['❓', 'Câu hỏi', 'questions.php'],
        'users'     => ['👥', 'Người dùng', 'users.php'],
        'audit'     => ['🕘', 'Lịch sử', 'audit.php'],
    ];
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>'.e($title).' — Quản trị</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body><div class="admin-layout">
<aside class="sidebar">
  <div class="brand"><span class="mark">📖</span><span class="txt">Quản trị GDDP</span></div>';
    foreach ($items as $k => [$ic, $lbl, $href]) {
        $cls = $k === $active ? 'item active' : 'item';
        echo "<a class=\"$cls\" href=\"/admin/$href\">$ic<span class=\"txt\">$lbl</span></a>";
    }
    echo '</aside><main class="main-area">
<div class="topbar"><h1>'.e($title).'</h1>
<div class="toolbar"><span style="color:var(--muted);font-size:14px">'.e($U['name']).' ('.e($U['role']).')</span>
<a class="btn gray sm" href="/">Xem site</a><a class="btn red sm" href="index.php?logout=1">Thoát</a></div></div>';
}
function admin_footer() { echo '</main></div></body></html>'; }
function flash(?string $msg, bool $err = false) {
    if ($msg) echo '<div class="flash'.($err?' err':'').'">'.e($msg).'</div>';
}
function require_role(array $roles) {
    if (!in_array($GLOBALS['U']['role'], $roles)) { http_response_code(403); echo 'Không có quyền truy cập.'; exit; }
}
function audit(string $action, string $entity, ?int $id = null, ?string $detail = null) {
    db()->prepare("INSERT INTO audit_log (user_id, action, entity, entity_id, detail) VALUES (?,?,?,?,?)")
       ->execute([$_SESSION['uid'], $action, $entity, $id, $detail]);
}
