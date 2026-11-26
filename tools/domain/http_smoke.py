#!/usr/bin/env python3
"""Local disposable HTTP regression. No browser assets, providers or public RPC."""
import json,urllib.request,urllib.parse,urllib.error,http.cookiejar,subprocess,os,re
if os.environ.get('DOMAIN_HTTP_FIXTURE')!='TEST_DISPOSABLE':raise SystemExit(77)
BASE='http://127.0.0.1:8092/'
results=[]
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs):return None

def request(op,path,post=None):
    req=urllib.request.Request(BASE+path,data=urllib.parse.urlencode(post).encode() if post is not None else None)
    try:
        r=op.open(req,timeout=10);return r.status,r.read().decode('utf-8'),dict(r.headers)
    except urllib.error.HTTPError as e:return e.code,e.read().decode('utf-8'),dict(e.headers)

def record(name,ok,status):results.append({'id':name,'status':'PASS' if ok else 'FAIL','http':status})
def actor(n):
    jar=http.cookiejar.CookieJar();op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar),NoRedirect)
    code,body,_=request(op,'login.php',{'username':'DC_SYN_'+str(n),'password':'DISPOSABLE_TEST_ONLY'})
    record('LOGIN_'+str(n),code==302,code);return op

def check(op,id,path,status,contains=None,forbidden=()):
    code,body,_=request(op,path)
    ok=code==status and (contains is None or contains in body) and all(x not in body for x in forbidden)
    record(id,ok,code)

actors={n:actor(n) for n in [2,3,4,5,6,8,9]}
code="require 'config/db.php'; if(getenv('DOMAIN_TEST_DB_OWNER')!=='TEST_DISPOSABLE'||getenv('DB_NAME')!=='domain_capability_fixture')exit(77);echo json_encode(['internship_id'=>$conn->query('SELECT id FROM enterprise_internships WHERE registration_id=880011')->fetchColumn(),'token'=>$conn->query('SELECT verification_id FROM academic_credentials WHERE registration_id=880011')->fetchColumn()]);"
r=subprocess.run(['docker','exec','-w','/var/www/html','st-domain-repair-01','php','-r',code],text=True,capture_output=True,check=True)
fixture=json.loads(r.stdout);iid=str(fixture['internship_id'])
check(actors[3],'OWN_PROFILE_CLIENT_ID_IGNORED','enterprise/profile.php?enterprise_id=880052',200,'DC_COMPANY_A',('DC_COMPANY_B',))
check(actors[4],'OTHER_ENTERPRISE_OWN_PROFILE','enterprise/profile.php',200,'DC_COMPANY_B',('DC_COMPANY_A',))
check(actors[3],'OWN_DASHBOARD','enterprise/dashboard.php',200,'DC_COMPANY_A',('DC_COMPANY_B',))
check(actors[3],'OWN_LOGBOOK','enterprise/intern-logbooks.php?student_id=880005',200,'EDITED PERSONAL ONLY')
check(actors[4],'CROSS_LOGBOOK_DENIED','enterprise/intern-logbooks.php?student_id=880005',403,None,('EDITED PERSONAL ONLY',))
check(actors[5],'COMPLETED_STUDENT_LOGBOOK','student/logbook.php',200,'Synthetic opportunity A')
check(actors[3],'OWN_APPLICATION','enterprise/applications.php',200,'EDITED PERSONAL ONLY')
check(actors[4],'NO_GLOBAL_STUDENT','enterprise/applications.php',200,None,('EDITED PERSONAL ONLY',))
check(actors[3],'OWN_EVALUATION_PRINT','enterprise/print-evaluation.php?id='+iid+'&enterprise_id=880052',200,'DC_PRIVATE_EVALUATION_A')
check(actors[4],'CROSS_EVALUATION_PRINT_DENIED','enterprise/print-evaluation.php?id='+iid+'&enterprise_id=880051',403,None,('DC_PRIVATE_EVALUATION_A','EDITED PERSONAL ONLY'))
check(actors[4],'CROSS_EVALUATION_FORM_DENIED','enterprise/evaluate.php?action=form&id='+iid,403,None,('DC_PRIVATE_EVALUATION_A',))
check(actors[5],'OWNER_EPROFILE_PERSISTED_LIFECYCLE','student/e-profile.php',200,'data-lifecycle="ACTIVE"')
check(actors[5],'OWNER_EPROFILE_PRINT_PERSISTED_LIFECYCLE','student/e-profile-print.php',200,'data-lifecycle="ACTIVE"')
check(actors[5],'OWNER_CREDENTIAL','student/academic-credential.php',200,'ACTIVE')
check(actors[6],'CROSS_STUDENT_QUERY_NO_GRANT','student/academic-credential.php?student_id=880005',200,None,('Synthetic internship',))
check(actors[2],'LECTURER_SAME_ACADEMIC_STORY','lecturer/grading_form.php?reg_id=880011',200,'EDITED PERSONAL ONLY')
check(actors[8],'SECRETARY_SAME_CREDENTIAL','admin/academic-credentials.php?registration_id=880011',200,'ACTIVE')
check(actors[9],'DEAN_SAME_CREDENTIAL','admin/academic-credentials.php?registration_id=880011',200,'ACTIVE')
check(actors[5],'STUDENT_CANNOT_ADMIN','admin/academic-credentials.php?registration_id=880011',403)
check(actors[3],'LEGACY_AI_TALENT_STILL_CLOSED','enterprise/talent-hunter.php',403)
public=urllib.request.build_opener(NoRedirect)
check(public,'PUBLIC_ACTIVE_VERIFICATION','verify-academic-credential.php?token='+fixture['token'],200,'ACTIVE',('final_score','Synthetic internship','EDITED PERSONAL ONLY','880005','880011'))
check(public,'INVALID_PUBLIC_TOKEN','verify-academic-credential.php?token=880005',404)
code,body,_=request(actors[3],'api/enterprise/profile.php',{'enterprise_id':'880052','action':'update_profile','name':'FORGED','csrf_token':'invalid'})
record('INVALID_CSRF_DENIED',code==403,code)
summary={'passed':sum(x['status']=='PASS' for x in results),'total':len(results),'results':results,'external_requests':0,'fixture':'domain_capability_fixture'}
print(json.dumps(summary,indent=2));raise SystemExit(0 if summary['passed']==summary['total'] else 1)
