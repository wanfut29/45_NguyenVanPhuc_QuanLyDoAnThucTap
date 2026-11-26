<?php

declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\AcademicAssessmentRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy as Policy;
use SmartThesis\Shared\Domain\Result;

/** Own-assessor records, academic approvals and prospective Article 9 publication. */
final class AcademicAssessmentWorkflow
{
    public function __construct(private readonly AcademicAssessmentRepositoryInterface $repo, private readonly ?\SmartThesis\Modules\Evaluation\Domain\AssessmentDocumentMetadataRepositoryInterface $documents = null) {}

    private function require(bool $condition, string $message): void
    {
        if (!$condition) throw new \DomainException($message);
    }
    private function text(mixed $value): string
    {
        $this->require(is_string($value) && trim($value)!=='' && strlen($value)<=20000,'Cần nhận xét/căn cứ không rỗng, tối đa 20.000 byte.');
        return trim($value);
    }
    private function latest(array $records, string $kind, ?int $author = null): ?array
    {
        $found=null;
        foreach ($records as $r) if ($r['kind']===$kind && ($author===null || (int)$r['actor_id']===$author)) $found=$r;
        return $found;
    }
    private function context(int $id, int $actor, array $claimedRoles, bool $lock = false): array
    {
        $role=$this->repo->activeRole($actor);
        $this->require($actor>0 && $role!==null && in_array($role,$claimedRoles,true),'Không có quyền truy cập hồ sơ chấm.');
        $reg=$this->repo->registration($id,$lock);
        $this->require($reg!==null,'Không tìm thấy đăng ký.');
        $records=$this->repo->records($id);
        $intern=$reg['topic_type']==='internship';
        $assigned=['supervisor'=>(int)$reg['lecturer_id']];
        $evaluationAt=null; $councilValid=false;
        if ($intern) {
            $setup=$this->latest($records,'INTERNSHIP_SETUP');
            if ($setup && $setup['state']==='APPROVED') {
                $assigned['examiner']=(int)$setup['content']['examiner_id'];
                $evaluationAt=(int)$setup['content']['evaluation_at'];
            }
        } else {
            $members=$this->repo->council($id);
            $map=['Chủ tịch'=>'chair','Thư ký'=>'secretary','Phản biện'=>'examiner'];
            $defenses=[];
            foreach ($members as $m) {
                $defenses[(int)$m['defense_id']]=true;
                if (isset($map[$m['council_role'] ?? ''])) $assigned[$map[$m['council_role']]]=(int)$m['lecturer_id'];
            }
            $councilValid=count($members)===3 && count($defenses)===1 && count($assigned)===4 && count(array_unique($assigned))===4;
            foreach ($members as $m) $councilValid=$councilValid && $m['dean_approval_status']==='approved';
            if ($councilValid) $evaluationAt=(int)$members[0]['evaluation_at'];
        }
        $ownRole=null;
        if ($role==='lecturer') foreach ($assigned as $r=>$uid) if ($uid===$actor) $ownRole=$r;
        $this->require(in_array($role,['dean','secretary','admin'],true) || $ownRole!==null,'Không có quyền với đăng ký này.');
        return compact('reg','role','records','intern','assigned','evaluationAt','councilValid','ownRole');
    }
    private function evidence(array $ctx, array $ids): array
    {
        $this->require(count($ids)<=100,'Quá nhiều minh chứng.');
        $available=[];
        foreach ($this->repo->achievements((int)$ctx['reg']['id'],(int)$ctx['reg']['student_id']) as $r) $available[(int)$r['id']]=$r;
        $selected=[]; $points=0.0;
        foreach (array_unique(array_map('intval',$ids)) as $id) {
            $r=$available[$id] ?? null;
            $this->require($r!==null && in_array($r['status'],['pending','approved'],true) && trim($r['evidence_url'])!=='','Minh chứng TP2 phải chưa bị từ chối và gắn đúng sinh viên/đăng ký; chỉ có hiệu lực khi Trưởng khoa duyệt TP2.');
            $tier=[1=>10.0,2=>7.5,3=>5.0,4=>2.5][(int)$r['type_id']] ?? null;
            $this->require($tier!==null,'Loại minh chứng chưa được quy định.');
            $selected[]=$r; $points=max($points,$tier);
        }
        return ['score'=>$points,'evidence'=>$selected,'evidence_ids'=>array_column($selected,'id')];
    }
    private function summary(array $ctx): array
    {
        $this->require($ctx['evaluationAt']!==null,'Chưa có lịch đánh giá được phê duyệt.');
        $this->require($ctx['intern'] || $ctx['councilValid'],'Cần đúng ba thành viên hội đồng, không có GVHD, và lịch được Trưởng khoa duyệt.');
        $this->require($ctx['reg']['final_submission_status']==='approved','Báo cáo cuối kỳ chưa được duyệt.');
        $penalty=(int)($ctx['reg']['penalty_level'] ?? 0);
        $this->require(in_array($penalty,[0,1,2,3],true),'Mức kỷ luật chưa được hỗ trợ.');
        $discipline=$this->latest($ctx['records'],'DISCIPLINE');
        if ($penalty>=2) $this->require($discipline!==null && $discipline['state']==='APPROVED' && (int)$discipline['content']['penalty_level']===$penalty,'Chế tài cần có quyết định học vụ theo phiên bản mới trước khi chốt.');
        $inputs=[]; $components=[]; $supervisor=$ctx['assigned']['supervisor'];
        foreach (['TP1','TP2'] as $kind) {
            $proposer=$kind==='TP1'?$supervisor:($ctx['intern']?($ctx['assigned']['examiner'] ?? -1):($ctx['assigned']['chair'] ?? -1));
            $r=$this->latest($ctx['records'],$kind,$proposer);
            $this->require($r!==null && $r['state']==='APPROVED','Chưa duyệt '.$kind.'.');
            $this->require((int)$r['approved_ts'] <= $ctx['evaluationAt']-3*86400,'TP1/TP2 phải được duyệt ít nhất 3 ngày trước đánh giá.');
            $components[$kind]=Policy::score($r['content']['score']); $inputs[$kind]=(int)$r['id'];
            if ($kind==='TP2') {
                if (!$ctx['intern']) $this->require(($r['content']['panel_review'] ?? [])==array_intersect_key($ctx['assigned'],array_flip(['chair','secretary','examiner'])),'Ban chấm thay đổi; cần xét duyệt TP2 lại.');
                $current=$this->evidence($ctx,$r['content']['evidence_ids']);
                $this->require($current==$r['content']['review'],'Minh chứng TP2 thay đổi; cần xét duyệt lại.');
            }
        }
        $scores=[];
        foreach ($ctx['assigned'] as $role=>$actor) {
            $this->require($this->repo->activeRole($actor)==='lecturer','Người chấm không còn là giảng viên đang hoạt động.');
            $r=$this->latest($ctx['records'],'ASSESSOR',$actor);
            $this->require($r!==null && $r['assessor_role']===$role,'Thiếu phiếu riêng của '.$role.'.');
            $scores[$role]=Policy::score($r['content']['score']); $inputs[$role]=(int)$r['id'];
        }
        $score=Policy::calculate($ctx['intern'],$components['TP1'],$components['TP2'],$scores);
        if ($discipline!==null) {
            $this->require($discipline['state']==='APPROVED' && (int)$discipline['content']['penalty_level']===$penalty,'Chế tài thay đổi; cần xác nhận quyết định lại.');
            $score['before_penalty']=$score['final'];
            $score['penalty_level']=$penalty;
            $score['final']=Policy::finalScore($components['TP1'],$components['TP2'],$ctx['intern']?$score['tp4']:$score['tp3'],$penalty,$discipline['content']['outcome']==='failure');
            $inputs['discipline']=(int)$discipline['id'];
        }
        $panelHash=hash('sha256',json_encode(['assigned'=>$ctx['assigned'],'scores'=>$scores],JSON_THROW_ON_ERROR));
        if ($score['discrepancy']) {
            $r=$this->latest($ctx['records'],'DISCREPANCY');
            $this->require($r!==null && $r['state']==='APPROVED' && ($r['content']['panel_hash'] ?? '')===$panelHash,'Chênh lệch điểm hội đồng quá 2: cần Chủ tịch giải trình và Trưởng khoa phê duyệt.');
            $inputs['discrepancy']=(int)$r['id'];
        }
        return ['policy_version'=>Policy::VERSION,'evaluation_at'=>$ctx['evaluationAt'],'assigned'=>$ctx['assigned'],'inputs'=>$inputs,'score'=>$score,'panel_hash'=>$panelHash];
    }
    private function digest(array $summary): string { return hash('sha256',json_encode($summary,JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR)); }
    public function assignedInternships(int $actor, array $roles): array
    {
        $this->require($this->repo->activeRole($actor)==='lecturer' && in_array('lecturer',$roles,true),'Không có quyền xem phân công phản biện.');
        return $this->repo->assignedInternships($actor);
    }
    public function view(int $id, int $actor, array $roles): array
    {
        $ctx=$this->context($id,$actor,$roles);
        try { $summary=$this->summary($ctx); $pending=null; } catch (\DomainException $e) { $summary=null; $pending=$e->getMessage(); }
        $ctx['summary']=$summary; $ctx['pending']=$pending;
        $ctx['achievements']=$this->repo->achievements($id,(int)$ctx['reg']['student_id']);
        return $ctx;
    }
    /** Student projection: published own components only, never private individual narratives. */
    public function publishedForStudent(int $id, int $student): ?array
    {
        $reg=$this->repo->registration($id);
        $this->require($this->repo->activeRole($student)==='student' && $reg!==null && (int)$reg['student_id']===$student,'Không có quyền xem kết quả này.');
        if ($reg['grading_status']!=='finalized') return null;
        $records=$this->repo->records($id);
        $result=$this->latest($records,'FINAL_RESULT');
        if (!$result) return null;
        $minutes=null;
        foreach ($records as $row) if ((int)$row['id']===(int)$result['content']['minutes_id']) $minutes=$row;
        $this->require($minutes!==null && $minutes['state']==='APPROVED','Không có biên bản được duyệt gắn với kết quả.');
        $score=$result['content']['summary']['score'];
        return ['score'=>$score,'published_at'=>(new \DateTimeImmutable('@'.(int)$result['approved_ts']))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i'),
            'publisher_id'=>(int)$result['actor_id'],'minutes_id'=>(int)$minutes['id'],
            'approver_id'=>(int)$minutes['approved_by'],'version'=>(int)$result['version'],
            'policy_version'=>(string)($result['policy_version'] ?? ($score['policy_version'] ?? Policy::VERSION)),
            'source'=>(string)($result['content']['source'] ?? ($result['content']['summary']['source'] ?? 'REGULATION_ARTICLE9')),
            'formula_code'=>$score['formula_code'] ?? null];
    }

