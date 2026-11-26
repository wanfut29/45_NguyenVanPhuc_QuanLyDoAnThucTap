"""Collect factual scholarly metadata, never publisher abstracts/full-text."""
from pathlib import Path
import urllib.request,urllib.parse,json,hashlib,time,datetime
from runtime import WORK
root=WORK/'KNOWLEDGE_CORPUS';raw=root/'crossref_raw';raw.mkdir(exist_ok=True);works={};runs=[]
for q in ['software engineering information systems','database distributed systems security','machine learning computer networks']:
 params={'query':q,'rows':'1000','select':'DOI,title,author,published,license,URL,type,container-title','filter':'until-pub-date:2026-11-02'};url='https://api.crossref.org/works?'+urllib.parse.urlencode(params);file=raw/(hashlib.sha256(q.encode()).hexdigest()[:12]+'.json')
 if file.exists():data=json.loads(file.read_text());cached=True
 else:
  cached=False
  for attempt in range(3):
   try:
    req=urllib.request.Request(url,headers={'User-Agent':'SmartThesisDigitalTwin/1.0 local-educational-metadata-collection','Accept':'application/json'});response=urllib.request.urlopen(req,timeout=45);body=response.read();data=json.loads(body);file.write_bytes(body);break
   except Exception as e:
    if attempt==2:data={'status':'error','error_type':type(e).__name__};file.with_suffix('.failure.json').write_text(json.dumps(data))
    else:time.sleep(2*(attempt+1))
  if data.get('status')!='ok':runs.append({'query':q,'status':'BLOCKED','error_type':data.get('error_type')});continue
 items=data['message']['items'];runs.append({'query':q,'status':'PASS','rows':len(items),'sha256':hashlib.sha256(file.read_bytes()).hexdigest(),'request_url':url,'cached':cached})
 for item in items:
  doi=item.get('DOI');title=item.get('title')
  if not doi or not title:continue
  works[doi.lower()]={'record_id':'doi:'+doi.lower(),'title':title[0],'authors':item.get('author',[]),'published':item.get('published'),'container_title':item.get('container-title',[]),'url':item.get('URL'),'license_links':item.get('license',[]),'type':item.get('type'),'source_identifier':doi,'provenance':'VERIFIED_PUBLIC_SOURCE','verification_scope':'Crossref deposited bibliographic metadata retrieved from live API; not verification of research findings or institutional policy','full_text_downloaded':False,'abstract_downloaded':False,'metadata_reuse':'Bibliographic facts; Crossref metadata retrieval terms','import_batch':'CROSSREF_20261102','content_hash':hashlib.sha256(json.dumps(item,sort_keys=True,ensure_ascii=False).encode()).hexdigest()}
with (root/'research_metadata.jsonl').open('w')as f:
 for item in sorted(works.values(),key=lambda x:x['record_id']):f.write(json.dumps(item,ensure_ascii=False)+'\n')
(root/'CORPUS_COLLECTION_REPORT.json').write_text(json.dumps({'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'records':len(works),'requests':runs,'source_policy':'https://www.crossref.org/documentation/retrieve-metadata/','no_fabricated_authors_or_dois':True,'research_quality_not_certified':True},indent=2))
print(json.dumps({'records':len(works),'requests':runs}))
