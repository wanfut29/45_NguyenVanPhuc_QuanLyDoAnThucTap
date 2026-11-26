<?php
declare(strict_types=1);
if (getenv('APP_ENV')!=='test') { exit(78); }
require __DIR__.'/fixtures/ddss_fixture.php';require __DIR__.'/../config/db.php';
use SmartThesis\Modules\Ddss\Presentation\DdssPresentationBridge as Bridge;
use SmartThesis\Modules\Ddss\Presentation\Fixture\DdssFixtureAdapter;
use SmartThesis\Modules\Ddss\Presentation\Reader\DdssReadOnlySqlReader;
use SmartThesis\Modules\Ddss\Domain\DdssException;
use SmartThesis\Modules\Ddss\Infrastructure\JsonScopeProvider;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

// 1. Core Funnel Envelope & Snapshot
$dto=Bridge::execute(1,'funnel',['faculty_id'=>1,'round_id'=>1]);
ddssCheck('Core v1 envelope',$dto['contract_version']==='1.0' && $dto['advisory_only']===true);
ddssCheck('canonical faculty snapshot',$dto['snapshot']['faculty_id']===1 && $dto['snapshot']['round_id']===1);
ddssCheck('no fabricated SLA',!isset($dto['data']['avg_sla_days']));

// 2. Canonical Workload DTO Envelope
$workload=Bridge::execute(1,'workload',['faculty_id'=>1,'round_id'=>1]);
ddssCheck('canonical workload envelope',$workload['success']===true && isset($workload['data']['lecturers'],$workload['data']['aggregate']));

// 3. Canonical Simulation DTO Invariants
$sim=Bridge::execute(1,'simulate',['faculty_id'=>1,'round_id'=>1],['scenario_type'=>'eligibility','parameters'=>['minimum_gpa'=>2.5]]);
ddssCheck('canonical simulation is_simulation',$sim['is_simulation']===true);
ddssCheck('canonical simulation official_data_modified false',$sim['official_data_modified']===false);
ddssCheck('canonical simulation delta present',isset($sim['data']['baseline'],$sim['data']['simulated'],$sim['data']['delta']));

// 4. Standalone CSRF Security Contract
$validCsrf=CsrfManager::generateToken();
ddssCheck('CsrfManager generates 64-char token',is_string($validCsrf) && strlen($validCsrf)===64);
ddssCheck('CsrfManager validates matching token',CsrfManager::validateToken($validCsrf)===true);
ddssCheck('CsrfManager rejects forged token',CsrfManager::validateToken('forged-token-value')===false);
ddssCheck('CsrfManager rejects null token',CsrfManager::validateToken(null)===false);

// 5. Fixture Boundaries & Fail-Closed Guards
ddssCheck('fixture mode always absent in bridge',Bridge::isFixtureActive()===false);
putenv('DDSS_USE_FIXTURES=true');
ddssThrows('bridge rejects fixture toggle',fn()=>Bridge::contexts(1),'FIXTURE_FORBIDDEN');putenv('DDSS_USE_FIXTURES');
ddssThrows('fixture adapter denied by default',fn()=>new DdssFixtureAdapter());
putenv('DDSS_ALLOW_FIXTURE_ADAPTER=1');$fixture=new DdssFixtureAdapter();
ddssCheck('CLI fixture labels synthetic',$fixture->getFunnelMetrics(1)['provenance']['is_fixture']===true);
putenv('APP_ENV=production');putenv('DDSS_ALLOW_UNSIGNED=1');ddssThrows('production fixture construction forbidden',fn()=>new DdssFixtureAdapter());
ddssThrows('unsigned production bypass forbidden',fn()=>Bridge::execute(1,'funnel',['faculty_id'=>1,'round_id'=>1]),'SCOPE_NOT_CONFIGURED');
putenv('APP_ENV=test');putenv('DDSS_ALLOW_UNSIGNED');putenv('DDSS_ALLOW_FIXTURE_ADAPTER');
ddssThrows('legacy SQL reader retired',fn()=>new DdssReadOnlySqlReader($conn));
ddssThrows('faculty IDOR boundary',fn()=>Bridge::execute(1,'funnel',['faculty_id'=>2,'round_id'=>1]),'ACCESS_DENIED');
$export=Bridge::execute(1,'export',['faculty_id'=>1,'round_id'=>1]);
ddssCheck('no proof from ordinary export',$export['report']['trust_verification']==='NOT_PERFORMED' && $export['report']['certification']==='NOT_CLAIMED');

