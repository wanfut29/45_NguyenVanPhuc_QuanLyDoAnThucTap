<?php

declare(strict_types=1);

/**
 * test_m72a_presentation_boundaries.php
 * 
 * M7.2A: Legacy Presentation & HTTP Surface Cleanup Test Suite
 * 
 * Verifies:
 * 1. Canonical Bridge delegation in key refactored presentation endpoints.
 * 2. Dean batch approval preserves TopicBridge, CSRF, and Dean Approval Token terminology (no raw SQL).
 * 3. Dead / Mock routes remain strictly HTTP-denied (404 Not Found).
 * 4. Security ordering contract (auth -> role -> CSRF -> authorization -> bridge).
 * 5. Inventory accounting of residual presentation mutations and BLOCKED-BY-M7.2B annotations.
 */

$passed = 0;
$failed = 0;
$total = 0;

function it(string $description, callable $fn): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $fn();
        echo "  [PASS] {$description}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$description}: " . $e->getMessage() . "\n";
        $failed++;
    }
}

function assertTrue(bool $cond, string $msg = 'Expected true'): void
{
    if (!$cond) throw new \RuntimeException($msg);
}

function assertFalse(bool $cond, string $msg = 'Expected false'): void
{
    if ($cond) throw new \RuntimeException($msg);
}


/** W03-E v3: actual local HTTP sessions and real SQL; no target doubles. */
function m72GradingState(int $registration): array
{
    return [
        'registration' => fetchOne('SELECT * FROM registrations WHERE id=?', [$registration]),
        'grades' => fetchAll('SELECT * FROM grades WHERE registration_id=? ORDER BY id', [$registration]),
        'ledger' => fetchAll('SELECT * FROM academic_assessment_records WHERE registration_id=? ORDER BY id', [$registration]),
    ];
}

function m72FormFields(string $html): array
{
    $dom = new DOMDocument();
    $old = libxml_use_internal_errors(true);
    try { assertTrue($dom->loadHTML($html), 'Actual HTTP form must parse'); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($old); }
    $xpath = new DOMXPath($dom);
    $form = $xpath->query('//form[@action="save_grading.php"]')->item(0);
    assertTrue($form instanceof DOMElement && strtolower($form->getAttribute('method')) === 'post', 'Actual form posts to the registered save route');
    $fields = [];
    foreach ($xpath->query('.//input[@name]', $form) as $input) $fields[$input->getAttribute('name')] = $input->getAttribute('value');
    foreach (['reg_id','action','binding','record_version','request_key','csrf_token'] as $field)
        assertTrue(isset($fields[$field]) && $fields[$field] !== '', 'Actual form supplies '.$field);
    return $fields;
}

function m72JsonResponse(array $response, int $status, string $code): array
{
    $json = json_decode($response['body'], true, 512, JSON_THROW_ON_ERROR);
    assertTrue($response['status'] === $status && ($json['code'] ?? null) === $code, 'Observed HTTP '.$response['status'].' / '.($json['code'] ?? 'NO_CODE').'; expected '.$status.' / '.$code);
    echo '    runtime HTTP '.$response['status'].' '.$code.PHP_EOL;
    return $json;
}

