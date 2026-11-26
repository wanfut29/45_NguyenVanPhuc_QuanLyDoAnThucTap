<?php
declare(strict_types=1);
require __DIR__.'/../config/db.php';require __DIR__.'/fixtures/unified_grading_test_fixture.php';
UnifiedGradingTestFixture::environmentGuard();$f=new UnifiedGradingTestFixture();$pass=0;$fail=0;$createdDocIds=[];
register_shutdown_function(function() use (&$createdDocIds,&$f):void{
 foreach($createdDocIds as $did){if((int)$did>0){execute("DELETE FROM audit_logs WHERE entity_type='ACADEMIC_DOCUMENT' AND entity_id=?",[(int)$did]);execute('DELETE FROM documents WHERE id=?',[(int)$did]);}}
 if(isset($f)&&method_exists($f,'cleanup')){$f->cleanup();}
});
function httpCheck(bool $value,string $label):void{global $pass,$fail;$value?$pass++:$fail++;echo ($value?'PASS ':'FAIL ').$label.PHP_EOL;}
$student=$f->actor('student');$other=$f->actor('student');$teacher=$f->actor('lecturer');$reg=$f->registration($student['id'],$teacher['id']);
$before=fetchOne('SELECT COUNT(*) AS n FROM grades')['n'];
$r=UnifiedGradingTestFixture::request('/academic-documents.php');httpCheck($r['status']===401,'Anonymous HTTP401');
$cookie=$f->login($student);$otherCookie=$f->login($other);
$r=UnifiedGradingTestFixture::request('/academic-documents.php?registration_id='.$reg,$cookie);httpCheck($r['status']===200,'Authorized editor HTTP200');
preg_match('/name="csrf_token" value="([a-f0-9]+)"/',$r['body'],$m);$csrf=$m[1] ?? '';
httpCheck(strlen($csrf)===64,'Real session CSRF field');
$payload=['action'=>'create','registration_id'=>$reg,'template'=>'BM17','request_id'=>bin2hex(random_bytes(16)),'fields'=>['request_type'=>'Điều chỉnh','reason'=>'SYNTHETIC thử nghiệm','requested_change'=>'Đề nghị chưa được phê duyệt']];
$r=UnifiedGradingTestFixture::request('/academic-documents.php',$cookie,$payload);httpCheck($r['status']===403,'Missing CSRF denied');
$payload['csrf_token']=$csrf;$bad=$payload;$bad['fields']['score']='10';
$r=UnifiedGradingTestFixture::request('/academic-documents.php',$cookie,$bad);httpCheck($r['status']===422,'Legacy score field HTTP422');
$r=UnifiedGradingTestFixture::request('/academic-documents.php?registration_id='.$reg,$otherCookie);httpCheck($r['status']===403,'Other student scope HTTP403');
$r=UnifiedGradingTestFixture::request('/academic-documents.php',$cookie,$payload);httpCheck($r['status']===303,'Actual draft save HTTP303');
preg_match('/Location: ([^\r\n]+)/i',$r['headers'],$location);$target=$location[1] ?? '';parse_str(parse_url($target,PHP_URL_QUERY) ?: '',$query);$id=(int)($query['id'] ?? 0);if($id>0){$createdDocIds[]=$id;}httpCheck($id>0,'Server document identifier');
if($id){
 $r=UnifiedGradingTestFixture::request('/academic-documents.php?action=view&id='.$id,$cookie);httpCheck($r['status']===200 && str_contains($r['body'],'Phiên bản 1'),'Saved document real UI');
 $r=UnifiedGradingTestFixture::request('/academic-documents.php?action=pdf&id='.$id,$cookie);httpCheck($r['status']===200 && str_starts_with($r['body'],'%PDF-'),'Authorized actual PDF download');
 $r=UnifiedGradingTestFixture::request('/academic-documents.php?action=pdf&id='.$id,$otherCookie);httpCheck($r['status']===403 && !str_contains($r['body'],'SYNTHETIC thử nghiệm'),'Cross-user PDF denied without private text');
 $r=UnifiedGradingTestFixture::request('/academic-documents.php?action=edit&id='.$id,$cookie);httpCheck($r['status']===405,'GET cannot edit');
 $r=UnifiedGradingTestFixture::request('/academic-documents.php',$cookie,$payload);httpCheck($r['status']===303,'HTTP create replay accepted');
}
httpCheck(fetchOne('SELECT COUNT(*) AS n FROM grades')['n']===$before,'HTTP leaves academic grades unchanged');
$private=tempnam('/tmp','docforms_browser_');chmod($private,0600);
file_put_contents($private,json_encode(['student'=>$student,'other'=>$other,'registration'=>$reg,'document'=>$id]));
file_put_contents('/tmp/docforms_browser_latest_path',$private);
echo "TOTAL $pass/".($pass+$fail).PHP_EOL;exit($fail?1:0);
