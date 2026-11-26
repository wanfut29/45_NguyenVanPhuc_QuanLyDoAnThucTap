from runtime import *
import json,sys,hashlib
profile=sys.argv[1]
if profile not in ('PILOT','FACULTY_MINI','FACULTY_FULL'):raise RuntimeError('PROFILE_SCOPE')
p=WORK/'private'/profile
for action,file in [('master','master.json'),('topics','topics.json'),('workflows','registration_plan.json')]:
 result=php(action,json.loads((p/file).read_text()),timeout=1200)
 print(json.dumps({'action':action,'database':state()['database'],'profile':profile,'counts':{k:v for k,v in result.items() if k not in ['events','approved','pending','rejected']},'events':len(result.get('events',[])),'approved':len(result.get('approved',[])),'rejected':len(result.get('rejected',[])),'pending':len(result.get('pending',[]))},ensure_ascii=False),flush=True)