function m72GradingRuntime(string $baseDir): void
{
    global $failed;
    $fixture = null; $actors = []; $started = false;
    $step = static function (string $label, callable $operation) use (&$started): void {
        global $failed;
        $started = true; $before = $failed;
        it($label, $operation);
        if ($failed !== $before) throw new RuntimeException('W03E_RUNTIME_CASE_FAILED');
    };
    try {
        require_once $baseDir.'/tests/fixtures/unified_grading_test_fixture.php';
        UnifiedGradingTestFixture::environmentGuard(); // Before opening any SQL connection.
        require_once $baseDir.'/config/db.php';
        $fixture = new UnifiedGradingTestFixture();
        $owner = $fixture->actor('lecturer'); $actors[] = $owner['id'];
        $foreign = $fixture->actor('lecturer'); $actors[] = $foreign['id'];
        $student = $fixture->actor('student'); $actors[] = $student['id'];
        $reg = $fixture->registration($student['id'], $owner['id']);
        $academicBefore = m72GradingState($reg);
        $ownerCookie = $fixture->login($owner);
        $foreignCookie = $fixture->login($foreign);
        $request = static fn(?string $cookie, ?array $post = null): array => UnifiedGradingTestFixture::request('/lecturer/save_grading.php', $cookie, $post);
        $form = []; $payload = []; $save = [];
        $step('PRES-04-01: anonymous real route denies401 without writes', function () use ($request,$reg) {
            $before=m72GradingState($reg);
            m72JsonResponse($request(null, ['reg_id'=>$reg]),401,'AUTH_REQUIRED');
            assertTrue(m72GradingState($reg)===$before,'Anonymous request cannot write academic data');
        });
        $step('PRES-04-02: authenticated GET executes real draft form with binding/version/CSRF', function () use ($reg,$ownerCookie,&$form,&$payload) {
            $r=UnifiedGradingTestFixture::request('/lecturer/grading_form.php?reg_id='.$reg,$ownerCookie);
            assertTrue($r['status']===200,'Assigned actor reads actual form');
            $form=m72FormFields($r['body']);
            assertTrue((int)$form['reg_id']===$reg && (int)$form['record_version']===0 && preg_match('/^[a-f0-9]{64}$/D',$form['binding'])===1,'Server-derived object binding and initial version');
            assertTrue(str_contains($r['body'],'POLICY_APPROVED') && str_contains($r['body'],'QD369-BM25-2025-04-03'),'Rendered response shows active QĐ 369 policy before scoring');
            $payload=$form+['remark'=>'SYNTHETIC W03E runtime private draft','evidence_refs'=>'SYNTHETIC-W03E-REFERENCE'];
        });
        $step('PRES-04-03: authenticated GET save returns405 with no writes', function () use ($request,$ownerCookie,$reg) {
            $before=m72GradingState($reg);
            m72JsonResponse($request($ownerCookie),405,'METHOD_NOT_ALLOWED');
            assertTrue(m72GradingState($reg)===$before,'GET does not mutate');
        });
        $step('PRES-04-04: invalid CSRF returns403 and persists denial audit only', function () use ($request,$ownerCookie,&$payload,$reg,$owner) {
            $before=m72GradingState($reg);
            $n=(int)fetchOne("SELECT COUNT(*) AS n FROM audit_logs WHERE user_id=? AND entity_id=? AND action='GRADING_DENIED'",[$owner['id'],$reg])['n'];
            m72JsonResponse($request($ownerCookie,array_replace($payload,['csrf_token'=>'invalid'])),403,'CSRF_INVALID');
            assertTrue(m72GradingState($reg)===$before,'CSRF denial leaves academic data unchanged');
            assertTrue((int)fetchOne("SELECT COUNT(*) AS n FROM audit_logs WHERE user_id=? AND entity_id=? AND action='GRADING_DENIED'",[$owner['id'],$reg])['n']===$n+1,'One persisted denial audit');
        });
        $step('PRES-04-05: unsupported score DTO returns422 UNKNOWN_FIELD without writes', function () use ($request,$ownerCookie,&$payload,$reg) {
            $before=m72GradingState($reg);
            m72JsonResponse($request($ownerCookie,$payload+['score'=>9]),422,'UNKNOWN_FIELD');
            assertTrue(m72GradingState($reg)===$before,'Legacy numeric DTO cannot write');
        });
        $step('PRES-04-06: valid neutral DTO outside assignment returns403 and no private data', function () use ($request,$foreignCookie,&$payload,$reg,$foreign) {
            $page=UnifiedGradingTestFixture::request('/lecturer/students.php',$foreignCookie);
            assertTrue($page['status']===200 && preg_match('/name="csrf_token"[^>]*value="([^"]+)"/',$page['body'],$match)===1,'Foreign lecturer obtains own real session CSRF');
            $before=m72GradingState($reg);
            $r=$request($foreignCookie,array_replace($payload,['csrf_token'=>html_entity_decode($match[1],ENT_QUOTES)]));
            m72JsonResponse($r,403,'OBJECT_SCOPE_DENIED');
            assertTrue(m72GradingState($reg)===$before && !str_contains($r['body'],'runtime private draft'),'No academic write/private comment leak');
            $audit=fetchOne("SELECT new_value FROM audit_logs WHERE user_id=? AND entity_id=? AND action='GRADING_DENIED' ORDER BY id DESC LIMIT 1",[$foreign['id'],$reg]);
            assertTrue($audit!==null && (json_decode($audit['new_value'],true)['code']??null)==='OBJECT_SCOPE_DENIED','Scope denial persisted');
        });
        $step('PRES-04-07: real POST persists only actor-scoped neutral draft with total=null', function () use ($request,$ownerCookie,&$payload,&$save,$reg,$owner) {
            $save=m72JsonResponse($request($ownerCookie,$payload),200,'DRAFT_SAVED');
            $rows=fetchAll("SELECT * FROM academic_assessment_records WHERE registration_id=? AND actor_id=? AND kind='UNIFIED_DRAFT' ORDER BY id",[$reg,$owner['id']]);
            assertTrue(count($rows)===1 && (int)$rows[0]['version']===1,'Exactly one owner revision persisted');
            $content=json_decode($rows[0]['content'],true,512,JSON_THROW_ON_ERROR);
            assertTrue(array_key_exists('total',$content) && $content['total']===null && array_key_exists('total',$save) && $save['total']===null,'SQL and HTTP totals are explicitly null');
            assertTrue($content['workflow_state']==='DRAFT' && $content['policy']['status']==='POLICY_APPROVED' && $content['draft']['remark']===$payload['remark'],'Stored draft matches actual request and QĐ 369 approved policy');
        });
        $step('PRES-04-08: exactly one saved audit matches persisted actor/object/revision', function () use ($reg,$owner,&$save) {
            $rows=fetchAll("SELECT * FROM audit_logs WHERE user_id=? AND entity_id=? AND entity_type='unified_grading' AND action='GRADING_DRAFT_SAVED'",[$owner['id'],$reg]);
            assertTrue(count($rows)===1,'Exactly one persisted save event');
            $metadata=json_decode($rows[0]['new_value'],true,512,JSON_THROW_ON_ERROR);
            assertTrue($metadata['record_version']===$save['record_version'] && filter_var($rows[0]['ip_address'],FILTER_VALIDATE_IP)!==false,'Audit revision and socket peer valid');
        });
        $step('PRES-04-09: replay returns same revision with no append or duplicate audit', function () use ($request,$ownerCookie,&$payload,&$save,$reg,$owner) {
            $before=m72GradingState($reg);
            $r=m72JsonResponse($request($ownerCookie,$payload),200,'IDEMPOTENT_REPLAY');
            assertTrue($r['record_version']===$save['record_version'] && m72GradingState($reg)===$before,'Replay is immutable');
            assertTrue((int)fetchOne("SELECT COUNT(*) AS n FROM audit_logs WHERE user_id=? AND entity_id=? AND action='GRADING_DRAFT_SAVED'",[$owner['id'],$reg])['n']===1,'Replay does not duplicate save audit');
        });
        $step('PRES-04-10: fresh key with stale version returns409 without append', function () use ($request,$ownerCookie,&$payload,$reg) {
            $before=m72GradingState($reg);
            m72JsonResponse($request($ownerCookie,array_replace($payload,['request_key'=>bin2hex(random_bytes(16))])),409,'VERSION_CONFLICT');
            assertTrue(m72GradingState($reg)===$before,'Stale request does not append');
        });
        $step('PRES-04-11: premature official finalize without QĐ 369 scores denies 422 without academic writes', function () use ($request,$ownerCookie,&$payload,$reg) {
            $before=m72GradingState($reg);
            m72JsonResponse($request($ownerCookie,array_replace($payload,['action'=>'finalize'])),422,'SCORE_REQUIRED_BEFORE_FINALIZE');
            m72JsonResponse($request($ownerCookie,array_replace($payload,['action'=>'publish'])),422,'UNSUPPORTED_ACTION');
            assertTrue(m72GradingState($reg)===$before,'Premature official actions cannot mutate academic data');
        });
        $step('PRES-04-12: real controller/repository rolls back append when mandatory audit fails', function () use ($reg,$owner,$ownerCookie,&$payload) {
            $page=UnifiedGradingTestFixture::request('/lecturer/grading_form.php?reg_id='.$reg,$ownerCookie);
            assertTrue($page['status']===200,'Refresh actual server version');
            $input=m72FormFields($page['body'])+['remark'=>'SYNTHETIC rollback must not persist','evidence_refs'=>''];
            $input['request_key']=bin2hex(random_bytes(16));
            $db=SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            assertFalse($db->inTransaction(),'No caller transaction');
            $before=m72GradingState($reg);
            $audits=fetchAll('SELECT * FROM audit_logs WHERE user_id=? AND entity_id=? ORDER BY id',[$owner['id'],$reg]);
            $hadPeer=array_key_exists('REMOTE_ADDR',$_SERVER);$peer=$_SERVER['REMOTE_ADDR']??null;$error=null;
            try{
                unset($_SERVER['REMOTE_ADDR']); // Real audit precondition failure, not a fake repository.
                SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::unifiedGradingController()->save($owner['id'],'POST',true,$input);
            }catch(DomainException $e){$error=$e->getMessage();}
            finally{if($hadPeer)$_SERVER['REMOTE_ADDR']=$peer;else unset($_SERVER['REMOTE_ADDR']);}
            assertTrue($error==='AUDIT_IP_UNAVAILABLE','Mandatory audit failure propagated');
            assertFalse($db->inTransaction(),'Failed transaction ended');
            assertTrue(m72GradingState($reg)===$before && fetchAll('SELECT * FROM audit_logs WHERE user_id=? AND entity_id=? ORDER BY id',[$owner['id'],$reg])===$audits,'Actual append and audit completely rolled back');
        });
        $step('PRES-04-13: grade and registration remain unchanged after all draft/denial requests', function () use ($reg,$academicBefore) {
            $after=m72GradingState($reg);
            assertTrue($after['registration']===$academicBefore['registration'] && $after['grades']===$academicBefore['grades'],'No official grade or registration mutation');
        });
    } catch (Throwable $e) {
        if (!$started || $e->getMessage()!=='W03E_RUNTIME_CASE_FAILED')
            it('PRES-04-ENV: real isolated runtime is mandatory', static function () use ($e): void { throw $e; });
    } finally {
        if($fixture!==null){
            foreach($actors as $actor) execute('DELETE FROM audit_logs WHERE user_id=?',[$actor]);
            $fixture->cleanup();
        }
    }
}

