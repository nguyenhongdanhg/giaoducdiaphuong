<?php
/** Presentation keeps the original words; doubtful OCR is reported, not guessed. */
function lesson_display_text(string $text): string {
    return str_replace(["\r\n","\r","\u{00A0}","\u{00AD}","\u{200B}"],["\n","\n",'','',''],$text);
}
function lesson_paragraph_html(string $text): string {
    $clean=lesson_display_text($text);
    if(preg_match('/^(?:[•●▪➢◆◦])\h/u',trim($clean))) $clean=preg_replace('/\h+(?=[•●▪➢◆◦]\h)/u',"\n\n",$clean);
    $parts=preg_split('/\n\h*\n/u',$clean);$out='';
    foreach($parts as $part){
        $part=trim($part);if($part==='')continue;
        if(preg_match('/^(?:[•●▪➢◆◦–—-]|¾{1,2})\h+(.+)$/us',$part,$m)) {
            $out.='<ul class="lesson-list"><li>'.nl2br(e($m[1]),false).'</li></ul>';continue;
        }
        if(mb_strlen($part)<320 && preg_match('/^Hình\h+(?:[0-9]+(?:\.[0-9]+)*|[IVX]+)(?:[.:])?\h+/u',$part)) {
            $out.='<div class="fig-ref">'.nl2br(e($part),false).'</div>';continue;
        }
        $letters=preg_replace('/[^\p{L}]/u','',$part);
        $upper=$letters!=='' && mb_strlen($letters)>3 && $letters===mb_strtoupper($letters,'UTF-8');
        $numbered=preg_match('/^(?:[IVXLCDM]+|[0-9]{1,2}|[a-zđ])[.)]\h+\S/u',$part) && !preg_match('/[.!?]$/u',$part);
        if(!str_contains($part,"\n") && mb_strlen($part)<=110 && ($upper||$numbered)) {
            $out.='<h3 class="lesson-subheading">'.e($part).'</h3>';continue;
        }
        $out.='<p>'.nl2br(e($part),false).'</p>';
    }
    return preg_replace('~</ul>\s*<ul class="lesson-list">~','',$out);
}
function lesson_verified_rules(): array {
    static $rules=null;
    if($rules===null){$f=__DIR__.'/lesson_verified_rules.json';$rules=is_file($f)?json_decode(file_get_contents($f),true):[];}
    return is_array($rules)?$rules:[];
}
function lesson_editorial_hash(array $page): string {
    return hash('sha256',json_encode([$page['title'],$page['content'],(int)$page['needs_review']]));
}
function lesson_rule_key(string $text): string {
    return preg_replace('/\s+/u',' ',trim(strtr($text,['nệt chính'=>'nét chính','kệo dài'=>'kéo dài','ghể đẽo'=>'ghè đẽo'])));
}
function lesson_editorial_plan(array $page): array {
    $blocks=json_decode($page['content']??'',true);$issues=[];$changes=[];
    if(!is_array($blocks))return ['blocks'=>null,'issues'=>[['label'=>'Nội dung JSON không hợp lệ','index'=>0,'excerpt'=>'Cần mở bản gốc để kiểm tra.']],'changes'=>[]];
    $allText=implode("\n",array_column(array_filter($blocks,'is_array'),'text'));
    if((int)($page['grade_id']??0)===8 && str_contains($allText,'Hoa văn trên trang phục truyền thống ở tỉnh Tuyên Quang') && !str_contains($allText,'Hoa văn trên trang phục người Dao'))$issues[]=['label'=>'Thiếu phần II của chủ đề hoa văn so với TQ8: cần khôi phục từ trang in 14 trở đi','index'=>0,'excerpt'=>'Bản hiện tại kết thúc phần giới thiệu rồi chuyển sang phong tục Hà Giang. Không được coi chủ đề này đã đủ nội dung.'];
    $new=[];$rules=lesson_verified_rules();$skipThrough=-1;
    foreach($blocks as $index=>$block){
        if($index<=$skipThrough)continue;
        if(!is_array($block)){$new[]=$block;continue;}
        $replaced=false;
        foreach($rules as $rule){
            $before=is_array($rule['before'])?$rule['before']:[$rule['before']];$matched=(int)($page['grade_id']??0)===(int)$rule['grade'];
            foreach($before as $offset=>$expected){$candidate=$blocks[$index+$offset]??[];if(($candidate['type']??'')!=='paragraph'||lesson_rule_key((string)($candidate['text']??''))!==lesson_rule_key($expected)){$matched=false;break;}}
            if($matched){
                foreach($rule['after'] as $replacement)$new[]=$replacement;
                $original=array_slice($blocks,$index,count($before));
                if(json_encode($original,JSON_UNESCAPED_UNICODE)!==json_encode($rule['after'],JSON_UNESCAPED_UNICODE))$changes[]=['label'=>$rule['label'],'index'=>$index,'source'=>$rule['source'],'before'=>implode("\n\n",$before),'after'=>implode("\n\n",array_map(fn($b)=>$b['text']??($b['caption']??'').' '.($b['url']??''),$rule['after']))];
                $skipThrough=$index+count($before)-1;$replaced=true;break;
            }
        }
        if($replaced)continue;
        $type=$block['type']??'';$text=(string)($block['text']??'');
        if($text!==''){
            if($type==='callout' && preg_match_all('/(?:TQ|HG)(1[0-2]|[1-9])\b/u',$text,$refs)){
                foreach(array_unique($refs[1]) as $refGrade)if((int)$refGrade!==(int)($page['grade_id']??0))$issues[]=['label'=>'Mã lớp tài liệu nguồn không khớp lớp sách: kiểm tra việc gộp bài','index'=>$index,'excerpt'=>$text];
            }
            $letters=preg_replace('/[^\p{L}]/u','',$text);$upper=preg_replace('/[^\p{Lu}]/u','',$text);
            if(mb_strlen($text)<180 && mb_strlen($letters)>5 && mb_strlen($upper)/mb_strlen($letters)>.75 && $letters!==mb_strtoupper($letters))$issues[]=['label'=>'Tiêu đề có chữ hoa / thường lẫn lộn hoặc số chen vào chữ','index'=>$index,'excerpt'=>$text];
            if(preg_match('/(?<!^)Hình\h+[0-9]+(?:\.[0-9]+)*/u',$text))$issues[]=['label'=>'Chú thích hình có thể lẫn vào câu văn','index'=>$index,'excerpt'=>mb_substr($text,0,240)];
            if(mb_strlen($text)>1800)$issues[]=['label'=>'Đoạn dài: kiểm tra ranh giới ý / đề mục từ sách gốc','index'=>$index,'excerpt'=>mb_substr($text,0,180)];
            if(preg_match('/(?:^[@«»_]|^[^\p{L}\p{N}]{1,8}$|^\d+[!)]$|\?{2,})/u',$text))$issues[]=['label'=>'Ký tự rời hoặc dấu hiệu OCR hỏng: cần đối chiếu trang gốc','index'=>$index,'excerpt'=>mb_substr($text,0,220)];
            if(preg_match('/\x{FFFD}|\b(?:khển|Khển|nệt|phệp|khoệt|kệo dài|ghể)\b/u',$text))$issues[]=['label'=>'Từ nghi lỗi OCR: cần đối chiếu nguồn','index'=>$index,'excerpt'=>mb_substr($text,0,220)];
            if(preg_match('/[\x{0300}-\x{036f}]/u',$text))$issues[]=['label'=>'Dấu tiếng Việt dạng rời: kiểm tra mã Unicode','index'=>$index,'excerpt'=>mb_substr($text,0,180)];
        }
        if($type==='image' && preg_match('~^/assets/img/gddp/lop\d+/img-(tq|hg)(\d+)-(\d+)-\d+\.(jpg|png|webp)$~i',(string)($block['url']??$block['text']??''),$m)){
            $caption=(string)($block['caption']??'');
            if(preg_match('/^Ảnh minh ho[ạa] từ sách gốc \((?:TQ|HG)\d+, trang (?:tq|hg)\d+\)$/iu',$caption)){
                $source=strtoupper($m[1]).$m[2];$newCaption='Ảnh trích từ tài liệu '.$source.' · vị trí bản scan: trang '.(int)$m[3];
                $block['caption']=$newCaption;$changes[]=['label'=>'Sửa chú thích số trang bị hỏng (theo đường dẫn ảnh trích)','index'=>$index,'source'=>'/sach-tham-khao.php?lop='.(int)$m[2].'&seri='.strtolower($m[1]),'before'=>$caption,'after'=>$newCaption];
            }
        }
        $new[]=$block;
    }
    return ['blocks'=>$new,'issues'=>$issues,'changes'=>$changes];
}


function lesson_known_source_mismatch(array $book,array $page): bool {
    $content=(string)($page['content']??'');
    return (int)($book['grade_id']??0)===9 && str_contains((string)($page['title']??''),'Đoàn kết') && str_contains($content,'TQ6') && str_contains($content,'HG6') && (str_contains($content,'nguyên thuỷ')||str_contains($content,'NGUYÊN TH'));
}
