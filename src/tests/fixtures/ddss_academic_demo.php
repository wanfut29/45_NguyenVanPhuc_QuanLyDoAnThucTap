<?php
declare(strict_types=1);
/** Explicit CLI-only synthetic demonstration provisioning; never loaded by HTTP/production. */
function academicDemoGuard(PDO $db): void {
    if(PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test' || getenv('DB_HOST')!=='st04f-mysql' || getenv('DB_NAME')!=='st_cert_grading_20261017_defense01'){throw new RuntimeException('SYNTHETIC_DEMO_GUARD');}
    $path=realpath((string)getenv('DDSS_REGISTRY_PATH'));$webroot=realpath(dirname(__DIR__,2));
    if(!$path||!is_readable($path)||str_starts_with($path,$webroot.DIRECTORY_SEPARATOR))throw new RuntimeException('PRIVATE_SYNTHETIC_REGISTRY_REQUIRED');
    $registry=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
    if(empty($registry['grants'])||!is_array($registry['grants']))throw new RuntimeException('SYNTHETIC_GRANTS_REQUIRED');
    foreach($registry['grants'] as $grant)if(($grant['data_class']??null)!=='VERIFIED_SYNTHETIC')throw new RuntimeException('NON_SYNTHETIC_REGISTRY');
    $id=$db->query('SELECT DATABASE() db,@@hostname host')->fetch(PDO::FETCH_ASSOC);
    if($id['db']!=='st_cert_grading_20261017_defense01' || $id['host']!=='st04f-mysql'){throw new RuntimeException('WRONG_SYNTHETIC_DATABASE');}
}
function academicDemoPrepare(PDO $db): void {
    academicDemoGuard($db);$db->beginTransaction();
    try{
        foreach([205,206] as $id){$q=$db->prepare('SELECT username FROM users WHERE id=?');$q->execute([$id]);$old=$q->fetchColumn();$name='ddss_demo_lecturer'.$id;if($old!==false && $old!==$name){throw new RuntimeException('SYNTHETIC_ID_COLLISION');}
            if($old===false){$q=$db->prepare("INSERT INTO users(id,username,password,full_name,role,is_active,account_status,academic_rank) VALUES(?,?,? ,?,'lecturer',1,'active','TS')");$q->execute([$id,$name,'!disabled-synthetic-only!','SYNTHETIC Demo Lecturer '.$id]);}}
        $q=$db->query('SELECT title FROM topics WHERE id=15');$old=$q->fetchColumn();if($old!==false && $old!=='SYNTHETIC duplicate-application topic'){throw new RuntimeException('SYNTHETIC_TOPIC_COLLISION');}
        if($old===false){$db->exec("INSERT INTO topics(id,title,description,lecturer_id,type) VALUES(15,'SYNTHETIC duplicate-application topic','Test-only additional application',205,'thesis')");$db->exec('INSERT INTO topic_offerings(topic_id,round_id) VALUES(15,1)');$db->exec("INSERT INTO registrations(id,student_id,topic_id,lecturer_id,round_id,status) VALUES(5,101,15,205,1,'approved')");$db->exec("INSERT INTO thesis_milestones(id,student_id,reg_id,phase_name,phase_order,deadline_date) VALUES(5,101,5,'Bảo vệ đề cương',1,NULL)");}
        foreach([202,203] as $id){$q=$db->prepare('SELECT id FROM council_members WHERE council_id=1 AND lecturer_id=?');$q->execute([$id]);if($q->fetchColumn()===false){$q=$db->prepare("INSERT INTO council_members(council_id,lecturer_id,role,role_in_council) VALUES(1,?,'Thành viên','member')");$q->execute([$id]);}}
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function academicDemoProfile(array $base,string $name): array {
    foreach($base['grants'] as $g){if(($g['data_class']??null)!=='VERIFIED_SYNTHETIC')throw new RuntimeException('NON_SYNTHETIC_REGISTRY');}
    if($name==='baseline')return $base;
    if(!in_array($name,['balanced','infeasible','unknown_coi','conflict_coi','unknown_quota','missing_policy','expired_policy','conflicting_policy'],true))throw new RuntimeException('PROFILE_REQUIRED');
    $g=&$base['grants'][0];$g['registration_ids']=[1,2,5];$g['topic_ids']=[11,12,15];$g['lecturer_ids']=[201,202,203,205,206];$g['label']='SYNTHETIC academic demo / '.$name;
    $p=$g['policy'];$record=rc11Policy()->record;$record['policy_id']='POLICY-SYNTHETIC-ACADEMIC-DEMO';$record['source_reference']='SYNTHETIC_ADMISSION_FIXTURE_NOT_INSTITUTIONAL_APPROVAL';
    $record['parameters']['council']=['thesis_roles'=>['chair','reviewer','secretary'],'thesis_member_count'=>3,'secretary_faculty_membership_required'=>true,'supervisor_excluded_from_all_roles'=>true,'internship_board_required'=>false];
    $record['parameters']['workload']['council_quotas']=array_fill_keys($g['lecturer_ids'],3);
    $p['academic_policy']=$record;$p['optimize_council_balance']=true;$p['employment']=array_fill_keys($g['lecturer_ids'],'FULL_TIME');
    $p['scope_evidence']=['verified'=>true,'scope_type'=>'PER_ACADEMIC_COUNCIL','faculty_id'=>1,'round_id'=>1,'source_reference'=>'SYNTHETIC_TEST_SCOPE_COMPARABILITY'];
    $roles=[];foreach(['chair','reviewer','secretary'] as $role){$roles[$role]=['eligible_ids'=>$g['lecturer_ids'],'ranks'=>['TS'],'source_reference'=>'SYNTHETIC_TEST_ROLE_REVIEW'];}
    $p['council']=['roles'=>$roles,'max_additional'=>array_fill_keys($g['lecturer_ids'],$name==='infeasible'?0:3)];$p['council_alternative']=$p['council'];
    $p['faculty_membership']=array_fill_keys($g['lecturer_ids'],['verified'=>true,'faculty_id'=>1,'source_reference'=>'SYNTHETIC_TEST_MEMBERSHIP']);
    $p['relationship_evidence']=[1=>['verified'=>true,'student_id'=>101,'supervisor_id'=>201,'source_reference'=>'SYNTHETIC_TEST_RELATION','status'=>$name==='conflict_coi'?'CONFLICT':'CLEAR'],5=>['verified'=>true,'student_id'=>101,'supervisor_id'=>205,'source_reference'=>'SYNTHETIC_TEST_RELATION','status'=>'CLEAR']];
    $p['skill_map']['topic_requirements'][15]=['PHP','SQL'];
    if($name==='unknown_coi')$p['relationship_evidence']=[];
    if($name==='unknown_quota'){$p['employment']=[];unset($p['scope_evidence']);}
    if($name==='missing_policy')$p['academic_policy']['status']='MISSING';
    if($name==='expired_policy')$p['academic_policy']['effective_to']='2026-01-01';
    if($name==='conflicting_policy')$p['academic_policy']['conflict_status']='UNRESOLVED';
    $g['policy']=$p;return $base;
}
