<?php
declare(strict_types=1);
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../services/NotificationService.php';
require_once __DIR__.'/../services/LocalQRGenerator.php';
if (!in_array(getenv('DB_NAME'), ['st_aux_restore_test','st_aux_restore_test_v2'], true)) { throw new RuntimeException('DISPOSABLE_ONLY'); }
$pass=0;$fail=0;
function verify(bool $ok,string $name): void {global $pass,$fail;$ok?$pass++:$fail++;echo ($ok?'PASS ':'FAIL ').$name."\n";}
function httpLocal(string $path,?array $post=null,?string $cookie=null): array {
    $ch=curl_init('http://127.0.0.1/'.$path);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false]);
    if ($post!==null) {curl_setopt($ch,CURLOPT_POST,true);curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($post));}
    if ($cookie) {curl_setopt($ch,CURLOPT_COOKIEFILE,$cookie);curl_setopt($ch,CURLOPT_COOKIEJAR,$cookie);}
    $raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);$n=curl_getinfo($ch,CURLINFO_HEADER_SIZE);curl_close($ch);
    return ['status'=>$status,'headers'=>substr((string)$raw,0,$n),'body'=>substr((string)$raw,$n)];
}
$cookie=tempnam(sys_get_temp_dir(),'aux_cookie');
$login=httpLocal('login.php',null,$cookie);
verify($login['status']===200 && !str_contains($login['body'],'recaptcha/api.js'), 'login renders without remote CAPTCHA in isolated mode');
verify(httpLocal('assets/css/responsive.css')['status']===200,'local static asset available');
verify(httpLocal('student/dashboard.php')['status']===302,'unauthenticated protected route redirects');
$r=httpLocal('login.php',['username'=>'sv0001','password'=>'wrong'],$cookie);
verify($r['status']===200 && !str_contains($r['headers'],'Location:'),'wrong credentials fail closed');
$r=httpLocal('login.php',['username'=>'sv0001','password'=>'Data0@Synth!2024'],$cookie);
verify($r['status']===302 && str_contains($r['headers'],'student/dashboard.php'),'synthetic login redirects');
$r=httpLocal('student/dashboard.php',null,$cookie);
verify($r['status']===200 && str_contains($r['body'],'SYNTHETIC sv0001'),'authenticated dashboard');
verify(httpLocal('admin/administration.php',null,$cookie)['status']===403,'student cannot access administrator');
$r=httpLocal('services/GoogleAuth.php');
verify($r['status']===403 && str_contains($r['body'],'chưa được cấu hình'),'OAuth unavailable explicit and no remote redirect');
verify(httpLocal('forgot-password.php',['email'=>'not-an-email'])['status']===200,'invalid reset email safely handled');
$resetEmail='aux_reset_'.bin2hex(random_bytes(5)).'@test.invalid';
execute("INSERT INTO users(username,password,full_name,email,role,is_active,is_deleted,account_status) VALUES (?,?,?,?, 'student',1,0,'active')",
    [strstr($resetEmail,'@',true),password_hash('Synthetic@Only',PASSWORD_BCRYPT),'SYNTHETIC reset fixture',$resetEmail]);
