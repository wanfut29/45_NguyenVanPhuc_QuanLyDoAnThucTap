<?php
declare(strict_types=1);
/** Local disposable DB and localhost HTTP only. Never uses provider/network services. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if (getenv('AI_SEC_DB_OWNER') !== 'TEST_DISPOSABLE' || getenv('DB_NAME') !== 'ai_up_sec01_fixture'
    || getenv('DB_HOST') !== 'localhost') { fwrite(STDERR, "DISPOSABLE_FIXTURE_REQUIRED\n"); exit(77); }
require_once __DIR__ . '/../includes/auth.php';
if ($conn->query('SELECT DATABASE()')->fetchColumn() !== 'ai_up_sec01_fixture') { exit(77); }
$results = [];
function h2Assert(bool $value): void { if (!$value) { throw new RuntimeException('assertion failed'); } }
function h2Test(string $id, callable $f): void {
    global $results;
    try { $f(); $results[] = ['id'=>$id, 'status'=>'PASS']; }
    catch (Throwable $e) { $results[] = ['id'=>$id, 'status'=>'FAIL', 'error'=>$e->getMessage()]; }
}
function h2Cookie(int $id, bool $authenticate=false): string {
    if ($authenticate) {
        session_write_close();session_id(bin2hex(random_bytes(16)));session_start();
        $result=\SmartThesis\Modules\Identity\Presentation\IdentityBridge::authenticate('h2_'.$id,'synthetic-only');
        h2Assert($result->isSuccess() && (int)($_SESSION['user_id']??0)===$id);
        $_SESSION['_csrf']=['csrf_token'=>str_repeat('c',64)];$_SESSION['csrf_token']=str_repeat('c',64);
        $sid=session_id();session_write_close();return 'PHPSESSID='.$sid;
    }
    // Synthetic pre-existing session without current membership: production must revoke it.
    $sid = bin2hex(random_bytes(16));
    $session = ['user_id'=>$id,'role'=>'enterprise','username'=>'h2_'.$id,'full_name'=>'Synthetic',
        'account_status_checked'=>time(),'_csrf'=>['csrf_token'=>str_repeat('c',64)],'csrf_token'=>str_repeat('c',64)];
    $raw = ''; foreach ($session as $key=>$value) { $raw .= $key.'|'.serialize($value); }
    h2Assert(file_put_contents(session_save_path().'/sess_'.$sid, $raw) !== false);
    chmod(session_save_path().'/sess_'.$sid,0600);
    return 'PHPSESSID='.$sid;
}
function h2Http(string $path, string $cookie, ?array $post=null): array {
    $c = curl_init('http://127.0.0.1'.$path);
    $options = [CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Cookie: '.$cookie,'X-Requested-With: XMLHttpRequest'],
        CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false];
    if ($post !== null) { $options[CURLOPT_POST]=true; $options[CURLOPT_POSTFIELDS]=http_build_query($post); }
    curl_setopt_array($c,$options); $body = curl_exec($c); $status = curl_getinfo($c,CURLINFO_HTTP_CODE);
    h2Assert($body !== false);
    if ($status===302) { h2Assert(parse_url((string)curl_getinfo($c,CURLINFO_REDIRECT_URL),PHP_URL_PATH)==='/login.php'); }
    curl_close($c); return [$status,$body];
}
$routes = ['enterprise/profile.php','enterprise/print-evaluation.php','enterprise/print-letter.php',
    'enterprise/evaluate.php','enterprise/evaluations.php','enterprise/intern-logbooks.php','enterprise/reviews.php',
    'enterprise/scan_qr.php','enterprise/api_process_checkin.php','enterprise/topics.php',
    'enterprise/applications.php','enterprise/dashboard.php','enterprise/talent-hunter.php',
    'api/enterprise/profile.php','api/enterprise/evaluate.php','api/enterprise/topics.php','download.php'];
// All records are synthetic. Matching PKs deliberately do NOT imply ownership.
$stmt=$conn->prepare("INSERT INTO users (id,username,password,full_name,email,role,is_active,account_status) VALUES (?,?,?,?,?,?,1,'active')");
foreach ([2701,2702] as $id) { $stmt->execute([$id,'h2_'.$id,password_hash('synthetic-only',PASSWORD_DEFAULT),'H2_PERSON_'.$id,'h2_'.$id.'@example.invalid','enterprise']); }
$conn->exec("INSERT INTO enterprises (id,name,tax_code,email,address,is_verified) VALUES (2701,'H2_COMPANY_A','H2_TAX_A','h2_2701@example.invalid','H2_PRIVATE_ADDRESS_A',1),(2702,'H2_COMPANY_B','H2_TAX_B','h2_2702@example.invalid','H2_PRIVATE_ADDRESS_B',1)");
$stmt=$conn->prepare("INSERT INTO users (id,username,password,full_name,email,role,is_active,account_status) VALUES (?,?,?,?,?,'student',1,'active')");
foreach ([2801,2802] as $id) { $stmt->execute([$id,'h2_'.$id,password_hash('synthetic-only',PASSWORD_DEFAULT),'H2_STUDENT_PRIVATE_'.$id,'h2_'.$id.'@example.invalid']); }
$conn->exec("INSERT INTO enterprise_topics (id,enterprise_id,title,description,status) VALUES (2901,2701,'H2_TOPIC_A','Synthetic academic text','active'),(2902,2702,'H2_TOPIC_B','Synthetic academic text','active')");
$conn->exec("INSERT INTO enterprise_internships (id,enterprise_id,student_id,topic_id,status) VALUES (3001,2701,2801,2901,'ongoing'),(3002,2702,2802,2902,'ongoing')");
$conn->exec("INSERT INTO enterprise_evaluations (internship_id,score_json,total_score,comment) VALUES (3001,'{}',8,'H2_PRIVATE_EVALUATION_A'),(3002,'{}',9,'H2_PRIVATE_EVALUATION_B')");
$stmt=$conn->prepare('INSERT INTO notifications (id,user_id,title,message,type) VALUES (?,?,?,?,?)');
foreach ([2701,2702] as $id) { $stmt->execute([8000+$id,$id,'H2_NOTIFICATION_'.$id,'H2_PRIVATE_NOTIFICATION_'.$id,'info']); }
$a=h2Cookie(2701); $b=h2Cookie(2702);
$before=$conn->query('SELECT id,name,tax_code,email,address FROM enterprises WHERE id IN (2701,2702) ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
try {
    foreach ($routes as $route) {
        h2Test('DENY_CLIENT_ID_GET:'.$route,function()use($route,$a){
            [$status,$body]=h2Http('/'.$route.'?id=3002&enterprise_id=2702&student_id=1102&role=admin&token=synthetic',$a);
            // Existing POST-only endpoints retain their method guard.
            h2Assert(in_array($status,[302,401,403,405],true));
            foreach (['H2_PRIVATE_ADDRESS','F1_PRIVATE_NOTE','F1_FAKE_PERSON','H2_PRIVATE_EVALUATION','H2_STUDENT_PRIVATE','H2_PRIVATE_NOTIFICATION'] as $secret) { h2Assert(!str_contains($body,$secret)); }
        });
        foreach (['','invalid',str_repeat('c',64)] as $csrf) {
            h2Test('DENY_CLIENT_ID_POST:'.$route.':'.($csrf===''?'missing':($csrf==='invalid'?'invalid':'valid')),function()use($route,$a,$csrf){
                [$status,$body]=h2Http('/'.$route.'?id=3002&enterprise_id=2702',$a,
                    ['enterprise_id'=>2702,'user_id'=>2702,'internship_id'=>3002,'report_id'=>1,'role'=>'admin',
                     'action'=>'update_profile','name'=>'H2_FORGED_UPDATE','csrf_token'=>$csrf]);
                h2Assert(in_array($status,[302,401,403],true));
                foreach (['H2_PRIVATE_ADDRESS','F1_PRIVATE_NOTE','F1_FAKE_PERSON','H2_PRIVATE_EVALUATION','H2_STUDENT_PRIVATE'] as $secret) { h2Assert(!str_contains($body,$secret)); }
            });
        }
    }
    h2Test('COMPANY_MATCHING_PK_AND_EMAIL_NOT_GRANTS',function()use($a,$b){
        foreach ([$a,$b] as $cookie) { [$status,$body]=h2Http('/enterprise/profile.php',$cookie); h2Assert(in_array($status,[302,401,403],true) && !str_contains($body,'H2_PRIVATE_ADDRESS')); }
    });
    h2Test('OWN_COMPANY_INTERNSHIP_REMAINS_FAIL_CLOSED',function()use($a){
        [$status,$body]=h2Http('/enterprise/print-evaluation.php?id=3001&enterprise_id=2701',$a);
        h2Assert(in_array($status,[302,401,403],true));
        h2Assert(!str_contains($body,'H2_PRIVATE_EVALUATION_A'));
    });
    $conn->exec("INSERT INTO users (id,username,password,full_name,email,role,is_active,account_status) VALUES (3101,'h2_binding_admin','synthetic','SYNTHETIC H2 ADMIN','h2.admin@example.invalid','admin',1,'active')");
    $authority=new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn);
    $authority->bind(3101,2701,2702);$authority->bind(3101,2702,2701);
    $a=h2Cookie(2701,true);$b=h2Cookie(2702,true);
    h2Test('AUTHORITATIVE_NONCOINCIDENT_MAPPING',function()use($authority){
        h2Assert($authority->resolve(2701)->enterpriseId===2702);
        h2Assert($authority->resolve(2702)->enterpriseId===2701);
    });
    foreach ([[$a,3002,'B'],[$b,3001,'A']] as [$cookie,$own,$label]) {
        h2Test('MAPPED_OWNER_EVALUATION:'.$label,function()use($cookie,$own,$label){
            [$status,$body]=h2Http('/enterprise/print-evaluation.php?id='.$own,$cookie);
            h2Assert($status===200 && str_contains($body,'H2_PRIVATE_EVALUATION_'.$label));
            h2Assert(!str_contains($body,'H2_PRIVATE_EVALUATION_'.($label==='A'?'B':'A')));
        });
        h2Test('MAPPED_CROSS_RESOURCE_DENIED:'.$label,function()use($cookie,$own){
            [$status,$body]=h2Http('/enterprise/print-evaluation.php?id='.(6003-$own).'&enterprise_id='.($own===3001?2702:2701),$cookie);
            h2Assert($status===403 && !str_contains($body,'H2_PRIVATE_EVALUATION'));
        });
        h2Test('MAPPED_PROFILE_IGNORES_CLIENT_AUTHORITY:'.$label,function()use($cookie,$label){
            [$status,$body]=h2Http('/enterprise/profile.php?enterprise_id='.($label==='A'?2702:2701).'&user_id=3101&role=admin',$cookie);
            h2Assert($status===200 && str_contains($body,'H2_PRIVATE_ADDRESS_'.$label));
            h2Assert(!str_contains($body,'H2_PRIVATE_ADDRESS_'.($label==='A'?'B':'A')));
        });
    }
    foreach ([2701=>$a,2702=>$b] as $id=>$cookie) {
        h2Test('NOTIFICATION_OWNER_POSITIVE:'.$id,function()use($id,$cookie){
            [$status,$body]=h2Http('/api/notifications.php?action=list&tab=all&enterprise_id='.(5403-$id).'&user_id='.(5403-$id),$cookie);
            h2Assert($status===200 && str_contains($body,'H2_PRIVATE_NOTIFICATION_'.$id));
            h2Assert(!str_contains($body,'H2_PRIVATE_NOTIFICATION_'.(5403-$id)));
        });
    }
    $notificationCsrf=function(string $cookie):string{[$status,$body]=h2Http('/api/notifications.php?action=list&tab=all',$cookie);$j=json_decode($body,true);h2Assert($status===200 && is_string($j['csrf_token']??null));return $j['csrf_token'];};
    h2Test('NOTIFICATION_CROSS_RECORD_UPDATE_REJECTED',function()use($a,$conn,$notificationCsrf){
        [$status,$body]=h2Http('/api/notifications.php',$a,['action'=>'mark_read','id'=>10702,'enterprise_id'=>2702,'user_id'=>2702,'csrf_token'=>$notificationCsrf($a)]);
        h2Assert($status===404 && (json_decode($body,true)['code']??null)==='NOT_FOUND');
        h2Assert((int)$conn->query('SELECT is_read FROM notifications WHERE id=10702')->fetchColumn()===0);
    });
    h2Test('NOTIFICATION_CROSS_RECORD_DELETE_REJECTED',function()use($a,$conn,$notificationCsrf){
        [$status,$body]=h2Http('/api/notifications.php',$a,['action'=>'delete','id'=>10702,'enterprise_id'=>2702,'csrf_token'=>$notificationCsrf($a)]);
        h2Assert($status===404 && (json_decode($body,true)['code']??null)==='NOT_FOUND');
        h2Assert((int)$conn->query('SELECT COUNT(*) FROM notifications WHERE id=10702')->fetchColumn()===1);
    });
    h2Test('NOTIFICATION_OWN_UPDATE_ALLOWED',function()use($a,$conn,$notificationCsrf){
        [$status]=h2Http('/api/notifications.php?action=mark_read&id=10701',$a);h2Assert($status===405);
        [$status,$body]=h2Http('/api/notifications.php',$a,['action'=>'mark_read','id'=>10701,'csrf_token'=>'forged']);h2Assert($status===403 && (json_decode($body,true)['code']??null)==='CSRF_INVALID');
        h2Assert((int)$conn->query('SELECT is_read FROM notifications WHERE id=10701')->fetchColumn()===0);
        [$status,$body]=h2Http('/api/notifications.php',$a,['action'=>'mark_read','id'=>10701,'enterprise_id'=>2702,'csrf_token'=>$notificationCsrf($a)]);
        $json=json_decode($body,true);h2Assert($status===200 && $json['success']===true && $json['affected']===1);
        h2Assert((int)$conn->query('SELECT is_read FROM notifications WHERE id=10701')->fetchColumn()===1);
        h2Assert((int)$conn->query('SELECT is_read FROM notifications WHERE id=10702')->fetchColumn()===0);
    });
    h2Test('NOTIFICATION_PAGE_OWNER_ONLY',function()use($a){
        [$status,$body]=h2Http('/enterprise/notifications.php?enterprise_id=2702&user_id=2702',$a);
        h2Assert($status===200 && str_contains($body,'H2_PRIVATE_NOTIFICATION_2701') && !str_contains($body,'H2_PRIVATE_NOTIFICATION_2702'));
    });
    h2Test('COMPANY_ROWS_UNCHANGED',function()use($conn,$before){
        h2Assert($before===$conn->query('SELECT id,name,tax_code,email,address FROM enterprises WHERE id IN (2701,2702) ORDER BY id')->fetchAll(PDO::FETCH_ASSOC));
    });
} finally {
    $conn->exec('DELETE FROM enterprise_memberships WHERE account_id IN (2701,2702)');
    $conn->exec('DELETE FROM audit_logs WHERE user_id=3101');
    $conn->exec('DELETE FROM users WHERE id=3101');
    $conn->exec('DELETE FROM enterprise_evaluations WHERE internship_id IN (3001,3002)');
    $conn->exec('DELETE FROM enterprise_internships WHERE id IN (3001,3002)');
    $conn->exec('DELETE FROM enterprise_topics WHERE id IN (2901,2902)');
    $conn->exec('DELETE FROM users WHERE id IN (2801,2802)');
    $conn->exec('DELETE FROM notifications WHERE id IN (10701,10702)');
    $conn->exec('DELETE FROM enterprises WHERE id IN (2701,2702)');
    $conn->exec('DELETE FROM users WHERE id IN (2701,2702)');
}
$passed=count(array_filter($results,fn($r)=>$r['status']==='PASS'));
echo json_encode(['task'=>'AI-UP-SEC-H2','passed'=>$passed,'total'=>count($results),
    'AUTHORIZED_ENTERPRISE_PROFILE_CASE'=>'PROVEN_WITH_AUTHORITATIVE_MEMBERSHIP','results'=>$results],JSON_PRETTY_PRINT)."\n";
exit($passed===count($results)?0:1);