echo "============================================================\n";
echo "   SMART-THESIS: M7.2A PRESENTATION BOUNDARIES TEST SUITE   \n";
echo "============================================================\n\n";

$baseDir = dirname(__DIR__);

// ── SUITE 1: Canonical Bridge Delegation ───────────────────────
echo "--- SUITE 1: Canonical Bridge Delegation in Presentation ---\n";

it("PRES-01: admin/topics.php delegates add and soft-delete to TopicBridge", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/admin/topics.php');
    assertTrue(
        str_contains($code, 'TopicBridge::createTopic'),
        "admin/topics.php must delegate topic creation to TopicBridge::createTopic"
    );
    assertTrue(
        str_contains($code, 'TopicBridge::softDeleteTopic'),
        "admin/topics.php must delegate topic deletion to TopicBridge::softDeleteTopic"
    );
    assertFalse(
        str_contains($code, 'INSERT INTO topics (title, description, max_slots'),
        "admin/topics.php must not contain raw INSERT into topics"
    );
});

it("PRES-02: api/manage_rounds.php delegates toggle_status and duplicate to AcademicBridge", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/api/manage_rounds.php');
    assertTrue(
        str_contains($code, 'AcademicBridge::closeRound') && str_contains($code, 'AcademicBridge::openRound'),
        "api/manage_rounds.php must delegate status toggling to AcademicBridge"
    );
    assertTrue(
        str_contains($code, 'AcademicBridge::saveRound'),
        "api/manage_rounds.php must delegate round duplication to AcademicBridge::saveRound"
    );
});

