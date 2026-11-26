"""R3 pipeline: generate/validate before transactional DELETE; explicit local dev authorization only."""
import argparse,csv,io,json,os,subprocess,sys,hashlib,tarfile,zipfile,re
from pathlib import Path
from collections import Counter,defaultdict
from datetime import datetime
from runtime import ROOT,EVID,DB,query,mysql,command,guard,sha
from generator import order_tables,write_sql
from operational_generator import generate_operational
from operational_validate import validate_rows

def csvout(path,fields,rows):
 with Path(path).open('w',newline='') as f:w=csv.DictWriter(f,fieldnames=fields);w.writeheader();w.writerows(rows)
def business(payload):
 command(['docker','exec','-i','st-domain-r31','sh','-c','umask 077; cat > /tmp/td01-r3-offline-business.php'],(ROOT/'tools/testdata/offline_business.php').read_bytes())
 return json.loads(command(['docker','exec','-i','st-domain-r31','php','/tmp/td01-r3-offline-business.php'],json.dumps(payload).encode(),timeout=600))
def enrich(payload):
 secret=EVID/'private/credential_test_tokens.json'
 if not secret.exists():secret.write_text(json.dumps([os.urandom(32).hex() for _ in range(10)]));secret.chmod(0o600)
 keyfile=EVID/'private/credential_test_signing_seed.hex'
 if not keyfile.exists():keyfile.write_text(os.urandom(32).hex());keyfile.chmod(0o600)
 payload['test_signing_seed']=keyfile.read_text().strip()
 payload['credential_tokens']=json.loads(secret.read_text())
 command(['docker','exec','-i','st-domain-r31','sh','-c','umask 077; cat > /tmp/td01-r31-enrich.php'],(ROOT/'tools/testdata/offline_enrichment.php').read_bytes())
 return json.loads(command(['docker','exec','-i','st-domain-r31','php','/tmp/td01-r31-enrich.php'],json.dumps(payload).encode(),timeout=600))
def checksum(path):
 from run import checksum as canonical_checksum
 canonical_checksum(path)
