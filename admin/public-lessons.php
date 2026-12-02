<?php
require __DIR__.'/_bootstrap.php';
require_role(['admin','bien_tap','kiem_duyet']);
require_once __DIR__.'/../inc/digital_lessons.php';
$grade=max(0,min(12,(int)($_GET['grade']??0)));
$topics=array_values(array_filter(digital_topics(),fn($t)=>(!$grade||$t['grade']===$grade)&&digital_topic_lessons($t['id'])));
admin_header('Học liệu số đang công khai','public_lessons');
?>
<div class="panel"><p>Mở bài học công khai để đối chiếu. Bài học có trình biên tập cho phép lưu bản nháp và xuất bản các thay đổi văn bản.</p>
<form method="get"><label>Khối lớp <select name="grade"><option value="0">Tất cả</option><?php for($i=1;$i<=12;$i++):?><option value="<?= $i ?>" <?= $grade===$i?'selected':'' ?>>Lớp <?= $i ?></option><?php endfor;?></select></label> <button class="btn">Lọc</button></form>
<p><a href="/bai-hoc-so.php?lop=<?= $grade ?>" target="_blank" rel="noopener">Mở danh mục công khai</a></p></div>
<?php foreach($topics as $topic):?><section class="panel"><h2>Lớp <?= (int)$topic['grade'] ?> · <?= e($topic['title']) ?></h2><table class="list"><tr><th>Thứ tự</th><th>Bài học</th><th>Đối chiếu</th></tr><?php foreach(digital_topic_lessons($topic['id']) as $i=>$lesson):?><tr><td><?= $i+1 ?></td><td><?= e($lesson['title']) ?></td><td><a href="/bai-hoc.php?lesson=<?= e($lesson['key']) ?>" target="_blank" rel="noopener">Xem bản công khai</a><?php if (($lesson['renderer'] ?? '') === 'structured'): ?> · <a href="public-lesson-edit.php?lesson=<?= rawurlencode($lesson['key']) ?>">Mở trình biên tập</a><?php endif; ?></td></tr><?php endforeach;?></table></section><?php endforeach;?>
<?php if(!$topics):?><p>Chưa có bài đủ điều kiện công khai để kiểm thử.</p><?php endif;admin_footer(); ?>
