<?php
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\Style\Color;
use PhpOffice\PhpPresentation\Shape\Hyperlink;

function teacher_draft_export_autoload(): void {
    $autoload=__DIR__.'/vendor/autoload.php';
    if (!is_file($autoload)) throw new RuntimeException('Chức năng xuất bài cần cài thư viện Composer trên máy chủ. Hãy báo quản trị viên.',503);
    require_once $autoload;
}

function teacher_draft_export_url(string $url): string {
    return str_starts_with($url,'/')?'https://giaoducdiaphuong.com'.$url:$url;
}

/** One projection of the saved revision feeds all three formats. */
function teacher_draft_export_blocks(array $row,bool $answers): array {
    $doc=$row['content']; $sources=$row['sources']; $used=[];
    $blocks=[
        ['type'=>'title','text'=>$doc['title']],
        ['type'=>'text','text'=>'Lớp '.$doc['grade'].' · Phiên bản '.$row['revision'].' · Bản '.($answers?'giáo viên':'học sinh')],
        ['type'=>'heading','text'=>'Mục tiêu'], ['type'=>'text','text'=>$doc['objectives']],
        ['type'=>'heading','text'=>'Mở đầu'], ['type'=>'text','text'=>$doc['opening']],
        ['type'=>'heading','text'=>'Khám phá'],
    ];
    $cite=static function(string $id) use ($sources,&$used): string {
        if ($id!=='') $used[$id]=true;
        return teacher_draft_source_label($sources,$id);
    };
    foreach ($doc['sections'] as $section) {
        $blocks[]=['type'=>'subheading','text'=>$section['title']];
        $source=$cite($section['source']).($section['period']!==''?' · Kì số liệu: '.$section['period']:'');
        $blocks[]=['type'=>'text','text'=>$section['text'],'source'=>$source];
        if ($section['table']) $blocks[]=['type'=>'table','rows'=>$section['table'],'source'=>$cite($section['table_source'])];
        if ($section['image']!=='') {
            $image=$sources[$section['image']]['image'];
            $source=$cite($section['image']);
            $path=teacher_draft_image_path($image);
            $blocks[]=$path
                ? ['type'=>'image','path'=>$path,'text'=>$image['caption'],'source'=>$source.' · '.$image['credit'].' · '.$image['rights']]
                : ['type'=>'text','text'=>'Ảnh cần đối chiếu từ nguồn.','source'=>$source];
        }
    }
    $blocks[]=['type'=>'heading','text'=>'Luyện tập'];
    if (!$doc['practice']) $blocks[]=['type'=>'text','text'=>'Cần bổ sung tư liệu để tạo câu luyện tập có đáp án.'];
    foreach ($doc['practice'] as $i=>$item) {
        $options=[];
        foreach ($item['options'] as $j=>$option) $options[]=chr(65+$j).'. '.$option;
        $block=['type'=>'question','text'=>($i+1).'. '.$item['question'],'options'=>$options,'source'=>$cite($item['source'])];
        if ($answers) $block['answer']='Đáp án '.chr(65+$item['answer']).'. '.$item['explanation'];
        $blocks[]=$block;
    }
    array_push($blocks,
        ['type'=>'heading','text'=>'Vận dụng'],['type'=>'text','text'=>$doc['application']],
        ['type'=>'heading','text'=>'Bài nộp'],['type'=>'text','text'=>$doc['assignment']],
        ['type'=>'subheading','text'=>'Tiêu chí đánh giá'],['type'=>'text','text'=>$doc['rubric']],
        ['type'=>'heading','text'=>'Đối chiếu nguồn']);
    foreach (array_intersect_key($sources,$used) as $id=>$source) {
        $blocks[]=['type'=>'link','text'=>$cite($id),'url'=>teacher_draft_export_url($source['url'])];
    }
    if (!$used) $blocks[]=['type'=>'text','text'=>'Cần bổ sung tư liệu.'];
    return $blocks;
}

function teacher_draft_fit_image(string $file,int $width,int $height): array {
    [$w,$h]=getimagesize($file);
    $scale=min($width/$w,$height/$h);
    return [(int)round($w*$scale),(int)round($h*$scale)];
}

