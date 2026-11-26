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

$ids=[];$marker='DEFSEARCH'.bin2hex(random_bytes(6));
try {
 foreach (['approved_open','pending','rejected','closed','deleted'] as $variant) {
  $approval=in_array($variant,['pending','rejected'],true)?$variant:'approved';$status=$variant==='closed'?'closed':'open';
  execute("INSERT INTO topics(title,description,type,lecturer_id,status,approval_status,deleted_at) VALUES(?,?,'thesis',11,?,?,?)",[$marker.' '.$variant.' <img src=x onerror=window.__searchXss=1>','SYNTHETIC '.$marker,$status,$approval,$variant==='deleted'?'2026-01-01 00:00:00':null]);$ids[$variant]=(int)$conn->lastInsertId();
 }
 [$code]=requestTest('/api/global_search.php?q='.$marker,null,false);checkCase('ANONYMOUS_SEARCH_401',$code===401);
 [$code,,$data]=requestTest('/api/global_search.php?q='.$marker);checkCase('AUTHORIZED_SEARCH_200',$code===200 && is_array($data['results']??null));
 $found=array_column($data['results'],'id');checkCase('APPROVED_OPEN_PRESENT',in_array($ids['approved_open'],$found,true));
 foreach (['pending','rejected','closed','deleted'] as $variant) checkCase('HIDDEN_'.strtoupper($variant),!in_array($ids[$variant],$found,true));
 checkCase('NO_USER_DATA_FOR_STUDENT',!in_array('user',array_column($data['results'],'type'),true));
 checkCase('UNSCOPED_ANNOUNCEMENTS_FAIL_CLOSED',isset($data['unavailable_types']['announcement']) && !in_array('announcement',array_column($data['results'],'type'),true));
 [$code]=requestTest('/api/global_search.php?q[]=invalid');checkCase('ARRAY_QUERY_422',$code===422);
 [$code]=requestTest('/api/global_search.php?q='.str_repeat('a',257));checkCase('LONG_QUERY_422',$code===422);
 [$code]=requestTest('/api/global_search.php',['q'=>$marker]);checkCase('METHOD_POST_405',$code===405);
 // HTTP JSON may contain markup as data; actual browser DOM safety is a separate required gate.
 checkCase('SQL_TOPICS_UNCHANGED',count(fetchAll('SELECT id FROM topics WHERE description=?',['SYNTHETIC '.$marker]))===5);
} finally {foreach ($ids as $id) execute('DELETE FROM topics WHERE id=?',[$id]);@unlink($cookie);}
echo json_encode(['classification'=>'REAL_MYSQL_HTTP_NOT_BROWSER','total'=>count($cases),'passed'=>count($cases),'cases'=>$cases],JSON_PRETTY_PRINT)."\n";
