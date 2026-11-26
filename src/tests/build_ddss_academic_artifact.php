<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
if(getenv('APP_ENV')!=='test'){exit(78);}
require __DIR__.'/fixtures/ddss_fixture.php';$fixtureRoot=$argv[1]??__DIR__.'/fixtures';require $fixtureRoot.'/ddss_benchmark_fixture.php';
use SmartThesis\Modules\Ddss\Domain\{CouncilPolicy,SnapshotRepository,Snapshot,Input,DdssException};
use SmartThesis\Modules\Ddss\Application\DdssService;
$output=$argv[2]??throw new RuntimeException('OUTPUT_REQUIRED');$base=json_decode(file_get_contents(__DIR__.'/../assets/data/ddss-academic-benchmark.v1.json'),true,32,JSON_THROW_ON_ERROR);$previews=[];
foreach(['small','constrained','truncated','unknown_coi'] as $name){
    $case=ddssBenchmarkCase($name==='unknown_coi'?'small':$name);$s=$case['snapshot'];$policy=$case['policy'];
    if($name==='unknown_coi')$policy=new CouncilPolicy($policy->roles,$policy->forbiddenSupervisorRoles,$policy->maxAdditional,$policy->sourceRef);
    $repository=new class($s) implements SnapshotRepository {
        public function __construct(private Snapshot $snapshot){}
        public function read(int $actorId,int $facultyId,int $roundId,DateTimeImmutable $asOf):Snapshot{
            if($actorId!==$this->snapshot->scope->actorId || $facultyId!==$this->snapshot->scope->facultyId || $roundId!==$this->snapshot->scope->roundId)throw new DdssException('ACCESS_DENIED');return $this->snapshot;
        }
    };
    $dto=(new DdssService($repository))->council(1,1,1,$s->asOf,$policy,$case['registration_ids'],true);
    $previews[]=['name'=>$name,'label'=>match($name){'small'=>'Core synthetic: khả thi và cân bằng','constrained'=>'Core synthetic: bất khả thi do sức chứa','truncated'=>'Core synthetic: chưa xác định do ngân sách','unknown_coi'=>'Core synthetic: COI chưa xác minh'},
        'dataset_hash'=>Input::hash(['base_dataset'=>$case['dataset_hash'],'policy'=>get_object_vars($policy)]),'search_limit'=>$policy->searchLimit,
        'dto'=>['success'=>true,'policy_status'=>'SYNTHETIC_RESEARCH_CONFIGURATION']+$dto->jsonSerialize()];
}
$base['previews']=$previews;$base['preview_fixture_sha256']=hash_file('sha256',$fixtureRoot.'/ddss_benchmark_fixture.php');$base['preview_engine_sha256']=hash_file('sha256',(new ReflectionClass(SmartThesis\Modules\Ddss\Domain\CouncilOptimizer::class))->getFileName());$base['preview_generator_sha256']=hash_file('sha256',__FILE__);
file_put_contents($output,json_encode($base,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR)."\n");
echo json_encode(['classification'=>'ACTUAL_CORE_SYNTHETIC_PREVIEWS_NOT_LIVE_POLICY','previews'=>count($previews),'output'=>$output])."\n";
