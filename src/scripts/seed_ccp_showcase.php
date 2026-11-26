<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$dbBootstrap = is_file(__DIR__ . '/../config/db.php')
    ? __DIR__ . '/../config/db.php'
    : '/var/www/html/config/db.php';
require_once $dbBootstrap;
if (is_file(dirname($dbBootstrap) . '/../services/CopyrightService.php')) {
    require_once dirname($dbBootstrap) . '/../services/CopyrightService.php';
}

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Academic\Presentation\AcademicDocumentBridge;
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;
use SmartThesis\Modules\Submission\Infrastructure\LocalArtifactPath;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Modules\Trust\Presentation\TrustBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$activeDb = DatabaseConnection::resolveDatabaseName();
$allowQaSeed = getenv('ALLOW_QA_SEED') === '1' || getenv('FORCE_DB_NAME') !== false;
if ($activeDb !== 'st_cert_ccp_dev' && !$allowQaSeed) {
    fwrite(STDERR, "[ABORT] Showcase seed chỉ được chạy trên st_cert_ccp_dev hoặc với ALLOW_QA_SEED=1 / FORCE_DB_NAME (hiện tại: {$activeDb}).\n");
    exit(1);
}

$db = DatabaseConnection::getInstance();

$resolveUserByUsername = static function (string $username) use ($db, $activeDb): int {
    $u = $db->fetchOne('SELECT id FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1', [$username]);
    if (!$u) {
        fwrite(STDERR, "[ABORT] Thiếu tài khoản showcase username={$username} trong {$activeDb}.\n");
        exit(1);
    }
    return (int)$u['id'];
};

// Resolve canonical showcase actors dynamically by username (works on both Local st_cert_ccp_dev and OCI smart_thesis)
$adminId = $resolveUserByUsername('quantri01');
$secId   = $resolveUserByUsername('giaovu01');
$lec1Id  = $resolveUserByUsername('GV_CNTT001'); // PGS.TS. Nguyễn Quang Hải
$lec2Id  = $resolveUserByUsername('GV_KTPM001'); // TS. Trần Minh Tuấn
$lec3Id  = $resolveUserByUsername('GV_HTTT001'); // GVVĐ Đồ án 3

// Showcase Students:
// 1) CNTT2210001 (Trần Minh Khôi): Chuỗi Đồ án Học phần Tín chỉ + Đồ án/Khóa luận Tốt nghiệp (reg_id = 1)
// 2) KTPM2210001 (Lê Thanh Thảo): Chuỗi Đồ án Học phần Tín chỉ + Thực tập Tốt nghiệp B2B (reg_id = 2)
$sKhoi = $resolveUserByUsername('CNTT2210001');
$sThao = $resolveUserByUsername('KTPM2210001');
$sBao  = $resolveUserByUsername('HTTT2210001');
$sLinh = $resolveUserByUsername('KHMT2210001');
$mateRow = $db->fetchOne(
    "SELECT id FROM users
     WHERE role = 'student' AND is_active = 1 AND account_status = 'active' AND deleted_at IS NULL
       AND id NOT IN (?, ?, ?, ?)
     ORDER BY (username LIKE 'CNTT%') DESC, id ASC
     LIMIT 1",
    [$sKhoi, $sThao, $sBao, $sLinh]
);
if (!$mateRow) {
    fwrite(STDERR, "[ABORT] Không tìm thấy sinh viên active làm thành viên nhóm phụ trợ.\n");
    exit(1);
}
$sDat = (int)$mateRow['id'];

foreach ([1, 2, 3] as $rid) {
    $r = $db->fetchOne('SELECT id, semester, academic_year FROM registration_rounds WHERE id = ?', [$rid]);
    if (!$r) {
        fwrite(STDERR, "[ABORT] Thiếu registration_rounds ID={$rid}.\n");
        exit(1);
    }
}

$tmpFiles = [];
$createZip = static function (string $label, string $codeSeed) use (&$tmpFiles): array {
    $zipPath = tempnam(sys_get_temp_dir(), 'ccp_seed_');
    if ($zipPath === false) {
        throw new RuntimeException('Cannot allocate temporary ZIP path.');
    }
    $zipFile = $zipPath . '.zip';
    @unlink($zipPath);

    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Cannot create seed ZIP archive.');
    }
    $pdfText = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n"
        . "2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n"
        . "3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >>endobj\n"
        . "% Smart-Thesis Course Project Report: {$label}\n%%EOF\n";
    $zip->addFromString('bao_cao_do_an.pdf', $pdfText);
    $phpBody = "<?php\ndeclare(strict_types=1);\nclass {$codeSeed}Service {\n"
        . "    private array \$metrics = [];\n"
        . "    public function processPipeline(array \$items, string \$scope = '{$codeSeed}'): array {\n"
        . "        \$output = [];\n"
        . "        foreach (\$items as \$idx => \$item) {\n"
        . "            \$hash = hash('sha256', \$scope . ':' . \$idx . ':' . json_encode(\$item));\n"
        . "            \$output[] = ['index' => \$idx, 'digest' => substr(\$hash, 0, 16), 'valid' => true];\n"
        . "        }\n"
        . "        return \$output;\n"
        . "    }\n"
        . "}\n";
    $zip->addFromString("src/{$codeSeed}Service.php", $phpBody);
    $zip->close();

    $tmpFiles[] = $zipFile;
    return ['tmp_name' => $zipFile, 'name' => strtolower($codeSeed) . '_submission.zip'];
};

$ensureOutlinePdf = static function (int $regId, string $title) use ($db): void {
    $cur = $db->fetchOne('SELECT outline_status, outline_file FROM registrations WHERE id = ?', [$regId]);
    if ($cur && ($cur['outline_status'] ?? '') === 'approved' && !empty($cur['outline_file'])) {
        return;
    }
    $root = rtrim(LocalArtifactPath::root(), '/');
    $relDir = 'ccp_showcase/outlines';
    $absDir = $root . '/' . $relDir;
    if (!is_dir($absDir)) {
        @mkdir($absDir, 0775, true);
    }
    $fileName = sprintf('de_cuong_ccp_reg_%06d.pdf', $regId);
    $absPath = $absDir . '/' . $fileName;
    if (!is_file($absPath)) {
        $pdfBytes = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n"
            . "2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n"
            . "3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >>endobj\n"
            . "% Approved Course Project Outline reg={$regId}: {$title}\n%%EOF\n";
        file_put_contents($absPath, $pdfBytes);
        @chmod($absPath, 0644);
    }
    $sha = hash_file('sha256', $absPath) ?: hash('sha256', "outline-{$regId}");
    $localRef = 'local://' . $relDir . '/' . $fileName;
    $db->execute(
        "UPDATE registrations SET outline_file = ?, outline_content_hash = ?, outline_status = 'approved' WHERE id = ?",
        [$localRef, $sha, $regId]
    );
};

$ensureWeeklyReports = static function (int $regId, string $courseCode, string $topicTitle) use ($db): void {
    $cnt = (int)($db->fetchOne('SELECT COUNT(*) AS cnt FROM weekly_reports WHERE registration_id = ?', [$regId])['cnt'] ?? 0);
    if ($cnt >= 4) {
        return;
    }
    $weeks = [
        1 => [
            "Khảo sát bài toán thực tế, xác định phạm vi nghiệp vụ và đặc tả yêu cầu học phần {$courseCode}.",
            "Khởi tạo cấu trúc kho mã nguồn chuẩn hóa và tài liệu đặc tả kiến trúc cho đề tài: {$topicTitle}.",
            "Phạm vi đề tài rõ ràng, bám sát mục tiêu chuẩn đầu ra học phần {$courseCode}. Duyệt tiến độ tuần 1.",
        ],
        2 => [
            "Thiết kế lược đồ dữ liệu, giao diện API nội bộ và luồng kiểm soát trạng thái nghiệp vụ chính.",
            "Hoàn thiện tầng Domain/Application cốt lõi và bộ kiểm thử đơn vị cho các kịch bản biên.",
            "Thiết kế mô-đun mạch lạc, tuân thủ phân tách tầng Clean Architecture. Tiếp tục triển khai tích hợp.",
        ],
        3 => [
            "Tích hợp giao diện người dùng, xử lý bất đồng bộ, kiểm soát đồng thời và ghi vết kiểm toán.",
            "Chạy kiểm thử tích hợp end-to-end, tối ưu truy vấn SQL và đóng gói container thực nghiệm.",
            "Sản phẩm chạy ổn định trên dữ liệu thực nghiệm, tốc độ phản hồi tốt. Chuẩn bị báo cáo tổng kết.",
        ],
        4 => [
            "Tổng hợp kết quả thực nghiệm, đối chiếu chuẩn đầu ra học phần và hoàn thiện quyển thuyết minh PDF.",
            "Đóng gói mã nguồn sạch kèm hướng dẫn triển khai (.ZIP), sẵn sàng nghiệm thu và đóng dấu thời gian TSA.",
            "Hoàn thành đầy đủ tiến độ 4 giai đoạn của học phần {$courseCode}; đồng ý nghiệm thu cuối kỳ.",
        ],
    ];
    foreach ($weeks as $w => [$paper, $product, $comment]) {
        $exists = $db->fetchOne('SELECT id FROM weekly_reports WHERE registration_id = ? AND week_number = ? LIMIT 1', [$regId, $w]);
        if (!$exists) {
            $db->execute(
                "INSERT INTO weekly_reports (registration_id, week_number, report_paper, report_product, lecturer_comment, status, plagiarism_score)
                 VALUES (?, ?, ?, ?, ?, 'approved', ?)",
                [$regId, $w, $paper, $product, $comment, round(2.10 + $w * 0.35, 2)]
            );
        }
    }
};

