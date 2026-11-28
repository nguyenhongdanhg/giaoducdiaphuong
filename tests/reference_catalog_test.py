from pathlib import Path
import tempfile,os,shutil,subprocess,json
base=Path(__file__).resolve().parents[1];stage=Path(tempfile.mkdtemp(prefix='reference-qa-'));(stage/'public').mkdir();(stage/'config').mkdir();(stage/'inc').symlink_to(base/'inc',target_is_directory=True)
for name in ['thu-vien.php','tham-khao-html.php']:shutil.copy(base/'public'/name,stage/'public'/name)
(stage/'config/config.php').write_text('''<?php function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');} class Statement {function __construct(public $kind){}function execute($params){}function fetchAll(){if($this->kind==='pages')return [['page_no'=>1,'title'=>'Mục lục kiểm thử','needs_review'=>1]];if(getenv('GDDP_TEST_EMPTY_SOURCES'))return [];return [['id'=>101,'title'=>'Tài liệu GDĐP Hà Giang lớp 2','grade_id'=>2,'cover_image'=>'','source_ref'=>'HG2','source_type'=>'nguon'],['id'=>102,'title'=>'Tài liệu GDĐP Tuyên Quang lớp 2','grade_id'=>2,'cover_image'=>'','source_ref'=>'TQ2','source_type'=>'nguon']];}} class DB {function query($sql){if(!str_contains($sql,"source_type='hop_nhat'"))throw new RuntimeException('wrong scope');return $this;}function fetchAll(){return [['id'=>31,'title'=>'Tài liệu cũ lớp 3','grade_id'=>3,'source_type'=>'hop_nhat']];}function prepare($sql){if(str_contains($sql,"source_type='nguon'"))return new Statement('sources');if(str_contains($sql,'FROM pages WHERE book_id=?'))return new Statement('pages');throw new RuntimeException('unexpected query');}}function db(){return new DB;}''')
php=os.environ.get('PHP_BIN') or shutil.which('php');assert php;ext=os.environ.get('PHP_MBSTRING');cli=[php]+(['-n','-d','extension='+ext] if ext else [])
def render(file,params):
 code='$_GET=json_decode('+json.dumps(json.dumps(params))+',true);include '+json.dumps(str(stage/'public'/file))+';';r=subprocess.run(cli+['-r',code],capture_output=True,text=True,env=dict(os.environ));assert r.returncode==0 and not r.stderr,r.stderr;return r.stdout
s=render('thu-vien.php',{'lop':3});assert '/doc.php?book=31&amp;p=1' in s;assert 'Mục lục kiểm thử' in s;assert 'Đang đối chiếu' in s
s=render('tham-khao-html.php',{'lop':2});assert '/assets/tham-khao/hg2/p-01.jpg' in s;assert '/assets/tham-khao/tq2/p-01.jpg' in s;assert '/doc.php?book=101' in s and '/doc.php?book=102' in s;assert 'Tài liệu GDĐP Hà Giang lớp 2' in s
print('PASS: legacy table of contents links retain review flags; HTML source catalog renders original covers/titles and stable book IDs')

os.environ['GDDP_TEST_EMPTY_SOURCES']='1'
s=render('tham-khao-html.php',{});assert s.count('class="source-html-card"')==24;assert 'Bản chữ HTML chưa được công bố.' in s;assert 'Đọc sách HTML' not in s
assert '/assets/tham-khao/tq8/p-002.jpg' in s and '/assets/tham-khao/tq11/p-02.jpg' in s
print('PASS: empty HTML database still shows 24 source scans, accurate publication state, corrected TQ8/TQ11 covers')
