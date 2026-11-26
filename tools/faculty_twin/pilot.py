from runtime import *
import json
p=WORK/'private/PILOT'
for action,file in [('master','master.json'),('topics','topics.json'),('workflows','registration_plan.json')]:
 result=php(action,json.loads((p/file).read_text()))
 print(json.dumps({'action':action,'result':{k:v for k,v in result.items() if k not in ['events','approved']},'events':len(result.get('events',[])),'approved':len(result.get('approved',[]))},ensure_ascii=False))