it("PRES-03: student/submissions.php delegates traditional weekly reports to SubmissionBridge", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/student/submissions.php');
    assertTrue(
        str_contains($code, 'SubmissionBridge::submitWeeklyReport'),
        "student/submissions.php must delegate traditional reports to SubmissionBridge::submitWeeklyReport"
    );
});

m72GradingRuntime($baseDir);

it("PRES-05: lecturer and admin unlock requests delegate to EvaluationBridge", function () use ($baseDir) {
    $codeAdmin = file_get_contents($baseDir . '/admin/unlock_requests.php');
    $codeReq = file_get_contents($baseDir . '/lecturer/request_unlock.php');
    $codeApp = file_get_contents($baseDir . '/lecturer/approve_unlock.php');
    assertTrue(str_contains($codeAdmin, 'EvaluationBridge::approveGradeUnlock'), "admin/unlock_requests must use EvaluationBridge");
    assertTrue(str_contains($codeReq, 'EvaluationBridge::requestGradeUnlock'), "lecturer/request_unlock must use EvaluationBridge");
    assertTrue(str_contains($codeApp, 'EvaluationBridge::approveGradeUnlock'), "lecturer/approve_unlock must use EvaluationBridge");
});

it("PRES-06: student/internship-final-submission.php delegates final submission to SubmissionBridge", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/student/internship-final-submission.php');
    assertTrue(
        str_contains($code, 'SubmissionBridge::submitInternshipFinal'),
        "student/internship-final-submission.php must delegate to SubmissionBridge::submitInternshipFinal"
    );
    assertFalse(
        str_contains($code, 'INSERT INTO submissions'),
        "student/internship-final-submission.php must not contain raw INSERT into submissions"
    );
    assertFalse(
        str_contains($code, "UPDATE enterprise_internships SET status = 'completed'"),
        "student/internship-final-submission.php must not contain raw UPDATE on enterprise_internships"
    );
});

