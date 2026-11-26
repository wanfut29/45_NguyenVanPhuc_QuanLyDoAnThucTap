<?php
declare(strict_types=1);
/** CLI-only synthetic UI setup. Capture stdout to a private outside-repo sessions.json. */
if (PHP_SAPI!=='cli' || getenv('APP_ENV')!=='test' || getenv('AI_SEC_DB_OWNER')!=='TEST_DISPOSABLE'
    || getenv('DB_NAME')!=='ai_up_sec01_fixture' || getenv('DB_HOST')!=='localhost') exit(77);
require dirname(__DIR__,2).'/includes/auth.php';
if ($conn->query('SELECT DATABASE()')->fetchColumn()!=='ai_up_sec01_fixture')exit(77);
$actors=['lecturer'=>[9501,'lecturer'],'other_lecturer'=>[9502,'lecturer'],'dean'=>[9503,'dean'],
    'student'=>[9701,'student'],'other_student'=>[9702,'student']];
$password=bin2hex(random_bytes(18));$hash=password_hash($password,PASSWORD_DEFAULT);
$lookup=$conn->prepare('SELECT username FROM users WHERE id=?');
$insert=$conn->prepare("INSERT INTO users(id,username,password,full_name,email,role,is_active,account_status,skills,gpa,conduct_points,credits_accumulated,total_credits_required,thesis_eligible) VALUES(?,?,?,?,?,?,1,'active','PHP; SQL',3.5,90,140,140,1)");
$update=$conn->prepare('UPDATE users SET password=? WHERE id=? AND username=?');
foreach($actors as $name=>[$id,$role]) {
    $username='final_ui_'.$name;$lookup->execute([$id]);$existing=$lookup->fetchColumn();
    if($existing!==false && $existing!==$username)throw new RuntimeException('UI_FIXTURE_ID_COLLISION');
    if($existing===false)$insert->execute([$id,$username,$hash,'SYN-STU UI '.$name,'final.ui.'.$name.'@example.test',$role]);
    else $update->execute([$hash,$id,$username]);
}
$lookup=$conn->query('SELECT lecturer_id,title FROM topics WHERE id=9801')->fetch(PDO::FETCH_ASSOC);
if($lookup && ((int)$lookup['lecturer_id']!==9501 || $lookup['title']!=='Synthetic PHP Academic Portal'))throw new RuntimeException('UI_TOPIC_FIXTURE_COLLISION');
if(!$lookup)$conn->exec("INSERT INTO topics(id,lecturer_id,title,description,type,status,approval_status,max_slots) VALUES(9801,9501,'Synthetic PHP Academic Portal','PHP and SQL workflow retrieval','thesis','open','approved',3)");
$lookup=$conn->query('SELECT student_id,topic_id,lecturer_id FROM registrations WHERE id=9901')->fetch(PDO::FETCH_ASSOC);
if($lookup && ((int)$lookup['student_id']!==9701 || (int)$lookup['topic_id']!==9801 || (int)$lookup['lecturer_id']!==9501))throw new RuntimeException('UI_REGISTRATION_FIXTURE_COLLISION');
if(!$lookup)$conn->exec("INSERT INTO registrations(id,student_id,topic_id,lecturer_id,status,grading_status,approved_at) VALUES(9901,9701,9801,9501,'approved','pending',NOW())");
// BUILDING is now a persisted academic credential lifecycle, not a guessed UI state.
$credentialRepository=new \SmartThesis\Modules\Profile\Infrastructure\SqlAcademicCredentialRepository($conn,new \SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer());
$state=$conn->query('SELECT status FROM academic_credentials WHERE registration_id=9901 ORDER BY version DESC LIMIT 1')->fetchColumn();
if($state===false || $state==='NOT_ELIGIBLE')$credentialRepository->change(9503,9901,'build');
elseif($state!=='BUILDING')throw new RuntimeException('UI_FIXTURE_CREDENTIAL_STATE_COLLISION');
$result=[];
foreach($actors as $name=>[$id,$role]) {
    session_write_close();session_id(bin2hex(random_bytes(16)));session_start();
    $login=\SmartThesis\Modules\Identity\Presentation\IdentityBridge::authenticate('final_ui_'.$name,$password);
    if(!$login->isSuccess())throw new RuntimeException('SYNTHETIC_UI_AUTH_FAILED');
    $result[$name]=['id'=>$id,'session_id'=>session_id()];session_write_close();
}
echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
