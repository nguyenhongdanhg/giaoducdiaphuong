"""Add reviewed locality notes; keep source paragraphs and historical agencies intact."""
from pathlib import Path
from lxml import html,etree
import json,re,urllib.parse as U
base=Path(__file__).resolve().parents[2];folder=base/'public/tham-khao/nep-song-van-minh';cp=folder/'catalog.json';catalog=json.loads(cp.read_text());src={x['id']:x for x in json.loads((base/'integrations/xoabohutuc/published-content.json').read_text())['items']};attachments={x['id']:x for x in json.loads((base/'integrations/xoabohutuc/attachments.json').read_text())['attachments']}
source='https://xaydungchinhsach.chinhphu.vn/toan-van-nghi-quyet-so-1684-nq-ubtvqh15-sap-xep-cac-dvhc-cap-xa-cua-tinh-tuyen-quang-nam-2025-119250616211706973.htm'
changed=[('xã Đạo Đức','xã Vị Xuyên',76),('xã Phố Là','xã Phố Bảng',47),('xã Tân Bắc','xã Tân Trịnh',91),('xã Du Tiến','xã Du Già',59),('xã Hố Quáng Phìn','xã Lũng Phìn',48),('xã Phố Cáo','xã Phố Bảng',47),('xã Sính Lủng','xã Sà Phìn',46),('xã Túng Sán','xã Tân Tiến',95),('thị trấn Cốc Pài','xã Pà Vầy Sủ',101)]
counties=['Xín Mần','Đồng Văn','Mèo Vạc','Yên Minh','Quang Bình','Bắc Quang','Bắc Mê','Hoàng Su Phì','Vị Xuyên']
audit=[]
def media_url(u):
 u=U.urlsplit(u or '')
 if u.scheme not in ['http','https']:return ''
 if u.hostname in ['xoabohutuc.com','www.xoabohutuc.com'] and '/wp-content/uploads/' in u.path:return 'https://noitruxinman.edu.vn/xoabohutuc/wp-content/uploads/'+U.quote(U.unquote(u.path.split('/wp-content/uploads/',1)[1]),safe='/')
 return U.urlunsplit(u)
def annotate_first(tree,term,label):
 # Text nodes only; never edit URLs, credit lines, captions or agency names.
 for node in tree.xpath('.//text()'):
  parent=node.getparent()
  if parent is None:continue
  context=parent.getparent() if node.is_tail else parent
  if context is None or any(a.tag in ['a','summary','figcaption'] or 'civil-body-provenance' in a.get('class','') or 'civil-locality' in a.get('class','') for a in [context,*context.iterancestors()]):continue
  value=str(node);i=value.find(term)
  if i<0:continue
  prefix=value[max(0,i-80):i]
  if re.search(r'(?:Trường|Công an|UBND|Ủy ban|Huyện ủy|huyện ủy|Ban Chỉ đạo)[^.!?]{0,70}$',prefix):continue
  end=i+len(term);before,after=value[:end],value[end:];note=etree.Element('em',{'class':'civil-locality-note'});note.text=' ('+label+')';note.tail=after
  if node.is_tail:
   parent.tail=before;parent.addnext(note)
  else:
   parent.text=before;parent.insert(0,note)
  return True
 return False