// 6. Faculty Registry Digital Signature & Filesystem Security Contract
$tmpDir=sys_get_temp_dir();
$regPath=tempnam($tmpDir,'ddss-sig-');$sigPath=$regPath.'.sig';$pubKeyPath=tempnam($tmpDir,'ddss-pub-');
chmod($regPath,0600);chmod($pubKeyPath,0600);
$testRsaKey=openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
openssl_pkey_export($testRsaKey,$testPrivKey);
file_put_contents($pubKeyPath,openssl_pkey_get_details($testRsaKey)['key']);
$secGrant=['actor_id'=>1,'faculty_id'=>1,'round_id'=>1,'registration_ids'=>[1,2],'topic_ids'=>[11,12],'lecturer_ids'=>[201,202,203],'source_ref'=>'TEST_ONLY_KEY_PROVENANCE','data_class'=>'VERIFIED_SYNTHETIC'];
$secJson=json_encode(['version'=>1,'grants'=>[$secGrant]],JSON_THROW_ON_ERROR);
file_put_contents($regPath,$secJson);
openssl_sign($secJson,$secSig,$testPrivKey,OPENSSL_ALGO_SHA256);
file_put_contents($sigPath,base64_encode($secSig));chmod($sigPath,0600);
putenv('DDSS_REGISTRY_PUBLIC_KEY_PATH='.$pubKeyPath);
$secProvider=new JsonScopeProvider($regPath,__DIR__.'/..');

ddssCheck('valid detached signature verified',$secProvider->resolve(1,1,1)->actorId===1);
$tamperedJson=json_encode(['version'=>1,'grants'=>[array_replace($secGrant,['actor_id'=>999])]],JSON_THROW_ON_ERROR);
file_put_contents($regPath,$tamperedJson);
ddssThrows('tampered registry signature rejected',fn()=>$secProvider->resolve(1,1,1),'REGISTRY_SIGNATURE_INVALID');
file_put_contents($regPath,$secJson);
file_put_contents($sigPath,base64_encode('corrupted-bytes-signature-invalid'));
ddssThrows('corrupted signature bytes rejected',fn()=>$secProvider->resolve(1,1,1),'REGISTRY_SIGNATURE_INVALID');
unlink($sigPath);
putenv('DDSS_REGISTRY_SIGNATURE_REQUIRED=1');
ddssThrows('missing signature fails closed when required',fn()=>$secProvider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');
putenv('DDSS_REGISTRY_SIGNATURE_REQUIRED');
file_put_contents($sigPath,base64_encode($secSig));chmod($sigPath,0600);
putenv('DDSS_REGISTRY_PUBLIC_KEY_PATH=/nonexistent/public.pem');
ddssThrows('missing public key fails closed',fn()=>$secProvider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');
putenv('DDSS_REGISTRY_PUBLIC_KEY_PATH='.$pubKeyPath);
$symlinkReg=$tmpDir.'/ddss-sym-'.bin2hex(random_bytes(4));
symlink($regPath,$symlinkReg);
ddssThrows('symlink registry rejected',fn()=>(new JsonScopeProvider($symlinkReg,__DIR__.'/..'))->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');
unlink($symlinkReg);
chmod($regPath,0640);clearstatcache();
ddssThrows('strict 0600 rejects 0640 without config',fn()=>$secProvider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');
putenv('DDSS_REGISTRY_ALLOW_GROUP_READ=1');
ddssCheck('0640 permitted with explicit group read config',$secProvider->resolve(1,1,1)->actorId===1);
putenv('DDSS_REGISTRY_ALLOW_GROUP_READ');
chmod($regPath,0666);clearstatcache();
ddssThrows('world writable registry rejected',fn()=>$secProvider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');
chmod($regPath,0700);clearstatcache();
ddssThrows('executable registry rejected',fn()=>$secProvider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');
unlink($regPath);if (file_exists($sigPath)) { unlink($sigPath); }unlink($pubKeyPath);
putenv('DDSS_REGISTRY_PUBLIC_KEY_PATH');

echo json_encode(['classification'=>'CANONICAL_SQL_CONTRACT','passed'=>$ddssPassed,'failed'=>0],JSON_THROW_ON_ERROR)."\n";
