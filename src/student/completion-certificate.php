<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/SimpleQR.php';

use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;
use SmartThesis\Modules\Trust\Presentation\TrustBridge;

checkRole('student');
header('Cache-Control: no-store');

$requestMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($requestMethod, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Giấy chứng nhận hoàn thành là bản ghi học vụ chính thức chỉ đọc, không cho phép chỉnh sửa.');
}

$sid = (int)currentUser();
$requestedRegId = isset($_GET['reg_id']) && ctype_digit((string)$_GET['reg_id'])
    ? (int)$_GET['reg_id']
    : null;

$baseSql = "
    SELECT g.id AS grade_id,
           g.final_score,
           g.type AS grade_type,
           t.title AS topic_title,
           t.type AS topic_type,
           u.full_name AS lecturer_name,
           u.academic_rank AS lecturer_rank,
           r.id AS registration_id,
           r.status AS reg_status,
           r.grading_status,
           r.approved_at,
           rv.digital_signature,
           rv.signed_at,
           st.full_name AS student_name,
           st.username AS student_code,
           st.department AS student_department,
           st.class_name AS student_class,
           rr.semester AS round_semester,
           rr.academic_year AS round_academic_year,
           tc.full_name AS dean_name,
           tc.academic_rank AS dean_academic_rank
    FROM grades g
    JOIN registrations r ON g.registration_id = r.id
    JOIN topics t ON r.topic_id = t.id
    JOIN users u ON r.lecturer_id = u.id
    JOIN users st ON r.student_id = st.id
    LEFT JOIN registration_rounds rr ON rr.id = r.round_id
    LEFT JOIN reviews rv ON rv.registration_id = r.id
    LEFT JOIN users tc ON tc.role = 'dean' AND tc.is_active = 1 AND tc.is_deleted = 0
        AND (tc.department = st.department OR tc.department IS NULL)
    WHERE r.student_id = ?
      AND t.type IN ('thesis', 'internship')
      AND r.section_id IS NULL
      AND r.status = 'completed'
      AND r.grading_status = 'finalized'
      AND NOT EXISTS (
          SELECT 1
          FROM enterprise_internships ei
          WHERE ei.registration_id = r.id
            AND ei.status <> 'revoked'
            AND NOT (
                ei.status = 'completed'
                AND ei.is_locked = 1
                AND EXISTS (
                    SELECT 1
                    FROM enterprise_evaluations ee
                    WHERE ee.internship_id = ei.id
                )
            )
      )
    ORDER BY (tc.department = st.department) DESC, (rv.signed_at IS NOT NULL) DESC, g.id DESC
";

$allCertsRaw = fetchAll($baseSql, [$sid]);
$allCerts = [];
foreach ($allCertsRaw as $row) {
    $rid = (int)$row['registration_id'];
    if (!isset($allCerts[$rid])) {
        $allCerts[$rid] = $row;
    }
}

$cert = null;
if ($requestedRegId !== null && $requestedRegId > 0) {
    $cert = $allCerts[$requestedRegId] ?? null;
} else {
    $cert = reset($allCerts) ?: null;
}

