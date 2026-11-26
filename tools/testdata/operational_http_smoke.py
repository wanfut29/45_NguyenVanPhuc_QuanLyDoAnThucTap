import sys,json,http.cookiejar,urllib.request,urllib.error,urllib.parse
from pathlib import Path
sys.path.insert(0,'/home/ducph/Projects/Smart-Thesis-td01-r3/tools/testdata')
from runtime import EVID,query
from operational_run import checksum
# No provider requests, JS execution or off-host redirects. Login updates last_login; rebuild follows.
class NoRedirect(urllib.request.HTTPRedirectHandler):
 def redirect_request(self,*args):return None
assert query("SELECT DATABASE() db")[0]['db']=='smart_thesis'
accounts=json.loads((EVID/'private/demo_accounts.json').read_text());checks=[]
for account in accounts:
 if account['role']!='student':continue
 jar=http.cookiejar.CookieJar();client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar),NoRedirect());base='http://127.0.0.1:8091'
 def get(path,data=None):
  try:
   response=client.open(urllib.request.Request(base+path,data=data),timeout=15);return response.status,response.geturl(),response.read().decode(errors='replace')
  except urllib.error.HTTPError as e:return e.code,e.headers.get('Location',''),e.read().decode(errors='replace')
 code,location,body=get('/login.php',urllib.parse.urlencode({'username':account['username'],'password':account['password']}).encode());checks.append({'account':account['username'],'route':'LOGIN','status':code,'pass':code in [302,303] and 'student' in location})
 for path in ['/student/profile.php','/student/my-registration.php','/student/e-profile.php']:
  code,location,body=get(path)
  if code==302 and path=='/student/my-registration.php' and location.endswith('/student/defense-schedule.php'):
   code,location,body=get('/student/defense-schedule.php')
  checks.append({'account':account['username'],'route':path,'status':code,'pass':code==200 and len(body)>500 and 'login.php' not in location and 'Fatal error' not in body})
result={'passed':sum(c['pass'] for c in checks),'total':len(checks),'checks':checks,'external_requests':0,'host':'127.0.0.1:8091','db_writes':'production authentication last_login only; next frozen rebuild clears test mutations'};(EVID/'http-smoke-final.json').write_text(json.dumps(result,indent=2));checksum(EVID/'checksum-after-http-final.tsv');print('LOCAL_HTTP_SMOKE',result['passed'],result['total']);print('FAILURES',[c for c in checks if not c['pass']]);assert result['passed']==result['total']
