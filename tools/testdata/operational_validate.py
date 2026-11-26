"""Schema/relationship/story validations. Never generate missing rows here."""
from collections import defaultdict
from datetime import datetime
import re

def validate_rows(rows,meta,stories,plans,docs,final=False):
 checks=[]
 def check(id,ok,notes=''):checks.append({'invariant_id':id,'valid':bool(ok),'violations':0 if ok else 1,'notes':notes})
 users={u['id']:u for u in rows['users']};topics={t['id']:t for t in rows['topics']};regs={r['id']:r for r in rows['registrations']}
 check('POPULATION',sum(u['role']=='student' for u in users.values())==2800 and sum(u['role']=='lecturer' for u in users.values())==70)
 check('SYNTHETIC',all(u['username'].startswith('SYN-') and u['full_name'].startswith('SYN ') and u['email'].endswith('@example.test') for u in users.values()))
 check('NO_VECTORS',all(t.get('description_vector') is None for t in topics.values()))
 check('SOURCE_REG_STATUS',all(r['status'] in ['pending','approved','rejected','cancelled','completed'] for r in regs.values()))
 check('ROLE_OWNERSHIP',all(users[r['student_id']]['role']=='student' and users[r['lecturer_id']]['role']=='lecturer' and topics[r['topic_id']]['lecturer_id']==r['lecturer_id'] for r in regs.values()))
 check('ELIGIBILITY',all(users[r['student_id']]['gpa']>=(2.8 if topics[r['topic_id']]['type']=='thesis' else 2.2) and users[r['student_id']]['conduct_points']>=(80 if topics[r['topic_id']]['type']=='thesis' else 65) for r in regs.values()))
 load=defaultdict(int)
 for reg in regs.values():
  if reg['status'] in ['pending','approved']:load[reg['lecturer_id']]+=1
 # Historical pending finalization snapshots are counted separately before production completion.
 current={s['registration_id'] for s in stories if s['year']==2026 and s['registration_id']}
 cload=defaultdict(int)
 for id in current:
  if regs[id]['status'] in ['pending','approved']:cload[regs[id]['lecturer_id']]+=1
 check('CURRENT_QUOTA',all(n<=users[i]['max_students_quota'] for i,n in cload.items()))
 check('WEEK_RANGE',all(1<=w['week_number']<=15 for w in rows['weekly_reports']))
 check('WEEK_UNIQUE',len({(w['registration_id'],w['week_number']) for w in rows['weekly_reports']})==len(rows['weekly_reports']))
 check('REPORT_AFTER_START',all(w['created_at'][:10]>=regs[w['registration_id']]['start_date'] for w in rows['weekly_reports']))
 check('REGISTER_APPROVE_START',all(r['approved_at'] is None or r['registration_date']<=r['approved_at'] and (r['start_date'] is None or r['approved_at'][:10]<=r['start_date']) for r in regs.values()))
 check('AS_OF_BOUND',all(str(v)[:10]<='2026-10-06' for table in rows.values() for row in table for k,v in row.items() if v and k in ['created_at','submitted_at','registration_date','approved_at','reviewed_at','updated_at']))
 for c in meta['columns']:
  table=c['TABLE_NAME'];col=c['COLUMN_NAME'];enum=re.findall("'([^']*)'",c['COLUMN_TYPE']) if c['DATA_TYPE']=='enum' else []
  if enum:check('ENUM-'+table+'-'+col,all(row.get(col) is None or row[col] in enum for row in rows[table]))
 for fk in meta['fks']:
  parent={v.get(fk['REFERENCED_COLUMN_NAME']) for v in rows[fk['REFERENCED_TABLE_NAME']]}
  check('FK-PURE-'+fk['CONSTRAINT_NAME'],all(v.get(fk['COLUMN_NAME']) is None or v[fk['COLUMN_NAME']] in parent for v in rows[fk['TABLE_NAME']]))
 for plan in plans:
  reg=regs[plan['registration_id']];memberids=[m['lecturer_id'] for m in plan['members']]
  check('DEF-'+str(reg['id']),len(memberids)>=3 and len(set(memberids))==len(memberids) and reg['lecturer_id'] not in memberids and reg['final_submission_status']=='approved' and plan['defense_date'][:10]<='2026-10-06')
 check('DEFENSE_CONFLICTS',len({(p['defense_date'],p['location']) for p in plans})==len(plans))
 reports=defaultdict(list);submissions=defaultdict(list)
 for row in rows['weekly_reports']:reports[row['registration_id']].append(row)
 for row in rows['submissions']:submissions[row['registration_id']].append(row)
 check('ACTIVE_CURRENT_ASOF',all(s['year']!=2026 or s['stage'] not in ['ACTIVE','LATE'] or max(w['created_at'][:10] for w in reports[s['registration_id']])=='2026-10-05' for s in stories))
 check('REPORTS_BEFORE_FINAL',all(not reports[s['registration_id']] or max(w['created_at'] for w in reports[s['registration_id']])<=s['submitted_at'] for s in rows['submissions']))
 for story in stories:
  if not story['hero']:continue
  reg=regs.get(story['registration_id']);stage=story['stage']
  ok=reg is None and stage=='ELIGIBLE' or reg is not None
  if stage in ['ACTIVE','LATE','COMPLETE','GRADED','FINAL_SUBMITTED','READY_DEFENSE']:ok=ok and len(reports[story['registration_id']])>0
  if stage in ['COMPLETE','GRADED','FINAL_SUBMITTED','READY_DEFENSE']:ok=ok and len(submissions[story['registration_id']])>0
  if stage=='COMPLETE':ok=ok and len(reports[story['registration_id']])>=12 and reg['outline_file'] is not None
  check('STORY-'+story['scenario_id'],ok)
 return checks
