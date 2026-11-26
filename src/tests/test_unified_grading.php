<?php
declare(strict_types=1);
$autoload = getenv('ST_GRADING_TEST_AUTOLOAD') ?: __DIR__.'/../vendor/autoload.php';
require_once $autoload;
spl_autoload_register(static function (string $class): void {
    foreach (['SmartThesis\\Modules\\' => 'modules/', 'SmartThesis\\Shared\\' => 'shared/'] as $prefix => $directory) {
        if (str_starts_with($class,$prefix)) {
            $path=__DIR__.'/../'.$directory.str_replace('\\','/',substr($class,strlen($prefix))).'.php';
            if (is_file($path)) require_once $path;
        }
    }
},true,true);
use SmartThesis\Modules\Evaluation\Domain\UnifiedGradingContract as C;
use SmartThesis\Modules\Evaluation\Domain\UnifiedGradingRepository;
use SmartThesis\Modules\Evaluation\Domain\GradingPolicyResolver;
use SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow;
use SmartThesis\Modules\Evaluation\Presentation\UnifiedGradingForm;
use SmartThesis\Modules\Evaluation\Presentation\UnifiedGradingController;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

/** E4 INTERNAL unit double. Not MySQL, institutional records, HTTP E2E or certification. */
final class UnitGradingRepository implements UnifiedGradingRepository
{
    public array $contexts = [];
    public array $rows = [];
    public array $audits = [];
    public bool $tx = false;
    public bool $failAudit = false;
    public function transaction(callable $op): mixed
    {
        if ($this->tx) throw new LogicException('nested');
        $before = [$this->rows,$this->audits];
        $this->tx = true;
        try { return $op(); }
        catch (Throwable $e) { [$this->rows,$this->audits] = $before; throw $e; }
        finally { $this->tx = false; }
    }
    public function context(int $reg,int $actor,bool $lock=false): ?array
    { if (!$lock || !$this->tx) throw new LogicException('authority must be locked'); return $this->contexts[$reg][$actor] ?? null; }
    public function history(int $reg,int $actor): array { return $this->rows[$reg][$actor] ?? []; }
    public function append(int $reg,int $actor,string $assignment,array $content): array
    {
        if (!$this->tx) throw new LogicException('transaction required');
        $row=['version'=>count($this->history($reg,$actor))+1,'content'=>$content];
        $this->rows[$reg][$actor][]=$row;return $row;
    }
    public function audit(int $reg,int $actor,string $code,array $metadata): void
    { if (!$this->tx) throw new LogicException('audit transaction required'); if ($this->failAudit) throw new RuntimeException('synthetic storage failure'); $this->audits[]=compact('reg','actor','code','metadata'); }
}
function fixture(): array
{
    $repo=new UnitGradingRepository();
    $scope=['assessment_type'=>'DATN','source_type'=>'thesis','faculty'=>null,'program'=>null,
        'topic_id'=>30,'student_id'=>20,'cohort'=>null,'term'=>'1','academic_year'=>'2026','round'=>1,'effective_period'=>null];
    $repo->contexts[1][10]=['role'=>'lecturer','assignment'=>'registration:1:supervisor:10','title'=>'Synthetic topic','locked'=>false,'scope'=>$scope];
    $repo->contexts[1][11]=['role'=>'lecturer','assignment'=>'defense:9:member:11','title'=>'Synthetic topic','locked'=>false,'scope'=>$scope];
    $repo->contexts[2][12]=['role'=>'lecturer','assignment'=>'registration:2:supervisor:12','title'=>'Other synthetic topic','locked'=>false,'scope'=>$scope];
    return [$repo,new UnifiedGradingWorkflow($repo)];
}
function check(bool $ok,string $why): void { if (!$ok) throw new RuntimeException($why); }
function request(UnifiedGradingWorkflow $w,int $actor=10,string $key='a',int $version=0,string $remark='synthetic comment'): array
{ return ['binding'=>$w->view(1,$actor)['context']['binding'],'record_version'=>$version,'request_key'=>str_repeat($key,32),'draft'=>['remark'=>$remark,'evidence_refs'=>['TEST-01']]]; }
function code(array $result,string $expected): void { check($result['code']===$expected,'Expected '.$expected.' got '.json_encode($result)); }
$cases=[];
function runCase(string $id,callable $run,string $acceptance='PASS'): void
{
    global $cases;
    try { $run(); $cases[]=['id'=>$id,'technical'=>'PASS','register_status'=>$acceptance]; }
    catch(Throwable $e) { $cases[]=['id'=>$id,'technical'=>'FAIL','register_status'=>'FAIL','error'=>$e->getMessage()]; }
}
runCase('UG-01',function(){
    [$r,$w]=fixture();
    foreach(['DATN','KLTN','TTTN'] as $type){
        $r->contexts[1][10]['scope']['assessment_type']=$type;
        $v=$w->view(1,10);$h=UnifiedGradingForm::html($v,'synthetic-csrf');
        check(str_contains($h,'Unified grading: '.$type)&&str_contains($h,'POLICY_APPROVED'),'common renderer');
        check($v['total']===null&&$v['official_grading_enabled'],'never fake zero before scoring; official QĐ 369 enabled');
    }
});
runCase('UG-02',function(){
    [$r,$w]=fixture();
    code($w->execute(1,10,'finalize',['binding'=>$w->view(1,10)['context']['binding'],'record_version'=>0,'request_key'=>str_repeat('c',32),'draft'=>['remark'=>'','evidence_refs'=>[]]]),'SCORE_REQUIRED_BEFORE_FINALIZE');
    check(!$r->rows && count($r->audits)===1,'premature finalize audited and blocked without score');
    $p=new GradingPolicyResolver();
    check($p->resolve([])['status']==='POLICY_APPROVED','default CTUT QĐ 369 approved');
    $a=['policy_id'=>'A','version'=>'1','source_hash'=>str_repeat('a',64),'OFFICIAL_CONFIRMED'=>true];
    check($p->resolve([],[$a])['status']==='POLICY_PENDING','config flag alone not approval');
    $b=$a;$b['policy_id']='B';
    check($p->resolve([],[$a,$b])['status']==='POLICY_AMBIGUOUS','ambiguous sources');
    $bad=$a;$bad['version']=[];
    try{$p->resolve([],[$bad]);throw new RuntimeException('invalid source accepted');}
    catch(DomainException $e){check($e->getMessage()==='INVALID_POLICY_SOURCE','source types');}
});
runCase('UG-03',function(){
    foreach(['assessment_type'=>'TTTN','cohort'=>'new','term'=>'2','round'=>2,'effective_period'=>'later','topic_id'=>31,'student_id'=>21] as $field=>$new){
        [$r,$w]=fixture();$old=request($w);code($w->execute(1,10,'save_draft',$old),'DRAFT_SAVED');$bytes=C::canonical($r->rows);
        $r->contexts[1][10]['scope'][$field]=$new;
        code($w->execute(1,10,'save_draft',$old),'SCOPE_CHANGED');
        $view=$w->view(1,10);check($view['scope_changed']&&$view['draft']===null,'old content not carried');
        $re=request($w,10,'b',1);code($w->execute(1,10,'save_draft',$re),'REBIND_REQUIRED');
        $re['draft']=['remark'=>'','evidence_refs'=>[]];code($w->execute(1,10,'rebind_draft',$re),'DRAFT_SAVED');
        check(C::canonical([$r->rows[1][10][0]])===C::canonical(json_decode($bytes,true)[1][10]),'history preserved');
    }
});
runCase('UG-04',function(){
    [$r,$w]=fixture();
    $res=$w->execute(1,10,'submit_score',request($w)+['scores'=>['tp2'=>8,'tp3'=>5,'supervisor'=>-1,'chair'=>8,'secretary'=>8,'examiner'=>8]]);
    check($res['code']==='INVALID_SCORE_RANGE' && !$r->rows,'negative score rejected cleanly');
});
runCase('UG-05',function(){
    [$r,$w]=fixture();code($w->execute(1,10,'save_draft',request($w)),'DRAFT_SAVED');
    code($w->execute(1,11,'save_draft',request($w,11)),'DRAFT_SAVED');
    check(count($r->rows[1][10])===1&&count($r->rows[1][11])===1,'actor histories separate');
});
runCase('UG-06',function(){
    [$r,$w]=fixture();
    $res=$w->execute(1,10,'submit_score',request($w)+['scores'=>['tp2'=>8,'tp3'=>5,'supervisor'=>8,'chair'=>9.5,'secretary'=>7.0,'examiner'=>8]]);
    check($res['code']==='SCORE_FLAGGED_DISCREPANCY' && ($res['calculation']['discrepancy']??false)===true,'discrepancy flagged under QĐ 369');
});
runCase('UG-07',function(){
    [$r,$w]=fixture();code($w->execute(2,10,'save_draft',request($w)),'OBJECT_SCOPE_DENIED');
    $r->contexts[1][99]=$r->contexts[1][10];$r->contexts[1][99]['role']='admin';
    code($w->execute(1,99,'finalize',[]),'OBJECT_SCOPE_DENIED');
    $c=new UnifiedGradingController($w);$in=request($w);
    $post=['reg_id'=>'1','action'=>'save_draft','binding'=>$in['binding'],'record_version'=>'0','request_key'=>$in['request_key'],'actor_id'=>11];
    foreach (['actor_id','student_id','enterprise_id','marker_assignment_id','rubric_id','policy_version','scorer_role'] as $field) {
        unset($post['actor_id']);$bad=$post;$bad[$field]='forged';
        code($c->save(10,'POST',true,$bad),'UNKNOWN_FIELD');
    }
    check(!$r->rows,'no foreign write');
});
runCase('UG-08',function(){
    [$r,$w]=fixture();$in=request($w);$r->contexts[1][10]['locked']=true;
    code($w->execute(1,10,'save_draft',$in),'LOCKED_RECORD_DENIED');
    code($w->execute(1,10,'unlock',[]),'OBJECT_SCOPE_DENIED');check(!$r->rows,'locked immutable');
});
runCase('UG-09',function(){
    [$r,$w]=fixture();$v=$w->export(1,10);check(str_contains(UnifiedGradingForm::html($v['view'],'',true),'DRAFT / NOT OFFICIAL'),'private watermark before score');
    $pdfDir=getenv('ST_GRADING_PDF_DIR');
    if ($pdfDir) {
        $pdf=UnifiedGradingForm::pdf($v['view']);
        check(str_starts_with($pdf,'%PDF-'),'actual PDF engine');
        file_put_contents($pdfDir.'/grading_draft.pdf',$pdf);
    }
    code($w->export(1,10,true),'SCORE_REQUIRED_BEFORE_EXPORT');
    code($w->execute(1,10,'submit_score',request($w)+['scores'=>['tp2'=>8,'tp3'=>5,'supervisor'=>8,'chair'=>8,'secretary'=>8,'examiner'=>8]]),'SCORE_SUBMITTED');
    code($w->export(1,10,true),'OFFICIAL_EXPORT_READY');
    try{$w->export(2,10);throw new RuntimeException('unauthorized export allowed');}catch(DomainException $e){check($e->getMessage()==='OBJECT_SCOPE_DENIED','denied');}
});
runCase('UG-10',function(){
    [$r,$w]=fixture();
    $c=$w->execute(1,10,'compute',['scores'=>['tp2'=>8.0,'tp3'=>6.0,'supervisor'=>9.0,'chair'=>9.0,'secretary'=>9.0,'examiner'=>9.0]]);
    check($c['code']==='SCORE_COMPUTED' && $c['total']===8.6 && !$r->rows,'compute CT1 without mutation');
});
runCase('UG-11',function(){
    $d=C::dictionary();check(isset($d['grading.component.input_score'],$d['grading.marker_score.input_score']),'qualified identities');
    check($d['grading.component.max_score'][0]==='exact_decimal|null','decimal max contract');
    try{C::draft(['TP3'=>'8']);throw new RuntimeException('score migration accepted');}catch(DomainException $e){check($e->getMessage()==='UNKNOWN_FIELD','not flattened');}
});
runCase('UG-12',function(){
    [$r,$w]=fixture();$r->contexts[1][10]['scope']['assessment_type']='TTTN';$r->contexts[1][10]['scope']['source_type']='internship';
    check($w->view(1,10)['total']===null,'never fake zero before scoring');
    $res=$w->execute(1,10,'compute',['scores'=>['tp1'=>8.5,'tp2'=>9.0,'tp3'=>5.0,'supervisor'=>8.0,'examiner'=>9.0]]);
    check($res['ok'] && $res['total']===8.2,'TTTN CT2 computed with 2-assessor TP4');
});
runCase('UG-13',function(){[$r,$w]=fixture();$r->contexts[1][10]['assignment']='';code($w->execute(1,10,'save_draft',[]),'OBJECT_SCOPE_DENIED');});
runCase('UG-14',function(){[$r,$w]=fixture();$v=$w->view(1,10);check($v['draft']===null&&$v['total']===null,'missing not zero');});
runCase('UG-15',function(){
    [$r,$w]=fixture();$c=new UnifiedGradingController($w);$in=request($w);
    $post=['reg_id'=>'1','action'=>'save_draft','binding'=>$in['binding'],'record_version'=>'0','request_key'=>$in['request_key'],'remark'=>'<script>alert(1)</script>','evidence_refs'=>'TEST-01'];
    code($c->save(10,'POST',false,$post),'CSRF_INVALID');check(!$r->rows,'csrf denied before write');
    code($c->save(10,'POST',true,$post),'DRAFT_SAVED');
    $h=UnifiedGradingForm::html($w->view(1,10),'csrf');
    check(!str_contains($h,'<script>alert(1)</script>')&&str_contains($h,'&lt;script&gt;alert(1)&lt;/script&gt;'),'independent XSS control');
    if (session_status()===PHP_SESSION_NONE) session_start();
    $_SESSION['_csrf']['csrf_token']='real-local-token';
    check(!CsrfManager::validateToken('wrong')&&CsrfManager::validateToken('real-local-token'),'actual CSRF manager');
});
runCase('UG-16',function(){
    check(C::decimal('8.25')==='8.25','exact decimal');
    foreach([NAN,INF,-1,'NaN','INF','8,25','-1','1e2','01',[],null] as $bad){
        try{C::decimal($bad);throw new RuntimeException('invalid decimal accepted');}catch(DomainException $e){check($e->getMessage()==='INVALID_DECIMAL','decimal reject');}
    }
});
runCase('UG-17',function(){
    [$r,$w]=fixture();$a=request($w);$b=request($w,10,'b');
    code($w->execute(1,10,'save_draft',$a),'DRAFT_SAVED');$audits=count($r->audits);
    code($w->execute(1,10,'save_draft',$a),'IDEMPOTENT_REPLAY');check(count($r->audits)===$audits,'no duplicate successful audit');
    code($w->execute(1,10,'save_draft',$b),'VERSION_CONFLICT');
    $a['draft']['remark']='different';code($w->execute(1,10,'save_draft',$a),'REPLAY_CONFLICT');
    check(count($r->rows[1][10])===1,'single version');
    unset($r->contexts[1][10]);code($w->execute(1,10,'save_draft',$a),'OBJECT_SCOPE_DENIED');
    [$r2,$w2]=fixture();$request=request($w2);$r2->failAudit=true;
    try{$w2->execute(1,10,'save_draft',$request);throw new LogicException('failed storage was committed');}
    catch(RuntimeException $e){check($e->getMessage()==='synthetic storage failure','storage error propagated');}
    check(!$r2->rows && !$r2->audits,'transaction rollback after audit failure');
},'DB_E2E_BLOCKED');
runCase('UG-18',function(){
    [$r,$w]=fixture();code($w->execute(1,10,'save_draft',request($w)),'DRAFT_SAVED');
    $old=C::canonical($r->rows[1][10][0]);
    code($w->execute(1,10,'save_draft',request($w,10,'b',1,'revision')),'DRAFT_SAVED');
    check(C::canonical($r->rows[1][10][0])===$old,'append-only history');
});
runCase('UG-19',function(){
    [$r,$w]=fixture();$v=$w->view(1,10);check($v['public_projection']===null,'no publication before finalize');
    code($w->execute(1,10,'submit_score',request($w)+['scores'=>['tp2'=>8,'tp3'=>5,'supervisor'=>8,'chair'=>8,'secretary'=>8,'examiner'=>8]]),'SCORE_SUBMITTED');
    code($w->execute(1,10,'finalize',request($w,10,'b',1)),'GRADE_FINALIZED');
    $r->contexts[1][10]['locked']=true;$v2=$w->view(1,10);
    check(($v2['public_projection']['final_score']??null)===7.7,'locked finalized record exposes official projection');
});
runCase('UG-20',function(){
    [$r,$w]=fixture();
    $res=$w->execute(1,10,'compute',['scores'=>['at_enterprise'=>true,'tp1'=>9.0,'tp2'=>8.0,'tp3'=>7.0,'supervisor'=>8.5,'chair'=>8.5,'secretary'=>8.5,'examiner'=>8.5]]);
    check($res['ok'] && $res['total']===8.4 && $res['calculation']['formula_code']==='CT2','enterprise CT2 calculation accurate');
});
runCase('AP-01',function(){[$r,$w]=fixture();$a=request($w);$r->contexts[1][10]['assignment']='new-assignment';code($w->execute(1,10,'save_draft',$a),'SCOPE_CHANGED');});
runCase('AP-02',function(){[$r,$w]=fixture();code($w->execute(1,12,'save_draft',[]),'OBJECT_SCOPE_DENIED');});
runCase('AP-03',function(){[$r,$w]=fixture();$a=request($w);unset($r->contexts[1][10]);code($w->execute(1,10,'save_draft',$a),'OBJECT_SCOPE_DENIED');},'DB_E2E_BLOCKED');
runCase('AP-04',function(){[$r,$w]=fixture();code($w->export(1,10,true),'SCORE_REQUIRED_BEFORE_EXPORT');try{$w->export(1,99);throw new RuntimeException('public export');}catch(DomainException $e){check($e->getMessage()==='OBJECT_SCOPE_DENIED','private export');}});
runCase('AP-05',function(){[$r,$w]=fixture();$c=new UnifiedGradingController($w);code($c->save(10,'POST',false,[]),'CSRF_INVALID');check(!str_contains(UnifiedGradingForm::html($w->view(1,10),'<img onerror=x>'),'<img onerror=x>'),'csrf token escaped');});
runCase('AP-06',function(){[$r,$w]=fixture();$a=request($w);$a['draft']['input_score']='NaN';code($w->execute(1,10,'save_draft',$a),'UNKNOWN_FIELD');});
foreach ([C::class, UnifiedGradingWorkflow::class, UnifiedGradingForm::class, UnifiedGradingController::class] as $class) {
    $path=(new ReflectionClass($class))->getFileName();
    check(str_starts_with($path,dirname(__DIR__).'/modules/'),'candidate source loaded: '.$class);
}
$failed=count(array_filter($cases,fn($c)=>$c['technical']==='FAIL'));
echo json_encode(['evidence_class'=>'E4_INTERNAL_UNIT_DOUBLE_NOT_E2E','cases'=>$cases,
    'technical_executed'=>count($cases),'technical_pass'=>count($cases)-$failed,'technical_fail'=>$failed,
    'neutral_register_pass'=>count(array_filter($cases,fn($c)=>$c['register_status']==='PASS')),
    'register_blocked'=>count(array_filter($cases,fn($c)=>in_array($c['register_status'],['BLOCKED_POLICY','DB_E2E_BLOCKED'],true)))],
    JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
exit($failed?1:0);
