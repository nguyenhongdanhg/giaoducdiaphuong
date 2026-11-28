from pathlib import Path
import json,base64,html
base=Path(__file__).resolve().parents[2];out=base/'assets/img/compilation-covers';out.mkdir(parents=True,exist_ok=True)
plans=[
('l1-canh-dep','hg1-6-3.jpg','l1-le-hoi','tq1-32-2.jpg','l1-cac-dan-toc','tq1-18-0.jpg','#075d60','#12a68c'),
('l1-canh-dep','tq1-10-2.jpg','l1-le-hoi','hg1-20-2.jpg','l1-cac-dan-toc','hg1-12-0.jpg','#244f7b','#498dba'),
('l2-pho-co','hg2-14-4.jpg','l1-canh-dep','tq1-12-1.jpg','l1-cac-dan-toc','tq1-18-0.jpg','#753953','#bb6574'),
('l1-canh-dep','tq1-12-2.jpg','l1-canh-dep','hg1-6-6.jpg','l1-cac-dan-toc','hg1-13-0.jpg','#565b22','#99aa49'),
('l1-canh-dep','hg1-6-2.jpg','l1-le-hoi','tq1-32-2.jpg','l1-cac-dan-toc','tq1-16-4.jpg','#8c4b1d','#d69542'),
('l1-canh-dep','tq1-11-1.jpg','l2-pho-co','hg2-14-4.jpg','l1-le-hoi','hg1-20-3.jpg','#274e70','#4c90aa'),
('l1-di-tich','hg1-9-4.jpg','l1-canh-dep','tq1-12-0.jpg','l1-cac-dan-toc','tq1-20-1.jpg','#44396d','#9278ae'),
('l1-canh-dep','tq1-12-1.jpg','l1-le-hoi','hg1-20-5.jpg','l1-cac-dan-toc','hg1-12-0.jpg','#1f6054','#67aa8e'),
('l1-canh-dep','hg1-6-6.jpg','l1-canh-dep','tq1-10-3.jpg','l1-cac-dan-toc','tq1-18-0.jpg','#7b3943','#bc6870'),
('l1-canh-dep','tq1-11-2.jpg','l1-le-hoi','hg1-20-2.jpg','l1-cac-dan-toc','hg1-13-4.jpg','#14566b','#4199a1'),
('l2-pho-co','hg2-13-2.jpg','l1-le-hoi','tq1-32-2.jpg','l1-cac-dan-toc','tq1-20-0.jpg','#725023','#b48b48'),
('l1-canh-dep','tq1-12-0.jpg','l1-le-hoi','hg1-20-6.jpg','l2-pho-co','hg2-14-4.jpg','#283a66','#657eb5')]
manifest=[]
def find_image(lesson,filename):
 data=json.loads((base/'public/hoclieu'/lesson/'lesson.json').read_text());found=[]
 def walk(x):
  if isinstance(x,dict):
   if x.get('path','').endswith('/'+filename) and 'caption' in x:found.append(x)
   for v in x.values():walk(v)
  elif isinstance(x,list):
   for v in x:walk(v)
 walk(data);assert found,(lesson,filename);return found[0]
