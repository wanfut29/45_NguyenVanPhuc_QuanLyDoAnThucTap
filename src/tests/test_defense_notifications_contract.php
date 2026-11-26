<?php
declare(strict_types=1);
// REAL_MYSQL_HTTP: only the explicitly approved disposable sandbox.
if (PHP_SAPI !== 'cli' || getenv('DB_NAME') !== 'st_cert_grading_20261017_defense01' || !in_array(getenv('DB_HOST'), ['st04f-mysql','st04f-db'], true)) { fwrite(STDERR,"WRONG_TEST_DB\n"); exit(78); }
require_once __DIR__.'/../config/db.php';
$password = getenv('ST_DEFENSE_TEST_PASSWORD');
if (!is_string($password) || strlen($password)<32) { fwrite(STDERR,"TEST_PASSWORD_REQUIRED\n"); exit(78); }
$base = 'http://127.0.0.1';
$cookie = tempnam(sys_get_temp_dir(),'defense_cookie_');
$cases=[];
function checkCase(string $id,bool $ok): void { global $cases; $cases[]=['id'=>$id,'status'=>$ok?'PASS':'FAIL']; echo ($ok?'PASS ':'FAIL ').$id."\n"; if (!$ok) throw new RuntimeException($id); }
function requestTest(string $path,?array $post=null,bool $authenticated=true): array {
 global $base,$cookie;
 $curl=curl_init($base.$path);
 curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>15]);
 if ($authenticated) { curl_setopt($curl,CURLOPT_COOKIEFILE,$cookie); curl_setopt($curl,CURLOPT_COOKIEJAR,$cookie); }
 if ($post!==null) {curl_setopt($curl,CURLOPT_POST,true);curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($post));}
 $body=curl_exec($curl); if ($body===false) throw new RuntimeException('HTTP_TRANSPORT_FAILURE');
 $code=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
 return [$code,$body,json_decode($body,true)];
}
[$login]=requestTest('/login.php',['username'=>'w03final_21','password'=>$password]);
checkCase('REAL_STUDENT_LOGIN',$login===302);

$ids=[];
try {
 foreach ([21,22] as $owner) {
  execute("INSERT INTO notifications(user_id,title,message,type,link,is_read) VALUES(?,?,'SYNTHETIC notice','info','student/notifications.php',0)",[$owner,'SYNTHETIC DEFENSE '.$owner]);
  $ids[$owner]=(int)$conn->lastInsertId();
 }
 [$code,$body]=requestTest('/api/notifications.php',null,false);checkCase('ANONYMOUS_401',$code===401);
 [$code,,$data]=requestTest('/api/notifications.php?action=list');checkCase('OWN_LIST_AND_TOKEN',$code===200 && is_string($data['csrf_token']??null));$token=$data['csrf_token'];
 [$code]=requestTest('/api/notifications.php?action=mark_read&id='.$ids[21]);checkCase('GET_MUTATION_405',$code===405);
 checkCase('GET_NO_WRITE',(int)fetchOne('SELECT is_read FROM notifications WHERE id=?',[$ids[21]])['is_read']===0);
 [$code]=requestTest('/api/notifications.php',['action'=>'mark_read','id'=>$ids[21]]);checkCase('MISSING_CSRF_403',$code===403);
 [$code]=requestTest('/api/notifications.php',['action'=>'mark_read','id'=>$ids[21],'csrf_token'=>'invalid']);checkCase('BAD_CSRF_403',$code===403);
 [$code]=requestTest('/api/notifications.php',['action'=>'mark_read','id'=>'0','csrf_token'=>$token]);checkCase('INVALID_ID_422',$code===422);
 [$code,$body]=requestTest('/api/notifications.php',['action'=>'delete','id'=>$ids[22],'user_id'=>22,'csrf_token'=>$token]);checkCase('FOREIGN_ID_CANNOT_GRANT_AUTHORITY',$code===404 && !str_contains($body,'SYNTHETIC DEFENSE 22'));
 checkCase('FOREIGN_ROW_UNCHANGED',(int)fetchOne('SELECT is_read FROM notifications WHERE id=?',[$ids[22]])['is_read']===0);
 [$code,,$data]=requestTest('/api/notifications.php',['action'=>'mark_read','id'=>$ids[21],'csrf_token'=>$token]);checkCase('OWN_MARK_READ',$code===200 && ($data['success']??false));
 checkCase('SQL_READBACK_MARKED',(int)fetchOne('SELECT is_read FROM notifications WHERE id=?',[$ids[21]])['is_read']===1);
 [$code,,$data]=requestTest('/api/notifications.php',['action'=>'mark_read','id'=>$ids[21],'csrf_token'=>$token]);checkCase('IDEMPOTENT_ALREADY_READ',$code===200 && ($data['affected']??-1)===0);
 [$code,,$data]=requestTest('/api/notifications.php',['action'=>'delete','id'=>$ids[21],'csrf_token'=>$token]);checkCase('OWN_DELETE',$code===200 && ($data['affected']??0)===1);
 checkCase('SQL_READBACK_DELETED',fetchOne('SELECT id FROM notifications WHERE id=?',[$ids[21]])===false || fetchOne('SELECT id FROM notifications WHERE id=?',[$ids[21]])===null);
 [$code]=requestTest('/api/notifications.php',['action'=>'delete','id'=>$ids[21],'csrf_token'=>$token]);checkCase('REPEATED_DELETE_NOT_FAKE_SUCCESS',$code===404);
} finally { foreach ($ids as $id) execute('DELETE FROM notifications WHERE id=?',[$id]); @unlink($cookie); }
echo json_encode(['classification'=>'REAL_MYSQL_HTTP','total'=>count($cases),'passed'=>count($cases),'cases'=>$cases],JSON_PRETTY_PRINT)."\n";
