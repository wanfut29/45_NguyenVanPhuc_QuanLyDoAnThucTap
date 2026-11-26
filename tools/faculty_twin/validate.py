"""Execute schema-backed quality checks in the owned dataset DB."""
from runtime import *
import csv,json,hashlib,collections

def csvout(path,fields,rows):
 with Path(path).open('w',newline='')as f:w=csv.DictWriter(f,fieldnames=fields);w.writeheader();w.writerows(rows)
def query(sql):return php('query',{'sql':sql})
def run():
 s=state();out=WORK/'DATA_VALIDATION'/s['database'];out.mkdir(exist_ok=True);inv=php('inventory');tables=[x['TABLE_NAME']for x in inv['tables']];counts={x['t']:int(x['n'])for x in query(' UNION ALL '.join("SELECT '"+t+"' t,COUNT(*) n FROM `"+t+'`'for t in tables))}
 normalized={k:__import__('re').sub(r' AUTO_INCREMENT=\d+','',v)for k,v in inv['ddl'].items()};schemahash=hashlib.sha256(json.dumps(normalized,sort_keys=True).encode()).hexdigest();(out/'schema_snapshot.json').write_text(json.dumps(inv,indent=2));csvout(out/'table_inventory.csv',['table','engine','domain'],[dict(table=x['TABLE_NAME'],engine=x['ENGINE'],domain='Academic/Support')for x in inv['tables']])
 groups=collections.defaultdict(list)
 for f in inv['fks']:groups[(f['TABLE_NAME'],f['CONSTRAINT_NAME'])].append(f)
 fks=[]
 for(child,name),fs in groups.items():
  parent=fs[0]['REFERENCED_TABLE_NAME'];join=' AND '.join('c.`'+f['COLUMN_NAME']+'`=p.`'+f['REFERENCED_COLUMN_NAME']+'`'for f in fs);nonnull=' AND '.join('c.`'+f['COLUMN_NAME']+'` IS NOT NULL'for f in fs);sql='SELECT COUNT(*) n FROM `'+child+'` c LEFT JOIN `'+parent+'` p ON '+join+' WHERE '+nonnull+' AND p.`'+fs[0]['REFERENCED_COLUMN_NAME']+'` IS NULL';n=int(query(sql)[0]['n']);fks.append(dict(constraint=name,child_table=child,parent_table=parent,orphans=n,query=sql))
 csvout(out/'fk_check.csv',['constraint','child_table','parent_table','orphans','query'],fks)
 specs=[('ROLE-STUDENT','Registration actor is student','Registration/Application/RegisterTopic.php',"SELECT COUNT(*) n FROM registrations r JOIN users u ON u.id=r.student_id WHERE u.role<>'student'"),('LECTURER-OWNER','Assigned supervisor matches topic','Registration/Application/ApproveRegistration.php',"SELECT COUNT(*) n FROM registrations r JOIN topics t ON t.id=r.topic_id JOIN users u ON u.id=r.lecturer_id WHERE r.lecturer_id<>t.lecturer_id OR u.role<>'lecturer'"),('CAPACITY','Approved slots within topic capacity','Registration/Application/ApproveRegistration.php',"SELECT COUNT(*) n FROM (SELECT t.id FROM topics t JOIN registrations r ON r.topic_id=t.id AND r.status='approved' GROUP BY t.id,t.max_slots HAVING COUNT(*)>t.max_slots)x"),('QUOTA','Approved supervision within actual source quota','Academic/Domain/LecturerProfile.php',"SELECT COUNT(*) n FROM (SELECT u.id FROM users u JOIN registrations r ON r.lecturer_id=u.id AND r.status='approved' GROUP BY u.id,u.max_students_quota HAVING COUNT(*)>u.max_students_quota)x"),('CHRONOLOGY','Registration precedes approval','Registration/Domain/Registration.php',"SELECT COUNT(*) n FROM registrations WHERE approved_at<registration_date"),('WEEK-CHRONOLOGY','Weekly report is not earlier than project start','Submission/Application/SubmitWeeklyReport.php',"SELECT COUNT(*) n FROM weekly_reports w JOIN registrations r ON r.id=w.registration_id WHERE w.created_at<r.approved_at"),('ROUND-LINK','Registered cases have an explicit verified period','Evaluation/Application/BindDefenseAcademicPeriod.php',"SELECT COUNT(*) n FROM registrations r WHERE r.round_id IS NULL"),('WEEK-RANGE','Week values 1..15','Submission/Domain/WeeklyReport.php',"SELECT COUNT(*) n FROM weekly_reports WHERE week_number<1 OR week_number>15"),('WEEK-UNIQUE','No duplicate registration/week','Submission/Application/SubmitWeeklyReport.php',"SELECT COUNT(*) n FROM (SELECT registration_id,week_number FROM weekly_reports GROUP BY registration_id,week_number HAVING COUNT(*)>1)x"),('RESERVED-EMAIL','No routable personal emails','factory.py',"SELECT COUNT(*) n FROM users WHERE email NOT LIKE '%@example.test'"),('NO-FABRICATED-COMPLETION','No direct/fake academic completion','Evaluation/Domain/GradingPolicyResolver.php',"SELECT (SELECT COUNT(*) FROM registrations WHERE status='completed' OR grading_status='finalized')+(SELECT COUNT(*) FROM grades WHERE final_score IS NOT NULL)+(SELECT COUNT(*) FROM academic_credentials) n"),('NULL-INTEGRITY','Pending scan is not reported as zero/clean','Submission/Infrastructure/OutlineIntegrityScan.php',"SELECT COUNT(*) n FROM registrations WHERE outline_file IS NOT NULL AND ((plagiarism_status='pending' AND plagiarism_score IS NOT NULL) OR (plagiarism_status IN ('passed','failed') AND plagiarism_score IS NULL))"),('BCRYPT','Actual bcrypt hashes for local accounts','Shared/Infrastructure/Security/PasswordHasher.php',"SELECT COUNT(*) n FROM users WHERE password NOT LIKE '$2y$%'"),('DRAFT-NOT-OFFICIAL','Assessment drafts never become official totals','Evaluation/Application/UnifiedGradingWorkflow.php',"SELECT COUNT(*) n FROM academic_assessment_records WHERE kind='UNIFIED_GRADING_DRAFT' AND (JSON_UNQUOTE(JSON_EXTRACT(content,'$.workflow_state'))<>'DRAFT' OR JSON_EXTRACT(content,'$.total')<>'null')")]
 invariants=[]
 for key,desc,source,sql in specs:invariants.append(dict(invariant_id=key,description=desc,source_ref='src/modules/'+source if not source.endswith('.py')else'tools/faculty_twin/'+source,query=sql,violations=int(query(sql)[0]['n'])))
 csvout(out/'invariants.csv',['invariant_id','description','source_ref','query','violations'],invariants)
 zero_reasons={
 'academic_credentials':'AcademicCredential issuance requires finalized eligible academic facts; official grading is POLICY_PENDING.', 'grades':'Official grading resolver is POLICY_PENDING; actual attempts deny, neutral drafts live in academic_assessment_records.',
 'submissions':'Final thesis requires approved outline; current production receipt pipeline returns INTEGRITY_PENDING and ReviewOutline denies approval.',
 'tsa_records':'No eligible finalized fact in accepted dataset; no fabricated timestamp issuance.',
 'document_signatures':'No qualifying issued document and authenticated institutional signer; only separate local cryptographic contract tests permitted.',
 'code_fingerprints':'Source-code scanning is downstream of final upload, blocked by outline integrity gate.',
 'copyright_ledger':'Notarization is downstream of final upload; no direct ledger insert.',
 'defenses':'Scheduling requires eligible final dossier; outline/final-submission gates have not passed.',
 'defense_schedules':'No scheduled defense produced by actual eligible dossier workflow.',
 'defense_council_members':'No legitimate defense assignment from a qualified dossier yet.',
 'council_assignments':'No qualified defense cases to allocate; no phantom assignments.',
 'enterprise_evaluations':'Enterprise evaluation requires an ongoing linked internship and submitted final report; not directly seeded.',
 'password_resets':'No real reset request/notification dispatch was simulated; recovery tokens are not seeded.',
 'security_vault_logs':'No actual guarded security-vault operation with qualifying data; never copy personal rows.',
 'plagiarism_scans':'No legacy scanner execution yielding a verified scan event; pending receipt is not a scan result.',
 'background_jobs':'No enabled production async worker; cannot fabricate completed external-provider jobs.',
 'jobs':'No real scheduled handler event emitted for this dataset; external dispatch disabled.',
 'research_achievements':'No reviewed publication/achievement workflow; Crossref references are not student achievements.',
 'internship_placements':'Legacy placement table is not used as a duplicate of canonical enterprise_internships.',
 'exit_interviews':'No completed/revoked internship exit event has occurred in this pilot.',
 'grade_appeals':'No official finalized grade exists to appeal.',
 }
 coverage=[]
 for t in tables:
  reason=zero_reasons.get(t,'No '+t+' creation operation was executed in this bounded stage; pending persona/workflow coverage, not a claimed passed module.') if counts[t]==0 else ''
  tier='C'if counts[t]==0 else'A'if t in ['users','enterprises','skills','user_skills']else'B'
  coverage.append(dict(table=t,tier=tier,rows=counts[t],rule_id=''if tier=='C'else('MASTER-IMPORT-ROLE-POLICY'if tier=='A'else'ACTUAL-PRODUCTION-WORKFLOW'),justification=reason,domain='Academic/Support',owner_role='source-specific',create_operation='controlled master import'if tier=='A'else'production service/use case'if tier=='B'else'NOT_EXECUTED',state_machine='Current source enum/use case',population_strategy=tier,expected_rows='Observed; no arbitrary target',validation='fk_check.csv + invariants.csv',test_coverage='recorded CLI and browser evidence; empty modules not covered'))
 csvout(out/'table_coverage.csv',list(coverage[0]),coverage);csvout(out/'SCHEMA_COVERAGE_MATRIX.csv',list(coverage[0]),coverage)
 required_edges=['D02-NULL-SCAN','CROSS-STUDENT-DENIED','CROSS-LECTURER-DENIED','POLICY-PENDING-DENIED'];csvout(out/'edge_cases.csv',['case_id'],[{'case_id':x}for x in required_edges])
 failed=[x for x in invariants if x['violations']] + [x for x in fks if x['orphans']]
 manifest={'evidence_class':'E3','schema_sha':schemahash,'schema_sha256':schemahash,'generator_sha':subprocess.check_output(['git','-C',str(ROOT),'rev-parse','HEAD'],text=True).strip(),'seed':20261102,'as_of':'2026-11-02','table_count':len(tables),'fk_count':len(groups),'edge_cases_required':required_edges,'profile':s.get('profile'),'counts':counts,'rows_total':sum(counts.values()),'critical_invariants_pass':not failed,'failed_checks':failed,'populated':sum(x>0 for x in counts.values()),'intentionally_empty':sum(x==0 for x in counts.values()),'official_workflow_limits':['OUTLINE_INTEGRITY_PENDING','GRADING_POLICY_PENDING']}
 (out/'dataset_manifest.json').write_text(json.dumps(manifest,indent=2));print(json.dumps({k:v for k,v in manifest.items()if k not in['counts','failed_checks']},ensure_ascii=False));print(json.dumps({'failed_checks':failed},ensure_ascii=False))
 return manifest
if __name__=='__main__':raise SystemExit(0 if run()['critical_invariants_pass']else 1)
