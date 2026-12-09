<?php
require_once __DIR__.'/digital_lessons.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
function learning_schema(): array {return [
"CREATE TABLE IF NOT EXISTS learning_classes(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,grade TINYINT NOT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS learning_accounts(id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(80) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,full_name VARCHAR(150) NOT NULL,role ENUM('teacher','student') NOT NULL,class_id INT NULL,active TINYINT NOT NULL DEFAULT 1,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(class_id) REFERENCES learning_classes(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS learning_permissions(teacher_id INT NOT NULL,class_id INT NOT NULL,lesson_key VARCHAR(60) NOT NULL,PRIMARY KEY(teacher_id,class_id,lesson_key),FOREIGN KEY(teacher_id) REFERENCES learning_accounts(id),FOREIGN KEY(class_id) REFERENCES learning_classes(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS learning_assignments(id INT AUTO_INCREMENT PRIMARY KEY,class_id INT NOT NULL,lesson_key VARCHAR(60) NOT NULL,title VARCHAR(200) NOT NULL,rubric TEXT NOT NULL,deadline DATETIME NULL,active TINYINT NOT NULL DEFAULT 1,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(class_id) REFERENCES learning_classes(id),UNIQUE KEY class_lesson(class_id,lesson_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS learning_submissions(id INT AUTO_INCREMENT PRIMARY KEY,assignment_id INT NOT NULL,student_id INT NOT NULL,lesson_version CHAR(64) NOT NULL,answers LONGTEXT NOT NULL,status ENUM('draft','submitted','reviewed') NOT NULL DEFAULT 'draft',revision INT NOT NULL DEFAULT 1,submitted_at DATETIME NULL,feedback TEXT NULL,evaluation ENUM('dat','chua_dat') NULL,reviewer_id INT NULL,reviewed_at DATETIME NULL,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY assignment_student(assignment_id,student_id),FOREIGN KEY(assignment_id) REFERENCES learning_assignments(id),FOREIGN KEY(student_id) REFERENCES learning_accounts(id),FOREIGN KEY(reviewer_id) REFERENCES learning_accounts(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS learning_events(id BIGINT AUTO_INCREMENT PRIMARY KEY,actor_id INT NULL,admin_id INT NULL,action VARCHAR(60) NOT NULL,submission_id INT NULL,detail TEXT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS learning_practice(id BIGINT AUTO_INCREMENT PRIMARY KEY,student_id INT NOT NULL,lesson_key VARCHAR(60) NOT NULL,question_id VARCHAR(80) NOT NULL,answer_json TEXT NOT NULL,is_correct TINYINT NOT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(student_id) REFERENCES learning_accounts(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];}
function learning_ready(): bool {try{db()->query('SELECT 1 FROM learning_classes,learning_accounts,learning_permissions,learning_assignments,learning_submissions,learning_events,learning_practice LIMIT 0');return true;}catch(PDOException $e){return false;}}
function learning_csrf(): string {if(empty($_SESSION['learning_csrf']))$_SESSION['learning_csrf']=bin2hex(random_bytes(32));return $_SESSION['learning_csrf'];}
function learning_check_csrf(): void {if(!hash_equals(learning_csrf(),(string)($_POST['_csrf']??$_SERVER['HTTP_X_CSRF_TOKEN']??'')))throw new RuntimeException('Phiên làm việc đã đổi; hãy tải lại trang.',403);}
function learning_user(): ?array {
 if(empty($_SESSION['learning_uid']))return null;
 $s=db()->prepare('SELECT a.id,a.username,a.password_hash,a.full_name,a.role,a.class_id,c.grade,c.name AS class_name FROM learning_accounts a LEFT JOIN learning_classes c ON c.id=a.class_id WHERE a.id=? AND a.active=1');$s->execute([$_SESSION['learning_uid']]);$u=$s->fetch();if(!$u)return null;if(!hash_equals(hash('sha256',$u['password_hash']),(string)($_SESSION['learning_auth']??''))){unset($_SESSION['learning_uid']);return null;}unset($u['password_hash']);return $u;
}
function learning_permission(array $u,int $class,string $lesson): bool {
 if($u['role']!=='teacher')return false;
 $s=db()->prepare('SELECT 1 FROM learning_permissions WHERE teacher_id=? AND class_id=? AND lesson_key=?');$s->execute([$u['id'],$class,$lesson]);return (bool)$s->fetchColumn();
}
function learning_event(string $action,?int $submission=null,array $detail=[]): void {db()->prepare('INSERT INTO learning_events(actor_id,admin_id,action,submission_id,detail) VALUES(?,?,?,?,?)')->execute([$_SESSION['learning_uid']??null,$_SESSION['uid']??null,$action,$submission,json_encode($detail,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);}
function learning_root(): string {return dirname(__DIR__);}
function learning_data(string $key): array {
 if(!digital_lesson($key))throw new RuntimeException('Không có bài học.',404);
 $root=learning_root();$file=$root.'/hoclieu/'.$key.'/lesson.json';if(!is_file($file))$file=$root.'/public/hoclieu/'.$key.'/lesson.json';return json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
}
function learning_version(string $key): string {return hash('sha256',json_encode(learning_data($key),JSON_UNESCAPED_UNICODE));}
function learning_assignment(array $u,string $key): ?array {
 $l=digital_lesson($key);if(!$l||$u['role']!=='student'||(int)$u['grade']!==$l['grade'])return null;
 $s=db()->prepare('SELECT * FROM learning_assignments WHERE class_id=? AND lesson_key=? AND active=1');$s->execute([$u['class_id'],$key]);return $s->fetch()?:null;
}
/** Both textbook-style question banks and older standalone banks share this reader. */
function learning_practice_bank(string $key): array {
 if(!digital_lesson($key))throw new RuntimeException('Không có bài học.',404);
 $root=learning_root();
 $file=$root.'/hoclieu/'.$key.'/practice-bank.json';
 if(!is_file($file))$file=$root.'/public/hoclieu/'.$key.'/practice-bank.json';
 $bank=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
 $questions=$bank['questions']??$bank;
 if(!is_array($questions)||!array_is_list($questions))throw new UnexpectedValueException('Sai định dạng ngân hàng câu hỏi.');
 return $questions;
}
function learning_same_answer(array $q,$v): bool {
 if($q['type']==='multiple'){if(!is_array($v))return false;$a=$q['answer'];sort($a);$v=array_values(array_unique($v,SORT_REGULAR));sort($v);return $v===$a;}
 return $v===$q['answer'];
}
function learning_answer_payload(array $input): string {
 if(isset($input['text'])&&!is_string($input['text']))throw new RuntimeException('Nội dung bài làm phải là văn bản.',422);$text=trim((string)($input['text']??''));if(mb_strlen($text)>30000)throw new RuntimeException('Bài làm vượt 30.000 ký tự.',422);
 $notes=$input['notes']??[];if(!is_array($notes))throw new RuntimeException('Sai định dạng câu trả lời.',422);
 foreach($notes as $k=>$v)if(!is_string($k)||!is_string($v)||strlen($k)>150||mb_strlen($v)>10000)throw new RuntimeException('Câu trả lời không hợp lệ.',422);
 if(count($notes)>200)throw new RuntimeException('Quá nhiều ô trả lời.',422);
 return json_encode(['text'=>$text,'notes'=>$notes],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}

function learning_note_label(string $key,string $id): string {foreach(learning_data($key)['sections'] as $section)foreach($section['blocks'] as $b)if(isset($b['id'])&&str_starts_with($id,$b['id']))return mb_substr((string)($b['text']??$section['title']),0,180);return 'Câu trả lời trong bài học';}

/** Public demo account is isolated from official classes; never overwrite an existing account. */
function learning_demo_prepare(): void {
 $pdo=db();$lock=$pdo->query("SELECT GET_LOCK('gddp_learning_demo_v1',5)")->fetchColumn();if((int)$lock!==1)throw new RuntimeException('Hệ thống thử nghiệm đang bận.');
 try {
 $pdo->beginTransaction();
 $q=$pdo->prepare('SELECT a.*,c.name AS class_name FROM learning_accounts a LEFT JOIN learning_classes c ON c.id=a.class_id WHERE a.username=?');$q->execute(['hocsinh']);$a=$q->fetch();
 if($a){if($a['role']!=='student'||$a['class_name']!=='Lớp 12 - Trải nghiệm công khai'||$a['full_name']!=='Học sinh thử nghiệm'){$pdo->rollBack();return;} $class=(int)$a['class_id'];}
 else{$pdo->prepare('INSERT INTO learning_classes(name,grade) VALUES(?,12)')->execute(['Lớp 12 - Trải nghiệm công khai']);$class=(int)$pdo->lastInsertId();$pdo->prepare("INSERT INTO learning_accounts(username,password_hash,full_name,role,class_id) VALUES(?,?,?,'student',?)")->execute(['hocsinh',password_hash('123456',PASSWORD_DEFAULT),'Học sinh thử nghiệm',$class]);}
 $insert=$pdo->prepare('INSERT IGNORE INTO learning_assignments(class_id,lesson_key,title,rubric) VALUES(?,?,?,?)');
 foreach(digital_lessons() as $lesson){if((int)$lesson['grade']!==12||!digital_lesson($lesson['key']))continue;$insert->execute([$class,$lesson['key'],mb_substr($lesson['title'],0,200),'Bài nộp thử nghiệm; không dùng để đánh giá chính thức.']);}
 $pdo->commit();
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw new RuntimeException('Chưa khởi tạo được lớp thử nghiệm.');}finally{$pdo->query("SELECT RELEASE_LOCK('gddp_learning_demo_v1')");}
}
