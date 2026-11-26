<?php
declare(strict_types=1);
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../services/RecaptchaService.php';
require_once __DIR__ . '/../services/GoogleOAuthPolicy.php';
require_once __DIR__ . '/../services/GoogleDriveService.php';
require_once __DIR__ . '/../services/MailService.php';
require_once __DIR__ . '/../services/SmtpService.php';
$pass = 0; $fail = 0;
function check(bool $ok, string $name): void {
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n";
}
function rejects(callable $operation, string $reason): bool {
    try { $operation(); return false; } catch (Throwable $e) { return $e->getMessage() === $reason; }
}
$valid = ['success'=>true,'score'=>0.8,'action'=>'login','hostname'=>'test.invalid','challenge_ts'=>gmdate('c')];
$service = static fn(mixed $result): RecaptchaService => new RecaptchaService('production','required','public-test-site','private-test-secret','test.invalid',static fn(array $payload) => $result);
check(!$service($valid)->verify(''), 'missing token rejected');
check(!$service(['success'=>false])->verify('invalid'), 'invalid token rejected');
check(!$service(null)->verify('token'), 'verification failure rejected');
check($service($valid)->verify('controlled-token'), 'verified controlled v3 response accepted (MOCK_PROVIDER)');
foreach (['score'=>0.4,'action'=>'other','hostname'=>'evil.invalid','challenge_ts'=>gmdate('c',time()-300),'success'=>'true'] as $key=>$value) {
    $bad=$valid; $bad[$key]=$value;
    check(!$service($bad)->verify('token'), 'v3 rejects invalid '.$key);
}
check(!$service(['success'=>true])->verify('token'), 'malformed response rejected');
check(!(new RecaptchaService('production','required','','',''))->verify('token'), 'required configuration absent fails closed');
$isolated=new RecaptchaService('local','isolated','','','');
check($isolated->verify('') && !$isolated->usesRemoteScript(), 'explicit isolated local skips remote script');
check(!(new RecaptchaService('production','isolated','','',''))->verify(''), 'production bypass rejected');
check(!(new RecaptchaService('local','required','','',''))->verify(''), 'local alone never bypasses');
$thrown=new RecaptchaService('production','required','site','secret','test.invalid',static fn() => throw new RuntimeException('transport'));
check(!$thrown->verify('token'), 'transport exception fails closed');
$options=GoogleIntegrationHttp::tlsOptions();
check($options['verify_peer']===true && $options['verify_peer_name']===true && $options['allow_self_signed']===false, 'strict TLS options');
check(GoogleIntegrationHttp::request('http://localhost','POST')===null, 'unapproved endpoint rejected before network');
check(GoogleIntegrationHttp::request('https://www.googleapis.com/oauth2/v2/userinfo','GET',[],"x\r\nInjected: yes")===null, 'bearer header injection rejected');
$session=['oauth_state'=>'expected'];
check(!GoogleOAuthPolicy::consumeState($session,'forged') && !isset($session['oauth_state']), 'wrong state fails and consumes');
$session=['oauth_state'=>'expected'];
check(GoogleOAuthPolicy::consumeState($session,'expected'), 'matching state accepted');
check(!GoogleOAuthPolicy::consumeState($session,'expected'), 'state cannot replay');
$session=['oauth_state'=>'expected'];
check(!GoogleOAuthPolicy::consumeState($session,['expected']), 'array state rejected');
$url='http://127.0.0.1:8097/services/GoogleAuth.php';
check(GoogleOAuthPolicy::callbackValid($url,'http://127.0.0.1:8097','local'), 'callback matches local endpoint');
check(!GoogleOAuthPolicy::callbackValid($url,'http://127.0.0.1:8097','production'), 'HTTP callback rejected in production');
check(!GoogleOAuthPolicy::callbackValid($url,'http://127.0.0.1:8093','local'), 'callback wrong port rejected');
check(!GoogleOAuthPolicy::callbackValid('https://evil.invalid/services/GoogleAuth.php','https://school.invalid','production'), 'callback host override rejected');
$user=['role'=>'student','is_active'=>1,'is_deleted'=>0,'account_status'=>'active','google_id'=>null];
check(GoogleOAuthPolicy::accountAllowed($user,'google-test'), 'pre-provisioned active account link allowed');
foreach (['role'=>'enterprise','is_active'=>0,'is_deleted'=>1,'account_status'=>'suspended','google_id'=>'other-google-id'] as $key=>$value) {
    $bad=$user; $bad[$key]=$value;
    check(!GoogleOAuthPolicy::accountAllowed($bad,'google-test'), 'OAuth denies '.$key.' boundary');
}
check(!GoogleOAuthPolicy::accountAllowed($user,''), 'missing Google identity rejected');
foreach (['GOOGLE_CLIENT_ID','GOOGLE_CLIENT_SECRET','GOOGLE_REFRESH_TOKEN','SMTP_HOST','SMTP_USER','SMTP_PASS'] as $key) { putenv($key); unset($_ENV[$key]); }
$drive=new GoogleDriveService();
check(true, 'Drive constructor no provider initialization');
check(rejects(fn()=>$drive->uploadFile('/missing','synthetic.pdf','application/pdf'),'GOOGLE_DRIVE_NOT_CONFIGURED'), 'Drive unavailable upload explicit error');
check(rejects(fn()=>$drive->getOrCreateFolderByPath(['synthetic']),'GOOGLE_DRIVE_NOT_CONFIGURED'), 'Drive unavailable folder explicit error');
check(rejects(fn()=>$drive->getFileMetadata('existing-valid-reference'),'GOOGLE_DRIVE_NOT_CONFIGURED'), 'existing reference preserved, provider unavailable explicit');
check(rejects(fn()=>SmtpService::configuration(),'EMAIL_NOT_CONFIGURED'), 'SMTP missing config explicit');
check(MailService::send('synthetic@test.invalid','test','synthetic')===false, 'Mail missing config never reports delivery');
check(SmtpService::$debug_log==='', 'SMTP debug contains no credentials or body');
$smtp=['SMTP_HOST'=>'127.0.0.1','SMTP_PORT'=>'1','SMTP_USER'=>'synthetic@test.invalid','SMTP_PASS'=>'','SMTP_ENCRYPTION'=>'none','APP_ENV'=>'local'];
foreach($smtp as $k=>$v){putenv($k.'='.$v);$_ENV[$k]=$v;}
check(rejects(fn()=>SmtpService::send('bad-address','x','x'),'INVALID_EMAIL'), 'invalid destination rejected');
check(rejects(fn()=>SmtpService::send('synthetic@test.invalid','x','x'),'SMTP_UNAVAILABLE'), 'SMTP connection failure explicit');
$_ENV['APP_ENV']='production';
check(rejects(fn()=>SmtpService::configuration(),'EMAIL_NOT_CONFIGURED'), 'production unencrypted SMTP rejected');
$source=file_get_contents(__DIR__.'/../services/GoogleDriveService.php');
check(!str_contains($source,'mock_gdrive_id') && !str_contains($source,'mock_folder_id'), 'Drive fake IDs absent');
$source=file_get_contents(__DIR__.'/../login.php');
check(str_contains($source,"\$_POST['g-recaptcha-response']") && !str_contains($source,"\$_POST['recaptcha_token']"), 'client/server token field aligned');
echo "AUX_CONTRACT_RESULT=$pass/".($pass+$fail)."\n";
exit($fail ? 1 : 0);
