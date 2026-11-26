<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Application;
use SmartThesis\Modules\Evaluation\Domain\AssessmentDocumentMetadataRepositoryInterface;
/** Read-only projection. Authorization precedes every identity/document lookup. */
final class AssessmentDocumentQuery
{
    public function __construct(private readonly AcademicAssessmentWorkflow $workflow, private readonly AssessmentDocumentMetadataRepositoryInterface $metadata) {}
    public function execute(int $registration, int $actor, array $roles, string $kind='MINUTES', int $recordId=0, string $form=''): array
    {
        if (!in_array($kind,['MINUTES','ASSESSOR','MINUTES_DRAFT'],true) || $recordId<0) throw new \InvalidArgumentException('Loại tài liệu không hợp lệ.');
        if ($kind==='MINUTES_DRAFT' && $form!=='BM25') throw new \InvalidArgumentException('Bản nháp nguồn chỉ xem qua BM2.5.');
        $view=$this->workflow->view($registration,$actor,$roles);
        $records=$view['records'];$selected=null;$final=null;
        foreach ($records as $row) {
            if ($row['kind']==='FINAL_RESULT') $final=$row;
            if ($row['kind']===$kind && ($recordId>0?(int)$row['id']===$recordId:(in_array($kind,['MINUTES','MINUTES_DRAFT'],true) || (int)$row['actor_id']===(int)$view['assigned']['supervisor']))) $selected=$row;
        }
        if ($recordId>0 && !$selected) throw new \DomainException('Tài liệu không thuộc hồ sơ được phép xem.');
        $locked=$view['reg']['grading_status']==='finalized' || $view['reg']['status']==='completed';
        $published=$view['reg']['grading_status']==='finalized' && $final!==null;
        $grade=$this->metadata->grade($registration);
        $score=null;$state='NOT_READY';$linked=[];
        if ($published) {
            $score=$final['content']['summary']['score'];
            if (!$grade || $grade['final_score']===null || abs((float)$grade['final_score']-(float)$score['final'])>0.00001) throw new \DomainException('Điểm công bố không khớp hồ sơ có thẩm quyền; tạm dừng xuất.');
            foreach (['tp1'=>'tp1_score','tp2'=>'tp2_score','tp3'=>'tp3_score','tp4'=>'tp4_score'] as $key=>$column) {
                $value=$score[$key];$saved=$grade[$column];
                if (($value===null)!==($saved===null) || ($value!==null && abs(round((float)$value,2)-(float)$saved)>0.00001)) throw new \DomainException('Điểm thành phần công bố không khớp hồ sơ.');
            }
            $minutesId=(int)$final['content']['minutes_id'];
            $minutes=null;foreach ($records as $row) if ((int)$row['id']===$minutesId && $row['kind']==='MINUTES' && $row['state']==='APPROVED') $minutes=$row;
            if (!$minutes) throw new \DomainException('Thiếu biên bản được duyệt gắn với điểm công bố.');
            if ($kind==='MINUTES' && $recordId===0) $selected=$minutes;
            $finalInputs = is_array($final['content']['summary']['inputs'] ?? null) ? $final['content']['summary']['inputs'] : [];
            if ($kind==='ASSESSOR' && $recordId===0 && isset($finalInputs['supervisor'])) foreach ($records as $row) if ($row['kind']==='ASSESSOR' && (int)$row['id']===(int)$finalInputs['supervisor']) $selected=$row;
            $current=$kind==='MINUTES' ? ($selected && (int)$selected['id']===$minutesId) : ($selected && in_array((int)$selected['id'],array_map('intval',array_values($finalInputs)),true));
            $state=$current?'FINALIZED_AND_LOCKED':'HISTORICAL_RECORD';
            if (!$current && $kind==='MINUTES' && $selected) $score=$selected['content']['summary']['score'];
        } elseif ($selected) {
            $state=$selected['state']==='APPROVED'?'APPROVED_NOT_FINALIZED':'SUBMITTED';
            if ($kind==='MINUTES') {
                $score=$selected['content']['summary']['score'];
                if (!$view['summary'] || $view['summary']!=$selected['content']['summary']) $state='STALE_NOT_FINALIZABLE';
                foreach($records as $event)if($event['kind']==='UNLOCK_APPROVAL' && (int)$event['id']>(int)$selected['id'])$state='STALE_NOT_FINALIZABLE';
            }
        }
        if ($kind==='MINUTES_DRAFT' && !$published) $state='DRAFT';
        if (!$published && $locked) $state='LOCKED_WITHOUT_PUBLISHED_DOCUMENT';
        if ($kind==='MINUTES' && $selected) {
            $selectedInputs = is_array($selected['content']['summary']['inputs'] ?? null) ? $selected['content']['summary']['inputs'] : [];
            $ids=array_map('intval',array_values($selectedInputs));
            foreach ($records as $row) if ($row['kind']==='ASSESSOR' && in_array((int)$row['id'],$ids,true)) $linked[]=$row;
        }
        $snapshot=$kind==='MINUTES' && $selected?$selected['content']['summary']:($published?$final['content']['summary']:null);
        $assigned=$snapshot['assigned'] ?? $view['assigned'];
        $evaluationAt=$snapshot['evaluation_at'] ?? $view['evaluationAt'];
        $ids=array_values($assigned);
        foreach (array_merge($linked,$selected?[$selected]:[]) as $row) {$ids[]=(int)$row['actor_id'];if($row['approved_by'])$ids[]=(int)$row['approved_by'];}
        $frozen=$selected['content']['document_snapshot'] ?? null;
        if ($published && $current) $frozen=$final['content']['document_snapshot'] ?? $frozen;
        $metadata=$frozen['metadata'] ?? $this->metadata->metadata($registration);
        $people=$frozen['people'] ?? $this->metadata->people($ids);
        $template=$frozen['template'] ?? null;
        if($frozen){$assigned=$frozen['assigned'] ?? $assigned;$evaluationAt=$frozen['evaluation_at'] ?? $evaluationAt;}
        if ($form!=='') {
            $expected=$selected && $selected['kind']==='ASSESSOR'?match($selected['assessor_role']){'supervisor'=>'BM22','examiner'=>$view['intern']?'BM23B':'BM23A','chair','secretary'=>'BM24',default=>null}:null;
            if ($form==='BM25') {
                if ($view['intern'] || !in_array($kind,['MINUTES','MINUTES_DRAFT'],true) || !$selected || ($metadata['period_status'] ?? '')!=='MAPPED' || !isset($template['bm25_template'])) throw new \DomainException('BM2.5 cần biên bản ĐA/KL, kỳ học xác lập và phiên bản mẫu được ghi cùng hồ sơ.');
            } elseif(!($expected===$form || ($form==='BM24' && !$view['intern'] && $selected && $selected['assessor_role']==='examiner')) || ($metadata['period_status'] ?? '')!=='MAPPED' || !$template)throw new \DomainException('Mẫu nguồn cần đúng phiếu riêng và kỳ học đã xác lập.');
        }

        return ['registration_id'=>$registration,'kind'=>$kind,'record'=>$selected,'state'=>$state,'locked'=>$locked,'published'=>$published,'score'=>$score,'pending'=>$view['pending'],'metadata'=>$metadata,'people'=>$people,'template'=>$template,'source_form'=>$form,'snapshot_frozen'=>$frozen!==null,'assigned'=>$assigned,'linked_assessors'=>$linked,'evaluation_at'=>$evaluationAt,'intern'=>$view['intern']];
    }
}
