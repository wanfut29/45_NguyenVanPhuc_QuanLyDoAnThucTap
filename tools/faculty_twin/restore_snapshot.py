from runtime import *
import json
s=guard();r=call(['docker','exec','-u','1000','-e','DB_NAME='+s['database'],s['web'],'php','/var/www/tools/faculty_twin/restore.php'],timeout=300)
f=WORK/'QA_EVIDENCE'/s['database'];f.mkdir(exist_ok=True);(f/'restore.stdout.log').write_text(r.stdout);(f/'restore.stderr.log').write_text(r.stderr);assert r.returncode==0,r.stderr[-500:];d=json.loads(r.stdout);(f/'restore.json').write_text(json.dumps(d,indent=2));print(json.dumps(d))
