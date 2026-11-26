<?php
declare(strict_types=1);

/** Disposable local test harness. Never grants product or institutional authority. */
final class UnifiedGradingTestFixture
{
    private array $users = [];
    private array $registrations = [];
    private array $topics = [];
    private array $defenses = [];
    private array $cookies = [];
    private mixed $server = null;
    private string $probeBase = '';
    private string $probeToken = '';

    public static function environmentGuard(): void
    {
        $autoloader = __DIR__ . '/../../vendor/autoload.php';
        if (is_file($autoloader)) {
            require_once $autoloader;
        }
        $name = class_exists(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::class)
            ? \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::resolveDatabaseName()
            : (getenv('DB_NAME') ?: getenv('DB_DATABASE') ?: '');
        $host = getenv('DB_HOST') ?: '';
        if (getenv('APP_ENV') !== 'test'
            || !preg_match('/^st_cert_(?:(?:grading|faculty_twin_demo)_[0-9]{8}(?:_[A-Za-z0-9_]+)?|ccp_dev)$/D', $name)
            || !preg_match('/^(?:st04[ef]|st-twin)-(?:mysql|db)$/D', $host)) {
            throw new RuntimeException('ISOLATED_GRADING_TEST_ENV_REQUIRED');
        }
    }

    public function __construct()
    {
        self::environmentGuard();
        $identity = fetchOne('SELECT DATABASE() AS db, @@hostname AS host');
        $expectedDb = class_exists(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::class)
            ? \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::resolveDatabaseName()
            : (getenv('DB_NAME') ?: getenv('DB_DATABASE'));
        if (($identity['db'] ?? '') !== $expectedDb
            || !preg_match('/^(?:st04[ef]|st-twin)-mysql$/D', $identity['host'] ?? '')) {
            throw new RuntimeException('ISOLATED_GRADING_DB_IDENTITY_MISMATCH');
        }
    }

    public function actor(string $role): array
    {
        $name = 'g08_synthetic_' . $role . '_' . bin2hex(random_bytes(8));
        $password = bin2hex(random_bytes(24));
        execute("INSERT INTO users(username,password,full_name,email,role,is_active,is_deleted,account_status)
            VALUES(?,?,'SYNTHETIC G08 disposable actor',?,?,1,0,'active')",
            [$name, password_hash($password, PASSWORD_DEFAULT), $name . '@example.test', $role]);
        $actor = ['id' => lastId(), 'username' => $name, 'password' => $password];
        $this->users[] = $actor['id'];
        return $actor;
    }

    public function registration(int $student, int $supervisor, ?int $member = null, bool $historical = false): int
    {
        execute("INSERT INTO topics(title,description,type,lecturer_id,status,approval_status)
            VALUES('SYNTHETIC G08 topic','Disposable test content','thesis',?,'open','approved')", [$supervisor]);
        $topic = lastId(); $this->topics[] = $topic;
        $round = fetchOne('SELECT id FROM registration_rounds ORDER BY id LIMIT 1');
        if (!$round) throw new RuntimeException('ISOLATED_ROUND_FIXTURE_REQUIRED');
        execute('INSERT INTO topic_offerings(topic_id,round_id) VALUES(?,?)',[$topic,$round['id']]);
        execute("INSERT INTO registrations(student_id,topic_id,lecturer_id,round_id,status,outline_status,
            final_submission_status,post_defense_status,grading_status)
            VALUES(?,?,?,?,'approved','approved','approved','pending',?)",
            [$student,$topic,$supervisor,$round['id'],$historical ? 'finalized' : 'pending']);
        $reg = lastId(); $this->registrations[] = $reg;
        if ($member !== null) {
            $council = fetchOne('SELECT id FROM defense_councils WHERE round_id=? ORDER BY id LIMIT 1',[$round['id']]);
            if (!$council) throw new RuntimeException('ISOLATED_COUNCIL_FIXTURE_REQUIRED');
            execute("INSERT INTO defenses(registration_id,round_id,council_id,defense_date,location,status,dean_approval_status)
                VALUES(?,?,?,'2026-10-12 09:00:00','SYNTHETIC local council','scheduled','approved')",
                [$reg,$round['id'],$council['id']]);
            $def = lastId(); $this->defenses[] = $def;
            execute("INSERT INTO defense_council_members(defense_id,lecturer_id,council_role) VALUES(?,?,3)",[$def,$member]);
        }
        // Read-only legacy compatibility input, not a product-issued grade or school approval.
        if ($historical) execute("INSERT INTO grades(registration_id,type,final_score) VALUES(?,'thesis',7.50)",[$reg]);
        return $reg;
    }

    public function login(array $actor): string
    {
        $cookie = tempnam(sys_get_temp_dir(), 'g08_cookie_');
        if ($cookie === false) throw new RuntimeException('COOKIE_FIXTURE_UNAVAILABLE');
        chmod($cookie,0600); $this->cookies[]=$cookie;
        $r=self::request('/login.php',$cookie,['username'=>$actor['username'],'password'=>$actor['password']]);
        if ($r['status'] !== 302) throw new RuntimeException('SYNTHETIC_ACTOR_LOGIN_FAILED');
        return $cookie;
    }

