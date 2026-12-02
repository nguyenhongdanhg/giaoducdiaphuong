<?php
// Khung quản trị chung: bắt buộc đăng nhập
require __DIR__ . '/../config/config.php';
if (!isset($_SESSION['uid'])) { header('Location: index.php'); exit; }
$U = ['name' => $_SESSION['name'], 'role' => $_SESSION['role']];

function admin_header(string $title, string $active) {
    $U = $GLOBALS['U'];
    $groups = [
 'Tổng quan'=>['dashboard'=>['◫','Tổng quan','dashboard.php'],'survey'=>['▤','Khảo sát – Góp ý','khao-sat.php'],'sync'=>['⇄','Đồng bộ website','site-sync.php']],
 'Quản lý nội dung'=>['public_lessons'=>['▤','Học liệu số đang công khai','public-lessons.php'],'books'=>['▤','Học liệu hợp nhất','books.php?type=hop_nhat'],'source_books'=>['▤','Sách HTML nguồn','books.php?type=nguon'],'pages'=>['✎','Soạn bài & trang sách','pages.php'],'text_review'=>['✓','Rà soát nội dung','text-review.php'],'editorial_corpus'=>['▤','Kho chữ nguồn 1–12','editorial-corpus.php'],'reconciliation'=>['⇄','Đối chiếu & hợp nhất','reconciliation.php']],
 'Khám phá và bản đồ'=>['discovery'=>['✎','Bài viết Khám phá','discovery.php'],'places'=>['⌖','Địa danh trong bài đọc','places.php'],'map_data'=>['⌖','Dữ liệu bản đồ & liên kết','site-sync.php?view=map']],
 'Đa phương tiện'=>['media'=>['▦','Kho tệp media','media.php'],'gallery'=>['▦','Bộ sưu tập từ bài học','site-sync.php?view=media']],
 'Học tập và đánh giá'=>['learning'=>['◇','Lớp học & bài nộp','learning.php'],'questions'=>['?','Ngân hàng câu hỏi','questions.php']],
 'Giao diện website'=>['home'=>['⌂','Nội dung trang chủ','home.php'],'brand'=>['◈','Bộ nhận diện SVG cũ','brand.php'],'banner'=>['◈','Banner chung','site-sync.php?view=brand']],
 'Trí tuệ nhân tạo'=>['ai'=>['✦','Công cụ AI','ai.php'],'ai_assistant'=>['✧','Cấu hình trợ lý AI','ai-assistant.php']],
 'Cài đặt hệ thống'=>['settings'=>['⚙','Cài đặt & công cụ','settings.php'],'users'=>['♙','Tài khoản & quyền','users.php'],'audit'=>['↺','Lịch sử thao tác','audit.php']],
 ];
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>'.e($title).' — Quản trị</title><link rel="stylesheet" href="/assets/css/style.css"><link rel="stylesheet" href="/assets/css/admin.css?v=4"></head>
<body class="admin-body"><div class="admin-layout">
<aside class="sidebar" id="adminSidebar">
  <div class="brand"><span class="mark">📖</span><span class="txt">Quản trị GDĐP</span></div><div class="admin-nav-search"><input id="adminNavSearch" type="search" placeholder="Tìm chức năng…" aria-label="Tìm chức năng"></div>';
    foreach ($groups as $label=>$items) {
        $links='';
        foreach ($items as $key=>[$icon,$name,$href]) {
            if (in_array($key,['survey','learning','settings','brand','users','audit','discovery','ai_assistant','sync','map_data','gallery','banner'],true) && $U['role']!=='admin') continue;
            if ($key==='ai' && $U['role']==='kiem_duyet') continue;
            $class=$key===$active?'item active':'item';
            $links .= '<a class="'.e($class).'" href="/admin/'.e($href).'"'.($key===$active?' aria-current="page"':'').'><span aria-hidden="true">'.$icon.'</span><span class="txt">'.e($name).'</span></a>';
        }
        if($links!=='') echo '<details class="admin-nav-group" data-group="'.e($label).'"'.(isset($items[$active])?' open data-active="1"':'').'><summary>'.e($label).'</summary><div>'.$links.'</div></details>';
    }
    echo '</aside><main class="main-area">
<div class="topbar"><div class="admin-title"><button type="button" id="adminNavToggle" aria-controls="adminSidebar" aria-expanded="true" aria-label="Thu gọn hoặc mở menu">☰</button><h1>'.e($title).'</h1></div>
<div class="toolbar"><span style="color:var(--muted);font-size:14px">'.e($U['name']).' ('.e(['admin'=>'Quản trị','bien_tap'=>'Biên tập','kiem_duyet'=>'Kiểm duyệt'][$U['role']]??$U['role']).')</span>
<a class="btn gray sm" href="/">Xem site</a><a class="btn red sm" href="index.php?logout=1">Thoát</a></div></div>';
}
function admin_footer() { echo '</main></div><script src="/assets/js/admin-workspace.js?v=1" defer></script></body></html>'; }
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

function admin_csrf_token(): string {
    if (empty($_SESSION['editor_csrf'])) $_SESSION['editor_csrf']=bin2hex(random_bytes(24));
    return $_SESSION['editor_csrf'];
}
function admin_csrf_field(): string { return '<input type="hidden" name="_csrf" value="'.e(admin_csrf_token()).'">'; }
function admin_verify_csrf(): void {
    if (!hash_equals(admin_csrf_token(),(string)($_POST['_csrf']??''))) {
        http_response_code(403);
        if (str_contains($_SERVER['HTTP_ACCEPT']??'','application/json') || basename($_SERVER['SCRIPT_NAME']??'')==='upload.php') echo json_encode(['ok'=>false,'error'=>'Phiên làm việc đã thay đổi. Tải lại trang trước khi lưu.'],JSON_UNESCAPED_UNICODE);
        else echo 'Phiên làm việc đã thay đổi. Tải lại trang trước khi lưu; bản nháp trong tab vẫn được giữ.';
        exit;
    }
}