    private function snapshot(int $id,array $assigned,int $actor,?int $evaluationAt=null): ?array
    {
        if (!$this->documents) return null; // historical/in-memory compatibility, explicit no-snapshot
        return ['assigned'=>$assigned,'evaluation_at'=>$evaluationAt,'metadata'=>$this->documents->metadata($id),'people'=>$this->documents->people(array_merge(array_values($assigned),[$actor])), 'template'=>$this->documents->template()];
    }
    public function execute(int $id, int $actor, array $roles, string $action, array $data): Result
    {
        try {
            return $this->repo->transaction(function () use ($id,$actor,$roles,$action,$data) {
                $ctx=$this->context($id,$actor,$roles,true);
                if (in_array($action,['request_unlock','approve_unlock','reject_unlock'],true)) {
                    $this->require($this->repo instanceof \SmartThesis\Modules\Evaluation\Domain\AssessmentAuditRepositoryInterface,'Luồng mở khóa cần audit repository.');
                    if (method_exists($this->repo, 'hasActiveCredential') && $this->repo->hasActiveCredential($id)) {
                        $this->require(false, 'Hồ sơ đã có chứng chỉ số (ISSUED/ACTIVE); cần thu hồi chứng chỉ trước khi mở khóa.');
                    }
                    $isCourseProject = ($ctx['reg']['topic_type'] ?? '') === 'course_project';
                    $this->require(
                        $ctx['reg']['grading_status']==='finalized',
                        'Chỉ mở lại bảng điểm đã khóa.'
                    );
                    $grade=$this->repo->grade($id);$final=$this->latest($ctx['records'],'FINAL_RESULT');
                    $this->require($grade!==null && ($final!==null || $isCourseProject),'Thiếu kết quả và biên bản có phiên bản; không mở khóa lịch sử không có hồ sơ.');
                    $finalResultId = $final ? (int)$final['id'] : 0;
                    $minutesId = $final ? (int)($final['content']['minutes_id'] ?? 0) : 0;
                    $reason=$this->text($data['remark'] ?? null);$before=$grade->toArray();
                    if ($action==='request_unlock') {
                        $this->require($ctx['role']==='lecturer' && $ctx['ownRole']!==null,'Chỉ giảng viên được phân công gửi yêu cầu mở khóa.');
                        $body=['final_result_id'=>$finalResultId,'minutes_id'=>$minutesId,'previous_state'=>$before,'reason'=>$reason];
                        $record=$this->repo->append($id,$actor,'UNLOCK_REQUEST',$ctx['ownRole'],$body);
                    } else {
                        $reject = $action === 'reject_unlock';
                        $allowedRoles = $reject ? ['dean'] : ['dean', 'admin'];
                        $this->require(in_array($ctx['role'], $allowedRoles, true), 'Không có quyền xử lý yêu cầu mở khóa.');
                        $request=$this->latest($ctx['records'],'UNLOCK_REQUEST');
                        $this->require($request!==null && (int)$request['id']===(int)($data['record_id'] ?? 0) && (int)$request['content']['final_result_id']===$finalResultId,'Yêu cầu đã đổi hoặc không gắn kết quả hiện hành.');
                        foreach ($ctx['records'] as $decision) {
                            if (in_array($decision['kind'], ['UNLOCK_APPROVAL', 'UNLOCK_REJECTION'], true)
                                && (int) ($decision['content']['request_id'] ?? 0) === (int) $request['id']) {
                                $this->require(false, 'Yêu cầu mở khóa đã được xử lý.');
                            }
                        }
                        $body = [
                            'request_id' => (int) $request['id'],
                            'request_actor_id' => (int) $request['actor_id'],
                            'request_reason' => $request['content']['reason'],
                            'final_result_id' => $finalResultId,
                            'minutes_id' => $minutesId,
                            'previous_state' => $before,
                        ];
                        $body[$reject ? 'rejection_reason' : 'approval_reason'] = $reason;
                        $record = $this->repo->append($id, $actor, $reject ? 'UNLOCK_REJECTION' : 'UNLOCK_APPROVAL', null, $body, $actor);
                        if (!$reject) {
                            $grade->unlock();
                            $this->repo->saveGrade($grade);
                            if (method_exists($this->repo, 'reopenRegistration')) {
                                $this->repo->reopenRegistration($id);
                            } elseif ($isCourseProject && method_exists($this->repo, 'reopenCourseProjectRegistration')) {
                                $this->repo->reopenCourseProjectRegistration($id);
                            }
                        }
                    }
                    $this->repo->audit($id,$actor,$action,$before,['record_id'=>$record['id'],'content'=>$body]);
                    return Result::success([
                        'registration_id' => $id,
                        'id' => $record['id'],
                        'request_id' => $record['id'],
                        'record' => $record,
                        'policy_version' => Policy::VERSION,
                    ]);
                }
                $this->require($ctx['reg']['grading_status']!=='finalized' && $ctx['reg']['status']!=='completed','Hồ sơ đã chốt/hoàn thành; không được ghi đè.');
                $now=$this->repo->now(); $own=$ctx['ownRole'];
                if ($action==='discipline') {
                    $this->require($ctx['role']==='dean','Chỉ Trưởng khoa ghi quyết định học vụ/kỷ luật.');
                    $outcome=$data['outcome'] ?? '';
                    $this->require(in_array($outcome,['confirm_penalty','failure'],true),'Kết luận quyết định không hợp lệ.');
                    $level=(int)($ctx['reg']['penalty_level'] ?? 0);
                    $this->require(in_array($level,[0,1,2,3],true),'Mức chế tài không được hỗ trợ.');
                    $record=$this->repo->append($id,$actor,'DISCIPLINE',null,['outcome'=>$outcome,'penalty_level'=>$level,'decision_reference'=>$this->text($data['decision_reference'] ?? null),'remark'=>$this->text($data['remark'] ?? null)],$actor);
                } elseif ($action==='internship_setup') {
                    $this->require($ctx['intern'] && $ctx['role']==='dean','Chỉ Trưởng khoa phân công phản biện/lịch thực tập.');
                    $examiner=(int)($data['examiner_id'] ?? 0); $at=(int)($data['evaluation_at'] ?? 0);
                    $this->require($this->repo->activeRole($examiner)==='lecturer' && $examiner!==$ctx['assigned']['supervisor'],'Phản biện phải là giảng viên độc lập đang hoạt động.');
                    $this->require($at>$now && $at<=$now+366*86400,'Lịch thực tập phải trong tương lai, tối đa một năm.');
                    $record=$this->repo->append($id,$actor,'INTERNSHIP_SETUP',null,['examiner_id'=>$examiner,'evaluation_at'=>$at,'reason'=>$this->text($data['remark'] ?? null)],$actor);
                } elseif ($action==='assessor') {
                    $this->require($own!==null && $ctx['role']==='lecturer','Chỉ người được phân công được nộp phiếu của chính mình.');
                    $this->require($ctx['evaluationAt']!==null && ($ctx['intern'] || $ctx['councilValid']),'Chưa có lịch/hội đồng hợp lệ.');
                    $this->require($ctx['reg']['final_submission_status']==='approved','Báo cáo cuối chưa được duyệt.');
                    $this->require(($data['declaration'] ?? false)===true,'Cần xác nhận đây là phiếu chấm của chính mình.');
                    $fields=[];$input=$data['form_fields'] ?? [];
                    $this->require(is_array($input),'Các mục nhận xét phải là dữ liệu hợp lệ.');
                    foreach(['appearance','drawings','achieved','limitations','conclusion','question1','question2','question3'] as$key)if(isset($input[$key])){
                        $this->require(is_string($input[$key])&&strlen($input[$key])<=20000,'Mục nhận xét tối đa20.000byte.');$fields[$key]=trim($input[$key]);
                    }
                    $record=$this->repo->append($id,$actor,'ASSESSOR',$own,['score'=>Policy::score($data['score'] ?? null),'remark'=>$this->text($data['remark'] ?? null),'declaration'=>true,'form_fields'=>$fields,'document_snapshot'=>$this->snapshot($id,$ctx['assigned'],$actor,$ctx['evaluationAt'])]);
                } elseif (in_array($action,['propose_tp1','propose_tp2'],true)) {
                    $kind=$action==='propose_tp1'?'TP1':'TP2';
                    $this->require($kind==='TP1'?$own==='supervisor':($ctx['intern']?$own==='examiner':$own==='chair'),'TP1 do GVHD đề xuất; TP2 do Ban chấm đồ án hoặc phản biện thực tập đề xuất.');
                    $body=['remark'=>$this->text($data['remark'] ?? null)];
                    if ($kind==='TP1') $body['score']=Policy::score($data['score'] ?? null);
                    else { $this->require($ctx['evaluationAt']!==null && ($ctx['intern'] || $ctx['councilValid']),'Chưa có phân công chấm hợp lệ để đề xuất TP2.');
                        $this->require($ctx['intern'] || ($data['tp2_review_confirmed'] ?? false)===true,'Trưởng ban cần xác nhận Ban chấm đã rà soát sự phù hợp của minh chứng.');
                        $review=$this->evidence($ctx,$data['evidence_ids'] ?? []); $body+=['score'=>$review['score'],'review'=>$review,'evidence_ids'=>$review['evidence_ids']];
                        if (!$ctx['intern']) $body['panel_review']=array_intersect_key($ctx['assigned'],array_flip(['chair','secretary','examiner']));
                    }
                    $record=$this->repo->append($id,$actor,$kind,$own,$body);
                } elseif (in_array($action,['approve_tp1','approve_tp2'],true)) {
                    $this->require($ctx['role']==='dean','Chỉ Trưởng khoa duyệt điểm thành phần.');
                    $kind=$action==='approve_tp1'?'TP1':'TP2';
                    $proposer=$kind==='TP1'?$ctx['assigned']['supervisor']:($ctx['intern']?($ctx['assigned']['examiner'] ?? -1):($ctx['assigned']['chair'] ?? -1));
                    $r=$this->latest($ctx['records'],$kind,$proposer);
                    $this->require($r!==null && $r['state']==='SUBMITTED','Chưa có đề xuất mới để duyệt.');
                    $this->require($ctx['evaluationAt']!==null && $now <= $ctx['evaluationAt']-3*86400,'Không đủ thời hạn duyệt trước ít nhất 3 ngày.');
                    $this->require((int)($data['record_id'] ?? 0)===(int)$r['id'],'Đề xuất đã đổi; tải lại trước khi duyệt.');
                    $body=$r['content']; if ($this->documents && isset($body['document_snapshot'])) $body['document_snapshot']['people']+=$this->documents->people([$actor]); $body['proposal_id']=(int)$r['id']; $body['approval_remark']=$this->text($data['remark'] ?? null);
                    if ($kind==='TP2') $this->require($this->evidence($ctx,$body['evidence_ids'])==$body['review'],'Minh chứng thay đổi; đề xuất lại TP2.');
                    $record=$this->repo->append($id,(int)$r['actor_id'],$kind,$r['assessor_role'],$body,$actor);
                } elseif ($action==='discrepancy') {
                    $this->require(!$ctx['intern'] && $own==='chair','Chỉ Chủ tịch hội đồng giải trình chênh lệch.');
                    $scores=[];
                    foreach ($ctx['assigned'] as $role=>$uid) { $r=$this->latest($ctx['records'],'ASSESSOR',$uid); $this->require($r!==null,'Thiếu phiếu chấm.'); $scores[$role]=Policy::score($r['content']['score']); }
                    $panelHash=hash('sha256',json_encode(['assigned'=>$ctx['assigned'],'scores'=>$scores],JSON_THROW_ON_ERROR));
                    $record=$this->repo->append($id,$actor,'DISCREPANCY','chair',['panel_hash'=>$panelHash,'remark'=>$this->text($data['remark'] ?? null)]);
                } elseif ($action==='approve_discrepancy') {
                    $this->require($ctx['role']==='dean','Chỉ Trưởng khoa phê duyệt giải trình.');
                    $r=$this->latest($ctx['records'],'DISCREPANCY',$ctx['assigned']['chair'] ?? -1);
                    $this->require($r!==null && $r['state']==='SUBMITTED' && (int)($data['record_id'] ?? 0)===(int)$r['id'],'Giải trình không còn hiện hành.');
                    $body=$r['content']; if ($this->documents && isset($body['document_snapshot'])) $body['document_snapshot']['people']+=$this->documents->people([$actor]); $body['proposal_id']=(int)$r['id']; $body['approval_remark']=$this->text($data['remark'] ?? null);
                    $record=$this->repo->append($id,(int)$r['actor_id'],'DISCREPANCY','chair',$body,$actor);
                } elseif ($action==='save_minutes_draft') {
                    $this->require(($ctx['intern'] && $ctx['role']==='secretary') || (!$ctx['intern'] && $own==='secretary'),'Chỉ thư ký được phân công lưu bản nháp.');
                    $previous=$this->latest($ctx['records'],'MINUTES_DRAFT');
                    $this->require((int)($data['expected_draft_id'] ?? -1)===(int)($previous['id'] ?? 0),'Bản nháp đã được cập nhật ở phiên khác; tải lại trước khi sửa.');
                    $text=$data['remark'] ?? ''; $this->require(is_string($text)&&strlen($text)<=20000,'Bản nháp tối đa20.000byte.');
                    $bm25=\SmartThesis\Modules\Evaluation\Domain\Bm25SourceContract::narrative($data['bm25_fields'] ?? $previous['content']['bm25_fields'] ?? []);
                    $this->require(!$ctx['intern'] || $bm25===[],'BM2.5 dành cho Đồ án/Khóa luận, không phải biên bản thực tập.');
                    $record=$this->repo->append($id,$actor,'MINUTES_DRAFT','secretary',['bm25_fields'=>$bm25,'document_snapshot'=>$this->snapshot($id,$ctx['assigned'],$actor,$ctx['evaluationAt']),'lifecycle'=>'DRAFT','remark'=>$text,'previous_draft_id'=>(int)($previous['id'] ?? 0),'change_reason'=>'AUTHORIZED_DRAFT_SAVE','template'=>$this->documents?->template()]);
                } elseif ($action==='minutes') {
                    $draft=$this->latest($ctx['records'],'MINUTES_DRAFT');
                    if ($draft) $this->require((int)($data['expected_draft_id'] ?? -1)===(int)$draft['id'],'Bản nháp đã đổi; không nộp nội dung cũ.');
                    $this->require(($ctx['intern'] && $ctx['role']==='secretary') || (!$ctx['intern'] && $own==='secretary'),'Chỉ thư ký có thẩm quyền lập biên bản.');
                    $this->require($now >= (int)$ctx['evaluationAt'],'Chưa đến thời điểm đánh giá.');
                    $summary=$this->summary($ctx);
                    $this->require($ctx['intern'] || ($data['quorum_confirmed'] ?? false)===true,'Thư ký phải xác nhận đủ ba thành viên hội đồng tham dự.');
                    $bm25=\SmartThesis\Modules\Evaluation\Domain\Bm25SourceContract::narrative($data['bm25_fields'] ?? $draft['content']['bm25_fields'] ?? []);
                    $this->require(!$ctx['intern'] || $bm25===[],'BM2.5 dành cho Đồ án/Khóa luận, không phải biên bản thực tập.');
                    $record=$this->repo->append($id,$actor,'MINUTES','secretary',['bm25_fields'=>$bm25,'summary'=>$summary,'summary_hash'=>$this->digest($summary),'quorum_confirmed'=>$ctx['intern']?null:true,'remark'=>$this->text($data['remark'] ?? null),'document_snapshot'=>$this->snapshot($id,$ctx['assigned'],$actor,$ctx['evaluationAt']),'draft_id'=>(int)($this->latest($ctx['records'],'MINUTES_DRAFT')['id'] ?? 0)]);
                } elseif ($action==='faculty_approval') {
                    $this->require($ctx['role']==='dean','Chỉ Trưởng khoa ghi nhận căn cứ phê duyệt học vụ cấp khoa.');
                    $summary=$this->summary($ctx);
                    $this->require($now>=$summary['evaluation_at'],'Chưa đến thời điểm đánh giá.');
                    $minutes=$this->latest($ctx['records'],'MINUTES');
                    $this->require($minutes!==null && $minutes['state']==='APPROVED' && hash_equals($minutes['content']['summary_hash'],$this->digest($summary)),'Cần biên bản Ban chấm/đánh giá đã duyệt và còn hiện hành.');
                    $this->require(($data['faculty_approval_confirmed'] ?? false)===true,'Cần xác nhận đã đối chiếu căn cứ phê duyệt của Hội đồng cấp khoa.');
                    $record=$this->repo->append($id,$actor,'FACULTY_APPROVAL',null,['summary_hash'=>$this->digest($summary),'minutes_id'=>(int)$minutes['id'],'decision_reference'=>$this->text($data['decision_reference'] ?? null),'remark'=>$this->text($data['remark'] ?? null),'confirmation'=>true],$actor);
                } elseif ($action==='approve_minutes' || $action==='finalize') {
                    $summary=$this->summary($ctx);
                    $this->require($now >= $summary['evaluation_at'],'Chưa đến thời điểm đánh giá.');
                    $r=$this->latest($ctx['records'],'MINUTES');
                    $this->require($r!==null && hash_equals($r['content']['summary_hash'],$this->digest($summary)),'Chưa có biên bản hiện hành; phiếu/lịch/phân công đã đổi cần lập lại.');
                    if ($action==='approve_minutes') {
                        $this->require(($ctx['intern'] && $ctx['role']==='dean') || (!$ctx['intern'] && $own==='chair'),'Chỉ Chủ tịch hội đồng (thực tập: Trưởng khoa) phê duyệt biên bản.');
                        $this->require($r['state']==='SUBMITTED' && (int)($data['record_id'] ?? 0)===(int)$r['id'],'Biên bản đã đổi hoặc đã duyệt.');
                        $this->require((int)$r['actor_id']!==$actor,'Người lập không tự duyệt biên bản.');
                        $body=$r['content']; if ($this->documents && isset($body['document_snapshot'])) $body['document_snapshot']['people']+=$this->documents->people([$actor]); $body['proposal_id']=(int)$r['id']; $body['approval_remark']=$this->text($data['remark'] ?? null);
                        $record=$this->repo->append($id,(int)$r['actor_id'],'MINUTES','secretary',$body,$actor);
                    } else {
                        $this->require(in_array($ctx['role'],['dean','secretary'],true),'Chỉ Trưởng khoa/Giáo vụ công bố điểm đã phê duyệt.');
                        $this->require($r['state']==='APPROVED','Biên bản chưa được duyệt.');
                        $this->require(!$this->documents || $this->documents->publicationReady($id,$now),'Đợt báo cáo chưa hoàn tất các biên bản được duyệt; chưa công bố kết quả trước buổi bảo vệ cuối cùng.');
                        $faculty=$this->latest($ctx['records'],'FACULTY_APPROVAL');
                        $this->require($faculty!==null && $faculty['state']==='APPROVED' && (int)$faculty['content']['minutes_id']===(int)$r['id'] && hash_equals($faculty['content']['summary_hash'],$this->digest($summary)),'Chưa có căn cứ phê duyệt cấp khoa hiện hành; không được dùng riêng phê duyệt Ban chấm để công bố.');
                        $unlock=$this->latest($ctx['records'],'UNLOCK_APPROVAL');
                        $this->require(!$unlock || ((int)$r['id']>(int)$unlock['id'] && (int)$faculty['id']>(int)$unlock['id']),'Sau mở khóa phải lập/duyệt biên bản và căn cứ cấp khoa mới.');
                        $snapshot=$r['content']['document_snapshot'] ?? null;
                        if ($snapshot && $this->documents) $snapshot['people']+=$this->documents->people([$actor,(int)$faculty['actor_id']]);
                        $record=$this->repo->append($id,$actor,'FINAL_RESULT',null,['summary'=>$summary,'minutes_id'=>(int)$r['id'],'faculty_approval_id'=>(int)$faculty['id'],'document_snapshot'=>$snapshot,'unlock_approval_id'=>$unlock['id'] ?? null],$actor);
                        if ($this->repo instanceof \SmartThesis\Modules\Evaluation\Domain\AssessmentAuditRepositoryInterface) $this->repo->audit($id,$actor,$unlock?'refinalize_assessment':'finalize_assessment',['grading_status'=>$ctx['reg']['grading_status']],['final_result_id'=>$record['id'],'minutes_id'=>$r['id'],'unlock_approval_id'=>$unlock['id'] ?? null]);
                    }
                    $grade=$this->repo->grade($id) ?? new GradeRecord(null,$id,$ctx['intern']?'internship':'thesis');
                    $grade->applyRegulationAssessment($summary['score'],$r['content']['remark']);
                    if ($action==='finalize') $grade->finalize();
                    $this->repo->saveGrade($grade);
                } else throw new \DomainException('Thao tác hồ sơ chấm không được hỗ trợ.');
                return Result::success(['registration_id'=>$id,'record'=>$record,'policy_version'=>Policy::VERSION]);
            });
        } catch (\DomainException $e) { return Result::failure($e->getMessage()); }
        catch (\Throwable $e) { error_log('Assessment workflow: '.$e->getMessage()); return Result::failure('Không thể lưu hồ sơ chấm; giao dịch đã được hoàn tác.'); }
    }
}
