#!/usr/bin/env python3
"""HTTP regression pinned to disposable R3.1 runtime; no provider or grade writes."""
import os,sys,json,re,urllib.request,urllib.parse,urllib.error,http.cookiejar
from pathlib import Path
if os.environ.get('DOMAIN_HTTP_FIXTURE')!='TEST_DISPOSABLE':raise SystemExit(77)
ROOT=Path(__file__).resolve().parents[2]
sys.path.insert(0,str(ROOT/'tools/testdata'))
from runtime import query,EVID
password=json.loads((EVID/'private/dataset_secrets.json').read_text())['student']['plaintext']
BASE='http://127.0.0.1:8093/';results=[]
class NoRedirect(urllib.request.HTTPRedirectHandler):
 def redirect_request(self,*args,**kwargs):return None
def request(op,path,post=None):
 req=urllib.request.Request(BASE+path,data=urllib.parse.urlencode(post).encode() if post is not None else None)
 try:
  with op.open(req,timeout=15) as r:return r.status,r.read().decode(),dict(r.headers)
 except urllib.error.HTTPError as e:return e.code,e.read().decode(),dict(e.headers)
def record(name,ok,status):results.append({'id':name,'status':'PASS' if ok else 'FAIL','http':status})
def login(username):
 op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()),NoRedirect)
 c,b,h=request(op,'login.php',{'username':username,'password':password});record('LOGIN_'+username,c==302,c);return op
before=query("SELECT r.id,r.status,r.outline_status,r.final_submission_status,r.grading_status,g.* FROM registrations r JOIN users u ON u.id=r.student_id LEFT JOIN grades g ON g.registration_id=r.id WHERE u.username='SYN-STU-0001'")
student=login('SYN-STU-0001')
c,b,h=request(student,'student/results.php');record('MISSING_PROGRESS_IS_UNAVAILABLE',c==200 and 'Chưa có dữ liệu' in b and not re.search(r'Tiến độ \(Pre-defense\).*?0\.0</span>',b,re.S),c)
record('ACTUAL_FINAL_SCORE',c==200 and '6.6' in b,c)
c,b,h=request(student,'student/dashboard.php');record('FINALIZED_DASHBOARD_SCORE',c==200 and '6.6' in b and 'Điểm cuối cùng' in b and 'chờ đợi những điểm số cuối cùng' not in b,c)
for field,expected in [('supervisor_score','6.6'),('examiner_score','6.6'),('council_score','Chưa có dữ liệu')]:
 match=re.search(r'<p data-score-kind="'+field+r'"[^>]*>(.*?)</p>',b,re.S)
 record('DASHBOARD_COMPONENT_'+field,c==200 and match is not None and match[1].strip()==expected,c)

c,b,h=request(student,'student/final-submission.php');record('COMPLETED_OWNER_READONLY',c==200 and 'data-submission-readonly="true"' in b and 'name="final_zip"' not in b and 'Bạn cần được Giảng viên duyệt Đề cương' not in b,c)
c,b,h=request(student,'student/appeal_grade.php');m=re.search(r'name="csrf_token" value="([a-f0-9]{64})"',b)
record('CSRF_REAL_SESSION_TOKEN',c==200 and m is not None,c)
if m:
 c,b,h=request(student,'student/final-submission.php',{'submit_final':'1','csrf_token':m[1]});record('COMPLETED_VALID_CSRF_POST_DENIED',c==409,c)
c,b,h=request(student,'student/final-submission.php',{'submit_final':'1','csrf_token':'invalid'});record('INVALID_CSRF_STILL_DENIED',c==403,c)
b2b=login('SYN-STU-1641');c,b,h=request(b2b,'student/final-submission.php');record('COMPLETED_B2B_READONLY',c==200 and 'data-submission-readonly="true"' in b and 'name="final_zip"' not in b,c)
c,b,h=request(b2b,'student/dashboard.php');match=re.search(r'<p data-score-kind="council_score"[^>]*>(.*?)</p>',b,re.S);record('INTERNSHIP_COUNCIL_NOT_APPLICABLE',c==200 and match is not None and match[1].strip()=='Không áp dụng',c)

active=query("SELECT u.username FROM registrations r JOIN users u ON u.id=r.student_id WHERE r.status='approved' AND r.outline_status<>'approved' AND r.final_submission_status<>'approved' AND COALESCE(r.eligible_for_defense,0)=0 AND NOT EXISTS(SELECT 1 FROM defenses d WHERE d.registration_id=r.id AND d.deleted_at IS NULL) ORDER BY r.id LIMIT 1")
if active:
 op=login(active[0]['username']);c,b,h=request(op,'student/final-submission.php');record('UNAPPROVED_OUTLINE_STILL_DENIED',c==302 and h.get('Location','').endswith('my-registration.php'),c)
else:record('UNAPPROVED_OUTLINE_FIXTURE_PRESENT',False,0)
after=query("SELECT r.id,r.status,r.outline_status,r.final_submission_status,r.grading_status,g.* FROM registrations r JOIN users u ON u.id=r.student_id LEFT JOIN grades g ON g.registration_id=r.id WHERE u.username='SYN-STU-0001'")
record('ACADEMIC_RECORD_UNCHANGED',before==after,0)
report={'passed':sum(r['status']=='PASS' for r in results),'total':len(results),'results':results,'external_requests':0,'database':'st_cert_domain_r31'}
print(json.dumps(report,indent=2));raise SystemExit(0 if report['passed']==report['total'] else 1)
