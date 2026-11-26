<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/vendor/autoload.php';

use SmartThesis\Modules\Profile\Application\GetElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Application\ProfileProjectionPolicy;
use SmartThesis\Modules\Profile\Domain\ProfileAccessQueryInterface;
use SmartThesis\Modules\Profile\Domain\ProfileOptionalEvidenceQueryInterface;
use SmartThesis\Modules\Profile\Domain\ProfileSourceQueryInterface;
use SmartThesis\Modules\Profile\Domain\AuthorizedProfileScope;

$ep02Passed=0;$ep02Failed=0;$ep02Total=0;
function ep02It(string $name,callable $test):void { global $ep02Passed,$ep02Failed,$ep02Total;$ep02Total++;try{$test();echo "[PASS] $name\n";$ep02Passed++;}catch(Throwable $e){echo "[FAIL] $name: {$e->getMessage()}\n";$ep02Failed++;}}
function ep02Assert(bool $ok,string $message):void { if(!$ok) throw new RuntimeException($message); }

final class Ep02Access implements ProfileAccessQueryInterface {
    public array $actors=[1=>['id'=>1,'role'=>'student'],2=>['id'=>2,'role'=>'student'],10=>['id'=>10,'role'=>'lecturer'],
        11=>['id'=>11,'role'=>'lecturer'],20=>['id'=>20,'role'=>'dean'],21=>['id'=>21,'role'=>'secretary'],
        22=>['id'=>22,'role'=>'admin'],30=>['id'=>30,'role'=>'it_admin']];
    public function findActiveActor(int $actorId):?array{return $this->actors[$actorId]??null;}
    public function getSupervisedScopes(int $lecturerId,int $studentId):array{
        if ($lecturerId===10&&$studentId===1) return ['registrations'=>[5], 'internships'=>[]];
        return ['registrations'=>[], 'internships'=>[]];
    }
}
final class Ep02Source implements ProfileSourceQueryInterface {
    public string $mode='thesis';
    public function findStudent(int $studentId):?array {
        if($studentId===404)return null;
        return ['username'=>'SV001','full_name'=>'Student One','class_name'=>'CT01','department'=>'IT',
            'credits_accumulated'=>140,'total_credits_required'=>150,'gpa'=>3.25,'thesis_eligible'=>1,
            'email'=>'private@example.test','phone'=>'0900000000'];
    }
    public function loadAcademicEvidence(int $studentId, AuthorizedProfileScope $scope):array {
        $base=['traditional'=>null,'enterprise'=>null,'milestones'=>[],'weekly_reports'=>[],'enterprise_reports'=>[],
            'submissions'=>[],'defense'=>null,'grade'=>null,'enterprise_evaluation'=>null];
        if($this->mode==='unknown')return $base;
        if($this->mode==='ambiguous'){$base['traditional']=$this->thesis();$base['enterprise']=$this->internship();return $base;}
        if($this->mode==='internship') {
            $base['enterprise']=$this->internship();
            $base['enterprise_reports']=[['week_number'=>1,'status'=>'approved','created_at'=>'2026-02-01 08:00:00','enterprise_verified_status'=>'verified']];
            $base['submissions']=[['id'=>8,'status'=>'pending','plagiarism_status'=>'completed','submitted_at'=>'2026-03-01 08:00:00','file_path'=>'secret.zip']];
            return $base;
        }
        if($this->mode==='traditional_internship'){$base['traditional']=$this->thesis();$base['traditional']['topic_type']='internship';return $base;}
        $base['traditional']=$this->thesis();
        $base['milestones']=[['phase_name'=>'Chapter','phase_order'=>1,'status'=>'approved','submitted_at'=>'2026-01-05 08:00:00','reviewed_at'=>'2026-01-06 08:00:00']];
        $base['weekly_reports']=[['week_number'=>1,'status'=>'approved','created_at'=>'2026-01-07 08:00:00']];
        $base['submissions']=[['id'=>7,'status'=>'approved','plagiarism_status'=>'completed','submitted_at'=>'2026-02-01 08:00:00','file_path'=>'secret.zip','lecturer_comment'=>'private']];
        $base['defense']=['defense_date'=>'2026-02-10 08:00:00','status'=>'completed'];
        $base['grade']=['type'=>'thesis','final_score'=>9.2];
        return $base;
    }
    private function thesis():array{return ['registration_id'=>5,'topic_type'=>'thesis','topic_title'=>'Smart Thesis',
        'supervisor_name'=>'Lecturer One','registration_status'=>'completed','outline_status'=>'approved',
        'registration_date'=>'2026-01-01 08:00:00','start_date'=>'2026-01-03','approved_at'=>'2026-01-02 08:00:00',
        'eligible_for_defense'=>1,'final_submission_status'=>'approved','grading_status'=>'finalized'];}
    private function internship():array{return ['internship_id'=>6,'topic_title'=>'Enterprise Project','enterprise_name'=>'Acme',
        'supervisor_name'=>null,'internship_status'=>'ongoing','grading_status'=>'pending','created_at'=>'2026-01-01 08:00:00'];}
}
final class Ep02Optional implements ProfileOptionalEvidenceQueryInterface {
    public bool $available=true;
    public string $mode='up';
    public function loadAiEvidence(int $studentId):array{return $this->available?['availability'=>'AVAILABLE','authority'=>'ADVISORY_ONLY','suggestion_count'=>2]:['availability'=>'UNAVAILABLE','authority'=>'ADVISORY_ONLY'];}
    public function loadIntegrityEvidence(?int $registrationId,array $submissionIds):array {
        if ($this->mode==='down') return ['availability'=>'UNAVAILABLE','mode'=>'VERIFICATION_ONLY'];
        return ['availability'=>'AVAILABLE','mode'=>'VERIFICATION_ONLY','tsa'=>['record_count'=>1,'integrity_evidence_available'=>true],
            'copyright_record_count'=>1];
    }
}
function ep02Fixture():array{$a=new Ep02Access();$s=new Ep02Source();$o=new Ep02Optional();$q=new GetElectronicAcademicProfile(new ProfileProjectionPolicy($a),$s,$o);return[$q,$s,$o];}
function ep02Model($result):array{ep02Assert($result->isSuccess(),'expected success');return $result->getData()->toArray();}

