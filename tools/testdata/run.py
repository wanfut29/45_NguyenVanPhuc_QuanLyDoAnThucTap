"""Manifest-wrapped TD01 actions, pinned to the operator-approved local DB."""
import argparse
import csv
from datetime import datetime, timezone
import hashlib
import json
import os
from pathlib import Path
import secrets
import subprocess
import sys
import time
from generator import generate, write_sql, order_tables, sql_value
from runtime import ROOT, EVID, DB, HOST, PORT, BOOT, command, query, mysql, defaults_file, guard, sha

def put_csv(path, fields, rows):
    with Path(path).open('w',newline='') as f:
        w=csv.DictWriter(f,fieldnames=fields);w.writeheader();w.writerows(rows)

def checksum(path):
    config=defaults_file()
    args=['bash',str(ROOT/'qaqc/tools/db_guard.sh'),'checksum','--db',DB,'--host',HOST,
          '--allow-host-regex','^mysql$','--allow-db-regex','^st_cert_domain_r31$',
          '--forbid-db','smart_thesis','--operator-approved-db',DB,
          '--defaults-file',str(config),'--mysql-bin',str(ROOT/'tools/testdata/mysql_bridge.py')]
    data=command(args,timeout=600)
    Path(path).write_bytes(data)

def bootstrap():
    path=EVID/'private/dataset_secrets.json'
    if path.exists():raise RuntimeError('FROZEN_BUNDLE_ALREADY_EXISTS')
    roles=['admin','dean','secretary','it_admin','lecturer','student','enterprise']
    plain={role:secrets.token_urlsafe(24) for role in roles}
    code=BOOT+r"""
$r=json_decode(stream_get_contents(STDIN),true);$out=[];
foreach($r as $role=>$plain){$out[$role]=['plaintext'=>$plain,'hash'=>SmartThesis\Shared\Infrastructure\Security\PasswordHasher::hash($plain)];}
echo json_encode($out,JSON_THROW_ON_ERROR);
"""
    raw=command(['docker','exec','-i','st-domain-r31','php','-r',code],json.dumps(plain).encode())
    fd=os.open(path,os.O_WRONLY|os.O_CREAT|os.O_EXCL,0o600)
    with os.fdopen(fd,'wb') as f:f.write(raw+b'\n')
    print('SYNTHETIC_BUNDLE_FROZEN: PASS (values not logged)')

def audit():
    guard()
    code=BOOT+r"""
require '/var/www/html/services/AuditService.php';
$conn->exec("SET time_zone='+00:00'");$conn->exec("SET timestamp=1791244800");
AuditService::log('SYNTHETIC_DATASET_BUILD','TD01',1,null,['evidence_class'=>'E3']);
echo 'PRODUCTION_AUDIT_PATH: EXECUTED';
"""
    command(['docker','exec','st-domain-r31','php','-r',code])

def produce_grades(rows,rng):
    inputs=[]
    for r in rows['registrations']:
        if r['status']=='pending':continue
        values=[]
        for _ in range(3):
            v=rng.gauss(7.0,1.0)
            while not 0<=v<=10:v=rng.gauss(7.0,1.0)
            values.append(round(v,2))
        inputs.append({'id':r['id'],'scores':values})
    code=BOOT+r"""
$r=json_decode(stream_get_contents(STDIN),true);$out=[];
foreach($r as $g){$s=$g['scores'];$out[]=['id'=>$g['id'],'final'=>SmartThesis\Modules\Evaluation\Domain\ScoreCalculationRule::calculateFinalScore(0,$s[0],$s[1],$s[2],false)];}
echo json_encode($out,JSON_THROW_ON_ERROR);
"""
    result=json.loads(command(['docker','exec','-i','st-domain-r31','php','-r',code],json.dumps(inputs).encode()))
    for i,g in enumerate(result):
        s=inputs[i]['scores']
        rows['grades'].append(dict(id=g['id'],registration_id=g['id'],type='thesis',tp1_score=0,tp2_score=s[0],tp3_score=s[1],tp4_score=s[2],final_score=g['final']))

def finalize_historical(rows):
    ids=[r['id'] for r in rows['registrations'] if r['status']=='completed']
    guard()
    code=BOOT+r"""
$ids=json_decode(stream_get_contents(STDIN),true);$n=0;
foreach($ids as $id){
 $r=SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::finalizeGrade($id,2,['dean']);
 if(!$r->isSuccess()){fwrite(STDERR,'SYNTHETIC_FINALIZATION_FAILED');exit(81);} $n++;
}
echo json_encode(['finalized'=>$n]);
"""
    result=json.loads(command(['docker','exec','-i','st-domain-r31','php','-r',code],json.dumps(ids).encode()))
    if result['finalized']!=len(ids):raise RuntimeError('CORE_FINALIZATION_FAILED')

