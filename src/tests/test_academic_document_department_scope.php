<?php
declare(strict_types=1);
require __DIR__.'/../config/db.php';
require __DIR__.'/fixtures/unified_grading_test_fixture.php';
use SmartThesis\Modules\Academic\Application\AcademicDocumentWorkflow;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicDocumentRepository;
use SmartThesis\Modules\Academic\Presentation\AcademicDocumentRenderer;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
UnifiedGradingTestFixture::environmentGuard();$f=new UnifiedGradingTestFixture();$pass=0;$fail=0;
function checkScope(bool $ok,string $label):void{global $pass,$fail;$ok?$pass++:$fail++;echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;}
function scopeDenied(callable $fn,string $label):void{try{$fn();checkScope(false,$label);}catch(DomainException $e){checkScope($e->getMessage()==='OBJECT_SCOPE_DENIED',$label);}}
function deptActor(string $role,?string $dept,string $name):array{global $f;$a=$f->actor($role);execute('UPDATE users SET department=?,full_name=? WHERE id=?',[$dept,$name,$a['id']]);return $a;}
function deptRound(string $tag):int{execute("INSERT INTO registration_rounds(semester,academic_year,start_date,end_date,status) VALUES(?,'2026-2027','2026-10-01','2026-12-31','open')",[$tag]);return lastId();}
function moveRound(int $registration,int $round):void{ $r=fetchOne('SELECT topic_id FROM registrations WHERE id=?',[$registration]);if(!fetchOne('SELECT topic_id FROM topic_offerings WHERE topic_id=? AND round_id=?',[$r['topic_id'],$round]))execute('INSERT INTO topic_offerings(topic_id,round_id) VALUES(?,?)',[$r['topic_id'],$round]);execute('UPDATE registrations SET round_id=? WHERE id=?',[$round,$registration]);}
function httpScope(string $path,string $cookie,bool $json=false):array{
 if(!$json)return UnifiedGradingTestFixture::request($path,$cookie);
 $ch=curl_init('http://127.0.0.1'.$path);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_COOKIEFILE=>$cookie,CURLOPT_TIMEOUT=>15]);
 $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$n=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);curl_close($ch);if(!is_string($raw))throw new RuntimeException('HTTP_TRANSPORT_FAILED');
 return ['status'=>$status,'headers'=>substr($raw,0,$n),'body'=>substr($raw,$n)];
}
$admin=deptActor('admin',null,'SECURITY SYNTHETIC ADMIN');$teacher=deptActor('lecturer','SEC_FAC_A','SECURITY SYNTHETIC TEACHER');
$da=deptActor('dean','SEC_FAC_A','SECURITY DEAN A');$sa=deptActor('secretary','SEC_FAC_A','SECURITY SECRETARY A');
$db=deptActor('dean','SEC_FAC_B','SECURITY DEAN B');$sb=deptActor('secretary','SEC_FAC_B','SECURITY SECRETARY B');$missing=deptActor('dean',null,'SECURITY UNSCOPED DEAN');
$sta=deptActor('student','SEC_FAC_A','PRIVATE_FACULTY_A_SENTINEL');$stb=deptActor('student','SEC_FAC_B','PRIVATE_FACULTY_B_SENTINEL');
$round=deptRound('SECURITY_MIXED');$emptyRound=deptRound('SECURITY_EMPTY');
$createdDocIds=[];$createdRegIds=[];$createdRoundIds=[$round,$emptyRound];
register_shutdown_function(function() use (&$createdDocIds,&$createdRegIds,&$createdRoundIds,&$f):void{
    foreach($createdDocIds as $did){if((int)$did>0){execute('DELETE FROM documents WHERE id=?',[(int)$did]);}}
    foreach($createdRegIds as $rid){if((int)$rid>0){execute('DELETE FROM registrations WHERE id=?',[(int)$rid]);}}
    foreach($createdRoundIds as $rnd){if((int)$rnd>0){execute('UPDATE registrations SET round_id=NULL WHERE round_id=?',[(int)$rnd]);execute('DELETE FROM topic_offerings WHERE round_id=?',[(int)$rnd]);execute('DELETE FROM registration_rounds WHERE id=?',[(int)$rnd]);}}
    if(isset($f)&&method_exists($f,'cleanup')){$f->cleanup();}
});
$ra=$f->registration($sta['id'],$teacher['id']);$rb=$f->registration($stb['id'],$teacher['id']);moveRound($ra,$round);moveRound($rb,$round);$createdRegIds=[$ra,$rb];
$key=sodium_crypto_sign_keypair();$signer=new ConfiguredEd25519CredentialSigner(bin2hex(sodium_crypto_sign_secretkey($key)),bin2hex(sodium_crypto_sign_publickey($key)));
$keys=static fn(int $a,string $c,array $s,string $slot):array=>['signer'=>$signer,'classification'=>'SYNTHETIC_TEST_ONLY','delegation_ref'=>'SYNTHETIC_APPLICATION_ONLY_NOT_SCHOOL_AUTHORITY'];
$w=new AcademicDocumentWorkflow(new SqlAcademicDocumentRepository($conn),new Rfc8785Canonicalizer(),$keys,AcademicDocumentRenderer::pdf(...));
$scope=['round_id'=>$round];$fields=['notes'=>'Synthetic department security regression'];$token=static fn():string=>bin2hex(random_bytes(16));
$before=fetchAll('SELECT * FROM grades ORDER BY id');$regsBefore=fetchAll('SELECT * FROM registrations ORDER BY id');
$a=$w->create($da['id'],'BM15',$scope,$fields,$token());$b=$w->create($db['id'],'BM15',$scope,$fields,$token());$mix=$w->create($admin['id'],'BM15',$scope,$fields,$token());
$unknown=$w->create($admin['id'],'BM15',['round_id'=>$emptyRound],$fields,$token());
$createdDocIds=array_merge($createdDocIds,[$a['id'],$b['id'],$mix['id'],$unknown['id']]);
checkScope(count($a['payload']['source']['rows'])===1 && $a['payload']['source']['rows'][0]['department']==='SEC_FAC_A','New A snapshot contains only A');
checkScope(count($mix['payload']['source']['rows'])===2,'Admin snapshot contains both departments without truncation');
foreach([$da,$sa] as $actor){checkScope($w->view($actor['id'],$a['id'])['id']===$a['id'],'A manager own faculty view '.$actor['id']);scopeDenied(fn()=>$w->view($actor['id'],$b['id']),'A manager B snapshot denied '.$actor['id']);}
foreach([$db,$sb] as $actor){checkScope($w->view($actor['id'],$b['id'])['id']===$b['id'],'B manager own faculty view '.$actor['id']);scopeDenied(fn()=>$w->view($actor['id'],$a['id']),'B manager A snapshot denied '.$actor['id']);}
foreach([$da,$sa,$db,$sb] as $actor){scopeDenied(fn()=>$w->view($actor['id'],$mix['id']),'Mixed snapshot denied '.$actor['id']);scopeDenied(fn()=>$w->view($actor['id'],$unknown['id']),'Unknown snapshot denied '.$actor['id']);}
scopeDenied(fn()=>$w->view($missing['id'],$a['id']),'Missing actor department denied');
$legacy=$a;unset($legacy['payload']['source']['department_scope']);$legacyId=(new SqlAcademicDocumentRepository($conn))->create($legacy);$createdDocIds[]=$legacyId;
checkScope($w->view($sa['id'],$legacyId)['id']===$legacyId,'Legacy same faculty proven by row identities remains available');
scopeDenied(fn()=>$w->view($sb['id'],$legacyId),'Historical A snapshot denied to B');
$unknownSource=$a;$unknownSource['payload']['source']['rows'][0]['department']=null;$unknownId=(new SqlAcademicDocumentRepository($conn))->create($unknownSource);$createdDocIds[]=$unknownId;
scopeDenied(fn()=>$w->view($da['id'],$unknownId),'Missing stored student department denied');
$conflict=$a;$conflict['payload']['source']['department_scope']='SEC_FAC_B';$conflictId=(new SqlAcademicDocumentRepository($conn))->create($conflict);$createdDocIds[]=$conflictId;
scopeDenied(fn()=>$w->view($da['id'],$conflictId),'Conflicting frozen association denied even to creator');
$signed=$w->sign($admin['id'],$mix['id'],1,'delegated',$token());$signedBytes=$w->download($admin['id'],$mix['id']);$storedSigned=fetchOne('SELECT content FROM documents WHERE id=?',[$mix['id']])['content'];
checkScope($w->verify($admin['id'],$mix['id'])['status']==='LOCAL_APPLICATION_SIGNATURE_VALID','Real synthetic mixed signature cryptographically valid');
scopeDenied(fn()=>$w->download($da['id'],$mix['id']),'Signed mixed artifact denied without cropping');
scopeDenied(fn()=>$w->proof($sa['id'],$mix['id']),'Signed mixed proof denied');
checkScope(fetchOne('SELECT content FROM documents WHERE id=?',[$mix['id']])['content']===$storedSigned && hash('sha256',$signedBytes)===$signed['frozen']['pdf_hash'],'Denied reads preserve full signed envelope/PDF bytes');
$cookies=[];foreach(['da'=>$da,'sa'=>$sa,'db'=>$db,'sb'=>$sb,'missing'=>$missing,'admin'=>$admin] as $label=>$actor)$cookies[$label]=$f->login($actor);
foreach(['da','sa','db','sb'] as $label){$own=in_array($label,['da','sa'],true)?$a:$b;$foreign=$own['id']===$a['id']?$b:$a;$sentinel=$foreign['id']===$a['id']?'PRIVATE_FACULTY_A_SENTINEL':'PRIVATE_FACULTY_B_SENTINEL';
 foreach(['view','pdf','proof','json'] as $action){$routeAction=$action==='json'?'view':$action;$r=httpScope('/academic-documents.php?action='.$routeAction.'&id='.$foreign['id'],$cookies[$label],$action==='json');checkScope($r['status']===403 && !str_contains($r['body'],$sentinel),'HTTP foreign '.$action.' denied '.$label);}
 foreach([$mix,$unknown] as $blocked){foreach(['view','pdf','proof'] as $action){$r=httpScope('/academic-documents.php?action='.$action.'&id='.$blocked['id'],$cookies[$label]);checkScope($r['status']===403 && !str_contains($r['body'],'PRIVATE_FACULTY_'),'HTTP mixed/unknown '.$action.' denied '.$label.' '.$blocked['id']);}}
 foreach(['view','pdf','proof'] as $action){$r=httpScope('/academic-documents.php?action='.$action.'&id='.$own['id'],$cookies[$label]);checkScope($r['status']===200 && ($action!=='pdf' || str_starts_with($r['body'],'%PDF-')),'HTTP own '.$action.' succeeds '.$label);}
 $r=httpScope('/academic-documents.php?action=list&round_id='.$round,$cookies[$label],true);$out=json_decode($r['body'],true);$ids=array_column($out['documents']??[],'id');checkScope($r['status']===200 && in_array($own['id'],$ids) && !in_array($foreign['id'],$ids) && !in_array($mix['id'],$ids),'JSON listing hides foreign and mixed documents '.$label);
 $r=httpScope('/academic-documents.php?action=view&id='.$foreign['id'].'&round_id='.$emptyRound,$cookies[$label],true);checkScope($r['status']===403,'Client round override grants no authority '.$label);
 $r=httpScope('/academic-documents.php?action=view&id='.$foreign['id'].'&department=SEC_FAC_B',$cookies[$label],true);checkScope($r['status']===422 && !str_contains($r['body'],$sentinel),'Client department override rejected '.$label);
 $r=httpScope('/academic-documents.php?action=view&id='.$foreign['id'],$cookies[$label]);checkScope(str_contains(strtolower($r['headers']),'no-store'),'Denied response cannot be cached '.$label);
}
$r=httpScope('/academic-documents.php?action=view&id='.$a['id'],$cookies['missing'],true);checkScope($r['status']===403,'HTTP missing department fails closed');
// Trusted current assignments must agree with the historical snapshot too.
execute("UPDATE users SET department='SEC_FAC_B' WHERE id=?",[$sta['id']]);
scopeDenied(fn()=>$w->view($da['id'],$a['id']),'Transferred student denies previous faculty');scopeDenied(fn()=>$w->view($db['id'],$a['id']),'Transferred student cannot leak old faculty snapshot to new faculty');
execute("UPDATE users SET department='SEC_FAC_A' WHERE id=?",[$sta['id']]);
checkScope(fetchAll('SELECT * FROM grades ORDER BY id')===$before && fetchAll('SELECT * FROM registrations ORDER BY id')===$regsBefore,'Reads leave grades and registrations unchanged');
$staleToken=$token();try{$w->edit($da['id'],$a['id'],999,$fields,$staleToken);checkScope(false,'Version conflict retained');}catch(DomainException $e){checkScope($e->getMessage()==='VERSION_CONFLICT','Version conflict retained');}
$edited=$w->edit($da['id'],$a['id'],1,$fields,$staleToken);checkScope($edited['revision']===2,'Authorized edit remains operational');checkScope($w->edit($da['id'],$a['id'],1,$fields,$staleToken)['revision']===2,'Replay remains idempotent');
// Vietnamese UTF-8 case variants of the same faculty name must resolve consistently across SQL and PHP.
$deanVn=deptActor('dean','Khoa Công nghệ thông tin','SECURITY DEAN VN LOWER');
$studentVn=deptActor('student','Khoa Công nghệ Thông tin','SECURITY STUDENT VN TITLE');
$regVn=$f->registration($studentVn['id'],$teacher['id']);
$createdRegIds[]=$regVn;
moveRound($regVn,$round);
$ctxVn=$w->context($deanVn['id'],['registration_id'=>$regVn]);
checkScope((int)($ctxVn['scope']['registration_id'] ?? 0)===$regVn,'UTF-8 case-variant same faculty context succeeds');
$docVn=$w->create($deanVn['id'],'BM11',['registration_id'=>$regVn],['purpose'=>'Hợp tác đào tạo','recipient'=>'Đơn vị tiếp nhận','valid_until'=>'2026-12-31'],$token());
$createdDocIds[]=$docVn['id'];
checkScope($w->view($deanVn['id'],$docVn['id'])['id']===$docVn['id'],'UTF-8 case-variant same faculty view succeeds');
scopeDenied(fn()=>$w->view($db['id'],$docVn['id']),'UTF-8 case-variant still denies foreign faculty');
$deanVnCookie=$f->login($deanVn);
$rVnHttp=httpScope('/academic-documents.php?registration_id='.$regVn,$deanVnCookie);
checkScope($rVnHttp['status']===200,'HTTP registration_id for UTF-8 case-variant same faculty returns 200');
$rForeignHttp=httpScope('/academic-documents.php?registration_id='.$regVn,$cookies['db']);
checkScope($rForeignHttp['status']===403,'HTTP registration_id for UTF-8 case-variant denies foreign faculty with 403');
file_put_contents('/tmp/docforms_department_browser.json',json_encode(['actors'=>['da'=>$da,'sa'=>$sa,'db'=>$db,'sb'=>$sb],'own'=>$a['id'],'foreign'=>$b['id'],'mixed'=>$mix['id'],'round'=>$round],JSON_THROW_ON_ERROR));chmod('/tmp/docforms_department_browser.json',0600);
echo 'TOTAL '.$pass.'/'.($pass+$fail).PHP_EOL;exit($fail?1:0);
