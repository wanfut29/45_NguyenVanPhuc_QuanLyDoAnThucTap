"""Fresh fixed-namespace local lab only. Refuses an existing workspace/resources."""
import pathlib,subprocess,json,os,secrets,hashlib,shutil,time,datetime
R=pathlib.Path('/home/wann/Projects/Smart-Thesis-faculty-digital-twin-dev');W=pathlib.Path('/home/wann/Projects/Smart-Thesis-Faculty-Digital-Twin');W.mkdir(exist_ok=False)
for n in ['DOCUMENT_COLLECTION','KNOWLEDGE_CORPUS','PERSONA_FACTORY','WORKFLOW_SIMULATOR','PKI_TEST_CONFIGURATION','AI_EVALUATION','DATA_VALIDATION','QA_EVIDENCE','private']:(W/n).mkdir()
os.chmod(W/'private',0o700)
P=R/'tools/faculty_twin'
head=subprocess.check_output(['git','-C',str(R),'rev-parse','HEAD'],text=True).strip();assert subprocess.check_output(['git','-C',str(R),'rev-parse','HEAD:src'],text=True).strip()==subprocess.check_output(['git','-C',str(R),'rev-parse','d5c7461:src'],text=True).strip()
check={'task':'Faculty Digital Twin','date':'2026-11-02','source_head':head,'worktree':str(R),'dataset_workspace':str(W),'schema_change':'FORBIDDEN','profiles':{'PILOT':40,'FACULTY_MINI':300,'FACULTY_FULL':1450},'operator_authorization':'User attachment explicitly requests separate worktree, disposable DB and populated local synthetic data','scope':['tools/faculty_twin/**','External dataset workspace','Owned containers/databases/files only'],'canonical_and_shared_db':'NO_WRITES','source_invariants':['Academic Core authoritative; AI advisory; Trust post-fact','No direct inserted completed academic state','No policy bypass to obtain finalization','No real accounts/keys/PII/notifications','Natural local labels with provenance in restricted sidecar','Critical invariant failures stop scale advancement'],'skills_loaded':['mandatory seven core','st-test-data','academic-core','academic-intelligence','trust-blockchain','academic-ip','research-integrity','php-backend','database-schema','qa-regression','ui-ux','ai-ml'],'inspection_findings':['Older generator seeds authoritative outcomes; not reused','Current grading resolver always POLICY_PENDING','LocalStorageAdapter available for real local file lifecycle','Existing multi-role QA framework available at separate frozen QA commit'],'plan':['Provision isolated runtime and measure schema','Implement deterministic persona/document factories','Exercise production use cases with persisted state checks','Run pilot quality/auth/UI/AI/Trust gates','Advance only after critical invariants pass; preserve unavailable workflows as BLOCKED','Capture full QA and independent rebuild proof','Archive and export sanitized evidence to Windows']}
(W/'QA_EVIDENCE/PRE_CODE_CHECKLIST.json').write_text(json.dumps(check,indent=2))
# Reuse dependencies only as a cache for the same Composer lock, then verify via Composer.
old=pathlib.Path('/home/wann/Projects/Smart-Thesis-ai-trust-p1-remediation/src')
assert hashlib.sha256((old/'composer.lock').read_bytes()).digest()==hashlib.sha256((R/'src/composer.lock').read_bytes()).digest()

if not (R/'src/vendor').exists():shutil.copytree(old/'vendor',R/'src/vendor')
run='20261102';st={'run':run,'worktree':str(R),'workspace':str(W),'network':'st-twin-net-'+run,'mysql':'st-twin-db-'+run,'web':'st-twin-web-'+run,'database':'st_cert_faculty_twin_pilot_20261102','db_user':'twin_app','root_password':secrets.token_urlsafe(32),'db_password':secrets.token_urlsafe(32),'local_login_password':secrets.token_urlsafe(22),'salt':secrets.token_hex(32)}
(W/'private/state.json').write_text(json.dumps(st,indent=2));os.chmod(W/'private/state.json',0o600)
def cmd(a,inp=None,timeout=180):
 a=list(a)
 if a and a[0]=='docker':a[0]='/usr/bin/docker'
 p=subprocess.run(a,input=inp,text=True,capture_output=True,timeout=timeout)
 if p.returncode:raise RuntimeError('COMMAND_FAILED '+str(a[:4])+' '+p.stderr[-700:])
 return p.stdout