def reset(metadata):
    frozen=EVID/'schema/current_schema.sql'
    if sha(frozen)!=(EVID/'schema/schema_sha256.txt').read_text().strip():raise RuntimeError('SCHEMA_SNAPSHOT_HASH_CHANGED')
    source=frozen.read_bytes()
    if b'INSERT INTO' in source.upper():raise RuntimeError('SCHEMA_DUMP_CONTAINS_DATA')
    config=metadata['database'][0]
    cs=config['DEFAULT_CHARACTER_SET_NAME'];coll=config['DEFAULT_COLLATION_NAME']
    if not cs.replace('_','').isalnum() or not coll.replace('_','').isalnum():raise ValueError('SCHEMA_CONFIG_INVALID')
    mysql(['--database='+DB,'--execute=DROP DATABASE `'+DB+'`; CREATE DATABASE `'+DB+'` CHARACTER SET '+cs+' COLLATE '+coll+';'])
    mysql(['--database='+DB],data=source)
    if int(query('SELECT @@FOREIGN_KEY_CHECKS AS v')[0]['v'])!=1:raise RuntimeError('FOREIGN_KEYS_NOT_ENABLED')

def artifacts():
    # Small actual PDF with a truthful synthetic label; no signature/proof claim.
    parts=[b'%PDF-1.4\n']; offsets=[0]
    objects=[b'<< /Type /Catalog /Pages 2 0 R >>',b'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',b'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>']
    content=b'BT /F1 12 Tf 20 200 Td (SYN synthetic TD01 artifact) Tj ET'
    objects+=[b'<< /Length '+str(len(content)).encode()+b' >>\nstream\n'+content+b'\nendstream',b'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>']
    for i,obj in enumerate(objects,1):
        offsets.append(sum(map(len,parts)));parts.append(str(i).encode()+b' 0 obj\n'+obj+b'\nendobj\n')
    xref=sum(map(len,parts));parts.append(b'xref\n0 6\n0000000000 65535 f \n'+b''.join(f'{off:010d} 00000 n \n'.encode() for off in offsets[1:])+b'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n'+str(xref).encode()+b'\n%%EOF\n')
    data=b''.join(parts);path=EVID/'dataset/SYN-proof.pdf';path.write_bytes(data)
    command(['docker','exec','-i','st-domain-r31','sh','-c','mkdir -p /tmp/td01-artifacts; cat > /tmp/td01-artifacts/SYN-proof.pdf'],data)

INVARIANTS=[
 ('ROLE-STUDENT','Registration actor is student','src/modules/Registration/Domain/Registration.php:15',"SELECT COUNT(*) v FROM registrations r JOIN users u ON u.id=r.student_id WHERE u.role<>'student'"),
 ('ROLE-LECTURER','Topic supervisor role and registration ownership','src/modules/Registration/Application/RegisterTopic.php:1',"SELECT COUNT(*) v FROM registrations r JOIN topics t ON t.id=r.topic_id JOIN users u ON u.id=r.lecturer_id WHERE u.role<>'lecturer' OR r.lecturer_id<>t.lecturer_id"),
 ('TOPIC-CAPACITY','Approved topics respect slots','src/modules/Registration/Application/ApproveRegistration.php:1',"SELECT COUNT(*) v FROM (SELECT t.id FROM topics t JOIN registrations r ON r.topic_id=t.id AND r.status='approved' GROUP BY t.id,t.max_slots HAVING COUNT(*)>t.max_slots) x"),
 ('LECTURER-QUOTA','Active allocation respects actual quota','src/student/topics.php:149',"SELECT COUNT(*) v FROM (SELECT u.id FROM users u JOIN registrations r ON r.lecturer_id=u.id AND r.status IN ('pending','approved') GROUP BY u.id,u.max_students_quota HAVING COUNT(*)>u.max_students_quota) x"),
 ('WEEK-RANGE','Weekly report domain range 1..15','src/modules/Submission/Domain/WeeklyReport.php:52',"SELECT COUNT(*) v FROM weekly_reports WHERE week_number<1 OR week_number>15"),
 ('WEEK-UNIQUE','One report per registration/week','src/modules/Submission/Domain/WeeklyReportRepositoryInterface.php:29',"SELECT COUNT(*) v FROM (SELECT registration_id,week_number FROM weekly_reports GROUP BY registration_id,week_number HAVING COUNT(*)>1) x"),
 ('EMAIL-SYNTHETIC','All emails use reserved example.test','tools/testdata/scale_profile.json:1',"SELECT COUNT(*) v FROM users WHERE email NOT LIKE '%@example.test'"),
 ('SCORE-BOUNDS','Finite supported grading values 0..10','src/modules/Evaluation/Domain/ScoreCalculationRule.php:26',"SELECT COUNT(*) v FROM grades WHERE final_score<0 OR final_score>10 OR tp2_score<0 OR tp2_score>10 OR tp3_score<0 OR tp3_score>10 OR tp4_score<0 OR tp4_score>10"),
 ('ELIGIBILITY','Generated thesis actors satisfy source prerequisites','src/services/EligibilityChecker.php:36',"SELECT COUNT(*) v FROM registrations r JOIN users u ON u.id=r.student_id WHERE u.gpa<2.8 OR u.conduct_points<80 OR u.credits_accumulated<u.total_credits_required*0.75"),
 ('NO-FAKE-VECTORS','No generated embeddings or plagiarism claims','tools/testdata/generator.py:1',"SELECT (SELECT COUNT(*) FROM topics WHERE description_vector IS NOT NULL)+(SELECT COUNT(*) FROM users WHERE expertise_vector IS NOT NULL OR capability_vector IS NOT NULL)+(SELECT COUNT(*) FROM submissions WHERE plagiarism_score IS NOT NULL OR ai_generated_score IS NOT NULL) v"),
]

