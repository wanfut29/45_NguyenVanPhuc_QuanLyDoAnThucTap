<?php
declare(strict_types=1);

/**
 * Automated Unit + Live HTTP Verification Suite for the Electronic Academic Profile
 * Student Academic Portfolio Redesign (/student/e-profile.php & ElectronicProfileView).
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config/db.php';

use SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;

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

// 1. Thesis Graduate Portfolio Showcase + Verified Sepolia Credential
$thesisProfile = new ElectronicAcademicProfile(101, 'STUDENT', [
    'identity' => [
        'full_name' => 'Đỗ Tuệ An',
        'student_code' => 'SV2200961',
        'class_name' => 'KTPM2022',
        'department' => 'Khoa Công nghệ Thông tin',
    ],
    'academic_summary' => [
        'gpa' => 3.62,
        'credits_accumulated' => 145,
        'total_credits_required' => 145,
        'thesis_eligible' => true,
    ],
    'graduation_path' => ['value' => 'THESIS'],
    'thesis' => [
        'availability' => 'AVAILABLE',
        'topic_title' => 'Kiến trúc Hồ sơ Học thuật Điện tử Hậu kiểm trên Chuỗi khối',
        'supervisor_name' => 'TS. Nguyễn Văn Giảng',
        'registration_status' => 'completed',
        'final_result' => ['final_score' => 8.4],
        'defense' => ['defense_date' => '2026-06-15 08:30:00'],
        'milestones' => [
            ['phase_name' => 'Đề cương chi tiết', 'status' => 'approved', 'submitted_at' => '2026-03-10 10:00:00'],
        ],
        'submissions' => [
            ['id' => 501, 'status' => 'approved', 'plagiarism_status' => 'verified', 'submitted_at' => '2026-06-01 16:00:00'],
        ],
    ],
    'internship' => ['availability' => 'NOT_APPLICABLE'],
    'integrity_evidence' => [
        'availability' => 'AVAILABLE',
        'tsa' => ['record_count' => 2],
        'copyright_record_count' => 1,
    ],
    'learning_journey' => [
        'events' => [
            ['type' => 'TOPIC_APPROVED', 'occurred_at' => '2026-02-20 09:00:00', 'data' => []],
            ['type' => 'MILESTONE_SUBMITTED', 'occurred_at' => '2026-03-10 10:00:00', 'data' => ['phase_name' => 'Đề cương chi tiết']],
        ],
    ],
], ['schema_version' => 'EP02-V1', 'authority' => 'SCHOOL_AUTHORITATIVE', 'status' => 'AVAILABLE']);

$validTx = '0x' . str_repeat('a1', 32);
$validRoot = '0x' . str_repeat('b2', 32);
$activeCredentials = [[
    'status' => 'ACTIVE',
    'version' => 1,
    'trust' => [
        'local' => 'LOCAL_PROOF_VALID',
        'chain' => 'CHAIN_ANCHOR_VERIFIED',
        'evidence' => [
            'status' => 'VERIFIED_ON_CHAIN',
            'chain_id' => 11155111,
            'receipt_status' => 1,
            'root_match' => true,
            'tx_hash' => $validTx,
            'merkle_root' => $validRoot,
            'batch_id' => 12,
            'block_number' => 7654321,
        ],
    ],
]];

$thesisHtml = ElectronicProfileView::render($thesisProfile, false, $activeCredentials, 'student');
$check('Hero card renders UTF-8 Vietnamese initials ĐA', str_contains($thesisHtml, '<div class="ep-portfolio-avatar" aria-hidden="true">ĐA</div>'));
$check('Hero card renders student identity, active pill, and Sepolia pill', str_contains($thesisHtml, 'ep-portfolio-hero') && str_contains($thesisHtml, 'ep-portfolio-pill--active') && str_contains($thesisHtml, 'ep-portfolio-pill--onchain'));
$check('V2 asymmetric 2-column body grid renders main-col and side-col', str_contains($thesisHtml, 'ep-portfolio-body-grid') && str_contains($thesisHtml, 'ep-portfolio-main-col') && str_contains($thesisHtml, 'ep-portfolio-side-col'));
$check('V3 Academic CV headings and natural Vietnamese provenance labels render cleanly', str_contains($thesisHtml, 'Academic CV')
    && str_contains($thesisHtml, 'Công trình &amp; Kinh nghiệm Tốt nghiệp')
    && str_contains($thesisHtml, 'Chứng nhận Số &amp; Blockchain')
    && str_contains($thesisHtml, 'Xác thực từ Nhà trường')
    && str_contains($thesisHtml, 'Minh chứng đã kiểm duyệt')
    && str_contains($thesisHtml, 'Sinh viên tự khai báo')
    && str_contains($thesisHtml, 'AI gợi ý tham khảo'));
$check('Student context renders hero toolbar and omits staff context banner', str_contains($thesisHtml, 'ep-portfolio-hero-toolbar') && !str_contains($thesisHtml, 'ep-portfolio-context-banner'));
$check('Thesis showcase renders --thesis modifier and formatted score 8.40 / 10', str_contains($thesisHtml, 'ep-portfolio-capstone--thesis') && str_contains($thesisHtml, '8.40 / 10'));
$check('Vault renders on-chain Sepolia box, Merkle root, and integrity chips', str_contains($thesisHtml, 'ep-portfolio-onchain-box') && str_contains($thesisHtml, $validRoot) && str_contains($thesisHtml, 'Dấu thời gian RFC 3161: 2 bản ghi xác thực'));
$check('All 5 provenance tiers appear with data-provenance attributes', str_contains($thesisHtml, 'data-provenance="SCHOOL_AUTHORITATIVE"')
    && str_contains($thesisHtml, 'data-provenance="EVIDENCE_BACKED"')
    && str_contains($thesisHtml, 'data-provenance="VERIFICATION_ONLY"')
    && str_contains($thesisHtml, 'data-provenance="SELF_DECLARED / STUDENT_PROVIDED"')
    && str_contains($thesisHtml, 'data-provenance="AI_SUGGESTED"'));

// 2. Enterprise Internship Graduate Showcase
$internshipProfile = new ElectronicAcademicProfile(102, 'STUDENT', [
    'identity' => ['full_name' => 'Nguyễn Hoàng Nam', 'student_code' => 'SV2300970'],
    'academic_summary' => ['gpa' => 3.40, 'credits_accumulated' => 138, 'total_credits_required' => 140, 'thesis_eligible' => false],
    'graduation_path' => ['value' => 'INTERNSHIP'],
    'thesis' => ['availability' => 'NOT_APPLICABLE'],
    'internship' => [
        'availability' => 'AVAILABLE',
        'topic_title' => 'Thực tập Kỹ sư Dữ liệu Doanh nghiệp B2B',
        'enterprise_name' => 'Công ty Cổ phần Công nghệ Số Mekong',
        'supervisor_name' => 'ThS. Lê Thị Hướng',
        'status' => 'completed',
        'final_result' => ['final_score' => 8.5],
        'enterprise_evaluation' => ['total_score' => 8.8],
        'weekly_reports' => [
            ['week_number' => 1, 'status' => 'approved', 'enterprise_verified_status' => 'verified'],
            ['week_number' => 2, 'status' => 'pending', 'enterprise_verified_status' => 'pending'],
        ],
        'submissions' => [],
    ],
    'learning_journey' => ['events' => []],
], ['status' => 'AVAILABLE']);

$internHtml = ElectronicProfileView::render($internshipProfile, false, [], 'student');
$check('Internship showcase renders --internship modifier and partner enterprise', str_contains($internHtml, 'ep-portfolio-capstone--internship') && str_contains($internHtml, 'Công ty Cổ phần Công nghệ Số Mekong'));
$check('Internship showcase renders enterprise evaluation score (8.80) as EVIDENCE_BACKED', str_contains($internHtml, 'Điểm đánh giá từ Doanh nghiệp') && str_contains($internHtml, '8.80'));
$check('Internship weekly strip distinguishes DN xác thực vs pending chip', str_contains($internHtml, 'Tuần 1 · DN xác thực') && str_contains($internHtml, 'ep-portfolio-week-chip--pending'));

// 3. Active Building Student + Anti-Fake-Zero Invariant
$buildingProfile = new ElectronicAcademicProfile(103, 'STUDENT', [
    'identity' => ['full_name' => 'Nguyễn Thành Châu', 'student_code' => 'SV2400003'],
    'academic_summary' => ['gpa' => null, 'credits_accumulated' => null, 'total_credits_required' => null, 'thesis_eligible' => false],
    'thesis' => ['availability' => 'NOT_AVAILABLE'],
    'internship' => ['availability' => 'NOT_AVAILABLE'],
    'learning_journey' => ['events' => []],
], ['status' => 'PARTIAL_DATA']);

$buildingHtml = ElectronicProfileView::render($buildingProfile, false, [], 'student');
$check('Building profile renders --building modifier and honest building heading', str_contains($buildingHtml, 'ep-portfolio-capstone--building') && str_contains($buildingHtml, 'Không gian trưng bày công trình học thuật đang được xây dựng'));
$check('Anti-Fake-Zero preserves exact GPA/Credits null adjacency and emits zero 0.00', str_contains($buildingHtml, '<dt>GPA</dt><dd data-raw-value="Chưa có dữ liệu">Chưa có dữ liệu</dd>')
    && str_contains($buildingHtml, '<dt>Tín chỉ tích lũy</dt><dd data-raw-value="Chưa có dữ liệu">Chưa có dữ liệu</dd>')
    && !str_contains($buildingHtml, '0.00')
    && !str_contains($buildingHtml, 'ep-portfolio-score-badge'));

// Supervisor filtered scope (no gpa/credits keys at all)
$filteredProfile = new ElectronicAcademicProfile(104, 'SUPERVISOR', [
    'identity' => ['full_name' => 'Trần Minh Tuấn'],
    'academic_summary' => [],
    'learning_journey' => ['events' => []],
], ['status' => 'PARTIAL_DATA']);
$lecturerHtml = ElectronicProfileView::render($filteredProfile, false, null, 'lecturer');
$check('Filtered supervisor projection shows Ngoài phạm vi hiển thị + staff banner, no student toolbar', str_contains($lecturerHtml, 'Ngoài phạm vi hiển thị')
    && str_contains($lecturerHtml, 'ep-portfolio-context-banner')
    && !str_contains($lecturerHtml, 'ep-portfolio-hero-toolbar'));

// 4. Print Mode Invariants
$printHtml = ElectronicProfileView::render($thesisProfile, true, $activeCredentials, 'student');
$check('Print mode sets ep-portfolio--print and strips <nav>, ep-actions, hero toolbar, and icon ligatures', str_contains($printHtml, 'ep-portfolio--print')
    && !str_contains($printHtml, '<nav')
    && !str_contains($printHtml, 'ep-actions')
    && !str_contains($printHtml, 'ep-portfolio-hero-toolbar')
    && !str_contains($printHtml, 'material-symbols-outlined'));

// 5. XSS Escaping Across Redesign Fields
$xss = '"><svg onload=alert(1)>';
$xssProfile = new ElectronicAcademicProfile(105, 'STUDENT', [
    'identity' => ['full_name' => $xss, 'student_code' => $xss, 'class_name' => $xss, 'department' => $xss],
    'academic_summary' => ['gpa' => $xss, 'credits_accumulated' => $xss, 'total_credits_required' => $xss],
    'internship' => [
        'availability' => 'AVAILABLE',
        'topic_title' => $xss,
        'enterprise_name' => $xss,
        'supervisor_name' => $xss,
        'status' => $xss,
        'enterprise_evaluation' => ['total_score' => $xss],
        'weekly_reports' => [['week_number' => $xss, 'status' => $xss]],
    ],
    'learning_journey' => ['events' => []],
], ['status' => $xss]);
$xssCreds = [[
    'status' => 'REVOKED',
    'revoked' => true,
    'revocation' => ['revoked_at' => $xss, 'reason' => $xss],
    'trust' => ['chain' => $xss],
]];
$xssHtml = ElectronicProfileView::render($xssProfile, false, $xssCreds, 'student');
$check('All portfolio redesign fields escape hostile SVG XSS payload', !str_contains($xssHtml, '<svg onload') && str_contains($xssHtml, '&lt;svg onload=alert(1)&gt;'));

// 6. Live HTTP 200 / 400 / 403 / 302 Checks on Apache (http://127.0.0.1)
$httpRequest = static function (string $url, ?string $cookieFile = null, ?array $postFields = null): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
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

$baseUrl = 'http://127.0.0.1';
$probe = $httpRequest("{$baseUrl}/login.php");
if ($probe['status'] !== 200) {
    $baseUrl = getenv('APP_URL') ?: 'http://localhost:8080';
}

$createdUsers = [];
$cookieFiles = [];
try {
    $unauth = $httpRequest("{$baseUrl}/student/e-profile.php");
    $check('Live HTTP: unauthenticated GET /student/e-profile.php redirects (302)', $unauth['status'] === 302 && str_contains($unauth['headers'], 'login.php'), "status={$unauth['status']}");

    $makeActor = static function (string $role) use (&$createdUsers): array {
        $uname = 'ep_redesign_' . $role . '_' . bin2hex(random_bytes(6));
        $pwd = bin2hex(random_bytes(16));
        execute(
            "INSERT INTO users(username, password, full_name, email, role, is_active, is_deleted, account_status)
             VALUES (?, ?, 'EP Portfolio Test Actor', ?, ?, 1, 0, 'active')",
            [$uname, password_hash($pwd, PASSWORD_DEFAULT), $uname . '@example.test', $role]
        );
        $id = (int)lastId();
        $createdUsers[] = $id;
        return ['id' => $id, 'username' => $uname, 'password' => $pwd];
    };

    $loginActor = static function (array $actor) use ($baseUrl, $httpRequest, &$cookieFiles): string {
        $cookie = tempnam(sys_get_temp_dir(), 'ep_port_');
        if ($cookie === false) {
            throw new RuntimeException('Unable to allocate temporary cookie file');
        }
        chmod($cookie, 0600);
        $cookieFiles[] = $cookie;
        $resp = $httpRequest("{$baseUrl}/login.php", $cookie, [
            'username' => $actor['username'],
            'password' => $actor['password'],
        ]);
        if ($resp['status'] !== 302) {
            throw new RuntimeException("Login failed with HTTP {$resp['status']}");
        }
        return $cookie;
    };

    $studentA = $makeActor('student');
    $studentB = $makeActor('student');
    $lecturer = $makeActor('lecturer');

    $cookieA = $loginActor($studentA);
    $cookieLecturer = $loginActor($lecturer);

    $ownResp = $httpRequest("{$baseUrl}/student/e-profile.php", $cookieA);
    $check('Live HTTP: authenticated student GET /student/e-profile.php returns HTTP 200 with portfolio shell', $ownResp['status'] === 200
        && str_contains($ownResp['body'], 'ep-shell-canvas')
        && str_contains($ownResp['body'], 'ep-portfolio-hero')
        && str_contains($ownResp['body'], '/assets/css/e-profile.css?v='), "status={$ownResp['status']}");

    $ownExplicit = $httpRequest("{$baseUrl}/student/e-profile.php?student_id={$studentA['id']}", $cookieA);
    $check('Live HTTP: own explicit student_id returns HTTP 200', $ownExplicit['status'] === 200, "status={$ownExplicit['status']}");

    $idorResp = $httpRequest("{$baseUrl}/student/e-profile.php?student_id={$studentB['id']}", $cookieA);
    $check('Live HTTP: cross-student IDOR GET /student/e-profile.php?student_id=other returns HTTP 403', $idorResp['status'] === 403, "status={$idorResp['status']}");

    $badParamResp = $httpRequest("{$baseUrl}/student/e-profile.php?student_id=invalid", $cookieA);
    $check('Live HTTP: malformed student_id returns HTTP 400', $badParamResp['status'] === 400, "status={$badParamResp['status']}");

    $printResp = $httpRequest("{$baseUrl}/student/e-profile-print.php", $cookieA);
    $check('Live HTTP: GET /student/e-profile-print.php returns HTTP 200 with standalone dossier and zero <nav>', $printResp['status'] === 200
        && str_contains($printResp['body'], 'ep-portfolio--print')
        && !str_contains($printResp['body'], '<nav')
        && !str_contains($printResp['body'], 'material-symbols-outlined'), "status={$printResp['status']}");

    $printIdor = $httpRequest("{$baseUrl}/student/e-profile-print.php?student_id={$studentB['id']}", $cookieA);
    $check('Live HTTP: cross-student IDOR on /student/e-profile-print.php returns HTTP 403', $printIdor['status'] === 403, "status={$printIdor['status']}");

    $lecturerDenied = $httpRequest("{$baseUrl}/student/e-profile.php", $cookieLecturer);
    $check('Live HTTP: non-student role denied on /student/e-profile.php (HTTP 403)', $lecturerDenied['status'] === 403, "status={$lecturerDenied['status']}");

    $verifyPublic = $httpRequest("{$baseUrl}/verify-e-profile.php");
    $check('Live HTTP: GET /verify-e-profile.php returns HTTP 200 with ep-page layout', $verifyPublic['status'] === 200 && str_contains($verifyPublic['body'], 'ep-proof-input'), "status={$verifyPublic['status']}");
} finally {
    foreach ($createdUsers as $uid) {
        execute('DELETE FROM audit_logs WHERE user_id = ?', [$uid]);
        execute('DELETE FROM users WHERE id = ?', [$uid]);
    }
    foreach ($cookieFiles as $cf) {
        if (is_file($cf)) {
            unlink($cf);
        }
    }
}

$total = $passed + $failed;
echo "\nEPROFILE_PORTFOLIO_REDESIGN: {$passed}/{$total} PASS, {$failed} FAIL\n";
exit($failed === 0 ? 0 : 1);
