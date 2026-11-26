"""SQL-backed validation of newly represented R3.1 states; no self-certified effectiveness."""
import json

def validate_enrichment(out,payload,query,csvout):
 rows=[]
 for p in payload['b2b_replay']:
  rid=p['registration_id'];n=p['ordinal'];i=query('SELECT * FROM enterprise_internships WHERE registration_id=?',[rid]) if rid else []
  app=query('SELECT id,enterprise_status,status FROM topic_applications WHERE student_id=?',[p['student_id']])
  ok=(not i and not app) if n in [1,12] else (len(app)==1 and not i and app[0]['enterprise_status']=='pending') if n==2 else len(i)==1
  if i:
   iid=i[0]['id'];expected='approved' if n==3 else 'completed' if n==11 else 'ongoing';ok=ok and i[0]['status']==expected
   logs=query('SELECT COUNT(*) n FROM enterprise_weekly_reports WHERE internship_id=?',[iid])[0]['n'];evals=query('SELECT COUNT(*) n FROM enterprise_evaluations WHERE internship_id=?',[iid])[0]['n']
   subs=query('SELECT COUNT(*) n FROM submissions WHERE internship_id=? AND registration_id=?',[iid,rid])[0]['n']
   grades=query('SELECT COUNT(*) n FROM grades WHERE registration_id=?',[rid])[0]['n']
   ok=ok and (int(logs)==(0 if n<=4 else 1 if n==6 else 2)) and (int(evals)==(1 if n>=8 else 0)) and (int(subs)==(1 if n>=7 else 0)) and (int(grades)==(1 if n>=9 else 0))
   if n==11:ok=ok and i[0]['grading_status']=='finalized' and bool(i[0]['is_locked'])
  rows.append({'scenario_id':p['stage'],'registration_id':rid,'valid':bool(ok),'notes':'Production authority/state operations; document snapshots exclude external TSA evidence'})
 csvout(out/'b2b_story_validation.csv',['scenario_id','registration_id','valid','notes'],rows)
 assert len(rows)==12 and all(x['valid'] for x in rows)
 cr=json.loads((out/'credential-replay.json').read_text())['stories'];crrows=[]
 for c in cr:
  persisted=query('SELECT status,snapshot_hash FROM academic_credentials WHERE registration_id=?',[c['registration_id']])
  ok=len(persisted)==1 and persisted[0]['status']==c['status'] and persisted[0]['snapshot_hash']==c['snapshot_hash']
  crrows.append({'scenario_id':c['scenario_id'],'registration_id':c['registration_id'],'status':c['status'],'valid':ok})
 csvout(out/'credential_story_validation.csv',['scenario_id','registration_id','status','valid'],crrows);assert len(crrows)==10 and all(x['valid'] for x in crrows)
 checks=[
 ('LINKED-STUDENT','SELECT COUNT(*) v FROM enterprise_internships i JOIN registrations r ON r.id=i.registration_id JOIN topic_applications a ON a.id=i.application_id JOIN enterprise_topics t ON t.id=a.topic_id WHERE i.student_id<>r.student_id OR i.student_id<>a.student_id OR i.enterprise_id<>t.enterprise_id OR a.status<>\'accepted\' OR a.enterprise_status<>\'approved\''),
 ('LOCKED-EVALUATION','SELECT COUNT(*) v FROM enterprise_internships i WHERE i.is_locked=1 AND NOT EXISTS(SELECT 1 FROM enterprise_evaluations e WHERE e.internship_id=i.id)'),
 ('COMPLETION-ACADEMIC',"SELECT COUNT(*) v FROM enterprise_internships i JOIN registrations r ON r.id=i.registration_id WHERE i.status='completed' AND (r.status<>'completed' OR r.grading_status<>'finalized' OR i.grading_status<>'finalized' OR i.is_locked<>1)"),
 ('CREDENTIAL-SNAPSHOT',"SELECT COUNT(*) v FROM academic_credentials WHERE status IN ('ISSUED','ACTIVE') AND (snapshot IS NULL OR snapshot_hash IS NULL OR signature IS NULL OR issued_at IS NULL OR verification_id IS NULL)"),
 ('CREDENTIAL-TIME',"SELECT COUNT(*) v FROM academic_credentials WHERE (issued_at<confirmed_at OR activated_at<issued_at OR confirmed_at<created_at OR created_at>'2026-10-06 23:59:59')"),
 ('INTERNSHIP-PERIOD',"SELECT COUNT(*) v FROM enterprise_internships WHERE start_date>end_date"),
 ('LOG-TIME',"SELECT COUNT(*) v FROM enterprise_weekly_reports w JOIN enterprise_internships i ON i.id=w.internship_id WHERE DATE(w.created_at)<i.start_date OR DATE(w.created_at)>i.end_date OR w.created_at<i.created_at"),
 ('EVALUATION-TIME',"SELECT COUNT(*) v FROM enterprise_internships i JOIN submissions s ON s.internship_id=i.id WHERE i.signed_at<s.submitted_at"),
 ]
 report=[{'invariant_id':k,'query':sql,'violations':int(query(sql)[0]['v'])} for k,sql in checks];csvout(out/'r31_invariants.csv',['invariant_id','query','violations'],report);assert not any(x['violations'] for x in report)
