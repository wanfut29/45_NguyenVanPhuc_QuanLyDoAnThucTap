"""Owned local runtime utilities. No production target selector."""
from pathlib import Path
import json,subprocess,os,re
ROOT=Path(__file__).resolve().parents[2]
WORK=Path('/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin')
def state():return json.loads((WORK/'private/state.json').read_text())
def call(args,data=None,timeout=180):
 args=list(args)
 if args and args[0]=='docker':args[0]='/usr/bin/docker' # native WSL CLI; never shell wrapper that discards stdin
 r=subprocess.run(args,input=data,capture_output=True,text=True,timeout=timeout)
 return r

def guard():
 s=state();db=s['database']
 if not re.fullmatch(r'st_cert_faculty_twin_(pilot_r2|pilot|mini|full|rebuild|demo|restore)_20261102',db):raise RuntimeError('DB_SCOPE_DENIED')
 for n in [s['web'],s['mysql']]:
  x=call(['docker','inspect',n,'--format','{{index .Config.Labels "smartthesis.twin.run"}}'])
  if x.returncode or x.stdout.strip()!=s['run']:raise RuntimeError('RESOURCE_OWNERSHIP_DENIED')
 r=call(['bash',str(ROOT/'qaqc/tools/db_guard.sh'),'preflight','--db',db,'--host','st-twin-mysql','--allow-host-regex','^st-twin-mysql$','--allow-db-regex','^'+db+'$','--forbid-db','smart_thesis'])
 if r.returncode:raise RuntimeError('DB_GUARD_DENIED')
 return s

def php(action,payload=None,timeout=600):
 s=guard();identity=run_identity(action);request=WORK/'private'/('request_'+action+'_'+__import__('uuid').uuid4().hex+'.json');request.write_text(json.dumps(payload or {},ensure_ascii=False));request.chmod(0o600);r=call(['docker','exec','-u','1000','-e','DB_NAME='+s['database'],'-e','TWIN_PROFILE='+s.get('profile','PILOT'),'-e','LD_PRELOAD=/usr/lib/x86_64-linux-gnu/faketime/libfaketime.so.1','-e','FAKETIME=@2026-11-02 00:00:00 x0.001','-e','FAKETIME_DONT_FAKE_MONOTONIC=1','-e','TZ=UTC','-i','-w','/var/www/src',s['web'],'php','/var/www/tools/faculty_twin/driver.php',action,'/twin/private/'+request.name],None,timeout)
 sensitive=action=='query' and bool(re.search(r'\bSELECT\s+\*',str((payload or {}).get('sql','')),re.I))
 folder=(WORK/'private'/'query_evidence') if sensitive else (WORK/'QA_EVIDENCE'/s['database']);folder.mkdir(exist_ok=True)
 if sensitive:folder.chmod(0o700)
 (folder/(action+'.stderr.log')).write_text(r.stderr)
 identity.update({'exit_code':r.returncode,'finished_at':__import__('datetime').datetime.now(__import__('datetime').timezone.utc).isoformat()});(folder/(action+'.run.json')).write_text(json.dumps(identity,indent=2))
 if r.returncode:raise RuntimeError('PHP_DRIVER_'+action+'_FAILED: '+r.stderr[-1000:])
 (folder/(action+'.stdout.log')).write_text(r.stdout)
 result=json.loads(r.stdout);(folder/(action+'.json')).write_text(json.dumps(result,indent=2,ensure_ascii=False));return result



def run_identity(action):
 import datetime
 git=lambda *args:subprocess.check_output(['git','-C',str(ROOT),*args],text=True).strip()
 files={str(p.relative_to(ROOT)):__import__('hashlib').sha256(p.read_bytes()).hexdigest()for p in sorted((ROOT/'tools/faculty_twin').glob('*'))if p.is_file()}
 return {'action':action,'started_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'app_baseline':'d5c7461a3b6ab012f4cc8f9c4432b6f1304f3890','head':git('rev-parse','HEAD'),'tree':git('rev-parse','HEAD^{tree}'),'src_tree':git('rev-parse','HEAD:src'),'git_status':git('status','--short'),'tool_content_sha256':files,'database':state()['database'],'profile':state().get('profile'),'clock':'Academic unsigned fixture only @2026-11-02 00:00:00 x0.001; SQL fixed timestamp; never cryptographic signing'}
