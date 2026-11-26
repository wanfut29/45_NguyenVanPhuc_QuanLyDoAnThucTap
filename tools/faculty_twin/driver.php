<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('APP_ENV')!=='test'||getenv('TWIN_OWNER')!=='20261102'||!preg_match('/^st_cert_faculty_twin_(pilot_r2|pilot|mini|full|rebuild|demo|restore)_20261102$/D',(string)getenv('DB_NAME')))throw new RuntimeException('ISOLATED_RUNTIME_REQUIRED');
require '/var/www/src/config/db.php';
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlUnifiedGradingRepository;
$payload=json_decode(isset($argv[2])?file_get_contents($argv[2]):stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);$action=$argv[1]??'';$db=DatabaseConnection::getInstance();
$conn->exec("SET time_zone='+00:00'");date_default_timezone_set('UTC');$conn->exec("SET timestamp=1793577600");
// Explicit local-agent peer fixture. No claim of an actual HTTP request for CLI operations.
$_SERVER['REMOTE_ADDR']='127.0.0.1';$events=[];require_once '/var/www/src/services/AuditService.php';require_once '/var/www/src/services/NotificationService.php';
$journalPath='/twin/private/journal_'.getenv('DB_NAME').'_'.$action.'.jsonl';$journal=[];if(is_file($journalPath)){foreach(file($journalPath,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)as$line){$j=json_decode($line,true,512,JSON_THROW_ON_ERROR);$journal[$j['key']]=$j;}}

/** Test-only storage port: deterministic locators; content and all domain checks unchanged.
 * It is never used by the web application's default production storage factory.
 */
final class DatasetStorage extends SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter {
 public int $sequence=0;
 public function store(string $path,string $content): string {
  $this->sequence++;$kind=str_starts_with($path,'outlines/')?'outlines':'reports';$ext=strtolower(pathinfo($path,PATHINFO_EXTENSION));
  $target='dataset_'.strtolower((string)getenv('TWIN_PROFILE')).'/'.$kind.'/'.sprintf('%06d',$this->sequence).'_'.substr(hash('sha256',$content),0,20).'.'.$ext;
  return parent::store($target,$content);
 }
}
$datasetStorage=new DatasetStorage();foreach($journal as$j)$datasetStorage->sequence=max($datasetStorage->sequence,(int)($j['storage_sequence']??0));
function datasetOutline(int $student,array $file): Result {
 global $db,$datasetStorage;
 $repo=new SmartThesis\Modules\Submission\Infrastructure\SqlOutlineReceiptRepository($db);
 return (new SmartThesis\Modules\Submission\Application\SubmitOutline($repo,new SmartThesis\Modules\Submission\Infrastructure\IntegrityScannerAdapter($db,new SmartThesis\Modules\Submission\Infrastructure\OutlineIntegrityScan($repo)),$datasetStorage,new SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionTransaction($db),new SmartThesis\Modules\Submission\Infrastructure\RegistrationGateway()))->execute($student,$file,null,'127.0.0.1',new SmartThesis\Modules\Submission\Infrastructure\StoredArtifactReader());
}
function datasetWeekly(int $student,int $registration,string $paper,string $product,array $file): Result {
 global $db,$datasetStorage;
 return (new SmartThesis\Modules\Submission\Application\SubmitWeeklyReport(new SmartThesis\Modules\Submission\Infrastructure\SqlWeeklyReportRepository(),$datasetStorage,new SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionTransaction($db),new SmartThesis\Modules\Submission\Infrastructure\RegistrationGateway()))->execute($student,$registration,1,$paper,$product,$file);
}