    public static function request(string $path, ?string $cookie = null, ?array $post = null, ?string $base = null): array
    {
        $defaultBase = getenv('APP_URL') ?: 'http://127.0.0.1';
        $targets = $base !== null ? [$base] : array_values(array_unique([$defaultBase, 'http://127.0.0.1']));
        foreach ($targets as $targetBase) {
            $ch = curl_init($targetBase . $path);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 15,
            ]);
            if ($cookie !== null) {
                curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
                curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
            }
            if ($post !== null) {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
            }
            $raw = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $size = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            curl_close($ch);
            if (is_string($raw)) {
                return ['status' => $status, 'headers' => substr($raw, 0, $size), 'body' => substr($raw, $size)];
            }
        }
        throw new RuntimeException('LOCAL_HTTP_REQUEST_FAILED');
    }

    public function probe(string $operation, array $input): array
    {
        if($this->server===null){
            $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
            if($socket===false)throw new RuntimeException('TEST_HTTP_SOCKET_UNAVAILABLE');
            $address=stream_socket_get_name($socket,false);fclose($socket);
            $this->probeBase='http://'.$address;$this->probeToken=bin2hex(random_bytes(32));
            $env=getenv();$env['ST_G08_PROBE_TOKEN']=$this->probeToken;
            $log=tempnam(sys_get_temp_dir(),'g08_probe_');chmod($log,0600);$this->cookies[]=$log;
            $this->server=proc_open([PHP_BINARY,'-S',$address,__FILE__],[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,null,$env);
            if(!is_resource($this->server))throw new RuntimeException('TEST_HTTP_SERVER_UNAVAILABLE');
            fclose($pipes[0]);
            for($i=0;$i<50;$i++){ $socket=@stream_socket_client('tcp://'.$address,$errno,$error,0.05);
                if($socket!==false){fclose($socket);break;}usleep(20000);}
        }
        $r=self::request('/',null,['token'=>$this->probeToken,'operation'=>$operation,'input'=>json_encode($input,JSON_THROW_ON_ERROR)],$this->probeBase);
        $o=json_decode($r['body'],true,512,JSON_THROW_ON_ERROR);
        return $o+['http'=>$r['status']];
    }

    public function cleanup(): void
    {
        if(is_resource($this->server)){proc_terminate($this->server);proc_close($this->server);$this->server=null;}
        foreach($this->registrations as $id){
            foreach(['academic_assessment_records','research_achievements','grade_appeals','grades'] as $table)
                execute("DELETE FROM {$table} WHERE registration_id=?",[$id]);
        }
        foreach($this->defenses as $id){execute('DELETE FROM defense_council_members WHERE defense_id=?',[$id]);execute('DELETE FROM defenses WHERE id=?',[$id]);}
        foreach($this->registrations as $id)execute('DELETE FROM registrations WHERE id=?',[$id]);
        foreach($this->topics as $id){execute('DELETE FROM topic_offerings WHERE topic_id=?',[$id]);execute('DELETE FROM topics WHERE id=?',[$id]);}
        foreach($this->users as $id){
            execute('DELETE FROM audit_logs WHERE user_id=?',[$id]);
            execute('DELETE FROM users WHERE id=?',[$id]);
        }
        foreach($this->cookies as $path)if(is_file($path))unlink($path);
    }
}

// Only the private loopback PHP test server dispatches this harness. Apache cannot expose it.
if(PHP_SAPI!=='cli'){
    if(PHP_SAPI!=='cli-server' || ($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'
        || !is_string(getenv('ST_G08_PROBE_TOKEN')) || strlen(getenv('ST_G08_PROBE_TOKEN'))!==64
        || !hash_equals(getenv('ST_G08_PROBE_TOKEN'),(string)($_POST['token']??''))){
        http_response_code(404);exit;
    }
    try{
        UnifiedGradingTestFixture::environmentGuard();
        require_once __DIR__.'/../../config/db.php';
        $x=json_decode((string)($_POST['input']??''),true,512,JSON_THROW_ON_ERROR);
        $op=$_POST['operation']??'';
        $b=SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::class;
        $roles=$x['roles']??['lecturer'];$reg=(int)($x['reg']??0);$actor=(int)($x['actor']??0);
        // Unit/integration adapter only: real socket identity, private token, isolated DB guard.
        // Product authentication and CSRF remain covered by the Apache route suites.
        if (in_array($op, ['legacy_view','unified_view','controller_save'], true)) {
            if ($op === 'legacy_view' || $op === 'unified_view') {
                try {
                    if ($op === 'legacy_view') $b::assessmentView($reg,$actor,$roles);
                    else $b::unifiedGradingView($reg,$actor);
                    $out=['code'=>'VIEW_RETURNED'];
                }
                catch (DomainException $e) { $out=['code'=>$e->getMessage()]; }
            } else {
                $out=$b::unifiedGradingController()->save($actor,(string)($x['method']??'POST'),
                    ($x['csrf_valid']??false)===true,$x['post']??[]);
            }
            echo json_encode(['result'=>$out,'socket_peer'=>$_SERVER['REMOTE_ADDR']],JSON_THROW_ON_ERROR);
            exit;
        }
        $result=match($op){
            'action'=>$b::assessmentAction($reg,$actor,$roles,(string)$x['action'],$x['data']??[]),
            'finalize'=>$b::finalizeGrade($reg,$actor,$roles),
            'request_unlock'=>$b::requestGradeUnlock($reg,$actor,'SYNTHETIC pending policy request'),
            'approve_unlock'=>$b::approveGradeUnlock($reg,$actor,$roles,0,'SYNTHETIC pending policy request'),
            'resolve_appeal'=>$b::resolveGradeAppeal((int)$x['appeal'],$actor,$roles,'approved','SYNTHETIC denied approval'),
            default=>throw new RuntimeException('UNKNOWN_TEST_PROBE_OPERATION')
        };
        echo json_encode(['ok'=>$result->isSuccess(),'errors'=>[$result->getError()],'data'=>$result->getData(),
            'socket_peer'=>$_SERVER['REMOTE_ADDR']],JSON_THROW_ON_ERROR);
    }catch(Throwable $e){http_response_code(503);echo json_encode(['exception'=>$e->getMessage()],JSON_THROW_ON_ERROR);}
    exit;
}