$completedCourseProjects = fetchAll("
    SELECT r.id AS registration_id, t.title AS topic_title, c.course_code, c.course_name, cs.section_code, g.final_score
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    LEFT JOIN grades g ON g.registration_id = r.id
    WHERE r.student_id = ?
      AND (t.type = 'course_project' OR r.section_id IS NOT NULL)
      AND (r.status = 'completed' OR r.grading_status = 'finalized')
    ORDER BY r.id DESC
", [$sid]);

function formatAcademicPerson(?string $rank, string $fullName): string
{
    $cleanName = trim($fullName);
    $cleanRank = trim((string)$rank);
    if ($cleanRank === '') {
        return $cleanName;
    }
    $normalized = rtrim($cleanRank, '.');
    if (
        stripos($cleanName, $normalized) === 0
        || preg_match('/^(GS(\.TS)?|PGS(\.TS)?|TS|ThS|CN|KS|GV)\.?\s/iu', $cleanName) === 1
    ) {
        return $cleanName;
    }
    return $normalized . '. ' . $cleanName;
}

if (!$cert) {
    http_response_code(200);
    $page_title = 'Chứng nhận hoàn thành';
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/../includes/student_header.php'; ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 antialiased min-h-dvh flex flex-col">
    <?php include __DIR__ . '/../includes/student_navbar.php'; ?>
    <main id="mainContent" tabindex="-1" class="flex-1 flex items-center justify-center px-4 py-16">
        <section class="max-w-lg w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-8 sm:p-10 text-center space-y-5">
            <div class="w-12 h-12 mx-auto rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center">
                <span class="material-symbols-outlined text-[24px]" aria-hidden="true">workspace_premium</span>
            </div>
            <div class="space-y-2">
                <h1 class="text-xl font-bold text-slate-900 dark:text-white tracking-tight m-0">
                    Chưa đủ điều kiện cấp Giấy chứng nhận
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed m-0">
                    Bạn chưa hoàn thành khóa luận/thực tập tốt nghiệp hoặc kết quả đánh giá chưa được Hội đồng chốt điểm chính thức để khởi tạo Giấy chứng nhận A4.
                </p>
            </div>
            <?php if (!empty($completedCourseProjects)): ?>
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 text-left space-y-2">
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 m-0">
                    Đồ án học phần tín chỉ đã hoàn tất (<?= count($completedCourseProjects) ?> học phần)
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400 m-0 leading-relaxed">
                    Giấy chứng nhận A4 chỉ cấp cho Khóa luận / Thực tập tốt nghiệp. Minh chứng <strong>RFC 3161 TSA</strong> của Đồ án học phần được lưu tại <a href="<?= BASE_URL ?>/student/e-profile.php" class="font-semibold text-slate-900 dark:text-white underline">E-Profile</a> và <a href="<?= BASE_URL ?>/student/results.php?reg_id=<?= (int)$completedCourseProjects[0]['registration_id'] ?>" class="font-semibold text-slate-900 dark:text-white underline">Kết quả điểm</a>.
                </p>
            </div>
            <?php endif; ?>
            <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
                <a href="<?= BASE_URL ?>/student/dashboard.php" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs no-underline transition">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                    <span>Bảng điều khiển</span>
                </a>
                <a href="<?= BASE_URL ?>/student/results.php" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium text-xs no-underline hover:bg-slate-50 transition">
                    <span>Xem kết quả điểm</span>
                </a>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/../includes/student_footer.php'; ?>
</body>
</html>
    <?php
    exit;
}

$score = (float)$cert['final_score'];
$isPassed = $score >= 5.0;

if ($score >= 9.0) {
    $rankVi = 'Xuất sắc';
    $rankEn = 'Excellent';
} elseif ($score >= 8.0) {
    $rankVi = 'Giỏi';
    $rankEn = 'Very Good';
} elseif ($score >= 7.0) {
    $rankVi = 'Khá';
    $rankEn = 'Good';
} elseif ($score >= 5.0) {
    $rankVi = 'Trung bình';
    $rankEn = 'Average';
} else {
    $rankVi = 'Không đạt';
    $rankEn = 'Not Passed';
}

$isInternship = ($cert['topic_type'] ?? '') === 'internship' || ($cert['grade_type'] ?? '') === 'internship';
$trackDisplayVi = $isInternship ? 'Thực tập tốt nghiệp' : 'Khóa luận tốt nghiệp';

if ($isPassed) {
    $certHeadingVi = 'GIẤY CHỨNG NHẬN';
    $certSubheadingVi = $isInternship
        ? 'Hoàn thành Thực tập Tốt nghiệp'
        : 'Hoàn thành Khóa luận Tốt nghiệp';
    $certSubheadingEn = $isInternship
        ? 'CERTIFICATE OF GRADUATION INTERNSHIP COMPLETION'
        : 'CERTIFICATE OF GRADUATION THESIS COMPLETION';
    $completionVerbVi = $isInternship
        ? 'Đã hoàn thành chương trình Thực tập tốt nghiệp đại học với chuyên đề'
        : 'Đã hoàn thành bảo vệ Khóa luận tốt nghiệp đại học với đề tài';
} else {
    $certHeadingVi = 'PHIẾU XÁC NHẬN KẾT QUẢ';
    $certSubheadingVi = $isInternship
        ? 'Đánh giá Thực tập Tốt nghiệp'
        : 'Đánh giá Khóa luận Tốt nghiệp';
    $certSubheadingEn = 'OFFICIAL ACADEMIC ASSESSMENT STATEMENT';
    $completionVerbVi = $isInternship
        ? 'Đã tham gia đánh giá Thực tập tốt nghiệp với chuyên đề (chưa đạt ngưỡng công nhận hoàn tất)'
        : 'Đã tham gia bảo vệ Khóa luận tốt nghiệp với đề tài (chưa đạt ngưỡng công nhận hoàn tất)';
}

$credential = null;
$trust = null;
try {
    $credential = AcademicCredentialBridge::repository()->view($sid, (int)$cert['registration_id']);
    if (!empty($credential['id']) && in_array($credential['status'] ?? '', ['ISSUED', 'ACTIVE'], true)) {
        $trust = TrustBridge::verifyIssuedCredential((string)$credential['id']);
    }
} catch (\Throwable $e) {
    $credential = null;
    $trust = null;
}

$credStatus = (string)($credential['status'] ?? 'UNISSUED');
$isRevoked = $credStatus === 'REVOKED' || !empty($credential['revoked']);
$verificationId = is_string($credential['verification_id'] ?? null) ? $credential['verification_id'] : '';
$isTampered = !$isRevoked && (
    !empty($credential['tampered'])
    || !empty($trust['tampered'])
    || (($trust['chain'] ?? '') === 'DATA_TAMPERED')
);
$hasActivePublicVerify = !$isTampered && !$isRevoked
    && ($credStatus === 'ACTIVE')
    && preg_match('/\A[0-9a-f]{64}\z/D', $verificationId) === 1;

$isChainVerified = !$isTampered && !$isRevoked
    && ($trust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED'
    && !empty($trust['evidence']['tx_hash']);
$chainEvidence = $isChainVerified ? $trust['evidence'] : null;

$configuredAppUrl = function_exists('env') ? (string)env('APP_URL', '') : '';
$parsedOrigin = $configuredAppUrl !== '' ? parse_url($configuredAppUrl) : false;
$canonicalOrigin = (is_array($parsedOrigin) && !empty($parsedOrigin['scheme']) && !empty($parsedOrigin['host']))
    ? rtrim($configuredAppUrl, '/')
    : 'http://127.0.0.1';

$publicVerifyHref = $hasActivePublicVerify
    ? ((BASE_URL !== '' ? BASE_URL : '') . '/verify-academic-credential.php?token=' . rawurlencode($verificationId))
    : null;
$shareableVerifyUrl = $hasActivePublicVerify
    ? ($canonicalOrigin . '/verify-academic-credential.php?token=' . rawurlencode($verificationId))
    : null;

$qrBase64 = null;
if ($hasActivePublicVerify) {
    $qrPayload = $canonicalOrigin . '/verify-academic-credential.php?token=' . $verificationId;
    try {
        $qrBase64 = SimpleQR::getBase64($qrPayload);
    } catch (\Throwable $e) {
        $qrBase64 = null;
    }
}

$isIssuedOrActive = in_array($credStatus, ['ISSUED', 'ACTIVE'], true);
$rawDate = $isIssuedOrActive
    ? ($credential['activated_at'] ?? $credential['issued_at'] ?? null)
    : null;
$issueTs = ($rawDate && strtotime((string)$rawDate) !== false) ? strtotime((string)$rawDate) : null;

$departmentRaw = trim((string)($cert['student_department'] ?: 'Khoa Công nghệ thông tin'));
$departmentUpper = mb_strtoupper($departmentRaw, 'UTF-8');
$departmentShort = preg_replace('/^Khoa\s+/iu', '', $departmentRaw) ?: $departmentRaw;
$departmentShortUpper = mb_strtoupper($departmentShort, 'UTF-8');

$stampWords = preg_split('/\s+/u', trim($departmentShortUpper)) ?: [];
if (count($stampWords) <= 2) {
    $stampLine1 = implode(' ', $stampWords);
    $stampLine2 = '';
} else {
    $half = (int)ceil(count($stampWords) / 2);
    $stampLine1 = implode(' ', array_slice($stampWords, 0, $half));
    $stampLine2 = implode(' ', array_slice($stampWords, $half));
}

$regSerialYear = $issueTs !== null
    ? date('Y', $issueTs)
    : (!empty($cert['approved_at']) && strtotime((string)$cert['approved_at']) !== false
        ? date('Y', strtotime((string)$cert['approved_at']))
        : '----');
$certSerialNo = sprintf('CTUT/CNTT-%s/%04d', $regSerialYear, (int)$cert['registration_id']);

$roundPeriodLabel = '';
if (!empty($cert['round_semester']) && !empty($cert['round_academic_year'])) {
    $semClean = (string)$cert['round_semester'];
    $semPrefix = str_starts_with(strtoupper($semClean), 'HK') ? $semClean : ('HK' . $semClean);
    $roundPeriodLabel = $semPrefix . ' (' . $cert['round_academic_year'] . ')';
}

$lecturerDisplay = formatAcademicPerson($cert['lecturer_rank'] ?? null, (string)$cert['lecturer_name']);
$deanDisplay = !empty($cert['dean_name'])
    ? formatAcademicPerson($cert['dean_academic_rank'] ?? null, (string)$cert['dean_name'])
    : 'TRƯỞNG KHOA';

$canShowOfficialSeal = $isPassed && $isIssuedOrActive && !$isTampered && !$isRevoked;
$hasInstitutionalSignature = $canShowOfficialSeal;

$snapshotHash = is_string($credential['snapshot_hash'] ?? null) ? $credential['snapshot_hash'] : '';

$page_title = ($isPassed ? 'Giấy chứng nhận - ' : 'Xác nhận kết quả - ') . $cert['student_name'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/../includes/student_header.php'; ?>
    <style>
        .cert-stage {
            width: 100%;
            max-width: 1060px;
            margin: 0 auto;
            container-type: inline-size;
        }

        /* Pure White Minimalist A4 Sheet — immune to dark-mode, compact-ui & inline editing */
        .cert-paper {
            color-scheme: light;
            position: relative;
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 2px;
            box-shadow: 0 20px 50px -20px rgba(15, 23, 42, 0.10), 0 2px 8px -2px rgba(15, 23, 42, 0.04);
            padding: clamp(0.75rem, 1.5cqi, 1.15rem);
            color: #0f172a !important;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            overflow: hidden;
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            user-select: none !important;
            -webkit-touch-callout: none;
            cursor: default;
        }

        .cert-paper,
        .cert-paper * {
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            user-select: none !important;
            -webkit-user-drag: none;
            -webkit-user-modify: read-only;
        }

        html.dark .cert-paper {
            border-color: rgba(255, 255, 255, 0.12) !important;
            box-shadow: 0 28px 64px -16px rgba(0, 0, 0, 0.55);
        }

        @media (min-width: 960px) {
            .cert-paper {
                aspect-ratio: 297 / 210;
                display: flex;
                flex-direction: column;
            }
        }

        /* Single clean architectural hairline frame */
        .cert-frame {
            position: relative;
            flex: 1 1 auto;
            border: 1px solid #0f172a;
            padding: clamp(1.35rem, 2.9cqi, 2.45rem) clamp(1.35rem, 3.6cqi, 3.1rem);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* Header: Left Institution | Right National Motto */
        .cert-top {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.9rem;
            text-align: center;
        }

        @container (min-width: 640px) {
            .cert-top {
                grid-template-columns: 1fr 1fr;
                gap: 1.5rem;
                align-items: start;
            }
            .cert-top-left {
                text-align: left;
            }
            .cert-top-right {
                text-align: right;
            }
        }

        .cert-school {
            margin: 0;
            font-size: clamp(0.68rem, 0.58rem + 0.36cqi, 0.78rem);
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #475569;
            line-height: 1.45;
        }

        .cert-faculty {
            margin: 0.12rem 0 0;
            font-size: clamp(0.72rem, 0.62rem + 0.38cqi, 0.84rem);
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #0f172a;
            line-height: 1.4;
        }

        .cert-serial {
            margin: 0.35rem 0 0;
            font-size: 0.7rem;
            font-weight: 500;
            color: #64748b;
            font-variant-numeric: tabular-nums;
        }

        .cert-serial span {
            color: #0f172a;
            font-weight: 600;
        }

        .cert-nation {
            margin: 0;
            font-size: clamp(0.7rem, 0.6rem + 0.38cqi, 0.82rem);
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #0f172a;
            line-height: 1.45;
        }

        .cert-motto {
            margin: 0.14rem 0 0;
            font-size: clamp(0.72rem, 0.64rem + 0.34cqi, 0.82rem);
            font-weight: 600;
            color: #334155;
            line-height: 1.4;
        }

        .cert-motto-line {
            display: inline-block;
            padding-bottom: 0.22rem;
            border-bottom: 1px solid #94a3b8;
        }

        /* Editorial Center Block */
        .cert-center {
            text-align: center;
            margin: clamp(0.75rem, 1.4cqi, 1.15rem) 0;
            display: flex;
            flex-direction: column;
            gap: clamp(0.55rem, 1.05cqi, 0.9rem);
        }

        .cert-en-kicker {
            margin: 0;
            font-size: clamp(0.58rem, 0.52rem + 0.24cqi, 0.68rem);
            font-weight: 600;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: #64748b;
        }

        .cert-heading {
            margin: 0.22rem 0 0;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(1.5rem, 1.08rem + 1.9cqi, 2.25rem);
            font-weight: 800;
            letter-spacing: 0.04em;
            line-height: 1.15;
            color: #0f172a;
            text-transform: uppercase;
        }

        .cert-subheading {
            margin: 0.18rem 0 0;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(0.88rem, 0.74rem + 0.52cqi, 1.06rem);
            font-weight: 600;
            color: #334155;
            letter-spacing: -0.01em;
        }

        .cert-intro {
            margin: 0.15rem 0 0;
            font-size: clamp(0.78rem, 0.72rem + 0.26cqi, 0.86rem);
            color: #64748b;
        }

        .cert-recipient {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(1.35rem, 1.02rem + 1.45cqi, 1.95rem);
            font-weight: 800;
            letter-spacing: 0.02em;
            line-height: 1.2;
            color: #0f172a;
            text-transform: uppercase;
        }

        /* Clean inline metadata without pills or dangling pipes */
        .cert-meta-inline {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.2rem;
            margin-top: 0.32rem;
            font-size: clamp(0.74rem, 0.68rem + 0.25cqi, 0.82rem);
            color: #64748b;
            font-variant-numeric: tabular-nums;
        }

        @container (min-width: 560px) {
            .cert-meta-inline {
                flex-direction: row;
                flex-wrap: wrap;
                gap: 0.25rem 0;
            }
            .cert-meta-item + .cert-meta-item::before {
                content: "·";
                margin: 0 0.65rem;
                color: #cbd5e1;
            }
        }

        .cert-meta-item strong {
            color: #0f172a;
            font-weight: 600;
        }

        .cert-topic-wrap {
            max-width: 66ch;
            margin: 0 auto;
        }

        .cert-topic-label {
            margin: 0 0 0.28rem;
            font-size: clamp(0.75rem, 0.7rem + 0.24cqi, 0.82rem);
            color: #64748b;
        }

        .cert-topic-title {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(0.88rem, 0.78rem + 0.42cqi, 1.02rem);
            font-weight: 600;
            line-height: 1.48;
            color: #0f172a;
            text-wrap: pretty;
        }

        .cert-advisor {
            margin: 0.35rem 0 0;
            font-size: clamp(0.75rem, 0.7rem + 0.24cqi, 0.82rem);
            color: #64748b;
        }

        .cert-advisor strong {
            color: #0f172a;
            font-weight: 600;
        }

        /* Minimalist Hairline Metric Strip (Zero fill box) */
        .cert-metrics {
            display: inline-grid;
            grid-template-columns: 1fr;
            gap: 0.5rem;
            margin: 0.15rem auto 0;
            padding: 0.55rem 0.5rem;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }

        @container (min-width: 540px) {
            .cert-metrics {
                grid-template-columns: auto auto auto;
                gap: 0;
                padding: 0.5rem 0;
            }
        }

        .cert-metric-cell {
            padding: 0 1.5rem;
            text-align: center;
        }

        @container (min-width: 540px) {
            .cert-metric-cell + .cert-metric-cell {
                border-left: 1px solid #e2e8f0;
            }
        }

        .cert-metric-label {
            display: block;
            font-size: 0.62rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 0.12rem;
        }

        .cert-metric-value {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(0.94rem, 0.84rem + 0.34cqi, 1.08rem);
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }

        .cert-metric-value small {
            font-weight: 500;
            font-size: 0.76rem;
            color: #64748b;
        }

        /* Clean 3-Column Footer */
        .cert-bottom {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.1rem;
            align-items: end;
            padding-top: 0.7rem;
            border-top: 1px solid #f1f5f9;
        }

        @container (min-width: 680px) {
            .cert-bottom {
                grid-template-columns: 1.15fr 0.7fr 1.15fr;
                gap: 1rem;
            }
        }

        .cert-qr-group {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.65rem;
            text-align: center;
        }

        @container (min-width: 680px) {
            .cert-qr-group {
                flex-direction: row;
                align-items: center;
                text-align: left;
            }
        }

        .cert-qr-img {
            padding: 3px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            flex-shrink: 0;
        }

        .cert-qr-info {
            font-size: 0.65rem;
            line-height: 1.45;
            color: #64748b;
            overflow-wrap: anywhere;
        }

        .cert-qr-heading {
            margin: 0 0 0.08rem;
            font-size: 0.64rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #0f172a;
        }

        .cert-seal-svg {
            width: clamp(82px, 10.5cqi, 102px);
            height: clamp(82px, 10.5cqi, 102px);
            transform: rotate(-4deg);
            opacity: 0.84;
        }

        .cert-sig {
            text-align: center;
        }

        @container (min-width: 680px) {
            .cert-sig {
                text-align: right;
            }
        }

        .cert-sig-date {
            margin: 0;
            font-size: 0.74rem;
            color: #64748b;
        }

        .cert-sig-role {
            margin: 0.16rem 0 0;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #0f172a;
        }

        .cert-sig-dept {
            margin: 0.04rem 0 0;
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #475569;
        }

        .cert-sig-status {
            min-height: 1.75rem;
            margin: 0.35rem 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @container (min-width: 680px) {
            .cert-sig-status {
                justify-content: flex-end;
            }
        }

        .cert-sig-verified {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.68rem;
            font-weight: 600;
            color: #059669;
        }

        .cert-sig-name {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: clamp(0.84rem, 0.76rem + 0.26cqi, 0.94rem);
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        @page {
            size: A4 landscape;
            margin: 0;
        }

        @media print {
            html, body {
                width: 297mm !important;
                height: 210mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print,
            .st-student-footer,
            nav,
            #studentNavbar {
                display: none !important;
            }

            .print-shell {
                padding: 0 !important;
                margin: 0 !important;
                max-width: none !important;
            }

            .cert-stage {
                max-width: none !important;
                width: 297mm !important;
                height: 210mm !important;
                margin: 0 !important;
            }

            .cert-paper {
                width: 297mm !important;
                height: 210mm !important;
                aspect-ratio: auto !important;
                box-shadow: none !important;
                border: 0 !important;
                border-radius: 0 !important;
                padding: 8mm !important;
                box-sizing: border-box !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .cert-frame {
                height: 100% !important;
                padding: 8mm 12mm !important;
                box-sizing: border-box !important;
            }

            .cert-top {
                grid-template-columns: 1fr 1fr !important;
                gap: 10mm !important;
            }

            .cert-top-left { text-align: left !important; }
            .cert-top-right { text-align: right !important; }

            .cert-center {
                margin: 3mm 0 !important;
                gap: 2.4mm !important;
            }

            .cert-heading { font-size: 21pt !important; }
            .cert-subheading { font-size: 11.5pt !important; }
            .cert-recipient { font-size: 18pt !important; }
            .cert-topic-title { font-size: 10.5pt !important; line-height: 1.42 !important; }

            .cert-meta-inline {
                flex-direction: row !important;
            }
            .cert-meta-item + .cert-meta-item::before {
                content: "·";
                margin: 0 0.65rem;
                color: #cbd5e1;
            }

            .cert-metrics {
                grid-template-columns: auto auto auto !important;
                gap: 0 !important;
                padding: 2mm 0 !important;
            }
            .cert-metric-cell + .cert-metric-cell {
                border-left: 1px solid #e2e8f0 !important;
            }

            .cert-bottom {
                grid-template-columns: 1.15fr 0.7fr 1.15fr !important;
                gap: 6mm !important;
                padding-top: 3mm !important;
            }

            .cert-qr-group {
                flex-direction: row !important;
                text-align: left !important;
            }

            .cert-sig {
                text-align: right !important;
            }

            .cert-sig-status {
                justify-content: flex-end !important;
                min-height: 1.3rem !important;
                margin: 1.5mm 0 !important;
            }

            .cert-seal-svg {
                width: 86px !important;
                height: 86px !important;
            }
        }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 antialiased min-h-dvh flex flex-col">

    <div class="no-print">
        <?php include __DIR__ . '/../includes/student_navbar.php'; ?>
    </div>

    <main id="mainContent" tabindex="-1" class="print-shell flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 pt-6 pb-16 space-y-6">

        <!-- ================================================================= -->
        <!-- 1. MINIMALIST SINGLE-ROW ACTION BAR (Screen-Only)                 -->
        <!-- ================================================================= -->
        <header class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 min-w-0">
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white tracking-tight m-0">
                    <?= $isPassed ? 'Giấy chứng nhận tốt nghiệp' : 'Phiếu xác nhận kết quả' ?>
                </h1>
                <span class="text-xs font-medium text-slate-400 dark:text-slate-500 tabular-nums">
                    <?= htmlE($certSerialNo) ?>
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-medium text-slate-600 dark:text-slate-300" title="Bản ghi học vụ chính thức chỉ đọc, khóa chỉnh sửa nội dung">
                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">lock</span>
                    <span>Chỉ đọc</span>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <?php if (count($allCerts) > 1): ?>
                    <form method="get" class="m-0">
                        <select name="reg_id" aria-label="Chọn hồ sơ chứng nhận" onchange="this.form.submit()"
                                class="h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-xs font-medium cursor-pointer">
                            <?php foreach ($allCerts as $rid => $cOpt): ?>
                                <option value="<?= (int)$rid ?>" <?= (int)$cert['registration_id'] === (int)$rid ? 'selected' : '' ?>>
                                    Hồ sơ #<?= (int)$rid ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>

                <a href="<?= BASE_URL ?>/student/academic-credential.php"
                   class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium no-underline transition">
                    <span>Chứng nhận số</span>
                </a>

                <?php if ($publicVerifyHref !== null && $shareableVerifyUrl !== null): ?>
                    <button type="button" id="copyVerifyUrlBtn"
                            data-verify-url="<?= htmlE($shareableVerifyUrl) ?>"
                            class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium cursor-pointer transition">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true" id="copyVerifyIcon">link</span>
                        <span id="copyVerifyLabel">Sao chép liên kết</span>
                    </button>

                    <a href="<?= htmlE($publicVerifyHref) ?>" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium no-underline transition">
                        <span>Xác minh công khai</span>
                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">arrow_outward</span>
                    </a>

                    <?php if ($isChainVerified): ?>
                        <a href="<?= htmlE($publicVerifyHref) ?>&amp;download=proof"
                           class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium no-underline transition">
                            <span>Proof (.json)</span>
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <button type="button" id="printCertificateBtn"
                        class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold cursor-pointer transition">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">print</span>
                    <span>In / Xuất PDF</span>
                </button>
            </div>
        </header>

        <?php if ($isTampered): ?>
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 flex items-start gap-3" data-tamper-alert="true" role="alert">
                <span class="material-symbols-outlined text-[20px] text-rose-600 shrink-0 mt-0.5 select-none" aria-hidden="true">gpp_bad</span>
                <div class="text-xs space-y-0.5">
                    <p class="font-bold m-0 text-rose-950">Cảnh báo toàn vẹn dữ liệu (DATA_TAMPERED)</p>
                    <p class="m-0 text-rose-800 leading-relaxed">
                        Hồ sơ học vụ hiện tại không khớp với bản ghi đóng băng đã ký số Ed25519 / RFC 8785. Mã QR, con dấu và chữ ký điện tử tạm khóa cho tới khi Khoa kiểm định lại.
                    </p>
                </div>
            </div>
        <?php elseif ($isRevoked): ?>
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 flex items-start gap-3" role="alert">
                <span class="material-symbols-outlined text-[20px] text-rose-600 shrink-0 mt-0.5 select-none" aria-hidden="true">gavel</span>
                <div class="text-xs space-y-0.5">
                    <p class="font-bold m-0 text-rose-950">Chứng nhận đã thu hồi (REVOKED)</p>
                    <p class="m-0 text-rose-800 leading-relaxed">
                        Chứng nhận gắn với hồ sơ này đã bị thu hồi hiệu lực xác minh công khai.
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <div id="certClientTamperNotice" hidden style="display:none;" class="no-print p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 items-center gap-2.5 text-xs font-medium" role="status" aria-live="polite">
            <span class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400 shrink-0" aria-hidden="true">shield_lock</span>
            <span>Giấy chứng nhận học vụ ở chế độ chỉ đọc: mọi thao tác chỉnh sửa trực tiếp trên trình duyệt đều bị chặn và tự động khôi phục về dữ liệu gốc đã chốt sổ.</span>
        </div>

        <!-- ================================================================= -->
        <!-- 2. MINIMALIST A4 LANDSCAPE CERTIFICATE SHEET                      -->
        <!-- ================================================================= -->
        <div id="officialCertificateStage" class="cert-stage">
            <article id="officialCertificateSheet" class="cert-paper st-print-sheet st-no-compact" contenteditable="false" spellcheck="false" translate="no" data-readonly-certificate="true" aria-label="Giấy chứng nhận hoàn thành học thuật">
                <div class="cert-frame">
                    <!-- A. HEADER -->
                    <header class="cert-top">
                        <div class="cert-top-left">
                            <p class="cert-school">Trường Đại học Kỹ thuật - Công nghệ Cần Thơ</p>
                            <p class="cert-faculty"><?= htmlE($departmentUpper) ?></p>
                            <p class="cert-serial">Số: <span><?= htmlE($certSerialNo) ?></span></p>
                        </div>

                        <div class="cert-top-right">
                            <p class="cert-nation">Cộng hòa Xã hội Chủ nghĩa Việt Nam</p>
                            <p class="cert-motto">
                                <span class="cert-motto-line">Độc lập - Tự do - Hạnh phúc</span>
                            </p>
                        </div>
                    </header>

                    <!-- B. EDITORIAL BODY -->
                    <section class="cert-center">
                        <div>
                            <p class="cert-en-kicker"><?= htmlE($certSubheadingEn) ?></p>
                            <h2 class="cert-heading"><?= htmlE($certHeadingVi) ?></h2>
                            <p class="cert-subheading"><?= htmlE($certSubheadingVi) ?></p>
                        </div>

                        <div>
                            <p class="cert-intro">
                                Trưởng <?= htmlE($departmentRaw) ?> chứng nhận sinh viên
                            </p>
                            <p class="cert-recipient"><?= htmlE($cert['student_name']) ?></p>
                            <div class="cert-meta-inline">
                                <span class="cert-meta-item">MSSV <strong><?= htmlE($cert['student_code']) ?></strong></span>
                                <?php if (!empty($cert['student_class'])): ?>
                                    <span class="cert-meta-item">Lớp <strong><?= htmlE($cert['student_class']) ?></strong></span>
                                <?php endif; ?>
                                <span class="cert-meta-item">Khoa <strong><?= htmlE($departmentShort) ?></strong></span>
                                <?php if ($roundPeriodLabel !== ''): ?>
                                    <span class="cert-meta-item">Đợt <strong><?= htmlE($roundPeriodLabel) ?></strong></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="cert-topic-wrap">
                            <p class="cert-topic-label"><?= htmlE($completionVerbVi) ?></p>
                            <blockquote class="cert-topic-title">
                                “<?= htmlE($cert['topic_title']) ?>”
                            </blockquote>
                            <p class="cert-advisor">
                                Giảng viên hướng dẫn: <strong><?= htmlE($lecturerDisplay) ?></strong>
                            </p>
                        </div>

                        <div>
                            <div class="cert-metrics">
                                <div class="cert-metric-cell">
                                    <span class="cert-metric-label">Điểm tổng kết</span>
                                    <span class="cert-metric-value">
                                        <?= number_format($score, 2) ?> <small>/ 10</small>
                                    </span>
                                </div>
                                <div class="cert-metric-cell">
                                    <span class="cert-metric-label">Xếp loại</span>
                                    <span class="cert-metric-value">
                                        <?= htmlE($rankVi) ?> <small>(<?= htmlE($rankEn) ?>)</small>
                                    </span>
                                </div>
                                <div class="cert-metric-cell">
                                    <span class="cert-metric-label">Hạng mục</span>
                                    <span class="cert-metric-value">
                                        <?= htmlE($trackDisplayVi) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- C. FOOTER -->
                    <footer class="cert-bottom">
                        <div class="cert-qr-group">
                            <?php if ($qrBase64 !== null && $hasActivePublicVerify): ?>
                                <div class="cert-qr-img">
                                    <img src="<?= htmlE($qrBase64) ?>" alt="Mã QR xác minh chứng nhận công khai" width="60" height="60" draggable="false" style="width:60px;height:60px;display:block;object-fit:contain;">
                                </div>
                                <div class="cert-qr-info">
                                    <p class="cert-qr-heading">Xác minh trực tuyến</p>
                                    <p style="margin:0;font-family:var(--font-mono);font-size:0.62rem;color:#475569;">
                                        ID: <?= htmlE(substr($verificationId, 0, 16)) ?>…
                                    </p>
                                    <?php if ($isChainVerified && $chainEvidence): ?>
                                        <p style="margin:0.08rem 0 0;font-weight:600;color:#059669;">
                                            Ethereum Sepolia · #<?= number_format((int)($chainEvidence['block_number'] ?? 0)) ?>
                                        </p>
                                    <?php else: ?>
                                        <p style="margin:0.08rem 0 0;color:#64748b;">
                                            Ed25519 · Tra cứu Zero-PII
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <!-- QR_PUBLIC_VERIFY: NOT_SUPPORTED -->
                                <div class="cert-qr-info">
                                    <p class="cert-qr-heading">Hồ sơ học vụ</p>
                                    <p style="margin:0;font-family:var(--font-mono);font-size:0.63rem;color:#475569;">
                                        Mã đăng ký: #REG-<?= (int)$cert['registration_id'] ?>
                                    </p>
                                    <p style="margin:0.08rem 0 0;color:#64748b;">
                                        <?= $isTampered ? 'Tạm khóa xác minh (DATA_TAMPERED)' : ($isRevoked ? 'Chứng nhận đã thu hồi' : 'Lưu hành nội bộ Smart-Thesis') ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="display:flex;justify-content:center;align-items:center;">
                            <?php if ($canShowOfficialSeal): ?>
                                <svg class="cert-seal-svg" viewBox="0 0 180 180" aria-label="Con dấu Trường Đại học Kỹ thuật - Công nghệ Cần Thơ">
                                    <defs>
                                        <path id="stampTopArc" d="M 38,122 A 61,61 0 1,1 142,122" />
                                        <path id="stampBottomArc" d="M 34,116 A 64,64 0 0,0 146,116" />
                                    </defs>
                                    <circle cx="90" cy="90" r="81" fill="none" stroke="rgba(180, 35, 24, 0.82)" stroke-width="2.4"/>
                                    <circle cx="90" cy="90" r="75" fill="none" stroke="rgba(180, 35, 24, 0.72)" stroke-width="0.9"/>
                                    <circle cx="90" cy="90" r="45" fill="none" stroke="rgba(180, 35, 24, 0.75)" stroke-width="1"/>
                                    <text fill="rgba(180, 35, 24, 0.86)" font-family="'Inter', sans-serif" font-size="7.1" font-weight="700" letter-spacing="0.4">
                                        <textPath href="#stampTopArc" startOffset="50%" text-anchor="middle">
                                            TRƯỜNG ĐH KỸ THUẬT - CÔNG NGHỆ CẦN THƠ
                                        </textPath>
                                    </text>
                                    <text fill="rgba(180, 35, 24, 0.86)" font-family="'Inter', sans-serif" font-size="7" font-weight="700" letter-spacing="0.6">
                                        <textPath href="#stampBottomArc" startOffset="50%" text-anchor="middle">
                                            ★ HỘI ĐỒNG ĐÁNH GIÁ ★
                                        </textPath>
                                    </text>
                                    <g fill="rgba(180, 35, 24, 0.88)" font-family="'Inter', sans-serif" text-anchor="middle" font-weight="700">
                                        <text x="90" y="81" font-size="8.6">KHOA</text>
                                        <text x="90" y="94" font-size="9"><?= htmlE($stampLine1) ?></text>
                                        <?php if ($stampLine2 !== ''): ?>
                                            <text x="90" y="107" font-size="9"><?= htmlE($stampLine2) ?></text>
                                        <?php endif; ?>
                                    </g>
                                </svg>
                            <?php endif; ?>
                        </div>

                        <?php if ($canShowOfficialSeal): ?>
                            <div class="cert-sig">
                                <p class="cert-sig-date">
                                    <?php if ($issueTs !== null): ?>
                                        Cần Thơ, ngày <?= date('d', $issueTs) ?> tháng <?= date('m', $issueTs) ?> năm <?= date('Y', $issueTs) ?>
                                    <?php else: ?>
                                        Cần Thơ, ngày .... tháng .... năm ....
                                    <?php endif; ?>
                                </p>
                                <p class="cert-sig-role">
                                    TM. Hội đồng chấm <?= $isInternship ? 'Thực tập' : 'Khóa luận' ?>
                                </p>
                                <p class="cert-sig-dept">
                                    Trưởng <?= htmlE($departmentRaw) ?>
                                </p>
                                <div class="cert-sig-status">
                                    <?php if ($hasInstitutionalSignature): ?>
                                        <span class="cert-sig-verified">
                                            <span class="material-symbols-outlined" style="font-size:14px;" aria-hidden="true">check_circle</span>
                                            <span>Đã xác thực chữ ký điện tử</span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="cert-sig-name">
                                    <?= htmlE($deanDisplay) ?>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="cert-sig">
                                <p class="cert-sig-date">
                                    Cần Thơ, ngày .... tháng .... năm ....
                                </p>
                                <p class="cert-sig-role" style="color:#64748b;">
                                    <?= $isTampered ? 'Tạm khóa xác minh (DATA_TAMPERED)' : ($isRevoked ? 'Chứng nhận đã thu hồi' : (!$isPassed ? 'Chưa đạt điều kiện cấp chứng nhận' : 'Bản dự thảo chưa phát hành')) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </footer>
                </div>
            </article>
        </div>

        <!-- ================================================================= -->
        <!-- 3. QUIET HAIRLINE METADATA FOOTER (Screen-Only, Zero Boxes)       -->
        <!-- ================================================================= -->
        <section class="no-print pt-2 border-t border-slate-200/70 dark:border-slate-800/80 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs text-slate-500 dark:text-slate-400" aria-label="Thông tin xác thực">
            <div class="space-y-0.5">
                <span class="block text-[11px] font-semibold text-slate-800 dark:text-slate-200">Nguồn dữ liệu học vụ</span>
                <p class="m-0 leading-relaxed">
                    Hồ sơ khóa sổ #<?= (int)$cert['registration_id'] ?> · Điểm chốt <?= number_format($score, 2) ?>/10
                </p>
            </div>

            <div class="space-y-0.5 lg:border-l border-slate-200 dark:border-slate-800 md:pl-4 min-w-0">
                <span class="block text-[11px] font-semibold text-slate-800 dark:text-slate-200">Chữ ký Ed25519 &amp; RFC 8785</span>
                <?php if ($snapshotHash !== '' && !$isTampered): ?>
                    <p class="m-0 font-mono text-[11px] truncate" title="<?= htmlE($snapshotHash) ?>">
                        SHA-256: <?= htmlE(substr($snapshotHash, 0, 24)) ?>…
                    </p>
                <?php elseif ($isTampered): ?>
                    <p class="m-0 text-rose-600 dark:text-rose-400 font-medium">Sai lệch bản chụp (DATA_TAMPERED)</p>
                <?php else: ?>
                    <p class="m-0">Trạng thái: <?= htmlE($credStatus) ?></p>
                <?php endif; ?>
            </div>

            <div class="space-y-0.5 lg:border-l border-slate-200 dark:border-slate-800 md:pl-4">
                <span class="block text-[11px] font-semibold text-slate-800 dark:text-slate-200">Hậu kiểm công khai</span>
                <?php if ($isChainVerified && $chainEvidence): ?>
                    <p class="m-0 leading-relaxed">
                        Ethereum Sepolia #<?= number_format((int)($chainEvidence['block_number'] ?? 0)) ?> ·
                        <a href="https://sepolia.etherscan.io/tx/<?= htmlE((string)$chainEvidence['tx_hash']) ?>" target="_blank" rel="noopener noreferrer" class="font-medium text-slate-900 dark:text-white hover:underline">Etherscan ↗</a>
                    </p>
                <?php elseif ($hasActivePublicVerify): ?>
                    <p class="m-0 leading-relaxed">Cổng QR Zero-PII hoạt động · Chưa neo chuỗi công khai</p>
                <?php else: ?>
                    <p class="m-0 leading-relaxed">Chỉ mở tra cứu khi chứng nhận ở trạng thái ACTIVE</p>
                <?php endif; ?>
            </div>
        </section>

        <?php if (!empty($completedCourseProjects)): ?>
            <p class="no-print text-[11px] text-slate-400 dark:text-slate-500 m-0">
                Ghi chú: <?= count($completedCourseProjects) ?> học phần Đồ án tín chỉ đã hoàn tất được bảo chứng thời điểm bằng RFC 3161 TSA tại <a href="<?= BASE_URL ?>/student/e-profile.php" class="text-slate-600 dark:text-slate-300 underline">E-Profile</a>.
            </p>
        <?php endif; ?>

    </main>

    <div class="no-print">
        <?php include __DIR__ . '/../includes/student_footer.php'; ?>
    </div>

    <script>
    (function () {
        const stage = document.getElementById('officialCertificateStage');
        const sheet = document.getElementById('officialCertificateSheet');
        const notice = document.getElementById('certClientTamperNotice');
        const canonicalStageMarkup = stage ? stage.innerHTML : '';
        const canonicalSheetMarkup = sheet ? sheet.innerHTML : '';
        let restoringGuard = false;
        let noticeTimer = null;

        let guardArmed = false;

        function flagBlockedEdit() {
            if (!notice || !guardArmed) return;
            notice.hidden = false;
            notice.style.display = 'flex';
            if (noticeTimer) clearTimeout(noticeTimer);
            noticeTimer = setTimeout(function () {
                notice.hidden = true;
                notice.style.display = 'none';
            }, 4500);
        }

        function enforceReadOnlyIntegrity(showNotice) {
            if (restoringGuard) return;
            restoringGuard = true;
            try {
                if (document.designMode && document.designMode.toLowerCase() !== 'off') {
                    document.designMode = 'off';
                }
                if (document.documentElement.hasAttribute('contenteditable')) {
                    document.documentElement.removeAttribute('contenteditable');
                }
                if (document.body && document.body.hasAttribute('contenteditable')) {
                    document.body.removeAttribute('contenteditable');
                }
                const liveStage = document.getElementById('officialCertificateStage');
                let liveSheet = document.getElementById('officialCertificateSheet');
                let mutated = false;

                if (liveStage && !liveSheet && canonicalStageMarkup !== '') {
                    liveStage.innerHTML = canonicalStageMarkup;
                    liveSheet = document.getElementById('officialCertificateSheet');
                    mutated = true;
                }
                if (liveSheet) {
                    if (liveSheet.getAttribute('contenteditable') !== 'false') {
                        liveSheet.setAttribute('contenteditable', 'false');
                        mutated = true;
                    }
                    if (liveSheet.hasAttribute('style')) {
                        liveSheet.removeAttribute('style');
                        mutated = true;
                    }
                    if (canonicalSheetMarkup !== '' && liveSheet.innerHTML !== canonicalSheetMarkup) {
                        liveSheet.innerHTML = canonicalSheetMarkup;
                        mutated = true;
                    }
                }
                if (mutated && showNotice) {
                    flagBlockedEdit();
                }
            } finally {
                restoringGuard = false;
            }
        }

        enforceReadOnlyIntegrity(false);
        setTimeout(function () { guardArmed = true; }, 250);

        ['beforeinput', 'input', 'paste', 'cut', 'drop', 'dragstart'].forEach(function (evtName) {
            document.addEventListener(evtName, function (event) {
                const target = event.target;
                if (target && target.closest && target.closest('select[name="reg_id"]')) {
                    return;
                }
                event.preventDefault();
                event.stopPropagation();
                enforceReadOnlyIntegrity(true);
            }, true);
        });

        if (stage) {
            stage.addEventListener('contextmenu', function (event) {
                event.preventDefault();
            });
            stage.addEventListener('selectstart', function (event) {
                event.preventDefault();
            });
        }

        if (typeof MutationObserver === 'function' && stage) {
            const observer = new MutationObserver(function () {
                if (!restoringGuard) {
                    enforceReadOnlyIntegrity(true);
                }
            });
            observer.observe(stage, {
                childList: true,
                subtree: true,
                characterData: true,
                attributes: true
            });
            if (document.body) {
                const rootObserver = new MutationObserver(function () {
                    if (!restoringGuard) {
                        enforceReadOnlyIntegrity(true);
                    }
                });
                rootObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['contenteditable'] });
                rootObserver.observe(document.body, { attributes: true, attributeFilter: ['contenteditable'] });
            }
        }

        window.addEventListener('beforeprint', function () {
            enforceReadOnlyIntegrity(false);
        setTimeout(function () { guardArmed = true; }, 250);
        });

        const printBtn = document.getElementById('printCertificateBtn');
        if (printBtn) {
            printBtn.addEventListener('click', function () {
                enforceReadOnlyIntegrity(false);
        setTimeout(function () { guardArmed = true; }, 250);
                window.print();
            });
        }

        const copyBtn = document.getElementById('copyVerifyUrlBtn');
        const copyLabel = document.getElementById('copyVerifyLabel');
        const copyIcon = document.getElementById('copyVerifyIcon');
        if (copyBtn && copyLabel) {
            copyBtn.addEventListener('click', async function () {
                const rawUrl = copyBtn.getAttribute('data-verify-url') || '';
                if (!rawUrl) return;
                const fullUrl = rawUrl.startsWith('http') ? rawUrl : (window.location.origin + rawUrl);
                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        await navigator.clipboard.writeText(fullUrl);
                    } else {
                        const tmp = document.createElement('textarea');
                        tmp.value = fullUrl;
                        tmp.style.position = 'fixed';
                        tmp.style.opacity = '0';
                        document.body.appendChild(tmp);
                        tmp.select();
                        document.execCommand('copy');
                        document.body.removeChild(tmp);
                    }
                    const prevText = copyLabel.textContent;
                    copyLabel.textContent = 'Đã sao chép';
                    if (copyIcon) copyIcon.textContent = 'check';
                    setTimeout(function () {
                        copyLabel.textContent = prevText;
                        if (copyIcon) copyIcon.textContent = 'link';
                    }, 2000);
                } catch (err) {
                    window.prompt('Sao chép liên kết xác minh:', fullUrl);
                }
            });
        }
    })();
    </script>
</body>
</html>
