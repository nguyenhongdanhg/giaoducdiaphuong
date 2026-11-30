<?php
/** Source reconciliation never equates page coverage with editorial correctness. */
function reconciliation_catalog(): array {
    static $catalog;
    if($catalog===null){$catalog=json_decode(file_get_contents(__DIR__.'/source_catalog.json'),true,512,JSON_THROW_ON_ERROR);}
    return $catalog;
}
function reconciliation_catalog_hash(): string { return hash_file('sha256',__DIR__.'/source_catalog.json'); }
function reconciliation_source_image(string $source,int $number): string {
    if(!preg_match('/^(HG|TQ)([1-9]|1[0-2])$/D',$source)||$number<1)throw new InvalidArgumentException('Mã nguồn không hợp lệ.');
    // Preserve the filename width used by each reference edition.
    $width=in_array($source,['HG11','TQ8'],true)?3:2;
    return '/assets/tham-khao/'.strtolower($source).'/p-'.str_pad((string)$number,$width,'0',STR_PAD_LEFT).'.jpg';
}
function reconciliation_page_hash(array $page): string {
    return hash('sha256',json_encode([$page['title'],$page['content']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
}
function reconciliation_grade_units(int $grade): array {return array_values(array_filter(reconciliation_catalog()['units'],fn($u)=>(int)$u['grade']===$grade));}
function reconciliation_grade_groups(int $grade): array {return array_values(array_filter(reconciliation_catalog()['groups'],fn($g)=>(int)$g['grade']===$grade));}
function reconciliation_index(array $items,string $key='id'): array { $out=[];foreach($items as $item)$out[$item[$key]]=$item;return $out; }
function reconciliation_draft_blocks(array $group): array {
    $units=reconciliation_index(reconciliation_catalog()['units']);
    $blocks=[['type'=>'title','text'=>$group['title']],['type'=>'callout','text'=>'BẢN ĐỐI CHIẾU ĐANG BIÊN TẬP. Các trang gốc bên dưới giữ nguyên để kiểm tra đủ nội dung, hình, bảng và yêu cầu học tập; chưa phải bản diễn đạt hợp nhất đã nghiệm thu.'],['type'=>'paragraph','text'=>'Phạm vi: tỉnh Tuyên Quang sau sắp xếp cấp tỉnh theo Nghị quyết 202/2025/QH15. Tên Hà Giang và Tuyên Quang trong phần nguồn chỉ phạm vi hai tỉnh trước sắp xếp; số liệu, địa chỉ và cơ cấu hành chính trong ảnh nguồn phải được đối chiếu theo thời điểm trước khi dùng như thông tin hiện tại.'],['type'=>'paragraph','text'=>$group['note']]];
    foreach($group['units'] as $i=>$id){
        $u=$units[$id];$region=str_starts_with($u['source'],'HG')?'Hà Giang':'Tuyên Quang';
        $blocks[]=['type'=>'heading','text'=>($i+1).'. '.$u['title'].' (phạm vi '.$region.' trước sắp xếp)'];
        $blocks[]=['type'=>'paragraph','text'=>'Mảng nội dung '.$id.'. Giữ đủ kiến thức, mục tiêu, hoạt động mở đầu, hình ảnh, bảng biểu, luyện tập và vận dụng trong trang nguồn. Trang mục lục ghi: '.$u['printed_toc_start'].'; vị trí PDF: '.$u['pdf_start'].'–'.$u['pdf_end'].'. Địa danh trong ảnh là địa danh của tài liệu gốc; chưa đồng nhất với địa chỉ hành chính hiện tại.'];
        // Original pages preserve context and captions. Never substitute guessed OCR for scanned text.
        for($n=$u['pdf_start'];$n<=$u['pdf_end'];$n++)$blocks[]=['type'=>'image','url'=>reconciliation_source_image($u['source'],$n),'caption'=>$id.' · trang PDF '.$n.' · bản nguồn trước sắp xếp','source'=>$u['source'].'; đối chiếu theo vị trí PDF, không suy từ số trang in'];
    }
    return $blocks;
}
function reconciliation_record_valid(array $unit,array $record,array $pages): bool {
    if(($record['catalog_hash']??'')!==reconciliation_catalog_hash())return false;
    $pid=(int)($record['page_id']??0);if(!isset($pages[$pid]))return false;
    $page=$pages[$pid];
    if((int)($page['grade_id']??0)!==(int)$unit['grade']||empty($record['hash'])||!hash_equals(reconciliation_page_hash($page),(string)$record['hash']))return false;
    if(!in_array($record['treatment']??'',['integrated','separate','duplicate','annotated'],true))return false;
    if(trim((string)($record['note']??''))==='')return false;
    foreach(['text','media','activities','administration'] as $check)if(empty($record['checks'][$check]))return false;
    return true;
}
function reconciliation_gate(array $book,array $pages,array $review): array {
    if(($book['source_type']??'')!=='hop_nhat')return [];
    $errors=[];$grade=(int)($book['grade_id']??0);
    if($grade<1||$grade>12)return ['Sách hợp nhất cần gán lớp 1–12.'];
    if(($review['catalog_hash']??'')!==reconciliation_catalog_hash())$errors[]='Ma trận nguồn đã đổi hoặc sách chưa có hồ sơ đối chiếu.';
    $indexed=reconciliation_index($pages);$missing=[];
    foreach(reconciliation_grade_units($grade) as $unit)if(!reconciliation_record_valid($unit,$review['units'][$unit['id']]??[],$indexed))$missing[]=$unit['id'];
    if($missing)$errors[]='Chưa nghiệm thu / nội dung đã đổi: '.implode(', ',$missing).'.';
    if(!$pages)$errors[]='Sách chưa có bài.';
    foreach($pages as $p){
        $blocks=json_decode((string)($p['content']??''),true);$letters=0;
        if(is_array($blocks))foreach($blocks as $block)if(is_array($block)&&in_array($block['type']??'',['paragraph','list','table','quote'],true))$letters+=preg_match_all('/\p{L}/u',(string)($block['text']??''));
        if(!is_array($blocks)||$letters<20){$errors[]='Còn bài rỗng, chỉ có tiêu đề/ảnh hoặc dữ liệu không hợp lệ.';break;}
    }

    foreach($pages as $p)if(str_contains((string)$p['content'],'BẢN ĐỐI CHIẾU ĐANG BIÊN TẬP')){$errors[]='Còn bản đối chiếu nguyên trang chưa biên tập thành bài hợp nhất.';break;}
    foreach($pages as $p)if(!empty($p['needs_review'])){$errors[]='Còn bài được đánh dấu cần kiểm tra.';break;}
    return $errors;
}
function reconciliation_load(int $bookId): array {
    try{$q=db()->prepare('SELECT `value` FROM settings WHERE `key`=?');$q->execute(['reconciliation_'.$bookId]);$value=$q->fetchColumn();$r=json_decode((string)$value,true);return is_array($r)?$r:[];}catch(PDOException $e){return [];}
}
function reconciliation_assets_missing(): array {
    $base=dirname(__DIR__).'/assets';$missing=[];
    foreach(reconciliation_catalog()['sources'] as $s)for($n=1;$n<=$s['pages'];$n++)if(!is_file($base.substr(reconciliation_source_image($s['key'],$n),7)))$missing[]=$s['key'].':'.$n;
    return $missing;
}

function reconciliation_save(int $bookId,array $review): void {
    db()->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)')->execute(['reconciliation_'.$bookId,json_encode($review,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
}
