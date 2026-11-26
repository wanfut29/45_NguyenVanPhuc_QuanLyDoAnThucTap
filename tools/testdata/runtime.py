"""Exact, operator-approved local TD01 runtime. No generic DB selector."""
import hashlib
import json
import os
from pathlib import Path
import subprocess

ROOT = Path(__file__).resolve().parents[2]
EVID = Path('/home/ducph/Projects/evidence_DOMAIN_CAPABILITY_REPAIR_01/r31')
DB = 'st_cert_domain_r31'
HOST = 'mysql'
USER = 'thesis_user'
PORT = 3306

def command(args, data=None, timeout=300):
    p = subprocess.run(args, input=data, capture_output=True, timeout=timeout)
    if p.returncode:
        dest=EVID/'private/last_diagnostics.bin'
        fd=os.open(dest,os.O_WRONLY|os.O_CREAT|os.O_TRUNC,0o600)
        with os.fdopen(fd,'wb') as f:f.write(p.stderr)
        raise RuntimeError('LOCAL_COMMAND_FAILED (private diagnostics suppressed)')
    return p.stdout

def guard():
    args = ['bash', str(ROOT/'qaqc/tools/db_guard.sh'), 'preflight', '--db', DB,
            '--host', HOST, '--allow-host-regex', '^mysql$', '--allow-db-regex', '^st_cert_domain_r31$',
            '--forbid-db', 'smart_thesis', '--operator-approved-db', DB]
    p = subprocess.run(args, capture_output=True, text=True)
    if p.returncode: raise RuntimeError('DB_ISOLATION_PREFLIGHT_FAILED')

BOOT = r"""
require '/var/www/html/vendor/autoload.php';
require '/var/www/html/config/env.php';
$c='SmartThesis\\Shared\\Infrastructure\\Configuration\\Env';
$host=$c::getString('DB_HOST','mysql'); $port=$c::getInt('DB_PORT',3306);
$name=$c::getString('DB_NAME',$c::getString('DB_DATABASE','smart_thesis'));
$user=$c::getString('DB_USER',$c::getString('DB_USERNAME','root'));
if ($host!=='mysql'||$port!==3306||$name!=='st_cert_domain_r31'||$user!=='thesis_user'||$c::isProduction()) {exit(79);}
$pass=$c::getString('DB_PASSWORD',$c::getString('DB_PASS',''));
"""

def query(sql, params=()):
    guard()
    code = BOOT + r"""
try {
 $pdo=new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $r=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
 $s=$pdo->prepare($r['sql']);$s->execute($r['params']);
 echo json_encode($s->columnCount() ? $s->fetchAll(PDO::FETCH_ASSOC) : [],JSON_THROW_ON_ERROR);
} catch(Throwable $e) {fwrite(STDERR,"TD01_DATABASE_OPERATION_FAILED\n");exit(80);}
"""
    return json.loads(command(['docker','exec','-i','st-domain-r31','php','-r',code],
                             json.dumps({'sql':sql,'params':list(params)}).encode()))

def defaults_file():
    private=EVID/'private';private.mkdir(exist_ok=True);private.chmod(0o700)
    path=private/'mysql-client.cnf'
    if not path.exists():
        raw=command(['docker','exec','st-domain-r31','php','-r',BOOT+'echo json_encode([$user,$pass],JSON_THROW_ON_ERROR);'])
        user, password=json.loads(raw)
        def quote(v):return '"'+v.replace('\\','\\\\').replace('"','\\"').replace('\n','\\n').replace('\r','\\r')+'"'
        fd=os.open(path,os.O_WRONLY|os.O_CREAT|os.O_EXCL,0o600)
        with os.fdopen(fd,'w') as f:f.write('[client]\nuser='+quote(user)+'\npassword='+quote(password)+'\n')
    if path.stat().st_mode & 0o077:raise RuntimeError('PRIVATE_CLIENT_CONFIG_REQUIRED')
    return path

def mysql(args, dump=False, data=None):
    guard()
    path=defaults_file()
    command(['docker','exec','-i','smart_mysql','sh','-c','umask 077; cat > /tmp/domain-r31-client.cnf'],path.read_bytes())
    argv=['docker','exec','-i','smart_mysql','mysqldump' if dump else 'mysql',
          '--defaults-file=/tmp/domain-r31-client.cnf','--no-login-paths','--protocol=TCP',
          '--host='+HOST,'--port='+str(PORT),'--default-character-set=utf8mb4'] + args
    return command(argv, data=data)

def sha(path):return hashlib.sha256(Path(path).read_bytes()).hexdigest()
