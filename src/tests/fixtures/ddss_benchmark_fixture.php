<?php
declare(strict_types=1);
use SmartThesis\Modules\Ddss\Domain\{Snapshot,ScopeGrant,CouncilPolicy,Input};
/** Versioned in-memory synthetic projections. No DB inserts or real identities. */
function ddssBenchmarkCase(string $name,int $seed=1729, ?int $projectionRows=null): array
{
    if($seed<1){throw new InvalidArgumentException('SEED_REQUIRED');}
    [$n,$candidateCount]=match($name){'small'=>[2,5],'medium'=>[12,12],'constrained'=>[8,6],'infeasible'=>[6,5],'truncated'=>[12,12],'large'=>[40,32],default=>throw new InvalidArgumentException('CASE_REQUIRED')};
    $state=$seed%2147483647;$next=static function()use(&$state):int{$state=($state*48271)%2147483647;return $state;};
    $rows=array_fill_keys(['registrations','topics','lecturers','milestones','internships','councils','skills','credentials'],[]);
    $lecturers=range(201,200+$candidateCount);$regId=0;$councilId=0;$expected=['matching'=>0,'proposal'=>0,'defense_flag'=>0,'internship_completed'=>0,'overdue'=>0,'supervision_by_lecturer'=>[]];
    $append=function(int $lecturer,string $type)use(&$rows,&$regId,&$expected):void{
        $id=++$regId;$student=1000+$id;$topic=2000+$id;
        $rows['registrations'][]=['id'=>$id,'student_id'=>$student,'topic_id'=>$topic,'lecturer_id'=>$lecturer,'status'=>'approved','type'=>$type,'outline_status'=>$id%3===0?'approved':'none','eligible_for_defense'=>$id%2,'grading_status'=>'pending','final_submission_status'=>'none'];
        $rows['topics'][]=['id'=>$topic,'lecturer_id'=>$lecturer,'type'=>$type,'approval_status'=>'approved','max_slots'=>1];
        $expected['matching']++;$expected['supervision_by_lecturer'][$lecturer]=($expected['supervision_by_lecturer'][$lecturer]??0)+1;$expected['proposal']+=(int)($id%3===0);$expected['defense_flag']+=$id%2;
        if($type==='thesis'){if($id%3!==0 && $id%4===0){$expected['overdue']++;}$rows['milestones'][]=['id'=>$id,'reg_id'=>$id,'phase_order'=>1,'status'=>$id%3===0?'approved':'pending','deadline_date'=>$id%4===0?'2026-10-29':'2026-11-10','submitted_at'=>$id%3===0?'2026-10-28 10:00:00':null];}
        else{$done=$id%4===0;$rows['internships'][]=['id'=>$id,'registration_id'=>$id,'status'=>$done?'completed':'active','grading_status'=>'pending'];$expected['internship_completed']+=(int)$done;}
        if($id%7!==0){$rows['skills'][]=['user_id'=>$student,'skill_id'=>$id%2+1,'skill_name'=>$id%2?' PHP ':'SQL'];}
    };
    for($i=0;$i<$n;$i++){$append(201,'thesis');}
    foreach($lecturers as $index=>$lecturer){
        $rows['lecturers'][]=['id'=>$lecturer,'academic_rank'=>'TS','max_students_quota'=>5,'is_active'=>1,'account_status'=>'active'];
        $currentCouncil=$index<2?10+$next()%9:$next()%3;
        for($j=0;$j<$currentCouncil;$j++){$rows['councils'][]=['id'=>++$councilId,'lecturer_id'=>$lecturer,'role_in_council'=>'member'];}
        $currentSupervision=$index<2?8+$next()%9:$next()%4;
        for($j=0;$j<$currentSupervision;$j++){$append($lecturer,$j%2?'internship':'thesis');}
    }
    if($projectionRows!==null){
        if($projectionRows<$regId || $projectionRows>5000)throw new InvalidArgumentException('PROJECTION_ROW_BOUND');
        while($regId<$projectionRows){$append($lecturers[$regId%count($lecturers)],$regId%2?'internship':'thesis');}
    }
    $scope=new ScopeGrant(1,1,1,array_column($rows['registrations'],'id'),array_column($rows['topics'],'id'),$lecturers,'SYNTHETIC_DDSS_BENCHMARK_V1','VERIFIED_SYNTHETIC');
    $snapshot=new Snapshot($scope,new DateTimeImmutable('2026-10-30T12:00:00+07:00'),$rows);
    $roles=[];foreach(['chair','reviewer','secretary'] as $index=>$role){$eligible=$name==='constrained'?array_slice($lecturers,$index*2,2):$lecturers;$roles[$role]=['eligible_ids'=>$eligible,'ranks'=>['TS']];}
    $limit=$name==='infeasible'?1:($name==='constrained'?4:(int)ceil($n*3/$candidateCount)+2);
    $capacity=array_fill_keys($lecturers,$limit);$relations=[];foreach(range(1,$n) as $id){$relations[$id]=['verified'=>true,'student_id'=>1000+$id,'supervisor_id'=>201,'source_reference'=>'SYNTHETIC_TEST_RELATION_FACT','status'=>'CLEAR'];}
    $policy=new CouncilPolicy($roles,array_keys($roles),$capacity,'SYNTHETIC_ENGINEERING_POLICY_NOT_REGULATION',$name==='truncated'?1:10000,$relations);
    return ['version'=>'ddss-benchmark-v1','name'=>$name,'seed'=>$seed,'snapshot'=>$snapshot,'policy'=>$policy,'registration_ids'=>range(1,$n),'expected'=>$expected,
        'dataset_hash'=>Input::hash(['rows'=>$rows,'scope'=>get_object_vars($scope),'policy'=>get_object_vars($policy),'version'=>'ddss-benchmark-v1','seed'=>$seed])];
}
/** Independent result checker; never calls the optimizer or its candidate builder. */
function ddssCheckAssignment(array $case,array $result): int
{
    $policy=$case['policy'];$regs=array_column($case['snapshot']->rows['registrations'],null,'id');$lecturers=array_column($case['snapshot']->rows['lecturers'],null,'id');$used=[];$violations=0;$seen=[];
    foreach($result['recommendations'] as $rec){
        $id=$rec['registration_id'];if(!in_array($id,$case['registration_ids'],true) || isset($seen[$id])){$violations++;continue;}$seen[$id]=true;
        $a=$rec['assignments'];if(count($a)!==count($policy->roles) || count(array_unique($a))!==count($a))$violations++;
        foreach($a as $role=>$lid){$rule=$policy->roles[$role]??null;$l=$lecturers[$lid]??null;
            if(!$rule || !$l || !in_array($lid,$rule['eligible_ids'],true) || !in_array($l['academic_rank'],$rule['ranks'],true) || $l['is_active']!==1 || $l['account_status']!=='active')$violations++;
            if(in_array($role,$policy->forbiddenSupervisorRoles,true) && $lid===$regs[$id]['lecturer_id'])$violations++;
            $used[$lid]=($used[$lid]??0)+1;
        }
        if(($policy->relationshipEvidence[$id]['status']??null)==='CONFLICT')$violations++;
    }
    foreach($used as $lid=>$n){if($n>($policy->maxAdditional[$lid]??0))$violations++;}
    if($result['feasible']===true && count($seen)!==count($case['registration_ids']))$violations++;
    return $violations;
}
/** Exhaustive small-case oracle: independently enumerate legal assignments and objective. */
function ddssSmallOracle(array $case): ?int
{
    if($case['name']!=='small'){return null;}
    $s=$case['snapshot'];$p=$case['policy'];$regs=array_column($s->rows['registrations'],null,'id');$base=array_fill_keys(array_column($s->rows['lecturers'],'id'),0);$seen=[];
    foreach($s->rows['councils'] as $m){$key=$m['id'].':'.$m['lecturer_id'];if(!isset($seen[$key])){$base[$m['lecturer_id']]++;$seen[$key]=true;}}
    $tasks=[];$roles=$p->roles;ksort($roles);foreach($case['registration_ids'] as $id){foreach($roles as $role=>$rule){$tasks[]=[$id,$role,$rule];}}
    $used=[];$assigned=[];$best=null;
    $walk=function(int $i)use(&$walk,&$used,&$assigned,&$best,$tasks,$regs,$p,$base):void{
        if($i===count($tasks)){$score=0;foreach($base as $lid=>$n){$v=$n+($used[$lid]??0);$score+=$v*$v;}$best=$best===null?$score:min($best,$score);return;}
        [$id,$role,$rule]=$tasks[$i];foreach($rule['eligible_ids'] as $lid){
            if((in_array($role,$p->forbiddenSupervisorRoles,true) && $lid===$regs[$id]['lecturer_id']) || ($used[$lid]??0)>=($p->maxAdditional[$lid]??0) || in_array($lid,$assigned[$id]??[],true))continue;
            $used[$lid]=($used[$lid]??0)+1;$assigned[$id][$role]=$lid;$walk($i+1);$used[$lid]--;unset($assigned[$id][$role]);
        }
    };$walk(0);return $best;
}
