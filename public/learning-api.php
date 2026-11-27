<?php
require file_exists(__DIR__.'/config/config.php')?__DIR__.'/config/config.php':dirname(__DIR__).'/config/config.php';
require_once file_exists(__DIR__.'/inc/learning.php')?__DIR__.'/inc/learning.php':dirname(__DIR__).'/inc/learning.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
try {
 if(!learning_ready())throw new RuntimeException('Chức năng nhận bài chưa được quản trị kích hoạt.',503);
 $u=learning_user();if(!$u)throw new RuntimeException('Đăng nhập tài khoản học tập để lưu và nộp bài.',401);
 $key=(string)($_GET['lesson']??'l12-bdkh');$a=learning_assignment($u,$key);if(!$a)throw new RuntimeException('Chưa có bài được giao cho lớp của bạn.',403);
 $s=db()->prepare('SELECT * FROM learning_submissions WHERE assignment_id=? AND student_id=?');$s->execute([$a['id'],$u['id']]);$row=$s->fetch()?:null;
 if($_SERVER['REQUEST_METHOD']==='GET'){echo json_encode(['ok'=>true,'csrf'=>learning_csrf(),'user'=>$u,'assignment'=>$a,'submission'=>$row,'version'=>learning_version($key)],JSON_UNESCAPED_UNICODE);exit;}
 if($_SERVER['REQUEST_METHOD']!=='POST')throw new RuntimeException('Phương thức không hỗ trợ.',405);
 learning_check_csrf();if((int)($_SERVER['CONTENT_LENGTH']??0)>500000)throw new RuntimeException('Dữ liệu quá lớn.',413);
 $in=json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);$action=$in['action']??'';
 if($action==='practice'){
  $root=learning_root();$f=$root.'/hoclieu/'.$key.'/practice-bank.json';if(!is_file($f))$f=$root.'/public/hoclieu/'.$key.'/practice-bank.json';$qs=json_decode(file_get_contents($f),true,512,JSON_THROW_ON_ERROR);$q=null;foreach($qs as $candidate)if($candidate['id']===($in['question']??''))$q=$candidate;if(!$q)throw new RuntimeException('Câu hỏi không hợp lệ.',422);
  $correct=learning_same_answer($q,$in['value']??null);db()->prepare('INSERT INTO learning_practice(student_id,lesson_key,question_id,answer_json,is_correct) VALUES(?,?,?,?,?)')->execute([$u['id'],$key,$q['id'],json_encode($in['value']),$correct?1:0]);echo json_encode(['ok'=>true,'correct'=>$correct]);exit;
 }
 if(!in_array($action,['draft','submit'],true))throw new RuntimeException('Thao tác không hợp lệ.',422);
 if(!hash_equals(learning_version($key),(string)($in['version']??'')))throw new RuntimeException('Bài học đã đổi phiên bản. Sao chép bài làm rồi tải lại trang.',409);
 if(!empty($a['deadline'])&&strtotime($a['deadline'])<time())throw new RuntimeException('Đã hết hạn nhận bài; liên hệ giáo viên.',409);
 $answers=learning_answer_payload($in);if($action==='submit'&&trim((string)($in['text']??''))==='')throw new RuntimeException('Cần nhập nội dung trước khi nộp.',422);
 db()->beginTransaction();$lock=db()->prepare('SELECT * FROM learning_assignments WHERE id=? FOR UPDATE');$lock->execute([$a['id']]);$locked=$lock->fetch();if(!$locked['active']||(!empty($locked['deadline'])&&strtotime($locked['deadline'])<time()))throw new RuntimeException('Bài đã đóng hoặc quá hạn.',409);
 $s=db()->prepare('SELECT * FROM learning_submissions WHERE assignment_id=? AND student_id=? FOR UPDATE');$s->execute([$a['id'],$u['id']]);$row=$s->fetch();
 if($row&&$row['status']!=='draft')throw new RuntimeException('Bài đã nộp; giáo viên cần mở lại để bạn chỉnh sửa.',409);
 if((int)($in['revision']??0)!==(int)($row['revision']??0))throw new RuntimeException('Có bản lưu mới hơn. Sao chép nội dung rồi tải lại để tránh ghi đè.',409);
 $status=$action==='submit'?'submitted':'draft';$now=$action==='submit'?date('Y-m-d H:i:s'):null;
 if($row){db()->prepare('UPDATE learning_submissions SET answers=?,status=?,revision=revision+1,submitted_at=?,lesson_version=? WHERE id=?')->execute([$answers,$status,$now,learning_version($key),$row['id']]);$id=$row['id'];}else{db()->prepare('INSERT INTO learning_submissions(assignment_id,student_id,lesson_version,answers,status,submitted_at) VALUES(?,?,?,?,?,?)')->execute([$a['id'],$u['id'],learning_version($key),$answers,$status,$now]);$id=(int)db()->lastInsertId();}
 learning_event($action,$id,['version'=>learning_version($key),'answers'=>$action==='submit'?json_decode($answers,true):null]);db()->commit();echo json_encode(['ok'=>true,'status'=>$status,'id'=>$id,'revision'=>(int)($row['revision']??0)+1]);
}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$code=(int)$e->getCode();if(!in_array($code,[401,403,404,405,409,413,422,503])){$code=500;error_log('Learning API: '.$e->getMessage());}$message=$code===500?'Không lưu được bài. Hãy giữ bản nháp và thử lại.':$e->getMessage();http_response_code($code);echo json_encode(['ok'=>false,'error'=>$message],JSON_UNESCAPED_UNICODE);}
