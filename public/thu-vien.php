<?php
require_once is_file(__DIR__.'/config/config.php')?__DIR__.'/config/config.php':dirname(__DIR__).'/config/config.php';
require_once is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php';
require_once is_file(__DIR__.'/inc/digital_lessons.php')?__DIR__.'/inc/digital_lessons.php':dirname(__DIR__).'/inc/digital_lessons.php';
$grade = max(0, min(12, (int)($_GET['lop'] ?? 0)));
$q = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 120, 'UTF-8')) : '';
$sql = "SELECT * FROM books WHERE " . GDDP_PUBLIC_COMPILATION_FILTER . " ORDER BY grade_id,updated_at DESC";
$rows = db()->query($sql)->fetchAll();
$byGrade = [];
$booksById = [];
foreach ($rows as $book) {
    $byGrade[(int)$book['grade_id']][] = gddp_present_book($book);
    $booksById[(int)$book['id']] = $book;
}

function library_search_normalize(string $value): string {
    $value = mb_strtolower($value, 'UTF-8');
    $value = preg_replace(
        ['/\p{M}+/u', '/[àáạảãâầấậẩẫăằắặẳẵ]/u', '/[èéẹẻẽêềếệểễ]/u', '/[ìíịỉĩ]/u',
         '/[òóọỏõôồốộổỗơờớợởỡ]/u', '/[ùúụủũưừứựửữ]/u', '/[ỳýỵỷỹ]/u', '/đ/u'],
        ['', 'a', 'e', 'i', 'o', 'u', 'y', 'd'],
        $value
    ) ?? '';
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '');
}

function library_search_matches(string $text, array $words): bool {
    if (!$words) return false;
    $normalized = ' ' . library_search_normalize($text) . ' ';
    foreach ($words as $word) {
        if (!str_contains($normalized, ' ' . $word . ' ')) return false;
    }
    return true;
}

