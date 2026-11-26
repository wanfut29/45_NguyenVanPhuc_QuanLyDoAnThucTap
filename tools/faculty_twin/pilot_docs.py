from runtime import *
import json
p=WORK/'private'/state().get('profile','PILOT')
x=php('documents',json.loads((p/'document_plan.json').read_text()),timeout=600)
by={}
for e in x['events']:
 z=by.setdefault(e['operation'],{'ok':0,'failed':0});z['ok' if e['result']['ok'] else 'failed']+=1
print(json.dumps(by,ensure_ascii=False))
a=json.loads((WORK/'private'/('approved_'+state()['database']+'.json')).read_text());n=php('negatives',{'approved':a,'other_student':1039,'other_lecturer':107});print(json.dumps({'negative_cases':len(n['events']),'all_denied':all(not x['result']['ok']for x in n['events']),'protected_counts_unchanged':n['academic_completion_not_manufactured']}))
