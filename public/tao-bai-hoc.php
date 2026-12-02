<?php
$root=is_file(__DIR__.'/config/config.php')?__DIR__:dirname(__DIR__);
require_once $root.'/config/config.php';
require_once $root.'/inc/site_ui.php';
require_once $root.'/inc/teacher_drafts.php';

header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

$teacher=learning_user();
if (!$teacher || $teacher['role']!=='teacher') {
    http_response_code($teacher?403:401);
    ?><!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Tạo bài học từ mô tả</title>
    <?php gddp_header(); ?><main style="max-width:48rem;margin:3rem auto;padding:1rem">
    <h1>Tạo bài học từ mô tả</h1><p>Tính năng dành cho tài khoản học tập của giáo viên.</p>
    <a href="/hoc-tap.php">Mở không gian học tập</a></main></html><?php
    exit;
}

$id=filter_var($_GET['id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]])?:0;
$teacherId=(int)$teacher['id'];
$error='';
$row=null;
$grade=11;
$brief=['description'=>'','locality'=>'','duration'=>'','goals'=>'','activities'=>''];
$web=false;

try {
    teacher_draft_schema();
    if ($id) $row=teacher_draft_get($teacherId,$id);
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        learning_check_csrf();
        $action=$_POST['action']??'';
        if ($action==='generate' && !$row && !isset($_GET['id'])) {
            $grade=filter_var($_POST['grade']??'',FILTER_VALIDATE_INT);
            if (!$grade || $grade<1 || $grade>12) throw new InvalidArgumentException('Hãy chọn khối lớp từ 1 đến 12.');
            $limits=['description'=>1600,'locality'=>180,'duration'=>100,'goals'=>600,'activities'=>600];
            foreach ($limits as $field=>$limit) {
                $brief[$field]=teacher_draft_text($_POST[$field]??'',$limit,'thông tin mô tả',$field==='description');
            }
            $web=($_POST['web']??'')==='1';
            if (time()-(int)($_SESSION['draft_ai_last']??0)<10) throw new RuntimeException('Hãy đợi 10 giây trước khi tạo lại.',429);
            $_SESSION['draft_ai_last']=time();
            [$doc,$sources]=teacher_draft_generate($grade,$brief,$web);
            $saved=teacher_draft_insert($teacherId,$grade,$brief['description'],$doc,$sources);
            header('Location: /tao-bai-hoc.php?id='.$saved,true,303);
            exit;
        }
        if (!$row) throw new RuntimeException('Không tìm thấy bản nháp.',404);
        $revision=filter_var($_POST['revision']??null,FILTER_VALIDATE_INT);
        if ($revision!==(int)$row['revision']) throw new RuntimeException('Bản nháp đã thay đổi. Hãy mở lại phiên bản mới.',409);
        if ($action==='save') {
            $input=$_POST['draft']??null;
            if (!is_array($input) || !is_array($input['sections']??null)) throw new InvalidArgumentException('Thiếu nội dung bản nháp.');
            foreach ($input['sections'] as &$section) {
                if (!is_array($section) || !is_string($section['table_tsv']??null)) throw new InvalidArgumentException('Bảng chưa hợp lệ.');
                $tsv=trim($section['table_tsv']);
                $section['table']=$tsv===''?[]:array_map(fn($line)=>str_getcsv($line,"\t",'"',''),preg_split('/\R/u',$tsv));
            }
            unset($section);
            $input['practice']??=[];
            $content=teacher_draft_validate($input,(int)$row['grade'],$row['sources']);
            teacher_draft_update($teacherId,$id,$revision,$content);
            header('Location: /tao-bai-hoc.php?id='.$id.'&saved=1',true,303);
            exit;
        }
        if ($action==='export') {
            $format=$_POST['format']??'';
            $audience=$_POST['audience']??'';
            if (!in_array($format,['docx','pdf','pptx'],true) || !in_array($audience,['student','teacher'],true))
                throw new InvalidArgumentException('Hãy chọn định dạng và đối tượng của bản xuất.');
            require_once $root.'/inc/teacher_draft_exports.php';
            session_write_close();
            teacher_draft_send_export($row,$format,$audience==='teacher');
            exit;
        }
        throw new InvalidArgumentException('Thao tác chưa hợp lệ.');
    }
    if ($row && ($_GET['view']??'')==='preview') {
        $teacherDraftPreview=teacher_draft_preview_data($row);
        $teacherDraftEditUrl='/tao-bai-hoc.php?id='.$id;
        $key='teacher-preview-'.$id.'-'.(int)$row['revision'];
        $entry=['title'=>$row['content']['title'],'asset_path'=>''];
        require $root.'/inc/structured_lesson.php';
        exit;
    }
} catch (InvalidArgumentException $ex) {
    http_response_code(422);
    $error=$ex->getMessage();
} catch (RuntimeException $ex) {
    $status=(int)$ex->getCode();
    if (in_array($status,[403,404,409,429,502,503],true)) {
        http_response_code($status);
        $error=$ex->getMessage();
    } else {
        http_response_code(502);
        error_log('Tạo bài học: '.$ex->getMessage());
        $error='Không thể hoàn thành thao tác. Hãy thử lại hoặc báo quản trị viên.';
    }
} catch (Throwable $ex) {
    http_response_code(503);
    error_log('Tạo bài học: '.$ex->getMessage());
    $error='Không thể hoàn thành thao tác. Hãy thử lại hoặc báo quản trị viên.';
}

$list=[];
if (!$id && !$error) {
    $stmt=db()->prepare('SELECT id,grade,description,updated_at FROM teacher_lesson_drafts WHERE teacher_id=? ORDER BY updated_at DESC,id DESC LIMIT 100');
    $stmt->execute([$teacherId]);
    $list=$stmt->fetchAll();
}
require $root.'/inc/teacher_draft_editor.php';
