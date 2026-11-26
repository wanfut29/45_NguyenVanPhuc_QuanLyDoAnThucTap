<?php
declare(strict_types=1);
require_once __DIR__.'/fixtures/ddss_fixture.php';
use SmartThesis\Modules\Ddss\Domain\{ScopeGrant,ScopeProvider,DdssException,Input};
use SmartThesis\Modules\Ddss\Infrastructure\{SqlSnapshotRepository,JsonScopeProvider};
use SmartThesis\Modules\Ddss\Application\DdssService;
if (getenv('DDSS_TEST_DB')!=='ddss_core_test' || getenv('DDSS_TEST_HOST')!=='ddss-mysql') { fwrite(STDERR,"DECLARED_BLOCK: isolated DDSS MySQL fixture required\n");exit(78); }
$db=new PDO('mysql:host=ddss-mysql;dbname=ddss_core_test;charset=utf8mb4','ddss_reader',getenv('DDSS_TEST_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$scopes=new class implements ScopeProvider {
 public function resolve(int $actorId,int $facultyId,int $roundId):ScopeGrant {
  if ($facultyId===1 && in_array($actorId,[1,101,4],true) && in_array($roundId,[1,2],true)) { return new ScopeGrant($actorId,1,$roundId,[1,2,3],[11,12,13],[201,202,203],'fixture-v1','VERIFIED_SYNTHETIC'); }
  if ($actorId===2 && $facultyId===2 && $roundId===1) { return new ScopeGrant(2,2,1,[4],[14],[204],'fixture-v1','VERIFIED_SYNTHETIC'); }
  throw new DdssException('ACCESS_DENIED');
 }
};
$repo=new SqlSnapshotRepository($db,$scopes);$time=new DateTimeImmutable('2026-10-30T12:00:00+07:00');
$before=[];foreach (['users','registrations','topics','thesis_milestones','academic_credentials','audit_logs'] as $table) { $before[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC); }
$s=$repo->read(1,1,1,$time);
ddssCheck('SQL scoped period registrations',array_column($s->rows['registrations'],'id')===[1,2]);
ddssCheck('SQL period topics',array_column($s->rows['topics'],'id')===[11,12]);
ddssCheck('SQL no foreign faculty',!in_array(4,array_column($s->rows['registrations'],'id'),true));
ddssCheck('SQL no private identity fields',!isset($s->rows['registrations'][0]['email']) && !isset($s->rows['lecturers'][0]['full_name']));
ddssCheck('SQL council join current schema',count($s->rows['councils'])===1 && (int)$s->rows['councils'][0]['lecturer_id']===201);
ddssCheck('SQL skill column current schema',$s->rows['skills'][0]['skill_name']==='PHP');
ddssCheck('SQL repeat determinism',$s->id===$repo->read(1,1,1,$time)->id);
$s2=$repo->read(1,1,2,$time);ddssCheck('SQL round isolation',array_column($s2->rows['registrations'],'id')===[3]);
$s3=$repo->read(2,2,1,$time);ddssCheck('SQL faculty isolation',array_column($s3->rows['registrations'],'id')===[4]);
ddssThrows('SQL foreign faculty denied',fn()=>$repo->read(1,2,1,$time),'ACCESS_DENIED');
ddssThrows('SQL student role cannot elevate registry',fn()=>$repo->read(101,1,1,$time),'ACCESS_DENIED');
ddssThrows('SQL suspended actor denied',fn()=>$repo->read(4,1,1,$time),'ACCESS_DENIED');
ddssThrows('SQL negative id',fn()=>$repo->read(-1,1,1,$time),'INVALID_INPUT');
ddssThrows('SQL injection rejected by typed boundary',fn()=>$repo->read('1 OR 1=1',1,1,$time));
ddssCheck('SQL transaction released',!$db->inTransaction());
$service=new DdssService($repo);
ddssCheck('SQL application overview',$service->overview(1,1,1,$time)->data['registration_count']===2);
ddssCheck('SQL funnel runs',$service->funnel(1,1,1,$time)->data['gates']['enterprise_internship']['eligible']===1);
ddssCheck('SQL workload runs',$service->workload(1,1,1,$time)->data['aggregate']['council']===1);
ddssThrows('SQL credential denied outside faculty',fn()=>$service->trust(1,1,1,$time,4,'4'),'ACCESS_DENIED');
foreach ($before as $table=>$rows) { ddssCheck('SQL no mutation '.$table,$rows===$db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)); }
ddssThrows('DB reader cannot write',fn()=>$db->exec("UPDATE users SET full_name='FORBIDDEN' WHERE id=1"));
$path=tempnam(sys_get_temp_dir(),'ddss-scope-');chmod($path,0600);
try {
 $grant=['actor_id'=>1,'faculty_id'=>1,'round_id'=>1,'registration_ids'=>[1,2],'topic_ids'=>[11,12],'lecturer_ids'=>[201,202,203],'source_ref'=>'fixture-v1','data_class'=>'VERIFIED_SYNTHETIC'];
 file_put_contents($path,json_encode(['version'=>1,'grants'=>[$grant]],JSON_THROW_ON_ERROR));
 $provider=new JsonScopeProvider($path,__DIR__.'/..');
 ddssCheck('private registry loads',$provider->resolve(1,1,1)->registrationIds===[1,2]);
 ddssThrows('registry denies foreign actor',fn()=>$provider->resolve(2,1,1),'ACCESS_DENIED');
 file_put_contents($path,json_encode(['version'=>1,'grants'=>[$grant,$grant]],JSON_THROW_ON_ERROR));
 ddssThrows('duplicate authority rejected',fn()=>$provider->resolve(1,1,1),'ACCESS_DENIED');
 file_put_contents($path,'{bad');ddssThrows('malformed registry fails closed',fn()=>$provider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');
 chmod($path,0666);clearstatcache();ddssThrows('world writable registry rejected',fn()=>$provider->resolve(1,1,1),'SCOPE_NOT_CONFIGURED');
} finally { unlink($path); }
$bad=new SqlSnapshotRepository($db,new class implements ScopeProvider {
 public function resolve(int $a,int $f,int $r):ScopeGrant { return new ScopeGrant($a,$f+1,$r,[],[],[],'bad','VERIFIED_SYNTHETIC'); }
});
ddssThrows('mismatching resolver cannot expand scope',fn()=>$bad->read(1,1,1,$time),'ACCESS_DENIED');
$db->beginTransaction();ddssThrows('caller transaction untouched',fn()=>$repo->read(1,1,1,$time),'DATABASE_UNAVAILABLE');ddssCheck('caller transaction remains active',$db->inTransaction());$db->rollBack();
echo json_encode(['classification'=>'SQL_BACKED_MYSQL_SYNTHETIC_SELECT_ONLY','passed'=>$ddssPassed,'failed'=>0],JSON_THROW_ON_ERROR)."\n";