$normalizedQuery = library_search_normalize($q);
$searchGrade = 0;
if (preg_match('/\blop (1[0-2]|[1-9])\b/', $normalizedQuery, $match)) {
    $searchGrade = (int)$match[1];
    $normalizedQuery = trim(preg_replace('/\blop (1[0-2]|[1-9])\b/', '', $normalizedQuery) ?? '');
}
$words = $normalizedQuery === '' ? [] : array_values(array_unique(explode(' ', $normalizedQuery)));
$searchResults = [];
$topicsById = array_column(digital_topics(), null, 'id');
if ($q !== '' && $words && (!$grade || !$searchGrade || $grade === $searchGrade)) {
    $targetGrade = $grade ?: $searchGrade;
    foreach (digital_lessons() as $lesson) {
        $lessonGrade = (int)$lesson['grade'];
        if (($targetGrade && $lessonGrade !== $targetGrade) || !$lesson['enabled']) continue;
        $topic = $topicsById[$lesson['topic_id']] ?? [];
        $topicTitle = $topic['title'] ?? '';
        if (!library_search_matches($lesson['title'].' '.$topicTitle, $words)
            && !library_search_matches(implode(' ', $topic['legacy_aliases'] ?? []), $words)) continue;
        if (!digital_lesson_structure_valid($lesson)) continue;
        $href = '/bai-hoc.php?lesson='.rawurlencode($lesson['key']);
        $searchResults[$href] = [
            'title' => $lesson['title'], 'grade' => $lessonGrade, 'context' => $topicTitle,
            'rank' => library_search_matches($lesson['title'], $words) ? 0 : 2,
        ];
    }

    $allowedBooks = array_filter($booksById, fn($book) => !$targetGrade || (int)$book['grade_id'] === $targetGrade);
    if ($allowedBooks) {
        $placeholders = implode(',', array_fill(0, count($allowedBooks), '?'));
        $pageQuery = db()->prepare("SELECT book_id, page_no, title FROM pages WHERE book_id IN ($placeholders) ORDER BY book_id, page_no");
        $pageQuery->execute(array_keys($allowedBooks));
        foreach ($pageQuery->fetchAll() as $page) {
            $title = (string)$page['title'];
            if (!library_search_matches($title, $words)) continue;
            $bookId = (int)$page['book_id'];
            $book = $allowedBooks[$bookId];
            $lessonGrade = (int)$book['grade_id'];
            $lessonKey = digital_page_key($book, $page);
            if (!$lessonKey && ($topicId = digital_page_topic($book, $page))) {
                $lessonKey = digital_topic_lessons($topicId)[0]['key'] ?? null;
            }
            if (!$lessonKey && digital_grade_release($lessonGrade)) continue; // The reader otherwise opens the first digital lesson.
            $href = $lessonKey ? '/bai-hoc.php?lesson='.rawurlencode($lessonKey)
                : '/doc.php?book='.$bookId.'&p='.(int)$page['page_no'];
            $searchResults[$href] ??= [
                'title' => $title, 'grade' => $lessonGrade,
                'context' => $lessonKey ? '' : 'Mục lục học liệu hợp nhất', 'rank' => $lessonKey ? 1 : 3,
            ];
        }
    }
    uasort($searchResults, fn($a, $b) => [$a['rank'], $a['grade']] <=> [$b['rank'], $b['grade']]);
}
$resultLimit = 40;
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Thư viện nội dung tổng hợp (Tham khảo) giáo dục địa phương</title><link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"><link rel="stylesheet" href="/assets/css/library.css?v=20261208-1"></head><body><?php gddp_header('library'); ?><main class="library-shell"><aside class="library-side"><h1 class="gddp-sr-only">Thư viện học liệu</h1><p>Giáo dục địa phương<br>Tuyên Quang</p><nav aria-label="Chọn khối lớp"><a href="<?= e('/thu-vien.php'.($q!==''?'?'.http_build_query(['q'=>$q]):'')) ?>" <?= !$grade?'aria-current="page"':'' ?>>Tất cả các lớp</a><?php for($g=1;$g<=12;$g++): ?><a href="?<?= e(http_build_query(['lop'=>$g]+($q!==''?['q'=>$q]:[]))) ?>" <?= $grade===$g?'aria-current="page"':'' ?>>Lớp <?= $g ?></a><?php endfor; ?></nav><div class="library-side-links"><a href="/tham-khao-html.php">Sách HTML gốc đối chiếu</a><a href="/bai-hoc-so.php<?= $grade?'?lop='.$grade:'' ?>">Danh mục bài học số</a></div></aside><section class="library-main"><form class="library-search" role="search"><label for="bookSearch">Tìm tài liệu</label><input id="bookSearch" type="search" name="q" value="<?= e($q) ?>" maxlength="120" placeholder="Tên bài, chủ đề hoặc lớp…"><?php if($grade): ?><input type="hidden" name="lop" value="<?= $grade ?>"><?php endif; ?><button>Tìm kiếm</button></form><nav class="library-tabs" aria-label="Loại học liệu"><a href="#tong-hop">Nội dung tổng hợp (Tham khảo)</a><a href="#nguon">Sách gốc tham khảo</a><a href="/bai-hoc-so.php<?= $grade?'?lop='.$grade:'' ?>">Bài học số</a><a href="#video">Video</a></nav><?php if($searchResults): ?>
<section class="library-search-results" aria-labelledby="library-results-title">
  <h2 id="library-results-title">Kết quả trong học liệu hợp nhất</h2>
  <p><?= count($searchResults) ?> kết quả cho “<?= e($q) ?>”<?php if(count($searchResults)>$resultLimit): ?> · Hiển thị <?= $resultLimit ?> kết quả đầu. Thêm từ khóa hoặc lớp để thu hẹp.<?php endif; ?></p>
  <ul><?php foreach(array_slice($searchResults,0,$resultLimit,true) as $href=>$result): ?>
    <li><a href="<?= e($href) ?>"><span class="library-result-grade">Lớp <?= $result['grade'] ?></span><strong><?= e($result['title']) ?></strong><?php if($result['context']!==''&&$result['context']!==$result['title']): ?><small><?= e($result['context']) ?></small><?php endif; ?></a></li>
  <?php endforeach; ?></ul>
