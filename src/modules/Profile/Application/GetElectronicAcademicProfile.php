<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Application;
use SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Domain\ProfileOptionalEvidenceQueryInterface;
use SmartThesis\Modules\Profile\Domain\ProfileSourceQueryInterface;
use SmartThesis\Shared\Domain\Result;

final class GetElectronicAcademicProfile {
    public function __construct(private ProfileProjectionPolicy $policy,private ProfileSourceQueryInterface $source,private ProfileOptionalEvidenceQueryInterface $optional) {}
    public function execute(int $actorId,string $claimedRole,int $studentId): Result {
        $scope=$this->policy->authorize($actorId,$claimedRole,$studentId);
        if ($scope===null) return Result::failure('Electronic academic profile access denied.','FORBIDDEN');
        $student=$this->source->findStudent($studentId);
        if ($student===null) return Result::failure('Student profile was not found.','NOT_FOUND');
        $e=$this->source->loadAcademicEvidence($studentId, $scope);
        [$path,$record]=$this->path($e);
        $ids=array_map(static fn(array $x):int=>(int)$x['id'],array_filter($e['submissions']??[],static fn($x):bool=>isset($x['id'])));
        $ai=$this->optional->loadAiEvidence($studentId);
        $integrity=$this->optional->loadIntegrityEvidence(isset($record['registration_id'])?(int)$record['registration_id']:null,$ids);
        $sections=$this->project($scope->projection,$student,$e,$path,$record,$ai,$integrity);
        $partial=$path==='UNKNOWN'||($path==='INTERNSHIP'&&($sections['internship']['availability']??'')!=='AVAILABLE')
            ||($ai['availability']??'')!=='AVAILABLE'||($integrity['availability']??'')!=='AVAILABLE';
        return Result::success(new ElectronicAcademicProfile($studentId,$scope->projection,$sections,[
            'status'=>$partial?'PARTIAL_DATA':'AVAILABLE','read_only'=>true,'schema_version'=>'EP02-V1',
            'authority'=>'EXISTING_OPERATIONAL_SOURCES']));
    }
    private function path(array $e): array {
        $traditional=$e['traditional']??null; $enterprise=$e['enterprise']??null;
        if ($traditional&&$enterprise) {
            if (isset($enterprise['registration_id']) && (int)$enterprise['registration_id']>0
                && (int)$enterprise['registration_id']===(int)($traditional['registration_id']??0)
                && strtolower((string)($traditional['topic_type']??''))==='internship') return ['INTERNSHIP',array_merge($traditional,$enterprise)];
            return ['UNKNOWN',[]];
        }
        if ($enterprise) return ['INTERNSHIP',$enterprise];
        if ($traditional) {
            $type=strtolower((string)($traditional['topic_type']??''));
            if ($type==='thesis') return ['THESIS',$traditional];
            if ($type==='internship') return ['INTERNSHIP',$traditional];
        }
        return ['UNKNOWN',[]];
    }
    private function project(string $projection,array $student,array $e,string $path,array $record,array $ai,array $integrity): array {
        $academic=['availability'=>'AVAILABLE','credits_accumulated'=>isset($student['credits_accumulated'])?(int)$student['credits_accumulated']:null,
            'total_credits_required'=>isset($student['total_credits_required'])?(int)$student['total_credits_required']:null,
            'gpa'=>isset($student['gpa'])?(float)$student['gpa']:null,'thesis_eligible'=>(bool)($student['thesis_eligible']??false)];
        if ($projection===ProfileProjectionPolicy::SUPERVISOR) unset($academic['gpa'],$academic['credits_accumulated'],$academic['total_credits_required']);
        $courseProjects = is_array($e['course_projects'] ?? null) ? $e['course_projects'] : [];
        $hasCourseProjects = $courseProjects !== [];
        $integrityProjected = $integrity;
        if ($hasCourseProjects && ($integrityProjected['availability'] ?? '') === 'AVAILABLE') {
            $cpTsaCount = 0;
            foreach ($courseProjects as $cpRow) {
                $cpTsaCount += (int)($cpRow['tsa_record_count'] ?? 0);
            }
            if ($cpTsaCount > 0) {
                $existingTsa = (int)($integrityProjected['tsa']['record_count'] ?? 0);
                $totalTsa = $existingTsa + $cpTsaCount;
                $integrityProjected['tsa'] = [
                    'record_count' => $totalTsa,
                    'integrity_evidence_available' => $totalTsa > 0,
                ];
            }
        }
        $sections=[
            'identity'=>['student_code'=>(string)$student['username'],'full_name'=>(string)$student['full_name'],
                'class_name'=>$student['class_name']??null,'department'=>$student['department']??null],
            'academic_summary'=>$academic,
            'graduation_path'=>['value'=>$path,'authority'=>'REGISTRATION_EVIDENCE'],
            'learning_journey'=>$this->journey($e,$path,$record),
            'academic_projects'=>$hasCourseProjects
                ?['availability'=>'AVAILABLE','authority'=>'SCHOOL_AUTHORITATIVE','items'=>$this->projectCourseProjects($courseProjects,$projection)]
                :['availability'=>'NOT_IMPLEMENTED_BY_DESIGN','items'=>[]],
            'skills_evidence'=>['availability'=>'NOT_AUTHORITATIVE','items'=>[],
                'reason'=>'Self-declared and vector-derived skills are not official evidence.'],
            'ai_evidence'=>$ai,'integrity_evidence'=>$integrityProjected];
        $sections['thesis']=$path==='THESIS'?[
            'availability'=>'AVAILABLE','topic_title'=>$record['topic_title']??null,'supervisor_name'=>$record['supervisor_name']??null,
            'registration_status'=>$record['registration_status']??null,'outline_status'=>$record['outline_status']??null,
            'eligible_for_defense'=>(bool)($record['eligible_for_defense']??false),
            'final_submission_status'=>$record['final_submission_status']??null,'grading_status'=>$record['grading_status']??null,
            'milestones'=>$e['milestones']??[],'weekly_reports'=>$e['weekly_reports']??[],
            'submissions'=>$this->submissions($e['submissions']??[]),'defense'=>$e['defense']??null,
            'final_result'=>($record['grading_status']??'')==='finalized'?($e['grade']??null):null
        ]:['availability'=>'NOT_APPLICABLE'];
        if ($path==='INTERNSHIP') {
            $enterprise=isset($record['internship_id']);
            $isLockedOrCompleted = $enterprise && (!empty($record['is_locked']) || strtolower((string)($record['internship_status'] ?? '')) === 'completed');
            $isGradeFinalized = ($record['grading_status'] ?? '') === 'finalized';
            $normalizedEnterpriseReports = array_map(static function (array $wr) use ($isLockedOrCompleted): array {
                $comment = trim((string)($wr['company_comment'] ?? ''));
                $wr['enterprise_verified'] = strtolower((string)($wr['enterprise_verified_status'] ?? '')) === 'verified'
                    || ($isLockedOrCompleted && $comment !== '');
                return $wr;
            }, $e['enterprise_reports'] ?? []);
            $enterpriseEvaluation = null;
            if ($isGradeFinalized || $isLockedOrCompleted) {
                $enterpriseEvaluation = $e['enterprise_evaluation'] ?? null;
                if ($enterpriseEvaluation === null && $isLockedOrCompleted && isset($record['internship_score']) && is_numeric($record['internship_score'])) {
                    $enterpriseEvaluation = [
                        'total_score' => (float)$record['internship_score'],
                        'created_at' => $record['signed_at'] ?? ($record['created_at'] ?? null),
                    ];
                }
            }
            $sections['internship']=['availability'=>$enterprise?'AVAILABLE':'PARTIAL_DATA',
                'source'=>$enterprise?'ENTERPRISE_INTERNSHIP':'TRADITIONAL_REGISTRATION',
                'topic_title'=>$record['topic_title']??null,'enterprise_name'=>$record['enterprise_name']??null,
                'supervisor_name'=>$record['supervisor_name']??null,
                'status'=>$record['internship_status']??($record['registration_status']??null),
                'grading_status'=>$record['grading_status']??null,
                'is_locked'=>$isLockedOrCompleted,
                'weekly_reports'=>$enterprise?$normalizedEnterpriseReports:($e['weekly_reports']??[]),
                'submissions'=>$this->submissions($e['submissions']??[]),
                'final_result'=>$isGradeFinalized?($e['grade']??null):null,
                'enterprise_evaluation'=>$enterpriseEvaluation];
        } else $sections['internship']=['availability'=>$path==='UNKNOWN'?'UNKNOWN':'NOT_APPLICABLE'];
        return $sections;
    }
    private function projectCourseProjects(array $rows, string $projection): array {
        return array_values(array_map(static function (array $row) use ($projection): array {
            $tsaCount = (int)($row['tsa_record_count'] ?? 0);
            $teamRole = $row['team_role'] ?? (!empty($row['group_id']) ? 'member' : 'individual');
            return [
                'registration_id' => isset($row['registration_id']) ? (int)$row['registration_id'] : null,
                'course_code' => $row['course_code'] ?? null,
                'course_name' => $row['course_name'] ?? null,
                'credits' => isset($row['credits']) ? (int)$row['credits'] : null,
                'semester' => $row['semester'] ?? null,
                'academic_year' => $row['academic_year'] ?? null,
                'section_code' => $row['section_code'] ?? null,
                'topic_title' => $row['topic_title'] ?? null,
                'supervisor_name' => $row['supervisor_name'] ?? null,
                'examiner_name' => $row['examiner_name'] ?? null,
                'team_role' => $teamRole,
                'team_member_count' => isset($row['team_member_count']) ? (int)$row['team_member_count'] : 0,
                'group_code' => $row['group_code'] ?? null,
                'group_name' => $row['group_name'] ?? null,
                'grading_mode' => $row['grading_mode'] ?? null,
                'group_base_score' => isset($row['group_base_score']) && is_numeric($row['group_base_score']) ? (float)$row['group_base_score'] : null,
                'individual_adjustment' => isset($row['individual_adjustment']) && is_numeric($row['individual_adjustment']) ? (float)$row['individual_adjustment'] : null,
                'final_score' => isset($row['final_score']) && is_numeric($row['final_score']) ? (float)$row['final_score'] : null,
                'lineage_parent_title' => $row['lineage_parent_title'] ?? null,
                'lineage_parent_course_code' => $row['lineage_parent_course_code'] ?? null,
                'tsa_verified' => $tsaCount > 0,
                'tsa_record_count' => $tsaCount,
                'tsa_latest_at' => $row['tsa_latest_at'] ?? null,
                'submission_count' => (int)($row['submission_count'] ?? 0),
                'approved_at' => $row['approved_at'] ?? null,
                'registration_date' => $row['registration_date'] ?? null,
                'projection' => $projection,
            ];
        }, $rows));
    }
    private function submissions(array $rows): array {
        return array_map(static fn(array $x):array=>['id'=>isset($x['id'])?(int)$x['id']:null,
            'status'=>$x['status']??null,'plagiarism_status'=>$x['plagiarism_status']??null,
            'submitted_at'=>$x['submitted_at']??null],$rows);
    }
    private function journey(array $e,string $path,array $record): array {
        $events=[];
        $add=static function(array &$items,string $type,mixed $at,array $data=[]):void {
            if ($at!==null&&$at!=='') $items[]=['type'=>$type,'occurred_at'=>$at,'data'=>$data];
        };
        $add($events,'REGISTRATION_CREATED',$record['registration_date']??($record['created_at']??null));
        $add($events,'TOPIC_APPROVED',$record['approved_at']??null);
        $add($events,'PROJECT_STARTED',$record['start_date']??null);
        if ($path !== 'UNKNOWN') {
            foreach($e['milestones']??[] as $x) {
                $add($events,'MILESTONE_SUBMITTED',$x['submitted_at']??null,['phase_name'=>$x['phase_name']??null]);
                $add($events,'MILESTONE_REVIEWED',$x['reviewed_at']??null,['phase_name'=>$x['phase_name']??null]);
            }
            foreach(($path==='INTERNSHIP'?($e['enterprise_reports']??[]):($e['weekly_reports']??[])) as $x)
                $add($events,'WEEKLY_REPORT_RECORDED',$x['created_at']??null,['week_number'=>$x['week_number']??null]);
            foreach($e['submissions']??[] as $x) $add($events,'FINAL_SUBMISSION_RECORDED',$x['submitted_at']??null);
            if (!empty($e['defense'])) $add($events,'DEFENSE_SCHEDULED',$e['defense']['defense_date']??null);
        }
        foreach ($e['course_projects'] ?? [] as $cp) {
            $cpAt = !empty($cp['completed_at'])
                ? $cp['completed_at']
                : (!empty($cp['approved_at']) ? $cp['approved_at'] : ($cp['registration_date'] ?? null));
            $add($events, 'COURSE_PROJECT_COMPLETED', $cpAt, [
                'course_code' => $cp['course_code'] ?? null,
                'semester' => $cp['semester'] ?? null,
                'academic_year' => $cp['academic_year'] ?? null,
                'topic_title' => $cp['topic_title'] ?? null,
            ]);
        }
        $normSortTs = static function (string $ts): string {
            $trimmed = trim($ts);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1 ? ($trimmed . ' 00:00:00') : $trimmed;
        };
        usort($events, static fn(array $a, array $b): int => strcmp($normSortTs((string)$a['occurred_at']), $normSortTs((string)$b['occurred_at'])));
        return ['availability'=>$events===[]?'PARTIAL_DATA':'AVAILABLE','ordering'=>'OBSERVED_TIMESTAMPS_ONLY','events'=>$events];
    }
}