def pdf(title):
 title=title.encode('ascii','replace').decode().replace('\\','\\\\').replace('(','\\(').replace(')','\\)');lines=['SYNTHETIC OPERATIONAL FACULTY V3',title,'1. Objective: implement the named academic subsystem on synthetic records.', '2. Scope: actor-scoped forms, validation, data persistence and audit views.', '3. Requirements: reject unauthorized IDs; preserve academic approval authority.', '4. Method: document use cases, model SQL relations and implement service boundaries.', '5. Implementation: forms, server-side checks, transactional writes and test fixtures.', '6. Verification: normal case, empty inputs, duplicate writes and cross-actor denial.', '7. Progress: requirements -> design -> implementation -> testing -> handover.', '8. Deliverables: report, self-authored source examples and reproducible test checklist.', '9. Limitations: simulated inputs; no measured AI effectiveness or real student data.', '10. Handover: inspect current story stage before attempting the next UI action.', 'No institutional signature, plagiarism result or external verification is claimed.'];stream=('BT /F1 10 Tf 20 750 Td '+' '.join('('+v+') Tj 0 -24 Td' for v in lines)+' ET').encode();obj=[b'<< /Type /Catalog /Pages 2 0 R >>',b'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',b'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 680 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',b'<< /Length '+str(len(stream)).encode()+b' >>\nstream\n'+stream+b'\nendstream',b'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];parts=[b'%PDF-1.4\n'];offset=[]
 for i,v in enumerate(obj,1):offset.append(sum(map(len,parts)));parts.append(str(i).encode()+b' 0 obj\n'+v+b'\nendobj\n')
 x=sum(map(len,parts));parts.append(b'xref\n0 6\n0000000000 65535 f \n'+b''.join(f'{n:010} 00000 n \n'.encode() for n in offset)+b'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n'+str(x).encode()+b'\n%%EOF\n');return b''.join(parts)
def make_artifacts(docs,out):
 out.mkdir();records={d['path']:d for d in docs}
 for path,d in records.items():
  p=out/Path(path).name;content=pdf(d['title'])
  if p.suffix=='.zip':
   with zipfile.ZipFile(p,'w',compression=zipfile.ZIP_STORED) as z:
    for name,body in [('BaoCaoTotNghiep.pdf',content),('source/app.php',b'<?php function validateTopic(string $title): bool { return trim($title) !== ""; }\n'),('source/ui.js',b'export function relevanceLabel(score) { return Number.isFinite(score) ? String(score) : "UNAVAILABLE"; }\n'),('source/Topic.java',b'class Topic { String title; boolean valid() { return title != null && !title.isEmpty(); } }\n'),('source/Topic.cs',b'public class Topic { public string Title { get; set; } = "Synthetic"; }\n')]:
     info=zipfile.ZipInfo(name,(2026,10,6,0,0,0));info.create_system=3;info.external_attr=(0o100644<<16);z.writestr(info,body)
  else:p.write_bytes(content)
 with tarfile.open(out.parent/'artifacts.tar','w') as tar:
  for p in sorted(out.iterdir()):
   info=tarfile.TarInfo(p.name);info.size=p.stat().st_size;info.mtime=0;info.mode=0o600;tar.addfile(info,io.BytesIO(p.read_bytes()))
 return {p.name:sha(p) for p in sorted(out.iterdir())}
def prepare(label):
 os.umask(0o077);out=EVID/'dataset'/label;out.mkdir();meta=json.loads((EVID/'schema/metadata.json').read_text());profile=json.loads((ROOT/'tools/testdata/operational_profile.json').read_text());bundle=json.loads((EVID/'private/dataset_secrets.json').read_text());rows,stories,plans,docs=generate_operational(profile,meta,bundle)
 checks=validate_rows(rows,meta,stories,plans,docs);csvout(out/'pure_invariants.csv',['invariant_id','valid','violations','notes'],checks)
 if any(not c['valid'] for c in checks):raise RuntimeError('PURE_VALIDATION_FAILED')
 derived=business({'action':'derive','grades':rows['grades']})['scores'];regmap={x['id']:x for x in rows['registrations']}
 for g in rows['grades']:
  v=derived[str(g['registration_id'])];g['final_score']=v['final'];g['tp4_score']=v['tp4'];regmap[g['registration_id']]['grading_status']='flagged' if v['flagged'] else 'pending'
 tokenfile=EVID/'private/production_opaque_tokens.json'
 if not tokenfile.exists():tokenfile.write_text(json.dumps(business({'action':'freeze_tokens','plans':plans})['tokens'],sort_keys=True));tokenfile.chmod(0o600)
 tokens=json.loads(tokenfile.read_text());assert all(str(p['registration_id']) in tokens for p in plans if p['approve'])
 finalids=[s['registration_id'] for s in stories if s.get('target_completion')]
 letters=[]
 for stage,target in zip(['ACTIVE','LATE','START','OUTLINE_SUBMITTED'],['pending','issued','lost','canceled']):
  story=next(s for s in stories if s['hero'] and s['type']=='internship' and s['stage']==stage);letters.append({'student_id':story['student_id'],'registration_id':story['registration_id'],'target':target})
 qrf=EVID/'private/letter_qr.json'
 if not qrf.exists():qrf.write_text(json.dumps({str(k):os.urandom(16).hex() for k in range(4)}));qrf.chmod(0o600)
 from operational_enrichment import extend
 bindings,b2b,plans=extend(rows,stories,plans,docs)
 finalids=[i for i in finalids if i not in {s['registration_id'] for s in b2b}]
 artifacthash=make_artifacts(docs,out/'artifacts')
 for reg in rows['registrations']:
  if reg['outline_file']:reg['outline_content_hash']=artifacthash[Path(reg['outline_file']).name]
 write_sql(rows,meta,out/'sql');payload={'rows':rows,'stories':stories,'plans':plans,'documents':docs,'finalize':finalids,'letters':letters,'enterprise_bindings':bindings,'b2b_replay':b2b};(out/'prepared.json').write_text(json.dumps(payload,ensure_ascii=False,sort_keys=True));(out/'artifact_hashes.json').write_text(json.dumps(artifacthash,sort_keys=True));print('PREPARED',label,'stories',len(stories),'heroes',sum(s['hero'] for s in stories),'pure_checks',len(checks),'files',len(artifacthash))
 return out,payload

def fkcheck(meta,out):
 grouped=defaultdict(list)
 for f in meta['fks']:grouped[(f['TABLE_NAME'],f['CONSTRAINT_NAME'])].append(f)
 records=[]
 for (table,name),fs in grouped.items():
  parent=fs[0]['REFERENCED_TABLE_NAME'];join=' AND '.join('c.`'+f['COLUMN_NAME']+'`=p.`'+f['REFERENCED_COLUMN_NAME']+'`' for f in fs);valid=' AND '.join('c.`'+f['COLUMN_NAME']+'` IS NOT NULL' for f in fs);n=int(query('SELECT COUNT(*) n FROM `'+table+'` c LEFT JOIN `'+parent+'` p ON '+join+' WHERE '+valid+' AND p.`'+fs[0]['REFERENCED_COLUMN_NAME']+'` IS NULL')[0]['n']);records.append({'constraint':name,'child_table':table,'parent_table':parent,'orphans':n})
 csvout(out/'fk_check.csv',['constraint','child_table','parent_table','orphans'],records);assert len(records)==len(grouped) and not any(r['orphans'] for r in records);return records

def reports(out,payload):
 meta=json.loads((EVID/'schema/metadata.json').read_text());profile=json.loads((ROOT/'tools/testdata/operational_profile.json').read_text());names=order_tables(meta);csvout(out/'table_inventory.csv',['table'],[{'table':t} for t in names]);counts={t:int(query('SELECT COUNT(*) n FROM `'+t+'`')[0]['n']) for t in names};coverage=[]
 for t in names:
  tier='C' if t in profile['tier_c'] else 'B' if t in ['users','grades','audit_logs','defenses','defense_council_members','introduction_letters','enterprise_memberships','enterprise_internships','enterprise_weekly_reports','enterprise_evaluations','academic_credentials'] else 'A';reason=profile['tier_c'].get(t,'');coverage.append({'table':t,'tier':tier,'rows':counts[t],'rule_id':'' if tier=='C' else 'R3-'+t.upper(),'justification':reason});assert tier=='C' and counts[t]==0 or tier!='C' and counts[t]>0,(t,tier,counts[t])
 csvout(out/'table_coverage.csv',['table','tier','rows','rule_id','justification'],coverage);fk=fkcheck(meta,out)
 invariants=[('ROLE-STUDENT',"SELECT COUNT(*) v FROM registrations r JOIN users u ON u.id=r.student_id WHERE u.role<>'student'",'src/modules/Registration/Domain/Registration.php:80'),('ROLE-SUPERVISOR',"SELECT COUNT(*) v FROM registrations r JOIN topics t ON t.id=r.topic_id JOIN users u ON u.id=r.lecturer_id WHERE u.role<>'lecturer' OR t.lecturer_id<>r.lecturer_id",'src/modules/Registration/Application/ApproveRegistration.php:45'),('WEEK-UNIQUE',"SELECT COUNT(*) v FROM (SELECT registration_id,week_number FROM weekly_reports GROUP BY registration_id,week_number HAVING COUNT(*)>1) x",'src/modules/Submission/Domain/WeeklyReport.php:52'),('WEEK-RANGE',"SELECT COUNT(*) v FROM weekly_reports WHERE week_number<1 OR week_number>15",'src/modules/Submission/Domain/WeeklyReport.php:52'),('SCORE-BOUNDS',"SELECT COUNT(*) v FROM grades WHERE final_score<0 OR final_score>10",'src/modules/Evaluation/Domain/ScoreCalculationRule.php:26'),('IMMUTABLE-COMPLETE',"SELECT COUNT(*) v FROM registrations r LEFT JOIN grades g ON r.id=g.registration_id WHERE r.status='completed' AND (r.grading_status<>'finalized' OR g.final_score IS NULL)",'src/modules/Evaluation/Domain/GradeRecord.php:141'),('AUTHORITY-NO-FAKE',"SELECT (SELECT COUNT(*) FROM topics WHERE description_vector IS NOT NULL)+(SELECT COUNT(*) FROM tsa_records)+(SELECT COUNT(*) FROM users WHERE expertise_vector IS NOT NULL OR capability_vector IS NOT NULL) v",'tools/testdata/operational_generator.py:1'),('CAPACITY',"SELECT COUNT(*) v FROM (SELECT topic_id FROM registrations WHERE status IN ('pending','approved') GROUP BY topic_id HAVING count(*)>1) x",'src/modules/Registration/Application/ApproveRegistration.php:45'),('QUOTA',"SELECT COUNT(*) v FROM (SELECT u.id FROM users u JOIN registrations r ON r.lecturer_id=u.id WHERE r.status IN ('pending','approved') GROUP BY u.id,u.max_students_quota HAVING count(*)>u.max_students_quota) x",'src/modules/Registration/Application/ApproveRegistration.php:45'),('B2B-ELIGIBILITY',"SELECT COUNT(*) v FROM enterprise_internships i JOIN users u ON u.id=i.student_id WHERE u.gpa<2.2 OR u.conduct_points<65",'src/services/EligibilityChecker.php:36'),('DEFENSE-GATE',"SELECT COUNT(*) v FROM defenses d JOIN registrations r ON r.id=d.registration_id WHERE r.eligible_for_defense<>1 OR r.final_submission_status<>'approved' OR r.final_soft_copy_status<>'verified' OR r.final_hard_copy_count<2",'src/modules/Defense/Domain/AdministrativeEligibility.php:95'),('COUNCIL-EXCLUSION',"SELECT COUNT(*) v FROM defenses d JOIN registrations r ON r.id=d.registration_id JOIN defense_council_members m ON m.defense_id=d.id WHERE m.lecturer_id=r.lecturer_id",'src/modules/Defense/Domain/DefenseSession.php:102'),('COUNCIL-MINIMUM',"SELECT COUNT(*) v FROM (SELECT d.id FROM defenses d LEFT JOIN defense_council_members m ON m.defense_id=d.id GROUP BY d.id HAVING count(DISTINCT m.lecturer_id)<3) x",'src/modules/Defense/Domain/DefenseSession.php:120'),('DEFENSE-APPROVAL',"SELECT COUNT(*) v FROM defenses WHERE status='completed' AND (dean_approval_status<>'approved' OR dean_signature_token IS NULL)",'src/modules/Defense/Domain/DefenseSession.php:163'),('EMAIL-SYNTHETIC',"SELECT COUNT(*) v FROM users WHERE email NOT LIKE '%@example.test'",'tools/testdata/operational_generator.py:1'),('NO-FAKE-ANALYSIS',"SELECT COUNT(*) v FROM submissions WHERE plagiarism_score IS NOT NULL OR ai_generated_score IS NOT NULL",'tools/testdata/operational_generator.py:1')]
 inv=[]
 for id,sql,source in invariants:inv.append({'invariant_id':id,'description':id,'source_ref':source,'query':sql,'violations':int(query(sql)[0]['v'])})
 csvout(out/'invariants.csv',['invariant_id','description','source_ref','query','violations'],inv);assert not any(v['violations'] for v in inv)
 temporal=[('TEMP-001',"SELECT COUNT(*) v FROM registrations WHERE approved_at IS NOT NULL AND registration_date>approved_at"),('TEMP-002',"SELECT COUNT(*) v FROM registrations WHERE approved_at IS NOT NULL AND DATE(approved_at)>start_date"),('TEMP-003',"SELECT COUNT(*) v FROM weekly_reports w JOIN registrations r ON r.id=w.registration_id WHERE DATE(w.created_at)<r.start_date"),('TEMP-004',"SELECT COUNT(*) v FROM weekly_reports w JOIN submissions s ON s.registration_id=w.registration_id WHERE w.created_at>s.submitted_at"),('TEMP-005',"SELECT COUNT(*) v FROM defenses d JOIN submissions s ON s.registration_id=d.registration_id WHERE s.submitted_at>d.defense_date"),('TEMP-006',None),('TEMP-007',None),('TEMP-008',"SELECT COUNT(*) v FROM enterprise_weekly_reports w JOIN enterprise_internships i ON i.id=w.internship_id WHERE w.created_at<i.created_at"),('TEMP-009',None),('TEMP-010',None),('TEMP-ASOF',"SELECT COUNT(*) v FROM submissions WHERE submitted_at>'2026-10-06 23:59:59'")];tr=[]
 for id,sql in temporal:tr.append({'invariant_id':id,'query':sql or 'No persisted finalization/lock/internship end/evaluation timestamp for generated path','violations':int(query(sql)[0]['v']) if sql else '', 'status':'PASS' if sql else 'NOT_REPRESENTABLE_WITH_CURRENT_SYSTEM'})
 csvout(out/'temporal_invariants.csv',['invariant_id','query','violations','status'],tr);assert all(not v['violations'] for v in tr)
 state=[]
 for table,col in [('registrations','status'),('registrations','outline_status'),('registrations','final_submission_status'),('registrations','grading_status'),('weekly_reports','status'),('topics','approval_status'),('enterprise_internships','status'),('enterprise_topics','status'),('enterprise_topics','audit_status'),('submissions','status'),('defenses','status'),('defenses','dean_approval_status')]:
  for v in query('SELECT `'+col+'` state,count(*) n FROM `'+table+'` GROUP BY `'+col+'`'):state.append({'entity':table+'.'+col,'state':v['state'],'count':v['n'],'scenario_examples':'See story manifest','source_ref':'schema metadata + workflow inventory'})
 csvout(out/'state_coverage.csv',['entity','state','count','scenario_examples','source_ref'],state)
 stories=payload['stories'];heroes=[s for s in stories if s['hero']];validation=[]
 for s in heroes:
  rid=s['registration_id'];required=['account','profile'] if rid is None else ['account','profile','registration','topic','supervisor']
  if s['stage'] in ['ACTIVE','LATE','COMPLETE','GRADED','READY_DEFENSE','FINAL_SUBMITTED']:required+=['outline','reports']
  if s['stage'] in ['COMPLETE','GRADED','READY_DEFENSE','FINAL_SUBMITTED']:required+=['final_dossier']
  if s['stage']=='COMPLETE':required+=['grade_finalized_locked','completion']+(['defense_complete'] if s['type']=='thesis' else [])
  for artifact in required:
   sql={'account':f"SELECT COUNT(*) n FROM users WHERE id={s['student_id']}",'profile':f"SELECT COUNT(*) n FROM users WHERE id={s['student_id']} AND skills IS NOT NULL AND email LIKE '%@example.test'",'registration':f'SELECT COUNT(*) n FROM registrations WHERE id={rid}','topic':f"SELECT COUNT(*) n FROM topics WHERE id={s['topic_id']}",'supervisor':f"SELECT COUNT(*) n FROM users WHERE id={s['supervisor_id']} AND role='lecturer'",'outline':f'SELECT COUNT(*) n FROM registrations WHERE id={rid} AND outline_file IS NOT NULL','reports':f'SELECT COUNT(*) n FROM weekly_reports WHERE registration_id={rid}','final_dossier':f'SELECT COUNT(*) n FROM submissions WHERE registration_id={rid}','grade_finalized_locked':f"SELECT COUNT(*) n FROM registrations r JOIN grades g ON g.registration_id=r.id WHERE r.id={rid} AND r.grading_status='finalized'",'completion':f"SELECT COUNT(*) n FROM registrations WHERE id={rid} AND status='completed'",'defense_complete':f"SELECT COUNT(*) n FROM defenses WHERE registration_id={rid} AND status='completed'"}[artifact];n=int(query(sql)[0]['n']);validation.append({'scenario_id':s['scenario_id'],'student':s['alias'],'stage':s['stage'],'required_artifact':artifact,'present':bool(n),'valid':bool(n),'notes':'Synthetic fixture; excludes documented enterprise authorization/issuance gaps'})
 csvout(out/'story_validation.csv',['scenario_id','student','stage','required_artifact','present','valid','notes'],validation);assert all(v['valid'] for v in validation)
 from operational_r31_reports import validate_enrichment
 validate_enrichment(out,payload,query,csvout)
 documents=payload['documents'];doccounts=Counter(d['category'] for d in documents);csvout(out/'document_coverage.csv',['document_type','workflow','required_stage','count','scenario_examples'],[{'document_type':k,'workflow':'internal academic','required_stage':'according story','count':v,'scenario_examples':'story manifest'} for k,v in doccounts.items()])
 csvout(out/'edge_cases.csv',['case_id','description','table','primary_key'],[{'case_id':s['scenario_id'],'description':s['stage'],'table':'users','primary_key':s['student_id']} for s in heroes if s['stage'] in ['LATE','OUTLINE_REVISION','CANCELLED','ELIGIBLE']])
 quality=[{'check':v['invariant_id'],'violations':v['violations'],'status':'PASS'} for v in inv];csvout(out/'data_quality_report.csv',['check','violations','status'],quality)
 actor=[]
 for s in heroes:
  for role in ['student','lecturer','secretary','dean','admin','it_admin','enterprise']:actor.append({'actor':role,'workflow':s['type'],'scenario':s['scenario_id'],'read_access':'own/supervised' if role in ['student','lecturer'] else 'scoped academic' if role in ['secretary','dean','admin'] else 'technical only' if role=='it_admin' else 'fail-closed','write_action':s['next_action'] if role=='student' else 'Review supervised academic record' if role=='lecturer' else 'Administrative readiness / scheduling' if role=='secretary' else 'Approve defense / finalize grade' if role=='dean' else 'Manage academic catalog' if role=='admin' else 'NONE','expected_result':'no guessed mapping or global visibility'})
 csvout(out/'actor_coverage.csv',['actor','workflow','scenario','read_access','write_action','expected_result'],actor)
 workflow=[{'workflow':s['type'],'state':s['stage'],'transition':s['next_action'],'scenario_id':s['scenario_id'],'student_alias':s['alias'],'tables':'users/topics/registrations/artifacts','actor':'student/supervisor/academic','covered':'YES','evidence':'story_validation.csv; snapshot coverage, transitions NOT_EXECUTED'} for s in heroes];csvout(out/'workflow_coverage.csv',['workflow','state','transition','scenario_id','student_alias','tables','actor','covered','evidence'],workflow)
 csvout(out/'faculty_scale_ratios.csv',['metric','value'],[{'metric':'students','value':2800},{'metric':'lecturers','value':70},{'metric':'current_registrations','value':398},{'metric':'departments_string_values','value':5},{'metric':'cohort_counts','value':'680/710/700/710'}])
 checksum(out/'checksum.tsv');tuple_=[sha(EVID/'schema/current_schema.sql'),sha(ROOT/'tools/testdata/operational_generator.py'),sha(ROOT/'tools/testdata/operational_profile.json'),20261006,'2026-10-06',sha(EVID/'private/dataset_secrets.json'),sha(EVID/'private/production_opaque_tokens.json'),sha(ROOT/'tools/testdata/offline_business.php'),sha(ROOT/'tools/testdata/operational_validate.py'),sha(ROOT/'tools/testdata/operational_run.py'),sha(EVID/'private/letter_qr.json'),sha(ROOT/'tools/testdata/operational_enrichment.py'),sha(ROOT/'tools/testdata/offline_enrichment.php'),sha(ROOT/'tools/testdata/operational_r31_reports.py'),sha(EVID/'private/credential_test_tokens.json'),sha(EVID/'private/credential_test_signing_seed.hex'),subprocess.check_output(['git','-C',str(ROOT),'rev-parse','HEAD']).decode().strip()]
 manifest={'dataset_id':'OPERATIONAL_FACULTY_V3.1','evidence_class':'E3','evidence_subclass':'E3_SYNTHETIC_OPERATIONAL','schema_authority':'CURRENT_DATABASE_SCHEMA_SNAPSHOT','schema_sha':'NOT_APPLICABLE_DB_SNAPSHOT','schema_sha256':tuple_[0],'generator_sha':subprocess.check_output(['git','-C',str(ROOT),'rev-parse','HEAD']).decode().strip(),'seed':20261006,'as_of':'2026-10-06','table_count':len(names),'fk_count':len(fk),'row_counts':counts,'tiers':Counter(v['tier'] for v in coverage),'input_id':hashlib.sha256(json.dumps(tuple_).encode()).hexdigest(),'edge_cases_required':[s['scenario_id'] for s in heroes if s['stage'] in ['LATE','OUTLINE_REVISION','CANCELLED','ELIGIBLE']],'hero_count':len(heroes),'all_supported_hero_artifacts_valid':True,'external_requests':0,'research_effectiveness':'NOT_MEASURED','generation_clock':'EXPLICIT_TEST_ONLY_NAMESPACE_CLOCK','transitions_execution':'SNAPSHOTS; selected production gates executed, full historical event log NOT_REPRESENTABLE'};(out/'dataset_manifest.json').write_text(json.dumps(manifest,indent=2));print('VALIDATED',json.dumps(manifest));return manifest

def load(label):
 guard();out=EVID/'dataset'/label;payload=json.loads((out/'prepared.json').read_text());meta=json.loads((EVID/'schema/metadata.json').read_text());tables=order_tables(meta)
 assert int(query("SELECT COUNT(*) n FROM users WHERE username NOT LIKE 'SYN-%'")[0]['n'])==0
 assert int(query('SELECT @@FOREIGN_KEY_CHECKS v')[0]['v'])==1
 assert (ROOT/'docs/testdata/OPERATIONAL_WORKFLOW_INVENTORY.md').exists()
 schema=mysql(['--no-data','--skip-comments','--skip-dump-date','--no-tablespaces','--set-gtid-purged=OFF','--column-statistics=0','--skip-add-drop-table',DB],dump=True).decode();assert re.sub(r'\sAUTO_INCREMENT=\d+','',schema)==(EVID/'schema/current_schema.sql').read_text(),'SCHEMA_DRIFT_BEFORE_DELETE'
 # Data reset: operational counters for production-generated fixture IDs are normalized.
 # No column/index/FK definition changes. Exact normalized schema is checked before/after.
 # One transaction: remove every old row child-first, load every generated row parent-first. FK checks always ON.
 sql=b"SET FOREIGN_KEY_CHECKS=1; SET time_zone='+00:00'; SET timestamp=1791244800; START TRANSACTION;\n"+''.join('DELETE FROM `'+t+'`;\n' for t in reversed(tables)).encode()
 for table in tables:
  p=out/'sql'/(table+'.sql')
  if p.exists():sql+=p.read_bytes()
 sql+=b'COMMIT;\n';mysql(['--database='+DB],data=sql)
 # Reset only empty Tier-B runtime tables; never disable FK checks. Counters are not canonical schema definitions.
 counters=[]
 for c in meta['columns']:
  if 'auto_increment' in c.get('EXTRA',''):
   table=c['TABLE_NAME'];col=c['COLUMN_NAME'];maximum=max([int(r.get(col) or 0) for r in payload['rows'].get(table,[])]+[0])
   assert table.replace('_','').isalnum() and col.replace('_','').isalnum()
   counters.append('ALTER TABLE `'+table+'` AUTO_INCREMENT='+str(maximum+1)+';')
 mysql(['--database='+DB],data=('\n'.join(counters)+'\n').encode())
 command(['docker','exec','-i','st-domain-r31','sh','-c','mkdir -p /tmp/td01-r3-artifacts; tar -xf - -C /tmp/td01-r3-artifacts'],(out/'artifacts.tar').read_bytes())
 enriched=enrich({'phase':'before','bindings':payload['enterprise_bindings'],'stories':payload['b2b_replay']})
 (out/'enterprise-replay.json').write_text(json.dumps(enriched,indent=2))
 applied=business({'action':'apply','plans':payload['plans'],'tokens':json.loads((EVID/'private/production_opaque_tokens.json').read_text()),'finalize':payload['finalize'],'letters':payload['letters'],'letter_qr':json.loads((EVID/'private/letter_qr.json').read_text())});(out/'production-gates.json').write_text(json.dumps(applied,indent=2));print('PRODUCTION_GATES',applied)
 credentials=enrich({'phase':'after','stories':payload['b2b_replay']})
 (out/'credential-replay.json').write_text(json.dumps(credentials,indent=2))
 reports(out,payload)
 after=mysql(['--no-data','--skip-comments','--skip-dump-date','--no-tablespaces','--set-gtid-purged=OFF','--column-statistics=0','--skip-add-drop-table',DB],dump=True).decode();assert re.sub(r'\sAUTO_INCREMENT=\d+','',after)==(EVID/'schema/current_schema.sql').read_text(),'SCHEMA_CHANGED_AFTER_LOAD';print('SCHEMA_UNCHANGED; FK_CHECKS_ON; OLD_ROWS_REPLACED')
if __name__=='__main__':
 p=argparse.ArgumentParser();p.add_argument('action',choices=['prepare','load','checksum']);p.add_argument('--label');p.add_argument('--output');a=p.parse_args()
 if a.action=='prepare':prepare(a.label)
 elif a.action=='load':load(a.label)
 else:checksum(a.output)
