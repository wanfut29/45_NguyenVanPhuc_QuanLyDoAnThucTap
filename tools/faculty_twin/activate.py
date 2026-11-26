from runtime import *
import json
s=state();db=s['database'];assert db.startswith('st_cert_faculty_twin_')
r=call(['docker','inspect',s['mysql'],'--format','{{index .Config.Labels "smartthesis.twin.run"}}']);assert r.returncode==0 and r.stdout.strip()==s['run']
env=WORK/'private/app.env';lines=env.read_text().splitlines();lines=[('DB_NAME='+db)if x.startswith('DB_NAME=')else x for x in lines];port=s['base_url'].rsplit(':',1)[1]
args=['docker','run','-d','--name',s['web'],'--label','smartthesis.twin.run='+s['run'],'--network','bridge','--env-file',str(env),'-p','127.0.0.1:'+port+':80','-v',str(ROOT)+':/var/www','-v',str(WORK)+':/twin','-v',str(WORK/'private/storage')+':/twin-storage','-v',str(WORK/'private/apache.conf')+':/etc/apache2/conf-enabled/twin.conf:ro','smart-thesis/faculty-twin-php:20261102']
# All arguments resolved before replacing the owned disposable web container.
r=call(['docker','inspect',s['web'],'--format','{{index .Config.Labels "smartthesis.twin.run"}}'])
if r.returncode==0:
 assert r.stdout.strip()==s['run'];assert call(['docker','stop','--time','3',s['web']]).returncode==0;assert call(['docker','rm',s['web']]).returncode==0
env.write_text('\n'.join(lines)+'\n');env.chmod(0o600)
r=call(args);assert r.returncode==0,r.stderr
assert call(['docker','network','connect',s['network'],s['web']]).returncode==0
print(json.dumps({'owned_web_recreated':s['web'],'database':db,'base_url':s['base_url'],'no_clock_in_web_environment':True}))

(WORK/'private/web_binding.json').write_text(json.dumps({'database':db,'web':s['web'],'base_url':s['base_url'],'app_env':'test','source_commit':'d5c7461a3b6ab012f4cc8f9c4432b6f1304f3890'}))