cmd(['bash',str(R/'qaqc/tools/db_guard.sh'),'preflight','--db',st['database'],'--host','st-twin-mysql','--allow-host-regex','^st-twin-mysql$','--allow-db-regex','^st_cert_faculty_twin_pilot_20261102$','--forbid-db','smart_thesis'])
r=subprocess.run(['/usr/bin/docker','run','--rm','-e','COMPOSER_ALLOW_SUPERUSER=1','-v',str(R/'src')+':/app','-w','/app','smart-thesis-restoration/php:8.3','composer','install','--no-interaction','--prefer-dist','--no-progress'],capture_output=True,text=True,timeout=240)
(W/'QA_EVIDENCE/composer.stdout.log').write_text(r.stdout);(W/'QA_EVIDENCE/composer.stderr.log').write_text(r.stderr);assert r.returncode==0
cmd(['docker','build','-t','smart-thesis/faculty-twin-php:20261102','-f',str(P/'Dockerfile'),str(R)],timeout=600)
cmd(['docker','network','create','--internal','--label','smartthesis.twin.run='+run,st['network']])
(W/'private/mysql.env').write_text('MYSQL_ROOT_PASSWORD='+st['root_password']+'\n');os.chmod(W/'private/mysql.env',0o600)
cmd(['docker','run','-d','--name',st['mysql'],'--label','smartthesis.twin.run='+run,'--network',st['network'],'--network-alias','st-twin-mysql','--hostname','st-twin-mysql','--env-file',str(W/'private/mysql.env'),'mysql:8.4.11'])
(W/'private/root.cnf').write_text('[client]\nuser=root\npassword='+st['root_password']+'\n');os.chmod(W/'private/root.cnf',0o600)
cmd(['docker','cp',str(W/'private/root.cnf'),st['mysql']+':/tmp/twin-root.cnf']);cmd(['docker','exec',st['mysql'],'chmod','600','/tmp/twin-root.cnf'])
for _ in range(80):
 p=subprocess.run(['/usr/bin/docker','exec',st['mysql'],'mysql','--defaults-extra-file=/tmp/twin-root.cnf','-Nse','SELECT 1'],capture_output=True,text=True)
 if p.returncode==0:break
 time.sleep(.5)
else:raise RuntimeError('DB_READINESS_TIMEOUT')
ddl=(R/'test-artifacts/smart-thesis-testpack-01/database/schema.sql').read_text();assert 'FOREIGN_KEY_CHECKS=0' not in ddl.upper().replace(' ','')
sql='CREATE DATABASE `'+st['database']+'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; USE `'+st['database']+'`;\n'+ddl+"\nCREATE USER 'twin_app'@'%' IDENTIFIED BY '"+st['db_password']+"'; GRANT SELECT,INSERT,UPDATE,DELETE ON `"+st['database']+"`.* TO 'twin_app'@'%';"
cmd(['docker','exec','-i',st['mysql'],'mysql','--defaults-extra-file=/tmp/twin-root.cnf'],sql)
env={'APP_ENV':'test','APP_DEBUG':'0','APP_URL':'http://127.0.0.1','DB_HOST':'st-twin-mysql','DB_NAME':st['database'],'DB_USER':'twin_app','DB_PASS':st['db_password'],'SECRET_SALT':st['salt'],'RECAPTCHA_MODE':'isolated','LOCAL_DATASET_ID':'FACULTY_DIGITAL_TWIN_V1','LOCAL_DATASET_PRESENTATION':'natural','TWIN_OWNER':'20261102','STORAGE_LOCAL_PATH':'/twin-storage','STORAGE_BASE_URL':'/uploads','GEMINI_API_KEY':'','AI_VECTOR_FALLBACK':'none','SMTP_HOST':'127.0.0.1','SMTP_PORT':'1','MAIL_ENABLED':'0','SMS_ENABLED':'0','TRUST_PSEUDONYM_KEY':secrets.token_hex(32),'TRUST_CREDENTIAL_REFERENCE_KEY':secrets.token_hex(32),'TRUST_ISSUER_ID':'urn:smart-thesis:local-test:faculty-twin'}
(W/'private/app.env').write_text('\n'.join(k+'='+v for k,v in env.items())+'\n');os.chmod(W/'private/app.env',0o600)
(W/'private/storage').mkdir();os.chmod(W/'private/storage',0o777)
cmd(['docker','run','-d','--name',st['web'],'--label','smartthesis.twin.run='+run,'--network','bridge','--env-file',str(W/'private/app.env'),'-p','127.0.0.1:63077:80','-v',str(R)+':/var/www','-v',str(W)+':/twin','-v',str(W/'private/storage')+':/twin-storage','smart-thesis/faculty-twin-php:20261102'])
cmd(['docker','network','connect',st['network'],st['web']]);st['base_url']='http://127.0.0.1:63077'
(W/'private/state.json').write_text(json.dumps(st,indent=2));os.chmod(W/'private/state.json',0o600)
conf='DocumentRoot /var/www/src\n<Directory /var/www/src>\nAllowOverride All\nRequire all granted\n</Directory>\n<LocationMatch "^/(cron|config|database|scripts|scratch|dev_tools|tests|vendor)(/|$)">\nRequire all denied\n</LocationMatch>\nAlias /uploads/ /twin-storage/\n<Directory /twin-storage/>\nRequire all denied\n</Directory>\n'
(W/'private/apache.conf').write_text(conf);cmd(['docker','cp',str(W/'private/apache.conf'),st['web']+':/etc/apache2/conf-enabled/twin.conf']);cmd(['docker','exec',st['web'],'apache2ctl','configtest']);cmd(['docker','exec',st['web'],'apache2ctl','graceful'])
print(json.dumps({'worktree':str(R),'workspace':str(W),'database':st['database'],'base_url':st['base_url'],'source_head':head,'shared_resources_touched':False}))
