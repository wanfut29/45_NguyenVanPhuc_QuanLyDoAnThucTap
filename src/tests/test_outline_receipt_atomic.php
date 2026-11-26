<?php
declare(strict_types=1);
require __DIR__.'/fixtures/unified_grading_test_fixture.php';
UnifiedGradingTestFixture::environmentGuard();
require __DIR__.'/../config/db.php';
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection as DB;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge as S;
$f=new UnifiedGradingTestFixture();$_SERVER['REMOTE_ADDR']='127.0.0.1';$results=[];$proof=[];
function demand(bool $v,string $why):void{if(!$v)throw new RuntimeException($why);}
function check(string $id,callable $fn):void{global$results;try{$fn();$results[$id]='PASS';}catch(Throwable$e){$results[$id]='FAIL: '.$e->getMessage();}}
function document(string $text):string{$d=new Dompdf\Dompdf();$d->loadHtml('<p>'.htmlspecialchars($text).'</p>');$d->render();$p=tempnam('/tmp','05f_doc_');file_put_contents($p,$d->output());return$p;}
function fixture():array{global$f;$s=$f->actor('student');$l=$f->actor('lecturer');execute('UPDATE users SET gpa=3.5,credits_accumulated=150,conduct_points=90,thesis_eligible=1 WHERE id=?',[$s['id']]);$id=$f->registration($s['id'],$l['id']);execute("UPDATE registrations SET outline_status='none',final_submission_status='none',eligible_for_defense=0,start_date=NULL WHERE id=?",[$id]);return[$s,$l,$id];}
function state(int$id):array{return fetchOne('SELECT outline_file,outline_content_hash,outline_status,plagiarism_status,plagiarism_score,outline_vector,start_date,plagiarism_report FROM registrations WHERE id=?',[$id]);}
function successAudits(int$id):int{return(int)fetchOne("SELECT COUNT(*) n FROM audit_logs WHERE action='SUBMIT_OUTLINE' AND entity_id=?",[$id])['n'];}
function intent(string$cookie):array{$r=UnifiedGradingTestFixture::request('/student/my-registration.php',$cookie);demand($r['status']===200,'form HTTP200');preg_match('/formData.set\(\x27csrf_token\x27,\s*"([^"]+)"/',$r['body'],$c);preg_match('/formData.set\(\x27receipt_intent\x27,\s*"([^"]+)"/',$r['body'],$t);demand(!empty($c[1])&&!empty($t[1]),'server intent/csrf present');return['csrf_token'=>$c[1],'receipt_intent'=>$t[1]];}
function request05f(string$cookie,array$fields,string$file,string$name='outline.pdf'):array{$ch=curl_init('http://127.0.0.1/api/submit_outline_ajax.php');curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$fields+['outline_file'=>new CURLFile($file,'application/pdf',$name)],CURLOPT_TIMEOUT=>20]);$raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return['http'=>$status,'body'=>json_decode((string)$raw,true),'raw'=>$raw];}
[$s,$l,$id]=fixture();$cookie=$f->login($s);$ctx=intent($cookie);$file=document('Atomic receipt immutable initial alpha synthetic research methodology');$r=request05f($cookie,$ctx,$file);$first=state($id);
check('HTTP_PENDING',function()use($r,$first){demand($r['http']===200&&($r['body']['code']??'')==='RECEIPT_SAVED','saved response');demand($first['outline_status']==='pending'&&$first['plagiarism_score']===null&&$first['outline_vector']===null&&$first['start_date']===null,'pending no fake authority');});
check('REPLAY_RENAMED_IMMUTABLE',function()use($cookie,$ctx,$file,$id,$first){$n=successAudits($id);$r=request05f($cookie,$ctx,$file,'renamed.pdf');demand(($r['body']['code']??'')==='IDEMPOTENT_REPLAY'&&state($id)===$first&&successAudits($id)===$n,'stable pointer/envelope/audit');});
$changed=document('Atomic receipt changed omega synthetic content with independent design');
check('STALE_PAYLOAD_CONFLICT',function()use($cookie,$ctx,$changed,$id,$first){$r=request05f($cookie,$ctx,$changed);demand($r['http']===409&&($r['body']['code']??'')==='VERSION_CONFLICT'&&state($id)===$first,'stale expected revision rejected');});
check('FORGED_INTENT',function()use($cookie,$ctx,$changed,$id,$first){$x=$ctx;$x['receipt_intent']=str_repeat('a',48);$r=request05f($cookie,$x,$changed);demand($r['http']===403&&($r['body']['code']??'')==='INVALID_RECEIPT_INTENT'&&state($id)===$first,'unissued intent denied');});
check('FORGED_VERSION_SCOPE',function()use($cookie,$ctx,$changed,$id,$first){$r=request05f($cookie,$ctx+['expected_version'=>str_repeat('b',64),'registration_id'=>$id+1],$changed);demand($r['http']===400&&($r['body']['code']??'')==='UNKNOWN_FIELD'&&state($id)===$first,'client version/scope cannot grant authority');});
check('LEGACY_SNAPSHOT_NOT_REFRESHED',function()use($cookie,$changed,$id,$first){
    $fresh=intent($cookie);
    $r=request05f($cookie,['csrf_token'=>$fresh['csrf_token']],$changed);
    demand($r['http']===409&&($r['body']['code']??'')==='VERSION_CONFLICT'&&state($id)===$first,'GET cannot silently renew a legacy replay identity');
});
check('FRESH_FORM_GENUINE_RESUBMISSION',function()use($cookie,$changed,$id,$first){$fresh=intent($cookie);$r=request05f($cookie,$fresh,$changed);demand($r['http']===200&&($r['body']['code']??'')==='RECEIPT_SAVED'&&state($id)['outline_file']!==$first['outline_file']&&successAudits($id)===2,'explicit new server version allows genuine update');$storage=new SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter();demand($storage->exists($first['outline_file']),'old referenced historical file retained');});
check('AUTHORITATIVE_SCOPE_CHANGE',function()use($cookie,$file,$id,$l,$f){
    $old=intent($cookie);$newSupervisor=$f->actor('lecturer');
    execute('UPDATE registrations SET lecturer_id=? WHERE id=?',[$newSupervisor['id'],$id]);
    $before=state($id);$r=request05f($cookie,$old,$file);
    demand($r['http']===409&&($r['body']['code']??'')==='VERSION_CONFLICT'&&state($id)===$before,'stale scope does not replay across changed supervision');
    execute('UPDATE registrations SET lecturer_id=? WHERE id=?',[$l['id'],$id]);
});
[$other,$ol,$oid]=fixture();$otherCookie=$f->login($other);$otherCtx=intent($otherCookie);$otherBefore=state($oid);
check('CROSS_ACCOUNT_INTENT',function()use($otherCookie,$otherCtx,$ctx,$file,$oid,$otherBefore){$x=$otherCtx;$x['receipt_intent']=$ctx['receipt_intent'];$r=request05f($otherCookie,$x,$file);demand($r['http']===403&&state($oid)===$otherBefore,'foreign session intent denied');});
check('APPROVAL_STILL_BLOCKED',function()use($id,$l){$before=state($id);$r=S::reviewOutline($id,$l['id'],'approve');demand($r->isFailure()&&$r->getErrorCode()==='INTEGRITY_PENDING'&&state($id)===$before,'pending approval no write');});
[$ts,$tl,$tid]=fixture();$tc=$f->login($ts);$ti=intent($tc);$timeout=document('Exclusive bounded content mutex timeout delta synthetic academic file');
$scan=(new SmartThesis\Modules\Submission\Infrastructure\OutlineIntegrityScan(new SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionRepository()))->scanOutline($tid,$timeout);
$name='st:outline:v1:'.substr($scan['hash'],0,48);$db=DB::getInstance();$db->fetchOne('SELECT GET_LOCK(?,0) AS acquired',[$name]);$before=state($tid);$t=microtime(true);$timed=request05f($tc,$ti,$timeout);$elapsed=microtime(true)-$t;$db->fetchOne('SELECT RELEASE_LOCK(?) AS released',[$name]);
check('CONTENT_MUTEX_TIMEOUT',function()use($timed,$elapsed,$tid,$before){demand($timed['http']===409&&($timed['body']['code']??'')==='CONTENT_LOCK_TIMEOUT'&&$elapsed<16&&state($tid)===$before,'bounded mutex timeout, no DB mutation');});
check('TIMEOUT_STAGING_CLEANUP',function()use($tid){demand(glob(getenv('STORAGE_LOCAL_PATH').'/outlines/reg_'.$tid.'_*')===[],'unreferenced loser staging removed');});
check('LOCK_RELEASE',function()use($name,$db){demand($db->fetchOne('SELECT IS_USED_LOCK(?) AS owner',[$name])['owner']===null,'named lock released');});
$proof=['timeout_seconds'=>$elapsed,'timeout_http'=>$timed['http'],'audit_count'=>successAudits($id),'receipt'=>json_decode(state($id)['plagiarism_report'],true)];
echo json_encode(['results'=>$results,'proof'=>$proof,'external_requests'=>0],JSON_PRETTY_PRINT)."\n";exit(count(array_filter($results,fn($s)=>$s!=='PASS'))?1:0);
