"""Read-only E1 production repositories and record-scoped grade authorization."""
import json
from runtime import ROOT, EVID, BOOT, command, guard
from run import checksum

guard()
bundle=json.loads((EVID/'private/dataset_secrets.json').read_text())
code=BOOT+r"""
try {
$db=SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
$user=new SmartThesis\Modules\Identity\Infrastructure\SqlUserRepository($db);
$topics=new SmartThesis\Modules\Topics\Infrastructure\SqlTopicRepository($db);
$regs=new SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationRepository($db);
$reports=new SmartThesis\Modules\Submission\Infrastructure\SqlWeeklyReportRepository($db);
$grades=new SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository($db);
$checks=[];
$checks['identity_detail']=$user->findByUsername('SYN-STU-000001')!==null;
$checks['topic_detail']=$topics->findById(1)!==null;
$checks['topic_list']=count($topics->findOpenTopics(5))===5;
$checks['registration_detail']=$regs->findById(1)!==null;
$checks['weekly_reports']=count($reports->findByRegistrationId(1))===15;
$g=$grades->findByRegistrationId(1);
$checks['grade_finalized']=$g!==null && $g->getGradingStatus()->getValue()==='finalized';
$checks['dean_read_authorized']=SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::canViewGrade(1,2,['dean']);
$checks['forged_role_denied']=!SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::canViewGrade(1,4,['dean']);
$input=json_decode(stream_get_contents(STDIN),true);
$row=$db->fetchOne("SELECT password FROM users WHERE username='SYN-STU-000001'");
$checks['production_password_verify']=SmartThesis\Shared\Infrastructure\Security\PasswordHasher::verify($input['plaintext'],$row['password']);
$checks['wrong_password_denied']=!SmartThesis\Shared\Infrastructure\Security\PasswordHasher::verify($input['plaintext'].'invalid',$row['password']);
echo json_encode($checks,JSON_THROW_ON_ERROR);
} catch(Throwable $e){fwrite(STDERR,'APPLICATION_SMOKE_FAILED');exit(82);}
"""
result=json.loads(command(['docker','exec','-i','smart_php','php','-r',code],json.dumps({'plaintext':bundle['student']['plaintext']}).encode()))
(EVID/'dataset/application_smoke.json').write_text(json.dumps({'evidence_class':'E1','checks':result,'pass':sum(result.values()),'total':len(result),'skipped':0,'external_requests':0},indent=2)+'\n')
checksum(EVID/'dataset/application_smoke_after.tsv')
print('APPLICATION_SMOKE:',str(sum(result.values()))+'/'+str(len(result)))
if not all(result.values()):raise SystemExit(1)
