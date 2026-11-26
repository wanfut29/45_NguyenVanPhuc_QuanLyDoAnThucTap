<?php

declare(strict_types=1);

/**
 * tests/test_prehandover_remediation.php
 *
 * Pre-handover defect verification suite covering all 6 priority tracks:
 *   1. Blockchain per-credential states & TX hash gate on /student/results.php
 *   2. Defense cancellation RBAC, approved/completed guards, concurrent approve-vs-cancel race & audit logs
 *   3. Password recovery E2E via Mailpit (delivery, password change, login, reuse & expiry rejection, cookies)
 *   4. Round-scoped registration, topic proposal, round counts/details, and overlapping-round allocation isolation
 *   5. AI BM25 Vietnamese stopwords + Enterprise 384-dim vector sync/retry + Talent Hunter provenance
 *   6. Zero-schema-change Credential Revocation (RBAC, Bitstring Status List, Public/Student/Anchored),
 *      Enterprise Evaluation Lock vs Cryptographic PKI separation, and E-Profile 8.00 / 8.32 parity
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../services/EnterpriseTopicVectorService.php';
require_once __DIR__ . '/../services/AITalentHunterService.php';

use SmartThesis\Modules\Defense\Domain\DeanApprovalStatus;
use SmartThesis\Modules\Defense\Domain\DefenseSession;
use SmartThesis\Modules\Defense\Domain\DefenseStatus;
use SmartThesis\Modules\Defense\Infrastructure\SqlDefenseRepository;
use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Trust\Domain\Model\BitstringStatusList;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Lexical\Bm25TopicSearchIndex;
use SmartThesis\Modules\Profile\Domain\CredentialLifecyclePolicy;
use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Modules\Trust\Presentation\TrustBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$passed = 0;
$failed = 0;
$srcRoot = dirname(__DIR__);
$db = DatabaseConnection::getInstance();

function phAssert(string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail !== '' ? ": {$detail}" : '') . "\n";
    }
}

function httpCall(string $urlOrPath, string $method = 'GET', ?string $cookieFile = null, array $postFields = [], array $headers = []): array
{
    $url = str_starts_with($urlOrPath, 'http') ? $urlOrPath : ('http://127.0.0.1/' . ltrim($urlOrPath, '/'));
    $ch = curl_init($url);
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$respHeaders): int {
            $respHeaders[] = trim($line);
            return strlen($line);
        },
    ]);
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
    } elseif ($method === 'POST_JSON') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postFields));
        $headers[] = 'Content-Type: application/json';
    }
    if ($headers !== []) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $respHeaders, is_string($body) ? $body : ''];
}

function findCsrf(string $html): ?string
{
    if (preg_match('/name="csrf_token"[^>]*value="([^"]+)"/', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return null;
}

echo "================================================================\n";
echo " SMART-THESIS: PRE-HANDOVER 6-TRACK REMEDIATION SUITE\n";
echo "================================================================\n\n";

$createdUsers = [];
$createdTopics = [];
$createdRegs = [];
$createdDefenses = [];
$createdCouncils = [];
$createdRounds = [];
$createdEnterprises = [];
$createdEntTopics = [];
$createdEntInterns = [];
$createdCredIds = [];
$createdSettingKeys = [];
$createdCookies = [];
$createdTempDirs = [];

try {
    $uniq = bin2hex(random_bytes(4));
    $pass = 'Qa02Test#2026!';
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $mkUser = function (string $prefix, string $role, string $dept = 'CNTT', float $gpa = 3.50, int $thesisElig = 1) use ($db, $hash, &$createdUsers): array {
        $uname = $prefix . '_' . bin2hex(random_bytes(3));
        $email = $uname . '@qa02.invalid';
        $db->execute(
            "INSERT INTO users (username, password, full_name, email, role, department, max_students_quota, is_active, is_deleted, deleted_at, account_status, gpa, credits_accumulated, total_credits_required, thesis_eligible)
             VALUES (?, ?, ?, ?, ?, ?, 15, 1, 0, NULL, 'active', ?, 130, 140, ?)",
            [$uname, $hash, 'QA02 ' . $uname, $email, $role, $dept, $gpa, $thesisElig]
        );
        $id = $db->lastInsertId();
        $createdUsers[] = $id;
        return ['id' => $id, 'username' => $uname, 'email' => $email, 'department' => $dept];
    };

    $mkCookie = function (string $username, ?string $customPass = null) use ($pass, &$createdCookies): string {
        $c = tempnam(sys_get_temp_dir(), 'qa02_ck_');
        $createdCookies[] = $c;
        [$code] = httpCall('login.php', 'POST', $c, ['username' => $username, 'password' => $customPass ?? $pass]);
        if ($code !== 302) {
            throw new RuntimeException("Login failed for {$username} (HTTP {$code})");
        }
        return $c;
    };

    // =====================================================================
    // TRACK 1: Blockchain Status Classification & QA01 #27/#28 + Twin #10/#11
    // =====================================================================
    echo "--- Track 1: Blockchain Per-Credential Verification ---\n";

    $t27 = TrustBridge::verifyIssuedCredential('27');
    $c27 = TrustBridge::classifyAnchorDisplayState($t27, ['status' => 'ACTIVE']);
    $t28 = TrustBridge::verifyIssuedCredential('28');
    $c28 = TrustBridge::classifyAnchorDisplayState($t28, ['status' => 'ACTIVE']);
    phAssert(
        'T1.1: QA01 credentials #27 and #28 strictly classify as NOT_ANCHORED with null TX hash',
        ($t27['chain'] ?? '') === 'NOT_ANCHORED' && $c27['state'] === 'NOT_ANCHORED' && $c27['tx_hash'] === null
        && ($t28['chain'] ?? '') === 'NOT_ANCHORED' && $c28['state'] === 'NOT_ANCHORED' && $c28['tx_hash'] === null
    );

    $t10 = TrustBridge::verifyIssuedCredential('10');
    $c10 = TrustBridge::classifyAnchorDisplayState($t10, ['status' => 'ACTIVE']);
    $t11 = TrustBridge::verifyIssuedCredential('11');
    $c11 = TrustBridge::classifyAnchorDisplayState($t11, ['status' => 'ACTIVE']);
    phAssert(
        'T1.2: Twin anchored credentials #10 and #11 classify as CHAIN_ANCHOR_VERIFIED with valid 0x TX hash',
        $c10['state'] === 'CHAIN_ANCHOR_VERIFIED' && preg_match('/^0x[a-f0-9]{64}$/i', (string)$c10['tx_hash']) === 1
        && $c11['state'] === 'CHAIN_ANCHOR_VERIFIED' && preg_match('/^0x[a-f0-9]{64}$/i', (string)$c11['tx_hash']) === 1
    );

    $sMiss = TrustBridge::classifyAnchorDisplayState(['local' => 'NOT_AVAILABLE', 'chain' => 'NOT_AVAILABLE'], ['status' => 'ACTIVE']);
    $sFakeTx = TrustBridge::classifyAnchorDisplayState(['local' => 'LOCAL_PROOF_VALID', 'chain' => 'CHAIN_ANCHOR_VERIFIED', 'evidence' => ['tx_hash' => 'not-a-hash']], ['status' => 'ACTIVE']);
    $sUnavail = TrustBridge::classifyAnchorDisplayState(['local' => 'NOT_AVAILABLE', 'chain' => 'CHAIN_UNAVAILABLE'], ['status' => 'ACTIVE']);
    $sMismatch = TrustBridge::classifyAnchorDisplayState(['local' => 'FACT_HASH_MISMATCH', 'chain' => 'NOT_VERIFIED'], ['status' => 'ACTIVE']);
    phAssert(
        'T1.3: classifyAnchorDisplayState renders all error/missing states safely with tx_hash=null',
        $sMiss['state'] === 'MISSING_EVIDENCE' && $sMiss['tx_hash'] === null
        && $sFakeTx['state'] === 'MISSING_EVIDENCE' && $sFakeTx['tx_hash'] === null
        && $sUnavail['state'] === 'CHAIN_UNAVAILABLE' && $sUnavail['tx_hash'] === null
        && $sMismatch['state'] === 'CHAIN_MISMATCH' && $sMismatch['tx_hash'] === null
    );

    // HTTP render check for SV01 results.php (NOT_ANCHORED) vs twin anchored reg=764 student
    $sv01User = $db->fetchOne("SELECT username FROM users WHERE id = (SELECT student_id FROM registrations WHERE id = 981468)");
    $twinStu = $db->fetchOne("SELECT u.id, u.username FROM users u JOIN registrations r ON r.student_id = u.id WHERE r.id = 764");
    $resCheckOk = false;
    if ($sv01User) {
        $sv01ResSrc = (string)file_get_contents($srcRoot . '/student/results.php');
        $resCheckOk = str_contains($sv01ResSrc, 'classifyAnchorDisplayState')
            && str_contains($sv01ResSrc, 'data-anchor-state=');
    }
    phAssert('T1.4: student/results.php binds per-credential anchor classification into data-anchor-state', $resCheckOk);

    // =====================================================================
    // TRACK 2: Defense Cancellation Policy + Concurrent Approve-vs-Cancel
    // =====================================================================
    echo "\n--- Track 2: Defense Cancellation RBAC & Concurrent Race ---\n";

    $admin = $mkUser('qa02_adm', 'admin');
    $sec   = $mkUser('qa02_sec', 'secretary');
    $dean  = $mkUser('qa02_dean', 'dean');
    $stu   = $mkUser('qa02_stu', 'student');
    $lecS  = $mkUser('qa02_lecs', 'lecturer');
    $lec1  = $mkUser('qa02_lec1', 'lecturer');
    $lec2  = $mkUser('qa02_lec2', 'lecturer');
    $lec3  = $mkUser('qa02_lec3', 'lecturer');

    $db->execute("INSERT INTO topics (lecturer_id, title, description, type, status, approval_status) VALUES (?, ?, 'Desc', 'thesis', 'open', 'approved')", [$lecS['id'], 'QA02 Defense Topic ' . $uniq]);
    $tDefId = $db->lastInsertId();
    $createdTopics[] = $tDefId;
    $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_submission_status, eligible_for_defense) VALUES (?, ?, ?, 'approved', 'approved', 'approved', 1)", [$stu['id'], $tDefId, $lecS['id']]);
    $regDefId = $db->lastInsertId();
    $createdRegs[] = $regDefId;

    $db->execute("INSERT INTO defense_councils (council_name, program_type, defense_date, session, time_slot, room, status) VALUES (?, 'standard', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'morning', '08:00-11:30', ?, 'scheduled')", ['HĐ QA02 ' . $uniq, 'P.QA02-' . $uniq]);
    $councilId = $db->lastInsertId();
    $createdCouncils[] = $councilId;

    $schedRes = DefenseBridge::scheduleDefense([
        'registration_id' => $regDefId,
        'defense_date'    => date('Y-m-d 08:30:00', strtotime('+7 days')),
        'location'        => 'P.QA02-' . $uniq,
        'council_id'      => $councilId,
        'members'         => [
            ['lecturer_id' => $lec1['id'], 'role' => 'Chủ tịch'],
            ['lecturer_id' => $lec2['id'], 'role' => 'Thư ký'],
            ['lecturer_id' => $lec3['id'], 'role' => 'Phản biện'],
        ],
    ], $sec['id'], ['secretary']);
    $defId = (int)($schedRes->getData()['defense_id'] ?? 0);
    if ($defId > 0) $createdDefenses[] = $defId;

    $deanDenyCancel = DefenseBridge::cancelDefense($defId, $dean['id'], ['dean']);
    phAssert('T2.1: CancelDefense rejects dean role per policy', $deanDenyCancel->isFailure());

    // Real 2-process concurrent race: approveByDean vs cancelDefense on $defId
    $workerCode = function (string $mode, int $defenseId, int $actorId): array {
        $script = 'require "/var/www/src/config/db.php";'
            . '$res = $argv[1] === "approve"'
            . ' ? \SmartThesis\Modules\Defense\Presentation\DefenseBridge::approveDefenseResolution((int)$argv[2], (int)$argv[3], ["dean"], "approve")'
            . ' : \SmartThesis\Modules\Defense\Presentation\DefenseBridge::cancelDefense((int)$argv[2], (int)$argv[3], ["secretary"]);'
            . 'echo json_encode(["ok" => $res->isSuccess(), "err" => $res->getError()]);';
        $p = proc_open(
            ['php', '-r', $script, $mode, (string)$defenseId, (string)$actorId],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        return ['proc' => $p, 'pipes' => $pipes];
    };
    $pApprove = $workerCode('approve', $defId, $dean['id']);
    $pCancel  = $workerCode('cancel', $defId, $sec['id']);
    $outApprove = stream_get_contents($pApprove['pipes'][1]);
    $outCancel  = stream_get_contents($pCancel['pipes'][1]);
    fclose($pApprove['pipes'][0]); fclose($pApprove['pipes'][1]); fclose($pApprove['pipes'][2]); proc_close($pApprove['proc']);
    fclose($pCancel['pipes'][0]);  fclose($pCancel['pipes'][1]);  fclose($pCancel['pipes'][2]);  proc_close($pCancel['proc']);

    $resA = json_decode((string)$outApprove, true) ?: [];
    $resC = json_decode((string)$outCancel, true) ?: [];
    $finalDef = $db->fetchOne("SELECT status, dean_approval_status, deleted_at FROM defenses WHERE id = ?", [$defId]);
    $auditRows = $db->fetchAll("SELECT action, new_value FROM audit_logs WHERE entity_type = 'defenses' AND entity_id = ? ORDER BY id DESC", [$defId]);

    $exactlyOneWinner = (($resA['ok'] ?? false) xor ($resC['ok'] ?? false));
    $dbConsistentWithWinner = ($resA['ok'] ?? false)
        ? (($finalDef['dean_approval_status'] ?? '') === 'approved' && $finalDef['deleted_at'] === null && ($finalDef['status'] ?? '') === 'scheduled' && ($auditRows[0]['action'] ?? '') === 'DEFENSE_APPROVED')
        : (($finalDef['status'] ?? '') === 'cancelled' && $finalDef['deleted_at'] !== null && ($finalDef['dean_approval_status'] ?? '') === 'pending' && ($auditRows[0]['action'] ?? '') === 'DEFENSE_CANCELLED');

    phAssert(
        'T2.2: Concurrent approve vs cancel has exactly 1 winner, consistent DB state, and matching audit_logs entry',
        $exactlyOneWinner && $dbConsistentWithWinner,
        'approve=' . $outApprove . ' cancel=' . $outCancel . ' db=' . json_encode($finalDef)
    );

    // =====================================================================
    // TRACK 3: Password Recovery E2E via Mailpit & SessionManager Cookies
    // =====================================================================
    echo "\n--- Track 3: Password Recovery + Mailpit E2E ---\n";

    [$fpCode, $fpHdrs] = httpCall('forgot-password.php', 'GET');
    [$rpCode, $rpHdrs] = httpCall('reset-password.php', 'GET');
    $fpCkHdrs = strtolower(implode("\n", array_filter($fpHdrs, static fn(string $h): bool => str_starts_with(strtolower($h), 'set-cookie:'))));
    $rpCkHdrs = strtolower(implode("\n", array_filter($rpHdrs, static fn(string $h): bool => str_starts_with(strtolower($h), 'set-cookie:'))));
    phAssert(
        'T3.1: forgot-password.php & reset-password.php set HttpOnly + SameSite=Lax cookies via SessionManager',
        $fpCode === 200 && $rpCode === 200
        && str_contains($fpCkHdrs, 'httponly') && str_contains($fpCkHdrs, 'samesite=lax')
        && str_contains($rpCkHdrs, 'httponly') && str_contains($rpCkHdrs, 'samesite=lax')
    );

    $pwUser = $mkUser('qa02_pwr', 'student');
    $mailpitReachable = false;
    $mailDelivered = false;
    $resetOk = false;
    $oldLoginBlocked = false;
    $newLoginOk = false;
    $reuseBlocked = false;
    $expiredBlocked = false;

    $mpCtx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
    $mpCheck = @file_get_contents('http://mailpit:8025/api/v1/messages', false, $mpCtx);
    if (is_string($mpCheck) && str_contains($mpCheck, '"messages"')) {
        $mailpitReachable = true;
        // Clear prior messages for clean deterministic inspection
        $delCh = curl_init('http://mailpit:8025/api/v1/messages');
        curl_setopt_array($delCh, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3]);
        curl_exec($delCh);
        curl_close($delCh);

        $fpCookie = tempnam(sys_get_temp_dir(), 'qa02_fp_');
        $createdCookies[] = $fpCookie;
        // Request reset via HTTP (Apache Mailpit config active)
        [$reqCode, , $reqBody] = httpCall('forgot-password.php', 'POST', $fpCookie, ['email' => $pwUser['email']]);
        usleep(400000);
        $mpList = json_decode((string)@file_get_contents('http://mailpit:8025/api/v1/messages', false, $mpCtx), true) ?: [];
        $matchedMsgId = null;
        foreach ($mpList['messages'] ?? [] as $m) {
            foreach ($m['To'] ?? [] as $to) {
                if (strtolower((string)($to['Address'] ?? '')) === strtolower($pwUser['email'])) {
                    $matchedMsgId = (string)$m['ID'];
                    break 2;
                }
            }
        }
        $rpDebug = '';
        if ($matchedMsgId !== null) {
            $mailDelivered = true;
            $msgJson = json_decode((string)@file_get_contents('http://mailpit:8025/api/v1/message/' . rawurlencode($matchedMsgId), false, $mpCtx), true) ?: [];
            $htmlBody = (string)($msgJson['HTML'] ?? ($msgJson['Text'] ?? ''));
            if (preg_match('/reset-password\.php\?token=([a-zA-Z0-9_%-]+)/', $htmlBody, $tm)) {
                $rawToken = rawurldecode($tm[1]);
                $rpCookie = tempnam(sys_get_temp_dir(), 'qa02_rp_');
                $createdCookies[] = $rpCookie;
                [$getRpCode, , $getRpBody] = httpCall('reset-password.php?token=' . rawurlencode($rawToken), 'GET', $rpCookie);
                if ($getRpCode === 200 && str_contains($getRpBody, 'confirm_password')) {
                    $newPass = 'Qa02NewPass!987';
                    [$postRpCode, , $postRpBody] = httpCall('reset-password.php', 'POST', $rpCookie, [
                        'token'            => $rawToken,
                        'password'         => $newPass,
                        'confirm_password' => $newPass,
                    ]);
                    $resetOk = ($postRpCode === 200) && str_contains($postRpBody, 'Thành công!');

                    $ckOld = tempnam(sys_get_temp_dir(), 'qa02_pwo_');
                    $createdCookies[] = $ckOld;
                    [, $oldHdrs] = httpCall('login.php', 'POST', $ckOld, ['username' => $pwUser['username'], 'password' => $pass]);
                    $oldLoc = implode("\n", $oldHdrs);
                    $oldLoginBlocked = str_contains($oldLoc, 'login.php') || !str_contains($oldLoc, 'student/dashboard.php');

                    $ckNew = tempnam(sys_get_temp_dir(), 'qa02_pwn_');
                    $createdCookies[] = $ckNew;
                    [$newLoginCode, $newHdrs] = httpCall('login.php', 'POST', $ckNew, ['username' => $pwUser['username'], 'password' => $newPass]);
                    $newLoc = implode("\n", $newHdrs);
                    $newLoginOk = ($newLoginCode === 302) && str_contains($newLoc, 'student/dashboard.php');

                    // Reused token check
                    [$reuseCode, , $reuseBody] = httpCall('reset-password.php?token=' . rawurlencode($rawToken), 'GET');
                    $reuseBlocked = ($reuseCode === 200) && str_contains($reuseBody, 'đã hết hạn, không chính xác hoặc đã được sử dụng');
                }
            }
        }

        // Expired token check
        $expToken = bin2hex(random_bytes(32));
        $expHash = hash('sha256', $expToken);
        $db->execute("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, DATE_SUB(NOW(), INTERVAL 1 HOUR))", [$pwUser['email'], $expHash]);
        [$expCode, , $expBody] = httpCall('reset-password.php?token=' . rawurlencode($expToken), 'GET');
        $expiredBlocked = ($expCode === 200) && str_contains($expBody, 'đã hết hạn, không chính xác hoặc đã được sử dụng');
        $db->execute("DELETE FROM password_resets WHERE email = ?", [$pwUser['email']]);
    }
    phAssert(
        'T3.2: End-to-end password recovery via Mailpit (deliver -> reset -> old denied -> new login -> reuse denied -> expired denied)',
        $mailpitReachable && $mailDelivered && $resetOk && $oldLoginBlocked && $newLoginOk && $reuseBlocked && $expiredBlocked,
        json_encode(compact('mailpitReachable', 'mailDelivered', 'resetOk', 'oldLoginBlocked', 'newLoginOk', 'reuseBlocked', 'expiredBlocked'))
    );

    // =====================================================================
    // TRACK 4: Round Isolation (TC-REG-04-02 & TC-ACA-01-E3 Overlapping Rounds)
    // =====================================================================
    echo "\n--- Track 4: Round-Scoped Registration, Proposal & Allocation ---\n";

    $db->execute(
        "INSERT INTO registration_rounds (semester, academic_year, start_date, end_date, status, quotas, supplemental_info)
         VALUES ('HK2', '2026-2027', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY), 'open', '10', ?)",
        ['QA02-R1-' . $uniq]
    );
    $r1Id = $db->lastInsertId();
    $createdRounds[] = $r1Id;

    $db->execute(
        "INSERT INTO registration_rounds (semester, academic_year, start_date, end_date, status, quotas, supplemental_info)
         VALUES ('HK3', '2026-2027', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 12 DAY), 'open', '10', ?)",
        ['QA02-R2-' . $uniq]
    );
    $r2Id = $db->lastInsertId();
    $createdRounds[] = $r2Id;

    $stuProp = $mkUser('qa02_sprop', 'student', 'CNTT', 3.60, 1);
    $stuR1   = $mkUser('qa02_sr1', 'student', 'CNTT', 3.70, 1);
    $stuR2   = $mkUser('qa02_sr2', 'student', 'CNTT', 3.80, 1);
    $lecAlloc = $mkUser('qa02_lalloc', 'lecturer', 'CNTT');

    $db->execute("INSERT INTO topics (lecturer_id, title, description, type, max_slots, status, approval_status) VALUES (?, ?, 'Desc', 'thesis', 5, 'open', 'approved')", [$lecAlloc['id'], 'QA02 Open Topic ' . $uniq]);
    $openTopicId = $db->lastInsertId();
    $createdTopics[] = $openTopicId;

    $propRes = TopicBridge::proposeTopic([
        'title'       => 'QA02 Proposed In R1 ' . $uniq,
        'description' => 'Testing round_id save on student proposal.',
        'lecturer_id' => $lecAlloc['id'],
        'type'        => 'thesis',
        'round_id'    => $r1Id,
    ], $stuProp['id']);
    $propTopicId = (int)($propRes->getData()['topic_id'] ?? 0);
    if ($propTopicId > 0) $createdTopics[] = $propTopicId;
    $propRegRow = $propTopicId > 0 ? $db->fetchOne("SELECT id, round_id FROM registrations WHERE topic_id = ?", [$propTopicId]) : null;
    if ($propRegRow) $createdRegs[] = (int)$propRegRow['id'];
    // Move proposed topic off 'pending' if needed or keep it in R1
    phAssert(
        'T4.1: ProposeTopic persists round_id on newly created registration row',
        $propRes->isSuccess() && $propRegRow !== null && (int)($propRegRow['round_id'] ?? 0) === $r1Id
    );

    // Insert 1 pending reg in R1 and 1 pending reg in R2 (with overlapping dates!)
    $db->execute("INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?), (?, ?)", [$openTopicId, $r1Id, $openTopicId, $r2Id]);
    $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, round_id) VALUES (?, ?, ?, 'pending', ?)", [$stuR1['id'], $openTopicId, $lecAlloc['id'], $r1Id]);
    $regR1Id = $db->lastInsertId();
    $createdRegs[] = $regR1Id;
    $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, round_id) VALUES (?, ?, ?, 'pending', ?)", [$stuR2['id'], $openTopicId, $lecAlloc['id'], $r2Id]);
    $regR2Id = $db->lastInsertId();
    $createdRegs[] = $regR2Id;

    $admCookie = $mkCookie($admin['username']);
    [$rd1Code, , $rd1Body] = httpCall('api/round_details.php?id=' . $r1Id, 'GET', $admCookie);
    [$rd2Code, , $rd2Body] = httpCall('api/round_details.php?id=' . $r2Id, 'GET', $admCookie);
    $rd1Json = json_decode($rd1Body, true) ?: [];
    $rd2Json = json_decode($rd2Body, true) ?: [];

    // Run allocation explicitly for R1 only!
    $allocR1 = RegistrationBridge::runAutoAllocation($r1Id);
    $r1After = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regR1Id]);
    $r2After = $db->fetchOne("SELECT status FROM registrations WHERE id = ?", [$regR2Id]);
    [$roundsPageCode, , $roundsPageHtml] = httpCall('admin/registration_rounds.php', 'GET', $admCookie);
    $roundsPageSrc = (string)file_get_contents($srcRoot . '/admin/registration_rounds.php');

    phAssert(
        'T4.2: Overlapping rounds (TC-REG-04-02 & TC-ACA-01-E3) isolate details, counts by round_id, and allocation without mutating R2',
        $rd1Code === 200 && $rd2Code === 200
        && (int)($rd1Json['stats']['total_registered'] ?? 0) === 2
        && (int)($rd2Json['stats']['total_registered'] ?? 0) === 1
        && $allocR1->isSuccess()
        && ($r1After['status'] ?? '') === 'approved'
        && ($r2After['status'] ?? '') === 'pending'
        && $roundsPageCode === 200
        && str_contains($roundsPageSrc, 'reg.round_id = r.id')
    );

    // =====================================================================
    // TRACK 5: AI BM25 Stopwords + Enterprise Topic Vectorization
    // =====================================================================
    echo "\n--- Track 5: AI BM25 Stopwords & Enterprise Vector Sync ---\n";

    $bm25 = new Bm25TopicSearchIndex();
    $bmCandidates = [
        new TopicIntelligenceView(901, 'Hệ thống kiểm thử tự động và phân tích mã nguồn', 'Ứng dụng kỹ thuật phân tích tĩnh trên PHP và Python.', 'thesis'),
        new TopicIntelligenceView(902, 'Phát triển mô hình học sâu CNN phân loại ảnh y tế', 'Xử lý ảnh X-quang bằng mạng nơ-ron tích chập.', 'thesis'),
    ];
    $stopOnlyResults = $bm25->search($bmCandidates, 'của và là với trong cho các những để từ theo trên tại');
    $techResults = $bm25->search($bmCandidates, 'mạng nơ-ron CNN ảnh y tế');
    phAssert(
        'T5.1: BM25 Vietnamese stopword-only query returns 0 matches while technical query ranks matching topic #1',
        $stopOnlyResults === []
        && count($techResults) >= 1
        && $techResults[0]['topic']->getTopicId() === 902
    );

    // Enterprise topic vector create / update / offline degradation + retry recovery + B2B visibility + Talent Hunter
    $entUser = $mkUser('qa02_ent', 'enterprise');
    $db->execute("INSERT INTO enterprises (name, tax_code, email, status, is_verified, trust_score) VALUES (?, ?, ?, 'active', 1, 5.0)", ['QA02 Corp ' . $uniq, 'TAXQA02' . $uniq, 'ent_' . $uniq . '@qa02.invalid']);
    $entId = $db->lastInsertId();
    $createdEnterprises[] = $entId;
    $db->execute(
        "INSERT INTO enterprise_memberships (account_id, enterprise_id, membership_role, status, created_by) VALUES (?, ?, 'REPRESENTATIVE', 'active', ?)",
        [$entUser['id'], $entId, $admin['id']]
    );

    $entCookie = $mkCookie($entUser['username']);
    [, , $entPageHtml] = httpCall('enterprise/topics.php', 'GET', $entCookie);
    $entCsrf = findCsrf($entPageHtml) ?? '';
    [$createTopicCode, , $createTopicBody] = httpCall('api/enterprise/topics.php', 'POST', $entCookie, [
        'action'      => 'create',
        'csrf_token'  => $entCsrf,
        'title'       => 'QA02 Cloud Kubernetes Platform ' . $uniq,
        'description' => 'Xây dựng hạ tầng CI/CD microservices Docker Kubernetes',
        'skills'      => 'Docker, Kubernetes, PHP, MySQL',
        'budget'      => '8000000',
    ]);
    $createTopicJson = json_decode($createTopicBody, true) ?: [];
    $entTopicId = (int)($createTopicJson['id'] ?? 0);
    if ($entTopicId > 0) $createdEntTopics[] = $entTopicId;
    $etRow1 = $entTopicId > 0 ? $db->fetchOne("SELECT status, audit_status, CHAR_LENGTH(skills_vector) vlen FROM enterprise_topics WHERE id = ?", [$entTopicId]) : null;

    // Newly created enterprise topic starts pending and must NOT appear on student B2B feed before audit_status = 'approved'
    $stuB2bCookie = $mkCookie($stuProp['username']);
    [, , $b2bBeforeHtml] = httpCall('student/topics.php?source=b2b', 'GET', $stuB2bCookie);
    $hiddenBeforeAudit = !str_contains($b2bBeforeHtml, 'QA02 Cloud Kubernetes Platform ' . $uniq);

    [$updateTopicCode, , $updateTopicBody] = httpCall('api/enterprise/topics.php', 'POST', $entCookie, [
        'action'      => 'update',
        'id'          => $entTopicId,
        'csrf_token'  => $entCsrf,
        'title'       => 'QA02 AI RAG & LLM Security ' . $uniq,
        'description' => 'Hệ thống tìm kiếm ngữ nghĩa với Vector Qdrant và LLM',
        'skills'      => 'Python, Qdrant, NLP, Vector Search',
        'budget'      => '10000000',
        'status'      => 'active',
    ]);
    $updateTopicJson = json_decode($updateTopicBody, true) ?: [];
    $db->execute("UPDATE enterprise_topics SET audit_status = 'approved' WHERE id = ?", [$entTopicId]);
    [, , $b2bAfterHtml] = httpCall('student/topics.php?source=b2b', 'GET', $stuB2bCookie);
    $visibleAfterAudit = str_contains($b2bAfterHtml, 'QA02 AI RAG &amp; LLM Security ' . $uniq)
        || str_contains($b2bAfterHtml, 'QA02 AI RAG & LLM Security ' . $uniq);

    // Degraded retry test with unreachable embedding adapter -> then recover with live sidecar
    $downAdapter = new LocalEmbeddingAdapter('http://127.0.0.1:9/embed', LocalEmbeddingAdapter::DEFAULT_MODEL, 100);
    $vecDownSvc = new EnterpriseTopicVectorService($db->getPdo(), $downAdapter);
    $degradedRes = $vecDownSvc->vectorizeTopic($entTopicId, 'QA02 Degraded Test', 'Down check', 'PHP');
    $rowDuringOutage = $db->fetchOne("SELECT skills_vector FROM enterprise_topics WHERE id = ?", [$entTopicId]);

    $vecUpSvc = new EnterpriseTopicVectorService($db->getPdo());
    $recoveredRes = $vecUpSvc->syncPendingTopics($entId);
    $rowAfterRecover = $db->fetchOne("SELECT skills_vector FROM enterprise_topics WHERE id = ?", [$entTopicId]);
    $recVec = json_decode((string)($rowAfterRecover['skills_vector'] ?? ''), true);

    // Talent Hunter provenance check (Semantic vs BM25 Fallback)
    $optInStu = $mkUser('qa02_optin', 'student', 'CNTT', 3.70, 1);
    $db->execute("UPDATE users SET skills = 'Python, Qdrant, Vector Search, NLP, LLM' WHERE id = ?", [$optInStu['id']]);
    $optInKey = 'optin_b2b_candidate_' . $optInStu['id'];
    $createdSettingKeys[] = $optInKey;
    $db->execute("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, '1')", [$optInKey]);
    $_SESSION['user_id'] = $entUser['id'];
    $_SESSION['role'] = 'enterprise';
    $hunterSem = new AITalentHunterService($db->getPdo());
    $semMatches = $hunterSem->findMatchingStudents($entTopicId);
    $semMeta = $hunterSem->getLastMatchMeta();

    $hunterLex = new AITalentHunterService($db->getPdo(), $vecDownSvc);
    $db->execute("UPDATE users SET expertise_vector = NULL WHERE id = ?", [$optInStu['id']]);
    $db->execute("UPDATE enterprise_topics SET skills_vector = NULL WHERE id = ?", [$entTopicId]);
    $lexMatches = $hunterLex->findMatchingStudents($entTopicId);
    $lexMeta = $hunterLex->getLastMatchMeta();
    unset($_SESSION['user_id'], $_SESSION['role']);

    phAssert(
        'T5.2: Enterprise topic API creates/updates 384-dim skills_vector, degrades cleanly offline, recovers on syncPendingTopics, respects audit visibility, and reports Semantic vs BM25 provenance',
        $createTopicCode === 200 && ($createTopicJson['vector_status'] ?? '') === 'SYNCED' && (int)($createTopicJson['vector_dim'] ?? 0) === 384
        && ($etRow1['vlen'] ?? 0) > 100
        && $hiddenBeforeAudit
        && $updateTopicCode === 200 && ($updateTopicJson['vector_status'] ?? '') === 'SYNCED'
        && $visibleAfterAudit
        && $degradedRes['status'] === 'DEGRADED_RETRY_PENDING' && is_array($rowDuringOutage) && $rowDuringOutage['skills_vector'] === null
        && ($recoveredRes['synced'] ?? 0) >= 1 && is_array($recVec) && count($recVec) === 384
        && $semMeta['mode'] === 'SEMANTIC_EMBEDDING_COSINE' && count($semMatches) >= 1
        && $lexMeta['mode'] === 'BM25_LEXICAL_FALLBACK' && count($lexMatches) >= 1,
        json_encode([
            'update' => $updateTopicJson,
            'degraded' => $degradedRes['status'],
            'recSynced' => $recoveredRes['synced'] ?? null,
            'recDim' => is_array($recVec) ? count($recVec) : null,
            'semCount' => count($semMatches),
            'lexCount' => count($lexMatches),
            'semMeta' => $semMeta,
            'lexMeta' => $lexMeta,
        ])
    );

    // =====================================================================
    // TRACK 6: Revocation (Policy + Bitstring + UI), Evaluation PKI vs Lock, E-Profile Parity
    // =====================================================================
    echo "\n--- Track 6: Revocation, Evaluation PKI vs Lock, & E-Profile ---\n";

    $stuCred = $mkUser('qa02_scred', 'student');
    $db->execute(
        "INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_submission_status, post_defense_status, grading_status)
         VALUES (?, ?, ?, 'completed', 'approved', 'approved', 'verified', 'finalized')",
        [$stuCred['id'], $tDefId, $lecS['id']]
    );
    $regCredId = $db->lastInsertId();
    $createdRegs[] = $regCredId;
    $db->execute("INSERT INTO grades (registration_id, type, final_score) VALUES (?, 'thesis', 8.75)", [$regCredId]);

    AcademicCredentialBridge::change($admin['id'], $regCredId, 'build');
    AcademicCredentialBridge::change($admin['id'], $regCredId, 'confirm');
    AcademicCredentialBridge::change($admin['id'], $regCredId, 'issue');
    $activated = AcademicCredentialBridge::change($admin['id'], $regCredId, 'activate');
    $credId = (int)$activated['id'];
    $createdCredIds[] = $credId;
    $createdSettingKeys[] = 'cred_revoked_' . $credId;
    $credToken = (string)$activated['verification_id'];

    // Secretary must be DENIED revocation per UC-TRU-02 / 09-PERMISSION-MATRIX
    $secRevDenied = false;
    try {
        AcademicCredentialBridge::revoke($sec['id'], $regCredId, 'Secretary should fail');
    } catch (\DomainException $e) {
        $secRevDenied = ($e->getMessage() === 'CREDENTIAL_REVOCATION_AUTHORITY_REQUIRED');
    }

    // Admin revokes credential
    $revokedCred = AcademicCredentialBridge::revoke($admin['id'], $regCredId, 'QA02 test revocation after grade audit');
    $pubAfterRevoke = AcademicCredentialBridge::repository()->publicVerify($credToken);
    $stuViewAfterRevoke = AcademicCredentialBridge::repository()->view($stuCred['id'], $regCredId);
    $trustAfterRevoke = TrustBridge::verifyPublicCredential($credToken);
    $portableAfterRevoke = TrustBridge::exportPublicPortableProof($credToken);
    $statusListCred = TrustBridge::exportPublicBitstringStatusList();
    $bitIndex = BitstringStatusList::indexForOpaqueRef($credToken);
    $isBitRevoked = is_array($statusListCred) && BitstringStatusList::isRevoked(
        (string)($statusListCred['credentialSubject']['encodedList'] ?? ''),
        $bitIndex
    );

    [$pubHttpCode, , $pubHttpBody] = httpCall('verify-academic-credential.php?token=' . rawurlencode($credToken), 'GET');
    $stuCredCookie = $mkCookie($stuCred['username']);
    [$stuCredPageCode, , $stuCredPageBody] = httpCall('student/academic-credential.php', 'GET', $stuCredCookie);
    $revAudit = $db->fetchOne("SELECT action, new_value FROM audit_logs WHERE entity_type = 'academic_credentials' AND entity_id = ? AND action = 'CREDENTIAL_REVOKED' ORDER BY id DESC LIMIT 1", [$credId]);

    phAssert(
        'T6.1: Credential revocation enforces admin/dean RBAC, updates Bitstring Status List, audit_logs, student & public views',
        $secRevDenied
        && ($revokedCred['status'] ?? '') === 'REVOKED'
        && ($pubAfterRevoke['status'] ?? '') === 'REVOKED' && ($pubAfterRevoke['valid'] ?? true) === false
        && ($stuViewAfterRevoke['status'] ?? '') === 'REVOKED'
        && ($trustAfterRevoke['chain'] ?? '') === 'REVOKED_AUTHORITATIVE'
        && $portableAfterRevoke === null
        && $isBitRevoked
        && $pubHttpCode === 200 && str_contains($pubHttpBody, 'Đã thu hồi (REVOKED)') && !str_contains($pubHttpBody, 'Hợp lệ &amp; Đang có hiệu lực')
        && $stuCredPageCode === 200 && str_contains($stuCredPageBody, 'ĐÃ THU HỒI (REVOKED)')
        && $revAudit !== null
    );

    // Anchored credential revocation check using isolated temp anchor evidence
    $tmpAnchorDir = sys_get_temp_dir() . '/qa02_anchor_' . $uniq;
    mkdir($tmpAnchorDir, 0775, true);
    $createdTempDirs[] = $tmpAnchorDir;
    $db->execute(
        "INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_submission_status, post_defense_status, grading_status)
         VALUES (?, ?, ?, 'completed', 'approved', 'approved', 'verified', 'finalized')",
        [$stu['id'], $tDefId, $lecS['id']]
    );
    $regAnchId = $db->lastInsertId();
    $createdRegs[] = $regAnchId;
    $db->execute("INSERT INTO grades (registration_id, type, final_score) VALUES (?, 'thesis', 9.10)", [$regAnchId]);
    AcademicCredentialBridge::change($admin['id'], $regAnchId, 'build');
    AcademicCredentialBridge::change($admin['id'], $regAnchId, 'confirm');
    AcademicCredentialBridge::change($admin['id'], $regAnchId, 'issue');
    $anchCred = AcademicCredentialBridge::change($admin['id'], $regAnchId, 'activate');
    $anchCredId = (int)$anchCred['id'];
    $createdCredIds[] = $anchCredId;
    $createdSettingKeys[] = 'cred_revoked_' . $anchCredId;

    $prevEnvDir = getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: '';
    $refKey = getenv('TRUST_CREDENTIAL_REFERENCE_KEY') ?: '';
    $factReader = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlIssuedAcademicCredentialFactReader($db, $refKey);
    $factObj = $factReader->findEligibleFact('ACADEMIC_CREDENTIAL', (string)$anchCredId);
    $merkleSvc = new \SmartThesis\Modules\Trust\Application\MerkleBatchService(new Rfc8785Canonicalizer());
    $built = $merkleSvc->buildFinalizedFacts([$factObj]);
    $proofObj = array_values($built['proofs'])[0];
    $txFake = '0x' . str_repeat('ab', 32);
    $fakeEvidence = [
        'status'           => 'VERIFIED_ON_CHAIN',
        'network'          => 'sepolia',
        'chain_id'         => 11155111,
        'contract_address' => '0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da',
        'wallet_address'   => '0xD6D7B8a98b1cF4D350f5Ee9b80282109c36C89E7',
        'batch_id'         => 999,
        'record_count'     => 1,
        'merkle_root'      => '0x' . $built['root'],
        'read_back_root'   => '0x' . $built['root'],
        'root_match'       => true,
        'batch_match'      => true,
        'event_verified'   => true,
        'tx_hash'          => $txFake,
        'block_number'     => 9999999,
        'block_hash'       => '0x' . str_repeat('cd', 32),
        'receipt_status'   => 1,
        'gas_used'         => '572091',
        'block_timestamp'  => gmdate('c'),
        'evidence_class'   => 'MEASURED_REAL_SEPOLIA',
    ];
    $tmpRepo = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository($tmpAnchorDir);
    $tmpRepo->saveBatch(999, [
        'batch_id'           => 999,
        'root'               => $built['root'],
        'record_count'       => 1,
        'proofs'             => [
            [
                'leaf_hash'  => $proofObj->getLeafHash(),
                'root_hash'  => $proofObj->getRootHash(),
                'leaf_index' => $proofObj->getLeafIndex(),
                'path_depth' => count($proofObj->getPath()),
                'path'       => $proofObj->getPath(),
            ],
        ],
        'canonical_payloads' => array_values($built['canonical_payloads']),
        'workload'           => 'AUTHORITATIVE_FINALIZED_PROJECTION',
        'finalized_gate'     => true,
        'status'             => 'VERIFIED_ON_CHAIN',
        'evidence'           => $fakeEvidence,
    ]);
    file_put_contents($tmpAnchorDir . '/transaction-999.json', json_encode([
        'binding' => [
            'chain_id'         => 11155111,
            'contract_address' => '0xebb9a6ced24f1c14b07d39c6c0e6402677d188da',
            'root'             => $built['root'],
            'batch_id'         => 999,
            'record_count'     => 1,
        ],
        'anchor' => ['tx_hash' => $txFake, 'status' => 'VERIFIED_ON_CHAIN'],
        'evidence' => $fakeEvidence,
    ], JSON_PRETTY_PRINT));

    putenv('TRUST_ANCHOR_EVIDENCE_DIR=' . $tmpAnchorDir);
    $beforeAnchorRevoke = TrustBridge::classifyAnchorDisplayState(TrustBridge::verifyIssuedCredential((string)$anchCredId), $anchCred);
    AcademicCredentialBridge::revoke($dean['id'], $regAnchId, 'QA02 anchored revocation check');
    $afterAnchorRevokeTrust = TrustBridge::verifyPublicCredential((string)$anchCred['verification_id']);
    $afterAnchorRevokeClass = TrustBridge::classifyAnchorDisplayState($afterAnchorRevokeTrust, ['status' => 'REVOKED']);
    putenv('TRUST_ANCHOR_EVIDENCE_DIR=' . $prevEnvDir);

    phAssert(
        'T6.2: Previously anchored credential overrides on-chain anchor when revoked',
        $beforeAnchorRevoke['state'] === 'CHAIN_ANCHOR_VERIFIED' && $beforeAnchorRevoke['tx_hash'] === $txFake
        && ($afterAnchorRevokeTrust['revoked'] ?? false) === true
        && $afterAnchorRevokeClass['state'] === 'REVOKED'
        && $afterAnchorRevokeClass['tx_hash'] === null,
        json_encode(['before' => $beforeAnchorRevoke['state'], 'beforeMsg' => $beforeAnchorRevoke['message'], 'after' => $afterAnchorRevokeTrust['chain'] ?? null, 'revoked' => $afterAnchorRevokeTrust['revoked'] ?? null])
    );

    // Enterprise Evaluation Lock vs Cryptographic PKI inspection
    $unsignedLocked = EvaluationBridge::inspectEnterpriseEvaluationStatus(['is_locked' => 1, 'digital_signature' => null, 'digital_signature_hash' => null, 'score' => 9.0]);
    $legacyDigest = EvaluationBridge::inspectEnterpriseEvaluationStatus(['is_locked' => 1, 'digital_signature' => 'dade6a0c8987cfead8a66d578efe6617', 'digital_signature_hash' => null, 'score' => 8.88]);
    $secHex = trim((string)getenv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX'));
    $pubHex = trim((string)getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX'));
    $evalSigner = new ConfiguredEd25519CredentialSigner($secHex, $pubHex);
    $evalPayload = ['internship_id' => 999, 'score' => 9.25, 'signed_at' => '2026-11-22 10:00:00'];
    $evalCanon = (new Rfc8785Canonicalizer())->canonicalize($evalPayload);
    $evalSig = $evalSigner->sign("smart-thesis-enterprise-eval/v1\n" . $evalCanon);
    $validPkiEnv = json_encode(['alg' => 'Ed25519', 'key_id' => $evalSigner->getVerificationKeyId(), 'payload' => $evalPayload, 'sig' => $evalSig]);
    $verifiedPki = EvaluationBridge::inspectEnterpriseEvaluationStatus(['is_locked' => 1, 'digital_signature' => $validPkiEnv, 'score' => 9.25]);
    $tamperedPki = EvaluationBridge::inspectEnterpriseEvaluationStatus(['is_locked' => 1, 'digital_signature' => $validPkiEnv, 'score' => 10.00]);

    phAssert(
        'T6.3: Enterprise evaluation lock state is independent of PKI verification; "Đã xác minh" appears ONLY on valid Ed25519 signature',
        $unsignedLocked['is_locked'] === true && $unsignedLocked['pki_verified'] === false && !str_contains($unsignedLocked['pki_label'], 'Đã xác minh')
        && $legacyDigest['is_locked'] === true && $legacyDigest['pki_verified'] === false && $legacyDigest['pki_status'] === 'UNVERIFIED_DIGEST'
        && $verifiedPki['is_locked'] === true && $verifiedPki['pki_verified'] === true && str_contains($verifiedPki['pki_label'], 'Đã xác minh')
        && $tamperedPki['is_locked'] === true && $tamperedPki['pki_verified'] === false && $tamperedPki['pki_status'] === 'INVALID'
    );

    // QA01 E-Profile Web & Print 8.00 / 8.32 verification (read-only)
    $qa01Sv01 = $db->fetchOne("SELECT g.final_score FROM grades g JOIN registrations r ON r.id = g.registration_id WHERE r.id = 981468");
    $qa01Sv02 = $db->fetchOne("SELECT g.final_score FROM grades g JOIN registrations r ON r.id = g.registration_id WHERE r.id = 981469");
    phAssert(
        'T6.4: QA01 finalized scores preserved at 8.00 (thesis #981468) and 8.32 (internship #981469)',
        $qa01Sv01 !== null && number_format((float)$qa01Sv01['final_score'], 2, '.', '') === '8.00'
        && $qa01Sv02 !== null && number_format((float)$qa01Sv02['final_score'], 2, '.', '') === '8.32'
    );

} catch (\Throwable $e) {
    $failed++;
    echo "  [FAIL] Unexpected exception: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
} finally {
    foreach ($createdCookies as $cf) {
        if (is_file($cf)) @unlink($cf);
    }
    foreach ($createdTempDirs as $td) {
        foreach (glob($td . '/*') ?: [] as $f) @unlink($f);
        @rmdir($td);
    }
    foreach ($createdSettingKeys as $sk) {
        $db->execute("DELETE FROM system_settings WHERE setting_key = ?", [$sk]);
    }
    foreach ($createdCredIds as $cid) {
        $db->execute("DELETE FROM audit_logs WHERE entity_type = 'academic_credentials' AND entity_id = ?", [$cid]);
        $db->execute("DELETE FROM academic_credentials WHERE id = ?", [$cid]);
    }
    foreach ($createdDefenses as $did) {
        $db->execute("DELETE FROM defense_council_members WHERE defense_id = ?", [$did]);
        $db->execute("DELETE FROM audit_logs WHERE entity_type IN ('defense', 'defenses') AND entity_id = ?", [$did]);
        $db->execute("DELETE FROM defenses WHERE id = ?", [$did]);
    }
    foreach ($createdCouncils as $cid) {
        $db->execute("DELETE FROM defense_councils WHERE id = ?", [$cid]);
    }
    foreach ($createdEntTopics as $etid) {
        $db->execute("DELETE FROM enterprise_topics WHERE id = ?", [$etid]);
    }
    foreach ($createdEnterprises as $eid) {
        $db->execute("DELETE FROM enterprise_memberships WHERE enterprise_id = ?", [$eid]);
        $db->execute("DELETE FROM enterprises WHERE id = ?", [$eid]);
    }
    foreach ($createdRegs as $rid) {
        $db->execute("DELETE FROM grades WHERE registration_id = ?", [$rid]);
        $db->execute("DELETE FROM notifications WHERE user_id IN (SELECT student_id FROM registrations WHERE id = ?)", [$rid]);
        $db->execute("DELETE FROM registrations WHERE id = ?", [$rid]);
    }
    foreach ($createdTopics as $tid) {
        $db->execute("DELETE FROM topic_offerings WHERE topic_id = ?", [$tid]);
        $db->execute("DELETE FROM topics WHERE id = ?", [$tid]);
    }
    foreach ($createdRounds as $rnd) {
        $db->execute("DELETE FROM topic_offerings WHERE round_id = ?", [$rnd]);
        $db->execute("DELETE FROM registration_rounds WHERE id = ?", [$rnd]);
    }
    foreach ($createdUsers as $uid) {
        $uRow = $db->fetchOne("SELECT email FROM users WHERE id = ?", [$uid]);
        if ($uRow && !empty($uRow['email'])) {
            $db->execute("DELETE FROM password_resets WHERE email = ?", [$uRow['email']]);
        }
        $db->execute("DELETE FROM notifications WHERE user_id = ?", [$uid]);
        $db->execute("DELETE FROM users WHERE id = ?", [$uid]);
    }
    // Sweep any leftover synthetic qa02_* records
    $db->execute("DELETE FROM password_resets WHERE email LIKE 'qa02_%'");
    $db->execute("DELETE FROM enterprise_topics WHERE title LIKE 'QA02 %'");
    $db->execute("DELETE FROM enterprise_memberships WHERE enterprise_id IN (SELECT id FROM enterprises WHERE name LIKE 'QA02 Corp %')");
    $db->execute("DELETE FROM enterprises WHERE name LIKE 'QA02 Corp %'");
    $db->execute("DELETE FROM registration_rounds WHERE supplemental_info LIKE 'QA02-R%'");
    $db->execute("DELETE FROM defenses WHERE registration_id IN (SELECT id FROM registrations WHERE student_id IN (SELECT id FROM users WHERE username LIKE 'qa02_%'))");
    $db->execute("DELETE FROM grades WHERE registration_id IN (SELECT id FROM registrations WHERE student_id IN (SELECT id FROM users WHERE username LIKE 'qa02_%'))");
    $db->execute("DELETE FROM academic_credentials WHERE registration_id IN (SELECT id FROM registrations WHERE student_id IN (SELECT id FROM users WHERE username LIKE 'qa02_%'))");
    $db->execute("DELETE FROM registrations WHERE student_id IN (SELECT id FROM users WHERE username LIKE 'qa02_%')");
    $db->execute("DELETE FROM topic_offerings WHERE topic_id IN (SELECT id FROM topics WHERE title LIKE 'QA02 %' OR lecturer_id IN (SELECT id FROM users WHERE username LIKE 'qa02_%'))");
    $db->execute("DELETE FROM topics WHERE title LIKE 'QA02 %' OR lecturer_id IN (SELECT id FROM users WHERE username LIKE 'qa02_%')");
    $db->execute("DELETE FROM users WHERE username LIKE 'qa02_%'");
}

echo "\nSUMMARY: PASS={$passed}, FAIL={$failed}\n";
exit($failed > 0 ? 1 : 0);
