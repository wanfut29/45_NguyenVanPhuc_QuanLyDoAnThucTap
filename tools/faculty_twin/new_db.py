from runtime import *
import json,sys
name=sys.argv[1];profile=sys.argv[2];s=state();old=s['database'];s['database']=name;s['profile']=profile
(WORK/'private/state.json').write_text(json.dumps(s,indent=2));guard()
# Separate checked statements; a fresh owned DB only, no DROP or FK disable.
args=['docker','exec','-i',s['mysql'],'mysql','--defaults-extra-file=/tmp/twin-root.cnf']
for query in ['CREATE DATABASE `'+name+'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',"GRANT SELECT,INSERT,UPDATE,DELETE ON `"+name+"`.* TO 'twin_app'@'%';"]:
 r=call(args,query)
 if r.returncode:raise RuntimeError(r.stderr[-600:])
r=call(args+[name],(ROOT/'test-artifacts/smart-thesis-testpack-01/database/schema.sql').read_text())
if r.returncode:raise RuntimeError(r.stderr[-600:])
r=call(args+['-N','-e','SELECT COUNT(*) FROM information_schema.tables WHERE TABLE_SCHEMA=0x'+name.encode().hex()])
if r.returncode or r.stdout.strip()!='57':raise RuntimeError('SCHEMA_BOOTSTRAP_INCOMPLETE')
print(json.dumps({'new_db':name,'previous_db_preserved':old,'profile':profile,'tables_verified':57}))
