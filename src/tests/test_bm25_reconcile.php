<?php
declare(strict_types=1);
/** Reuses the existing owned two-student SQL/HTTP scenario; never operational data. */
$bm25ArtifactRoot='/tmp/bm25-reconcile-03';
$bm25Probe=static function(string $stage,int $reg,array $view,int $record): int {
    global $db,$dean,$sup,$bad,$staff,$regs,$cookies,$bm25ArtifactRoot;
    $contract=\SmartThesis\Modules\Evaluation\Domain\Bm25SourceContract::class;
    $secretary=$view['assigned']['secretary'];$tag='SYN BM25 STUDENT '.array_search($reg,$regs,true);
    $fields=['decision_read'=>'SYN recorded council decision reference — not approval authority','presentation_duration'=>'15','review_comments'=>'SYN supervisor/examiner comments','discussion'=>$tag.' '.str_repeat("Nội dung hỏi đáp tiếng Việt.\n",160).'<script>alert(1)</script><svg onload=alert(2)>','deliberation'=>'SYN documented deliberation','resolution'=>$contract::RESOLUTIONS[1],'corrections'=>'SYN source-supported corrections','closing_time'=>'10 giờ 30 phút'];
    if(!is_dir($bm25ArtifactRoot))mkdir($bm25ArtifactRoot,0700,true);
    if($stage==='DRAFT'){
        $status=$contract::sourceStatus();t($status['template']==='AVAILABLE'&&$status['formula']==='APPROVED_QD369_BM25'&&$status['score_allocation']==='CT1_10_10_80_AND_CT2_20_10_10_60','BM25:exact QĐ 369 classification '.$reg);
        foreach([['official_final_score'=>'10'],['rubric'=>['invented'=>10]],['discussion'=>['invalid']],['resolution'=>'Tự phê duyệt tốt nghiệp'],['discussion'=>str_repeat('x',20001)]] as$invalid){
            [$s,$j]=ahPost($secretary,$reg,'save_minutes_draft',['expected_draft_id'=>$record,'remark'=>'SYN rejected payload','bm25_fields'=>$invalid]);t($s===422,'BM25:unsupported field/type/allocation rejected '.$reg);
        }
        [$s,$j]=ahPost($sup,$reg,'save_minutes_draft',['expected_draft_id'=>$record,'remark'=>'SYN wrong actor','bm25_fields'=>$fields]);t($s===422,'BM25:only assigned secretary edits '.$reg);
        [$s,$j]=ahPost($secretary,$reg,'save_minutes_draft',['expected_draft_id'=>$record,'remark'=>'SYN BM25 source draft','bm25_fields'=>$fields]);t($s===200,'BM25:authorized narrative draft revision '.$reg);$record=(int)$j['data']['record']['id'];
        [$s,$j]=ahPost($secretary,$reg,'save_minutes_draft',['expected_draft_id'=>0,'remark'=>'SYN stale','bm25_fields'=>$fields]);t($s===422,'BM25:stale narrative autosave denied '.$reg);
        [$s,$html]=getDoc($dean,$reg,'&kind=MINUTES_DRAFT&record_id='.$record.'&form=BM25');t($s===200&&str_contains($html,'DRAFT')&&str_contains($html,'NOT_FINALIZED'),'BM25:draft source view cannot publish grade '.$reg);file_put_contents($bm25ArtifactRoot.'/draft-'.$reg.'.html',$html);
        [$s,$editor]=ahRequest('lecturer/grading_form.php?reg_id='.$reg,$cookies[$secretary]);t($s===200&&str_contains($editor,'bm25_fields[discussion]')&&str_contains($editor,'&lt;script&gt;')&&!str_contains($editor,'<svg onload'),'BM25:editor prefill escaped and product wired '.$reg);file_put_contents($bm25ArtifactRoot.'/editor.html',$editor);
        return $record;
    }
    if($stage==='MINUTES'){
        $row=$db->fetchOne('SELECT content FROM academic_assessment_records WHERE id=?',[$record]);$body=json_decode($row['content'],true,512,JSON_THROW_ON_ERROR);
        t(($body['bm25_fields']['discussion'] ?? '')===$fields['discussion'],'BM25:submitted minutes inherit approved-shape draft content '.$reg);
        t(isset($body['document_snapshot']['template']['bm25_template']['definition_sha256']),'BM25:template instance pinned separately '.$reg);
        [$s,$html]=getDoc($dean,$reg,'&kind=MINUTES&record_id='.$record.'&form=BM25');t($s===200&&str_contains($html,'APPROVED_QD369_BM25')&&str_contains($html,'QĐ 369/QĐ-ĐHKTCN'),'BM25:submitted QĐ 369 semantics remain explicit '.$reg);
        return $record;
    }
    [$s,$html]=getDoc($dean,$reg,'&form=BM25');t($s===200,'BM25:finalized source structure renders '.$reg);
    $labels=['BM 2.5. Biên bản Ban chấm ĐA/KL','1. Thông tin chung','2. Thời gian, địa điểm','3. Thành phần ban chấm','4. Trưởng ban chấm','5. Kết quả đánh giá','5.2.1. Phân bố các điểm thành phần','5.2.2. Công thức tính điểm','5.2.3. Kết quả đánh giá','QUYẾT NGHỊ CỦA BAN CHẤM','6. Trưởng ban chấm','TRƯỞNG BAN','THƯ KÝ'];$positions=array_map(fn($label)=>strpos($html,$label),$labels);$sorted=$positions;sort($sorted);
    t(!in_array(false,$positions,true)&&$positions===$sorted,'BM25:source labels sections and signature order '.$reg);
    t(str_contains($html,'TRƯỜNG ĐẠI HỌC')&&str_contains($html,'KỸ THUẬT - CÔNG NGHỆ CẦN THƠ')&&str_contains($html,'SYN-CD02-HK1'),'BM25:Vietnamese institution and authoritative period '.$reg);
    t(str_contains($html,htmlspecialchars($fields['discussion'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'))&&!str_contains($html,'<script>alert')&&!str_contains($html,'<svg onload'),'BM25:long narrative escaped in view/print '.$reg);
    t(!str_contains($html,'SYN BM25 STUDENT '.(array_search($reg,$regs,true)===0?'1':'0')),'BM25:cross-student narrative isolated '.$reg);
    t(str_contains($html,'window.print()')&&str_contains($html,'format=pdf'),'BM25:HTML print and PDF route available '.$reg);
    t(str_contains($html,'10%TP2 + 10%TP3 + 80%TP4')&&str_contains($html,'20%TP1 + 10%TP2 + 10%TP3 + 60%TP4')&&str_contains($html,'0.3 TP1 + 0.1 TP2 + 0.6 Professional'),'BM25:both appendix formulas preserved alongside Article9 conflict '.$reg);
    preg_match('/<p data-bm25-official-result>(.*?)<\/p>/s',$html,$official);
    t(isset($official[1])&&str_contains($official[1],'8/10'),'BM25:finalized official QĐ 369/snapshot score shown '.$reg);
    t(str_contains($html,'KẾT QUẢ TỔNG HỢP HỆ THỐNG')&&str_contains($html,'8/10'),'BM25:actual finalized result displayed '.$reg);
    t(str_contains($html,'APPROVAL_RECORD')&&str_contains($html,'APPROVED_QD369_BM25'),'BM25:approval record and QĐ 369 classification shown '.$reg);
    file_put_contents($bm25ArtifactRoot.'/final-'.$reg.'.html',$html);
    [$s,$pdf]=getDoc($dean,$reg,'&form=BM25&format=pdf');t($s===200&&str_starts_with($pdf,'%PDF-'),'BM25:real PDF with long VI source structure '.$reg);file_put_contents($bm25ArtifactRoot.'/final-'.$reg.'.pdf',$pdf);
    [$s,$response]=getDoc($bad,$reg,'&form=BM25');t($s===403,'BM25:unassigned lecturer view denied '.$reg);
    [$s,$response]=getDoc($view['reg']['student_id'],$reg,'&form=BM25');t($s===403,'BM25:student cannot view private council sheet '.$reg);
    $other=$regs[0]===$reg?$regs[1]:$regs[0];$foreign=$db->fetchOne("SELECT id FROM academic_assessment_records WHERE registration_id=? AND kind='MINUTES' ORDER BY id DESC LIMIT 1",[$other]);
    [$s,$response]=getDoc($dean,$reg,'&form=BM25&record_id='.$foreign['id']);t($s===403,'BM25:foreign document ID denied '.$reg);
    [$s,$j]=ahPost($secretary,$reg,'save_minutes_draft',['expected_draft_id'=>0,'remark'=>'SYN locked','bm25_fields'=>$fields]);t($s===422,'BM25:finalized narrative autosave denied '.$reg);
    [$s,$j]=ahPost($secretary,$reg,'minutes',['remark'=>'SYN locked','bm25_fields'=>$fields,'quorum_confirmed'=>'1']);t($s===422,'BM25:finalized source edit denied '.$reg);
    $sid=(int)$view['reg']['student_id'];$old=$db->fetchOne('SELECT full_name FROM users WHERE id=?',[$sid])['full_name'];$db->execute("UPDATE users SET full_name='SYN BM25 LATER PROFILE EDIT' WHERE id=?",[$sid]);
    try{[$s,$frozen]=getDoc($dean,$reg,'&form=BM25');t($s===200&&!str_contains($frozen,'SYN BM25 LATER PROFILE EDIT'),'BM25:final snapshot unaffected by live profile '.$reg);}finally{$db->execute('UPDATE users SET full_name=? WHERE id=?',[$old,$sid]);}
    $document=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentDocument($reg,$dean,['dean'],'MINUTES',0,'BM25');$document['template']['bm25_template']['definition_sha256']=str_repeat('0',64);
    try{\SmartThesis\Modules\Evaluation\Presentation\AssessmentDocumentRenderer::html($document);t(false,'BM25:changed pinned template rejected '.$reg);}catch(DomainException $error){t(true,'BM25:changed pinned template rejected '.$reg);}
    t(\SmartThesis\Modules\Evaluation\Domain\RegulationAssessmentPolicy::finalScore(6,4,8)===7.0,'BM25:Article9 calculation unchanged '.$reg);
    return $record;
};
require __DIR__.'/test_council_document_complete.php';
