"""Bounded local disposable testpack transport; no operational selector."""
import json, os, re, subprocess
from pathlib import Path
from inventory_safety import validate_runtime_config, validate_database_target, SANDBOX_DATABASES
ROOT=Path(__file__).resolve().parents[2]
EVID=Path('/home/ducph/Projects/evidence_DATA_ACCOUNT_TESTPACK_01')
ART=ROOT/'test-artifacts/smart-thesis-testpack-01'
CONFIG=json.loads((EVID/'runtime.json').read_text())
DB=CONFIG.get('db')
ALLOWED=set(SANDBOX_DATABASES)
LABEL='DATA_ACCOUNT_TESTPACK_01'
def run(args,data=None,timeout=300):
 p=subprocess.run(args,input=data,capture_output=True,timeout=timeout)
 if p.returncode:
  dest=EVID/'private/last-command-diagnostics.bin';dest.write_bytes(p.stderr);dest.chmod(0o600)
  raise RuntimeError('TESTPACK_COMMAND_FAILED; private diagnostics suppressed')
 return p.stdout
def verify_docker_engine():
 validate_runtime_config(CONFIG)
 info_engine=json.loads(run(['docker','info','--format','{{json .}}']))
 if info_engine.get('ID')!=CONFIG['engine_id']:raise RuntimeError('DOCKER_ENGINE_CHANGED')
def guard(db=DB):
 validate_database_target(CONFIG,db)
 verify_docker_engine()
 info=json.loads(run(['docker','inspect',CONFIG['mysql']]))[0]
 if info['Config'].get('Labels',{}).get('smart-thesis.testpack')!=LABEL:raise RuntimeError('OWNER_LABEL_MISMATCH')
 nets=info['NetworkSettings']['Networks']
 if set(nets)!={CONFIG['network']}:raise RuntimeError('ISOLATED_NETWORK_REQUIRED')
 net=json.loads(run(['docker','network','inspect',CONFIG['network']]))[0]
 if not net['Internal']:raise RuntimeError('EXTERNAL_NETWORK_FORBIDDEN')
 if db.startswith('st_cert_'):
  run(['bash',str(ROOT/'qaqc/tools/db_guard.sh'),'preflight','--db',db,'--host','127.0.0.1',
   '--allow-host-regex','^127\\.0\\.0\\.1$','--allow-db-regex','^'+re.escape(db)+'$','--forbid-db','smart_thesis'])
def mysql(sql,db=DB):
 guard(db)
 return run(['docker','exec','-i',CONFIG['mysql'],'sh','-c',
  'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql --user=root --default-character-set=utf8mb4 --batch --raw --skip-column-names '+db],sql.encode()).decode()
def php(code,payload=None,db=DB,extra=None):
 guard(db)
 args=['docker','exec','-i','-e','DB_NAME='+db,'-e','DB_DATABASE='+db]
 for k,v in ({'TESTPACK_DATABASES':json.dumps(sorted(ALLOWED))}|(extra or {})).items():args+=['-e',k+'='+str(v)]
 args += [CONFIG['php'],'php','-r',code]
 return run(args,json.dumps(payload).encode() if payload is not None else None)
def query(sql,params=(),db=DB):
 code=r"""require '/var/www/html/config/env.php';
 $db=getenv('DB_NAME'); if (!in_array($db,json_decode(getenv('TESTPACK_DATABASES'),true),true))exit(79);
 try {$p=new PDO('mysql:host=127.0.0.1;dbname='.$db.';charset=utf8mb4',getenv('DB_USER'),getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $in=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
 $s=$p->prepare($in['sql']);$s->execute($in['params']);echo json_encode($s->columnCount()?$s->fetchAll(PDO::FETCH_ASSOC):[],JSON_THROW_ON_ERROR);}
 catch(Throwable $e){fwrite(STDERR,'TESTPACK_SQL_FAILED');exit(80);}"""
 return json.loads(php(code,{'sql':sql,'params':list(params)},db))
