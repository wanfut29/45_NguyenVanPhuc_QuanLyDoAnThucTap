<?php
declare(strict_types=1);

/**
 * Automated Verification Suite for Real Sepolia On-Chain Anchoring (Thesis + Internship)
 * & Multi-Layer Student Record Tamper Detection.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Presentation\TrustBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$passed = 0;
$failed = 0;

$check = static function (string $label, bool $ok, string $detail = '') use (&$passed, &$failed): void {
    if ($ok) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}" . ($detail !== '' ? " ({$detail})" : '') . "\n");
    }
};

$httpCall = static function (string $url, ?string $cookieFile = null, ?array $postFields = null): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($postFields !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
    }
    $raw = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hdrLen = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [
        'status' => $status,
        'headers' => substr($raw, 0, $hdrLen),
        'body' => substr($raw, $hdrLen),
    ];
};

$db = DatabaseConnection::getInstance();
$baseUrl = 'http://127.0.0.1';
if ($httpCall("{$baseUrl}/login.php")['status'] !== 200) {
    $baseUrl = getenv('APP_URL') ?: 'http://localhost:8080';
}

echo "================================================================\n";
echo "SUITE: ON-CHAIN SEPOLIA (THESIS + INTERNSHIP) & TAMPER DETECTION\n";
echo "================================================================\n\n";

// -----------------------------------------------------------------
// 1. Validate 2 Valid On-Chain Credentials (cred #6 Thesis + cred #7 Internship)
// -----------------------------------------------------------------
$c6 = $db->fetchOne("SELECT ac.*, r.student_id, u.username, u.full_name, u.skills FROM academic_credentials ac JOIN registrations r ON r.id = ac.registration_id JOIN users u ON u.id = r.student_id WHERE ac.id = 6");
$c7 = $db->fetchOne("SELECT ac.*, r.student_id, u.username, u.full_name, u.skills FROM academic_credentials ac JOIN registrations r ON r.id = ac.registration_id JOIN users u ON u.id = r.student_id WHERE ac.id = 7");

$check('Showcase #6 (CNTT2210001 - Thesis) and #7 (KTPM2210001 - Internship) are ACTIVE',
    is_array($c6) && ($c6['status'] ?? '') === 'ACTIVE'
    && is_array($c7) && ($c7['status'] ?? '') === 'ACTIVE');

$int6 = AcademicCredentialBridge::inspectIntegrity(6);
$int7 = AcademicCredentialBridge::inspectIntegrity(7);
$check('Integrity checks pass (zero tamper) for credentials #6 and #7',
    ($int6['checked'] ?? false) === true && ($int6['tampered'] ?? true) === false
    && ($int7['checked'] ?? false) === true && ($int7['tampered'] ?? true) === false);

$trust6 = TrustBridge::verifyIssuedCredential('6');
$trust7 = TrustBridge::verifyIssuedCredential('7');
$check('Credentials #6 and #7 verify as LOCAL_PROOF_VALID + CHAIN_ANCHOR_VERIFIED in shared Sepolia batch',
    ($trust6['local'] ?? '') === 'LOCAL_PROOF_VALID'
    && ($trust6['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED'
    && ($trust7['local'] ?? '') === 'LOCAL_PROOF_VALID'
    && ($trust7['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED'
    && ($trust6['evidence']['chain_id'] ?? 0) === 11155111
    && ($trust6['evidence']['batch_id'] ?? 0) === 105
    && ($trust6['evidence']['tx_hash'] ?? '') === ($trust7['evidence']['tx_hash'] ?? '')
    && preg_match('/^0x[a-f0-9]{64}$/i', (string)($trust6['evidence']['tx_hash'] ?? '')) === 1
    && (int)($trust6['evidence']['block_number'] ?? 0) > 0
    && (int)($trust6['evidence']['gas_used'] ?? 0) > 0);

// Zero-PII Batch #105 check
$evidenceDir = getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: '';
$batch105Path = $evidenceDir . '/batch-105.json';
$batch105Raw = is_file($batch105Path) ? (string)file_get_contents($batch105Path) : '';
$check('Batch #105 evidence file exists and contains ZERO student PII',
    $batch105Raw !== ''
    && !str_contains($batch105Raw, (string)$c6['full_name'])
    && !str_contains($batch105Raw, (string)$c6['username'])
    && !str_contains($batch105Raw, (string)$c7['full_name'])
    && !str_contains($batch105Raw, (string)$c7['username'])
    && !str_contains($batch105Raw, '9.30')
    && !str_contains($batch105Raw, '9.00'));

$credRepo = AcademicCredentialBridge::repository();
$pub6 = $credRepo->publicVerify((string)$c6['verification_id']);
$pub7 = $credRepo->publicVerify((string)$c7['verification_id']);
$check('Public verify returns ACTIVE Zero-PII payload for both credentials #6 and #7',
    is_array($pub6) && ($pub6['status'] ?? '') === 'ACTIVE' && ($pub6['track'] ?? '') === 'THESIS'
    && is_array($pub7) && ($pub7['status'] ?? '') === 'ACTIVE' && ($pub7['track'] ?? '') === 'INTERNSHIP'
    && !array_key_exists('final_score', $pub6)
    && !array_key_exists('topic_title', $pub6));

$portable6 = TrustBridge::exportPublicPortableProof((string)$c6['verification_id']);
$vc2_7 = TrustBridge::exportPublicW3cVc2((string)$c7['verification_id']);
$check('Portable proof & W3C VC 2.0 export succeed for valid anchored credentials #6 and #7',
    is_array($portable6) && ($portable6['schema'] ?? '') === 'SmartThesis-Portable-Proof-V1'
    && is_array($vc2_7) && isset($vc2_7['proof']));

$http6 = $httpCall("{$baseUrl}/verify-academic-credential.php?token=" . rawurlencode((string)$c6['verification_id']));
$http7 = $httpCall("{$baseUrl}/verify-academic-credential.php?token=" . rawurlencode((string)$c7['verification_id']));
$httpProof = $httpCall("{$baseUrl}/verify-academic-credential.php?token=" . rawurlencode((string)$c6['verification_id']) . '&download=proof');
$httpVc2 = $httpCall("{$baseUrl}/verify-academic-credential.php?token=" . rawurlencode((string)$c7['verification_id']) . '&download=vc2');
$check('HTTP public verify, tamper-simulator button, proof JSON, and VC 2.0 downloads return 200 OK',
    $http6['status'] === 200 && str_contains($http6['body'], 'ON-CHAIN VERIFIED') && str_contains($http6['body'], 'btn-simulate-tamper-merkle')
    && $http7['status'] === 200 && str_contains($http7['body'], 'ON-CHAIN VERIFIED')
    && $httpProof['status'] === 200 && str_contains($httpProof['body'], 'SmartThesis-Portable-Proof-V1')
    && $httpVc2['status'] === 200 && str_contains(strtolower($httpVc2['headers']), 'application/vc+ld+json'));

// -----------------------------------------------------------------
// 2. Confirm Personal Profile Edits (CRD-07) Do NOT Trigger Tamper
// -----------------------------------------------------------------
$origSkills6 = $c6['skills'];
try {
    $db->execute("UPDATE users SET skills = 'SELF_DECLARED Rust, Kubernetes' WHERE id = ?", [(int)$c6['student_id']]);
    $int6AfterPersonalEdit = AcademicCredentialBridge::inspectIntegrity(6);
    $trust6AfterPersonalEdit = TrustBridge::verifyIssuedCredential('6');
    $check('CRD-07: Self-declared Personal Profile edit does NOT invalidate credential #6',
        ($int6AfterPersonalEdit['tampered'] ?? true) === false
        && ($trust6AfterPersonalEdit['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED');
} finally {
    $db->execute("UPDATE users SET skills = ? WHERE id = ?", [$origSkills6, (int)$c6['student_id']]);
}

// -----------------------------------------------------------------
// 3. Validate Showcase Tampered Record (#20 HTTT2210003: 8.30 -> 9.50)
// -----------------------------------------------------------------
$c20 = $db->fetchOne("SELECT ac.*, r.student_id FROM academic_credentials ac JOIN registrations r ON r.id = ac.registration_id WHERE ac.id = 20");
$int20 = AcademicCredentialBridge::inspectIntegrity(20);
$check('Showcase #20 (HTTT2210003) detects live score drift 8.30 -> 9.50 (ACADEMIC_CORE_SCORE_DRIFT)',
    is_array($c20)
    && ($int20['tampered'] ?? false) === true
    && in_array('ACADEMIC_CORE_SCORE_DRIFT', $int20['reasons'] ?? [], true)
    && ($int20['drifts']['final_score']['frozen'] ?? '') === '8.30'
    && ($int20['drifts']['final_score']['live'] ?? '') === '9.50');

$trust20 = TrustBridge::verifyIssuedCredential('20');
$disp20 = TrustBridge::classifyAnchorDisplayState($trust20, $c20);
$check('TrustBridge blocks green verification and attaches Sepolia Batch #106 prior evidence on credential #20',
    ($trust20['local'] ?? '') === 'DATA_TAMPERED'
    && ($trust20['chain'] ?? '') === 'DATA_TAMPERED'
    && ($trust20['tampered'] ?? false) === true
    && !isset($trust20['evidence'])
    && ($trust20['prior_anchor_evidence']['batch_id'] ?? 0) === 106
    && preg_match('/^0x[a-f0-9]{64}$/i', (string)($trust20['prior_anchor_evidence']['tx_hash'] ?? '')) === 1
    && $disp20['state'] === 'DATA_TAMPERED'
    && $disp20['tx_hash'] === null);

$pub20 = $credRepo->publicVerify((string)$c20['verification_id']);
$pubJson20 = json_encode($pub20);
$check('Public verify on tampered credential #20 returns Zero-PII TAMPERED state without leaking scores or PII',
    is_array($pub20)
    && ($pub20['status'] ?? '') === 'TAMPERED'
    && ($pub20['valid'] ?? true) === false
    && ($pub20['tampered'] ?? false) === true
    && in_array('ACADEMIC_CORE_SCORE_DRIFT', $pub20['tamper_reasons'] ?? [], true)
    && !array_key_exists('snapshot', $pub20)
    && !array_key_exists('final_score', $pub20)
    && !array_key_exists('tamper_drifts', $pub20)
    && !str_contains((string)$pubJson20, '8.30')
    && !str_contains((string)$pubJson20, '9.50')
    && TrustBridge::exportPublicPortableProof((string)$c20['verification_id']) === null
    && TrustBridge::exportPublicW3cVc2((string)$c20['verification_id']) === null);

$http20 = $httpCall("{$baseUrl}/verify-academic-credential.php?token=" . rawurlencode((string)$c20['verification_id']));
$check('HTTP public verify on tampered credential #20 renders DATA_TAMPERED alert & Batch #106 TX without verified badge',
    $http20['status'] === 200
    && str_contains($http20['body'], 'DATA_TAMPERED')
    && str_contains($http20['body'], 'ACADEMIC_CORE_SCORE_DRIFT')
    && str_contains($http20['body'], (string)$trust20['prior_anchor_evidence']['tx_hash'])
    && !str_contains($http20['body'], 'ON-CHAIN VERIFIED')
    && !str_contains($http20['body'], 'Hợp lệ &amp; Đang có hiệu lực'));

// Check E-Profile view projection for student #20 reveals tamper pill & omits Sepolia TX link
$activeAdmin = $db->fetchOne("SELECT id FROM users WHERE role = 'admin' AND is_active = 1 AND account_status = 'active' LIMIT 1");
$prof20 = ProfileBridge::getElectronicAcademicProfile((int)$activeAdmin['id'], 'admin', (int)$c20['student_id']);
$credsOwner20 = AcademicCredentialBridge::ownerCredentials((int)$c20['student_id']);
$epHtml20 = ElectronicProfileView::render($prof20->getData(), false, $credsOwner20, 'student');
$check('ElectronicProfileView renders DATA_TAMPERED warning and hides Sepolia anchor box for credential #20',
    str_contains($epHtml20, 'Cảnh báo toàn vẹn dữ liệu')
    && str_contains($epHtml20, 'DATA_TAMPERED')
    && !str_contains($epHtml20, 'ep-portfolio-onchain-box'));

// -----------------------------------------------------------------
// 4. Ephemeral Vectors: SNAPSHOT_HASH_MISMATCH, ED25519_SIGNATURE_INVALID, Student HTTP Portals
// -----------------------------------------------------------------
$uniq = bin2hex(random_bytes(5));
$tmpStuId = 0;
$tmpLecId = 0;
$tmpAdminId = 0;
$tmpTopicId = 0;
$tmpRegId = 0;
$tmpCredId = 0;
$cookieFile = null;

try {
    $pw = 'TamperTest#' . $uniq;
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    $db->execute("INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) VALUES (?, ?, 'Tmp Tamper Student', ?, 'student', 1, 0, 'active')", ["tamper_stu_{$uniq}", $hash, "tamper_stu_{$uniq}@example.test"]);
    $tmpStuId = (int)$db->lastInsertId();
    $db->execute("INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) VALUES (?, ?, 'Tmp Tamper Lecturer', ?, 'lecturer', 1, 0, 'active')", ["tamper_lec_{$uniq}", $hash, "tamper_lec_{$uniq}@example.test"]);
    $tmpLecId = (int)$db->lastInsertId();
    $db->execute("INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) VALUES (?, ?, 'Tmp Tamper Admin', ?, 'admin', 1, 0, 'active')", ["tamper_adm_{$uniq}", $hash, "tamper_adm_{$uniq}@example.test"]);
    $tmpAdminId = (int)$db->lastInsertId();

    $db->execute("INSERT INTO topics (lecturer_id, title, description, type, status, approval_status) VALUES (?, ?, 'Tmp Desc', 'thesis', 'open', 'approved')", [$tmpLecId, "Tmp Integrity Topic {$uniq}"]);
    $tmpTopicId = (int)$db->lastInsertId();

    $db->execute("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, final_submission_status, post_defense_status, grading_status) VALUES (?, ?, ?, 'completed', 'approved', 'approved', 'verified', 'finalized')", [$tmpStuId, $tmpTopicId, $tmpLecId]);
    $tmpRegId = (int)$db->lastInsertId();
    $db->execute("INSERT INTO grades (registration_id, type, final_score) VALUES (?, 'thesis', 8.50)", [$tmpRegId]);

    AcademicCredentialBridge::change($tmpAdminId, $tmpRegId, 'build');
    AcademicCredentialBridge::change($tmpAdminId, $tmpRegId, 'confirm');
    AcademicCredentialBridge::change($tmpAdminId, $tmpRegId, 'issue');
    $tmpActive = AcademicCredentialBridge::change($tmpAdminId, $tmpRegId, 'activate');
    $tmpCredId = (int)$tmpActive['id'];
    $tmpToken = (string)$tmpActive['verification_id'];

    // Vector 2: Mutate academic_credentials.snapshot directly without recomputing snapshot_hash or signature
    $forgedSnap = json_decode((string)$tmpActive['snapshot'], true, 512, JSON_THROW_ON_ERROR);
    $forgedSnap['final_score'] = '10.00';
    $canonicalForged = (new Rfc8785Canonicalizer())->canonicalize($forgedSnap);
    $db->execute("UPDATE academic_credentials SET snapshot = ? WHERE id = ?", [$canonicalForged, $tmpCredId]);

    $vec2Int = AcademicCredentialBridge::inspectIntegrity($tmpCredId);
    $vec2Pub = $credRepo->publicVerify($tmpToken);
    $check('Vector 2: Direct snapshot JSON edit triggers SNAPSHOT_HASH_MISMATCH + ED25519_SIGNATURE_INVALID + ACADEMIC_CORE_SCORE_DRIFT',
        ($vec2Int['tampered'] ?? false) === true
        && in_array('SNAPSHOT_HASH_MISMATCH', $vec2Int['reasons'] ?? [], true)
        && in_array('ED25519_SIGNATURE_INVALID', $vec2Int['reasons'] ?? [], true)
        && in_array('ACADEMIC_CORE_SCORE_DRIFT', $vec2Int['reasons'] ?? [], true)
        && ($vec2Pub['status'] ?? '') === 'TAMPERED');

    // Authenticated Student HTTP portal check during tamper state
    $cookieFile = tempnam(sys_get_temp_dir(), 'tamper_ck_');
    chmod($cookieFile, 0600);
    $loginResp = $httpCall("{$baseUrl}/login.php", $cookieFile, ['username' => "tamper_stu_{$uniq}", 'password' => $pw]);
    $resHttp = $httpCall("{$baseUrl}/student/results.php", $cookieFile);
    $credHttp = $httpCall("{$baseUrl}/student/academic-credential.php", $cookieFile);
    $epHttp = $httpCall("{$baseUrl}/student/e-profile.php", $cookieFile);
    $certHttp = $httpCall("{$baseUrl}/student/completion-certificate.php", $cookieFile);
    $check('Authenticated student portals (results, academic-credential, e-profile, certificate) render tamper alerts cleanly',
        $loginResp['status'] === 302
        && $resHttp['status'] === 200 && str_contains($resHttp['body'], 'DATA_TAMPERED')
        && $credHttp['status'] === 200 && str_contains($credHttp['body'], 'DATA_TAMPERED')
        && $epHttp['status'] === 200 && str_contains($epHttp['body'], 'DATA_TAMPERED')
        && $certHttp['status'] === 200 && str_contains($certHttp['body'], 'DATA_TAMPERED')
        && !str_contains($certHttp['body'], 'Đã xác thực chữ ký điện tử'));

    // Vector 3: Recompute valid snapshot_hash over forged snapshot WITHOUT Ed25519 private key
    $recomputedHash = hash('sha256', $canonicalForged);
    $db->execute("UPDATE grades SET final_score = 10.00 WHERE registration_id = ?", [$tmpRegId]);
    $db->execute("UPDATE academic_credentials SET snapshot_hash = ? WHERE id = ?", [$recomputedHash, $tmpCredId]);
    $vec3Int = AcademicCredentialBridge::inspectIntegrity($tmpCredId);
    $check('Vector 3: Even when snapshot_hash + grade are forged together, Ed25519 signature check fails closed',
        ($vec3Int['tampered'] ?? false) === true
        && !in_array('SNAPSHOT_HASH_MISMATCH', $vec3Int['reasons'] ?? [], true)
        && !in_array('ACADEMIC_CORE_SCORE_DRIFT', $vec3Int['reasons'] ?? [], true)
        && in_array('ED25519_SIGNATURE_INVALID', $vec3Int['reasons'] ?? [], true));
} finally {
    if ($cookieFile !== null && is_file($cookieFile)) {
        @unlink($cookieFile);
    }
    if ($tmpCredId > 0) {
        $db->execute("DELETE FROM audit_logs WHERE entity_type = 'academic_credentials' AND entity_id = ?", [$tmpCredId]);
        $db->execute("DELETE FROM academic_credentials WHERE id = ?", [$tmpCredId]);
    }
    if ($tmpRegId > 0) {
        $db->execute("DELETE FROM grades WHERE registration_id = ?", [$tmpRegId]);
        $db->execute("DELETE FROM registrations WHERE id = ?", [$tmpRegId]);
    }
    if ($tmpTopicId > 0) {
        $db->execute("DELETE FROM topics WHERE id = ?", [$tmpTopicId]);
    }
    foreach ([$tmpStuId, $tmpLecId, $tmpAdminId] as $uid) {
        if ($uid > 0) {
            $db->execute("DELETE FROM audit_logs WHERE user_id = ?", [$uid]);
            $db->execute("DELETE FROM users WHERE id = ?", [$uid]);
        }
    }
}

$total = $passed + $failed;
echo "\n================================================================\n";
echo "ONCHAIN_AND_TAMPER_RESULTS: {$passed}/{$total} PASS, {$failed} FAIL\n";
echo "================================================================\n";
exit($failed === 0 ? 0 : 1);