</section>
<?php endif; ?>
<div id="tong-hop" class="library-books<?= $grade?' has-selection':'' ?>"><?php $shown=0;for($g=1;$g<=12;$g++):if($grade&&$g!==$grade)continue;$title=gddp_compilation_title($g);if($q!==''&&(($searchGrade&&$g!==$searchGrade)||(!($searchGrade&&!$words)&&!library_search_matches($title.' học liệu hợp nhất Tuyên Quang',$words))))continue;$shown++;$book=$byGrade[$g][0]??null;$lessons=array_filter(digital_lessons(),fn($l)=>(int)$l['grade']===$g&&digital_lesson($l['key']));$href=$book?'/doc.php?book='.(int)$book['id']:($lessons?'/bai-hoc-so.php?lop='.$g:''); ?><article class="library-book<?= $grade?' library-book-selected':'' ?>"><div class="library-book-main"><?php if($href): ?><a class="library-cover" href="<?= e($href) ?>"><?php else: ?><div class="library-cover"><?php endif; ?><img src="<?= e(gddp_compilation_cover($g)) ?>" alt="Bìa <?= e($title) ?>" width="900" height="1200" loading="lazy"><?php if($href): ?></a><?php else: ?></div><?php endif; ?><div><span class="library-grade">LỚP <?= $g ?></span><h3><?php if($href): ?><a href="<?= e($href) ?>"><?= e($title) ?></a><?php else: ?><?= e($title) ?><?php endif; ?></h3><p><?= $book?'Mở tài liệu và mục lục':($lessons?'Đọc các bài đã biên tập để kiểm thử':'Chưa có nội dung sẵn sàng để đọc') ?></p><?php if($lessons): ?><a class="library-open" href="/bai-hoc-so.php?lop=<?= $g ?>">Bài học số lớp <?= $g ?></a><?php endif; ?><?php if(count($byGrade[$g]??[])>1): ?><details><summary>Các tài liệu khác của lớp</summary><?php foreach(array_slice($byGrade[$g],1) as $other): ?><a href="/doc.php?book=<?= (int)$other['id'] ?>"><?= e($other['title']) ?></a><?php endforeach; ?></details><?php endif; ?></div></div><?php if($grade): ?><section class="library-inline-toc" aria-label="Danh sách bài lớp <?= $g ?>"><header><span>DANH SÁCH BÀI</span><h3>Nội dung lớp <?= $g ?></h3><p>Chọn bài để đọc trực tiếp.</p></header><div class="library-toc-scroll"><?php if($lessons):foreach(digital_topics() as $topic):if((int)$topic['grade']!==$g)continue;$topicLessons=digital_topic_lessons($topic['id']);if(!$topicLessons)continue; ?><section class="library-toc-group"><h4><?= e($topic['title']) ?></h4><?php foreach($topicLessons as $l): ?><a href="/bai-hoc.php?lesson=<?= e($l['key']) ?>"><span aria-hidden="true">📖</span><span><?= e($l['title']) ?></span><small>Mở bài</small></a><?php endforeach; ?></section><?php endforeach; ?><p class="library-toc-note">Các bài số đang ở giai đoạn kiểm thử nội dung.</p><?php elseif($book):$tocQuery=db()->prepare('SELECT page_no,title,needs_review FROM pages WHERE book_id=? ORDER BY page_no');$tocQuery->execute([(int)$book['id']]);$tocPages=$tocQuery->fetchAll();foreach($tocPages as $pg): ?><a class="library-legacy-page" href="/doc.php?book=<?= (int)$book['id'] ?>&amp;p=<?= (int)$pg['page_no'] ?>"><span><?= e($pg['title']?:'Trang '.(int)$pg['page_no']) ?></span><?php if($pg['needs_review']): ?><small>Đang đối chiếu</small><?php endif; ?></a><?php endforeach;if(!$tocPages): ?><p>Danh sách bài đang được biên tập.</p><?php endif;else: ?><p>Lớp này chưa có bài đã biên tập để hiển thị.</p><?php endif; ?></div></section><?php endif; ?></article><?php endfor;if(!$shown&&!$searchResults): ?><p>Không tìm thấy học liệu phù hợp. Thử tên chủ đề hoặc thêm lớp, ví dụ “lễ hội lớp 2”.</p><?php endif; ?></div>
<section class="library-reference" id="nguon"><div><h2>Sách gốc để tham khảo, đối chiếu</h2><p>Giữ nguyên tên, nội dung và bối cảnh của sách GDĐP Hà Giang cũ, Tuyên Quang cũ.</p></div><a href="/tham-khao-html.php<?= $grade?'?lop='.$grade:'' ?>">Danh mục sách HTML có ảnh bìa</a><div class="library-source-books"><?php foreach($grade?[$grade]:range(1,12) as $rg):foreach(['hg'=>'Hà Giang cũ','tq'=>'Tuyên Quang cũ'] as $series=>$name):$cover=gddp_source_cover($series,$rg);if(!$cover)continue; ?><article class="library-source-book"><a href="/sach-tham-khao.php?lop=<?= $rg ?>&amp;seri=<?= $series ?>"><img src="<?= e($cover) ?>" alt="Bìa sách GDĐP <?= e($name) ?> lớp <?= $rg ?>" loading="lazy" width="180" height="240"><h3><?= e($name) ?> · Lớp <?= $rg ?></h3></a><div><a href="/sach-tham-khao.php?lop=<?= $rg ?>&amp;seri=<?= $series ?>">Đọc bản scan</a><a href="/tham-khao-html.php?lop=<?= $rg ?>">HTML đối chiếu</a></div></article><?php endforeach;endforeach; ?></div></section><section class="library-video" id="video"><h2>Video và học liệu bổ trợ</h2><p>Mở video đã được gắn trong bài học hoặc kho tham khảo.</p><a href="/bai-hoc-so.php<?= $grade?'?lop='.$grade:'' ?>">Video theo bài học</a><a href="/nep-song-van-minh.php?nhom=truyen-thong">Kho truyền thông tham khảo</a><a href="/bo-suu-tap.php<?= $grade?'?lop='.$grade:'' ?>">Bộ sưu tập ảnh</a></section><p class="library-credits">Bìa thiết kế cho nội dung tổng hợp (Tham khảo) của dự án, sử dụng ảnh tư liệu có trong hệ thống; không phải bìa sách gốc. <a href="/assets/img/compilation-covers/sources.json">Danh mục ảnh và nguồn</a>.</p></section></main></body></html>
