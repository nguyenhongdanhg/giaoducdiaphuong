import fitz,pathlib,subprocess,concurrent.futures,json,io,csv,os,argparse
parser=argparse.ArgumentParser()
parser.add_argument('--pdf-dir',default='source-books')
parser.add_argument('--out',default='editorial-work/ocr')
parser.add_argument('--tessdata',required=True)
args=parser.parse_args()
root=pathlib.Path(args.out)
root.mkdir(parents=True,exist_ok=True)
def page_job(job):
 key,n=job;out=root/key;out.mkdir(exist_ok=True)
 txt=out/f'{n:03}.txt'
 if (out/f'{n:03}.json').exists():return key,n,'cached'
 d=fitz.open(str(pathlib.Path(args.pdf_dir)/(key+'.pdf')));p=d[n-1];image=out/f'{n:03}.png';p.get_pixmap(matrix=fitz.Matrix(2,2)).save(image)
 result=subprocess.run(['tesseract',str(image),str(out/f'{n:03}'),'--tessdata-dir',args.tessdata,'-l','vie','--psm','3','txt','tsv'],stdout=subprocess.PIPE,stderr=subprocess.PIPE,env={**os.environ,'OMP_THREAD_LIMIT':'1'})
 if result.returncode:raise RuntimeError(result.stderr.decode()[:300])
 rows=list(csv.DictReader(open(out/f'{n:03}.tsv'),delimiter='\t'));words=[r for r in rows if r['text'].strip() and float(r['conf'])>=0]
 meta={'book':key,'pdf_page':n,'words':len(words),'mean_confidence':sum(float(r['conf']) for r in words)/max(1,len(words)),'low_confidence':[r['text'] for r in words if float(r['conf'])<65]}
 (out/f'{n:03}.json').write_text(json.dumps(meta,ensure_ascii=False,indent=2));image.unlink()
 return key,n,'ocr'
jobs=[(key,n) for key in ['TQ3','TQ4','TQ5','HG7','HG8','TQ8','HG9','TQ11'] for n in range(1,len(fitz.open(str(pathlib.Path(args.pdf_dir)/(key+'.pdf'))))+1)]
print('OCR pages',len(jobs),flush=True)
with concurrent.futures.ThreadPoolExecutor(max_workers=6) as ex:
 for i,result in enumerate(ex.map(page_job,jobs),1):
  if i%20==0:print(i,'/',len(jobs),result,flush=True)
print('OCR done',flush=True)
