"""Read-only operational coverage and product verification; no runtime mutation."""
import json,csv,re,subprocess
from collections import Counter
from pathlib import Path
from runtime import ROOT,EVID,command,query,sha
from operational_run import csvout,checksum
v=json.loads((EVID/'dataset/full9/prepared.json').read_text());heroes=[s for s in v['stories'] if s['hero']];docs=list({d['path']:d for d in v['documents']}.values());out=EVID/'final-r5';out.mkdir(exist_ok=False)
command(['docker','exec','-i','st-today-product-01','sh','-c','umask 077; cat > /tmp/td01-r3-verify.php'],(ROOT/'tools/testdata/operational_verify.php').read_bytes())
raw=command(['docker','exec','-i','st-today-product-01','php','/tmp/td01-r3-verify.php'],json.dumps({'heroes':heroes,'documents':docs}).encode(),timeout=600);(out/'product-verification.json').write_bytes(raw);pv=json.loads(raw);assert pv['passed']==pv['total'],[c for c in pv['checks'] if not c['pass']]
meta=json.loads((EVID/'schema/metadata.json').read_text());profile=json.loads((ROOT/'tools/testdata/operational_profile.json').read_text());observed={}
for row in csv.DictReader((EVID/'dataset/full9/state_coverage.csv').open()):observed[(row['entity'],row['state'])]=int(row['count'])
for row in query('SELECT status,COUNT(*) n FROM introduction_letters GROUP BY status'):observed[('introduction_letters.status',row['status'])]=int(row['n'])
state=[]
for c in meta['columns']:
 entity=c['TABLE_NAME']+'.'+c['COLUMN_NAME']
 if entity not in {k[0] for k in observed}:continue
 for value in re.findall("'([^']*)'",c['COLUMN_TYPE']):
  count=observed.get((entity,value),0);status='COVERED' if count else 'NOT_REPRESENTABLE_WITH_CURRENT_SYSTEM' if entity=='registrations.status' and value=='in_progress' else 'NOT_COVERED'
  state.append({'entity':entity,'state':value,'count':count,'status':status,'source_ref':'schema/metadata.json + OPERATIONAL_WORKFLOW_INVENTORY.md'})
# Include non-enum observed domain statuses too.
for (entity,value),count in observed.items():
 if not any(x['entity']==entity and x['state']==value for x in state):state.append({'entity':entity,'state':value,'count':count,'status':'COVERED','source_ref':'source + actual SQL snapshot'})
csvout(out/'state_coverage.csv',['entity','state','count','status','source_ref'],state)
work=[]
for id,name,tables,source,actor,transition,precondition in json.loads((EVID/'workflow-spec.json').read_text()):
 actual_counts=json.loads((EVID/'dataset/full9/dataset_manifest.json').read_text())['row_counts'];present=all(actual_counts.get(t,0)>0 for t in tables.split(',') if t in actual_counts);gap=next((profile['tier_c'][t] for t in tables.split(',') if t in profile['tier_c']),None)
 if id=='AB':present=False;gap='Local Merkle is verified separately; external anchor NOT_AVAILABLE'
 if id=='AA':gap='Live profile remains BUILDING; issued/active/graduation persistence is absent'
 work.append({'workflow':id+' '+name,'state':transition,'transition':transition,'scenario_id':'see student_stories','student_alias':'see actor matrix','tables':tables,'actor':actor,'covered':'PARTIAL' if gap or not present else 'SNAPSHOT_ONLY','evidence':source,'gap':gap or 'Historical transitions not re-executed; only scheduling/approval/finalize/complete production gates ran'})
csvout(out/'workflow_coverage.csv',['workflow','state','transition','scenario_id','student_alias','tables','actor','covered','evidence','gap'],work)
# Preserve raw evidence, avoid counting a vacuous internship temporal query as exercised.
tr=list(csv.DictReader((EVID/'dataset/full9/temporal_invariants.csv').open()))
for row in tr:
 if row['invariant_id']=='TEMP-008' and not v['rows']['enterprise_internships']:row['status']='NOT_APPLICABLE_NO_AUTHORIZED_ENTERPRISE_FIXTURE'
csvout(out/'temporal_invariants.csv',list(tr[0]),tr)
summary={}
queries={
 'roles':"SELECT role,COUNT(*) n FROM users GROUP BY role",
 'academic_states':"SELECT t.type,r.status,COUNT(*) n FROM registrations r JOIN topics t ON t.id=r.topic_id GROUP BY t.type,r.status",
 'grades':"SELECT g.type,r.grading_status,COUNT(*) n FROM grades g JOIN registrations r ON r.id=g.registration_id GROUP BY g.type,r.grading_status",
 'academic_years':"SELECT SUBSTRING(registration_date,1,4) year,COUNT(*) n FROM registrations GROUP BY year",
 'report_types':"SELECT t.type,COUNT(*) n FROM weekly_reports w JOIN registrations r ON r.id=w.registration_id JOIN topics t ON t.id=r.topic_id GROUP BY t.type",
 'final_types':"SELECT t.type,COUNT(*) n FROM submissions s JOIN registrations r ON r.id=s.registration_id JOIN topics t ON t.id=r.topic_id GROUP BY t.type",
 'outline_types':"SELECT t.type,COUNT(*) n FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE outline_file IS NOT NULL GROUP BY t.type",
 'document_quality':"SELECT COUNT(*) total,SUM(description LIKE 'English title:%' AND description LIKE '%Phương pháp:%' AND description LIKE '%Kết quả:%') meaningful FROM topics"}
for id,sql in queries.items():summary[id]=query(sql)
summary.update({'product_verification':{'passed':pv['passed'],'total':pv['total']},'files':len(docs),'document_types':dict(Counter(d['category'] for d in docs)),'workflow_states':dict(Counter(s['status'] for s in state)),'workflow_inventory':len(work),'temporal':dict(Counter(t['status'] for t in tr)),'external_requests':0,'db_writes':0});(out/'summary.json').write_text(json.dumps(summary,indent=2,ensure_ascii=False));checksum(out/'checksum-after-readonly.tsv');assert (out/'checksum-after-readonly.tsv').read_bytes()==(EVID/'dataset/full9/checksum.tsv').read_bytes(),'READONLY_DB_DRIFT';print('READONLY_PRODUCT_CHECKS',pv['passed'],pv['total']);print('STATE_COVERAGE',summary['workflow_states']);print('DB_CHECKSUM_UNCHANGED')