$r=httpLocal('forgot-password.php',['email'=>$resetEmail],tempnam(sys_get_temp_dir(),'aux_reset_cookie'));
$reset=fetchOne('SELECT * FROM password_resets WHERE email=? ORDER BY id DESC LIMIT 1',[$resetEmail]);
verify($r['status']===200 && str_contains($r['body'],'Yêu cầu khôi phục đã được tiếp nhận') && $reset!==null,'synthetic reset request persists hashed token');
$mail='/var/www/html/tmp/mail_sink.eml';
verify(is_file($mail),'SMTP sink durably stores message locally');
$content=is_file($mail)?file_get_contents($mail):'';
preg_match('/token=([A-Za-z0-9_-]{43})/',$content,$m);$raw=$m[1]??'';
verify($raw!=='' && hash('sha256',$raw)===($reset['token']??''),'reset mail token matches persisted hash; no plaintext DB credential');
$repo=new SmartThesis\Modules\Identity\Infrastructure\SqlPasswordResetRepository();
$limiter=new SmartThesis\Shared\Infrastructure\Security\RateLimiter(sys_get_temp_dir().'/aux_reset_'.bin2hex(random_bytes(4)));
$hasher=new SmartThesis\Shared\Infrastructure\Security\PasswordHasherAdapter();
$recovery=new SmartThesis\Modules\Identity\Application\PasswordRecoveryService($repo,$limiter,$hasher);
verify($recovery->inspectToken($raw)!==null,'issued token valid');
execute('UPDATE password_resets SET expires_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE id=?',[$reset['id']]);
verify($recovery->inspectToken($raw)===null,'expired token rejected');
execute('UPDATE password_resets SET expires_at=? WHERE id=?',[date('Y-m-d H:i:s',time()+1800),$reset['id']]);
verify($recovery->consumeToken($raw,'Data0@Synth!2024'),'token consumes atomically on disposable account');
verify(!$recovery->consumeToken($raw,'Data0@Synth!2024'),'reused token rejected');
$student=(int)fetchOne('SELECT id FROM users WHERE username=?',['sv0001'])['id'];
$other=(int)fetchOne('SELECT id FROM users WHERE username=?',['aux_student2'])['id'];
$noticeTitle='AUX review synthetic '.bin2hex(random_bytes(4));
NotificationService::push($student,$noticeTitle,'Review outcome fixture','submissions.php');
$row=fetchOne('SELECT id FROM notifications WHERE user_id=? AND title=?',[$student,$noticeTitle]);
verify($row!==null,'database review notification persists');
NotificationService::markRead($row['id'],$other);
verify((int)fetchOne('SELECT is_read FROM notifications WHERE id=?',[$row['id']])['is_read']===0,'other user cannot mark notification');
NotificationService::markRead($row['id'],$student);
verify((int)fetchOne('SELECT is_read FROM notifications WHERE id=?',[$row['id']])['is_read']===1,'owner marks notification');
$reg=fetchOne("SELECT id,outline_status FROM registrations WHERE student_id=? AND status='approved' ORDER BY id LIMIT 1",[$student]);
execute("INSERT INTO system_settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",['deadline_thesis',date('Y-m-d',time()+2*86400)]);
execute("UPDATE registrations SET outline_status='pending' WHERE id=?",[$reg['id']]);
$cron=sys_get_temp_dir().'/ctut_cron_last_run.txt';
if(is_file($cron)){unlink($cron);}
NotificationService::triggerDeadlineCronjob();
$reminder=fetchOne("SELECT id FROM notifications WHERE user_id=? AND title LIKE '%Sắp tới hạn nộp%'",[$student]);
verify($reminder!==null,'deadline check creates synthetic near-deadline notification');
execute('UPDATE registrations SET outline_status=? WHERE id=?',[$reg['outline_status'],$reg['id']]);
$storage=new SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter(sys_get_temp_dir().'/aux_storage_'.bin2hex(random_bytes(4)));
foreach(['outline','weekly','final','internship'] as $type){
 $id=$storage->store($type.'/synthetic.txt','synthetic '.$type);
 verify($storage->exists($id)&&$storage->get($id)==='synthetic '.$type&&$storage->getSha256($id)===hash('sha256','synthetic '.$type),'local storage '.$type.' bytes and hash available');
}
$storage=new SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter('/proc/aux_unwritable');
try{$storage->store('synthetic.txt','x');verify(false,'storage failure explicit');}catch(RuntimeException $e){verify(true,'storage failure explicit');}
$qr=App\Services\LocalQRGenerator::generateBase64('http://127.0.0.1/synthetic-proof');
verify(str_starts_with($qr,'data:image/png;base64,') && str_starts_with((string)base64_decode(substr($qr,strpos($qr,',')+1)), "\x89PNG"), 'QR smoke uses canonical offline PNG encoder; decode covered by document QR suite');
$pdf=new Dompdf\Dompdf(['isRemoteEnabled'=>false]);
$pdf->loadHtml('<html><body>SYNTHETIC local PDF</body></html>');$pdf->render();
verify(str_starts_with($pdf->output(),'%PDF-'),'local PDF render');
unlink($cookie);
echo "AUX_LOCAL_RESULT=$pass/".($pass+$fail)."\n";
exit($fail?1:0);
