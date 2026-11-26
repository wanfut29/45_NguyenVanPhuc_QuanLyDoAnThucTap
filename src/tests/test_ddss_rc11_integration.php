<?php
declare(strict_types=1);
if (getenv('APP_ENV')!=='test') { exit(78); }
require __DIR__.'/fixtures/ddss_fixture.php';require __DIR__.'/fixtures/ddss_versioned_policy.php';require __DIR__.'/../config/db.php';
use SmartThesis\Modules\Ddss\Presentation\DdssPresentationBridge as Bridge;
use SmartThesis\Modules\Ddss\Infrastructure\JsonScopeProvider;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
$path=getenv('DDSS_REGISTRY_PATH');$original=file_get_contents($path);$registry=json_decode($original,true);
try {
 $registry['grants'][0]['policy']['academic_policy']=rc11Policy()->record;
 $write=function()use(&$registry,$path){file_put_contents($path,json_encode($registry,JSON_THROW_ON_ERROR));};$write();
 $w=Bridge::execute(1,'workload',['faculty_id'=>1,'round_id'=>1]);
 ddssCheck('versioned policy traverses actual Bridge',$w['data']['policy_provenance']['version']==='1.0.0' && $w['policy_status']==='INSTITUTIONALLY_APPROVED');
 ddssCheck('unknown employment produces unknown quota',$w['data']['quota_resolutions'][201]['thesis']['quota']===null);
 $registry['grants'][0]['policy']['employment']=[201=>'FULL_TIME',202=>'FULL_TIME',203=>'FULL_TIME'];$write();
 $w=Bridge::execute(1,'workload',['faculty_id'=>1,'round_id'=>1]);
 ddssCheck('rank provenance exposed',isset($w['data']['quota_resolutions'][201]['thesis']['tier']));
 $f=Bridge::execute(1,'funnel',['faculty_id'=>1,'round_id'=>1]);ddssCheck('warning policy same version',$f['data']['policy_provenance']['version']==='1.0.0');
 unset($registry['grants'][0]['policy']['council'],$registry['grants'][0]['policy']['council_alternative']);$write();
 $req=['scenario_type'=>'eligibility','parameters'=>['minimum_gpa'=>2.5]];
 $s=Bridge::execute(1,'simulate',['faculty_id'=>1,'round_id'=>1],$req);$again=Bridge::execute(1,'simulate',['faculty_id'=>1,'round_id'=>1],$req);
 $first=$s['data'];$repeat=$again['data'];unset($first['scenario_id'],$repeat['scenario_id']);ddssCheck('versioned simulation repeat outcomes',$first===$repeat);
 ddssCheck('missing eligibility evidence remains unassessed',$s['data']['necessary_conditions'][101]['official_eligible']===null);
 ddssCheck('simulation identity and authority',strlen($s['data']['scenario_id'])===64 && $s['data']['authority']==='HYPOTHETICAL_ONLY');
 foreach ([['status','MISSING','POLICY_REQUIRED'],['status','CONFLICTING','POLICY_CONFLICTING'],['effective_to','2026-01-01','POLICY_EXPIRED'],['status','PROJECT_APPROVED','INSTITUTIONAL_VERIFICATION_REQUIRED']] as [$field,$value,$reason]) {
  $registry['grants'][0]['policy']['academic_policy']=array_replace(rc11Policy()->record,[$field=>$value]);$write();
  ddssThrows('Bridge policy gate '.$field.' '.$value,fn()=>Bridge::execute(1,'workload',['faculty_id'=>1,'round_id'=>1]),$reason);
 }
 $record=rc11Policy()->record;$record['parameters']['council']=['thesis_roles'=>['chair','secretary','reviewer'],'thesis_member_count'=>3,'supervisor_excluded_from_all_roles'=>true,'secretary_faculty_membership_required'=>true,'internship_board_required'=>false];
 $registry['grants'][0]['policy']['academic_policy']=$record;
 $roles=[];foreach(['chair','secretary','reviewer'] as $role){$roles[$role]=['ranks'=>['TS','ThS'],'eligible_ids'=>[201,202,203],'source_reference'=>'SYNTHETIC_ROLE_REVIEW'];}
 $registry['grants'][0]['policy']['council']=['roles'=>$roles,'max_additional'=>[201=>3,202=>3,203=>3]];
 $registry['grants'][0]['policy']['faculty_membership']=array_fill_keys([201,202,203],['verified'=>true,'faculty_id'=>1,'source_reference'=>'SYNTHETIC_MEMBERSHIP']);$write();
 $c=Bridge::execute(1,'council',['faculty_id'=>1,'round_id'=>1],['registration_ids'=>[1]]);
 ddssCheck('versioned council factory reached through API composition',isset($c['data']['policy_provenance']['version']));
 ddssCheck('council no kinship evidence cannot be COI free',$c['data']['coi_status']==='NOT_VERIFIABLE');
 $registry['grants'][0]['policy']['faculty_membership']=[];$write();
 ddssThrows('missing secretary membership through Bridge',fn()=>Bridge::execute(1,'council',['faculty_id'=>1,'round_id'=>1],['registration_ids'=>[1]]),'COUNCIL_MEMBERSHIP_NOT_VERIFIABLE');
 unset($registry['grants'][0]['policy']['council']);
 $registry['grants'][0]['policy']['academic_policy']=rc11Policy(['status'=>'PROJECT_APPROVED','approval_scope'=>'SIMULATION_ONLY','source_state'=>'DRAFT_CONFIRMED'])->record;$write();
 ddssCheck('project policy stays hypothetical',Bridge::execute(1,'simulate',['faculty_id'=>1,'round_id'=>1],$req)['data']['authority']==='HYPOTHETICAL_ONLY');
 unset($registry['grants'][0]['policy']['academic_policy']);$registry['grants'][0]['policy']['status']='APPROVED';$write();
 ddssThrows('legacy APPROVED cannot bypass versioned governance',fn()=>Bridge::execute(1,'workload',['faculty_id'=>1,'round_id'=>1]),'POLICY_REQUIRED');
} finally {file_put_contents($path,$original);}
// Ephemeral keys exercise verifier logic only; no institution trust material is created.
$reg=tempnam(sys_get_temp_dir(),'rc11-');$keyfile=tempnam(sys_get_temp_dir(),'rc11-key-');chmod($reg,0600);chmod($keyfile,0600);
$key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);$details=openssl_pkey_get_details($key);file_put_contents($keyfile,$details['key']);
$data=json_decode($original,true);$data['issued_at']=gmdate('c',time()-60);$data['expires_at']=gmdate('c',time()+3600);foreach($data['grants'] as &$g){$g['data_class']='VERIFIED_INSTITUTIONAL';}unset($g);
$canonical=(new Rfc8785Canonicalizer())->canonicalize((array)json_decode(json_encode($data)));
$sign=function(string $bytes,$signer=null)use($reg,$key){openssl_sign($bytes,$sig,$signer??$key,OPENSSL_ALGO_SHA256);file_put_contents($reg,$bytes);file_put_contents($reg.'.sig',base64_encode($sig));chmod($reg.'.sig',0600);};$sign($canonical);
$env=['APP_ENV'=>'production','DDSS_REGISTRY_PUBLIC_KEY_PATH'=>$keyfile,'DDSS_REGISTRY_KEY_CLASS'=>'INSTITUTIONAL','DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED'=>'1','DDSS_REGISTRY_KEY_REVOKED'=>'0','DDSS_REGISTRY_KEY_SHA256'=>hash('sha256',$details['key']),'DDSS_REGISTRY_KEY_NOT_BEFORE'=>gmdate('c',time()-100),'DDSS_REGISTRY_KEY_NOT_AFTER'=>gmdate('c',time()+3600)];
$restore=[];foreach($env as $n=>$v){$restore[$n]=getenv($n);putenv($n.'='.$v);}
$provider=new JsonScopeProvider($reg,__DIR__.'/..');
try {
 ddssCheck('ECDSA P256 JCS profile positive synthetic trust fixture',$provider->resolve(1,1,1)->actorId===1);
 file_put_contents($reg,$canonical.' ');ddssThrows('raw content tamper',fn()=>$provider->resolve(1,1,1),'REGISTRY_SIGNATURE_INVALID');
 $sign($canonical.' ');ddssThrows('signed noncanonical content rejected',fn()=>$provider->resolve(1,1,1),'REGISTRY_SIGNATURE_INVALID');$sign($canonical);
 $wrong=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);$sign($canonical,$wrong);ddssThrows('wrong EC signer',fn()=>$provider->resolve(1,1,1),'REGISTRY_SIGNATURE_INVALID');$sign($canonical);
 foreach (['DDSS_REGISTRY_KEY_CLASS'=>'TEST_ONLY','DDSS_REGISTRY_KEY_REVOKED'=>'1','DDSS_REGISTRY_KEY_SHA256'=>str_repeat('0',64),'DDSS_REGISTRY_KEY_NOT_AFTER'=>'2025-01-01T00:00:00Z','DDSS_REGISTRY_INSTITUTIONAL_PROVISIONED'=>'0'] as $n=>$v) {
  putenv($n.'='.$v);ddssThrows('reject '.$n,fn()=>$provider->resolve(1,1,1),'REGISTRY_SIGNATURE_INVALID');putenv($n.'='.$env[$n]);
 }
 $rsa=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);$rsaDetails=openssl_pkey_get_details($rsa);file_put_contents($keyfile,$rsaDetails['key']);putenv('DDSS_REGISTRY_KEY_SHA256='.hash('sha256',$rsaDetails['key']));$sign($canonical,$rsa);
 ddssThrows('RSA PKCS1 not mislabeled PSS in production',fn()=>$provider->resolve(1,1,1),'REGISTRY_SIGNATURE_INVALID');
 file_put_contents($keyfile,$details['key']);putenv('DDSS_REGISTRY_KEY_SHA256='.$env['DDSS_REGISTRY_KEY_SHA256']);
 $expired=$data;$expired['expires_at']=gmdate('c',time()-10);$sign((new Rfc8785Canonicalizer())->canonicalize((array)json_decode(json_encode($expired))));
 ddssThrows('signed registry expired',fn()=>$provider->resolve(1,1,1),'REGISTRY_SIGNATURE_INVALID');
 $synthetic=$data;foreach($synthetic['grants'] as &$g){$g['data_class']='VERIFIED_SYNTHETIC';}unset($g);$sign((new Rfc8785Canonicalizer())->canonicalize((array)json_decode(json_encode($synthetic))));
 ddssThrows('signed synthetic scope forbidden in production',fn()=>$provider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');$sign($canonical);
 unlink($reg.'.sig');putenv('DDSS_ALLOW_UNSIGNED=1');ddssThrows('production unsigned bypass disabled',fn()=>$provider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');putenv('DDSS_ALLOW_UNSIGNED');
} finally {foreach($restore as $n=>$v){putenv($v===false?$n:$n.'='.$v);}unlink($reg);if(file_exists($reg.'.sig'))unlink($reg.'.sig');unlink($keyfile);}
echo json_encode(['classification'=>'RC11_SYNTHETIC_RUNTIME_AND_CRYPTO','passed'=>$ddssPassed,'failed'=>0])."\n";