for item in catalog['items']:
 p=folder/item['body'];tree=html.fragment_fromstring(p.read_text(),create_parent='div')
 for old in tree.xpath('.//*[contains(@class,"civil-locality-note") or contains(@class,"civil-locality-register")]'):
  if old.tag=='em':old.drop_tree()
  else:old.drop_tree()
 # Source typo only, not a different locality.
 if item['id']=='802':
  for e in tree.iter():
   if e.text:e.text=e.text.replace('huyện Sín Mần','huyện Xín Mần')
   if e.tail:e.tail=e.tail.replace('huyện Sín Mần','huyện Xín Mần')
 visible=' '.join(str(n) for n in tree.xpath('.//text()[not(ancestor::*[contains(@class,"civil-body-provenance")])]'))
 notes=[]
 for old,new,clause in changed:
  if old in visible:
   label='nay là '+new+', tỉnh Tuyên Quang'
   inline=annotate_first(tree,old,label)
   notes.append({'old':old,'current':new+', tỉnh Tuyên Quang','clause':clause,'kind':'commune','inline':inline})
 for county in counties:
  if 'huyện '+county in visible:notes.append({'old':'huyện '+county,'current':'địa bàn cấp huyện trước sắp xếp; không còn đơn vị hành chính cấp huyện và không đồng nhất với xã cùng tên','kind':'former_district'})
 if 'thành phố Hà Giang' in visible:notes.append({'old':'thành phố Hà Giang','current':'địa bàn thành phố trước sắp xếp; không tương đương riêng phường Hà Giang 1 hoặc phường Hà Giang 2','kind':'former_city','clauses':[110,111]})
 if 'tỉnh Hà Giang' in visible:notes.append({'old':'tỉnh Hà Giang','current':'địa bàn tỉnh Hà Giang trước sáp nhập, nay thuộc tỉnh Tuyên Quang; tên cơ quan và số liệu trong tư liệu vẫn thuộc thời kỳ nguồn','kind':'former_province'})
 item['locality_notes']=notes
 if notes:
  block=etree.SubElement(tree,'details',{'class':'civil-locality-register'});etree.SubElement(block,'summary').text='Đối chiếu địa danh sau sắp xếp'
  ul=etree.SubElement(block,'ul')
  for note in notes:
   li=etree.SubElement(ul,'li');etree.SubElement(li,'strong').text=note['old']+': ';em=etree.SubElement(li,'em');em.text=('nay là ' if note['kind']=='commune' else '')+note['current']+'.'
   if note.get('clause'):etree.SubElement(li,'small').text=' Khoản '+str(note['clause'])+', Điều 1, Nghị quyết 1684/NQ-UBTVQH15.'
  a=etree.SubElement(block,'a',{'href':source,'target':'_blank','rel':'noopener'});a.text='Nguồn đối chiếu: Nghị quyết 1684/NQ-UBTVQH15 (16/6/2025)'
  etree.SubElement(block,'p').text='Đối chiếu theo phương án sắp xếp năm 2025; không thay tên cơ quan, văn bản hoặc số liệu lịch sử trong tài liệu nguồn.'
 # Thumbnail must come from this article or its original featured attachment.
 featured=attachments.get(src[item['id']].get('featured_attachment_id'),{})
 thumb=media_url(featured.get('original_url','')) if featured.get('mime_type','').startswith('image/') else ''
 origin='featured_attachment'
 if not thumb:
  imgs=tree.xpath('.//img[not(@class="civil-icon-image")]');imgs=[im for im in imgs if not re.search(r'emoji|pinimg|hoanghamobile',im.get('src','')+' '+im.get('alt',''),re.I)]
  if imgs:thumb=media_url(imgs[0].get('src'));origin='article_image'
 item['thumbnail']={'src':thumb,'origin':origin if thumb else 'none','alt':item['title']}
 p.write_text(''.join(html.tostring(c,encoding='unicode') for c in tree))
 audit.append({'id':item['id'],'locality_notes':notes,'thumbnail_origin':item['thumbnail']['origin']})
cp.write_text(json.dumps(catalog,ensure_ascii=False,indent=2)+'\n');(base/'docs/NEP_SONG_DIA_DANH.json').write_text(json.dumps({'checked_at':'2026-11-28','source_url':source,'rules':'Only reviewed changed communes receive inline now-is notes; historical agencies and district territories are not renamed to same-name communes. Same-name retained communes do not receive redundant notes.','articles':audit},ensure_ascii=False,indent=2)+'\n')
print('articles',len(audit),'with own thumbnail',sum(bool(x['thumbnail']['src']) for x in catalog['items']),'commune notes',sum(n['kind']=='commune' for a in audit for n in a['locality_notes']))
