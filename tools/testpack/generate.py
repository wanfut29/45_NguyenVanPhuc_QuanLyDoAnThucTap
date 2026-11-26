"""Reuse canonical generator; secrets private, no writes to operational DB."""
import csv, hashlib, json, os, secrets, sys
from pathlib import Path
from runtime import ROOT,EVID,ART,CONFIG,DB,ALLOWED,guard,mysql,php
sys.path.insert(0,str(ROOT/'tools/testdata'))
from generator import generate,order_tables,sql_value
def csvout(path,rows,fields=None):
 path=Path(path);path.parent.mkdir(parents=True,exist_ok=True)
 with path.open('w',newline='',encoding='utf-8') as f:
  w=csv.DictWriter(f,fieldnames=fields or list(rows[0]));w.writeheader();w.writerows(rows)
def build(profile_name,metadata):
 profile=json.loads((ROOT/'tools/testpack/profiles.json').read_text())[profile_name]
 # Intentionally absent derived/crypto/external tables, never fake authoritative outputs.
 excluded={'ai_suggestions','background_jobs','jobs','mail_queue','code_fingerprints',
 'copyright_ledger','document_signatures','password_resets','plagiarism_scans','security_vault_logs',
 'tsa_records','research_achievements','exit_interviews','internship_placements',
 'enterprise_internships','enterprise_weekly_reports','enterprise_evaluations','enterprise_reviews',
 'topic_applications','academic_credentials','academic_assessment_records','grades','audit_logs'}
 profile['tier_c']={t:'Produced only by actual authorized workflow/crypto or external dependency; no fabricated seed output.' for t in excluded if any(x['TABLE_NAME']==t for x in metadata['tables'])}
 fake={role:{'hash':'PRIVATE_PROVISIONING_REQUIRED'} for role in ['admin','dean','secretary','it_admin','student','lecturer','enterprise']}
 rows,_=generate(profile,metadata,fake,CONFIG['seed'],CONFIG['as_of'],1)
 # No completed academic fact constructed by base seeder.
 for reg in rows['registrations']:
  if reg['status']=='completed':reg['status']='approved'
  reg['grading_status']='pending'
  reg['round_id']=min(6,1+((reg['id']-1)//profile['registrations_per_year'])*2)
 rows['topic_offerings']=[{'topic_id':reg['topic_id'],'round_id':reg['round_id']} for reg in rows['registrations']]
 # Supported explicit negative state, never infer completed/issued facts.
 rows['registrations'][1]['status']='rejected';rows['registrations'][1]['approved_at']=None
 rows['weekly_reports']=[v for v in rows['weekly_reports'] if rows['registrations'][v['registration_id']-1]['status']=='approved']
 for t in ['defenses','defense_council_members','defense_schedules','council_assignments']:
  rows[t]=[] # Only actual bounded Council fixture workflow may populate.
 # One internship base registration, no enterprise relationship guessed.
 rows['topics'][0]['type']='internship'
 for u in rows['users']:
  u['username']='TP01_'+u['username']
  u['full_name']='SYN TESTPACK '+u['role']+' '+str(u['id'])
 # Exactly one independently suspended account per supported role.
 for i,role in enumerate(fake,10001):
  rows['users'].append({'id':i,'username':'TP01_DENIED_'+role.upper(),
    'password':'PRIVATE_PROVISIONING_REQUIRED','full_name':'SYN suspended '+role,
    'email':'tp01.denied.'+role+'@example.test','role':role,'is_active':0,
    'account_status':'suspended','created_at':CONFIG['as_of']+' 00:00:00'})
 # Freeze all source-backed default timestamps, including nullable current_timestamp().
 stamp=CONFIG['as_of']+' 00:00:00'
 for table,values in rows.items():
  for row in values:
   for c in metadata['columns']:
    if c['TABLE_NAME']==table and c['DATA_TYPE'] in ('datetime','timestamp') and 'current_timestamp' in str(c['COLUMN_DEFAULT']).lower():
     row.setdefault(c['COLUMN_NAME'],stamp)
 return rows,profile
def provision(rows):
 private=EVID/'private/account-credentials.json'
 bundle=json.loads(private.read_text()) if private.exists() else {}
 missing=[u['username'] for u in rows['users'] if u['username'] not in bundle]
 if missing:
  passwords={name:secrets.token_urlsafe(24) for name in missing}
  code=r"""require '/var/www/html/vendor/autoload.php';
   $p=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);$out=[];
   foreach($p as $name=>$password)$out[$name]=['password'=>$password,'hash'=>password_hash($password,PASSWORD_DEFAULT)];
   echo json_encode($out,JSON_THROW_ON_ERROR);"""
  bundle.update(json.loads(php(code,passwords)))
  private.write_text(json.dumps(bundle,indent=2)+'\n');private.chmod(0o600)
 for u in rows['users']:u['password']=bundle[u['username']]['hash']
 return bundle
def sql_seed(rows,meta,bundle):
 # Public SQL uses private variables, never a literal hash/password.
 variables=[];lines=['-- SYNTHETIC ONLY. Requires private hash variable bindings before import.','SET NAMES utf8mb4;','START TRANSACTION;']
 users={u['id']:u for u in rows['users']}
 for table in order_tables(meta):
  for row in rows[table]:
   cols=sorted(row);values=[]
   for col in cols:
    if table=='users' and col=='password':
     var='@TP01_HASH_'+str(row['id']);variables.append('SET '+var+'='+sql_value(row[col])+';');values.append(var)
    else:values.append(sql_value(row[col]))
   q=chr(96)
   lines.append('INSERT INTO '+q+table+q+' ('+','.join(q+c+q for c in cols)+') VALUES ('+','.join(values)+');')
 lines.append('COMMIT;')
 return '\n'.join(lines)+'\n','\n'.join(variables)+'\n'
def main():
 os.umask(0o077)
 name=sys.argv[1] if len(sys.argv)>1 else 'SMOKE'
 if name not in ['SMOKE','INTEGRATION']:raise SystemExit('PROFILE_DENIED')
 meta=json.loads((EVID/'schema-metadata.json').read_text())
 rows,profile=build(name,meta);bundle=provision(rows)
 public,private=sql_seed(rows,meta,bundle)
 out=ART if name=='SMOKE' else ART/'profiles/integration'
 for d in ['database','data','accounts','scenarios','validation','reports']:(out/d).mkdir(parents=True,exist_ok=True)
 (out/'database/synthetic_seed.sql').write_text(public)
 if name=='INTEGRATION':(out/'database/schema.sql').write_bytes((ART/'database/schema.sql').read_bytes())
 bindings=EVID/'private'/('hash-bindings-'+name.lower()+'.sql');bindings.write_text(private);bindings.chmod(0o600)
 db=DB if name=='SMOKE' else DB+'_integration'
 guard(db)
 # Rerun is allowed only into an empty isolated fixture or a new disposable rebuild.
 if int(mysql('SELECT COUNT(*) FROM users;',db).strip())!=0:
  if '--rebuild' not in sys.argv:raise RuntimeError('NONEMPTY_TESTPACK_PRESERVED: explicit --rebuild required')
  actual={x[0] for x in [line.split(chr(9)) for line in mysql('SELECT username FROM users;',db).splitlines()]}
  expected={u['username'] for u in rows['users']}
  if actual!=expected:raise RuntimeError('UNKNOWN_TEST_ACCOUNTS_PRESERVED')
  mysql('START TRANSACTION;'+''.join('DELETE FROM '+chr(96)+t+chr(96)+';' for t in reversed(order_tables(meta)))+'COMMIT;',db)
 mysql(private+public,db)
 manifest={'profile':name,'evidence_class':'E3','data_class':'VERIFIED_SYNTHETIC',
  'schema_sha':CONFIG['base'],'schema_sha256':hashlib.sha256((ART/'database/schema.sql').read_bytes()).hexdigest(),
  'generator_sha':CONFIG['base'],'generator_file_sha256':hashlib.sha256(Path(__file__).read_bytes()).hexdigest(),
  'seed':CONFIG['seed'],'as_of':CONFIG['as_of'],'table_count':len(meta['tables']),
  'fk_count':len({(x['TABLE_NAME'],x['CONSTRAINT_NAME']) for x in meta['fks']}),
  'row_counts':{t:len(v) for t,v in rows.items()},'synthetic_records':sum(map(len,rows.values())),
  'business_finalization':'NOT_FABRICATED','runtime_outputs_separate':True,
  'credentials_path':str(EVID/'private/account-credentials.json'),'research_effectiveness':'NOT_MEASURED'}
 (out/'data/synthetic_dataset_manifest.json').write_text(json.dumps(manifest,indent=2)+'\n')
 accounts=[]
 for u in rows['users']:
  role=u['role'];denied=u.get('is_active')==0
  accounts.append({'ACCOUNT_ALIAS':u['username'],'SYNTHETIC_EMAIL':u['email'],'ROLE':role,
   'SCOPE':'DENIED_SUSPENDED' if denied else 'SERVER_SOURCE_DEFINED; no inferred faculty authority',
   'TEST_PURPOSE':'login denial' if denied else 'local login, own/assigned scope and denial scenarios',
   'EXPECTED_ACCESS':'DENIED' if denied else 'ALLOW after source prerequisites; enterprise membership required'})
 csvout(out/'accounts/test_accounts_manifest.csv',accounts)
 (EVID/('rows-'+name.lower()+'.json')).write_text(json.dumps(rows,sort_keys=True)+'\n')
 inventory=[];coverage=[]
 for t in sorted(rows):
  cols=[x for x in meta['columns'] if x['TABLE_NAME']==t]
  pk=[x['COLUMN_NAME'] for x in meta['indexes'] if x['TABLE_NAME']==t and x['INDEX_NAME']=='PRIMARY']
  inventory.append({'table':t,'columns':json.dumps([x['COLUMN_NAME'] for x in cols]),'primary_key':json.dumps(pk),
   'outgoing_fk_count':len({x['CONSTRAINT_NAME'] for x in meta['fks'] if x['TABLE_NAME']==t}),
   'incoming_fk_count':len({(x['TABLE_NAME'],x['CONSTRAINT_NAME']) for x in meta['fks'] if x['REFERENCED_TABLE_NAME']==t})})
  coverage.append({'table':t,'tier':'A' if rows[t] else 'C','rows':len(rows[t]),'rule_id':'SCHEMA_BACKED_SYNTHETIC_BASE' if rows[t] else '',
   'justification':'' if rows[t] else 'No reproducible base insert: dependent '+t+' requires its authorized workflow/artifact/provider; exercised outputs reported separately.'})
 csvout(out/'data/table_inventory.csv',inventory)
 csvout(out/'data/table_coverage.csv',coverage)
 print(name,'ACCOUNTS',len(accounts),'BASE_RECORDS',manifest['synthetic_records'],'SQL_IMPORT PASS')
if __name__=='__main__':main()