// ── SUITE 2: Dean Batch Regression & Terminology ───────────────
echo "\n--- SUITE 2: Dean Batch Regression & Terminology ---\n";

it("DEAN-01: api/dean/batch_approve.php preserves TopicBridge & DefenseBridge delegation", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/api/dean/batch_approve.php');
    assertTrue(str_contains($code, 'TopicBridge::approveTopic'), "Must delegate topic approval to TopicBridge");
    assertTrue(str_contains($code, 'DefenseBridge::approveDefenseResolution'), "Must delegate council approval to DefenseBridge");
    assertFalse(str_contains($code, 'UPDATE topics SET approval_status'), "Must NOT contain raw UPDATE on topics");
});

it("DEAN-02: api/dean/batch_approve.php enforces CSRF and role check", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/api/dean/batch_approve.php');
    assertTrue(str_contains($code, 'CsrfManager::validateToken'), "Must validate CSRF token");
    assertTrue(str_contains($code, "currentRole() !== 'dean'"), "Must enforce dean role check");
});

it("DEAN-03: Codebase preserves Dean Approval Token terminology without calling it blockchain/digital signature", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/api/dean/batch_approve.php');
    assertFalse(stripos($code, 'blockchain') !== false, "Must not mention blockchain");
    assertFalse(stripos($code, 'digital signature') !== false, "Dean approval token is not a cryptographic digital signature");
});