$ensureSubmissionPolish = static function (int $regId, float $simScore = 3.20) use ($db): void {
    $sub = $db->fetchOne('SELECT id, file_path, plagiarism_score FROM submissions WHERE registration_id = ? ORDER BY id DESC LIMIT 1', [$regId]);
    if (!$sub) {
        return;
    }
    $subId = (int)$sub['id'];
    $db->execute(
        "UPDATE submissions
         SET status = 'approved',
             plagiarism_status = 'completed',
             plagiarism_score = COALESCE(plagiarism_score, ?),
             lecturer_comment = COALESCE(lecturer_comment, 'Hồ sơ báo cáo PDF và mã nguồn đạt chuẩn nghiệm thu cuối kỳ.')
         WHERE id = ?",
        [$simScore, $subId]
    );
    if (class_exists('CopyrightService')) {
        $hasLedger = $db->fetchOne('SELECT id FROM copyright_ledger WHERE submission_id = ? LIMIT 1', [$subId]);
        if (!$hasLedger && !empty($sub['file_path'])) {
            $resolved = str_starts_with((string)$sub['file_path'], 'local://')
                ? LocalArtifactPath::resolve((string)$sub['file_path'])
                : (is_file((string)$sub['file_path']) ? (string)$sub['file_path'] : null);
            if ($resolved !== null && is_file($resolved)) {
                (new CopyrightService())->notarize($subId, $resolved);
            }
        }
    }
};

$ensureCourse = static function (array $payload) use ($db, $adminId): int {
    $row = $db->fetchOne('SELECT id FROM courses WHERE course_code = ? AND deleted_at IS NULL', [$payload['course_code']]);
    if ($row) {
        return (int)$row['id'];
    }
    $res = AcademicBridge::createCourse($adminId, $payload);
    if ($res->isFailure()) {
        throw new RuntimeException("Create course {$payload['course_code']} failed: " . $res->getMessage());
    }
    return (int)($res->getData()['id'] ?? 0);
};

$ensureSection = static function (array $payload) use ($db, $adminId): array {
    $row = $db->fetchOne('SELECT * FROM course_sections WHERE section_code = ? AND deleted_at IS NULL', [$payload['section_code']]);
    if ($row) {
        return $row;
    }
    $createPayload = $payload;
    $createPayload['status'] = 'open';
    $res = AcademicBridge::createCourseSection($adminId, $createPayload);
    if ($res->isFailure()) {
        throw new RuntimeException("Create section {$payload['section_code']} failed: " . $res->getMessage());
    }
    $secIdVal = (int)($res->getData()['id'] ?? 0);
    return $db->fetchOne('SELECT * FROM course_sections WHERE id = ?', [$secIdVal]) ?: throw new RuntimeException('Missing created section');
};

$ensureTopic = static function (string $title, string $description, int $lecturerId, int $courseId, int $sectionId) use ($db): int {
    $row = $db->fetchOne(
        'SELECT id FROM topics WHERE section_id = ? AND title = ? AND deleted_at IS NULL LIMIT 1',
        [$sectionId, $title]
    );
    if ($row) {
        return (int)$row['id'];
    }
    $res = TopicBridge::createTopic([
        'title' => $title,
        'description' => $description,
        'type' => 'course_project',
        'course_id' => $courseId,
        'section_id' => $sectionId,
        'max_slots' => 10,
        'check_duplicate' => false,
    ], $lecturerId);
    if ($res->isFailure()) {
        throw new RuntimeException("Create topic {$title} failed: " . $res->getMessage());
    }
    return (int)($res->getData()['id'] ?? 0);
};

$ensureEnrollment = static function (int $sectionId, array $studentIds, bool $enforcePrerequisite) use ($db, $adminId): void {
    $missing = [];
    foreach ($studentIds as $sid) {
        $exists = $db->fetchOne(
            "SELECT id FROM course_section_enrollments WHERE section_id = ? AND student_id = ? AND status != 'dropped'",
            [$sectionId, $sid]
        );
        if (!$exists) {
            $missing[] = $sid;
        }
    }
    if ($missing !== []) {
        $res = AcademicBridge::enrollStudentsInSection($adminId, $sectionId, $missing, $enforcePrerequisite);
        if ($res->isFailure()) {
            throw new RuntimeException("Enroll section {$sectionId} failed: " . $res->getMessage());
        }
    }
};

$findRegInSection = static function (int $studentId, int $sectionId) use ($db): ?array {
    return $db->fetchOne(
        "SELECT * FROM registrations WHERE student_id = ? AND section_id = ? AND status NOT IN ('rejected','cancelled') ORDER BY id DESC LIMIT 1",
        [$studentId, $sectionId]
    );
};