def validate(metadata,profile,out):
    tables=order_tables(metadata)
    counts={v['t']:int(v['n']) for v in query(' UNION ALL '.join("SELECT '"+t+"' t,COUNT(*) n FROM `"+t+'`' for t in tables))}
    coverage=[];tiers={}
    for t in tables:
        tier='C' if t in profile['tier_c'] else ('B' if t in ['users','grades','audit_logs'] else 'A')
        tiers[t]=tier
        coverage.append(dict(table=t,tier=tier,rows=counts[t],rule_id='' if tier=='C' else 'RULE-'+t.upper()+'-001',justification=profile['tier_c'].get(t,'')))
        if tier!='C' and counts[t]==0:raise RuntimeError('REQUIRED_TABLE_EMPTY:'+t)
        if tier=='C' and counts[t]!=0:raise RuntimeError('TIER_C_UNEXPECTED_ROWS:'+t)
    put_csv(out/'table_coverage.csv',['table','tier','rows','rule_id','justification'],coverage)
    grouped={}
    for fk in metadata['fks']:grouped.setdefault((fk['TABLE_NAME'],fk['CONSTRAINT_NAME']),[]).append(fk)
    records=[]
    for (child,name),fs in grouped.items():
        parent=fs[0]['REFERENCED_TABLE_NAME'];join=' AND '.join('c.`'+f['COLUMN_NAME']+'`=p.`'+f['REFERENCED_COLUMN_NAME']+'`' for f in fs)
        valid=' AND '.join('c.`'+f['COLUMN_NAME']+'` IS NOT NULL' for f in fs)
        n=int(query('SELECT COUNT(*) n FROM `'+child+'` c LEFT JOIN `'+parent+'` p ON '+join+' WHERE '+valid+' AND p.`'+fs[0]['REFERENCED_COLUMN_NAME']+'` IS NULL')[0]['n'])
        records.append(dict(constraint=name,child_table=child,child_columns=','.join(f['COLUMN_NAME'] for f in fs),parent_table=parent,parent_columns=','.join(f['REFERENCED_COLUMN_NAME'] for f in fs),orphans=n))
    put_csv(out/'fk_check.csv',['constraint','child_table','child_columns','parent_table','parent_columns','orphans'],records)
    inv=[]
    for name,description,source,sql in INVARIANTS:
        n=int(query(sql)[0]['v']);inv.append(dict(invariant_id=name,description=description,source_ref=source,query=sql,violations=n))
    put_csv(out/'invariants.csv',['invariant_id','description','source_ref','query','violations'],inv)
    if any(v['orphans'] for v in records) or any(v['violations'] for v in inv):raise RuntimeError('DATASET_INTEGRITY_FAILED')
    edges=[]
    checks=[('SYN-GPA-BOUNDARY','users','SELECT id pk FROM users WHERE role=\'student\' AND gpa=2.8 LIMIT 1'),
            ('SYN-WEEK-15','weekly_reports','SELECT id pk FROM weekly_reports WHERE week_number=15 LIMIT 1'),
            ('SYN-NULL-FK','enterprise_internships','SELECT id pk FROM enterprise_internships WHERE topic_id IS NULL LIMIT 1'),
            ('SYN-SELF-DECLARED','users','SELECT id pk FROM users WHERE role=\'student\' AND skills=\'PHP; SQL\' LIMIT 1')]
    for case,table,sql in checks:
        found=query(sql)
        if not found:raise RuntimeError('EDGE_CASE_NOT_COVERED:'+case)
        edges.append(dict(case_id=case,description='Source-backed synthetic edge: '+case,table=table,primary_key=found[0]['pk']))
    put_csv(out/'edge_cases.csv',['case_id','description','table','primary_key'],edges)
    return counts,tiers

