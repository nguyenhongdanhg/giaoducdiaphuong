<?php
require_once is_file(__DIR__.'/inc/site_ui.php')?__DIR__.'/inc/site_ui.php':dirname(__DIR__).'/inc/site_ui.php';

require file_exists(__DIR__.'/config/config.php') ? __DIR__.'/config/config.php' : dirname(__DIR__).'/config/config.php';
$bookId = (int)($_GET['book'] ?? 0);
$st = db()->prepare("SELECT b.*, CONCAT('Lớp ', g.id) AS grade_name FROM books b LEFT JOIN grades g ON g.id=b.grade_id WHERE b.id=?");
$st->execute([$bookId]); $book = $st->fetch();if($book)$book=gddp_present_book($book);
$editorPreview=($_GET['preview']??'')==='1' && isset($_SESSION['uid']) && in_array($_SESSION['role']??'', ['admin','bien_tap','kiem_duyet'],true);
if (!$book || (!$editorPreview && !in_array($book['status'], ['da_duyet','da_xuat_ban']))) { http_response_code(404); exit('Không tìm thấy sách hoặc sách chưa được duyệt.'); }
if ($editorPreview) header('Cache-Control: private, no-store');

$gradeId = (int)$book['grade_id'];
if (!$editorPreview && ($book['source_type'] ?? '') === 'hop_nhat'
    && (int)($_GET['p'] ?? 0) === 0 && ($_GET['offline'] ?? '') !== '1'
    && $gradeId >= 1 && $gradeId <= 12) {
    header('Location: /thu-vien.php?lop='.$gradeId, true, 302);
    exit;
}

$st = db()->prepare("SELECT id,page_no,title,content,needs_review FROM pages WHERE book_id=? ORDER BY page_no");
$st->execute([$bookId]); $pages = $st->fetchAll();
if (!$pages) exit('Sách chưa có trang nào.');

$cur = (int)($_GET['p'] ?? 0);
$overview = $cur === 0;
if (!$cur) $cur = $pages[0]['page_no'];
$page = null;
foreach ($pages as $pg) if ((int)$pg['page_no'] === $cur) $page = $pg;
if (!$page) $page = $pages[0];
require_once file_exists(__DIR__.'/inc/digital_lessons.php')?__DIR__.'/inc/digital_lessons.php':dirname(__DIR__).'/inc/digital_lessons.php';
// Open the actual lesson, not an intermediate topic catalog.
if(!$editorPreview && ($book['source_type']??'')==='hop_nhat'){
 $digitalKey=!$overview?digital_page_key($book,$page):null;
 $digitalTopic=!$overview?digital_page_topic($book,$page):null;
 if(!$digitalKey && $digitalTopic){$candidates=digital_topic_lessons($digitalTopic);$digitalKey=$candidates[0]['key']??null;}
 if(!$digitalKey && digital_grade_release((int)$book['grade_id'])){
  foreach(digital_topics() as $topic)if($topic['grade']===(int)$book['grade_id']){
   $candidates=digital_topic_lessons($topic['id']);if($candidates){$digitalKey=$candidates[0]['key'];break;}
  }
 }
 if($digitalKey){$_GET['lesson']=$digitalKey;require __DIR__.'/bai-hoc.php';exit;}
}
$idx = array_search($page, $pages, true);
$prev = $pages[$idx-1]['page_no'] ?? null;
$next = $pages[$idx+1]['page_no'] ?? null;

$st = db()->prepare("SELECT * FROM media WHERE page_id=?");
$st->execute([$page['id']]); $media = $st->fetchAll();

