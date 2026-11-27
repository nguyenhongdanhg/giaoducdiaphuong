<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin','bien_tap','kiem_duyet']);
require dirname(__DIR__).'/inc/lesson_editorial.php';
$message=null;$failed=0;$changed=0;$bookId=(int)($_GET['book']??$_POST['book']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){
    admin_verify_csrf();
    $ids=array_unique(array_map('intval',(array)($_POST['ids']??[])));sort($ids);
    foreach($ids as $id){
        try{
            $lookup=db()->prepare('SELECT book_id FROM pages WHERE id=?');$lookup->execute([$id]);$bid=(int)$lookup->fetchColumn();
            if(!$bid||($bookId&&$bid!==$bookId))throw new RuntimeException('Sách không khớp');
            db()->beginTransaction();
            $q=db()->prepare('SELECT id FROM books WHERE id=? FOR UPDATE');$q->execute([$bid]);
            $q=db()->prepare('SELECT p.*,b.grade_id FROM pages p JOIN books b ON b.id=p.book_id WHERE p.id=? FOR UPDATE');$q->execute([$id]);$page=$q->fetch();
            if(!$page||!hash_equals(lesson_editorial_hash($page),(string)($_POST['hash'][$id]??'')))throw new RuntimeException('Bài đã thay đổi');
            $plan=lesson_editorial_plan($page);
            if(!$plan['changes']){db()->rollBack();continue;}
            $snapshot=$page;unset($snapshot['grade_id']);
            db()->prepare('INSERT INTO book_versions (book_id,snapshot,note,created_by) VALUES (?,?,?,?)')->execute([$bid,json_encode(['page'=>$snapshot],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'page_edit:'.$id,$_SESSION['uid']]);
            db()->prepare('UPDATE pages SET content=? WHERE id=?')->execute([json_encode($plan['blocks'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$id]);
            db()->prepare('UPDATE books SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$bid]);
            audit('doi_chieu_sua_loi','page',$id,json_encode(array_column($plan['changes'],'label'),JSON_UNESCAPED_UNICODE));
            db()->commit();$changed++;
        }catch(Throwable $ex){if(db()->inTransaction())db()->rollBack();error_log('Editorial review page '.$id.': '.$ex->getMessage());$failed++;}
    }
    $message='Đã cập nhật '.$changed.' bài, giữ bản trước trong lịch sử.'.($failed?' Có '.$failed.' bài đã thay đổi hoặc chưa lưu được; tải lại để rà soát.':'');
}
$books=db()->query('SELECT id,title FROM books ORDER BY grade_id,title')->fetchAll();
$params=[];$sql='SELECT p.*,b.title book_title,b.grade_id FROM pages p JOIN books b ON b.id=p.book_id';
if($bookId){$sql.=' WHERE b.id=?';$params[]=$bookId;}$sql.=' ORDER BY b.grade_id,b.id,p.page_no';
$q=db()->prepare($sql);$q->execute($params);$reports=[];$total=0;$issueCount=0;$fixCount=0;$duplicateMap=[];$chosen=null;
while($page=$q->fetch()){
    $total++;$plan=lesson_editorial_plan($page);$issueCount+=count($plan['issues']);$fixCount+=count($plan['changes']);
    foreach(json_decode($page['content'],true)?:[] as $block){$text=trim((string)($block['text']??''));if(mb_strlen($text)>240){$hash=hash('sha256',$text);if(isset($duplicateMap[$hash])&&$duplicateMap[$hash]!==$page['id'])$plan['issues'][]=['label'=>'Đoạn dài trùng nguyên văn với bài khác: cần kiểm tra cách gộp, không tự xóa','index'=>0,'excerpt'=>mb_substr($text,0,180)];else $duplicateMap[$hash]=$page['id'];}}
    if((int)($_GET['page']??0)===(int)$page['id'])$chosen=[$page,$plan];
    if($plan['issues']||$plan['changes'])$reports[]=['id'=>$page['id'],'book_id'=>$page['book_id'],'title'=>$page['title'],'book_title'=>$page['book_title'],'no'=>$page['page_no'],'hash'=>lesson_editorial_hash($page),'issues'=>count($plan['issues']),'changes'=>count($plan['changes'])];
}
admin_header('Rà soát chính tả & bố cục','text_review');flash($message);
?>
<div class="admin-intro"><h2>Đối chiếu nguồn trước khi sửa kiến thức</h2><p>Rà soát mọi bài trong hệ thống, kể cả sách chưa xuất bản. Máy chỉ phát hiện dấu hiệu; không thể xác nhận đã hết mọi lỗi chính tả. Các sửa câu chữ bên dưới chỉ áp dụng khi khớp nguyên văn với mẫu đã đối chiếu. Không đổi địa danh, dữ kiện hoặc diễn đạt lại nội dung chưa xác minh.</p></div>
<div class="cards"><div class="stat"><div class="num"><?= $total ?></div><div class="lbl">Bài đã quét</div></div><div class="stat"><div class="num"><?= count($reports) ?></div><div class="lbl">Bài cần kiểm tra</div></div><div class="stat"><div class="num"><?= $fixCount ?></div><div class="lbl">Mục có bản sửa đối chiếu / sửa chú thích nguồn</div></div></div>
<div class="panel"><form method="get" class="toolbar"><select class="sel" name="book"><option value="0">Tất cả sách</option><?php foreach($books as $book): ?><option value="<?= (int)$book['id'] ?>" <?= (int)$book['id']===$bookId?'selected':'' ?>><?= e($book['title']) ?></option><?php endforeach; ?></select><button class="btn">Rà soát</button></form><p class="help">“Vị trí bản scan” trong chú thích được đối chiếu theo tên ảnh trích, không đồng nhất với số trang in nếu bản scan có bìa. Không dùng công cụ này để tự đoán phần câu bị mất.</p></div>
<?php if($chosen): [$page,$plan]=$chosen; ?>
<div class="panel"><h2><?= e($page['title']) ?></h2><div class="toolbar"><a class="btn" href="pages.php?book=<?= (int)$page['book_id'] ?>&edit=<?= (int)$page['id'] ?>">Mở soạn thảo</a><a class="btn gray" href="/doc.php?book=<?= (int)$page['book_id'] ?>&p=<?= (int)$page['page_no'] ?>&preview=1" target="_blank" rel="noopener">Xem bài</a></div>
<?php foreach($plan['changes'] as $fix): ?><details class="editorial-finding"><summary>Khối <?= $fix['index']+1 ?> · <?= e($fix['label']) ?></summary><div class="editorial-diff"><div><strong>Trước</strong><pre><?= e($fix['before']) ?></pre></div><div><strong>Sau</strong><pre><?= e($fix['after']) ?></pre></div></div><a href="<?= e($fix['source']) ?>" target="_blank" rel="noopener">Mở tài liệu đối chiếu ↗</a></details><?php endforeach; ?>
<?php foreach($plan['issues'] as $issue): ?><details class="editorial-finding"><summary>Khối <?= $issue['index']+1 ?> · <?= e($issue['label']) ?></summary><p><?= e($issue['excerpt']) ?></p><p class="help">Cần đọc lại đúng trang gốc trước khi sửa.</p></details><?php endforeach; ?>
</div><?php endif; ?>
<form method="post" class="panel"><?= admin_csrf_field() ?><input type="hidden" name="book" value="<?= $bookId ?>"><h2>Danh sách rà soát</h2><p class="help">Chọn bài rồi áp dụng những mục đã có bản sửa. Các vấn đề cần đối chiếu vẫn giữ nguyên để tiếp tục rà soát. Bài đang xuất bản sẽ cập nhật ngay; hệ thống sao lưu bản trước.</p><div class="toolbar"><button type="button" class="btn gray" onclick="document.querySelectorAll('[name=\'ids[]\']').forEach(e=>e.checked=true)">Chọn các bài có bản sửa</button><button class="btn" onclick="return confirm('Áp dụng các mục đã đối chiếu cho những bài được chọn? Bản hiện tại sẽ được sao lưu.');">Áp dụng bản sửa đã đối chiếu</button></div><table class="list"><thead><tr><th>Chọn</th><th>Sách / bài</th><th>Mục sửa</th><th>Cần đối chiếu</th><th>Chi tiết</th></tr></thead><tbody>
<?php foreach($reports as $report): ?><tr><td><?php if($report['changes']): ?><input type="checkbox" name="ids[]" value="<?= (int)$report['id'] ?>"><input type="hidden" name="hash[<?= (int)$report['id'] ?>]" value="<?= e($report['hash']) ?>"><?php endif; ?></td><td><small><?= e($report['book_title']) ?></small><br><strong>Bài <?= (int)$report['no'] ?>. <?= e($report['title']) ?></strong></td><td><?= $report['changes'] ?></td><td><?= $report['issues'] ?></td><td><a class="btn gray sm" href="?book=<?= $bookId ?>&page=<?= (int)$report['id'] ?>">Đối chiếu</a></td></tr><?php endforeach; ?>
</tbody></table></form>
<style>.editorial-finding{border:1px solid #d8e3e8;border-radius:12px;padding:14px;margin:14px 0}.editorial-finding summary{font-weight:600;cursor:pointer}.editorial-finding p{margin-top:10px;line-height:1.8}.editorial-diff{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin:15px 0}.editorial-diff pre{white-space:pre-wrap;overflow-wrap:anywhere;font:14px/1.8 system-ui;padding:12px;background:#f2f7fa;max-height:380px;overflow:auto}@media(max-width:700px){.editorial-diff{grid-template-columns:1fr}}</style>
<?php admin_footer(); ?>