function invoke(string $name,int $actor,callable $operation,array $links=[]): array {
 global $events,$db,$conn,$journal,$journalPath,$datasetStorage;
 $key=hash('sha256',json_encode([$name,$actor,$links],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
 $account=$db->fetchOne("SELECT username FROM users WHERE id=? AND is_active=1 AND account_status='active' AND is_deleted=0 AND deleted_at IS NULL",[$actor]);
 $secret=json_decode(file_get_contents('/twin/private/state.json'),true)['local_login_password'];
 if(!$account||!SmartThesis\Modules\Identity\Presentation\IdentityBridge::authenticate($account['username'],$secret)->isSuccess())throw new RuntimeException('PERSONA_AUTHENTICATION_FAILED');
 if(isset($journal[$key])){$a=$journal[$key]['result'];$events[]=['operation'=>$name,'actor_id'=>$actor,'links'=>$links,'result'=>$a,'idempotent_journal_replay'=>true];return $a;}
 try{$r=$operation();if($r instanceof Result){$a=['ok'=>$r->isSuccess(),'code'=>$r->getErrorCode(),'message'=>$r->getMessage(),'data'=>$r->getData()];}elseif(is_array($r)&&array_key_exists('ok',$r)){$a=$r;}else{$a=['ok'=>true,'data'=>$r];}}
 catch(Throwable $e){$a=['ok'=>false,'code'=>get_class($e),'message'=>$e->getMessage()];}
 // Domain entities in data serialize as empty objects; persisted queries are the outcome oracle.
 $events[]=['operation'=>$name,'actor_id'=>$actor,'links'=>$links,'result'=>$a,'at_simulated_utc'=>gmdate('c')];
 if($a['ok']){
  $entity=(int)($links['registration_id']??$links['report_id']??$links['topic_id']??$a['data']['id']??0);
  AuditService::log($name,'faculty_workflow',$entity,null,['operation'=>$name,'result_code'=>$a['code']??'OK']);
  $entry=['key'=>$key,'result'=>$a,'storage_sequence'=>$datasetStorage->sequence];$line=json_encode($entry,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";file_put_contents($journalPath,$line,FILE_APPEND|LOCK_EX);chmod($journalPath,0600);$journal[$key]=json_decode(json_encode($entry,JSON_THROW_ON_ERROR),true);
 }
 return $a;
}
function required(array $r,string $operation): array {if(!$r['ok'])throw new RuntimeException($operation.': '.($r['message']??$r['code']??''));return $r['data']??$r;}
function rawInsert(string $table,array $row): void {
 global $conn;$cols=array_keys($row);foreach($cols as $c)if(!preg_match('/^[a-z_]+$/D',$c))throw new RuntimeException('INVALID_COLUMN');
 $q=$conn->prepare('INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')');$q->execute(array_values($row));
}
function snapshot(): array {global $conn;$out=[];foreach(['registrations','grades','academic_credentials','tsa_records']as$t){$out[$t]=$conn->query('SELECT COUNT(*) FROM '.$t)->fetchColumn();}return $out;}
if($action==='inventory'){
 $tables=$db->fetchAll("SELECT TABLE_NAME,TABLE_ROWS,ENGINE,TABLE_COLLATION FROM information_schema.tables WHERE table_schema=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME");
 $cols=$db->fetchAll('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,ORDINAL_POSITION FROM information_schema.columns WHERE table_schema=DATABASE() ORDER BY TABLE_NAME,ORDINAL_POSITION');
 $fk=$db->fetchAll('SELECT TABLE_NAME,CONSTRAINT_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME,ORDINAL_POSITION FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION');
 $ddl=[];foreach($tables as$t){$row=$conn->query('SHOW CREATE TABLE `'.$t['TABLE_NAME'].'`')->fetch(PDO::FETCH_NUM);$ddl[$t['TABLE_NAME']]=$row[1];}
 echo json_encode(['database'=>getenv('DB_NAME'),'mysql'=>$conn->query('SELECT VERSION()')->fetchColumn(),'tables'=>$tables,'columns'=>$cols,'fks'=>$fk,'ddl'=>$ddl,'fk_checks'=>(int)$conn->query('SELECT @@FOREIGN_KEY_CHECKS')->fetchColumn()],JSON_THROW_ON_ERROR);exit;
}
if($action==='master'){
 if((int)$conn->query('SELECT COUNT(*) FROM users')->fetchColumn()!==0)throw new RuntimeException('MASTER_IMPORT_REQUIRES_EMPTY_OWNED_DB');
 $secrets=json_decode(file_get_contents('/twin/private/state.json'),true);$hashfile='/twin/private/password_hash.txt';
 if(!is_file($hashfile)){file_put_contents($hashfile,password_hash($secrets['local_login_password'],PASSWORD_BCRYPT));chmod($hashfile,0600);}$hash=file_get_contents($hashfile);
 $policy=new SmartThesis\Modules\Identity\Domain\UserManagementPolicy();
 $conn->beginTransaction();try{
 foreach($payload['users'] as $u){if(!$policy->canAssignRole('it_admin',$u['role'])||!str_ends_with($u['email'],'@example.test'))throw new RuntimeException('ACCOUNT_FACTORY_BOUNDARY');$u['password']=$hash;rawInsert('users',$u);}
 foreach($payload['enterprises']as$e)rawInsert('enterprises',$e);
 foreach($payload['skills']as$s)rawInsert('skills',$s);
 foreach($payload['user_skills']as$s)rawInsert('user_skills',$s);
 $conn->commit();}catch(Throwable $e){$conn->rollBack();throw $e;}
 foreach($payload['rounds']as$r){$a=AcademicBridge::saveRound(null,$r['semester'],$r['academic_year'],$r['start'],$r['end'],$r['status'],null,null,null,null,false);if(!$a->isSuccess())throw new RuntimeException($a->getMessage());}
 $authority=new SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn);
 foreach($payload['enterprise_bindings']as$b){$authority->verifyEnterprise(2,$b['enterprise_id'],true);$authority->bind(2,$b['account_id'],$b['enterprise_id']);}
 echo json_encode(['users'=>count($payload['users']),'enterprises'=>count($payload['enterprises']),'master_method'=>'Controlled isolated Tier-A import; role policy and bcrypt validated; enterprise verify/bind use actual adapters','academic_rounds'=>count($payload['rounds'])]);exit;
}
if($action==='topics'){
 foreach($payload['topics']as$t)required(invoke('CREATE_TOPIC',$t['lecturer_id'],fn()=>TopicBridge::createTopic($t,$t['lecturer_id']),['title_hash'=>hash('sha256',$t['title'])]),'CREATE_TOPIC');
 // Topic source stores timestamp through MySQL and natural content, without synthetic record labels.
 echo json_encode(['created'=>count($payload['topics']),'events'=>$events],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
if($action==='workflows'){
 $plan=$payload['registrations'];$approved=[];$pending=[];$rejected=[];$period=new SmartThesis\Modules\Evaluation\Application\BindDefenseAcademicPeriod(new SmartThesis\Modules\Defense\Infrastructure\SqlAcademicPeriodRepository($db));
 foreach($plan as$p){
  $s=$p['student_id'];$t=$p['topic_id'];$l=$p['lecturer_id'];
  $result=invoke('REGISTER_TOPIC',$s,fn()=>RegistrationBridge::registerTopic($s,$t),['topic_id'=>$t]);
  if(!$result['ok'])continue;$id=$result['data']['registration_id'];
  required(invoke('BIND_ACADEMIC_PERIOD',3,fn()=>$period->execute($id,1,3,['dean'],'Đối chiếu đợt đăng ký với hồ sơ học kỳ I năm học 2026-2027.'),['registration_id'=>$id]),'PERIOD_BINDING');
  if($p['outcome']==='pending'){$pending[]=$id;continue;}
  if($p['outcome']==='rejected'){required(invoke('REJECT_REGISTRATION',$l,fn()=>RegistrationBridge::rejectRegistration($id,$l,'Phạm vi đề tài chưa phù hợp với kế hoạch học tập; đề nghị trao đổi lại với cố vấn.'),['registration_id'=>$id]),'REJECT');$rejected[]=$id;continue;}
  required(invoke('APPROVE_REGISTRATION',$l,fn()=>RegistrationBridge::approveRegistration($id,$l),['registration_id'=>$id]),'APPROVE');$approved[]=['id'=>$id,'student_id'=>$s,'lecturer_id'=>$l,'topic_id'=>$t];
 }
 $file='/twin/private/approved_'.getenv('DB_NAME').'.json';file_put_contents($file,json_encode($approved));chmod($file,0600);
 echo json_encode(['approved'=>$approved,'pending'=>$pending,'rejected'=>$rejected,'events'=>$events],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
if($action==='documents'){
 $workflow=new UnifiedGradingWorkflow(new SqlUnifiedGradingRepository($db));
 foreach($payload['cases']as$c){$s=$c['student_id'];$id=$c['registration_id'];$l=$c['lecturer_id'];
  foreach($c['outlines']as$f){$file=['tmp_name'=>'/twin/'.$f['relative'],'name'=>$f['name'],'type'=>'application/pdf','error'=>0,'size'=>$f['bytes']];invoke('SUBMIT_OUTLINE',$s,fn()=>datasetOutline($s,$file),['registration_id'=>$id,'sha256'=>$f['sha256']]);}
  // Pending integrity is preserved. A legitimate rejection requests a revision without asserting a clean scan.
  if($c['revision_requested'])invoke('REVIEW_OUTLINE_REJECT',$l,fn()=>SubmissionBridge::reviewOutline($id,$l,'reject','Bổ sung mô hình dữ liệu và tiêu chí đánh giá trước buổi trao đổi tiếp theo.'),['registration_id'=>$id]);
  foreach($c['weekly']as$i=>$f){$file=['tmp_name'=>'/twin/'.$f['relative'],'name'=>$f['name'],'type'=>'application/pdf'];$r=invoke('SUBMIT_WEEKLY_REPORT',$s,fn()=>datasetWeekly($s,$id,$c['paper'][$i],$c['product'][$i],$file),['registration_id'=>$id,'version'=>$i+1,'sha256'=>$f['sha256']]);if($r['ok'])invoke('REVIEW_WEEKLY_REPORT',$l,fn()=>SubmissionBridge::reviewWeeklyReport($r['data']['report_id'],$l,$i===2?'approved':'revision_required',$c['feedback'][$i]),['report_id'=>$r['data']['report_id'],'version'=>$i+1]);}
  for($v=0;$v<$c['evaluation_drafts'];$v++){
   try{$view=$workflow->view($id,$l);$input=['binding'=>$view['context']['binding'],'record_version'=>$view['record_version'],'request_key'=>hash('sha256','twin:'.$id.':'.$v),'draft'=>['remark'=>$c['feedback'][$v%3],'evidence_refs'=>['registration:'.$id]]];invoke('SAVE_EVALUATION_DRAFT',$l,fn()=>$workflow->execute($id,$l,'save_draft',$input),['registration_id'=>$id,'version'=>$v+1]);}catch(Throwable$e){$events[]=['operation'=>'SAVE_EVALUATION_DRAFT','actor_id'=>$l,'result'=>['ok'=>false,'message'=>$e->getMessage()]];}
  }
 }
 echo json_encode(['events'=>$events],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
if($action==='query'){
 if(!preg_match('/^SELECT\b/i',ltrim($payload['sql'])))throw new RuntimeException('READ_ONLY_QUERY_REQUIRED');echo json_encode($db->fetchAll($payload['sql'],$payload['params']??[]),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
if($action==='negatives'){
 $a=$payload['approved'][0];$other=$payload['other_student'];$l2=$payload['other_lecturer'];$id=$a['id'];$l=$a['lecturer_id'];$s=$a['student_id'];$before=snapshot();$wf=new UnifiedGradingWorkflow(new SqlUnifiedGradingRepository($db));
 invoke('CROSS_STUDENT_WEEKLY_DENIED',$other,fn()=>SubmissionBridge::submitWeeklyReport($other,$id,1,'Nội dung ngoài phạm vi','Thử truy cập'),['expected'=>'DENY']);
 invoke('CROSS_LECTURER_REVIEW_DENIED',$l2,fn()=>SubmissionBridge::reviewOutline($id,$l2,'approve'),['expected'=>'DENY']);
 invoke('OUTLINE_APPROVAL_WITHOUT_SCAN_DENIED',$l,fn()=>SubmissionBridge::reviewOutline($id,$l,'approve'),['expected'=>'DENY']);
 invoke('OFFICIAL_FINALIZATION_POLICY_DENIED',3,fn()=>SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::finalizeGrade($id,3,['dean']),['expected'=>'DENY']);
 invoke('OFFICIAL_GRADING_DENIED',$l,fn()=>$wf->execute($id,$l,'finalize',[]),['expected'=>'DENY']);
 invoke('CROSS_STUDENT_FINAL_UPLOAD_DENIED',$other,fn()=>SubmissionBridge::submitFinalThesis($other,$id,[]),['expected'=>'DENY']);
 invoke('FINAL_UPLOAD_MISSING_APPROVED_OUTLINE_DENIED',$s,fn()=>SubmissionBridge::submitFinalThesis($s,$id,[]),['expected'=>'DENY']);
 invoke('INVALID_WEEK_DENIED',$s,fn()=>SubmissionBridge::submitWeeklyReport($s,$id,16,'Báo cáo','Sản phẩm'),['expected'=>'DENY']);
 $after=snapshot();echo json_encode(['events'=>$events,'protected_counts_before'=>$before,'protected_counts_after'=>$after,'academic_completion_not_manufactured'=>$before===$after],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
require __DIR__.'/qa_extra.php';
throw new RuntimeException('UNKNOWN_ACTION');
