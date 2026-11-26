"""Create only fresh labeled local testpack resources; preserve existing unrelated containers."""
import json, subprocess,time
from runtime import ROOT,EVID,ART,CONFIG,ALLOWED,DB,run,mysql,verify_docker_engine
def main():
 verify_docker_engine()
 for name in [CONFIG['mysql'],CONFIG['php']]:
  p=subprocess.run(['docker','inspect',name],capture_output=True)
  if p.returncode==0:raise RuntimeError('EXISTING_TESTPACK_PRESERVED: inspect or explicitly teardown before rebuild')
 run(['docker','network','create','--internal','--label','smart-thesis.testpack=DATA_ACCOUNT_TESTPACK_01',CONFIG['network']])
 run(['docker','run','-d','--name',CONFIG['mysql'],'--label','smart-thesis.testpack=DATA_ACCOUNT_TESTPACK_01',
  '--network',CONFIG['network'],'--env-file',str(EVID/'private/mysql.env'),'-p','127.0.0.1:8097:80','--memory','1g','mysql:8.4'])
 for _ in range(45):
  p=subprocess.run(['docker','exec',CONFIG['mysql'],'sh','-c',
   'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqladmin --user=root ping --silent'],capture_output=True)
  if p.returncode==0:break
  time.sleep(1)
 else:raise RuntimeError('TEST_MYSQL_NOT_READY')
 schema=(ART/'database/schema.sql').read_text()
 mysql(schema)
 for db in sorted(ALLOWED-{DB}):
  if not db.replace('_','').isalnum():raise RuntimeError('INVALID_FIXED_DB_NAME')
  mysql('CREATE DATABASE '+db+' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON '+db+".* TO 'testpack_user'@'%';")
  mysql(schema,db)
 vendor=ROOT.parent/'Smart-Thesis-document-qr-fix-02/src/vendor'
 if not (vendor/'autoload.php').exists():raise RuntimeError('COMPOSER_DEPENDENCIES_MISSING')
 if (ROOT/'src/composer.lock').read_bytes()!=(vendor.parent/'composer.lock').read_bytes():raise RuntimeError('DEPENDENCY_LOCK_MISMATCH')
 for rel in ['html','storage','src/storage','src/logs','src/tmp','src/uploads','src/research','src/vendor']:(ROOT/rel).mkdir(exist_ok=True)
 args=['docker','run','-d','--name',CONFIG['php'],'--label','smart-thesis.testpack=DATA_ACCOUNT_TESTPACK_01',
  '--network','container:'+CONFIG['mysql'],'--env-file',str(EVID/'private/php.env'),
  '--memory','768m','-v',str(ROOT)+':/var/www:ro','-v',str(ROOT/'src')+':/var/www/html:ro',
  '-v',str(vendor)+':/var/www/html/vendor:ro','-v','/usr/local/bin/composer:/tmp/composer:ro']
 for name in ['storage','tmp','uploads','logs','research']:
  host=str(EVID/'runtime'/name)
  for target in ['/var/www/html/'+name,'/var/www/src/'+name]:args+=['-v',host+':'+target]
 args+=['-v',str(EVID/'runtime/storage')+':/var/www/storage','-v',str(EVID/'runtime/qr')+':/testpack-qr',
  '-v',str(EVID/'private')+':/testpack-private:ro','smart-thesis-php:latest']
 run(args)
 print('ISOLATED_RUNTIME_SETUP PASS; 8097 loopback; no operational credentials reused')
if __name__=='__main__':main()