// ── SUITE 3: Dead / Mock Route HTTP Isolation ──────────────────
echo "\n--- SUITE 3: Dead & Mock Route HTTP Isolation ---\n";

$deadRoutes = [
    'api/b2b/approve_internship.php',
    'api/ip/certify_tsa.php',
    'save_document.php',
    'ajax/mentor_verify_log.php',
    'ajax/request_change_unit.php',
    'ajax/upload_seal.php',
    'api/ai_suggest_bench.php',
    'api/bench_endpoint.php'
];

foreach ($deadRoutes as $idx => $route) {
    $num = sprintf("%02d", $idx + 1);
    it("DEAD-{$num}: {$route} is strictly HTTP-isolated (returns 404 under non-CLI)", function () use ($baseDir, $route) {
        $fullPath = $baseDir . '/' . $route;
        assertTrue(file_exists($fullPath), "Dead route file {$route} must exist for category integrity");
        $code = file_get_contents($fullPath);
        $isIsolated = (str_contains($code, "http_response_code(404)") || str_contains($code, "HTTP/1.1 404") || str_contains($code, "HTTP/1.0 404"))
            && str_contains($code, "PHP_SAPI !== 'cli'");
        assertTrue($isIsolated, "{$route} must return 404 when PHP_SAPI !== 'cli'");
    });
}

// ── SUITE 4: Security Ordering Contract in Presentation ────────
echo "\n--- SUITE 4: Security Ordering Contract in Presentation ---\n";

it("SEC-ORDER-01: admin/topics.php enforces auth and CSRF before mutations", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/admin/topics.php');
    $authPos = strpos($code, 'checkRoles(');
    $csrfPos = strpos($code, 'CsrfManager::validateToken');
    $mutPos  = strpos($code, 'TopicBridge::createTopic');
    assertTrue($authPos !== false && $csrfPos !== false && $mutPos !== false, "All guards must exist");
    assertTrue($authPos < $csrfPos, "Role check must precede CSRF validation");
    assertTrue($csrfPos < $mutPos, "CSRF validation must precede mutation");
});

it("SEC-ORDER-02: api/manage_rounds.php enforces auth and CSRF before mutations", function () use ($baseDir) {
    $code = file_get_contents($baseDir . '/api/manage_rounds.php');
    $authPos = strpos($code, 'hasRole(');
    $csrfPos = strpos($code, 'CsrfManager::validateToken');
    $mutPos  = strpos($code, 'AcademicBridge::closeRound');
    assertTrue($authPos !== false && $csrfPos !== false && $mutPos !== false, "All guards must exist");
    assertTrue($authPos < $csrfPos, "Role check must precede CSRF validation");
    assertTrue($csrfPos < $mutPos, "CSRF validation must precede mutation");
});

// ── SUITE 5: Residual Mutation Accounting & BLOCKED-BY-M7.2B ───
echo "\n--- SUITE 5: Residual Mutation Accounting & BLOCKED-BY-M7.2B Annotations ---\n";

it("ACCOUNT-01: Residual presentation mutations have explicit BLOCKED-BY-M7.2B annotations or blocked category tracking", function () use ($baseDir) {
    $codeTopics = file_get_contents($baseDir . '/admin/topics.php');
    $codeRounds = file_get_contents($baseDir . '/api/manage_rounds.php');
    assertTrue(str_contains($codeTopics, 'BLOCKED-BY-M7.2B'), "admin/topics.php must document BLOCKED-BY-M7.2B for edit");
    assertTrue(str_contains($codeRounds, 'BLOCKED-BY-M7.2B'), "api/manage_rounds.php must document BLOCKED-BY-M7.2B for delete");
});

echo "\n============================================================\n";
echo "   RESULTS: {$passed}/{$total} passed, {$failed} failed\n";
echo "============================================================\n";

if ($failed > 0) exit(1);