// địa điểm gắn với trang này
$st = db()->prepare("SELECT p.* FROM places p JOIN page_places pp ON pp.place_id=p.id WHERE pp.page_id=?");
$st->execute([$page['id']]); $places = $st->fetchAll();
// Từ điển địa danh để tự gắn liên kết bản đồ trong văn bản bài đọc
try {
    $allPlaces = db()->query("SELECT * FROM places
        WHERE lat IS NOT NULL AND lng IS NOT NULL AND CHAR_LENGTH(name)>=3
        ORDER BY CHAR_LENGTH(name) DESC")->fetchAll();
} catch (PDOException $ex) { $allPlaces = []; }

// câu hỏi luyện tập (chỉ đã duyệt)
$st = db()->prepare("SELECT * FROM questions WHERE (page_id=? OR book_id=?) AND status='da_duyet' ORDER BY id");
$st->execute([$page['id'], $bookId]); $quiz = $st->fetchAll();

require_once file_exists(__DIR__.'/inc/lesson_editorial.php')?__DIR__.'/inc/lesson_editorial.php':dirname(__DIR__).'/inc/lesson_editorial.php';
require_once file_exists(__DIR__.'/inc/reconciliation.php')?__DIR__.'/inc/reconciliation.php':dirname(__DIR__).'/inc/reconciliation.php';
$wrongSource = !$overview && lesson_known_source_mismatch($book, $page);
$offlineHref = '/doc.php?book='.$bookId.'&p='.(int)$page['page_no'].'&offline=1';
if (($_GET['offline'] ?? '') === '1') {
    if ($overview || $editorPreview || $wrongSource || !in_array($book['status'], ['da_duyet','da_xuat_ban'], true)) {
        http_response_code(404);
        exit('Bài học này chưa sẵn sàng để tải xuống.');
    }
    require_once (is_file(__DIR__.'/inc/offline_lesson.php') ? __DIR__ : dirname(__DIR__)).'/inc/offline_lesson.php';
    $remaining = 12 * 1024 * 1024;
    $content = '';
    foreach ((array)json_decode($page['content'] ?? '', true) as $block) {
        if (is_array($block)) $content .= offline_block($block, '/', $remaining);
    }
    foreach ($media as $item) {
        $content .= offline_media($item['url'], $item['caption'] ?? '', '/', $remaining).offline_source($item['source'] ?? '');
    }
    $content = offline_section('noi-dung', 'Nội dung bài học', $content);
    if ($places) {
        $content .= offline_section('dia-diem', 'Địa điểm liên quan', offline_list(array_map(
            fn($place) => $place['name'].(!empty($place['address']) ? ' · '.$place['address'] : ''), $places)));
    }
    if ($quiz) {
        $practice = '';
        foreach ($quiz as $question) {
            $practice .= '<p><strong>'.offline_text($question['question']).'</strong></p><details><summary>Xem đáp án</summary><p>'
                .offline_text($question['answer']).'</p><p>'.offline_text($question['explanation'] ?? '').'</p>'.offline_source($question['source'] ?? '').'</details>';
        }
        $content .= offline_section('luyen-tap', 'Luyện tập', $practice);
    }
    $label = !empty($page['needs_review']) ? 'Bài đang chờ đối chiếu bản gốc' : 'Học liệu giáo dục địa phương';
    offline_send('hoc-lieu-'.$bookId.'-bai-'.(int)$page['page_no'].'.html', offline_document($page['title'], $content, $label));
    exit;
}
$sourceReviewPending=($book['source_type']??'')==='hop_nhat' && (bool)reconciliation_gate($book,array_map(fn($p)=>$p+['grade_id'=>(int)$book['grade_id']],$pages),reconciliation_load($bookId));
function render_paragraph_smart(string $text): string { return lesson_paragraph_html($text); }

function render_blocks(string $json): string {
    $blocks = json_decode($json, true);
    if (!is_array($blocks)) return '<div class="callout">⚠ Nội dung trang ở dạng chưa rõ cấu trúc — cần kiểm tra.</div>';
    $html = ''; $imageRun=false;
    foreach ($blocks as $b) {
        if(!is_array($b)) continue;
        $isImage=($b['type']??'')==='image';
        $sourcePage=$isImage&&preg_match('~^/assets/tham-khao/(?:hg|tq)(?:1[0-2]|[1-9])/p-[0-9]+\.jpg$~',(string)($b['url']??$b['text']??''));
        if($isImage&&!$imageRun){$html.='<div class="lesson-illustrations">';$imageRun=true;}
        elseif(!$isImage&&$imageRun){$html.='</div>';$imageRun=false;}
        // Ảnh/video bản cũ lưu URL trong 'text', bản mới tách riêng 'url'
        $url = $b['url'] ?? $b['text'] ?? '';
        switch ($b['type'] ?? '') {
            case 'title':     $html .= '<h2>'.e($b['text'] ?? '').'</h2>'; break;
            case 'paragraph': $html .= render_paragraph_smart($b['text'] ?? ''); break;
            case 'heading':   $html .= '<h3>'.e($b['text'] ?? '').'</h3>'; break;
            case 'callout':   $html .= '<div class="callout">🔍 <strong>Điểm cần kiểm tra:</strong> '.e($b['text'] ?? '').'</div>'; break;
            case 'image':
                if (trim((string)$url) === '') break;
                $decorative=in_array($url,['/assets/img/gddp/lop6/img-tq6-024-078.jpg','/assets/img/gddp/lop6/img-tq6-024-079.jpg','/assets/img/gddp/lop6/img-tq6-024-080.jpg'],true);
                if($decorative)$html.='<details class="source-decoration"><summary>Chi tiết trang trí từ trang sách gốc</summary>';
                $html .= '<figure class="media-figure'.($sourcePage?' source-facsimile':'').'"><img class="media-zoom" src="'.e($url).'" alt="'.e($b['caption'] ?? '').'" loading="lazy" data-caption="'.e($b['caption'] ?? '').'" data-full="'.e($url).'">'
                       . (!empty($b['caption'])||!empty($b['source']) ? '<figcaption>'.e($b['caption']??'').(!empty($b['source'])?'<small style="display:block">Nguồn: '.e($b['source']).'</small>':'').'</figcaption>' : '').'</figure>';
                if($decorative)$html.='</details>';
                break;
            case 'audio':
                if (trim((string)$url) === '') break;
                $html .= '<figure class="media-figure"><audio class="media-audio" controls preload="none" src="'.e($url).'">Trình duyệt không phát được âm thanh này.</audio>'
                       . (!empty($b['caption']) ? '<figcaption>'.e($b['caption']).'</figcaption>' : '').'</figure>';
                break;
            case 'media_row':
                $columns=max(1,min(4,(int)($b['columns']??2)));
                $ratio=in_array($b['ratio']??'', ['wide_left','wide_right'],true)?$b['ratio']:'equal';
                $fit=($b['fit']??'')==='cover'?'cover':'contain';
                $html.='<section class="lesson-media-row media-cols-'.$columns.' media-ratio-'.e($ratio).'" style="--media-fit:'.$fit.'">';
                foreach((array)($b['items']??[]) as $item){
                    if(!is_array($item))continue;
                    $u=(string)($item['url']??'');if(!preg_match('~^(https?://|/(?!/))~i',$u))continue;
                    $cap=(string)($item['caption']??'');$kind=$item['type']??'image';
                    $html.='<figure class="media-figure">';
                    if($kind==='image')$html.='<img class="media-zoom" src="'.e($u).'" alt="'.e($cap).'" data-full="'.e($u).'" data-caption="'.e($cap).'" loading="lazy">';
                    elseif($kind==='audio')$html.='<audio controls preload="none" src="'.e($u).'"></audio>';
                    elseif(preg_match('~\.(mp4|webm)(?:[?#]|$)~i',$u))$html.='<video controls preload="metadata" src="'.e($u).'"></video>';
                    else $html.='<iframe title="Video học liệu" src="'.e(yt_embed($u)).'" loading="lazy" allowfullscreen></iframe>';
                    if($cap!==''||!empty($item['source']))$html.='<figcaption>'.e($cap).(!empty($item['source'])?'<small>Nguồn: '.e($item['source']).'</small>':'').'</figcaption>';
                    $html.='</figure>';
                }
                $html.='</section>';
                if(!empty($b['caption']))$html.='<p class="media-gallery-note">'.e($b['caption']).'</p>';
                break;
            case 'gallery':
                $items = array_values(array_filter($b['items'] ?? [], fn($it) => is_array($it) && trim((string)($it['url'] ?? '')) !== ''));
                if (!$items) break;
                $html .= '<div class="media-gallery">';
                foreach ($items as $it) {
                    $cap = $it['caption'] ?? '';
                    $html .= '<figure><img class="media-zoom" src="'.e($it['url']).'" alt="'.e($cap).'" loading="lazy" data-caption="'.e($cap).'" data-full="'.e($it['url']).'">'
                           . ($cap !== '' ? '<figcaption>'.e($cap).'</figcaption>' : '').'</figure>';
                }
                $html .= '</div>';
                if (!empty($b['caption'])) $html .= '<p class="media-gallery-note">'.e($b['caption']).'</p>';
                break;
            case 'video':
                if (trim((string)$url) === '') break;
                $html .= '<figure style="margin:18px 0"><div style="position:relative;padding-top:56.25%;border-radius:12px;overflow:hidden"><iframe src="'.e(yt_embed($url)).'" style="position:absolute;inset:0;width:100%;height:100%;border:0" allowfullscreen loading="lazy"></iframe></div>'
                       . (!empty($b['caption']) ? '<figcaption style="text-align:center;color:#3a4352;font-weight:600;font-size:.9rem;margin-top:6px">'.e($b['caption']).'</figcaption>' : '').'</figure>';
                break;
            case 'html':      $html .= '<div class="block-html" style="margin:18px 0">'.($b['html'] ?? '').'</div>'; break;
            case 'divider':   $html .= '<hr style="border:0;border-top:2px dashed var(--line);margin:26px 0">'; break;
            case 'quote':     $html .= '<blockquote style="margin:18px 0;padding:14px 20px;border-left:4px solid var(--blue);background:var(--blue-soft);border-radius:0 12px 12px 0;font-style:italic">'.e($b['text'] ?? '').'</blockquote>'; break;
            case 'list':
                $items = array_filter(array_map('trim', explode("\n", $b['text'] ?? '')));
                $html .= '<ul style="margin:12px 0 12px 22px">'.implode('', array_map(fn($it) => '<li style="margin:6px 0">'.e($it).'</li>', $items)).'</ul>';
                break;
            case 'table':
                $rows = array_filter(array_map('trim', explode("\n", $b['text'] ?? '')));
                if (!$rows) break;
                $html .= '<div style="overflow-x:auto;margin:18px 0"><table style="border-collapse:collapse;width:100%;font-size:.95rem">';
                foreach ($rows as $i => $row) {
                    $cells = array_map('trim', explode('|', $row));
                    $tag = $i === 0 ? 'th' : 'td';
                    $style = 'border:1px solid var(--line);padding:8px 10px;text-align:left'.($i === 0 ? ';background:var(--blue-soft);color:var(--blue)' : '');
                    $html .= '<tr>'.implode('', array_map(fn($c) => "<$tag style=\"$style\">".e($c)."</$tag>", $cells)).'</tr>';
                }
                $html .= '</table></div>';
                break;
            case 'quiz':      $html .= render_quiz($b); break;
            default:          $html .= '<div class="callout">⚠ Khối chưa hỗ trợ: '.e($b['type'] ?? '?').'</div>';
        }
    }
    if($imageRun)$html.='</div>';
    return preg_replace('~</ul>\s*<ul class="lesson-list">~','',$html);
}

// Chuyển link YouTube thường thành link nhúng
function yt_embed(string $url): string {
    if (preg_match('!(?:youtube\.com/(?:embed/|watch\?v=)|youtu\.be/)([\w-]{6,})!', $url, $m)) {
        return 'https://www.youtube.com/embed/'.$m[1];
    }
    return $url;
}

// Địa danh trong bài → nút bấm mở bản đồ. Mỗi địa danh chỉ gắn 1 lần mỗi trang.
// Các dạng tên của một địa điểm: tên chính + bí danh (cách nhau bởi dấu phẩy/chấm phẩy)
function place_forms(array $p): array {
    $forms = [trim((string)($p['name'] ?? ''))];
    foreach (preg_split('/[,;\n]+/u', (string)($p['aliases'] ?? '')) as $a) {
        $forms[] = trim($a);
    }
    $out = [];
    foreach ($forms as $f) if (mb_strlen($f) >= 3) $out[mb_strtolower($f)] = $f;
    return array_values($out);
}

function link_places(string $html, array $places, array &$used = []): string {
    if (!$places || $html === '') return $html;
    // Dạng dài xét trước để "Thành phố Hà Giang" thắng "Hà Giang"
    $forms = [];
    foreach ($places as $i => $p) {
        foreach (place_forms($p) as $f) $forms[] = ['i' => $i, 'f' => $f, 'len' => mb_strlen($f)];
    }
    usort($forms, fn($a, $b) => $b['len'] <=> $a['len']);
    return preg_replace_callback('/>([^<>]+)</u', function ($m) use ($places, $forms, &$used) {
        $t = $m[1];
        if (str_contains($t, 'place-pin')) return $m[0];
        $found = [];
        foreach ($forms as $fm) {
            $pos = mb_stripos($t, $fm['f']);
            if ($pos === false) continue;
            $n = count($found);
            $found[$n] = ['i' => $fm['i'], 'text' => mb_substr($t, $pos, $fm['len'])];
            $t = mb_substr($t, 0, $pos) . "\x01" . $n . "\x01" . mb_substr($t, $pos + $fm['len']);
        }
        if (!$found) return $m[0];
        $t = preg_replace_callback('/\x01(\d+)\x01/u', function ($mm) use ($places, $found, &$used) {
            $it = $found[(int)$mm[1]] ?? null;
            if (!$it) return '';
            $p = $places[$it['i']];
            if (isset($used[$p['name']])) return e($it['text']);
            $used[$p['name']] = true;
            return '<button type="button" class="place-pin" data-name="' . e($p['name'])
                 . '" data-lat="' . e((string)$p['lat']) . '" data-lng="' . e((string)$p['lng'])
                 . '" data-addr="' . e((string)($p['address'] ?? '')) . '">' . e($it['text']) . '</button>';
        }, $t);
        return '>' . $t . '<';
    }, $html);
}

// Bộ trắc nghiệm tương tác: chấm ngay trên trang, hiện giải thích sau khi nộp
function render_quiz(array $b): string {
    static $instance=0;$instance++;
    $title = $b['title'] ?? 'Bộ câu hỏi trắc nghiệm';
    $html = '<section class="panel quiz-block" style="margin:22px 0"><h2 style="color:var(--blue)">❓ '.e($title).'</h2>';
    foreach (($b['questions'] ?? []) as $qi => $q) {
        $html .= '<div class="quiz-q" style="border:1px solid var(--line);border-radius:10px;padding:14px;margin-bottom:10px" data-q="'.(int)$qi.'">';
        $html .= '<p><strong>Câu '.($qi+1).'.</strong> '.e($q['q'] ?? '').'</p>';
        foreach (($q['options'] ?? []) as $oi => $opt) {
            $html .= '<label class="quiz-opt" style="display:flex;gap:8px;align-items:flex-start;margin:6px 0;padding:8px 10px;border:1px solid var(--line);border-radius:8px;cursor:pointer" data-oi="'.(int)$oi.'">'
                   . '<input type="radio" name="qz'.$instance.'-'.$qi.'" value="'.(int)$oi.'" style="margin-top:3px;accent-color:var(--blue)">'
                   . '<span><strong>'.e(mb_chr(65+$oi, 'UTF-8')).'.</strong> '.e($opt).'</span></label>';
        }
        $html .= '<input type="hidden" class="quiz-correct" value="'.(int)($q['correct'] ?? 0).'">';
        $html .= !empty($q['explain']) ? '<div class="quiz-explain" style="display:none;margin-top:8px;padding:8px 12px;background:var(--blue-soft);border-radius:8px;font-size:.9rem">💡 '.e($q['explain']).'</div>' : '';
        $html .= '</div>';
    }
    $html .= '<div class="toolbar" style="margin-top:12px"><button type="button" class="btn quiz-check">✔ Kiểm tra đáp án</button>'
           . '<span class="quiz-score" style="font-weight:700;color:var(--blue);align-self:center"></span></div></section>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($book['title']) ?> — Trình đọc</title><link rel="stylesheet" href="/assets/css/style.css"><style>
.lesson-media-row{display:grid;gap:16px;margin:24px 0;align-items:start}.lesson-media-row.media-cols-1{grid-template-columns:minmax(0,1fr)}.lesson-media-row.media-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}.lesson-media-row.media-cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}.lesson-media-row.media-cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}.lesson-media-row.media-cols-2.media-ratio-wide_left{grid-template-columns:2fr 1fr}.lesson-media-row.media-cols-2.media-ratio-wide_right{grid-template-columns:1fr 2fr}.page-content .lesson-media-row figure{margin:0;min-width:0}.page-content .lesson-media-row img{height:220px;width:100%;object-fit:var(--media-fit,contain);background:#f3f6fa}.lesson-media-row iframe,.lesson-media-row video{width:100%;aspect-ratio:16/9;border:0;border-radius:12px}.lesson-media-row audio{width:100%}.lesson-media-row figcaption small{display:block;font-size:.8em;font-weight:400;color:#566576}@media(max-width:600px){.lesson-media-row[class*="media-cols-"]{grid-template-columns:1fr!important}.page-content .lesson-media-row img{height:auto;max-height:420px}}
</style><style>
.reader-body{background:linear-gradient(120deg,#eef3f8,#f5f6f2)}
.reader-page{padding:36px 42px;border:1px solid #e0e6eb}
.lesson-title{font-family:system-ui,sans-serif;font-size:clamp(1.45rem,2.7vw,2rem);line-height:1.45;letter-spacing:-.02em;color:#173b61;margin:0 0 30px;padding:0 0 20px;border-bottom:2px solid #dce8f2;overflow-wrap:anywhere}
.page-content{font-family:Georgia,'Times New Roman',serif;font-size:18px;line-height:1.9;color:#263442;max-width:82ch;margin:auto}
.page-content p{font-size:18px;line-height:1.75;letter-spacing:0;text-align:left;hyphens:none;margin:0 0 14px;overflow-wrap:break-word}
.page-content h2,.page-content h3{font-family:system-ui,sans-serif;text-wrap:pretty;letter-spacing:0;line-height:1.55;overflow-wrap:break-word}
.page-content h2{font-size:1.3rem;padding:12px 16px;margin:26px 0 14px}
.page-content h3,.page-content .lesson-subheading{font-size:1.1rem;margin:24px 0 12px;color:#234d71}
.page-content .lesson-list{margin:12px 0 24px;padding-left:25px;list-style:disc}
.page-content .lesson-list li{padding:0;margin:10px 0;line-height:1.85}.page-content .lesson-list li:before{content:none}
.page-content .fig-ref{font-family:system-ui,sans-serif;font-size:.87rem;line-height:1.65;font-style:italic;margin:15px 0 24px;background:#f3f6f8;padding:10px 13px;border-left:3px solid #9ab9c7;color:#4e6576}
.lesson-illustrations{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:start;margin:22px 0 30px}
.page-content .lesson-illustrations>figure{margin:0;min-width:0}.lesson-illustrations>figure:only-child{grid-column:1/-1}
.page-content .lesson-illustrations img{height:auto;max-height:340px;width:100%;object-fit:contain;border-radius:8px;background:#f5f7f9}
.page-content figcaption{font-family:system-ui,sans-serif;font-size:.8rem;font-weight:400;line-height:1.65;text-align:center;margin-top:10px}
.source-facsimile{grid-column:1/-1}.source-facsimile img{max-height:none!important;width:100%;object-fit:contain!important}.source-decoration{font:12px/1.6 system-ui;color:#61798b;border:1px dashed #d5e0e6;border-radius:9px;padding:9px;grid-column:1/-1}.source-decoration summary{cursor:pointer}.page-content .source-decoration img{max-height:130px}
.page-content .media-gallery{margin:26px 0}.page-content table{font-family:system-ui,sans-serif;line-height:1.7}.page-content hr{margin:32px 0}
@media(max-width:760px){.reader-page{padding:24px 18px}.page-content,.page-content p{font-size:17px;line-height:1.85}.lesson-illustrations{grid-template-columns:1fr;gap:18px}.lesson-title{margin-bottom:24px}.page-content h2{padding:10px 12px;font-size:1.18rem}}
@media print{.toc,.reader-header,.pager,.site-footer,.back{display:none!important}.reader-page{border:0;padding:0;box-shadow:none}.page-content{max-width:none}.page-content figure,.page-content h2,.page-content h3{break-inside:avoid}.page-content h2,.page-content h3{break-after:avoid}}
</style><?php if(($book['source_type']??'')==='hop_nhat'): ?><link rel="stylesheet" href="/assets/css/lesson-typography.css"><?php endif; ?><link rel="stylesheet" href="/assets/css/site-ui.css?v=20261128-1"></head>
<body class="reader-body" data-grade="<?= (int)$book['grade_id'] ?>">
<?php if($editorPreview): ?><div class="callout" style="margin:12px">Bản xem trước dành cho biên tập · nội dung chưa nhất thiết đã xuất bản. <a href="/admin/pages.php?book=<?= $bookId ?>&edit=<?= (int)$page['id'] ?>">Quay lại soạn bài</a></div><?php endif; ?>
<?php gddp_header("library"); ?><div class="gddp-book-caption"><?= e($book["title"]) ?> · <a href="/bo-suu-tap.php?book=<?= (int)$bookId ?>">Ảnh trong tài liệu</a></div>

<?php if ($overview): ?>
<nav class="ht-crumb" style="max-width:1080px;margin:0 auto;padding:14px 18px 0;font-size:.88rem;color:#667085">
  <a href="/thu-vien.php" style="color:#0f3dba;text-decoration:none">Sách điện tử</a>
  <?php if ($book['grade_name']): ?> › <a href="/thu-vien.php?lop=<?= $book['grade_id'] ?>" style="color:#0f3dba;text-decoration:none"><?= e($book['grade_name']) ?></a><?php endif; ?>
  › <span style="color:#29303e"><?= e($book['title']) ?></span>
</nav>
<main class="book-head-grid" id="bookHead">
  <div>
    <div class="book-cover">
      <?php if ($book['cover_image']): ?><img src="<?= e($book['cover_image']) ?>" alt="Bìa <?= e($book['title']) ?>" style="width:100%;height:100%;object-fit:cover">
      <?php else: ?><?= e(mb_substr($book['title'],0,40)) ?><?php endif; ?>
    </div>
  </div>
  <div>
    <h1 style="margin:0 0 6px;font-size:1.75rem;color:#1d2433"><?= e($book['title']) ?></h1>
    <p style="margin:0 0 12px;color:#475467">Năm cập nhật: <?= (int)substr($book['updated_at'],0,4) ?><?= $book['grade_name'] ? ' · '.e($book['grade_name']) : '' ?></p>
    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:6px">
      <span style="background:#e8edfb;color:#0f3dba;border-radius:999px;padding:6px 18px;font-weight:700;font-size:.88rem">Đọc trực tuyến</span>
      <span style="background:#eef1f6;color:#475467;border-radius:999px;padding:6px 18px;font-size:.88rem"><?= $book['source_type']==='nguon' ? 'Tài liệu nguồn' : 'Nội dung tổng hợp (Tham khảo)' ?></span>
    </div>
    <p style="margin:10px 0 0;color:#475467"><?= e($book['description'] ?: 'Thư viện học liệu số — nội dung bám sát chương trình Giáo dục địa phương.') ?></p>

    <nav style="display:flex;gap:26px;border-bottom:1px solid #eceef2;margin-top:20px" aria-label="Tab thông tin sách">
      <a href="#muc-luc" style="padding:12px 2px;font-weight:700;color:#0f3dba;text-decoration:none;border-bottom:3px solid #0f3dba">Mục lục</a>
      <a href="#thong-tin" style="padding:12px 2px;font-weight:700;color:#475467;text-decoration:none;border-bottom:3px solid transparent">Thông tin</a>
    </nav>

    <?php $newDigital=($book['source_type']??'')==='hop_nhat'?array_values(array_filter(digital_lessons(),fn($l)=>$l['enabled']&&(int)$l['grade']===(int)$book['grade_id'])):[];if($newDigital): ?>
    <section style="margin-top:18px;padding:16px;background:linear-gradient(110deg,#e8f5ef,#eef0ff);border:1px solid #c9dfda;border-radius:16px"><strong>Bài học số mới để kiểm thử</strong><div style="display:grid;gap:9px;margin-top:10px"><?php foreach($newDigital as $dl): ?><a href="/bai-hoc.php?lesson=<?= e($dl['key']) ?>" style="font-weight:650;color:#125c60"><?= e((digital_topic($dl['topic_id']??'')['title']??'Bài học').' → '.$dl['title']) ?> ↗</a><?php endforeach; ?></div></section>
    <?php endif; ?>
    <div id="muc-luc" style="margin-top:18px;display:grid;gap:12px">
      <?php foreach ($pages as $i => $pg): $hasContent = !lesson_known_source_mismatch($book,$pg) && mb_strlen(trim(strip_tags(render_blocks($pg['content'] ?? '')))) > 0; ?>
      <details <?= $i===0?'open':'' ?> style="background:#fff;border:1px solid #e6eaf2;border-radius:14px;overflow:hidden;box-shadow:0 1px 4px rgba(16,24,40,.05)">
        <summary style="display:flex;align-items:center;gap:12px;padding:16px 18px;cursor:pointer;font-weight:700;color:#1d2433;list-style:none;font-size:1.02rem">
          <span style="flex:none;width:32px;height:32px;border-radius:9px;background:#e8edfb;color:#0f3dba;display:grid;place-items:center;font-size:.9rem"><?= $i+1 ?></span>
          <span class="sumline"><span class="sumtitle"><?= e($pg['title'] ?: '(chưa có tiêu đề)') ?></span>
          <?php if ($pg['needs_review']): ?><span style="flex:none;background:#fff7ed;color:#b45309;border:1px solid #fdba74;border-radius:999px;padding:2px 10px;font-size:.78rem">🔍 cần kiểm tra</span><?php endif; ?></span>
          <span style="flex:none;color:#98a2b3;transition:transform .2s">⌄</span>
        </summary>
        <div style="border-top:1px solid #eef1f6;padding:14px 18px;background:#f8faff">
          <?php if ($hasContent): ?>
            <?php foreach (preg_split('/\n/', lesson_known_source_mismatch($book,$pg)?'Bài đang sửa do gộp nhầm nguồn lớp.':trim(strip_tags(render_blocks($pg['content'] ?? '')))) as $line): if (trim($line)==='') continue; ?>
              <div style="padding:4px 0;color:#475467;font-size:.94rem;overflow-wrap:anywhere">· <?= e(mb_substr(trim($line),0,90)) ?></div>
            <?php endforeach; ?>
          <?php else: ?>
            <div style="color:#98a2b3">Bài này chưa có nội dung — sẽ sớm cập nhật.</div>
          <?php endif; ?>
          <a href="?book=<?= $bookId ?>&p=<?= $pg['page_no'] ?>" style="display:inline-block;margin-top:10px;background:#0f3dba;color:#fff;border-radius:9px;padding:8px 16px;font-weight:700;font-size:.92rem;text-decoration:none">📖 Đọc bài này →</a>
        </div>
      </details>
      <?php endforeach; ?>
    </div>

    <div id="thong-tin" style="margin-top:22px;color:#475467;font-size:.95rem">
      <?php if ($book['source_ref']): ?><p>📚 Nguồn học liệu: <?= e($book['source_ref']) ?></p><?php endif; ?>
      <p>🏫 Bộ sách: Giáo dục địa phương tỉnh Tuyên Quang<?= $book['grade_name'] ? ' — '.e($book['grade_name']) : '' ?></p>
      <p>🔁 Cập nhật lần cuối: <?= e(substr($book['updated_at'],0,10)) ?></p>
    </div>
  </div>
</main>
<script>
// Tab Mục lục / Thông tin chuyển đổi
document.querySelectorAll('#bookHead nav[aria-label] a').forEach(a=>{
  a.addEventListener('click',ev=>{
    ev.preventDefault();
    document.querySelectorAll('#bookHead nav[aria-label] a').forEach(x=>{x.style.color='#667085';x.style.borderBottom='3px solid transparent';});
    a.style.color='#0f3dba';a.style.borderBottom='3px solid #0f3dba';
    const t=a.getAttribute('href');
    document.getElementById('muc-luc').style.display = t==='#muc-luc'?'grid':'none';
    document.getElementById('thong-tin').style.display = t==='#thong-tin'?'block':'none';
  });
});
</script>
<?php else: ?>
<div class="reader-layout">
  <aside class="toc">
    <h4>Nội dung sách</h4>
    <?php foreach ($pages as $pg): ?>
      <a class="<?= (int)$pg['page_no']===$cur?'active':'' ?>" href="?book=<?= $bookId ?>&p=<?= $pg['page_no'] ?>">
        <?= e(preg_replace('/^\s*\d+\s*[.:–-]\s*/u', '', $pg['title']) ?: '(không tiêu đề)') ?><?= $pg['needs_review'] ? ' 🔍' : '' ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <main class="reader-page">
    <a href="?book=<?= $bookId ?>" style="display:inline-block;margin-bottom:14px;font-size:.9rem;color:var(--blue);text-decoration:none">← Về trang chủ đề sách</a>
    <?php if($sourceReviewPending): ?><div class="callout"><strong>Bản tổng hợp đang đối chiếu, chưa nghiệm thu toàn bộ nguồn.</strong> Địa danh và số liệu trong tài liệu gốc thuộc phạm vi, thời điểm trước sắp xếp; phần chưa kiểm chứng không được hiểu là thông tin hiện tại của toàn tỉnh Tuyên Quang. <a href="/sach-tham-khao.php?lop=<?= (int)$book['grade_id'] ?>&amp;seri=hg">Nguồn Hà Giang cũ</a> · <a href="/sach-tham-khao.php?lop=<?= (int)$book['grade_id'] ?>&amp;seri=tq">Nguồn Tuyên Quang cũ</a>.</div><?php endif; ?>
    <?php if ($page['needs_review']): ?>
      <div class="callout">🔍 Bài này <strong>đang chờ đối chiếu bản gốc</strong>. Giáo viên cần kiểm tra trước khi sử dụng để dạy học.</div>
    <?php endif; ?>
    <h1 class="lesson-title">Bài <?= $page['page_no'] ?>: <?= e(preg_replace('/^\s*\d+\s*[.:–-]\s*/u', '', $page['title'])) ?></h1>
    <?php if(!$editorPreview && !$wrongSource): ?><p><a class="btn" href="<?= e($offlineHref) ?>" download>Tải HTML dùng offline</a></p><?php endif; ?>
    <?php if($wrongSource){
        $pageHtml='<div class="callout"><strong>Bài đang được sửa do gộp nhầm nguồn lớp 6 vào lớp 9.</strong><p>Nội dung này chưa đủ điều kiện dùng để dạy học. Nguồn cần đối chiếu: TQ9 chủ đề 8 (chính sách gia đình có công), HG9 chủ đề 7 (đoàn kết) và HG9 chủ đề 8 (phòng, chống mua bán người).</p><p><a href="/sach-tham-khao.php?lop=9&amp;seri=tq">Mở nguồn TQ9</a> · <a href="/sach-tham-khao.php?lop=9&amp;seri=hg">Mở nguồn HG9</a></p></div>';
    }else{$pageHtml=render_blocks($page['content']??'');} // Do not display a known wrong-grade source as the target lesson.
 ?>
    <?php if (str_contains($pageHtml, 'place-pin')): ?>
      <p class="place-hint">📍 Bấm vào địa danh có <span class="place-demo">gạch chấm</span> để xem vị trí trên bản đồ.</p>
    <?php endif; ?>
    <div class="page-content"><?= $pageHtml ?></div>

    <?php if ($media): ?>
      <section class="media-list">
        <?php foreach ($media as $m): ?>
          <figure style="margin:18px 0">
            <?php if ($m['type']==='image'): ?><img src="<?= e($m['url']) ?>" alt="<?= e($m['caption'] ?? '') ?>" loading="lazy">
            <?php elseif ($m['type']==='video'): ?><video controls src="<?= e($m['url']) ?>" style="width:100%"></video>
            <?php else: ?><audio controls src="<?= e($m['url']) ?>" style="width:100%"></audio><?php endif; ?>
            <figcaption><?= e($m['caption'] ?? '') ?><?= $m['is_original']?'':' · <em>phần bổ sung, không có trong nguyên bản</em>' ?><?= $m['source'] ? ' — Nguồn: '.e($m['source']) : '' ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <?php if ($places): ?>
      <section class="callout" style="background:var(--blue-soft);border-left-color:var(--blue)">
        <strong>🗺️ Địa điểm liên quan:</strong>
        <ul style="margin:8px 0 0 20px">
        <?php foreach ($places as $pl): ?>
          <li>
            <?php if ($pl['lat'] !== null && $pl['lng'] !== null): ?>
              <button type="button" class="place-pin" data-name="<?= e($pl['name']) ?>" data-lat="<?= e($pl['lat']) ?>" data-lng="<?= e($pl['lng']) ?>" data-addr="<?= e($pl['address'] ?? '') ?>"><?= e($pl['name']) ?></button>
            <?php else: ?>
              <?= e($pl['name']) ?>
            <?php endif; ?>
            <?= $pl['verified'] ? '✅' : '⚠ chưa kiểm chứng' ?>
            <?= $pl['address'] ? ' · '.e($pl['address']) : '' ?>
          </li>
        <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php if ($quiz): ?>
      <section class="panel" style="margin-top:22px">
        <h2>❓ Luyện tập</h2>
        <?php foreach ($quiz as $i => $q): ?>
          <div style="border:1px solid var(--line);border-radius:10px;padding:14px;margin-bottom:10px">
            <p><strong>Câu <?= $i+1 ?>.</strong> <?= e($q['question']) ?></p>
            <details style="margin-top:8px">
              <summary style="cursor:pointer;color:var(--blue);font-weight:600">Xem đáp án</summary>
              <p style="margin-top:8px"><strong>Đáp án:</strong> <?= e($q['answer']) ?></p>
              <?php if ($q['explanation']): ?><p><strong>Giải thích:</strong> <?= e($q['explanation']) ?></p><?php endif; ?>
              <?php if ($q['source']): ?><p style="color:var(--muted);font-size:13px">📄 Nguồn: <?= e($q['source']) ?></p><?php endif; ?>
            </details>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <nav class="pager">
      <?= $prev ? '<a href="?book='.$bookId.'&p='.$prev.'">← Bài trước</a>' : '<span></span>' ?>
      <a href="?book=<?= $bookId ?>" style="color:var(--blue);font-weight:600;text-decoration:none">☰ Nội dung sách</a>
      <?= $next ? '<a href="?book='.$bookId.'&p='.$next.'">Bài sau →</a>' : '<span></span>' ?>
    </nav>
  </main>
</div>
<?php endif; ?>

<footer class="site-footer" style="padding:16px"><div class="bottom">© <?= date('Y') ?> Giaoducdiaphuong.com — Nguồn học liệu được ghi rõ trên từng trang</div></footer>
<div id="siteModal" hidden>
  <div class="site-modal-card" role="dialog" aria-modal="true">
    <button type="button" class="mm-close" aria-label="Đóng">✕</button>
    <div id="siteModalBody"></div>
  </div>
</div>
<script src="/assets/js/site.js" defer></script>
<script>
// Chấm trắc nghiệm ngay trên trang
document.querySelectorAll('.quiz-block').forEach(function(block){
  block.querySelector('.quiz-check').addEventListener('click', function(){
    let right = 0, total = 0;
    block.querySelectorAll('.quiz-q').forEach(function(q){
      total++;
      const correct = parseInt(q.querySelector('.quiz-correct').value, 10);
      const picked = q.querySelector('input[type=radio]:checked');
      q.querySelectorAll('.quiz-opt').forEach(function(o){
        const oi = parseInt(o.dataset.oi, 10);
        o.style.borderColor = 'var(--line)'; o.style.background = '';
        if (oi === correct) { o.style.borderColor = '#1a9e4b'; o.style.background = '#e9f9ef'; }
        if (picked && parseInt(picked.value,10) === oi && oi !== correct) { o.style.borderColor = '#d33'; o.style.background = '#fdecec'; }
      });
      if (picked && parseInt(picked.value,10) === correct) right++;
      const ex = q.querySelector('.quiz-explain'); if (ex) ex.style.display = 'block';
    });
    block.querySelector('.quiz-score').textContent = 'Kết quả: ' + right + '/' + total + ' câu đúng';
  });
});
</script>
</body></html>