def build(label,scale):
    started=time.monotonic();os.umask(0o077)
    out=EVID/'dataset'/label;out.mkdir(exist_ok=False)
    metadata=json.loads((EVID/'schema/metadata.json').read_text());profile=json.loads((ROOT/'tools/testdata/scale_profile.json').read_text())
    path=EVID/'private/dataset_secrets.json';bundle=json.loads(path.read_text())
    rows,rng=generate(profile,metadata,bundle,20261006,'2026-10-06',scale)
    produce_grades(rows,rng)
    write_sql(rows,metadata,out/'sql')
    # All generation and offline derived computation happens BEFORE destructive reset.
    reset(metadata);artifacts()
    for table in order_tables(metadata):
        p=out/'sql'/(table+'.sql')
        if p.exists():mysql(['--database='+DB],data=b'SET FOREIGN_KEY_CHECKS=1;\nSTART TRANSACTION;\n'+p.read_bytes()+b'COMMIT;\n')
    finalize_historical(rows)
    audit()
    counts,tiers=validate(metadata,profile,out)
    checksum(out/'checksum.tsv')
    generator_sha=command(['git','-C',str(ROOT),'rev-parse','HEAD']).decode().strip()
    frozen=[sha(EVID/'schema/current_schema.sql'),generator_sha,sha(ROOT/'tools/testdata/scale_profile.json'),'20261006','2026-10-06',sha(path),'NOT_REQUIRED']
    input_id=hashlib.sha256(json.dumps(frozen,separators=(',',':')).encode()).hexdigest()
    m=dict(dataset_id='SYN-TD01-'+label,evidence_class='E3',DATASET_INPUT_ID=input_id,schema_authority='CURRENT_DATABASE_SCHEMA_SNAPSHOT',schema_sha='NOT_APPLICABLE_DB_SNAPSHOT',schema_sha256=frozen[0],generator_sha=generator_sha,profile_sha256=frozen[2],seed=20261006,as_of='2026-10-06',scale=scale,runtime='Python',runtime_version=sys.version.split()[0],table_count=len(counts),fk_count=len({(v['TABLE_NAME'],v['CONSTRAINT_NAME']) for v in metadata['fks']}),row_counts=counts,tiers=tiers,edge_cases_required=profile['edge_cases_required'],synthetic_secret_bundle_sha256=frozen[5],synthetic_test_key_bundle_sha256='NOT_REQUIRED',db_checksum_sha256=sha(out/'checksum.tsv'),duration_seconds=round(time.monotonic()-started,3))
    (out/'dataset_manifest.json').write_text(json.dumps(m,indent=2)+'\n')
    expected={k:max(1,round(v*scale)) for k,v in profile['minimum_rows'].items()}
    args=['python3','-B',str(ROOT/'qaqc/tools/dataset_report_check.py'),'--manifest',str(out/'dataset_manifest.json'),'--coverage',str(out/'table_coverage.csv'),'--fk',str(out/'fk_check.csv'),'--invariants',str(out/'invariants.csv'),'--edge',str(out/'edge_cases.csv')]
    for t,n in expected.items():args+=['--expect',t+'>='+str(n)]
    print(command(args).decode());print('BUILD_SECONDS:',m['duration_seconds'])
    print('DATASET_INPUT_ID:',input_id)

def main():
    p=argparse.ArgumentParser();p.add_argument('action',choices=['bootstrap','checksum','build']);p.add_argument('--output');p.add_argument('--label');p.add_argument('--scale',type=float);a=p.parse_args()
    if a.action=='bootstrap':bootstrap()
    elif a.action=='checksum':checksum(a.output)
    else:build(a.label,a.scale)
if __name__=='__main__':main()
