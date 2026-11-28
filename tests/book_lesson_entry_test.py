from pathlib import Path
import tempfile,os,shutil,subprocess,json
base=Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix='book-entry-') as temp:
 stage=Path(temp);(stage/'public').mkdir();(stage/'config').mkdir();(stage/'inc').symlink_to(base/'inc',target_is_directory=True);(stage/'public/hoclieu').symlink_to(base/'public/hoclieu',target_is_directory=True)
 for name in ['doc.php','bai-hoc.php']:shutil.copy(base/'public'/name,stage/'public'/name)
 (stage/'config/config.php').write_text('''<?php function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');} $_SESSION=[];class Statement {function __construct(public $sql){}function execute($p){}function fetch(){return ['id'=>17,'title'=>'Lớp 1','grade_id'=>1,'source_type'=>'hop_nhat','status'=>'da_xuat_ban'];}function fetchAll(){return [['id'=>1,'page_no'=>1,'title'=>'Quê hương em','content'=>'[]','needs_review'=>1]];}}class DB{function prepare($s){return new Statement($s);}}function db(){return new DB;}''')
 php=os.environ.get('PHP_BIN') or shutil.which('php');assert php
 cli=[php,'-n'];ext=os.environ.get('PHP_MBSTRING')
 if ext:cli+=['-d','extension='+ext]
 for params in [{'book':17},{'book':17,'p':1}]:
  code='$_GET=json_decode('+json.dumps(json.dumps(params))+',true);include '+json.dumps(str(stage/'public/doc.php'))+';'
  r=subprocess.run(cli+['-r',code],capture_output=True,text=True);assert r.returncode==0 and not r.stderr,r.stderr
  assert 'data-layout="l12-bdkh"' in r.stdout and 'id="lessonTitle"' in r.stdout
  assert 'aria-label="Chọn bài trong lớp"' in r.stdout and 'l1-le-hoi' in r.stdout
  assert 'class="topic-block' not in r.stdout
 print('PASS: book overview and legacy topic pages open an actual lesson with adjacent class navigation')
