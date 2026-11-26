from runtime import *
import json,hashlib
s=guard();a=php('query',{'sql':"SELECT id FROM registrations WHERE status='approved' ORDER BY id LIMIT 1"})[0]
r=php('query',{'sql':'SELECT r.student_id,u.username,r.outline_file FROM registrations r JOIN users u ON u.id=r.student_id WHERE r.id='+str(a['id'])})[0];ref=r['outline_file'];b=(WORK/'private/storage'/ref.removeprefix('local://')).read_bytes();n=int(php('query',{'sql':'SELECT COUNT(*) n FROM registrations WHERE round_id=1'})[0]['n'])
p=WORK/'private/browser_fixture.json';p.write_text(json.dumps({'owner_username':r['username'],'other_username':php('query',{'sql':"SELECT username FROM users WHERE role='student' AND id<>"+str(r['student_id'])+" ORDER BY id LIMIT 1"})[0]['username'],'reference':ref,'sha256':hashlib.sha256(b).hexdigest(),'registration_count':n}));p.chmod(0o600);print({'fixture_ready':True,'persisted_registrations':n,'owned_file_bytes':len(b)})
