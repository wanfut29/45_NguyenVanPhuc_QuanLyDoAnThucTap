from pathlib import Path
import json,hashlib,sys,collections
import fitz
W=Path(sys.argv[1]);profile=sys.argv[2];manifest=json.loads((W/'DOCUMENT_COLLECTION'/profile/'manifest.json').read_text());rows=[];problems=[];samples=[]
for f in manifest['files']:
 p=W/f['relative'];b=p.read_bytes();row={'relative':f['relative'],'sha256':hashlib.sha256(b).hexdigest(),'hash_matches':hashlib.sha256(b).hexdigest()==f['sha256'],'bytes':len(b)}
 if f['name'].endswith('.pdf'):
  doc=fitz.open(p);row['pages']=len(doc);row['text_chars']=sum(len(x.get_text())for x in doc);row['mime']='application/pdf';bad=[]
  for i,page in enumerate(doc):
   for block in page.get_text('blocks'):
    if len(block)>4 and (block[0]<20 or block[1]<15 or block[2]>page.rect.width-15 or block[3]>page.rect.height-15):bad.append(i+1)
  row['text_outside_safe_page']=bad
  if row['text_chars']<1000 or bad:problems.append(row)
  if len(samples)<3 and (not samples or row['pages']>samples[-1]['pages']):
   out=W/'QA_EVIDENCE'/(profile+'-pdf-preview-'+str(len(samples)+1)+'.png');doc[-1 if samples else 0].get_pixmap(matrix=fitz.Matrix(1.2,1.2)).save(out);samples.append({'relative':f['relative'],'pages':len(doc),'preview':out.name})
  doc.close()
 if not row['hash_matches']:problems.append(row)
 rows.append(row)
out=W/'DATA_VALIDATION'/(profile+'-document_quality.json');out.write_text(json.dumps({'profile':profile,'files':len(rows),'pdfs':sum('pages'in r for r in rows),'pdf_pages':sum(r.get('pages',0)for r in rows),'page_distribution':dict(collections.Counter(r['pages']for r in rows if 'pages'in r)),'all_hashes_match':all(r['hash_matches']for r in rows),'problems':problems,'samples':samples,'files_checked':rows},indent=2,ensure_ascii=False),encoding='utf8');print(json.dumps({'files':len(rows),'problems':len(problems),'samples':samples}));sys.exit(bool(problems))
