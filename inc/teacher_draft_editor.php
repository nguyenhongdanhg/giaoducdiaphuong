<?php
function teacher_draft_area(string $name,string $label,string $value,int $max,int $rows=3,bool $required=true): void { ?>
    <label><?= e($label) ?><textarea name="<?= e($name) ?>" rows="<?= $rows ?>" maxlength="<?= $max ?>" <?= $required?'required':'' ?>><?= e($value) ?></textarea></label>
<?php }
function teacher_draft_select_source(string $name,string $label,string $selected,array $sources,bool $required=false): void { ?>
    <label><?= e($label) ?><select name="<?= e($name) ?>" <?= $required?'required':'' ?>><option value=""><?= $required?'Chọn nguồn':'Cần bổ sung tư liệu' ?></option>
    <?php foreach ($sources as $id=>$source): ?><option value="<?= e($id) ?>" <?= $id===$selected?'selected':'' ?>><?= e('['.$id.'] '.$source['title']) ?></option><?php endforeach; ?>
    </select></label>
<?php }
?><!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tạo bài học từ mô tả</title><link rel="stylesheet" href="/assets/css/site-ui.css"><link rel="stylesheet" href="/assets/css/teacher-drafts.css"></head>
<body><?php gddp_header(); ?>
<main class="td-main">
<nav aria-label="Thao tác với bài học" class="td-actions"><a href="/hoc-tap.php">Không gian học tập</a><?php if($id): ?><a href="/tao-bai-hoc.php">Danh sách bản nháp</a><?php endif; ?></nav>
<header class="td-header"><h1><?= $row?e($row['content']['title']):'Tạo bài học từ mô tả' ?></h1>
<p><?= $row?'Bản nháp riêng · Lớp '.(int)$row['grade'].' · Phiên bản '.(int)$row['revision']:'Chọn khối lớp và mô tả bài muốn dạy. Hệ thống tìm tư liệu và soạn bản nháp để bạn kiểm tra.' ?></p></header>
<?php if ($error!==''): ?><p class="td-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if ($row && !$error && ($_GET['saved']??'')==='1'): ?><p class="td-status" role="status">Đã lưu bản nháp.</p><?php endif; ?>
<?php if (!$id): ?>
<form method="post" class="td-card td-form">
<input type="hidden" name="_csrf" value="<?= e(learning_csrf()) ?>">
<label>Khối lớp<select name="grade" required><?php for($i=1;$i<=12;$i++): ?><option value="<?= $i ?>" <?= $i===$grade?'selected':'' ?>>Lớp <?= $i ?></option><?php endfor; ?></select></label>
<?php teacher_draft_area('description','Mô tả chủ đề',$brief['description'],1600,4); ?>
<p class="td-hint">Ví dụ: Một tiết về du lịch cộng đồng ở Nặm Đăm. Học sinh đọc ảnh và thiết kế lịch trình nửa ngày.</p>
<div class="td-columns"><label>Địa bàn<input name="locality" maxlength="180" value="<?= e($brief['locality']) ?>"></label>
<label>Thời lượng<input name="duration" maxlength="100" value="<?= e($brief['duration']) ?>"></label></div>
<?php teacher_draft_area('goals','Mục tiêu mong muốn',$brief['goals'],600,2,false);
teacher_draft_area('activities','Hoạt động mong muốn',$brief['activities'],600,2,false); ?>
<label class="td-check"><input type="checkbox" name="web" value="1" <?= $web?'checked':'' ?>> Tìm thêm nguồn chính thức trên web</label>
<button name="action" value="generate">Tạo bản nháp</button>
</form>
<?php if ($list): ?><section class="td-card"><h2>Bản nháp của tôi</h2><ul>
<?php foreach ($list as $item): ?><li><a href="?id=<?= (int)$item['id'] ?>">Lớp <?= (int)$item['grade'] ?> · <?= e(mb_strimwidth($item['description'],0,105,'…')) ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php elseif ($row):
$doc=$row['content'];$sources=$row['sources'];$media=array_filter($sources,fn($s)=>isset($s['image']));
?>
<div class="td-actions"><a class="td-button" href="?id=<?= $id ?>&amp;view=preview">Xem trước bản đã lưu</a><a href="#xuat-bai">Xuất bài</a></div>
<form class="td-card td-form" method="post">
<input type="hidden" name="_csrf" value="<?= e(learning_csrf()) ?>">
<input type="hidden" name="revision" value="<?= (int)$row['revision'] ?>">
<input type="hidden" name="draft[grade]" value="<?= (int)$row['grade'] ?>">
<label>Tên bài<input name="draft[title]" value="<?= e($doc['title']) ?>" maxlength="180" required></label>
<?php teacher_draft_area('draft[objectives]','Mục tiêu',$doc['objectives'],850);
teacher_draft_area('draft[opening]','Mở đầu',$doc['opening'],900); ?>
<h2>Khám phá</h2>
<?php foreach ($doc['sections'] as $i=>$section): $prefix="draft[sections][$i]"; ?>
<fieldset><legend>Mục <?= $i+1 ?></legend>
<label>Tên mục<input name="<?= $prefix ?>[title]" value="<?= e($section['title']) ?>" maxlength="120" required></label>
<?php teacher_draft_area($prefix.'[text]','Nội dung',$section['text'],2000,5);
teacher_draft_select_source($prefix.'[source]','Nguồn nội dung',$section['source'],$sources); ?>
<label>Kì số liệu<input name="<?= $prefix ?>[period]" value="<?= e($section['period']) ?>" maxlength="70"></label>
<details <?= $section['table']?'open':'' ?>><summary>Bảng dữ liệu</summary>
<?php
$tableLines=[];
foreach ($section['table'] as $cells) $tableLines[]=implode("\t",array_map(fn($cell)=>'"'.str_replace('"','""',$cell).'"',$cells));
teacher_draft_area($prefix.'[table_tsv]','Các hàng của bảng, cách ô bằng phím Tab (dán từ bảng tính)',$tableLines?implode("\n",$tableLines):'',6500,3,false);
teacher_draft_select_source($prefix.'[table_source]','Nguồn bảng',$section['table_source'],$sources);
?></details>
<?php if ($media): teacher_draft_select_source($prefix.'[image]','Ảnh tư liệu',$section['image'],$media); endif; ?>
</fieldset>
<?php endforeach; ?>
<h2>Luyện tập</h2>
<?php if (!$doc['practice']): ?><p>Cần bổ sung tư liệu để tạo câu luyện tập có đáp án.</p><?php endif; ?>
<?php foreach ($doc['practice'] as $i=>$item): $prefix="draft[practice][$i]"; ?>
<fieldset><legend>Câu <?= $i+1 ?></legend>
<?php teacher_draft_area($prefix.'[question]','Câu hỏi',$item['question'],320,2); ?>
<?php foreach ($item['options'] as $j=>$option): ?>
<label>Phương án <?= $j+1 ?><input name="<?= $prefix ?>[options][]" maxlength="170" required value="<?= e($option) ?>"></label>
<?php endforeach; ?>
<label>Đáp án<select name="<?= $prefix ?>[answer]"><?php foreach ($item['options'] as $j=>$option): ?><option value="<?= $j ?>" <?= $item['answer']===$j?'selected':'' ?>>Phương án <?= $j+1 ?></option><?php endforeach; ?></select></label>
<?php teacher_draft_area($prefix.'[explanation]','Giải thích',$item['explanation'],450,2);
teacher_draft_select_source($prefix.'[source]','Nguồn câu hỏi',$item['source'],$sources,true); ?>
</fieldset>
<?php endforeach; ?>
<?php teacher_draft_area('draft[application]','Vận dụng',$doc['application'],900);
teacher_draft_area('draft[assignment]','Yêu cầu bài nộp',$doc['assignment'],1200);
teacher_draft_area('draft[rubric]','Tiêu chí đánh giá',$doc['rubric'],1200); ?>
<button name="action" value="save">Lưu chỉnh sửa</button>
</form>
<section class="td-card"><h2>Tư liệu đối chiếu</h2>
<?php if (!$sources): ?><p>Cần bổ sung tư liệu.</p><?php endif; ?>
<?php foreach ($sources as $sourceId=>$source): ?>
<details><summary><?= e('['.$sourceId.'] '.$source['title']) ?></summary>
<p><a href="<?= e($source['url']) ?>" target="_blank" rel="noopener noreferrer">Mở nguồn</a> <?= e($source['page']) ?></p>
<p class="td-excerpt"><?= e($source['text']) ?></p></details>
<?php endforeach; ?>
</section>
<form id="xuat-bai" class="td-form td-card" method="post">
<h2>Xuất bài</h2><p>Xuất phiên bản đã lưu gần nhất.</p>
<input type="hidden" name="_csrf" value="<?= e(learning_csrf()) ?>">
<input type="hidden" name="revision" value="<?= (int)$row['revision'] ?>">
<input type="hidden" name="action" value="export">
<label>Đối tượng<select name="audience"><option value="student">Học sinh</option><option value="teacher">Giáo viên</option></select></label>
<div class="td-actions"><button name="format" value="docx">Word (.docx)</button><button name="format" value="pdf">PDF (.pdf)</button><button name="format" value="pptx">PowerPoint (.pptx)</button></div>
</form>
<?php endif; ?>
</main></body></html>
