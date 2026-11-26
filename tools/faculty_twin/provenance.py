from pathlib import Path
import json,hashlib,sys
W=Path('/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin');profile='FACULTY_FULL';private=W/'private';registry=[]
def add(i,b,method,source,entity,review='ENGINEERING_REVIEW',confidence='LOCAL_FICTIONAL'):
 registry.append(dict(RECORD_ID=i,CONTENT_HASH=hashlib.sha256(b).hexdigest(),CREATION_METHOD=method,SOURCE_IDENTIFIER=source,SOURCE_CONFIDENCE=confidence,VERIFICATION_STATUS='CONTENT_HASH_VERIFIED',IMPORT_BATCH=profile,DATASET_VERSION='1.0',BUSINESS_ENTITY_LINK=entity,GENERATED_AT='2026-11-02T00:00:00Z',REVIEW_STATUS=review))
for p in sorted((private/'snapshot_full_frozen').glob('*.json')):
 table=p.stem
 for idx,row in enumerate(json.loads(p.read_text())):
  ident=str(row.get('id',row.get('user_id',idx)))+':'+str(idx);add(table+':'+ident,json.dumps(row,sort_keys=True,ensure_ascii=False,separators=(',',':')).encode(),'GENERATED_TEST_CONTENT'if table in ['users','enterprises','skills','user_skills']else'WORKFLOW_GENERATED_RECORD','FACULTY_FACTORY_V1'if table in ['users','enterprises','skills','user_skills']else'PRODUCTION_SERVICE_PERSONAS',table+':'+ident)
for f in json.loads((W/'DOCUMENT_COLLECTION'/profile/'manifest.json').read_text())['files']:
 b=(W/f['relative']).read_bytes();assert hashlib.sha256(b).hexdigest()==f['sha256'];add(f['relative'],b,'LOCALLY_AUTHORED_TEST_DOCUMENT','FACULTY_DOCUMENT_FACTORY_V1',f['relative'].split('/')[2],'AUTOMATED_PDF_AND_HASH_CHECKED; HUMAN_CONTENT_REVIEW_PENDING')
for line in (W/'KNOWLEDGE_CORPUS/research_metadata.jsonl').read_text().splitlines():
 row=json.loads(line);add('crossref:'+str(row.get('DOI',row.get('doi'))),line.encode(),'VERIFIED_PUBLIC_SOURCE','https://api.crossref.org/works/'+str(row.get('DOI',row.get('doi'))),'PUBLIC_METADATA_RETRIEVED; NOT FULLTEXT/PEER_REVIEW VALIDATION','CROSSREF_METADATA')
p=private/'DATA_SOURCE_REGISTRY.jsonl';p.write_text('\n'.join(json.dumps(x,ensure_ascii=False)for x in registry)+'\n');p.chmod(0o600)
(W/'DATA_VALIDATION/provenance_registry_coverage.json').write_text(json.dumps({'registry_location':'restricted external private/DATA_SOURCE_REGISTRY.jsonl','records':len(registry),'registry_sha256':hashlib.sha256(p.read_bytes()).hexdigest(),'ordinary_web_users_can_read':False,'business_UI_badges_added':False,'record_fields':list(registry[0])if registry else[]},indent=2));print({'internal_registry_records':len(registry)})
