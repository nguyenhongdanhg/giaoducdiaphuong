<?php
require_once __DIR__.'/public_lesson_edits.php';
function ai_schema(): void {
 db()->exec("CREATE TABLE IF NOT EXISTS ai_settings (id INT PRIMARY KEY, api_secret TEXT, enabled TINYINT NOT NULL DEFAULT 0, model VARCHAR(100) NOT NULL, guidance TEXT, daily_limit INT NOT NULL DEFAULT 100)");
 db()->exec("CREATE TABLE IF NOT EXISTS ai_daily (day DATE PRIMARY KEY, calls INT NOT NULL DEFAULT 0)");
}
function ai_settings(): array {ai_schema();return db()->query("SELECT * FROM ai_settings WHERE id=1")->fetch()?:['api_secret'=>'','enabled'=>0,'model'=>'gpt-4.1-mini','guidance'=>'','daily_limit'=>100];}
function ai_key(string $secret): string {return hash('sha256',(getenv('GDDP_AI_ENCRYPTION_KEY')?:DB_PASS.'|'.DB_NAME).'|gddp-ai-v1',true);}
function ai_encrypt(string $value): string {$iv=random_bytes(12);$tag='';$ct=openssl_encrypt($value,'aes-256-gcm',ai_key(''),OPENSSL_RAW_DATA,$iv,$tag);if($ct===false)throw new RuntimeException('Không thể mã hóa khóa.');return base64_encode($iv.$tag.$ct);}
function ai_decrypt(string $value): string {$raw=base64_decode($value,true);if(!$raw||strlen($raw)<29)return '';return openssl_decrypt(substr($raw,28),'aes-256-gcm',ai_key(''),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16))?:'';}
function ai_responses(array $payload,string $key): array {
 $ch=curl_init('https://api.openai.com/v1/responses');curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>65,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$raw=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($code!==200||!is_string($raw))throw new RuntimeException('OpenAI không phản hồi thành công (HTTP '.(int)$code.').');return json_decode($raw,true,512,JSON_THROW_ON_ERROR);
}
function ai_reserve(int $limit): bool {db()->exec("INSERT IGNORE INTO ai_daily(day,calls) VALUES(CURRENT_DATE,0)");$st=db()->prepare("UPDATE ai_daily SET calls=calls+1 WHERE day=CURRENT_DATE AND calls<?");$st->execute([$limit]);return $st->rowCount()===1;}
function ai_context(string $question,string $lesson,int $grade,bool $lessonOnly=false): array {
 $out=[]; $root=dirname(__DIR__);if($lesson!==''&&digital_lesson($lesson)){$entry=digital_lesson($lesson);$file=$root.'/public/hoclieu/'.$entry['key'].'/lesson.json';if(!is_file($file))$file=$root.'/hoclieu/'.$entry['key'].'/lesson.json';if(is_file($file)){$source=gddp_lesson_source($entry['key']);$data=$source ? gddp_lesson_public_data($entry['key'],$source) : [];$out[]=['title'=>$entry['title'],'url'=>'/bai-hoc.php?lesson='.rawurlencode($entry['key']),'text'=>mb_substr(json_encode($data['sections']??[],JSON_UNESCAPED_UNICODE),0,60000)];}else{$html=dirname($file).'/index.html';if(!is_file($html))$html=$root.'/public/hoclieu/'.$entry['key'].'/index.html';if(is_file($html)){$raw=preg_replace('~<(script|style)\\b[^>]*>.*?</\\1>~is',' ',file_get_contents($html));$out[]=['title'=>$entry['title'],'url'=>'/bai-hoc.php?lesson='.rawurlencode($entry['key']),'text'=>mb_substr(trim(strip_tags($raw)),0,18000)];}}}
 if($lessonOnly)return array_values(array_filter($out,fn($c)=>trim($c['text'])!==''&&$c['text']!=='[]'));
 $words=preg_split('/\s+/u',preg_replace('/[^\p{L}\p{N}\s]/u',' ',$question),-1,PREG_SPLIT_NO_EMPTY);$words=array_slice(array_values(array_filter($words,fn($w)=>mb_strlen($w)>=4)),0,6);if(!$words)return $out;
 $clauses=[];$args=[];foreach($words as $w){$clauses[]='(p.title LIKE ? OR p.content LIKE ?)';$args[]='%'.$w.'%';$args[]='%'.$w.'%';}
 $sql="SELECT p.title,p.content,p.page_no,b.id,b.grade_id FROM pages p JOIN books b ON b.id=p.book_id WHERE b.status IN ('da_duyet','da_xuat_ban') AND b.source_type='hop_nhat' AND COALESCE(p.needs_review,0)=0 AND (".implode(' OR ',$clauses).")";if($grade){$sql.=' AND b.grade_id=?';$args[]=$grade;}$sql.=' ORDER BY b.grade_id,p.page_no LIMIT 6';$st=db()->prepare($sql);$st->execute($args);foreach($st->fetchAll() as $p)$out[]=['title'=>'Lớp '.$p['grade_id'].' — '.$p['title'],'url'=>'/doc.php?book='.(int)$p['id'].'&p='.(int)$p['page_no'],'text'=>mb_substr(ai_page_text($p['content']),0,3500)];return $out;
}

function ai_page_text(string $content): string {$blocks=json_decode($content,true);if(!is_array($blocks))return trim(strip_tags($content));$texts=[];foreach($blocks as $b)if(is_array($b))foreach(['text','caption'] as $k)if(is_string($b[$k]??null))$texts[]=strip_tags($b[$k]);return implode("\n",$texts);}

function ai_guest_reserve(): bool {
 db()->exec("CREATE TABLE IF NOT EXISTS ai_guest_daily (day DATE NOT NULL, visitor CHAR(64) NOT NULL, calls INT NOT NULL DEFAULT 0, PRIMARY KEY(day,visitor))");
 $visitor=hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown'),ai_key(''));
 $st=db()->prepare("INSERT IGNORE INTO ai_guest_daily(day,visitor,calls) VALUES(CURRENT_DATE,?,0)");$st->execute([$visitor]);
 $st=db()->prepare("UPDATE ai_guest_daily SET calls=calls+1 WHERE day=CURRENT_DATE AND visitor=? AND calls<15");$st->execute([$visitor]);return $st->rowCount()===1;
}

/** Reuse the existing OpenAI configuration only for the official endpoint. */
function ai_effective_key(array $s): string {
 $key=ai_decrypt((string)($s['api_secret']??''));
 if($key!=='')return $key;
 if(!function_exists('setting'))return '';
 if(rtrim((string)setting('ai_base_url','https://api.openai.com/v1'),'/')!=='https://api.openai.com/v1')return '';
 $key=trim((string)setting('ai_key',''));
 return str_starts_with($key,'sk-')?$key:'';
}
