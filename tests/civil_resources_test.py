from pathlib import Path
from lxml import html
from urllib.parse import urlsplit,parse_qs
import json,re
base=Path(__file__).resolve().parents[1];folder=base/'public/tham-khao/nep-song-van-minh';catalog=json.loads((folder/'catalog.json').read_text());ids={p['id'] for p in catalog['items']}
assert len(ids)==35 and len(catalog['groups'])==5
counts={'audio':0,'video':0,'details':0}
for p in catalog['items']:
 body=(folder/p['body']).read_text();tree=html.fragment_fromstring(body,create_parent='div')
 assert catalog['source_notice'] in tree.text_content(),p['id']
 assert not re.search(r'\[(?:/?accordion|/?col|audio|ux_)',body),p['id']
 assert not tree.xpath('.//script|.//style|.//form'),p['id']
 for el in tree.iter():
  assert not any(k.lower().startswith('on') for k in el.attrib),p['id']
  for k in ['src','href']:
   if el.get(k):
    u=urlsplit(el.get(k));assert u.scheme in ['','http','https','mailto','tel'],p['id']
    assert u.hostname not in ['xoabohutuc.com','www.xoabohutuc.com'],p['id']
    if u.path=='/nep-song-van-minh.php':assert parse_qs(u.query)['bai'][0] in ids,p['id']
 for frame in tree.xpath('.//iframe'):assert urlsplit(frame.get('src')).hostname=='www.youtube-nocookie.com'
 counts['audio']+=len(tree.xpath('.//audio'));counts['video']+=len(tree.xpath('.//iframe'));counts['details']+=len(tree.xpath('.//details[contains(@class,"civil-accordion")]'))
assert counts=={'audio':18,'video':15,'details':29},counts
print('PASS: 35 pages, 5 groups, provenance on every page, all media/accordion conversions, safe HTML/links; '+str(counts))

for p in catalog['items']:
 if p.get('thumbnail',{}).get('src'):assert p['thumbnail']['origin'] in ['featured_attachment','article_image','source_photo','designed_cover']
 if p['id']=='777':
  text=(folder/p['body']).read_text();assert 'nay là xã Vị Xuyên, tỉnh Tuyên Quang' in text;assert 'nay là xã Phú Linh' not in text
 if p['id']=='445':assert 'nay là xã Pà Vầy Sủ' in (folder/p['body']).read_text()
assert 'civil-sidebar' in (base/'public/nep-song-van-minh.php').read_text()
print('PASS: sidebar, thumbnails and reviewed locality notes')

items = {p['id']: p for p in catalog['items']}
reviewed = {
 '591': {'xã Tân Bắc': ('xã Tân Trịnh', 91)},
 '777': {'xã Đạo Đức': ('xã Vị Xuyên', 76), 'xã Phú Linh': ('xã Phú Linh', 73)},
 '789': {'thị trấn Mèo Vạc': ('xã Mèo Vạc', 51), 'Cán Chu Phìn, Lũng Pù và Khâu Vai': ('xã Khâu Vai', 52)},
 '796': {'xã Phố Là': ('xã Phố Bảng', 47)},
 '802': {'xã Bản Díu': ('xã Xín Mần', 100), 'xã Bản Phùng': ('xã Bản Máy', 98)},
 '806': {'xã Tát Ngà': ('xã Tát Ngà', 54)},
}
for article_id, mappings in reviewed.items():
 item = items[article_id]
 page = html.fragment_fromstring((folder/item['body']).read_text(), create_parent='div')
 notes = {note['old']: note for note in item['locality_notes']}
 for old, (current, clause) in mappings.items():
  assert notes[old]['current'] == current+', tỉnh Tuyên Quang' and notes[old]['clause'] == clause
  assert notes[old]['inline']
  assert any(current in node.text_content() for node in page.xpath('.//em[@class="civil-locality-note"]'))
  if (article_id, old) != ('789', 'thị trấn Mèo Vạc'):
   assert current.removeprefix('xã ') in item['description']
assert 'huyện Mèo Vạc' in (folder/items['789']['body']).read_text()
assert 'huyện Mèo Vạc' not in items['806']['description']
print('PASS: discovery cards and in-article notes agree on verified modern localities')
