<?php
/**
 * Synthetic history for integration suites running against disposable local databases.
 * Past early approvals are constructed as fixture data, never exposed through a product route.
 * New own-assessor forms, minutes, approval and finalization use the actual product bridge.
 */
function prepareRegulationAssessmentFixture(int $registrationId, int $dean, int $staffSecretary, float $professional): \SmartThesis\Shared\Domain\Result
{
    $db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
    $repo=new \SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository($db);
    $reg=$repo->registration($registrationId);
    $student=$db->fetchOne('SELECT username FROM users WHERE id=?',[(int)$reg['student_id']]);
    $dbName = (string)($db->fetchOne('SELECT DATABASE() AS db')['db'] ?? '');
    if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test' || !in_array($dbName, ['domain_capability_fixture', 'st_cert_faculty_twin_demo_20261102'], true) || !preg_match('/^(test_eval_student_|DC_SYN_)/',$student['username']??'')) throw new RuntimeException('Not an owned synthetic assessment fixture.');
    if ($repo->activeRole($dean)!=='dean' || $repo->activeRole($staffSecretary)!=='secretary') throw new RuntimeException('Fixture lacks authoritative academic actors.');
    $intern=$reg['topic_type']==='internship';
    $records=$repo->records($registrationId);
    if (!$records) {
        $assigned=[];
        foreach ($repo->council($registrationId) as $member) if (in_array($member['council_role'],['Chủ tịch','Thư ký','Phản biện'],true)) $assigned[$member['council_role']]=(int)$member['lecturer_id'];
        $extra=[];
        foreach ($intern?['Phản biện']:['Chủ tịch','Thư ký','Phản biện'] as $role) {
            if (isset($assigned[$role])) continue;
            $name='test_eval_assessor_'.bin2hex(random_bytes(6));
            $db->execute("INSERT INTO users(username,password,full_name,email,role,account_status) VALUES (?,'pass','SYNTHETIC assessment fixture',?,'lecturer','active')",[$name,$name.'@example.test']);
            $assigned[$role]=$db->lastInsertId(); $extra[]=$assigned[$role];
        }
        $GLOBALS['regulationFixtureActors']=array_merge($GLOBALS['regulationFixtureActors']??[],$extra);
        $at=time()-3600;
        if (!$intern) {
            $def=$db->fetchOne('SELECT id FROM defenses WHERE registration_id=? AND deleted_at IS NULL',[$registrationId]);
            if (!$def) throw new RuntimeException('THESIS fixture requires a defense.');
            $localDate=(new DateTimeImmutable('@'.$at))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d H:i:s');
            $db->execute("UPDATE defenses SET defense_date=?,dean_approval_status='approved' WHERE id=?",[$localDate,$def['id']]);
            foreach ($assigned as $role=>$uid) {
                $exists=$db->fetchOne('SELECT lecturer_id FROM defense_council_members WHERE defense_id=? AND council_role=?',[$def['id'],$role]);
                if (!$exists) $db->execute('INSERT INTO defense_council_members(defense_id,lecturer_id,council_role) VALUES(?,?,?)',[$def['id'],$uid,$role]);
            }
        }
        $repo->transaction(function()use($repo,$db,$reg,$registrationId,$dean,$assigned,$intern,$at,$professional){
            $repo->registration($registrationId,true);
            if ($intern) $repo->append($registrationId,$dean,'INTERNSHIP_SETUP',null,['examiner_id'=>$assigned['Phản biện'],'evaluation_at'=>$at,'reason'=>'SYNTHETIC previously approved internship schedule'],$dean);
            $repo->append($registrationId,(int)$reg['lecturer_id'],'TP1','supervisor',['score'=>$professional,'remark'=>'SYNTHETIC previously reviewed attendance and attitude'],$dean);
            $db->execute("INSERT INTO research_achievements(student_id,registration_id,type_id,title,evidence_url,status) VALUES(?,?,2,'SYNTHETIC qualifying research evidence','/synthetic/assessment-fixture.pdf','approved')",[$reg['student_id'],$registrationId]);
            $proofId=$db->lastInsertId();
            $evidence=$repo->achievements($registrationId,(int)$reg['student_id']);
            $proof=array_values(array_filter($evidence,fn($r)=>(int)$r['id']===$proofId))[0];
            $review=['score'=>7.5,'evidence'=>[$proof],'evidence_ids'=>[$proof['id']]];
            $body=['score'=>7.5,'remark'=>'SYNTHETIC prior academic relevance approval','evidence_ids'=>[$proof['id']],'review'=>$review];
            if (!$intern) $body['panel_review']=['chair'=>$assigned['Chủ tịch'],'secretary'=>$assigned['Thư ký'],'examiner'=>$assigned['Phản biện']];
            $repo->append($registrationId,$intern?$assigned['Phản biện']:$assigned['Chủ tịch'],'TP2',$intern?'examiner':'chair',$body,$dean);
            // Time-lapse fixture only. There is no corresponding product input or override.
            $db->execute("UPDATE academic_assessment_records SET submitted_at=FROM_UNIXTIME(?),approved_at=FROM_UNIXTIME(?) WHERE registration_id=? AND kind IN ('TP1','TP2','INTERNSHIP_SETUP')",[$at-4*86400,$at-4*86400,$registrationId]);
        });
    }
    $view=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentView($registrationId,$dean,['dean']);
    foreach ($view['assigned'] as $role=>$uid) {
        $result=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentAction($registrationId,$uid,['lecturer'],'assessor',['score'=>$professional,'remark'=>'SYNTHETIC own assessor evaluation','declaration'=>true]);
        if (!$result->isSuccess()) return $result;
    }
    $secretary=$intern?$staffSecretary:$view['assigned']['secretary'];
    $chair=$intern?$dean:$view['assigned']['chair'];
    $result=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentAction($registrationId,$secretary,[$intern?'secretary':'lecturer'],'minutes',['remark'=>'SYNTHETIC panel/academic evaluation proceedings and conclusion','quorum_confirmed'=>true]);
    if (!$result->isSuccess()) return $result;
    $result=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentAction($registrationId,$chair,[$intern?'dean':'lecturer'],'approve_minutes',['record_id'=>$result->getData()['record']['id'],'remark'=>'SYNTHETIC reviewed complete current minutes']);
    if (!$result->isSuccess()) return $result;
    $faculty=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentAction($registrationId,$dean,['dean'],'faculty_approval',['decision_reference'=>'SYNTHETIC-FACULTY-APPROVAL','remark'=>'SYNTHETIC existing institutional approval checked','faculty_approval_confirmed'=>true]);
    if (!$faculty->isSuccess()) return $faculty;
    return \SmartThesis\Shared\Domain\Result::success(['final_score'=>\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::getFinalGrade($registrationId)['final_score']]);
}
