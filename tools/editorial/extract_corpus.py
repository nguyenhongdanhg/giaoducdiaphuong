"""Preserve source evidence; extraction is never editorial acceptance."""
import hashlib, json, pathlib, re, argparse
import fitz

parser=argparse.ArgumentParser()
parser.add_argument('--pdf-dir',default='source-books')
parser.add_argument('--ocr-dir',default='editorial-work/ocr')
parser.add_argument('--catalog',default='inc/source_catalog.json')
parser.add_argument('--out',default='private-editorial-corpus')
args=parser.parse_args()
ROOT = pathlib.Path(args.out)
ROOT.mkdir(parents=True, exist_ok=True)
catalog = json.loads(pathlib.Path(args.catalog).read_text())
spatial = {
 'HG1.1': [(3,'R'),(4,''),(5,'')], 'HG1.2': [(6,''),(7,''),(8,'')],
 'HG1.3': [(9,''),(10,''),(11,'')], 'HG1.4': [(12,''),(13,''),(14,'L')],
 'HG1.5': [(14,'R'),(15,''),(16,''),(17,'L')], 'HG1.6': [(17,'R'),(18,''),(19,'')],
 'HG1.7': [(20,''),(21,''),(22,'L')], 'HG1.8': [(22,'R'),(23,''),(24,'')],
 'TQ1.7': [(36,''),(37,''),(38,'')]
}
manifest = {'schema':1, 'date':'2026-11-27', 'rules':'docs/QUY_CHUAN_BIEN_TAP_1_12.md',
 'notice':'Chữ trích xuất và OCR để biên tập, không phải nội dung hợp nhất đã nghiệm thu.',
 'sources':[], 'groups':[], 'units':[]}
for source in catalog['sources']:
 key = source['key']; path = pathlib.Path(args.pdf_dir)/(key+'.pdf'); doc = fitz.open(path)
 pages = []
 for i, page in enumerate(doc):
  n=i+1; ocr = key in ('TQ3','TQ4','TQ5','HG7','HG8','TQ8','HG9','TQ11')
  if ocr:
   folder=pathlib.Path(args.ocr_dir)/key
   text=(folder/f'{n:03}.txt').read_text()
   confidence=json.loads((folder/f'{n:03}.json').read_text())
  else:
   text=page.get_text(sort=True); confidence=None
  pages.append({'pdf':n,'width':page.rect.width,'height':page.rect.height,
   'text':text,'method':'ocr-unverified' if ocr else 'native-unverified',
   'confidence':confidence,
   'blocks':[] if ocr else [{'bbox':[round(x,2) for x in b[:4]],'text':b[4]}
     for b in page.get_text('blocks',sort=True) if b[6]==0]})
 bundle={'source':key,'sha256':hashlib.sha256(path.read_bytes()).hexdigest(),'pages':pages}
 (ROOT/(key+'.json')).write_text(json.dumps(bundle,ensure_ascii=False,separators=(',',':')))
 manifest['sources'].append({'key':key,'grade':source['grade'],'pages':len(pages),
   'sha256':bundle['sha256'],'method':pages[0]['method']})
for unit in catalog['units']:
 segments=spatial.get(unit['id'],[(p,'') for p in range(unit['pdf_start'],unit['pdf_end']+1)])
 manifest['units'].append({'id':unit['id'],'source':unit['source'],'title':unit['title'],
  'grade':unit['grade'],'group':unit['group'],
  'segments':[{'pdf':p,'side':side} for p,side in segments],
  'boundary_status':'checked-spatial' if unit['id'] in spatial else 'catalog-provisional',
  'checks':{'text':False,'media':False,'activities':False,'administration':False},
  'status':'pending'})
for group in catalog['groups']:
 manifest['groups'].append({'id':group['id'],'title':group['title'],'grade':group['grade'],
   'units':group['units'],'status':'pending',
   'blockers':['Chưa nghiệm thu đủ chữ, hình/bảng, hoạt động và địa danh.']})
manifest['counts']={k:len(manifest[k]) for k in ('sources','groups','units')}
(ROOT/'manifest.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2))
print(manifest['counts'])