function teacher_draft_docx(array $blocks,string $file): void {
    \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);
    $word=new PhpWord();
    $word->setDefaultFontName('Arial');
    $word->setDefaultFontSize(11);
    foreach ([1=>23,2=>16,3=>13] as $depth=>$size) {
        $word->addTitleStyle($depth,['size'=>$size,'bold'=>true,'color'=>'15534E'],['keepNext'=>true,'spaceBefore'=>180,'spaceAfter'=>80]);
    }
    $page=$word->addSection(['paperSize'=>'A4']);
    $page->addFooter()->addPreserveText('Trang {PAGE} / {NUMPAGES}',['size'=>9],['alignment'=>'center']);
    $caption=['size'=>9,'color'=>'385C66'];
    foreach ($blocks as $block) {
        $type=$block['type'];
        if (in_array($type,['title','heading','subheading'],true)) {
            $page->addTitle($block['text'],['title'=>1,'heading'=>2,'subheading'=>3][$type]);
        } elseif ($type==='table') {
            $table=$page->addTable(['width'=>5000,'unit'=>'pct','borderSize'=>6,'borderColor'=>'C5D9D7','cellMargin'=>90]);
            foreach ($block['rows'] as $i=>$cells) {
                $table->addRow(null,['tblHeader'=>$i===0,'cantSplit'=>true]);
                foreach ($cells as $text) $table->addCell((int)(9500/count($cells)), $i===0?['bgColor'=>'E5F3EF']:[])->addText($text,['bold'=>$i===0]);
            }
        } elseif ($type==='image') {
            [$w,$h]=teacher_draft_fit_image($block['path'],470,300);
            $page->addImage($block['path'],['width'=>$w,'height'=>$h]);
            $page->addText($block['text'],$caption);
        } elseif ($type==='link') {
            $page->addLink($block['url'],$block['text'],['color'=>'075D80','underline'=>'single']);
        } else {
            $paragraphs=$type==='question'?array_merge([$block['text']],$block['options']):preg_split('/\R/u',$block['text']);
            foreach ($paragraphs as $line) $page->addText($line);
            if (isset($block['answer'])) $page->addText($block['answer'],['bold'=>true,'color'=>'15534E']);
        }
        if (isset($block['source'])) $page->addText($block['source'],$caption);
    }
    \PhpOffice\PhpWord\IOFactory::createWriter($word,'Word2007')->save($file);
}

