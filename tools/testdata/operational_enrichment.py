"""R3.1 bounded extension: plans only; authoritative new states replay production services."""
def extend(rows,stories,plans,docs):
 heroes=sorted((s for s in stories if s['hero'] and s['type']=='internship'),key=lambda s:s['scenario_id'])
 stages=['STARTING','AWAITING_ENTERPRISE','ASSIGNED','ACTIVE','WITH_LOGS','MISSING_LOG','FINAL_SUBMITTED','ENTERPRISE_EVALUATED','ACADEMIC_EVALUATED','AWAITING_FINALIZATION','COMPLETED_LOCKED','CANCELLED']
 ids={s['registration_id'] for s in heroes if s['registration_id'] is not None}
 users=sorted((u for u in rows['users'] if u['role']=='enterprise'),key=lambda u:u['id'])
 companies=sorted(rows['enterprises'],key=lambda e:e['id'])
 assert len(users)==len(companies)==35
 # Pairing is an explicit synthetic generation plan, never ID/email inference on existing rows.
 bindings=[{'account_id':u['id'],'enterprise_id':e['id']} for u,e in zip(users,companies) if e['status']=='active']
 offers=sorted((t for t in rows['enterprise_topics'] if t['status']=='active' and t['audit_status']=='approved' and t['enterprise_id'] in {e['id'] for e in companies if e['status']=='active'}),key=lambda t:t['id'])
 owner={b['enterprise_id']:b['account_id'] for b in bindings}
 rows['topic_applications']=[a for a in rows['topic_applications'] if a['student_id'] not in {s['student_id'] for s in heroes}]
 rows['grades']=[g for g in rows['grades'] if g['registration_id'] not in ids]
 rows['submissions']=[s for s in rows['submissions'] if s['registration_id'] not in ids]
 rm={r['id']:r for r in rows['registrations']}; replay=[]
 for n,(s,stage) in enumerate(zip(heroes,stages),1):
  s['b2b_stage']=stage;s['system_gaps']=[]
  if s['registration_id'] is not None:
   r=rm[s['registration_id']];r['final_submission_status']='none';r['grading_status']='pending';r['post_defense_status']='not_required'
  offer=offers[(n-1)%len(offers)]
  p={'ordinal':n,'stage':stage,'student_id':s['student_id'],'registration_id':s['registration_id'],'lecturer_id':s['supervisor_id'],'offer_id':offer['id'],'enterprise_actor_id':owner[offer['enterprise_id']]}
  if 7<=n<=11:
   path='/tmp/td01-r3-artifacts/td01_r31_internship_'+str(s['registration_id'])+'.zip'
   docs.append({'path':path,'title':'Synthetic B2B internship final dossier','category':'internship_final','registration_id':s['registration_id']});p['final_path']=path
  replay.append(p)
 return bindings,replay,[p for p in plans if p['registration_id'] not in ids]