try {
    echo "=== Seeding Dual Showcase Students (CCP Chains + Thesis/Internship) on {$activeDb} ===\n";

    // Enrich showcase personal skills & HR opt-in (strictly outside academic_credentials snapshot!)
    $db->execute(
        "UPDATE users SET skills = 'PHP; SQL; JavaScript; Linux; Clean Architecture; Docker' WHERE id = ?",
        [$sKhoi]
    );
    $db->execute(
        "UPDATE users SET skills = 'PHP; SQL; JavaScript; React; Microservices; Docker' WHERE id = ?",
        [$sThao]
    );
    foreach ([$sKhoi, $sThao] as $optUid) {
        $optKey = 'optin_candidate_' . $optUid;
        $hasOpt = $db->fetchOne('SELECT id FROM system_settings WHERE setting_key = ? LIMIT 1', [$optKey]);
        if (!$hasOpt) {
            $db->execute('INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)', [$optKey, '1', $optUid]);
        }
    }

    // 1. 4 Catalog Courses
    $ktpm1Id = $ensureCourse([
        'course_code' => 'KTPM3101',
        'course_name' => 'Đồ án 1: Phân tích & Thiết kế phần mềm',
        'department' => 'CNTT',
        'credits' => 2,
        'sequence_order' => 1,
        'prerequisite_course_id' => null,
        'default_grading_mode' => 'SUPERVISOR_ONLY',
        'default_min_team_size' => 1,
        'default_max_team_size' => 2,
        'description' => 'Đồ án học phần nền tảng về phân tích yêu cầu, UML và thiết kế kiến trúc phần mềm.',
    ]);
    $ktpm2Id = $ensureCourse([
        'course_code' => 'KTPM3202',
        'course_name' => 'Đồ án 2: Phát triển Hệ thống Web',
        'department' => 'CNTT',
        'credits' => 3,
        'sequence_order' => 2,
        'prerequisite_course_id' => $ktpm1Id,
        'default_grading_mode' => 'DUAL_EXAMINER',
        'default_min_team_size' => 2,
        'default_max_team_size' => 4,
        'description' => 'Xây dựng ứng dụng Web đa tầng theo nhóm 2-4 sinh viên, chấm 2 giảng viên (GVHD + GVVĐ).',
    ]);
    $ktpm3Id = $ensureCourse([
        'course_code' => 'KTPM3303',
        'course_name' => 'Đồ án 3: Hệ thống Phân tán & Cloud',
        'department' => 'CNTT',
        'credits' => 3,
        'sequence_order' => 3,
        'prerequisite_course_id' => $ktpm2Id,
        'default_grading_mode' => 'DUAL_EXAMINER',
        'default_min_team_size' => 1,
        'default_max_team_size' => 4,
        'description' => 'Kế thừa hệ thống từ Đồ án 2, mở rộng kiến trúc phân tán và triển khai container.',
    ]);
    $cnttSpecId = $ensureCourse([
        'course_code' => 'CNTT3105',
        'course_name' => 'Đồ án Chuyên ngành: Trí tuệ nhân tạo ứng dụng',
        'department' => 'CNTT',
        'credits' => 3,
        'sequence_order' => 1,
        'prerequisite_course_id' => null,
        'default_grading_mode' => 'SUPERVISOR_ONLY',
        'default_min_team_size' => 1,
        'default_max_team_size' => 2,
        'description' => 'Đồ án chuyên ngành AI/NLP ứng dụng, bắt buộc duyệt đề cương trước khi nộp sản phẩm.',
    ]);

    // =========================================================================
    // 2. Semester 1: HK1 2025-2026 (round_id = 1) — KTPM3101-01 (SUPERVISOR_ONLY)
    // =========================================================================
    $sec1 = $ensureSection([
        'course_id' => $ktpm1Id,
        'round_id' => 1,
        'section_code' => 'KTPM3101-01',
        'lecturer_id' => $lec1Id,
        'examiner_id' => null,
        'grading_mode' => 'SUPERVISOR_ONLY',
        'supervisor_weight' => 1.00,
        'examiner_weight' => 0.00,
        'min_team_size' => 1,
        'max_team_size' => 2,
        'max_students' => 45,
        'max_groups' => 25,
        'require_outline' => false,
        'allow_lineage_inheritance' => false,
    ]);
    $sec1Id = (int)$sec1['id'];
    AcademicBridge::updateCourseSection($sec1Id, ['status' => 'open']);

    $ensureEnrollment($sec1Id, [$sKhoi, $sThao, $sBao, $sLinh, $sDat], true);
    $topic1ThaoId = $ensureTopic(
        'Hệ thống Quản lý Đặt phòng & Lịch Thực hành Thông minh',
        'Phân tích nghiệp vụ, chuẩn hóa CSDL quan hệ và giao diện điều phối phòng thực hành Khoa CNTT.',
        $lec1Id,
        $ktpm1Id,
        $sec1Id
    );
    $topic1KhoiId = $ensureTopic(
        'Phân tích & Thiết kế kiến trúc mô-đun quản lý hồ sơ dịch vụ công trực tuyến',
        'Đặc tả Use Case, lược đồ tuần tự, chuẩn hóa CSDL quan hệ 3NF và mô hình hóa kiến trúc phân tầng Clean Architecture.',
        $lec1Id,
        $ktpm1Id,
        $sec1Id
    );

    $hk1Regs = [];
    $hk1Plan = [
        $sKhoi => ['topic_id' => $topic1KhoiId, 'score' => 8.80, 'seed' => 'CleanServiceDesignKhoi'],
        $sDat  => ['topic_id' => $topic1KhoiId, 'score' => 8.10, 'seed' => 'CleanServiceDesignDat'],
        $sThao => ['topic_id' => $topic1ThaoId, 'score' => 8.60, 'seed' => 'AlphaDesignThao'],
        $sBao  => ['topic_id' => $topic1ThaoId, 'score' => 8.20, 'seed' => 'AlphaDesignBao'],
        $sLinh => ['topic_id' => $topic1ThaoId, 'score' => 8.00, 'seed' => 'AlphaDesignLinh'],
    ];
    foreach ($hk1Plan as $sid => $cfg) {
        $reg = $findRegInSection($sid, $sec1Id);
        if (!$reg) {
            $regRes = RegistrationBridge::registerTopic($sid, $cfg['topic_id'], $sec1Id);
            if ($regRes->isFailure()) {
                throw new RuntimeException("HK1 register student {$sid} failed: " . $regRes->getMessage());
            }
            $newRegId = (int)$regRes->getData()['registration_id'];
            $appRes = RegistrationBridge::approveRegistration($newRegId, $lec1Id, true);
            if ($appRes->isFailure()) {
                throw new RuntimeException("HK1 approve reg {$newRegId} failed: " . $appRes->getMessage());
            }
            $reg = $findRegInSection($sid, $sec1Id);
        }
        $regId = (int)$reg['id'];
        $hk1Regs[$sid] = $regId;

        $tTitle = ($cfg['topic_id'] === $topic1KhoiId)
            ? 'Phân tích & Thiết kế kiến trúc mô-đun quản lý hồ sơ dịch vụ công trực tuyến'
            : 'Hệ thống Quản lý Đặt phòng & Lịch Thực hành Thông minh';
        $ensureWeeklyReports($regId, 'KTPM3101', $tTitle);

        $subExists = $db->fetchOne('SELECT id FROM submissions WHERE registration_id = ? LIMIT 1', [$regId]);
        if (!$subExists) {
            $zipData = $createZip("KTPM3101_SV{$sid}", $cfg['seed']);
            $subRes = SubmissionBridge::submitFinalThesis($sid, $regId, $zipData, 'Nộp báo cáo phân tích thiết kế & nguyên mẫu Đồ án 1 (HK1 2025-2026).');
            if ($subRes->isFailure()) {
                throw new RuntimeException("HK1 submit reg {$regId} failed: " . $subRes->getMessage());
            }
        }
        $ensureSubmissionPolish($regId, 2.85);

        $reg = $findRegInSection($sid, $sec1Id);
        if (($reg['grading_status'] ?? '') !== 'finalized') {
            $gradeRes = EvaluationBridge::saveCourseProjectGrade($lec1Id, ['lecturer'], $regId, [
                'supervisor_score' => $cfg['score'],
                'individual_adjustment' => 0.0,
                'remark' => 'Hoàn thành xuất sắc đặc tả UML, ERD và thiết kế kiến trúc Đồ án 1 (HK1 2025-2026).',
                'finalize' => true,
            ]);
            if ($gradeRes->isFailure()) {
                throw new RuntimeException("HK1 grade reg {$regId} failed: " . $gradeRes->getMessage());
            }
        }
        $db->execute("UPDATE registrations SET final_submission_status = 'approved' WHERE id = ?", [$regId]);
    }
    AcademicBridge::updateCourseSection($sec1Id, ['status' => 'closed']);

    // =========================================================================
    // 3. Semester 2: HK2 2025-2026 (round_id = 2) — KTPM3202-01 (DUAL_EXAMINER, Teams + Lineage from HK1)
    // =========================================================================
    $sec2 = $ensureSection([
        'course_id' => $ktpm2Id,
        'round_id' => 2,
        'section_code' => 'KTPM3202-01',
        'lecturer_id' => $lec1Id,
        'examiner_id' => $lec2Id,
        'grading_mode' => 'DUAL_EXAMINER',
        'supervisor_weight' => 0.60,
        'examiner_weight' => 0.40,
        'min_team_size' => 2,
        'max_team_size' => 4,
        'max_students' => 45,
        'max_groups' => 15,
        'require_outline' => false,
        'allow_lineage_inheritance' => true,
    ]);
    $sec2Id = (int)$sec2['id'];
    AcademicBridge::updateCourseSection($sec2Id, ['status' => 'open']);
    $ensureEnrollment($sec2Id, [$sKhoi, $sDat, $sThao, $sBao, $sLinh], true);

    // Team A (Lê Thanh Thảo + Bảo + Linh)
    $topic2ThaoId = $ensureTopic(
        'Nền tảng Đặt lịch & Cổng API Thanh toán Campus Web (Kế thừa Đồ án 1)',
        'Phát triển ứng dụng Web Full-stack từ bản thiết kế Đồ án 1 với REST API, RBAC và thanh toán thử nghiệm.',
        $lec1Id,
        $ktpm2Id,
        $sec2Id
    );
    $regThaoHk2 = $findRegInSection($sThao, $sec2Id);
    if (!$regThaoHk2) {
        $g2 = RegistrationBridge::getStudentGroupInSection($sThao, $sec2Id);
        if (!$g2) {
            $gRes = RegistrationBridge::createProjectGroup($sThao, $sec2Id, 'Nhóm Alpha Web Studio', 4);
            if ($gRes->isFailure()) {
                throw new RuntimeException('Create HK2 Thao group failed: ' . $gRes->getMessage());
            }
            $g2Data = $gRes->getData()['group'] ?? $gRes->getData();
            $g2Id = (int)$g2Data['id'];
            $joinCode = (string)$g2Data['join_code'];
            foreach ([$sBao, $sLinh] as $memberId) {
                if (!RegistrationBridge::getStudentGroupInSection($memberId, $sec2Id)) {
                    RegistrationBridge::joinProjectGroup($memberId, $sec2Id, $joinCode);
                }
            }
        } else {
            $g2Id = (int)$g2['id'];
        }
        $regRes2 = RegistrationBridge::registerTopic($sThao, $topic2ThaoId, $sec2Id, $g2Id, $hk1Regs[$sThao]);
        if ($regRes2->isFailure()) {
            throw new RuntimeException('HK2 Thao group register failed: ' . $regRes2->getMessage());
        }
        foreach ($regRes2->getData()['member_registration_ids'] ?? [] as $mRegId) {
            $curRow = $db->fetchOne('SELECT status FROM registrations WHERE id = ?', [(int)$mRegId]);
            if (($curRow['status'] ?? '') === 'pending') {
                RegistrationBridge::approveRegistration((int)$mRegId, $lec1Id, true);
            }
        }
        $regThaoHk2 = $findRegInSection($sThao, $sec2Id);
    }
    $hk2RegThao = (int)$regThaoHk2['id'];
    $hk2RegBao  = (int)($findRegInSection($sBao, $sec2Id)['id'] ?? 0);
    $hk2RegLinh = (int)($findRegInSection($sLinh, $sec2Id)['id'] ?? 0);
    foreach ([$hk2RegThao, $hk2RegBao, $hk2RegLinh] as $mRid) {
        if ($mRid > 0) {
            $ensureWeeklyReports($mRid, 'KTPM3202', 'Nền tảng Đặt lịch & Cổng API Thanh toán Campus Web (Kế thừa Đồ án 1)');
        }
    }
    if (!$db->fetchOne('SELECT id FROM submissions WHERE registration_id = ? LIMIT 1', [$hk2RegThao])) {
        $zipData2 = $createZip('KTPM3202_AlphaTeam', 'AlphaWebPortalV2');
        $subRes2 = SubmissionBridge::submitFinalThesis($sThao, $hk2RegThao, $zipData2, 'Sản phẩm nhóm Nhóm Alpha Web Studio — Đồ án 2 (HK2 2025-2026).');
        if ($subRes2->isFailure()) {
            throw new RuntimeException('HK2 Thao group submit failed: ' . $subRes2->getMessage());
        }
    }
    $ensureSubmissionPolish($hk2RegThao, 3.10);
    $regThaoHk2 = $findRegInSection($sThao, $sec2Id);
    if (($regThaoHk2['grading_status'] ?? '') !== 'finalized') {
        EvaluationBridge::saveCourseProjectGrade($lec2Id, ['lecturer'], $hk2RegThao, [
            'examiner_score' => 8.50,
            'remark' => 'Nhóm trình bày mạch lạc, API đáp ứng tốt kịch bản kiểm thử.',
        ]);
        $supRes = EvaluationBridge::saveCourseProjectGrade($lec1Id, ['lecturer'], $hk2RegThao, [
            'supervisor_score' => 8.50,
            'individual_adjustments' => [
                $hk2RegThao => 0.50,  // 9.00
                $hk2RegBao  => 0.00,  // 8.50
                $hk2RegLinh => -0.50, // 8.00
            ],
            'remark' => 'Nhóm 3 sinh viên phối hợp tốt; phân hóa đóng góp cá nhân rõ ràng (+0.50 / 0.00 / -0.50).',
            'finalize' => true,
        ]);
        if ($supRes->isFailure()) {
            throw new RuntimeException('HK2 Thao finalize failed: ' . $supRes->getMessage());
        }
    }
    foreach ([$hk2RegThao, $hk2RegBao, $hk2RegLinh] as $mRid) {
        if ($mRid > 0) {
            $db->execute("UPDATE registrations SET final_submission_status = 'approved' WHERE id = ?", [$mRid]);
        }
    }

    // Team B (Trần Minh Khôi + Võ Quốc Đạt)
    $topic2KhoiId = $ensureTopic(
        'Xây dựng cổng dịch vụ trực tuyến đa tầng & kiểm soát giao dịch đồng thời (Kế thừa Đồ án 1)',
        'Hiện thực hóa kiến trúc Clean Architecture trên nền PHP 8.3 & MySQL InnoDB Row Locking từ thiết kế Đồ án 1.',
        $lec1Id,
        $ktpm2Id,
        $sec2Id
    );
    $regKhoiHk2 = $findRegInSection($sKhoi, $sec2Id);
    if (!$regKhoiHk2) {
        $gk2 = RegistrationBridge::getStudentGroupInSection($sKhoi, $sec2Id);
        if (!$gk2) {
            $gkRes = RegistrationBridge::createProjectGroup($sKhoi, $sec2Id, 'Nhóm CleanWeb Core', 3);
            if ($gkRes->isFailure()) {
                throw new RuntimeException('Create HK2 Khoi group failed: ' . $gkRes->getMessage());
            }
            $gk2Data = $gkRes->getData()['group'] ?? $gkRes->getData();
            $gk2Id = (int)$gk2Data['id'];
            $gkJoin = (string)$gk2Data['join_code'];
            if (!RegistrationBridge::getStudentGroupInSection($sDat, $sec2Id)) {
                $jd = RegistrationBridge::joinProjectGroup($sDat, $sec2Id, $gkJoin);
                if ($jd->isFailure()) {
                    throw new RuntimeException('HK2 Dat join group failed: ' . $jd->getMessage());
                }
            }
        } else {
            $gk2Id = (int)$gk2['id'];
        }
        $regResK2 = RegistrationBridge::registerTopic($sKhoi, $topic2KhoiId, $sec2Id, $gk2Id, $hk1Regs[$sKhoi]);
        if ($regResK2->isFailure()) {
            throw new RuntimeException('HK2 Khoi group register failed: ' . $regResK2->getMessage());
        }
        foreach ($regResK2->getData()['member_registration_ids'] ?? [] as $mRegId) {
            $curRow = $db->fetchOne('SELECT status FROM registrations WHERE id = ?', [(int)$mRegId]);
            if (($curRow['status'] ?? '') === 'pending') {
                RegistrationBridge::approveRegistration((int)$mRegId, $lec1Id, true);
            }
        }
        $regKhoiHk2 = $findRegInSection($sKhoi, $sec2Id);
    }
    $hk2RegKhoi = (int)$regKhoiHk2['id'];
    $hk2RegDat  = (int)($findRegInSection($sDat, $sec2Id)['id'] ?? 0);
    foreach ([$hk2RegKhoi, $hk2RegDat] as $mRid) {
        if ($mRid > 0) {
            $ensureWeeklyReports($mRid, 'KTPM3202', 'Xây dựng cổng dịch vụ trực tuyến đa tầng & kiểm soát giao dịch đồng thời (Kế thừa Đồ án 1)');
        }
    }
    if (!$db->fetchOne('SELECT id FROM submissions WHERE registration_id = ? LIMIT 1', [$hk2RegKhoi])) {
        $zipDataK2 = $createZip('KTPM3202_CleanWebTeam', 'CleanWebConcurrencyV2');
        $subResK2 = SubmissionBridge::submitFinalThesis($sKhoi, $hk2RegKhoi, $zipDataK2, 'Sản phẩm nhóm Nhóm CleanWeb Core — Đồ án 2 (HK2 2025-2026).');
        if ($subResK2->isFailure()) {
            throw new RuntimeException('HK2 Khoi group submit failed: ' . $subResK2->getMessage());
        }
    }
    $ensureSubmissionPolish($hk2RegKhoi, 2.70);
    $regKhoiHk2 = $findRegInSection($sKhoi, $sec2Id);
    if (($regKhoiHk2['grading_status'] ?? '') !== 'finalized') {
        $exK2 = EvaluationBridge::saveCourseProjectGrade($lec2Id, ['lecturer'], $hk2RegKhoi, [
            'examiner_score' => 8.55,
            'remark' => 'Kiểm thử khóa dòng SELECT FOR UPDATE bài bản, bảo vệ vấn đáp thuyết phục.',
        ]);
        if ($exK2->isFailure()) {
            throw new RuntimeException('HK2 Khoi examiner grade failed: ' . $exK2->getMessage());
        }
        $supK2 = EvaluationBridge::saveCourseProjectGrade($lec1Id, ['lecturer'], $hk2RegKhoi, [
            'supervisor_score' => 8.80, // 0.6*8.80 + 0.4*8.55 = 8.70
            'individual_adjustments' => [
                $hk2RegKhoi => 0.40,  // Trần Minh Khôi: 9.10
                $hk2RegDat  => -0.20, // Võ Quốc Đạt: 8.50
            ],
            'remark' => 'Nhóm trưởng Trần Minh Khôi thiết kế tầng giao dịch rất chắc chắn (+0.40 -> 9.10).',
            'finalize' => true,
        ]);
        if ($supK2->isFailure()) {
            throw new RuntimeException('HK2 Khoi finalize failed: ' . $supK2->getMessage());
        }
    }
    foreach ([$hk2RegKhoi, $hk2RegDat] as $mRid) {
        if ($mRid > 0) {
            $db->execute("UPDATE registrations SET final_submission_status = 'approved' WHERE id = ?", [$mRid]);
        }
    }
    AcademicBridge::updateCourseSection($sec2Id, ['status' => 'closed']);

    // =========================================================================
    // 4. Semester 3: HK1 2026-2027 (round_id = 3)
    //    Section A: KTPM3303-01 (DUAL_EXAMINER, Lineage from HK2, remains 'open' with KHMT2210001 unallocated for DDSS)
    // =========================================================================
    $sec3 = $ensureSection([
        'course_id' => $ktpm3Id,
        'round_id' => 3,
        'section_code' => 'KTPM3303-01',
        'lecturer_id' => $lec1Id,
        'examiner_id' => $lec3Id,
        'grading_mode' => 'DUAL_EXAMINER',
        'supervisor_weight' => 0.60,
        'examiner_weight' => 0.40,
        'min_team_size' => 1,
        'max_team_size' => 4,
        'max_students' => 45,
        'max_groups' => 15,
        'require_outline' => false,
        'allow_lineage_inheritance' => true,
        'status' => 'open',
    ]);
    $sec3Id = (int)$sec3['id'];
    AcademicBridge::updateCourseSection($sec3Id, ['status' => 'open']);
    // Note: $sLinh (KHMT2210001) remains enrolled WITHOUT topic so Dean's DDSS risk card stays active!
    $ensureEnrollment($sec3Id, [$sKhoi, $sDat, $sThao, $sBao, $sLinh], true);

    // Team A in KTPM3303-01: Lê Thanh Thảo + Phạm Gia Bảo
    $topic3ThaoId = $ensureTopic(
        'Kiến trúc Microservices & Quan sát Phân tán Campus Cloud (Đồ án 3)',
        'Chuyển đổi hệ thống từ Đồ án 2 sang các microservice Docker, Redis Queue và Telemetry phân tán.',
        $lec1Id,
        $ktpm3Id,
        $sec3Id
    );
    $regThaoHk3 = $findRegInSection($sThao, $sec3Id);
    if (!$regThaoHk3) {
        $g3 = RegistrationBridge::getStudentGroupInSection($sThao, $sec3Id);
        if (!$g3) {
            $g3Res = RegistrationBridge::createProjectGroup($sThao, $sec3Id, 'Nhóm Cloud Microservices', 4);
            if ($g3Res->isFailure()) {
                throw new RuntimeException('Create HK3 Thao group failed: ' . $g3Res->getMessage());
            }
            $g3Data = $g3Res->getData()['group'] ?? $g3Res->getData();
            $g3Id = (int)$g3Data['id'];
            $joinCode3 = (string)$g3Data['join_code'];
            if (!RegistrationBridge::getStudentGroupInSection($sBao, $sec3Id)) {
                RegistrationBridge::joinProjectGroup($sBao, $sec3Id, $joinCode3);
            }
        } else {
            $g3Id = (int)$g3['id'];
        }
        $regRes3 = RegistrationBridge::registerTopic($sThao, $topic3ThaoId, $sec3Id, $g3Id, $hk2RegThao);
        if ($regRes3->isFailure()) {
            throw new RuntimeException('HK3 Thao group register failed: ' . $regRes3->getMessage());
        }
        $regThaoHk3 = $findRegInSection($sThao, $sec3Id);
    }
    $hk3RegThao = (int)$regThaoHk3['id'];
    $hk3RegBao  = (int)($findRegInSection($sBao, $sec3Id)['id'] ?? 0);
    foreach ([$hk3RegThao, $hk3RegBao] as $mRid) {
        if ($mRid > 0) {
            $mRow = $db->fetchOne('SELECT status FROM registrations WHERE id = ?', [$mRid]);
            if (($mRow['status'] ?? '') === 'pending') {
                RegistrationBridge::approveRegistration($mRid, $lec1Id, true);
            }
            $ensureWeeklyReports($mRid, 'KTPM3303', 'Kiến trúc Microservices & Quan sát Phân tán Campus Cloud (Đồ án 3)');
        }
    }
    if (!$db->fetchOne('SELECT id FROM submissions WHERE registration_id = ? LIMIT 1', [$hk3RegThao])) {
        $zipData3 = $createZip('KTPM3303_CampusCloud', 'CampusCloudTelemetryV3');
        $subRes3 = SubmissionBridge::submitFinalThesis($sThao, $hk3RegThao, $zipData3, 'Sản phẩm nhóm Nhóm Cloud Microservices — Đồ án 3 (HK1 2026-2027).');
        if ($subRes3->isFailure()) {
            throw new RuntimeException('HK3 Thao group submit failed: ' . $subRes3->getMessage());
        }
    }
    $ensureSubmissionPolish($hk3RegThao, 2.95);
    $regThaoHk3 = $findRegInSection($sThao, $sec3Id);
    if (($regThaoHk3['grading_status'] ?? '') !== 'finalized') {
        $exT3 = EvaluationBridge::saveCourseProjectGrade($lec3Id, ['lecturer'], $hk3RegThao, [
            'examiner_score' => 8.75,
            'remark' => 'Kiến trúc Docker Microservices & Distributed Tracing vận hành mượt, demo trực quan.',
        ]);
        if ($exT3->isFailure()) {
            throw new RuntimeException('HK3 Thao examiner grade failed: ' . $exT3->getMessage());
        }
        $supT3 = EvaluationBridge::saveCourseProjectGrade($lec1Id, ['lecturer'], $hk3RegThao, [
            'supervisor_score' => 8.90, // 0.6*8.90 + 0.4*8.75 = 8.84
            'individual_adjustments' => [
                $hk3RegThao => 0.36,  // Lê Thanh Thảo: 9.20
                $hk3RegBao  => -0.14, // Phạm Gia Bảo: 8.70
            ],
            'remark' => 'Hoàn thành xuất sắc chuỗi kế thừa 3 học kỳ (Đồ án 1 -> 2 -> 3); sẵn sàng bước vào Thực tập Tốt nghiệp.',
            'finalize' => true,
        ]);
        if ($supT3->isFailure()) {
            throw new RuntimeException('HK3 Thao finalize failed: ' . $supT3->getMessage());
        }
    }
    foreach ([$hk3RegThao, $hk3RegBao] as $mRid) {
        if ($mRid > 0) {
            $db->execute("UPDATE registrations SET final_submission_status = 'approved' WHERE id = ?", [$mRid]);
        }
    }

    // Team B in KTPM3303-01: Trần Minh Khôi + Võ Quốc Đạt
    $topic3KhoiId = $ensureTopic(
        'Triển khai kiến trúc chống gửi lặp giao dịch (Idempotency) & hàng đợi phân tán trên Docker (Đồ án 3)',
        'Kế thừa cổng dịch vụ từ Đồ án 2, bổ sung khóa phân tán, chống gửi lặp giao dịch và chịu lỗi dịch vụ.',
        $lec1Id,
        $ktpm3Id,
        $sec3Id
    );
    $regKhoiHk3 = $findRegInSection($sKhoi, $sec3Id);
    if (!$regKhoiHk3) {
        $gk3 = RegistrationBridge::getStudentGroupInSection($sKhoi, $sec3Id);
        if (!$gk3) {
            $gk3Res = RegistrationBridge::createProjectGroup($sKhoi, $sec3Id, 'Nhóm Distributed Ledger Lab', 3);
            if ($gk3Res->isFailure()) {
                throw new RuntimeException('Create HK3 Khoi group failed: ' . $gk3Res->getMessage());
            }
            $gk3Data = $gk3Res->getData()['group'] ?? $gk3Res->getData();
            $gk3Id = (int)$gk3Data['id'];
            $gk3Join = (string)$gk3Data['join_code'];
            if (!RegistrationBridge::getStudentGroupInSection($sDat, $sec3Id)) {
                $jd3 = RegistrationBridge::joinProjectGroup($sDat, $sec3Id, $gk3Join);
                if ($jd3->isFailure()) {
                    throw new RuntimeException('HK3 Dat join failed: ' . $jd3->getMessage());
                }
            }
        } else {
            $gk3Id = (int)$gk3['id'];
        }
        $regResK3 = RegistrationBridge::registerTopic($sKhoi, $topic3KhoiId, $sec3Id, $gk3Id, $hk2RegKhoi);
        if ($regResK3->isFailure()) {
            throw new RuntimeException('HK3 Khoi group register failed: ' . $regResK3->getMessage());
        }
        $regKhoiHk3 = $findRegInSection($sKhoi, $sec3Id);
    }
    $hk3RegKhoi = (int)$regKhoiHk3['id'];
    $hk3RegDat  = (int)($findRegInSection($sDat, $sec3Id)['id'] ?? 0);
    foreach ([$hk3RegKhoi, $hk3RegDat] as $mRid) {
        if ($mRid > 0) {
            $mRow = $db->fetchOne('SELECT status FROM registrations WHERE id = ?', [$mRid]);
            if (($mRow['status'] ?? '') === 'pending') {
                RegistrationBridge::approveRegistration($mRid, $lec1Id, true);
            }
            $ensureWeeklyReports($mRid, 'KTPM3303', 'Triển khai kiến trúc chống gửi lặp giao dịch (Idempotency) & hàng đợi phân tán trên Docker (Đồ án 3)');
        }
    }
    if (!$db->fetchOne('SELECT id FROM submissions WHERE registration_id = ? LIMIT 1', [$hk3RegKhoi])) {
        $zipDataK3 = $createZip('KTPM3303_IdempotencyCloud', 'IdempotentGatewayClusterV3');
        $subResK3 = SubmissionBridge::submitFinalThesis($sKhoi, $hk3RegKhoi, $zipDataK3, 'Sản phẩm nhóm Nhóm Distributed Ledger Lab — Đồ án 3 (HK1 2026-2027).');
        if ($subResK3->isFailure()) {
            throw new RuntimeException('HK3 Khoi group submit failed: ' . $subResK3->getMessage());
        }
    }
    $ensureSubmissionPolish($hk3RegKhoi, 2.40);
    $regKhoiHk3 = $findRegInSection($sKhoi, $sec3Id);
    if (($regKhoiHk3['grading_status'] ?? '') !== 'finalized') {
        $exK3 = EvaluationBridge::saveCourseProjectGrade($lec3Id, ['lecturer'], $hk3RegKhoi, [
            'examiner_score' => 8.75,
            'remark' => 'Cơ chế Idempotency Key và xử lý tranh chấp đồng thời đạt độ tin cậy cao, tiền đề trực tiếp cho KLTN.',
        ]);
        if ($exK3->isFailure()) {
            throw new RuntimeException('HK3 Khoi examiner grade failed: ' . $exK3->getMessage());
        }
        $supK3 = EvaluationBridge::saveCourseProjectGrade($lec1Id, ['lecturer'], $hk3RegKhoi, [
            'supervisor_score' => 9.00, // 0.6*9.00 + 0.4*8.75 = 8.90
            'individual_adjustments' => [
                $hk3RegKhoi => 0.30, // Trần Minh Khôi: 9.20
                $hk3RegDat  => 0.00, // Võ Quốc Đạt: 8.90
            ],
            'remark' => 'Hoàn thành xuất sắc chuỗi kế thừa 3 học kỳ (Đồ án 1 -> 2 -> 3), phát triển thẳng lên Khóa luận Tốt nghiệp.',
            'finalize' => true,
        ]);
        if ($supK3->isFailure()) {
            throw new RuntimeException('HK3 Khoi finalize failed: ' . $supK3->getMessage());
        }
    }
    foreach ([$hk3RegKhoi, $hk3RegDat] as $mRid) {
        if ($mRid > 0) {
            $db->execute("UPDATE registrations SET final_submission_status = 'approved' WHERE id = ?", [$mRid]);
        }
    }

    // =========================================================================
    // 5. Section B: CNTT3105-01 (SUPERVISOR_ONLY, require_outline = 1, remains 'open' with MMT2210001 unallocated)
    // =========================================================================
    $sec4 = $ensureSection([
        'course_id' => $cnttSpecId,
        'round_id' => 3,
        'section_code' => 'CNTT3105-01',
        'lecturer_id' => $lec1Id,
        'examiner_id' => null,
        'grading_mode' => 'SUPERVISOR_ONLY',
        'supervisor_weight' => 1.00,
        'examiner_weight' => 0.00,
        'min_team_size' => 1,
        'max_team_size' => 2,
        'max_students' => 45,
        'max_groups' => 25,
        'require_outline' => true,
        'allow_lineage_inheritance' => true,
        'status' => 'open',
    ]);
    $sec4Id = (int)$sec4['id'];
    AcademicBridge::updateCourseSection($sec4Id, ['status' => 'open']);
    // $sDat (MMT2210001) remains enrolled WITHOUT topic in CNTT3105-01 for DDSS open-section risk signal
    $ensureEnrollment($sec4Id, [$sKhoi, $sThao, $sDat], true);
    $topic4Id = $ensureTopic(
        'Trợ lý Hỏi Đáp Học vụ dựa trên RAG & Qdrant Vector Search',
        'Xây dựng pipeline trích xuất chỉ mục quy chế học vụ và sinh câu trả lời có dẫn nguồn.',
        $lec1Id,
        $cnttSpecId,
        $sec4Id
    );

    $specPlan = [
        $sKhoi => ['score' => 9.00, 'seed' => 'AcademicRagVectorKhoi', 'parent' => $hk3RegKhoi],
        $sThao => ['score' => 8.90, 'seed' => 'AcademicRagVectorThao', 'parent' => $hk3RegThao],
    ];
    $specRegs = [];
    foreach ($specPlan as $sid => $cfg) {
        $reg4 = $findRegInSection($sid, $sec4Id);
        if (!$reg4) {
            $regRes4 = RegistrationBridge::registerTopic($sid, $topic4Id, $sec4Id, null, $cfg['parent']);
            if ($regRes4->isFailure()) {
                throw new RuntimeException("CNTT3105 register {$sid} failed: " . $regRes4->getMessage());
            }
            RegistrationBridge::approveRegistration((int)$regRes4->getData()['registration_id'], $lec1Id, true);
            $reg4 = $findRegInSection($sid, $sec4Id);
        }
        $r4Id = (int)$reg4['id'];
        $specRegs[$sid] = $r4Id;
        if (($reg4['status'] ?? '') === 'pending') {
            RegistrationBridge::approveRegistration($r4Id, $lec1Id, true);
        }
        if (empty($reg4['parent_registration_id']) && $cfg['parent'] > 0) {
            $db->execute('UPDATE registrations SET parent_registration_id = ? WHERE id = ?', [$cfg['parent'], $r4Id]);
        }

        // Approve mandatory outline PDF before final ZIP submission!
        $ensureOutlinePdf($r4Id, 'Trợ lý Hỏi Đáp Học vụ dựa trên RAG & Qdrant Vector Search');
        $ensureWeeklyReports($r4Id, 'CNTT3105', 'Trợ lý Hỏi Đáp Học vụ dựa trên RAG & Qdrant Vector Search');

        if (!$db->fetchOne('SELECT id FROM submissions WHERE registration_id = ? LIMIT 1', [$r4Id])) {
            $zip4 = $createZip("CNTT3105_SV{$sid}", $cfg['seed']);
            $sub4 = SubmissionBridge::submitFinalThesis($sid, $r4Id, $zip4, 'Báo cáo & mã nguồn Đồ án Chuyên ngành AI/RAG đã duyệt đề cương.');
            if ($sub4->isFailure()) {
                throw new RuntimeException("CNTT3105 submit reg {$r4Id} failed: " . $sub4->getMessage());
            }
        }
        $ensureSubmissionPolish($r4Id, 2.55);

        $reg4 = $findRegInSection($sid, $sec4Id);
        if (($reg4['grading_status'] ?? '') !== 'finalized') {
            $g4 = EvaluationBridge::saveCourseProjectGrade($lec1Id, ['lecturer'], $r4Id, [
                'supervisor_score' => $cfg['score'],
                'individual_adjustment' => 0.0,
                'remark' => 'Đề cương và sản phẩm RAG/Qdrant hoàn thiện đầy đủ, trích dẫn nguồn chính xác, không bịa đặt.',
                'finalize' => true,
            ]);
            if ($g4->isFailure()) {
                throw new RuntimeException("CNTT3105 finalize reg {$r4Id} failed: " . $g4->getMessage());
            }
        }
        $db->execute("UPDATE registrations SET final_submission_status = 'approved' WHERE id = ?", [$r4Id]);
    }

    // =========================================================================
    // 5B. Normalize Chronological Curriculum Timestamps (Pre-Capstone Progression)
    //     KTPM3101 (Dec 2025) -> KTPM3202 (Mar 2026) -> KTPM3303 (May 2026) -> CNTT3105 (Jun 2026)
    //     Strictly precedes Capstone registration (2026-06-10 08:00:00).
    // =========================================================================
    $sectionTimelineMap = [
        $sec1Id => [
            'reg'  => '2025-09-05 08:30:00',
            'app'  => '2025-09-08 14:00:00',
            'sub'  => '2025-12-12 15:30:00',
            'wk'   => [1 => '2025-09-22 09:00:00', 2 => '2025-10-13 09:00:00', 3 => '2025-11-03 09:00:00', 4 => '2025-11-24 09:00:00'],
        ],
        $sec2Id => [
            'reg'  => '2026-01-16 08:30:00',
            'app'  => '2026-01-19 14:00:00',
            'sub'  => '2026-03-30 16:00:00',
            'wk'   => [1 => '2026-02-02 09:00:00', 2 => '2026-02-20 09:00:00', 3 => '2026-03-09 09:00:00', 4 => '2026-03-23 09:00:00'],
        ],
        $sec3Id => [
            'reg'  => '2026-04-03 08:30:00',
            'app'  => '2026-04-06 14:00:00',
            'sub'  => '2026-05-18 15:45:00',
            'wk'   => [1 => '2026-04-15 09:00:00', 2 => '2026-04-25 09:00:00', 3 => '2026-05-05 09:00:00', 4 => '2026-05-14 09:00:00'],
        ],
        $sec4Id => [
            'reg'  => '2026-04-10 09:00:00',
            'app'  => '2026-04-14 15:00:00',
            'sub'  => '2026-06-03 16:15:00',
            'wk'   => [1 => '2026-04-24 09:30:00', 2 => '2026-05-06 09:30:00', 3 => '2026-05-18 09:30:00', 4 => '2026-05-28 09:30:00'],
        ],
    ];
    foreach ($sectionTimelineMap as $tlSecId => $tlCfg) {
        $db->execute(
            "UPDATE registrations SET registration_date = ?, approved_at = ? WHERE section_id = ?",
            [$tlCfg['reg'], $tlCfg['app'], $tlSecId]
        );
        $db->execute(
            "UPDATE submissions s JOIN registrations r ON r.id = s.registration_id SET s.submitted_at = ? WHERE r.section_id = ?",
            [$tlCfg['sub'], $tlSecId]
        );
        foreach ($tlCfg['wk'] as $wkNum => $wkTs) {
            $db->execute(
                "UPDATE weekly_reports wr JOIN registrations r ON r.id = wr.registration_id SET wr.created_at = ? WHERE r.section_id = ? AND wr.week_number = ?",
                [$wkTs, $tlSecId, $wkNum]
            );
        }
    }

    // =========================================================================
    // 6. Issue & Verify RFC 3161 TSA Timestamps on ALL Completed Course Projects
    // =========================================================================
    $allCompletedCpRegs = array_values(array_unique(array_filter([
        $hk1Regs[$sKhoi] ?? 0,
        $hk1Regs[$sDat] ?? 0,
        $hk1Regs[$sThao] ?? 0,
        $hk1Regs[$sBao] ?? 0,
        $hk1Regs[$sLinh] ?? 0,
        $hk2RegKhoi,
        $hk2RegDat,
        $hk2RegThao,
        $hk2RegBao,
        $hk2RegLinh,
        $hk3RegKhoi,
        $hk3RegDat,
        $hk3RegThao,
        $hk3RegBao,
        $specRegs[$sKhoi] ?? 0,
        $specRegs[$sThao] ?? 0,
    ])));
    $tsaVerifiedCount = 0;
    foreach ($allCompletedCpRegs as $cpRegId) {
        $tsaRes = TrustBridge::timestampCourseProjectArtifact($cpRegId);
        $tsaVer = TrustBridge::verifyCourseProjectTimestamp($cpRegId);
        if (!empty($tsaVer['valid'])) {
            $tsaVerifiedCount++;
            $serial = $tsaRes['tsa_serial'] ?? ($tsaRes['evidence']['nonce'] ?? null);
            if ($serial) {
                $db->execute('UPDATE submissions SET tsa_serial = COALESCE(tsa_serial, ?) WHERE registration_id = ?', [(string)$serial, $cpRegId]);
            }
        }
    }

    // =========================================================================
    // 7. Complete Capstone Dossiers for reg_id = 1 (Thesis) & reg_id = 2 (Internship)
    //    WITHOUT touching any field hashed in academic_credentials (6, 7, 20)!
    // =========================================================================
    $ensureSubmissionPolish(1, 3.15);
    $ensureSubmissionPolish(2, 3.80);

    // Ensure issued QR Introduction Letter + 8 verified Enterprise Weekly Reports for KTPM2210001 (reg_id = 2)
    $eiRow = $db->fetchOne('SELECT * FROM enterprise_internships WHERE registration_id = 2 AND student_id = ? LIMIT 1', [$sThao]);
    if ($eiRow) {
        $entId = (int)$eiRow['enterprise_id'];
        $iid = (int)$eiRow['id'];
        $taId = !empty($eiRow['application_id']) ? (int)$eiRow['application_id'] : null;

        $activeLetter = RegistrationBridge::getActiveIntroductionLetter($sThao);
        if (!$activeLetter) {
            $reqL = RegistrationBridge::requestIntroductionLetter($sThao, $entId, 2, $taId);
            if ($reqL->isSuccess()) {
                $letterId = (int)($reqL->getData()['letter_id'] ?? 0);
                if ($letterId > 0) {
                    RegistrationBridge::issueIntroductionLetter($letterId, 'GGT-CNTT-2026-B01');
                    $activeLetter = RegistrationBridge::getActiveIntroductionLetter($sThao);
                }
            }
        }
        if ($activeLetter && ($activeLetter['onboarded_status'] ?? '') !== 'onboarded') {
            $db->execute(
                "UPDATE introduction_letters SET onboarded_status = 'onboarded', onboarded_at = '2026-07-02 08:30:00' WHERE id = ?",
                [(int)$activeLetter['id']]
            );
        }

        for ($w = 1; $w <= 8; $w++) {
            $hasEwr = $db->fetchOne('SELECT id FROM enterprise_weekly_reports WHERE internship_id = ? AND week_number = ? LIMIT 1', [$iid, $w]);
            if (!$hasEwr) {
                $db->execute(
                    "INSERT INTO enterprise_weekly_reports
                        (internship_id, week_number, report_paper, report_product, lecturer_comment, company_comment, status, plagiarism_score, enterprise_verified_status, enterprise_comment, verified_at)
                     VALUES (?, ?, ?, ?, ?, ?, 'approved', ?, 'verified', ?, '2026-09-15 16:00:00')",
                    [
                        $iid,
                        $w,
                        "Báo cáo thực tập tuần {$w}: Phân tích, phát triển và kiểm thử phân hệ quản lý hạn mức tài nguyên & Deterministic Seeding tại Cửu Long Tech.",
                        "Pull Request tuần {$w} đã qua Code Review nội bộ doanh nghiệp, tích hợp CI/CD không phát sinh lỗi hồi quy.",
                        "Tiến độ thực tập tuần {$w} bám sát đề cương được duyệt.",
                        "Thực tập sinh chủ động, tuân thủ tốt quy trình Agile/Scrum của công ty.",
                        round(2.20 + $w * 0.15, 2),
                        "Xác nhận hoàn thành khối lượng công việc tuần {$w} tại Công ty Cổ phần Phần mềm Cửu Long Tech.",
                    ]
                );
            } else {
                $db->execute(
                    "UPDATE enterprise_weekly_reports
                     SET status = 'approved',
                         enterprise_verified_status = 'verified',
                         verified_at = COALESCE(verified_at, '2026-09-15 16:00:00'),
                         enterprise_comment = COALESCE(enterprise_comment, 'Xác nhận hoàn thành tốt tiến độ thực tập tại doanh nghiệp.')
                     WHERE id = ?",
                    [(int)$hasEwr['id']]
                );
            }
        }
    }

    // Ensure 7/7 SIGNED_APP_DOCUMENT CTUT Internship forms on registration_id = 2 if keyring is configured
    $keyringPath = getenv('ACADEMIC_DOCUMENT_SIGNING_KEYRING') ?: '/var/lib/smart-thesis/academic_keyring.json';
    $reg2SignedCount = 0;
    if (is_file($keyringPath) && is_readable($keyringPath)) {
        $wf = AcademicDocumentBridge::workflow();
        $existingDocs2 = $wf->listing($secId, ['registration_id' => 2]);
        $existingByCode = [];
        foreach ($existingDocs2 as $d) {
            if (($d['app_status'] ?? '') === 'SIGNED_APP_DOCUMENT') {
                $existingByCode[(string)$d['template_code']] = (int)$d['id'];
            }
        }

        $ctx2 = $wf->context($secId, ['registration_id' => 2]);
        $slots2 = $ctx2['slots'] ?? [];
        $entMember = $db->fetchOne(
            "SELECT em.account_id FROM enterprise_internships ei
             JOIN enterprise_memberships em ON em.enterprise_id = ei.enterprise_id AND em.status = 'active'
             WHERE ei.registration_id = 2 AND ei.student_id = ? ORDER BY em.id LIMIT 1",
            [$sThao]
        );
        $entActorId = (int)($entMember['account_id'] ?? 0);

        // Ensure all required actors for reg_id=2 have Ed25519 keys with registration_id=2 in keyring
        if (is_writable($keyringPath)) {
            $ring = json_decode((string)file_get_contents($keyringPath), true, 64, JSON_THROW_ON_ERROR);
            $neededActors = array_values(array_unique(array_filter([
                $secId,
                $sThao,
                (int)($slots2['supervisor'] ?? 0),
                (int)($slots2['examiner'] ?? 0),
                (int)($slots2['chair'] ?? 0),
                (int)($slots2['secretary'] ?? 0),
                $entActorId,
            ])));
            $ringChanged = false;
            $allTemplates = ['BM11','BM12','BM13','BM14','BM15','BM16','BM17','BM18','BM21','BM22','BM23A','BM23B','BM24','BM25','BM26A','BM26B','BM31','BM32'];
            $allSlots = ['delegated','student','supervisor','examiner','assessor','chair','secretary','enterprise'];
            $keyClass = (getenv('APP_ENV') === 'test') ? 'SYNTHETIC_TEST_ONLY' : 'OPERATOR_CONFIGURED_APPLICATION_KEY';

            foreach ($neededActors as $aid) {
                $kStr = (string)$aid;
                if (!isset($ring['keys'][$kStr])) {
                    $kp = sodium_crypto_sign_keypair();
                    $ring['keys'][$kStr] = [
                        'classification' => $keyClass,
                        'delegation_reference' => 'CTUT-CNTT-DEMO-DELEGATION-2026',
                        'private_hex' => bin2hex(sodium_crypto_sign_secretkey($kp)),
                        'public_hex' => bin2hex(sodium_crypto_sign_publickey($kp)),
                        'allowed_templates' => $allTemplates,
                        'allowed_slots' => $allSlots,
                        'scopes' => ['round_id' => [1, 2, 3], 'registration_id' => [2]],
                    ];
                    $ringChanged = true;
                } else {
                    if (!in_array(2, $ring['keys'][$kStr]['scopes']['registration_id'] ?? [], true)) {
                        $ring['keys'][$kStr]['scopes']['registration_id'][] = 2;
                        $ringChanged = true;
                    }
                    foreach (['BM11','BM18','BM22','BM23B','BM26A','BM26B','BM32'] as $tplCode) {
                        if (!in_array($tplCode, $ring['keys'][$kStr]['allowed_templates'] ?? [], true)) {
                            $ring['keys'][$kStr]['allowed_templates'][] = $tplCode;
                            $ringChanged = true;
                        }
                    }
                    foreach ($allSlots as $sl) {
                        if (!in_array($sl, $ring['keys'][$kStr]['allowed_slots'] ?? [], true)) {
                            $ring['keys'][$kStr]['allowed_slots'][] = $sl;
                            $ringChanged = true;
                        }
                    }
                }
            }
            if ($ringChanged) {
                file_put_contents($keyringPath, json_encode($ring, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
                @chmod($keyringPath, 0600);
            }
        }

        $bm26aFields = [
            'attendance' => 'Sinh viên thực tập đầy đủ 100% số buổi theo lịch làm việc từ 01/07/2026 đến 05/10/2026, đúng giờ, không vắng không phép.',
            'attitude' => 'Chấp hành nghiêm chỉnh nội quy bảo mật mã nguồn, quy định an toàn thông tin và văn hóa doanh nghiệp tại Cửu Long Tech.',
            'soft_skills' => 'Giao tiếp chuyên nghiệp trong các buổi Daily Standup/Sprint Review, chủ động phối hợp nhóm kỹ sư Backend và QA.',
            'professional_knowledge' => 'Nắm vững kiến trúc dịch vụ phân tán, cơ chế cân bằng tải và tái lập dữ liệu kiểm thử tất định (Deterministic Seeding).',
            'comment' => 'Thực tập sinh Lê Thanh Thảo hoàn thành xuất sắc nhiệm vụ được giao (9.10/10), đủ năng lực kỹ sư phần mềm chính thức.',
        ];
        for ($i = 1; $i <= 13; $i++) {
            $bm26aFields['criterion_' . $i] = ($i === 10) ? 'KHA' : 'GIOI';
        }

        $internshipForms = [
            'BM11' => [
                'creator' => $secId,
                'signers' => [['slot' => 'delegated', 'actor' => $secId]],
                'fields' => [
                    'purpose' => 'Liên hệ tiếp nhận và triển khai Thực tập Tốt nghiệp học kỳ HK2 năm học 2025-2026 cho sinh viên Lê Thanh Thảo (KTPM2210001).',
                    'recipient' => 'Ban Giám đốc & Phòng Kỹ thuật Phần mềm — Công ty Cổ phần Phần mềm Cửu Long Tech.',
                    'valid_until' => 'Có giá trị đến hết ngày 05/10/2026 (theo đợt Thực tập Tốt nghiệp HK2 2025-2026, GGT-CNTT-2026-B01).',
                ],
            ],
            'BM18' => [
                'creator' => $sThao,
                'signers' => [
                    ['slot' => 'student', 'actor' => $sThao],
                    ['slot' => 'supervisor', 'actor' => (int)($slots2['supervisor'] ?? $lec2Id)],
                ],
                'fields' => [
                    'reporting_period' => 'Tổng kết 12 tuần Thực tập Tốt nghiệp Doanh nghiệp (01/07/2026 – 20/09/2026).',
                    'completed_work' => 'Hoàn thành phân hệ quản lý hạn mức tài nguyên, bộ điều phối cân bằng tải tác vụ và cơ chế đóng băng hạt giống tất định (Deterministic Seeding); vượt qua kiểm thử tải tại Cửu Long Tech.',
                    'remaining_work' => 'Đã hoàn thành 100% các hạng mục theo đề cương thực tập và biên bản nghiệm thu doanh nghiệp.',
                    'next_plan' => 'Bảo vệ chính thức trước Hội đồng chấm Thực tập Tốt nghiệp Khoa Công nghệ thông tin (Tiểu ban 05).',
                ],
            ],
            'BM22' => [
                'creator' => (int)($slots2['supervisor'] ?? $lec2Id),
                'signers' => [['slot' => 'supervisor', 'actor' => (int)($slots2['supervisor'] ?? $lec2Id)]],
                'fields' => [
                    'presentation' => 'Báo cáo thực tập trình bày khoa học, đúng quy chuẩn biểu mẫu Quyết định 339/QĐ-ĐHKTCN, sơ đồ kiến trúc và bảng số liệu rõ ràng.',
                    'drawings' => 'Đầy đủ sơ đồ kiến trúc phân hệ cấp phát tài nguyên, Sequence Diagram và lưu đồ Deterministic Seeding.',
                    'achievements' => 'Hoàn thành trọn vẹn 100% mục tiêu đề cương thực tập, sản phẩm được doanh nghiệp Cửu Long Tech đánh giá 9.10/10 và xác nhận ứng dụng thực tế.',
                    'limitations' => 'Có thể mở rộng thêm kịch bản benchmark đa vùng (multi-region) trong các phiên bản tiếp theo.',
                    'attitude' => 'Tác phong nghiêm túc, cầu thị, báo cáo định kỳ đầy đủ 12/12 tuần trên hệ thống Smart-Thesis và 8/8 tuần xác nhận doanh nghiệp.',
                    'conclusion' => 'Đồng ý cho sinh viên Lê Thanh Thảo bảo vệ Thực tập Tốt nghiệp trước Hội đồng (Điểm hướng dẫn đề xuất: 9.00/10).',
                ],
            ],
            'BM23B' => [
                'creator' => (int)($slots2['examiner'] ?? 0),
                'signers' => [['slot' => 'examiner', 'actor' => (int)($slots2['examiner'] ?? 0)]],
                'fields' => [
                    'presentation' => 'Quyển báo cáo Thực tập Tốt nghiệp mạch lạc, văn phong kỹ thuật chuẩn xác, trích dẫn tài liệu và minh chứng thực tập đầy đủ.',
                    'content_review' => 'Giải pháp quản lý hạn mức cấp phát tài nguyên kết hợp Deterministic Seeding giải quyết tốt bài toán tái lập môi trường kiểm thử tự động tại doanh nghiệp.',
                    'limitations' => 'Cần bổ sung thêm phân tích chi phí bộ nhớ khi lưu trữ snapshot trạng thái lớn.',
                    'conclusion' => 'Đạt yêu cầu chất lượng Thực tập Tốt nghiệp Kỹ sư Kỹ thuật Phần mềm; đề nghị Hội đồng thông qua (Điểm phản biện: 8.90/10).',
                ],
            ],
            'BM26A' => [
                'creator' => $entActorId,
                'signers' => [['slot' => 'enterprise', 'actor' => $entActorId]],
                'fields' => $bm26aFields,
            ],
            'BM26B' => [
                'creator' => $secId,
                'signers' => [['slot' => 'delegated', 'actor' => $secId]],
                'fields' => [
                    'source_evaluation' => 'Phiếu đánh giá thực tập doanh nghiệp BM26A đã ký xác thực của Công ty Cổ phần Phần mềm Cửu Long Tech (12/13 tiêu chí Giỏi, 01/13 tiêu chí Khá; điểm doanh nghiệp 9.10).',
                    'conversion_basis' => 'Áp dụng quy tắc quy đổi học phần Thực tập Tốt nghiệp theo Quyết định 339/QĐ-ĐHKTCN của Khoa Công nghệ thông tin (TP1 = 8.80, TP2 = 10.00, Điểm bảo vệ/phản biện = 8.95, Điểm tổng kết chốt sổ = 9.00).',
                    'conversion_review' => 'Hồ sơ minh chứng hợp lệ, chữ ký số doanh nghiệp và nhật ký tuần khớp 100% với bản chốt điểm Hội đồng Tiểu ban 05.',
                ],
            ],
            'BM32' => [
                'creator' => $sThao,
                'signers' => [
                    ['slot' => 'student', 'actor' => $sThao],
                    ['slot' => 'supervisor', 'actor' => (int)($slots2['supervisor'] ?? $lec2Id)],
                ],
                'fields' => [],
            ],
        ];

        foreach ($internshipForms as $code => $spec) {
            if (isset($existingByCode[$code]) || $spec['creator'] <= 0) {
                continue;
            }
            $reqCreate = hash('sha256', "showcase-reg2-create-{$code}-v1");
            $doc = $wf->create($spec['creator'], $code, ['registration_id' => 2], $spec['fields'], $reqCreate);
            $docId = (int)$doc['id'];
            $rev = (int)$doc['revision'];
            foreach ($spec['signers'] as $idx => $sg) {
                if ((int)$sg['actor'] <= 0) {
                    continue;
                }
                $reqSign = hash('sha256', "showcase-reg2-sign-{$code}-{$sg['slot']}-{$idx}-v1");
                $doc = $wf->sign((int)$sg['actor'], $docId, $rev, (string)$sg['slot'], $reqSign);
                $rev = (int)$doc['revision'];
            }
        }
        foreach ($wf->listing($secId, ['registration_id' => 2]) as $d) {
            if (($d['app_status'] ?? '') === 'SIGNED_APP_DOCUMENT') {
                $reg2SignedCount++;
            }
        }
    }

    // Verify legacy credentials 6, 7, 20 stayed untouched & zero course_project VC issued
    $countQuery = static fn (string $sql, array $args = []): int => (int)(($db->fetchOne($sql, $args)['cnt']) ?? 0);
    $credsCount = $countQuery("SELECT COUNT(*) AS cnt FROM academic_credentials WHERE id IN (6, 7, 20) AND status = 'ACTIVE'");
    $cpCredsCount = $countQuery("SELECT COUNT(*) AS cnt FROM academic_credentials ac JOIN registrations r ON r.id = ac.registration_id WHERE r.section_id IS NOT NULL");

    $summary = [
        'database' => $activeDb,
        'courses_count' => $countQuery('SELECT COUNT(*) AS cnt FROM courses WHERE deleted_at IS NULL'),
        'sections_count' => $countQuery('SELECT COUNT(*) AS cnt FROM course_sections WHERE deleted_at IS NULL'),
        'cntt2210001_completed_ccp' => $countQuery("SELECT COUNT(*) AS cnt FROM registrations WHERE student_id = ? AND section_id IS NOT NULL AND status = 'completed' AND grading_status = 'finalized'", [$sKhoi]),
        'ktpm2210001_completed_ccp' => $countQuery("SELECT COUNT(*) AS cnt FROM registrations WHERE student_id = ? AND section_id IS NOT NULL AND status = 'completed' AND grading_status = 'finalized'", [$sThao]),
        'cp_tsa_verified_count' => $tsaVerifiedCount,
        'reg1_signed_ctut_docs' => is_file($keyringPath) ? count(array_filter(AcademicDocumentBridge::workflow()->listing($secId, ['registration_id' => 1]), static fn ($d) => ($d['app_status'] ?? '') === 'SIGNED_APP_DOCUMENT')) : -1,
        'reg2_signed_ctut_docs' => $reg2SignedCount,
        'showcase_creds_intact' => $credsCount === 3,
        'zero_cp_vc_issued' => $cpCredsCount === 0,
    ];
    echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
} finally {
    foreach ($tmpFiles as $tf) {
        if (is_file($tf)) {
            @unlink($tf);
        }
    }
}