function teacher_draft_pdf(array $blocks,string $file): void {
    $x=static fn(string $s)=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $html=<<<'HTML'
<!doctype html><html lang="vi"><meta charset="UTF-8"><style>
@page{size:A4;margin:18mm 17mm 20mm}
body{font-family:"DejaVu Sans",sans-serif;font-size:10.7pt;color:#183843;line-height:1.44}
h1,h2,h3{color:#15534e;page-break-after:avoid}
h1{font-size:22pt}h2{font-size:15pt}h3{font-size:12pt}
p{margin:0 0 8pt;overflow-wrap:break-word}small{font-size:8pt;color:#385c66}
figure{margin:9pt 0;page-break-inside:avoid}
table{width:100%;border-collapse:collapse;table-layout:fixed;margin:9pt 0}
thead{display:table-header-group}tr{page-break-inside:avoid}
td,th{padding:5pt;border:1px solid #b3cdce;text-align:left;vertical-align:top;overflow-wrap:break-word}
th{background:#e5f3ef}a{color:#075d80}.source{margin-top:-3pt}
</style><body>
HTML;
    foreach ($blocks as $block) {
        $type=$block['type'];
        if (in_array($type,['title','heading','subheading'],true)) {
            $tag=['title'=>'h1','heading'=>'h2','subheading'=>'h3'][$type];
            $html.='<'.$tag.'>'.$x($block['text']).'</'.$tag.'>';
        } elseif ($type==='table') {
            $html.='<table><thead>';
            foreach ($block['rows'] as $i=>$cells) {
                $tag=$i===0?'th':'td';
                $html.='<tr>';
                foreach ($cells as $text) $html.='<'.$tag.'>'.$x($text).'</'.$tag.'>';
                $html.='</tr>'.($i===0?'</thead><tbody>':'');
            }
            $html.='</tbody></table>';
        } elseif ($type==='image') {
            [$w,$h]=teacher_draft_fit_image($block['path'],570,300);
            $mime=str_ends_with(strtolower($block['path']),'.png')?'image/png':'image/jpeg';
            $html.='<figure><img width="'.$w.'" height="'.$h.'" src="data:'.$mime.';base64,'.base64_encode(file_get_contents($block['path'])).'"><figcaption>'.$x($block['text']).'</figcaption></figure>';
        } elseif ($type==='link') {
            $html.='<p><a href="'.$x($block['url']).'">'.$x($block['text']).'</a></p>';
        } else {
            $html.='<p>'.nl2br($x($block['text'])).'</p>';
            if ($type==='question') foreach ($block['options'] as $option) $html.='<p>'.$x($option).'</p>';
            if (isset($block['answer'])) $html.='<p><strong>'.$x($block['answer']).'</strong></p>';
        }
        if (isset($block['source'])) $html.='<p class="source"><small>'.$x($block['source']).'</small></p>';
    }
    $pdf=new Dompdf(new Options(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'isJavascriptEnabled'=>false]));
    $pdf->setPaper('a4');
    $pdf->loadHtml($html.'</body></html>','UTF-8');
    $pdf->render();
    $canvas=$pdf->getCanvas();
    $canvas->page_text(475,810,'Trang {PAGE_NUM} / {PAGE_COUNT}',$pdf->getFontMetrics()->getFont('DejaVu Sans'),9);
    if (file_put_contents($file,$pdf->output())===false) throw new RuntimeException('Không ghi được tệp PDF.',503);
}

function teacher_draft_slide_text($slide,string $text,int $size,int $x,int $y,int $width,int $height,?string $link=null): void {
    $shape=$slide->createRichTextShape()->setOffsetX($x)->setOffsetY($y)->setWidth($width)->setHeight($height);
    foreach (explode("\n",$text) as $i=>$line) {
        if ($i>0) $shape->createParagraph();
        $run=$shape->createTextRun($line);
        $run->getFont()->setName('Arial')->setSize($size)->setColor(new Color($link?'FF075D80':'FF163C46'))->setBold($size>=26);
        if ($link) $run->setHyperlink(new Hyperlink($link));
    }
}

function teacher_draft_slide_chunks(string $text,int $limit=350): array {
    $chunks=[];
    $part='';
    foreach (preg_split('/\s+/u',trim($text),-1,PREG_SPLIT_NO_EMPTY) as $word) {
        $wordParts=mb_str_split($word,65);
        foreach ($wordParts as $wordPart) {
            if ($part!=='' && mb_strlen($part.' '.$wordPart)>$limit) { $chunks[]=$part; $part=''; }
            $part.=($part===''?'':' ').$wordPart;
        }
    }
    if ($part!=='') $chunks[]=$part;
    return $chunks;
}

function teacher_draft_pptx(array $blocks,string $file): void {
    $deck=new PhpPresentation();
    $deck->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9);
    $size=$deck->getLayout();
    $w=(int)$size->getCX(DocumentLayout::UNIT_PIXEL);
    $h=(int)$size->getCY(DocumentLayout::UNIT_PIXEL);
    $first=true;
    $heading='Bài học';
    $subheading='';
    $newSlide=static function(string $title) use ($deck,$w,&$first) {
        $slide=$first?$deck->getActiveSlide():$deck->createSlide();
        $first=false;
        teacher_draft_slide_text($slide,$title,27,40,22,$w-80,110);
        return $slide;
    };
    foreach ($blocks as $block) {
        $type=$block['type'];
        if ($type==='heading') { $heading=$block['text']; $subheading=''; continue; }
        if ($type==='subheading') { $subheading=$block['text']; continue; }
        $title=$subheading!==''?$subheading:$heading;
        $foot=isset($block['source'])?mb_strimwidth($block['source'],0,145,'…'):'';
        $slides=[];
        if ($type==='title') {
            $slide=$newSlide('Giáo dục địa phương');
            teacher_draft_slide_text($slide,$block['text'],34,40,155,$w-80,160);
            continue;
        }
        if ($type==='link') {
            $slide=$newSlide($title);
            teacher_draft_slide_text($slide,$block['text'],19,45,130,$w-90,$h-170,$block['url']);
            continue;
        }
        if ($type==='image') {
            $slide=$newSlide($title);
            [$iw,$ih]=teacher_draft_fit_image($block['path'],$w-100,$h-205);
            $slide->createDrawingShape()->setName('Ảnh tư liệu')->setPath($block['path'])->setResizeProportional(false)
                ->setWidth($iw)->setHeight($ih)->setOffsetX((int)(($w-$iw)/2))->setOffsetY(130);
            teacher_draft_slide_text($slide,mb_strimwidth($block['text'],0,150,'…'),13,45,$h-74,$w-90,38);
            $slides[]=$slide;
        } elseif ($type==='table') {
            $header=$block['rows'][0];
            foreach (array_chunk(array_slice($block['rows'],1)?:[array_fill(0,count($header),'')],3) as $chunk) {
                $slide=$newSlide($title);
                $table=$slide->createTableShape(count($header))->setOffsetX(43)->setOffsetY(134)->setWidth($w-86);
                foreach (array_merge([$header],$chunk) as $n=>$cells) {
                    $r=$table->createRow()->setHeight(72);
                    foreach ($cells as $i=>$text) {
                        $cell=$r->getCell($i);
                        $cell->setWidth((int)(($w-86)/count($header)));
                        $cell->createTextRun($text)->getFont()->setName('Arial')->setSize(12)->setBold($n===0);
                    }
                }
                $slides[]=$slide;
            }
        } elseif ($type==='question') {
            foreach (array_chunk($block['options'],2) as $options) {
                $slide=$newSlide('Luyện tập');
                teacher_draft_slide_text($slide,$block['text'],16,45,100,$w-90,85);
                teacher_draft_slide_text($slide,implode("\n\n",$options),19,45,195,$w-90,$h-240);
                $slides[]=$slide;
            }
        } else {
            foreach (teacher_draft_slide_chunks($block['text'],270) as $i=>$part) {
                $slide=$newSlide($title.($i>0?' (tiếp)':''));
                teacher_draft_slide_text($slide,$part,21,45,130,$w-90,$h-190);
                $slides[]=$slide;
            }
        }
        foreach ($slides as $slide) {
            if ($foot!=='') teacher_draft_slide_text($slide,$foot,10,45,$h-34,$w-90,30);
        }
        if ($slides) {
            $notes=implode("\n",array_filter([
                $type==='table'?'':($block['text']??''),$block['source']??'',$block['answer']??'',
            ]));
            if ($notes!=='') $slides[0]->getNote()->createRichTextShape()->createTextRun($notes);
        }
    }
    \PhpOffice\PhpPresentation\IOFactory::createWriter($deck,'PowerPoint2007')->save($file);
}

function teacher_draft_make_export(array $row,string $format,bool $answers,string $file): void {
    teacher_draft_export_autoload();
    $blocks=teacher_draft_export_blocks($row,$answers);
    match($format) {
        'docx'=>teacher_draft_docx($blocks,$file), 'pdf'=>teacher_draft_pdf($blocks,$file),
        'pptx'=>teacher_draft_pptx($blocks,$file), default=>throw new InvalidArgumentException('Định dạng không hợp lệ.'),
    };
    clearstatcache(true,$file);
    if (!filesize($file)) throw new RuntimeException('Không tạo được tệp tải xuống.',503);
}

function teacher_draft_send_export(array $row,string $format,bool $answers): void {
    $types=['docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx'=>'application/vnd.openxmlformats-officedocument.presentationml.presentation','pdf'=>'application/pdf'];
    if (!isset($types[$format])) throw new InvalidArgumentException('Định dạng không hợp lệ.');
    $file=tempnam(sys_get_temp_dir(),'gddp-lesson-');
    if ($file===false) throw new RuntimeException('Máy chủ chưa có thư mục tạm để xuất bài.',503);
    try {
        teacher_draft_make_export($row,$format,$answers,$file);
        $name='bai-hoc-lop-'.(int)$row['grade'].'-v'.(int)$row['revision'].($answers?'-giao-vien':'-hoc-sinh').'.'.$format;
        header('Content-Type: '.$types[$format]);
        header('Content-Disposition: attachment; filename="'.$name.'"');
        header('Content-Length: '.filesize($file));
        readfile($file);
    } finally {
        unlink($file);
    }
}
