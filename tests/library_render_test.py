from pathlib import Path
import tempfile,subprocess,os,json,shutil
base=Path(__file__).resolve().parents[1];stage=Path(tempfile.mkdtemp(prefix='library-qa-'));(stage/'public').mkdir();(stage/'config').mkdir();(stage/'inc').symlink_to(base/'inc',target_is_directory=True);shutil.copy(base/'public/thu-vien.php',stage/'public/thu-vien.php')
(stage/'config/config.php').write_text('''<?php
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
class FixtureDB {
 function query($sql){
  if(!str_contains($sql,"source_type='hop_nhat'"))throw new RuntimeException('Missing compilation query scope');
  return $this;
 }
 function fetchAll(){
  return [
   ['id'=>17,'title'=>'Tên hợp nhất cũ','source_type'=>'hop_nhat','grade_id'=>1,'updated_at'=>'2026-11-01'],
   ['id'=>18,'title'=>'Học liệu lớp 10','source_type'=>'hop_nhat','grade_id'=>10,'updated_at'=>'2026-11-01'],
  ];
 }
 function prepare($sql){
  return new class {
   private $ids;
   function execute($ids){$this->ids=$ids;}
   function fetchAll(){
    return in_array(18,$this->ids) ? [['book_id'=>18,'page_no'=>7,'title'=>'Nghề trồng cam sành']] : [];
   }
  };
 }
}
function db(){return new FixtureDB;}
''')
env=dict(os.environ);php=os.environ.get('PHP_BIN') or shutil.which('php');ext=os.environ.get('PHP_MBSTRING');assert php,'Set PHP_BIN to a PHP CLI with mbstring';cli=[php]+(['-n','-d','extension='+ext] if ext else [])
for params,count in [({},12),({'lop':1},1),({'lop':2},1),({'lop':3},1),({'q':'không tìm thấy'},0),({'q':'lop 12'},1),({'q':'bien doi khi hau'},0),({'q':'lễ hội lớp 2'},0),({'q':'cam sanh lop 10'},0)]:
 code='$_GET=json_decode('+json.dumps(json.dumps(params,ensure_ascii=False))+',true);include '+json.dumps(str(stage/'public/thu-vien.php'))+';'
 r=subprocess.run(cli+['-r',code],capture_output=True,text=True,env=env);assert r.returncode==0 and not r.stderr,r.stderr;assert len(__import__('lxml.html',fromlist=['html']).fromstring(r.stdout).xpath('//*[contains(concat(" ",normalize-space(@class)," ")," library-book ")]'))==count,(params,r.stdout[:200]);assert 'Tên hợp nhất cũ' not in r.stdout
 if params.get('lop')==1:
  assert '/doc.php?book=17' in r.stdout;assert 'library-inline-toc' in r.stdout;assert '/bai-hoc.php?lesson=l1-le-hoi' in r.stdout
 if params.get('lop')==2:
  assert '/bai-hoc.php?lesson=l2-le-hoi' in r.stdout;assert 'Nội dung tổng hợp (Tham khảo)' in r.stdout;assert '/assets/tham-khao/hg2/p-01.jpg' in r.stdout
 if params.get('lop')==3:assert 'Chưa có nội dung sẵn sàng để đọc' in r.stdout
 if params.get('q')=='lop 12':assert 'LỚP 12' in r.stdout and 'LỚP 1</span>' not in r.stdout
 if params.get('q')=='bien doi khi hau':assert '/bai-hoc.php?lesson=l12-bdkh' in r.stdout
 if params.get('q')=='lễ hội lớp 2':assert '/bai-hoc.php?lesson=l2-le-hoi' in r.stdout and '/bai-hoc.php?lesson=l1-le-hoi' not in r.stdout
 if params.get('q')=='cam sanh lop 10':assert '/doc.php?book=18&amp;p=7' in r.stdout
print('PASS: library rendered with 12 covers, grade/search filters, stable book link, published-data scope, honest unavailable states')
