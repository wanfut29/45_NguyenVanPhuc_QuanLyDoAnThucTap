<?php
declare(strict_types=1);
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../services/DocumentGeneratorService.php';
require_once __DIR__.'/../services/DocumentVerificationReference.php';
require_once __DIR__.'/../includes/SimpleQR.php';
use App\Services\DocumentVerificationReference as Ref;
use App\Services\LocalQRGenerator as QR;

if (getenv('DOCUMENT_QR_TEST_DISPOSABLE') !== 'YES' || getenv('DOMAIN_TEST_DB_OWNER') !== 'TEST_DISPOSABLE' || getenv('APP_ENV') !== 'local') {
    throw new RuntimeException('DISPOSABLE_SYNTHETIC_RUNTIME_REQUIRED');
}
$out=getenv('DOCUMENT_QR_EVIDENCE_DIR');
if (!$out || !is_dir($out)) throw new RuntimeException('EVIDENCE_DIRECTORY_REQUIRED');
$passed=0;$total=0;
function check(bool $ok,string $label): void {global $passed,$total;++$total;if($ok)++$passed;echo ($ok?'PASS ':'FAIL ').$label."\n";}
function http(string $path): array {
    $c=curl_init('http://127.0.0.1'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);
    $body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);return [$code,(string)$body];
}
putenv('APP_URL=http://127.0.0.1:8098');
$raw='0123456789abcdef0123456789abcdef';
$public=Ref::publicToken($raw);
check($public!==$raw && strlen($public)===64,'public reference distinct from onboarding bearer');
check(Ref::publicToken('invalid')===null,'invalid issuance token rejected');
foreach (['<script>','',[],str_repeat('a',63),'../etc/passwd'] as $bad) check(!Ref::validPublicToken($bad),'invalid public identifier rejected');
$base=['status'=>'issued','issued_at'=>'2026-01-01 00:00:00','qr_token'=>$raw];
check(Ref::letterUrl($base)==='http://127.0.0.1:8098/verify-letter.php?token='.$public,'configured route reference');
$_SERVER['HTTP_HOST']='attacker.invalid';
check(str_starts_with((string)Ref::letterUrl($base),'http://127.0.0.1:8098/'),'Host header cannot poison QR');
foreach (['https://good.invalid/?x=<script>','http://remote.invalid','https://user:pass@site.invalid','https://site.invalid/../admin','javascript:alert(1)','https://host.invalid%0aattacker',''] as $url) {
    putenv('APP_URL='.$url);check(Ref::letterUrl($base)===null,'invalid/unconfigured public origin fails closed');
}
putenv('APP_URL=http://127.0.0.1:8098');
foreach (['<script>alert(1)</script>',"bad\npayload",''] as $bad) {
    try {QR::generateBase64($bad);$rejected=false;} catch (InvalidArgumentException) {$rejected=true;}
    check($rejected,'unsafe QR input rejected');
}
$qr=QR::generateBase64(Ref::letterUrl($base));
check(str_starts_with($qr,'data:image/png;base64,'),'real offline PNG');
check(SimpleQR::getBase64(Ref::letterUrl($base))===$qr,'legacy helper delegates canonical encoder');
file_put_contents($out.'/standalone.png',base64_decode(substr($qr,strpos($qr,',')+1)));
$student=(int)fetchOne("SELECT id FROM users WHERE username='sv0001'")['id'];
$reg=(int)fetchOne('SELECT id FROM registrations WHERE student_id=? LIMIT 1',[$student])['id'];
$fixtureSuffix=bin2hex(random_bytes(6));
execute("INSERT INTO enterprises(name,tax_code,email) VALUES ('QR SYNTHETIC enterprise',?,?)",['QR-TEST-'.$fixtureSuffix,'qr-fixture-'.$fixtureSuffix.'@test.invalid']);
$enterprise=(int)lastId();
$cases=[
 'issued'=>['issued',str_repeat('1',32),'2026-01-01 00:00:00'],
 'pending'=>['pending',str_repeat('2',32),null],
 'lost'=>['lost',str_repeat('3',32),'2026-01-01 00:00:00'],
 'canceled'=>['canceled',str_repeat('4',32),'2026-01-01 00:00:00'],
 'missing-token'=>['issued',null,'2026-01-01 00:00:00'],
 'missing-issued-date'=>['issued',str_repeat('5',32),null],
 'issued-long'=>['issued',str_repeat('6',32),'2026-01-01 00:00:00'],
];
$manifest=['standalone'=>['file'=>'standalone.png','payload'=>Ref::letterUrl($base)],'pdfs'=>[]];
$service=new App\Services\DocumentGeneratorService($conn);
foreach($cases as $name=>[$status,$token,$date]) {
    $token=$token===null?null:substr(hash('sha256','qr-fixture:'.$fixtureSuffix.':'.$name),0,32);
    if($name==='issued-long') execute("UPDATE enterprises SET name=? WHERE id=?",[str_repeat('ĐƠN VỊ TỔNG HỢP SYNTHETIC ',6),$enterprise]);
    execute('INSERT INTO introduction_letters(student_id,enterprise_id,registration_id,status,qr_token,issued_at) VALUES(?,?,?,?,?,?)',[$student,$enterprise,$reg,$status,$token,$date]);
    $id=(int)lastId();if ($name==='issued') $issuedLetterId=$id;$before=fetchOne('SELECT * FROM introduction_letters WHERE id=?',[$id]);
    $pdf=$service->generateIntroductionLetter($id);
    check(str_starts_with($pdf,'%PDF-'),'actual PDF '.$name);
    $after=fetchOne('SELECT * FROM introduction_letters WHERE id=?',[$id]);
    check($before===$after,'PDF read preserves issuance/lifecycle '.$name);
    file_put_contents($out.'/'.$name.'.pdf',$pdf);
    $url=Ref::letterUrl($before);
    $manifest['pdfs'][]=['file'=>$name.'.pdf','payload'=>$url,'unavailable'=>$url===null];
    $ref=Ref::publicToken($token);
    if ($ref!==null) {
        [$code,$body]=http('/verify-letter.php?token='.$ref);
        $expected=$url!==null?200:404;
        check($code===$expected,'route lifecycle '.$name);
        check(!str_contains($body,'SYNTHETIC sv0001')&&!str_contains($body,'sv0001')&&!str_contains($body,'qr-fixture@test.invalid')&&!str_contains($body,'QR SYNTHETIC enterprise'),'no public PII '.$name);
        check(str_contains($body,'Blockchain: NOT_APPLICABLE')&&!str_contains($body,'CHAIN_ANCHOR_VERIFIED'),'no invented chain status '.$name);
        check(($code===200)===str_contains($body,'<p data-document-status>ISSUED</p>'),'truthful public issued status '.$name);
        // Public digest must not resolve the legacy onboarding bearer.
        check(fetchOne('SELECT id FROM introduction_letters WHERE qr_token=?',[$ref])===null,'public reference grants no onboarding authority '.$name);
    }
}
$cookie=tempnam(sys_get_temp_dir(),'qr_doc_cookie_');
function authenticatedRequest(string $path,string $cookie,?array $post=null): array {
    $c=curl_init('http://127.0.0.1'.$path);
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie]);
    if($post!==null) curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post)]);
    $body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);return [$code,(string)$body];
}
[$loginCode]=authenticatedRequest('/login.php',$cookie,['username'=>'sv0001','password'=>'Data0@Synth!2024']);
check($loginCode===302,'existing PDF entrypoint student authenticated');
[$code,$pdf]=authenticatedRequest('/api/download-letter.php?id='.$issuedLetterId,$cookie);
check($code===200&&str_starts_with($pdf,'%PDF-'),'owned document actual HTTP PDF export');
if($code===200&&str_starts_with($pdf,'%PDF-')) file_put_contents($out.'/issued.pdf',$pdf);
unlink($cookie);
$otherCookie=tempnam(sys_get_temp_dir(),'qr_doc_other_');
[$loginCode]=authenticatedRequest('/login.php',$otherCookie,['username'=>'aux_student2','password'=>'Data0@Synth!2024']);
check($loginCode===302,'other student authenticated');
[$code,$body]=authenticatedRequest('/api/download-letter.php?id='.$issuedLetterId,$otherCookie);
check(!str_starts_with($body,'%PDF-')&&str_contains($body,'không có quyền'),'cross-student PDF denied');
unlink($otherCookie);
[$code,$body]=http('/api/download-letter.php?id='.$issuedLetterId);
check($code===302&&!str_starts_with($body,'%PDF-'),'anonymous private PDF denied');
check($service->generateIntroductionLetter(-1)==='','invalid document produces no PDF');
foreach (['?id=1','?hash='.str_repeat('a',64),'?token%5B%5D=x','?token=%3Cscript%3Ealert(1)%3C/script%3E','?token='.str_repeat('a',64)] as $q) {
    [$code,$body]=http('/verify-letter.php'.$q);
    check(in_array($code,[400,404],true)&&!str_contains($body,'<p data-document-status>ISSUED</p>')&&!str_contains($body,'<script>'),'invalid reference cannot verify/XSS '.$q);
}
[$code,$body]=http('/verify-academic-credential.php?token='.str_repeat('a',64));
check($code===404,'unissued academic credential remains unpublished');
foreach (['completion-certificate.php','copyright-certificate.php'] as $f) {
    $s=file_get_contents(__DIR__.'/../student/'.$f);
    check(str_contains($s,'NOT_SUPPORTED')&&!str_contains($s,'api.qrserver.com'),'unsupported certificate QR explicit '.$f);
}
file_put_contents($out.'/manifest.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
echo "DOCUMENT_QR_TESTS $passed/$total\n";
exit($passed===$total?0:1);
