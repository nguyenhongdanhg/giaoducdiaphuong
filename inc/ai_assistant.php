<?php
function ai_schema(): void {
 db()->exec("CREATE TABLE IF NOT EXISTS ai_settings (id INT PRIMARY KEY, api_secret TEXT, enabled TINYINT NOT NULL DEFAULT 0, model VARCHAR(100) NOT NULL, guidance TEXT, daily_limit INT NOT NULL DEFAULT 100)");
 db()->exec("CREATE TABLE IF NOT EXISTS ai_daily (day DATE PRIMARY KEY, calls INT NOT NULL DEFAULT 0)");
}
function ai_settings(): array {ai_schema();return db()->query("SELECT * FROM ai_settings WHERE id=1")->fetch()?:['api_secret'=>'','enabled'=>0,'model'=>'gpt-6.2-astra','guidance'=>'','daily_limit'=>100];}
function ai_key(string $secret): string {return hash('sha256',DB_PASS.'|'.DB_NAME.'|gddp-ai-v1',true);}
function ai_encrypt(string $value): string {$iv=random_bytes(12);$tag='';$ct=openssl_encrypt($value,'aes-256-gcm',ai_key(''),OPENSSL_RAW_DATA,$iv,$tag);if($ct===false)throw new RuntimeException('Không thể mã hóa khóa.');return base64_encode($iv.$tag.$ct);}
function ai_decrypt(string $value): string {$raw=base64_decode($value,true);if(!$raw||strlen($raw)<29)return '';return openssl_decrypt(substr($raw,28),'aes-256-gcm',ai_key(''),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16))?:'';}
function ai_responses(array $payload,string $key): array {
 $ch=curl_init('https://api.openai.com/v1/responses');curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>65,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$raw=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($code!==200||!is_string($raw))throw new RuntimeException('OpenAI không phản hồi thành công (HTTP '.(int)$code.').');return json_decode($raw,true,512,JSON_THROW_ON_ERROR);
}
function ai_reserve(int $limit): bool {db()->exec("INSERT IGNORE INTO ai_daily(day,calls) VALUES(CURRENT_DATE,0)");$st=db()->prepare("UPDATE ai_daily SET calls=calls+1 WHERE day=CURRENT_DATE AND calls<?");$st->execute([$limit]);return $st->rowCount()===1;}
function ai_context(string $question,string $lesson,int $grade): array {
 $out=[]; $root=dirname(__DIR__);if($lesson!==''&&digital_lesson($lesson)){$entry=digital_lesson($lesson);$file=$root.'/public/hoclieu/'.$entry['key'].'/lesson.json';if(!is_file($file))$file=$root.'/hoclieu/'.$entry['key'].'/lesson.json';if(is_file($file)){$data=json_decode(file_get_contents($file),true);$out[]=['title'=>$entry['title'],'url'=>'/bai-hoc.php?lesson='.rawurlencode($entry['key']),'text'=>mb_substr(json_encode($data['sections']??[],JSON_UNESCAPED_UNICODE),0,18000)];}}
 $words=preg_split('/\s+/u',preg_replace('/[^\p{L}\p{N}\s]/u',' ',$question),-1,PREG_SPLIT_NO_EMPTY);$words=array_slice(array_values(array_filter($words,fn($w)=>mb_strlen($w)>=4)),0,6);if(!$words)return $out;
 $clauses=[];$args=[];foreach($words as $w){$clauses[]='(p.title LIKE ? OR p.content LIKE ?)';$args[]='%'.$w.'%';$args[]='%'.$w.'%';}
 $sql="SELECT p.title,p.content,p.page_no,b.id,b.grade_id FROM pages p JOIN books b ON b.id=p.book_id WHERE b.status IN ('da_duyet','da_xuat_ban') AND b.source_type='hop_nhat' AND COALESCE(p.needs_review,0)=0 AND (".implode(' OR ',$clauses).")";if($grade){$sql.=' AND b.grade_id=?';$args[]=$grade;}$sql.=' LIMIT 6';$st=db()->prepare($sql);$st->execute($args);foreach($st->fetchAll() as $p)$out[]=['title'=>'Lớp '.$p['grade_id'].' — '.$p['title'],'url'=>'/doc.php?book='.(int)$p['id'].'&p='.(int)$p['page_no'],'text'=>mb_substr(strip_tags($p['content']),0,3500)];return $out;
}
