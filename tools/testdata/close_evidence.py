"""Close TD01 evidence with exact Git scope and immutable artifact checks. No DB I/O."""
from pathlib import Path
import hashlib
import json
import subprocess

ROOT=Path(__file__).resolve().parents[2]
EVID=Path('/home/ducph/Projects/evidence_TD01')
BASE='a7ebc13697a44dfe4bbcb03ac38e3690c0813903'
def digest(p):return hashlib.sha256(p.read_bytes()).hexdigest()
assert not subprocess.check_output(['git','status','--porcelain'],cwd=ROOT), 'LANE_DIRTY'
subprocess.run(['bash','qaqc/tools/commit_scope_check.sh','EXPECTED_FILES.txt','--base',BASE,'--rev','HEAD'],cwd=ROOT,check=True)
receipt=json.loads((EVID/'dataset/verification.json').read_text())
for name,value in receipt['artifact_sha256'].items():assert digest(EVID/'dataset'/name)==value, 'ARTIFACT_CHANGED:'+name
assert digest(EVID/'schema/current_schema.sql')==receipt['schema_sha256']
assert digest(EVID/'schema/post_build_schema.sql')==receipt['post_build_dump_sha256']
results=[]
for p in sorted(EVID.glob('EV-TD01-*/manifest.json')):
    m=json.loads(p.read_text())
    v=subprocess.run(['python3','-B',str(ROOT/'qaqc/tools/verify_manifest.py'),'--manifest',str(p)],capture_output=True,text=True)
    if m['exit_code']==0:assert v.returncode==0, 'SUCCESS_MANIFEST_INVALID:'+p.parent.name
    else:assert v.returncode!=0, 'FAILED_ATTEMPT_MISCLASSIFIED'
    results.append({'id':p.parent.name,'command_exit':m['exit_code'],'verification_exit':v.returncode,'sha256':digest(p)})
required=['toolkit','schema-final','bundle','generator-tests-r5','scope-tests','smoke-r4','full1','full2','application-smoke','verification-r3']
assert all(any(v['id']=='EV-TD01-'+x and v['verification_exit']==0 for v in results) for x in required)
main=Path('/home/ducph/Projects/Smart-Thesis')
files=['src/modules/Identity/Infrastructure/SqlUserRepository.php','src/modules/Topics/Infrastructure/SqlTopicRepository.php',
       'src/modules/Registration/Infrastructure/SqlRegistrationRepository.php','src/modules/Submission/Infrastructure/SqlWeeklyReportRepository.php',
       'src/modules/Evaluation/Infrastructure/SqlGradeRepository.php','src/modules/Evaluation/Presentation/EvaluationBridge.php',
       'src/modules/Evaluation/Application/FinalizeGrade.php','src/modules/Evaluation/Domain/ScoreCalculationRule.php',
       'src/shared/Infrastructure/Security/PasswordHasher.php','src/services/AuditService.php']
source={f:{'runtime_sha256':digest(main/f),'lane_sha256':digest(ROOT/f)} for f in files}
changed=subprocess.check_output(['git','diff','--name-only',BASE,'HEAD'],cwd=ROOT,text=True).splitlines()
assert all(v.startswith(('tools/testdata/','docs/testdata/','qaqc/')) or v=='EXPECTED_FILES.txt' for v in changed)
checks=json.loads((EVID/'dataset/application_smoke.json').read_text())
assert checks['pass']==checks['total']==10 and checks['skipped']==0
before=EVID/'scope_before_closure.txt'
assert before.exists() and 'SCOPE OK' in before.read_text()
result={'TD01':'PASS','implementation':subprocess.check_output(['git','rev-parse','HEAD'],cwd=ROOT,text=True).strip(),
        'base':BASE,'generator_sha':json.loads((EVID/'dataset/dataset_manifest.json').read_text())['generator_sha'],
        'scope_before':'PASS','scope_after':'PASS','worktree_clean':True,'changed_paths':changed,
        'manifests':results,'terminal_manifests':'PASS','failed_attempts_preserved':sum(v['command_exit']!=0 for v in results),
        'artifact_sha256':receipt['artifact_sha256'],'runtime_source':source,
        'runtime_head':subprocess.check_output(['git','rev-parse','HEAD'],cwd=main,text=True).strip(),
        'main_status_entries':len(subprocess.check_output(['git','status','--porcelain','-z'],cwd=main).split(b'\0'))-1,
        'scope_before_sha256':digest(before),'external_requests':0,'db_connections_by_closure':0,
        'schema_changed':False,'generated_sql_committed':False,'secrets_committed':False,'evidence_committed':False,
        'production_ready':False}
(EVID/'TD01_CLOSURE.json').write_text(json.dumps(result,indent=2)+'\n')
print('TD01_CLOSURE: PASS')
print('SUCCESSFUL_MANIFESTS:',sum(v['verification_exit']==0 for v in results))
print('FAILED_ATTEMPTS_PRESERVED:',result['failed_attempts_preserved'])
