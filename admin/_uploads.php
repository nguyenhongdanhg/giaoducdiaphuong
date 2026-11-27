<?php
function admin_store_upload(?array $file,string $caption='',string $source='',bool $original=false): array {
    if (!$file || $file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Chọn tệp hợp lệ để tải lên.');
    $limit=min(50,max(1,(int)setting('editor_upload_mb','30')))*1024*1024;
    if ($file['size']>$limit) throw new RuntimeException('Tệp vượt giới hạn dung lượng đã cấu hình.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed=['image/png'=>['png','image'],'image/jpeg'=>['jpg','image'],'image/gif'=>['gif','image'],'image/webp'=>['webp','image'],'audio/mpeg'=>['mp3','audio'],'audio/ogg'=>['ogg','audio'],'video/mp4'=>['mp4','video'],'video/webm'=>['webm','video']];
    if (!isset($allowed[$mime])) throw new RuntimeException('Chỉ nhận JPG, PNG, GIF, WEBP, MP3, OGG, MP4 và WEBM.');
    [$ext,$type]=$allowed[$mime]; $dir=dirname(__DIR__).'/storage/uploads';
    if (!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) throw new RuntimeException('Không tạo được thư mục tải lên.');
    $filename='m'.date('YmdHis').'-'.bin2hex(random_bytes(8)).'.'.$ext;
    if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$filename)) throw new RuntimeException('Không lưu được tệp. Kiểm tra quyền ghi thư mục uploads.');
    try {
        db()->beginTransaction();
        db()->prepare('INSERT INTO media (type,url,caption,source,is_original) VALUES (?,?,?,?,?)')->execute([$type,'/storage/uploads/'.$filename,mb_substr($caption,0,300),mb_substr($source,0,300),(int)$original]);
        $id=(int)db()->lastInsertId();audit('tai_len','media',$id,$filename);db()->commit();
    } catch (Throwable $ex) { if(db()->inTransaction())db()->rollBack();@unlink($dir.'/'.$filename);throw $ex; }
    return ['id'=>$id,'type'=>$type,'url'=>'/storage/uploads/'.$filename,'caption'=>$caption,'source'=>$source];
}
