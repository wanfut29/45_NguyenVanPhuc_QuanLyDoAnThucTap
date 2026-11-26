<?php
declare(strict_types=1);
function ahAssert(bool $ok,string $label):void{global $results;$results[]=['id'=>$label,'status'=>$ok?'PASS':'FAIL'];}
function ahRequest(string $path, string $cookie, ?array $post=null):array {
 $c=curl_init('http://127.0.0.1/'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>10,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie]);
 if($post!==null)curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post)]);
 $body=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);return [$status,is_string($body)?$body:''];
}
function ahToken(string $page):string{if(!preg_match('/name="csrf_token"[^>]*value="([^"]+)"/',$page,$m))throw new RuntimeException('No form CSRF');return html_entity_decode($m[1],ENT_QUOTES);}
function ahActor(string $role):int {
 global $db,$actors,$cookies;
 $name=($role==='student'?'test_eval_student_':'test_eval_http_').bin2hex(random_bytes(5));$password=bin2hex(random_bytes(18));
 $db->execute("INSERT INTO users(username,password,full_name,email,role,account_status) VALUES(?,?, 'SYNTHETIC HTTP assessment',?,?,'active')",[$name,password_hash($password,PASSWORD_DEFAULT),$name.'@example.test',$role]);
 $id=$db->lastInsertId();$actors[$id]=['name'=>$name,'role'=>$role,'password'=>$password];$cookies[$id]=tempnam(sys_get_temp_dir(),'assessment_http_');
 [$status,$body]=ahRequest('login.php',$cookies[$id],['username'=>$name,'password'=>$password]);ahAssert($status===302,'LOGIN '.$role);return $id;
}
function ahLoginExistingFixture(int $id):void {
 global $db,$actors,$cookies;
 $r=$db->fetchOne('SELECT username,role FROM users WHERE id=?',[$id]);$password=bin2hex(random_bytes(18));
 // Only synthetic actors created by this test/helper. No pre-existing account credentials touched.
 if(!str_starts_with($r['username'],'test_eval_assessor_'))throw new RuntimeException('Not own synthetic helper actor');
 $db->execute('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
 $actors[$id]=['name'=>$r['username'],'role'=>$r['role'],'password'=>$password];$cookies[$id]=tempnam(sys_get_temp_dir(),'assessment_http_');
 [$status,$body]=ahRequest('login.php',$cookies[$id],['username'=>$r['username'],'password'=>$password]);ahAssert($status===302,'LOGIN helper assessor');
}
function ahPost(int $actor,int $reg,string $action,array $data=[]):array {
 global $cookies,$tokens;
 [$status,$body]=ahRequest('lecturer/grading_form.php?reg_id='.$reg,$cookies[$actor]);
 if($status!==200)throw new RuntimeException('Form unavailable to authorized actor '.$actor.': '.$status);
 try {$tokens[$actor]=ahToken($body);}catch(RuntimeException $e){if(!isset($tokens[$actor]))throw $e;}
 [$status,$body]=ahRequest('lecturer/save_grading.php',$cookies[$actor],array_merge(['reg_id'=>$reg,'action'=>$action,'csrf_token'=>$tokens[$actor]],$data));
 return [$status,json_decode($body,true),$body];
}