for grade,p in enumerate(plans,1):
 a,b,c,d,e,f,dark,light=p;images=[];refs=[]
 for lesson,name in [(a,b),(c,d),(e,f)]:
  meta=find_image(lesson,name);path=base/'public/hoclieu'/lesson/'assets'/name
  images.append('data:image/jpeg;base64,'+base64.b64encode(path.read_bytes()).decode());refs.append({'path':'/hoclieu/'+lesson+'/assets/'+name,'caption':meta['caption'],'source':meta.get('source'),'pdf':meta.get('pdf')})
 svg=f'''<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 900 1200" width="900" height="1200" role="img" aria-labelledby="title desc"><title id="title">Nội dung tổng hợp (Tham khảo) giáo dục địa phương lớp {grade}</title><desc id="desc">Bìa thiết kế từ ảnh tư liệu: {html.escape('; '.join(x['caption'] for x in refs))}.</desc><defs><linearGradient id="bg" x2="1" y2="1"><stop stop-color="{dark}"/><stop offset="1" stop-color="{light}"/></linearGradient><linearGradient id="gold"><stop stop-color="#e5bc60"/><stop offset=".5" stop-color="#fff1c2"/><stop offset="1" stop-color="#d9b770"/></linearGradient><clipPath id="main"><rect x="38" y="373" width="824" height="453" rx="25"/></clipPath><clipPath id="left"><rect x="38" y="842" width="548" height="245" rx="19"/></clipPath><clipPath id="right"><rect x="602" y="842" width="260" height="245" rx="19"/></clipPath></defs><rect width="900" height="1200" rx="28" fill="url(#bg)"/><path d="M-60 1140 Q200 950 530 1120T1000 1040" fill="none" stroke="#ffffff" opacity=".12" stroke-width="90"/><circle cx="838" cy="44" r="210" fill="none" stroke="#ffffff" stroke-width="2" opacity=".12"/><circle cx="838" cy="44" r="180" fill="none" stroke="#ffffff" stroke-width="2" opacity=".1"/><rect x="28" y="28" width="844" height="1144" rx="22" fill="none" stroke="#ffffff" opacity=".25"/><g fill="#fff" font-family="Arial,DejaVu Sans,sans-serif"><text x="61" y="91" font-size="24" font-weight="600" letter-spacing="2">NỘI DUNG TỔNG HỢP (Tham khảo)</text><path d="M62 115H290" stroke="url(#gold)" stroke-width="4"/><text x="55" y="195" font-size="73" font-weight="800" letter-spacing="-2">GIÁO DỤC</text><text x="55" y="278" font-size="73" font-weight="800" letter-spacing="-2">ĐỊA PHƯƠNG</text><text x="61" y="338" font-size="36" font-weight="600" fill="#fff0c0" letter-spacing="3">TUYÊN QUANG</text></g><g clip-path="url(#main)"><image x="38" y="373" width="824" height="453" preserveAspectRatio="xMidYMid slice" xlink:href="{images[0]}"/></g><g clip-path="url(#left)"><image x="38" y="842" width="548" height="245" preserveAspectRatio="xMidYMid slice" xlink:href="{images[1]}"/></g><g clip-path="url(#right)"><rect x="602" y="842" width="260" height="245" fill="#f5f6ed"/><image x="602" y="842" width="260" height="245" preserveAspectRatio="xMidYMid meet" xlink:href="{images[2]}"/></g><rect x="621" y="687" width="220" height="117" rx="20" fill="url(#gold)" stroke="#fff2c5" stroke-width="2"/><text x="731" y="765" text-anchor="middle" font-family="Arial,DejaVu Sans,sans-serif" font-size="64" font-weight="800" fill="{dark}">LỚP {grade}</text><text x="450" y="1141" text-anchor="middle" font-family="Arial,sans-serif" font-size="24" letter-spacing="2" fill="#ffffff">giaoducdiaphuong.com</text></svg>'''
 (out/('lop-'+str(grade)+'.svg')).write_text(svg);manifest.append({'grade':grade,'title':'Nội dung tổng hợp (Tham khảo) giáo dục địa phương lớp '+str(grade),'cover':'/assets/img/compilation-covers/lop-'+str(grade)+'.svg','images':refs,'type':'repo-native SVG cover with embedded source photographs; not official textbook cover'})
(out/'sources.json').write_text(json.dumps({'covers':manifest,'note':'Ảnh tư liệu crop từ nguồn sách đã có trong hệ thống; không sử dụng những ảnh stock có nhãn địa điểm chưa khớp nội dung.'},ensure_ascii=False,indent=2)+'\n');print('Created',len(manifest),'self-contained SVG covers; total bytes',sum(p.stat().st_size for p in out.glob('*.svg')))