ep02It('EP02-AUTH-01 student reads own profile',function(){[$q]=ep02Fixture();ep02Assert(ep02Model($q->execute(1,'student',1))['projection']==='STUDENT','wrong projection');});
ep02It('EP02-AUTH-02 student cannot read another profile',function(){[$q]=ep02Fixture();$r=$q->execute(2,'student',1);ep02Assert($r->getErrorCode()==='FORBIDDEN','must deny');});
ep02It('EP02-AUTH-03 assigned supervisor reads profile',function(){[$q]=ep02Fixture();ep02Assert(ep02Model($q->execute(10,'lecturer',1))['projection']==='SUPERVISOR','wrong projection');});
ep02It('EP02-AUTH-04 unassigned supervisor is denied',function(){[$q]=ep02Fixture();ep02Assert($q->execute(11,'lecturer',1)->getErrorCode()==='FORBIDDEN','must deny');});
ep02It('EP02-AUTH-05 forged role is denied',function(){[$q]=ep02Fixture();ep02Assert($q->execute(1,'dean',1)->getErrorCode()==='FORBIDDEN','forged role accepted');});
ep02It('EP02-AUTH-06 direct application IDOR is denied',function(){[$q]=ep02Fixture();ep02Assert($q->execute(2,'student',1)->isFailure(),'application bypassed policy');});
ep02It('EP02-AUTH-07 academic management roles are allowed',function(){[$q]=ep02Fixture();foreach([[20,'dean'],[21,'secretary'],[22,'admin']] as [$id,$role])ep02Assert(ep02Model($q->execute($id,$role,1))['projection']==='ACADEMIC_MANAGEMENT',"$role denied");});
ep02It('EP02-AUTH-08 technical administrator is denied',function(){[$q]=ep02Fixture();ep02Assert($q->execute(30,'it_admin',1)->getErrorCode()==='FORBIDDEN','technical role accepted');});
ep02It('EP02-DATA-01 missing target returns NOT_FOUND after authorization',function(){[$q]=ep02Fixture();ep02Assert($q->execute(20,'dean',404)->getErrorCode()==='NOT_FOUND','wrong error');});
ep02It('EP02-PATH-01 thesis evidence projects correct path and finalized result',function(){[$q]=ep02Fixture();$m=ep02Model($q->execute(1,'student',1));ep02Assert($m['sections']['graduation_path']['value']==='THESIS','wrong path');ep02Assert($m['sections']['thesis']['final_result']['final_score']===9.2,'missing grade');});
ep02It('EP02-PATH-02 enterprise internship projects available partial-safe fields',function(){[$q,$s]=ep02Fixture();$s->mode='internship';$m=ep02Model($q->execute(1,'student',1));ep02Assert($m['sections']['graduation_path']['value']==='INTERNSHIP','wrong path');ep02Assert($m['sections']['internship']['enterprise_name']==='Acme','missing enterprise');ep02Assert(array_key_exists('supervisor_name',$m['sections']['internship']),'nullable supervisor omitted');});
ep02It('EP02-PATH-03 traditional internship reports PARTIAL_DATA',function(){[$q,$s]=ep02Fixture();$s->mode='traditional_internship';$m=ep02Model($q->execute(1,'student',1));ep02Assert($m['sections']['internship']['availability']==='PARTIAL_DATA','must be partial');});
ep02It('EP02-PATH-04 absent or ambiguous evidence is UNKNOWN',function(){foreach(['unknown','ambiguous'] as $mode){[$q,$s]=ep02Fixture();$s->mode=$mode;$m=ep02Model($q->execute(1,'student',1));ep02Assert($m['sections']['graduation_path']['value']==='UNKNOWN',"$mode not unknown");}});
ep02It('EP02-OPTIONAL optional AI and integrity outages preserve core profile',function(){[$q,$s,$o]=ep02Fixture();$o->available=false;$m=ep02Model($q->execute(1,'student',1));ep02Assert($m['metadata']['status']==='PARTIAL_DATA','missing partial status');ep02Assert($m['sections']['thesis']['topic_title']==='Smart Thesis','core lost');});
ep02It('EP02-PRIVACY supervisor projection filters GPA and contact details',function(){[$q]=ep02Fixture();$m=ep02Model($q->execute(10,'lecturer',1));ep02Assert(!isset($m['sections']['academic_summary']['gpa']),'gpa leaked');ep02Assert(!isset($m['sections']['identity']['email']),'email leaked');});
ep02It('EP02-EVIDENCE does not fabricate projects or authoritative skills',function(){[$q]=ep02Fixture();$m=ep02Model($q->execute(1,'student',1));ep02Assert($m['sections']['academic_projects']['items']===[],'project fabricated');ep02Assert($m['sections']['skills_evidence']['items']===[],'skill fabricated');});
ep02It('EP02-PRIVACY submission projection excludes paths and comments',function(){[$q]=ep02Fixture();$json=json_encode(ep02Model($q->execute(1,'student',1)));ep02Assert(!str_contains($json,'secret.zip')&&!str_contains($json,'private'),'sensitive field leaked');});
ep02It('EP02-JOURNEY contains only observed timestamped events',function(){[$q]=ep02Fixture();$j=ep02Model($q->execute(1,'student',1))['sections']['learning_journey'];foreach($j['events'] as $event)ep02Assert(($event['occurred_at']??'')!=='','fabricated timestamp');ep02Assert($j['ordering']==='OBSERVED_TIMESTAMPS_ONLY','ordering authority overstated');});
ep02It('EP02-READMODEL immutable contract is exposed',function(){[$q]=ep02Fixture();$model=$q->execute(1,'student',1)->getData();ep02Assert((new ReflectionClass($model))->isReadOnly(),'read model is mutable');ep02Assert($model->metadata()['read_only']===true,'read-only metadata missing');});

echo "\nEP-02 PROFILE TARGETED: $ep02Passed/$ep02Total PASS, $ep02Failed FAIL\n";
exit($ep02Failed===0?0:1);
