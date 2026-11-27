<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin','bien_tap','kiem_duyet']);
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405);echo json_encode(['ok'=>false,'error'=>'Chỉ nhận yêu cầu tải lên.']);exit; }
admin_verify_csrf();
require __DIR__.'/_uploads.php';
try {
    $media=admin_store_upload($_FILES['file']??null,trim($_POST['caption']??''),trim($_POST['source']??''),false);
    echo json_encode(['ok'=>true,'media'=>$media],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
} catch (Throwable $ex) { http_response_code(422);echo json_encode(['ok'=>false,'error'=>$ex instanceof PDOException?'Không lưu được thông tin media.':$ex->getMessage()],JSON_UNESCAPED_UNICODE); }
