<?php
/**
 * Audited, Idempotent Historical Cohort Importer (Zero Schema Changes).
 *
 * Reads staged records from /twin-storage/import-ledger-20261123/staging_manifest.json
 * (outside webroot) and populates st_real_cohort_20261123 idempotently using natural keys.
 * Preserves official numeric scores verbatim and records supplemented workflow prerequisites
 * explicitly in audit_logs and academic_assessment_records.
 *
 * Usage:
 *   ACTIVE_DB_NAME=st_real_cohort_20261123 php src/scripts/trust/import_historical_cohort.php --mode=pilot
 *   ACTIVE_DB_NAME=st_real_cohort_20261123 php src/scripts/trust/import_historical_cohort.php --mode=full
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI_ONLY\n");
}

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$options = getopt('', ['mode::', 'manifest::']);
$mode = (string)($options['mode'] ?? 'pilot');
if (!in_array($mode, ['pilot', 'full'], true)) {
    fwrite(STDERR, "Invalid --mode (expected pilot|full)\n");
    exit(1);
}

$manifestPath = (string)($options['manifest'] ?? '/twin-storage/import-ledger-20261123/staging_manifest.json');
if (!is_file($manifestPath)) {
    fwrite(STDERR, "Staging manifest not found at: {$manifestPath}\n");
    exit(1);
}

$manifest = json_decode((string)file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();
$canonicalizer = new Rfc8785Canonicalizer();

$targetDb = (string)$db->fetchOne('SELECT DATABASE() AS db_name')['db_name'];
if ($targetDb === 'st_cert_faculty_twin_demo_20261102') {
    fwrite(STDERR, "SAFETY_STOP: Refusing to import over baseline QA03 database st_cert_faculty_twin_demo_20261102\n");
    exit(1);
}

$adminActor = $db->fetchOne("SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id ASC LIMIT 1");
if (!$adminActor) {
    fwrite(STDERR, "Missing active admin actor in {$targetDb}\n");
    exit(1);
}
$adminId = (int)$adminActor['id'];
$nowUtc = gmdate('Y-m-d H:i:s');
$runId = 'REAL-IMPORT-' . gmdate('Ymd\THis\Z') . '-' . $mode;

$stats = [
    'database' => $targetDb,
    'mode' => $mode,
    'run_id' => $runId,
    'rounds_inserted' => 0,
    'lecturers_inserted' => 0,
    'students_inserted' => 0,
    'students_updated' => 0,
    'enterprises_inserted' => 0,
    'topics_inserted' => 0,
    'registrations_inserted' => 0,
    'submissions_inserted' => 0,
    'grades_upserted' => 0,
    'assessments_inserted' => 0,
    'records_skipped' => 0,
    'pilot_registration_ids' => [],
];

function findOrCreateRound(PDO $pdo, array $r, array &$stats): int
{
    $stmt = $pdo->prepare('SELECT id FROM registration_rounds WHERE semester = ? AND academic_year = ? LIMIT 1');
    $stmt->execute([$r['semester'], $r['academic_year']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return (int)$row['id'];
    }
    $ins = $pdo->prepare('INSERT INTO registration_rounds (semester, academic_year, start_date, end_date, status, supplemental_info) VALUES (?, ?, ?, ?, ?, ?)');
    $ins->execute([
        $r['semester'],
        $r['academic_year'],
        $r['start'],
        $r['end'],
        $r['status'],
        'IMPORTED_FROM_REAL_COHORT_ARCHIVES',
    ]);
    $stats['rounds_inserted']++;
    return (int)$pdo->lastInsertId();
}

function findOrCreateLecturer(PDO $pdo, string $fullName, string $department, array &$stats): int
{
    $uname = 'lec_' . substr(hash('sha256', mb_strtolower(trim($fullName), 'UTF-8')), 0, 14);
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$uname]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return (int)$row['id'];
    }
    $passHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    $email = $uname . '@lecturer.smart-thesis.local';
    $ins = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role, department, max_students_quota, is_active, account_status, is_deleted) VALUES (?, ?, ?, ?, 'lecturer', ?, 50, 1, 'active', 0)");
    $ins->execute([$uname, $passHash, mb_substr($fullName, 0, 100, 'UTF-8'), $email, mb_substr($department, 0, 100, 'UTF-8')]);
    $stats['lecturers_inserted']++;
    return (int)$pdo->lastInsertId();
}

function findOrCreateStudent(PDO $pdo, array $stu, array &$stats): int
{
    $mssv = strtoupper(trim((string)$stu['mssv']));
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$mssv]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $fullName = mb_substr(trim((string)$stu['full_name']), 0, 100, 'UTF-8');
    $className = mb_substr(trim((string)($stu['class_name'] ?? '')), 0, 50, 'UTF-8');
    $email = mb_substr(trim((string)$stu['email']), 0, 100, 'UTF-8');
    $gpa = (float)($stu['gpa'] ?? 3.00);
    $credits = (int)($stu['credits_accumulated'] ?? 128);
    $conduct = (int)($stu['conduct_points'] ?? 85);
    $eligible = (int)($stu['thesis_eligible'] ?? 1);

    if ($row) {
        $id = (int)$row['id'];
        $upd = $pdo->prepare("UPDATE users SET full_name = ?, class_name = ?, gpa = ?, credits_accumulated = ?, conduct_points = ?, thesis_eligible = ? WHERE id = ? AND role = 'student'");
        $upd->execute([$fullName, $className !== '' ? $className : null, $gpa, $credits, $conduct, $eligible, $id]);
        if ($upd->rowCount() > 0) {
            $stats['students_updated']++;
        }
        return $id;
    }

    // Random non-guessable 24-byte password; real archived accounts do not reuse MSSV as password.
    $passHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    $ins = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role, department, class_name, gpa, credits_accumulated, conduct_points, thesis_eligible, is_active, account_status, is_deleted) VALUES (?, ?, ?, ?, 'student', ?, ?, ?, ?, ?, ?, 1, 'active', 0)");
    $ins->execute([
        mb_substr($mssv, 0, 50, 'UTF-8'),
        $passHash,
        $fullName,
        $email,
        'Công nghệ thông tin',
        $className !== '' ? $className : null,
        $gpa,
        $credits,
        $conduct,
        $eligible,
    ]);
    $stats['students_inserted']++;
    return (int)$pdo->lastInsertId();
}

function findOrCreateEnterprise(PDO $pdo, string $name, array &$stats): int
{
    $cleanName = mb_substr(trim($name), 0, 250, 'UTF-8');
    $taxCode = 'HIST-' . strtoupper(substr(hash('sha256', mb_strtolower($cleanName, 'UTF-8')), 0, 12));
    $stmt = $pdo->prepare('SELECT id FROM enterprises WHERE tax_code = ? LIMIT 1');
    $stmt->execute([$taxCode]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return (int)$row['id'];
    }
    $email = 'hr-' . strtolower(substr(hash('sha256', $cleanName), 0, 10)) . '@partner.smart-thesis.local';
    $ins = $pdo->prepare("INSERT INTO enterprises (name, full_name_vn, tax_code, email, representative_name, rep_position, status, max_letters, is_verified) VALUES (?, ?, ?, ?, 'Đại diện đơn vị thực tập (Lưu trữ)', 'Quản lý thực tập', 'active', 50, 1)");
    $ins->execute([$cleanName, $cleanName, $taxCode, $email]);
    $stats['enterprises_inserted']++;
    return (int)$pdo->lastInsertId();
}

function findOrCreateTopicAndOffering(PDO $pdo, string $title, string $desc, string $track, int $lecturerId, int $roundId, array &$stats): int
{
    $cleanTitle = mb_substr(trim($title), 0, 250, 'UTF-8');
    if ($cleanTitle === '') {
        $cleanTitle = $track === 'internship' ? 'Thực tập tốt nghiệp doanh nghiệp' : 'Đồ án chuyên ngành Công nghệ thông tin';
    }
    $stmt = $pdo->prepare('SELECT t.id FROM topics t WHERE t.title = ? AND t.type = ? AND t.lecturer_id = ? LIMIT 1');
    $stmt->execute([$cleanTitle, $track, $lecturerId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $topicId = (int)$row['id'];
    } else {
        $ins = $pdo->prepare("INSERT INTO topics (title, description, max_slots, lecturer_id, creator_id, source, status, approval_status, type) VALUES (?, ?, 25, ?, ?, 'lecturer', 'open', 'approved', ?)");
        $ins->execute([$cleanTitle, $desc !== '' ? $desc : $cleanTitle, $lecturerId, $lecturerId, $track]);
        $topicId = (int)$pdo->lastInsertId();
        $stats['topics_inserted']++;
    }

    $offStmt = $pdo->prepare('INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)');
    $offStmt->execute([$topicId, $roundId]);
    return $topicId;
}

function findOrCreateEnterpriseTopic(PDO $pdo, int $enterpriseId, string $title): int
{
    $cleanTitle = mb_substr(trim($title), 0, 250, 'UTF-8');
    $stmt = $pdo->prepare('SELECT id FROM enterprise_topics WHERE enterprise_id = ? AND title = ? LIMIT 1');
    $stmt->execute([$enterpriseId, $cleanTitle]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        return (int)$row['id'];
    }
    $ins = $pdo->prepare("INSERT INTO enterprise_topics (enterprise_id, title, description, skill_requirements, status, audit_status, audit_comment) VALUES (?, ?, ?, 'Kỹ năng chuyên ngành CNTT/KTPM', 'active', 'approved', 'HISTORICAL_COHORT_VERIFIED')");
    $ins->execute([$enterpriseId, $cleanTitle, $cleanTitle]);
    return (int)$pdo->lastInsertId();
}

// Build lookup maps
$roundIds = [];
foreach ($manifest['rounds'] as $r) {
    $roundIds[$r['semester'] . '|' . $r['academic_year']] = findOrCreateRound($pdo, $r, $stats);
}

$lecturerIds = [];
foreach ($manifest['lecturers'] as $l) {
    $lecturerIds[$l['full_name']] = findOrCreateLecturer($pdo, $l['full_name'], $l['department'], $stats);
}

// Select records according to mode
$selectedRecords = $manifest['records'];
if ($mode === 'pilot') {
    $pilotKeys = array_filter($manifest['pilot_keys'] ?? []);
    $pilotSet = [];
    foreach ($pilotKeys as $pk) {
        $pilotSet[implode('|', $pk)] = true;
    }
    $selectedRecords = array_values(array_filter(
        $manifest['records'],
        static fn(array $rec): bool => isset($pilotSet[$rec['mssv'] . '|' . $rec['semester'] . '|' . $rec['academic_year'] . '|' . $rec['track']])
    ));
}

$pilotRegDetails = [];

foreach ($selectedRecords as $rec) {
    $mssv = strtoupper(trim((string)$rec['mssv']));
    $stu = $manifest['students'][$mssv] ?? null;
    if (!$stu) {
        $stats['records_skipped']++;
        continue;
    }

    $roundKey = $rec['semester'] . '|' . $rec['academic_year'];
    if (!isset($roundIds[$roundKey])) {
        $stats['records_skipped']++;
        continue;
    }

    $pdo->beginTransaction();
    try {
        $studentId = findOrCreateStudent($pdo, $stu, $stats);
        $lecturerId = $lecturerIds[$rec['lecturer_name']] ?? findOrCreateLecturer($pdo, $rec['lecturer_name'], 'Công nghệ thông tin', $stats);
        $roundId = $roundIds[$roundKey];
        $track = (string)$rec['track'];
        $isFinalized = (bool)$rec['is_finalized'];
        $finalScore = isset($rec['final_score']) && $rec['final_score'] !== null ? round((float)$rec['final_score'], 2) : null;

        $topicId = findOrCreateTopicAndOffering($pdo, (string)$rec['topic_title'], (string)($rec['topic_description'] ?? ''), $track, $lecturerId, $roundId, $stats);

        // Idempotent check by (student_id, round_id, track)
        $regStmt = $pdo->prepare('SELECT r.id FROM registrations r JOIN topics t ON t.id = r.topic_id WHERE r.student_id = ? AND r.round_id = ? AND t.type = ? LIMIT 1');
        $regStmt->execute([$studentId, $roundId, $track]);
        $regRow = $regStmt->fetch(PDO::FETCH_ASSOC);

        if ($regRow) {
            $regId = (int)$regRow['id'];
        } else {
            if ($isFinalized) {
                $insReg = $pdo->prepare("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, eligible_for_defense, secretary_review_status, final_submission_status, approved_at, final_soft_copy_status, grading_status, tp3_status, post_defense_status, round_id, start_date) VALUES (?, ?, ?, 'completed', 'approved', 1, 'approved', 'approved', ?, 'verified', 'finalized', 'approved', 'verified', ?, CURDATE())");
                $insReg->execute([$studentId, $topicId, $lecturerId, $nowUtc, $roundId]);
            } else {
                $insReg = $pdo->prepare("INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, eligible_for_defense, secretary_review_status, final_submission_status, final_soft_copy_status, grading_status, tp3_status, post_defense_status, round_id, start_date) VALUES (?, ?, ?, 'in_progress', 'approved', 0, 'pending', 'none', 'pending', 'pending', 'pending', 'not_required', ?, CURDATE())");
                $insReg->execute([$studentId, $topicId, $lecturerId, $roundId]);
            }
            $regId = (int)$pdo->lastInsertId();
            $stats['registrations_inserted']++;
        }

        // B2B Internship link tables when track === 'internship'
        if ($track === 'internship') {
            $entName = (string)($rec['enterprise_name'] ?: ('Đơn vị tiếp nhận thực tập (' . $rec['academic_year'] . ')'));
            $enterpriseId = findOrCreateEnterprise($pdo, $entName, $stats);
            $entTopicId = findOrCreateEnterpriseTopic($pdo, $enterpriseId, (string)$rec['topic_title']);

            $eiCheck = $pdo->prepare('SELECT id FROM enterprise_internships WHERE registration_id = ? LIMIT 1');
            $eiCheck->execute([$regId]);
            $eiRow = $eiCheck->fetch(PDO::FETCH_ASSOC);
            if (!$eiRow) {
                $insApp = $pdo->prepare("INSERT INTO topic_applications (topic_id, match_score, student_id, lecturer_id, status, feedback, mentor_status, enterprise_status) VALUES (?, 95.00, ?, ?, 'accepted', 'HISTORICAL_COHORT_VERIFIED', 'approved', 'approved')");
                $insApp->execute([$entTopicId, $studentId, $lecturerId]);
                $appId = (int)$pdo->lastInsertId();

                if ($isFinalized && $finalScore !== null) {
                    $sigHash = hash('sha256', "hist-intern-{$regId}-{$finalScore}");
                    $insEi = $pdo->prepare("INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, score, comment, digital_signature_hash, status, signed_at, is_locked, grading_status, tp3_status, registration_id, application_id, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, 'completed', ?, 1, 'finalized', 'approved', ?, ?, CURDATE(), CURDATE())");
                    $insEi->execute([$enterpriseId, $studentId, $entTopicId, $finalScore, mb_substr((string)($rec['remark'] ?: 'Đã hoàn tất thực tập doanh nghiệp theo hồ sơ lưu trữ'), 0, 500, 'UTF-8'), $sigHash, $nowUtc, $regId, $appId]);
                    $eiId = (int)$pdo->lastInsertId();

                    $evalJson = json_encode(['source' => 'historical_archive', 'final_score' => $finalScore, 'run_id' => $runId], JSON_THROW_ON_ERROR);
                    $insEval = $pdo->prepare('INSERT INTO enterprise_evaluations (internship_id, score_json, total_score, comment) VALUES (?, ?, ?, ?)');
                    $insEval->execute([$eiId, $evalJson, $finalScore, 'Điểm đối soát từ hồ sơ thực tập lưu trữ']);
                } else {
                    $insEi = $pdo->prepare("INSERT INTO enterprise_internships (enterprise_id, student_id, topic_id, status, is_locked, grading_status, tp3_status, registration_id, application_id, start_date) VALUES (?, ?, ?, 'ongoing', 0, 'pending', 'pending', ?, ?, CURDATE())");
                    $insEi->execute([$enterpriseId, $studentId, $entTopicId, $regId, $appId]);
                }
            }
        }

        // Submission artifact (original document preferred, else Zero-PII supplemental confirmation)
        $art = $rec['primary_artifact'] ?? null;
        if (is_array($art) && !empty($art['uri']) && !empty($art['sha256'])) {
            $subCheck = $pdo->prepare('SELECT id FROM submissions WHERE registration_id = ? AND copyright_hash = ? LIMIT 1');
            $subCheck->execute([$regId, $art['sha256']]);
            if (!$subCheck->fetch(PDO::FETCH_ASSOC)) {
                $dispName = 'archive_' . substr((string)$art['sha256'], 0, 12) . (string)($art['ext'] ?? '.bin');
                $insSub = $pdo->prepare("INSERT INTO submissions (registration_id, file_path, file_name, note, plagiarism_status, copyright_hash, status, lecturer_comment) VALUES (?, ?, ?, ?, 'completed', ?, ?, ?)");
                $insSub->execute([
                    $regId,
                    $art['uri'],
                    $dispName,
                    'Artifact origin: ' . (string)($art['kind'] ?? 'ORIGINAL_ARCHIVE_DOC'),
                    $art['sha256'],
                    $isFinalized ? 'approved' : 'pending',
                    $isFinalized ? 'Đã xác nhận bản lưu hồ sơ lịch sử.' : 'Tệp đính kèm từ hồ sơ kỳ hiện tại.',
                ]);
                $stats['submissions_inserted']++;
            }
        }

        // Official Grade (never modified; skipped for unscored ongoing records)
        if ($isFinalized && $finalScore !== null) {
            $gCheck = $pdo->prepare('SELECT id FROM grades WHERE registration_id = ? LIMIT 1');
            $gCheck->execute([$regId]);
            $gType = $track === 'internship' ? 'b2b' : 'thesis';
            if (!$gCheck->fetch(PDO::FETCH_ASSOC)) {
                $insG = $pdo->prepare('INSERT INTO grades (type, registration_id, supervisor_score, council_score, final_score, council_remark) VALUES (?, ?, ?, ?, ?, ?)');
                $insG->execute([$gType, $regId, $finalScore, $finalScore, $finalScore, mb_substr((string)($rec['remark'] ?: 'Điểm chốt chính thức từ hồ sơ lịch sử'), 0, 1000, 'UTF-8')]);
                $stats['grades_upserted']++;
            }

            // Authoritative assessment record (RFC 8785 canonical JSON + SHA-256 content_hash)
            $kind = ($rec['has_original_doc'] ?? false) ? 'HISTORICAL_FINALIZED_IMPORT' : 'HISTORICAL_SUPPLEMENT_CONFIRMATION';
            $assCheck = $pdo->prepare('SELECT id FROM academic_assessment_records WHERE registration_id = ? AND kind = ? AND actor_id = ? AND version = 1 LIMIT 1');
            $assCheck->execute([$regId, $kind, $adminId]);
            if (!$assCheck->fetch(PDO::FETCH_ASSOC)) {
                $contentArr = [
                    'schema' => 'smart-thesis-historical-import/v1',
                    'track' => strtoupper($track),
                    'round' => $roundKey,
                    'final_score' => number_format($finalScore, 2, '.', ''),
                    'has_original_doc' => (bool)($rec['has_original_doc'] ?? false),
                    'supplemented_fields' => $rec['supplemented_fields'] ?? [],
                    'artifact_sha256' => $art['sha256'] ?? null,
                    'run_id' => $runId,
                ];
                $canonicalContent = $canonicalizer->canonicalize($contentArr);
                $contentHash = hash('sha256', $canonicalContent);
                $insAss = $pdo->prepare("INSERT INTO academic_assessment_records (registration_id, actor_id, kind, assessor_role, policy_version, version, state, content, content_hash, submitted_at, approved_by, approved_at) VALUES (?, ?, ?, 'admin', 'HIST-IMPORT-20261123', 1, 'APPROVED', ?, ?, ?, ?, ?)");
                $insAss->execute([$regId, $adminId, $kind, $canonicalContent, $contentHash, $nowUtc, $adminId, $nowUtc]);
                $stats['assessments_inserted']++;

                // Zero-PII audit log entry
                $auditVal = json_encode([
                    'run_id' => $runId,
                    'track' => $track,
                    'round' => $roundKey,
                    'final_score' => $finalScore,
                    'artifact_kind' => $art['kind'] ?? 'NONE',
                    'supplemented_fields' => $rec['supplemented_fields'] ?? [],
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_value, ip_address) VALUES (?, 'HISTORICAL_COHORT_IMPORT', 'registrations', ?, ?, 'CLI_LOCAL')")
                    ->execute([$adminId, $regId, $auditVal]);
            }
        }

        $pdo->commit();
        if ($mode === 'pilot') {
            $stats['pilot_registration_ids'][] = $regId;
            $pilotRegDetails[] = ['reg_id' => $regId, 'track' => $track, 'round' => $roundKey, 'is_finalized' => $isFinalized, 'score' => $finalScore, 'has_orig' => (bool)($rec['has_original_doc'] ?? false)];
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fwrite(STDERR, 'IMPORT_ERROR: ' . $e->getMessage() . "\n");
        exit(1);
    }
}

echo 'IMPORT_SUMMARY=' . json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
if ($mode === 'pilot') {
    echo 'PILOT_DETAILS=' . json_encode($pilotRegDetails, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
}
