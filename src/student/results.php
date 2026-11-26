<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/SimpleQR.php';

checkRole('student');
$sid = currentUser();
$page_title = 'Kết quả Đánh giá Hội đồng';

$activeWorkspace = resolveCurrentStudentWorkspace();
$requestedRegId = isset($_GET['reg_id']) && ctype_digit((string)$_GET['reg_id']) ? (int)$_GET['reg_id'] : null;

// 1. Lấy tất cả kết quả đã chốt sổ của sinh viên (bao gồm Đồ án học phần & KLTN/TTTN)
$allResults = fetchAll("
    SELECT g.*, t.title AS topic_title, t.type AS topic_type, u.full_name AS lecturer_name,
           r.id AS registration_id, r.status AS reg_status, r.section_id, r.group_id,
           c.course_code, c.course_name, cs.section_code, cs.grading_mode AS section_grading_mode,
           cs.supervisor_weight, cs.examiner_weight,
           eu.full_name AS examiner_name,
           pg.group_code, pg.group_name,
           rv.digital_signature, rv.signed_at,
           NULL AS dean_name,
           (SELECT COUNT(*) FROM grade_appeals WHERE registration_id = r.id) AS appeal_count,
           (SELECT COUNT(*) FROM tsa_records WHERE registration_id = r.id) AS tsa_count
    FROM grades g
    JOIN registrations r ON g.registration_id = r.id
    JOIN topics t ON r.topic_id = t.id
    JOIN users u ON r.lecturer_id = u.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    LEFT JOIN users eu ON cs.examiner_id = eu.id
    LEFT JOIN project_groups pg ON r.group_id = pg.id
    LEFT JOIN reviews rv ON rv.registration_id = r.id
    WHERE r.student_id = ? AND r.grading_status = 'finalized'
    ORDER BY CASE WHEN r.section_id IS NULL THEN 0 ELSE 1 END ASC, COALESCE(c.sequence_order, 999) ASC, g.id ASC
", [$sid]);

$result = null;
if ($requestedRegId !== null && $requestedRegId > 0) {
    foreach ($allResults as $item) {
        if ((int)$item['registration_id'] === $requestedRegId) {
            $result = $item;
            break;
        }
    }
}
if ($result === null && $activeWorkspace !== null && !empty($activeWorkspace['registration_id'])) {
    $wsRegId = (int)$activeWorkspace['registration_id'];
    foreach ($allResults as $item) {
        if ((int)$item['registration_id'] === $wsRegId) {
            $result = $item;
            break;
        }
    }
}
if ($result === null && !empty($allResults)) {
    $result = $allResults[0];
}

if (!$result) {
    setFlash('warning', 'Kết quả chính thức chưa được công bố hoặc chưa có dữ liệu chấm điểm.');
    redirect('dashboard.php');
}

$isCourseProject = (($result['topic_type'] ?? '') === 'course_project')
    || !empty($result['section_id'])
    || (($result['type'] ?? '') === 'course_project');

$publishedAssessment = null;
$tsaRecord = null;
$latestSubmissionTsa = null;
$effectiveGradingMode = (string)($result['grading_mode'] ?: ($result['section_grading_mode'] ?: 'SUPERVISOR_ONLY'));
$isDualExaminer = $effectiveGradingMode === 'DUAL_EXAMINER';

$credential = null;
$ed25519Signature = null;
$ed25519KeyId = null;
$revocationInfo = null;
$onchainEvidence = null;
$anchorInfo = [
    'state'    => 'NOT_ANCHORED',
    'label'    => 'Chưa neo chuỗi',
    'message'  => 'Chứng nhận chưa được ký phát hành hoặc chưa neo blockchain.',
    'tx_hash'  => null,
    'evidence' => null,
];
$anchorState = $anchorInfo['state'];
$anchorMessage = $anchorInfo['message'];
$isTamperedRecord = false;
$qr_image_url = '';
$approverRole = 'Trưởng Khoa';

if ($isCourseProject) {
    $targetRegIds = [(int)$result['registration_id']];
    if (!empty($result['group_id'])) {
        $groupRegRows = fetchAll("SELECT id FROM registrations WHERE group_id = ?", [(int)$result['group_id']]);
        foreach ($groupRegRows as $gr) {
            $targetRegIds[] = (int)$gr['id'];
        }
        $targetRegIds = array_values(array_unique(array_filter($targetRegIds)));
    }
    $inClause = implode(',', array_fill(0, count($targetRegIds), '?'));
    $tsaRecord = fetchOne(
        "SELECT file_hash, timestamp_token, proof_signature, created_at FROM tsa_records WHERE registration_id IN ({$inClause}) ORDER BY id DESC LIMIT 1",
        $targetRegIds
    );
    $latestSubmissionTsa = fetchOne(
        "SELECT id, copyright_hash, tsa_serial, submitted_at FROM submissions WHERE registration_id IN ({$inClause}) ORDER BY id DESC LIMIT 1",
        $targetRegIds
    );
} else {
    try {
        $publishedAssessment = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::publishedAssessmentForStudent((int)$result['registration_id'], (int)$sid);
    } catch (\Throwable $e) {
        error_log('Published assessment unavailable: ' . $e->getMessage());
    }

    $deanUser = fetchOne("SELECT full_name, role FROM users WHERE role = 'dean' AND is_active = 1 LIMIT 1");
    $approverRole = 'Chủ tịch Hội đồng';
    if ($publishedAssessment && !empty($publishedAssessment['approver_id'])) {
        $approval = fetchOne('SELECT full_name, role FROM users WHERE id = ?', [$publishedAssessment['approver_id']]);
        $result['dean_name'] = $approval['full_name'] ?? null;
        $approverRole = ($approval && ($approval['role'] ?? '') === 'dean') ? 'Trưởng Khoa' : 'Chủ tịch Hội đồng';
    }
    if (empty($result['dean_name'])) {
        $result['dean_name'] = $deanUser['full_name'] ?? 'Ban Chủ nhiệm Khoa';
        $approverRole = 'Trưởng Khoa';
    }

    // Lấy hồ sơ chứng chỉ học thuật số và chữ ký thể chế Ed25519
    $credential = fetchOne("
        SELECT * FROM academic_credentials 
        WHERE registration_id = ? 
        ORDER BY id DESC LIMIT 1
    ", [$result['registration_id']]);

    if (!empty($credential['signature'])) {
        $parsedSig = json_decode($credential['signature'], true);
        if (!empty($parsedSig['signature'])) {
            $ed25519Signature = $parsedSig['signature'];
            $ed25519KeyId = $parsedSig['key_id'] ?? null;
        }
    }

    // Bằng chứng thu hồi & neo Blockchain On-Chain Sepolia (xác thực theo từng chứng nhận)
    if ($credential && !empty($credential['id'])) {
        try {
            $revocationInfo = \SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge::repository()->getRevocation((int)$credential['id']);
        } catch (\Throwable) {
            $revocationInfo = null;
        }
        if (in_array($credential['status'] ?? '', ['ISSUED', 'ACTIVE'], true) || $revocationInfo !== null) {
            try {
                $trust = \SmartThesis\Modules\Trust\Presentation\TrustBridge::verifyIssuedCredential((string)$credential['id']);
            } catch (\Throwable $e) {
                error_log('Trust anchor check unavailable: ' . $e->getMessage());
                $trust = ['local' => 'NOT_AVAILABLE', 'chain' => 'CHAIN_UNAVAILABLE'];
            }
            $anchorInfo = \SmartThesis\Modules\Trust\Presentation\TrustBridge::classifyAnchorDisplayState($trust, $credential, $revocationInfo);
            $onchainEvidence = $anchorInfo['evidence'];
        }
    }
    $anchorState = $anchorInfo['state'];
    $anchorMessage = $anchorInfo['message'];
    $isTamperedRecord = $anchorState === 'DATA_TAMPERED'
        || !empty($credential['tampered'])
        || !empty($trust['tampered']);

    // URL tra cứu & mã QR e-profile (tạo offline, không dùng HTTP_HOST hay API QR bên thứ ba)
    $configuredOrigin = function_exists('env') ? (string)env('APP_URL', '') : '';
    $parsedOrigin = $configuredOrigin !== '' ? parse_url($configuredOrigin) : false;
    $safeOrigin = (is_array($parsedOrigin) && !empty($parsedOrigin['scheme']) && !empty($parsedOrigin['host']))
        ? rtrim($configuredOrigin, '/')
        : '';
    $basePrefix = BASE_URL !== '' ? BASE_URL : '';
    $eprofile_url = ($safeOrigin !== '' ? $safeOrigin : $basePrefix) . '/student/e-profile.php';
    $verifyPath = !empty($credential['verification_id'])
        ? '/verify-academic-credential.php?token=' . rawurlencode((string)$credential['verification_id'])
        : '/student/e-profile.php';
    $verify_url = ($safeOrigin !== '' ? $safeOrigin : $basePrefix) . $verifyPath;
    $qrPayloadUrl = ($safeOrigin !== '' ? $safeOrigin : 'http://127.0.0.1' . $basePrefix) . $verifyPath;
    $qr_image_url = SimpleQR::getBase64($qrPayloadUrl);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php 
    $page_title = $isCourseProject
        ? 'Kết quả Đồ án học phần'
        : ($result['type']==='internship'?'Kết quả chấm điểm thực tập':'Kết quả chấm điểm đồ án');
    include '../includes/student_header.php'; 
    ?>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <!-- Navbar Glassmorphism -->
    <?php include '../includes/student_navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 w-full container mx-auto px-4 sm:px-6 py-10 pb-28 md:pb-12 max-w-[1200px]">
        
        <div class="st-page-head">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span> Kết quả</span>
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_right</span>
                    <span class="text-blue-700 dark:text-blue-400 font-semibold"><?= $isCourseProject ? 'Đồ án học phần tín chỉ' : 'Chứng nhận tốt nghiệp' ?></span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0"><?= $isCourseProject ? 'Kết quả đồ án học phần' : ($result['type']==='internship'?'Kết quả chấm điểm thực tập':'Kết quả chấm điểm đồ án') ?></h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm sm:text-base font-normal leading-relaxed max-w-2xl m-0"><?= $isCourseProject ? 'Bảng điểm đã chốt của Đồ án học phần tín chỉ, tách biệt hoàn toàn với đánh giá Hội đồng QĐ 339 và Chứng nhận Tốt nghiệp.' : 'Kết quả đã chốt trong hệ thống. Thông tin phê duyệt và chữ ký chỉ được hiển thị khi có hồ sơ tương ứng.' ?></p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <?php $canAppealResult = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::canStudentAppeal((int)$result['registration_id'], $student_id); ?>
                <?php if ($canAppealResult): ?>
                    <a href="appeal_grade.php?reg_id=<?= (int)$result['registration_id'] ?>" class="px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors shadow-sm flex items-center gap-2 no-underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">gavel</span> Khiếu nại điểm
                    </a>
                <?php endif; ?>
                <?php if (!$isCourseProject && $result['reg_status']==='completed' && (float)$result['final_score']>=5.0): ?><a href="completion-certificate.php?reg_id=<?= (int)$result['registration_id'] ?>" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg flex items-center gap-2 shadow-sm transition-colors text-xs font-semibold no-underline">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">workspace_premium</span> Xem chứng nhận
                </a><?php endif; ?>
            </div>
        </div>

        <?php if (count($allResults) > 1): ?>
        <nav class="st-switcher mb-8" aria-label="Chọn hồ sơ đã chốt điểm">
            <div class="st-switcher-head">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Hồ sơ đã chốt điểm</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-mono font-semibold text-slate-700 dark:text-slate-200 tabular-nums"><?= count($allResults) ?> hồ sơ</span>
                </div>
                <span class="text-xs text-slate-500 dark:text-slate-400">Hiển thị đầy đủ Khóa luận / Thực tập TN và các Đồ án học phần</span>
            </div>
            <div class="st-switcher-grid">
                <?php foreach ($allResults as $item):
                    $isActiveItem = (int)$item['registration_id'] === (int)$result['registration_id'];
                    $itemIsCp = (($item['topic_type'] ?? '') === 'course_project') || !empty($item['section_id']) || (($item['type'] ?? '') === 'course_project');
                    $itemCode = $itemIsCp
                        ? (!empty($item['course_code']) ? (string)$item['course_code'] : 'Đồ án HP')
                        : (($item['topic_type'] ?? '') === 'internship' ? 'Thực tập TN' : 'KLTN');
                    $itemName = $itemIsCp
                        ? (!empty($item['course_name']) ? (string)$item['course_name'] : (!empty($item['topic_title']) ? (string)$item['topic_title'] : 'Đồ án học phần'))
                        : (($item['topic_type'] ?? '') === 'internship' ? 'Thực tập tốt nghiệp' : 'Khóa luận tốt nghiệp');
                    $itemFullLabel = $itemCode . ' — ' . $itemName;
                ?>
                <a href="results.php?reg_id=<?= (int)$item['registration_id'] ?>"
                   class="st-switcher-card <?= $isActiveItem ? 'is-active' : '' ?>"
                   <?= $isActiveItem ? 'aria-current="page"' : '' ?>
                   title="<?= htmlE($itemFullLabel) ?>">
                    <div class="st-switcher-card-body">
                        <div class="st-switcher-card-top">
                            <span class="st-switcher-code <?= !$itemIsCp ? 'is-capstone' : '' ?>"><?= htmlE($itemCode) ?></span>
                            <?php if ($itemIsCp && !empty($item['group_code'])): ?>
                                <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400 tabular-nums">(<?= htmlE((string)$item['group_code']) ?>)</span>
                            <?php endif; ?>
                        </div>
                        <span class="st-switcher-title"><?= htmlE($itemName) ?></span>
                    </div>
                    <span class="st-switcher-score"><?= number_format((float)$item['final_score'], 2) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </nav>
        <?php endif; ?>

        <?php if ($isCourseProject): ?>
            <?php
            $adjVal = $result['individual_adjustment'] !== null ? (float)$result['individual_adjustment'] : null;
            $adjFormatted = $adjVal === null
                ? 'Chưa áp dụng'
                : (($adjVal > 0 ? '+' : '') . number_format($adjVal, 2));
            $modeLabel = $isDualExaminer ? '2 Giảng viên Độc lập (DUAL_EXAMINER)' : '1 Giảng viên Hướng dẫn (SUPERVISOR_ONLY)';
            ?>
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 mb-12">
                <!-- Main Course Project Result Card (Light & Dark Design System v3) -->
                <div class="xl:col-span-8">
                    <div class="bento-card bg-white dark:bg-slate-900 rounded-xl p-6 sm:p-8 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 mb-8 border-b border-slate-100 dark:border-slate-800 pb-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center border border-blue-200 dark:border-blue-800 shrink-0">
                                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-300 text-2xl" aria-hidden="true">layers</span>
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                        <?php if (!empty($result['course_code'])): ?>
                                            <span class="px-2.5 py-0.5 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-mono font-medium rounded-md border border-blue-200 dark:border-blue-800">
                                                <?= htmlE((string)$result['course_code'] . (!empty($result['section_code']) ? ' · ' . (string)$result['section_code'] : '')) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($result['group_code'])): ?>
                                            <span class="px-2.5 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-mono font-medium rounded-md border border-slate-200 dark:border-slate-700">
                                                Nhóm <?= htmlE((string)$result['group_code']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="text-xl font-semibold leading-tight max-w-xl text-slate-900 dark:text-white m-0"><?= htmlE($result['topic_title']) ?></h3>
                                    <?php if (!empty($result['course_name'])): ?>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0"><?= htmlE($result['course_name']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="sm:text-right shrink-0 space-y-2">
                                <span class="px-3 py-1.5 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-semibold rounded-md border border-emerald-200 dark:border-emerald-800 flex items-center justify-end gap-1.5 w-fit sm:ml-auto">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check_circle</span> <?= $result['reg_status']==='completed'?'Hoàn thành':'Đã chốt điểm' ?>
                                </span>
                                <span class="inline-block px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-[11px] font-mono font-medium rounded-md border border-slate-200 dark:border-slate-700">
                                    <?= htmlE($effectiveGradingMode) ?>
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                            <div class="space-y-3.5">
                                <h5 class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-3 px-1 m-0">Chi tiết điểm học phần</h5>

                                <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">groups</span></div>
                                        <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Điểm nền nhóm</span>
                                    </div>
                                    <span class="text-lg font-semibold font-mono text-slate-900 dark:text-white tabular-nums"><?= $result['group_base_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$result['group_base_score'], 2) ?></span>
                                </div>

                                <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">tune</span></div>
                                        <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Điều chỉnh cá nhân</span>
                                    </div>
                                    <span class="text-lg font-semibold font-mono text-slate-900 dark:text-white tabular-nums"><?= htmlE($adjFormatted) ?></span>
                                </div>

                                <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_check</span></div>
                                        <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Điểm GV hướng dẫn</span>
                                    </div>
                                    <span class="text-lg font-semibold font-mono text-slate-900 dark:text-white tabular-nums"><?= $result['supervisor_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$result['supervisor_score'], 2) ?></span>
                                </div>

                                <?php if ($isDualExaminer || $result['examiner_score'] !== null): ?>
                                <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">rate_review</span></div>
                                        <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Điểm GV vấn đáp</span>
                                    </div>
                                    <span class="text-lg font-semibold font-mono text-slate-900 dark:text-white tabular-nums"><?= $result['examiner_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$result['examiner_score'], 2) ?></span>
                                </div>
                                <?php endif; ?>

                                <div class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-xs text-slate-700 dark:text-slate-200 font-normal">
                                    Chế độ đánh giá: <strong class="font-semibold"><?= htmlE($modeLabel) ?></strong>
                                </div>
                            </div>

                            <div class="flex flex-col justify-center items-center text-center p-8 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700">
                                <span class="text-xs font-medium text-blue-700 dark:text-blue-400 mb-3">Điểm tổng kết</span>
                                <div class="text-5xl md:text-6xl font-semibold leading-none tracking-tight text-blue-700 dark:text-blue-400 font-mono tabular-nums"><?= number_format((float)$result['final_score'], 2) ?></div>
                                <div class="mt-6">
                                    <?php if ((float)$result['final_score'] >= 5.0): ?>
                                        <div class="px-5 py-2 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-lg text-xs font-semibold">Kết quả: Đạt</div>
                                    <?php else: ?>
                                        <div class="px-5 py-2 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 rounded-lg text-xs font-semibold">Kết quả: Không đạt</div>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-5 text-slate-500 dark:text-slate-400 text-xs font-medium">
                                    Xếp loại:
                                    <span class="text-slate-900 dark:text-white font-semibold ml-1">
                                        <?php
                                            $s = (float)$result['final_score'];
                                            if ($s >= 9) echo "Xuất sắc";
                                            elseif ($s >= 8) echo "Giỏi";
                                            elseif ($s >= 7) echo "Khá";
                                            elseif ($s >= 5) echo "Trung bình";
                                            else echo "Yếu";
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-800">
                            <h5 class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 mb-3 flex items-center gap-2 m-0">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chat</span> Nhận xét đánh giá học phần
                            </h5>
                            <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-sm sm:text-base leading-relaxed font-normal">
                                "<?= htmlE($result['council_remark'] ?: 'Chưa có nhận xét được lưu.') ?>"
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar: RFC 3161 TSA & Instructors -->
                <div class="xl:col-span-4 space-y-6">
                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 flex items-center justify-center border border-blue-200 dark:border-blue-800">
                                <span class="material-symbols-outlined" aria-hidden="true">schedule_send</span>
                            </div>
                            <div>
                                <h2 class="text-base font-semibold m-0 text-slate-900 dark:text-white">Bảo chứng RFC 3161 TSA</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal m-0">Dấu thời gian &amp; E-Profile</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-xs text-slate-700 dark:text-slate-300 leading-relaxed mb-4">
                            Đồ án học phần tín chỉ được bảo chứng bằng dấu thời gian <strong>RFC 3161 TSA</strong> và đồng bộ vào <strong>Hồ sơ học thuật điện tử (E-Profile)</strong>. Chứng nhận W3C VC 2.0 và neo Ethereum Sepolia chỉ áp dụng cho Khóa luận / Thực tập tốt nghiệp.
                        </div>

                        <?php if ($tsaRecord): ?>
                            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 space-y-2 mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-emerald-800 dark:text-emerald-300">RFC 3161 TSA đã ghi nhận</span>
                                    <span class="px-2 py-0.5 bg-emerald-600 text-white text-[11px] font-mono font-medium rounded-md">TSA</span>
                                </div>
                                <p class="text-[11px] font-mono text-emerald-800 dark:text-emerald-300 break-all m-0"><?= htmlE((string)$tsaRecord['file_hash']) ?></p>
                                <?php if (!empty($tsaRecord['created_at'])): ?>
                                    <p class="text-xs text-emerald-700 dark:text-emerald-300 font-medium font-mono tabular-nums m-0">Thời điểm TSA: <?= date('H:i - d/m/Y', strtotime((string)$tsaRecord['created_at'])) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($latestSubmissionTsa && (!empty($latestSubmissionTsa['copyright_hash']) || !empty($latestSubmissionTsa['tsa_serial']))): ?>
                            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 space-y-2 mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-emerald-800 dark:text-emerald-300">Bằng chứng nộp sản phẩm TSA</span>
                                    <span class="px-2 py-0.5 bg-emerald-600 text-white text-[11px] font-mono font-medium rounded-md">SHA-256</span>
                                </div>
                                <p class="text-[11px] font-mono text-emerald-800 dark:text-emerald-300 break-all m-0"><?= htmlE((string)($latestSubmissionTsa['copyright_hash'] ?: $latestSubmissionTsa['tsa_serial'])) ?></p>
                                <?php if (!empty($latestSubmissionTsa['submitted_at'])): ?>
                                    <p class="text-xs text-emerald-700 dark:text-emerald-300 font-medium font-mono tabular-nums m-0">Nộp lúc: <?= date('H:i - d/m/Y', strtotime((string)$latestSubmissionTsa['submitted_at'])) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 mb-4">
                                Chưa có bản ghi dấu thời gian RFC 3161 TSA riêng cho học phần này.
                            </div>
                        <?php endif; ?>

                        <div class="space-y-2.5">
                            <a href="e-profile.php" class="w-full py-2.5 min-h-[44px] px-4 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors flex items-center justify-center gap-2 no-underline">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">badge</span> Mở hồ sơ E-Profile
                            </a>
                            <?php if (!empty($result['section_id'])): ?>
                            <a href="course-projects.php?section_id=<?= (int)$result['section_id'] ?>" class="w-full py-2.5 min-h-[44px] px-4 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold transition-colors flex items-center justify-center gap-2 no-underline">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">layers</span> Về lớp học phần
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                        <h3 class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-5 border-b border-slate-100 dark:border-slate-800 pb-3">Giảng viên đánh giá</h3>
                        <div class="space-y-4">
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-200 dark:border-blue-800">
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">person</span>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Giảng viên phụ trách / hướng dẫn</p>
                                    <p class="font-semibold text-slate-900 dark:text-white text-sm m-0"><?= htmlE($result['lecturer_name']) ?></p>
                                </div>
                            </div>
                            <?php if ($isDualExaminer && !empty($result['examiner_name'])): ?>
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0 border border-amber-200 dark:border-amber-800">
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">rate_review</span>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Giảng viên vấn đáp / phản biện</p>
                                    <p class="font-semibold text-slate-900 dark:text-white text-sm m-0"><?= htmlE($result['examiner_name']) ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
        <?php if ($publishedAssessment):
            $components = $publishedAssessment['score'];
            $publishedPolicyVer = (string)($publishedAssessment['policy_version'] ?? '');
            $isQd369Published = stripos($publishedPolicyVer, 'QD369') !== false || ($publishedAssessment['source'] ?? '') === 'UNIFIED_QD369';
            $publishedPolicyBadge = $isQd369Published ? 'Phiên bản QĐ 369 (BM 2.5)' : 'Phiên bản QĐ 339 (Điều 9)';
            $qd369Formula = (string)($publishedAssessment['formula_code'] ?? $components['formula_code'] ?? (($components['tp1'] ?? null) !== null ? 'CT2' : 'CT1'));
        ?>
        <section class="bento-card p-6 sm:p-7 mb-8 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 rounded-xl shadow-sm" data-assessment-published="true">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 pb-5 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-lg bg-blue-700 text-white flex items-center justify-center shadow-sm shrink-0">
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">verified</span>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2.5 py-0.5 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium rounded-md border border-blue-200 dark:border-blue-800"><?= htmlE($publishedPolicyBadge) ?></span>
                            <span class="text-xs text-slate-400">·</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums font-medium">Biên bản #<?= (int)$publishedAssessment['minutes_id'] ?></span>
                        </div>
                        <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Hồ sơ đánh giá &amp; bảng điểm thành phần đã phê duyệt</h2>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums font-medium flex items-center gap-1.5 bg-slate-50 dark:bg-slate-800 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700">
                        <span class="material-symbols-outlined text-[16px] text-slate-400" aria-hidden="true">schedule</span>
                        Công bố: <?= htmlE($publishedAssessment['published_at']) ?>
                    </span>
                    <a href="completion-certificate.php" class="px-4 py-2 min-h-[44px] bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-50 text-blue-700 dark:text-blue-300 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 border border-blue-200 dark:border-blue-800 no-underline">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">print</span> Bản in pháp nhân
                    </a>
                </div>
            </div>

            <?php if ($isQd369Published):
                $qdTp1Applicable = $qd369Formula === 'CT2' && ($components['tp1'] ?? null) !== null;
                $qdTp4Weight = $qd369Formula === 'CT2' ? '60%' : '80%';
                $qdFormulaText = $qd369Formula === 'CT2'
                    ? 'Công thức CT2 (QĐ 369): 20% TP1 + 10% TP2 + 10% TP3 + 60% TP4'
                    : 'Công thức CT1 (QĐ 369): 10% TP2 + 10% TP3 + 80% TP4';
            ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-5" data-policy-formula="<?= htmlE($qd369Formula) ?>">
                <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700">
                    <div class="flex justify-between items-start mb-2">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums"><?= $qdTp1Applicable ? 'TP1 (20%)' : 'TP1 (CT1)' ?></span>
                        <span class="px-2 py-0.5 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium rounded-md">Doanh nghiệp</span>
                    </div>
                    <?php if ($qdTp1Applicable): ?>
                        <div class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= number_format((float)$components['tp1'], 2) ?><small class="text-xs text-slate-400 ml-1">/10</small></div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">Điểm đánh giá từ Doanh nghiệp</p>
                    <?php else: ?>
                        <div class="text-base font-semibold text-slate-600 dark:text-slate-300">Không áp dụng</div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">Thực hiện tại Trường (CT1)</p>
                    <?php endif; ?>
                </div>

                <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700">
                    <div class="flex justify-between items-start mb-2">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">TP2 (10%)</span>
                        <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium rounded-md">Thái độ</span>
                    </div>
                    <div class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= ($components['tp2'] ?? null) === null ? 'Chưa có' : number_format((float)$components['tp2'], 2) ?><?php if (($components['tp2'] ?? null) !== null): ?><small class="text-xs text-slate-400 ml-1">/10</small><?php endif; ?></div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">Chuyên cần &amp; thái độ thực hiện</p>
                </div>

                <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700">
                    <div class="flex justify-between items-start mb-2">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">TP3 (10%)</span>
                        <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium rounded-md">Thành tích</span>
                    </div>
                    <div class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= ($components['tp3'] ?? null) === null ? 'Chưa có' : number_format((float)$components['tp3'], 2) ?><?php if (($components['tp3'] ?? null) !== null): ?><small class="text-xs text-slate-400 ml-1">/10</small><?php endif; ?></div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">NCKH / Kỹ năng chuyên môn</p>
                </div>

                <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700">
                    <div class="flex justify-between items-start mb-2">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">TP4 (<?= htmlE($qdTp4Weight) ?>)</span>
                        <span class="px-2 py-0.5 bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium rounded-md">Hội đồng</span>
                    </div>
                    <div class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= ($components['tp4'] ?? null) === null ? 'Chưa có' : number_format((float)$components['tp4'], 2) ?><?php if (($components['tp4'] ?? null) !== null): ?><small class="text-xs text-slate-400 ml-1">/10</small><?php endif; ?></div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">Đánh giá chuyên môn hội đồng</p>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between text-xs text-slate-500 dark:text-slate-400 font-medium gap-2">
                <span class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-blue-600" aria-hidden="true">calculate</span>
                    <strong><?= htmlE($qdFormulaText) ?></strong>
                </span>
                <span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                    <span class="material-symbols-outlined text-[16px] text-emerald-600" aria-hidden="true">task_alt</span>
                    Hồ sơ phiếu chấm và biên bản đã lưu trữ hợp lệ trên hệ thống học vụ
                </span>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-5">
                <!-- TP1 -->
                <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700">
                    <div class="flex justify-between items-start mb-2">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">TP1 (30%)</span>
                        <span class="px-2 py-0.5 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium rounded-md">Quá trình</span>
                    </div>
                    <div class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= number_format($components['tp1'], 1) ?><small class="text-xs text-slate-400 ml-1">/10</small></div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">Thái độ nghiên cứu &amp; chuyên cần</p>
                </div>

                <!-- TP2 -->
                <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700">
                    <div class="flex justify-between items-start mb-2">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">TP2 (10%)</span>
                        <span class="px-2 py-0.5 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-xs font-medium rounded-md">Minh chứng</span>
                    </div>
                    <div class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= number_format($components['tp2'], 1) ?><small class="text-xs text-slate-400 ml-1">/10</small></div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">Thành tích nghiên cứu &amp; đổi mới sáng tạo</p>
                </div>

                <!-- TP3/TP4 -->
                <div class="bg-slate-50 dark:bg-slate-800/60 p-5 rounded-xl border border-slate-200 dark:border-slate-700">
                    <div class="flex justify-between items-start mb-2">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums"><?= $result['type']==='internship'?'TP4':'TP3' ?> (60%)</span>
                        <span class="px-2 py-0.5 bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium rounded-md">Chuyên môn</span>
                    </div>
                    <div class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= number_format($result['type']==='internship'?$components['tp4']:$components['tp3'], 1) ?><small class="text-xs text-slate-400 ml-1">/10</small></div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1 m-0"><?= $result['type']==='internship'?'Đánh giá Doanh nghiệp & Báo cáo':'Hội đồng chấm bảo vệ chuyên môn' ?></p>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between text-xs text-slate-500 dark:text-slate-400 font-medium gap-2">
                <span class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-blue-600" aria-hidden="true">calculate</span>
                    Công thức: <strong>30% TP1 + 10% TP2 + 60% Chuyên môn</strong>
                </span>
                <span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                    <span class="material-symbols-outlined text-[16px] text-emerald-600" aria-hidden="true">task_alt</span>
                    Hồ sơ phiếu chấm và biên bản đã lưu trữ hợp lệ trên hệ thống học vụ
                </span>
            </div>
            <?php endif; ?>
        </section>
        <?php else: ?>
        <div class="bento-card p-5 mb-8 border border-amber-200 bg-amber-50 rounded-xl flex items-center gap-4">
            <span class="material-symbols-outlined text-amber-600 text-2xl" aria-hidden="true">info</span>
            <div>
                <p class="font-semibold text-amber-900 m-0 text-sm">Chưa có hồ sơ phiếu chấm và biên bản theo phiên bản mới. Điểm lịch sử được giữ nguyên.</p>
                <p class="text-xs text-amber-700 m-0 mt-0.5">Kết quả chốt sổ vẫn được bảo lưu nguyên vẹn.</p>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 mb-12">
            <!-- Main Result Card (Light & Dark Design System v3) -->
            <div class="xl:col-span-8">
                <div class="bento-card bg-white dark:bg-slate-900 rounded-xl p-6 sm:p-8 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 mb-8 border-b border-slate-100 dark:border-slate-800 pb-6">
                        <div class="flex items-center gap-4">
                            <?php $isInternTrack = (($result['topic_type'] ?? ($result['type'] ?? '')) === 'internship'); ?>
                            <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center border border-blue-200 dark:border-blue-800 shrink-0">
                                <span class="material-symbols-outlined text-blue-700 dark:text-blue-300 text-2xl" aria-hidden="true"><?= $isInternTrack ? 'apartment' : 'school' ?></span>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1"><?= $isInternTrack ? 'Chuyên đề thực tập' : 'Đề tài khóa luận' ?></span>
                                <h3 class="text-xl font-semibold leading-tight max-w-xl text-slate-900 dark:text-white m-0"><?= htmlE($result['topic_title']) ?></h3>
                            </div>
                        </div>
                        <div class="sm:text-right shrink-0">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1.5">Trạng thái</span>
                            <span class="px-3 py-1.5 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-semibold rounded-md border border-emerald-200 dark:border-emerald-800 flex items-center justify-end gap-1.5 w-fit sm:ml-auto">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check_circle</span> <?= $result['reg_status']==='completed'?'Hoàn thành':'Đã chốt điểm' ?>
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                        <!-- Scores List -->
                        <div class="space-y-3.5">
                            <h5 class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-3 px-1 m-0">Bảng điểm chi tiết</h5>
                            
                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">auto_stories</span></div>
                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Tiến độ (Pre-defense)</span>
                                </div>
                                <span class="text-lg font-semibold font-mono text-slate-900 dark:text-white tabular-nums"><?= $result['pre_defense_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$result['pre_defense_score'], 1) ?></span>
                            </div>

                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_check</span></div>
                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Hướng dẫn</span>
                                </div>
                                <span class="text-lg font-semibold font-mono text-slate-900 dark:text-white tabular-nums"><?= $result['supervisor_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$result['supervisor_score'], 1) ?></span>
                            </div>

                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">rate_review</span></div>
                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Phản biện</span>
                                </div>
                                <span class="text-lg font-semibold font-mono text-slate-900 dark:text-white tabular-nums"><?= $result['examiner_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$result['examiner_score'], 1) ?></span>
                            </div>

                            <div class="flex justify-between items-center bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">gavel</span></div>
                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Hội đồng</span>
                                </div>
                                <span class="text-lg font-semibold font-mono text-slate-900 dark:text-white tabular-nums"><?= $result['type']==='internship' ? 'Không áp dụng' : ($result['council_score'] === null ? 'Chưa có dữ liệu' : number_format((float)$result['council_score'], 1)) ?></span>
                            </div>
                        </div>

                        <!-- Final Grade Summary -->
                        <div class="flex flex-col justify-center items-center text-center p-8 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700">
                            <span class="text-xs font-medium text-blue-700 dark:text-blue-400 mb-3">Điểm tổng kết</span>
                            <div class="text-5xl md:text-6xl font-semibold leading-none tracking-tight text-blue-700 dark:text-blue-400 font-mono tabular-nums"><?= number_format($result['final_score'], 1) ?></div>
                            
                            <div class="mt-6">
                                <?php if ($result['final_score'] >= 5.0): ?>
                                    <div class="px-5 py-2 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-lg text-xs font-semibold">Kết quả: Đạt</div>
                                <?php else: ?>
                                    <div class="px-5 py-2 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 rounded-lg text-xs font-semibold">Kết quả: Không đạt</div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mt-5 text-slate-500 dark:text-slate-400 text-xs font-medium">
                                Xếp loại:
                                <span class="text-slate-900 dark:text-white font-semibold ml-1">
                                    <?php 
                                        $s = $result['final_score'];
                                        if ($s >= 9) echo "Xuất sắc";
                                        else if ($s >= 8) echo "Giỏi";
                                        else if ($s >= 7) echo "Khá";
                                        else if ($s >= 5) echo "Trung bình";
                                        else echo "Yếu";
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Council Remarks Section -->
                    <div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-800">
                        <h5 class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 mb-3 flex items-center gap-2 m-0">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chat</span> Nhận xét trong biên bản đánh giá
                        </h5>
                        <div class="bg-slate-50 dark:bg-slate-800/60 p-6 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-sm sm:text-base leading-relaxed font-normal">
                            "<?= htmlE($result['council_remark'] ?: 'Chưa có nhận xét được lưu.') ?>"
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Sidebar — Verification & Signatures -->
            <div class="xl:col-span-4 space-y-6">
                <!-- Digital Signature Card -->
                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <div class="flex items-center gap-3 mb-5">
                        <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 flex items-center justify-center border border-blue-200 dark:border-blue-800">
                            <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                        </div>
                        <div>
                            <h2 class="text-base font-semibold m-0 text-slate-900 dark:text-white">Xác thực ký số</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal m-0">Chứng thực điện tử</p>
                        </div>
                    </div>
                    
                    <!-- Institutional Ed25519 Signature -->
                    <?php if ($ed25519Signature): ?>
                        <div class="p-4 bg-blue-50 dark:bg-blue-950/40 rounded-xl border border-blue-200 dark:border-blue-800 mb-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-semibold text-blue-700 dark:text-blue-300 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">assured_workload</span> Ký số thể chế (Ed25519)
                                </span>
                                <span class="px-2 py-0.5 bg-blue-700 text-white text-[11px] font-mono font-medium rounded-md">RFC 8785</span>
                            </div>
                            <p class="text-[11px] font-mono text-slate-700 dark:text-slate-200 break-all leading-relaxed m-0 bg-white dark:bg-slate-900 p-2.5 rounded-lg border border-blue-200 dark:border-slate-700">
                                <?= htmlE(substr($ed25519Signature, 0, 64)) ?>...
                            </p>
                            <?php if ($ed25519KeyId): ?>
                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-1.5 m-0">Key ID: <?= htmlE(substr($ed25519KeyId, 0, 32)) ?>...</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Review / Assessor Signature -->
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 mb-4">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1.5">Mã băm phiếu chấm hội đồng</p>
                        <p class="text-[11px] font-mono font-medium text-slate-700 dark:text-slate-200 break-all leading-relaxed m-0">
                            <?= htmlE($result['digital_signature'] ?: 'Hồ sơ chưa ghi nhận mã ký') ?>
                        </p>
                    </div>
                    
                    <div class="flex items-center gap-3.5 py-4 border-t border-slate-100 dark:border-slate-800">
                        <div class="w-9 h-9 rounded-lg bg-slate-50 dark:bg-slate-800 flex items-center justify-center text-slate-400 shrink-0 border border-slate-200 dark:border-slate-700">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">history</span>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Thời gian ký kết</p>
                            <p class="font-semibold text-slate-900 dark:text-white text-xs font-mono tabular-nums m-0"><?= $result['signed_at'] ? date('H:i - d/m/Y', strtotime($result['signed_at'])) : 'Chưa ký' ?></p>
                        </div>
                    </div>
                    
                    <?php if ($revocationInfo !== null): ?>
                    <div class="mt-2 p-3.5 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 rounded-lg flex items-start gap-2 text-xs font-semibold border border-rose-200 dark:border-rose-800">
                        <span class="material-symbols-outlined text-[18px] text-rose-600 dark:text-rose-400 shrink-0" aria-hidden="true">gavel</span>
                        <div>
                            <div>Chứng nhận đã bị thu hồi (REVOKED)</div>
                            <?php if (!empty($revocationInfo['reason'])): ?>
                                <div class="font-normal text-[11px] text-rose-700 dark:text-rose-300 mt-0.5">Lý do: <?= htmlE($revocationInfo['reason']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php elseif ($isTamperedRecord): ?>
                    <div class="mt-2 p-3.5 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 rounded-lg flex items-start gap-2 text-xs font-semibold border border-rose-200 dark:border-rose-800" data-tamper-alert="true">
                        <span class="material-symbols-outlined text-[18px] text-rose-600 dark:text-rose-400 shrink-0" aria-hidden="true">gpp_bad</span>
                        <div>
                            <div>Cảnh báo: Phát hiện hồ sơ bị chỉnh sửa sau khi ký số — Đã khóa xác thực</div>
                            <div class="font-normal text-[11px] text-rose-700 dark:text-rose-300 mt-0.5">Dữ liệu hiện tại không khớp với bản ghi đóng băng Ed25519 / Merkle Sepolia. Vui lòng liên hệ Phòng Đào tạo / Khoa để đối soát.</div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="mt-2 p-3.5 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 rounded-lg flex items-center gap-2 text-xs font-semibold border border-emerald-200 dark:border-emerald-800">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span> Chứng nhận đã ký số và công bố
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Academic Information -->
                <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                    <h3 class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-5 border-b border-slate-100 dark:border-slate-800 pb-3">Pháp nhân chứng nhận</h3>
                    
                    <div class="space-y-5">
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-200 dark:border-blue-800">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">person</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Giảng viên hướng dẫn</p>
                                <p class="font-semibold text-slate-900 dark:text-white text-sm m-0"><?= htmlE($result['lecturer_name']) ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0 border border-amber-200 dark:border-amber-800">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">admin_panel_settings</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5"><?= htmlE($approverRole) ?></p>
                                <p class="font-semibold text-slate-900 dark:text-white text-sm m-0"><?= htmlE($result['dean_name']) ?></p>
                            </div>
                        </div>

                        <!-- Real QR Code quét E-Profile & On-Chain Anchor -->
                        <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-800 text-center">
                            <div class="w-36 h-36 mx-auto mb-3 p-2 bg-white border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm flex items-center justify-center">
                                <img src="<?= htmlE($qr_image_url) ?>" alt="Mã QR tra cứu E-Profile" class="w-full h-full object-contain">
                            </div>
                            <p class="text-xs font-semibold text-slate-800 dark:text-white mb-1 flex items-center justify-center gap-1">
                                <span class="material-symbols-outlined text-[16px] text-blue-700 dark:text-blue-400" aria-hidden="true">qr_code_scanner</span> Quét tra cứu E-Profile
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mb-4">Mã QR truy xuất Hồ sơ Học thuật Điện tử chính chủ</p>
                            
                            <a href="e-profile.php" class="w-full py-2.5 min-h-[44px] px-4 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold transition-colors flex items-center justify-center gap-2 mb-3 no-underline">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">badge</span> Mở trang E-Profile
                            </a>

                            <?php if ($anchorState === 'CHAIN_ANCHOR_VERIFIED' && !empty($onchainEvidence['tx_hash'])): ?>
                                <div class="p-4 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl text-left" data-anchor-state="CHAIN_ANCHOR_VERIFIED">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="flex items-center gap-1.5 text-emerald-800 dark:text-emerald-300 text-xs font-semibold">
                                            <span class="material-symbols-outlined text-[16px] text-emerald-600 dark:text-emerald-400" aria-hidden="true">link</span> On-Chain Sepolia
                                        </span>
                                        <span class="px-2 py-0.5 bg-emerald-600 text-white text-[11px] font-mono font-medium rounded-md">CHAIN_ANCHOR_VERIFIED</span>
                                    </div>
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Mã giao dịch (TX Hash)</p>
                                    <p class="text-[11px] font-mono text-emerald-800 dark:text-emerald-300 break-all leading-tight mb-2">
                                        <?= htmlE($onchainEvidence['tx_hash']) ?>
                                    </p>
                                    <a href="https://sepolia.etherscan.io/tx/<?= htmlE($onchainEvidence['tx_hash']) ?>" target="_blank" rel="noopener noreferrer" class="text-xs text-emerald-700 dark:text-emerald-300 font-semibold flex items-center gap-1 underline">
                                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">open_in_new</span> Xác minh trên Etherscan
                                    </a>
                                </div>
                            <?php elseif ($credential && (in_array($credential['status'] ?? '', ['ISSUED', 'ACTIVE'], true) || $revocationInfo !== null)):
                                [$boxClass, $badgeClass, $iconName] = match ($anchorState) {
                                    'REVOKED'           => ['bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800', 'bg-rose-600 text-white', 'block'],
                                    'DATA_TAMPERED'     => ['bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800', 'bg-rose-600 text-white', 'gpp_bad'],
                                    'CHAIN_MISMATCH'    => ['bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800', 'bg-rose-600 text-white', 'error'],
                                    'CHAIN_UNAVAILABLE' => ['bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800', 'bg-amber-600 text-white', 'cloud_off'],
                                    'MISSING_EVIDENCE'  => ['bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800', 'bg-amber-600 text-white', 'find_in_page'],
                                    default             => ['bg-slate-50 dark:bg-slate-800/70 border-slate-200 dark:border-slate-700', 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200', 'schedule'],
                                };
                            ?>
                                <div class="p-4 border rounded-xl text-left <?= htmlE($boxClass) ?>" data-anchor-state="<?= htmlE($anchorState) ?>">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <span class="flex items-center gap-1.5 text-slate-700 dark:text-slate-200 text-xs font-semibold">
                                            <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400" aria-hidden="true"><?= htmlE($iconName) ?></span> <?= htmlE($anchorInfo['label']) ?>
                                        </span>
                                        <span class="px-2 py-0.5 text-[11px] font-mono font-medium rounded-md <?= htmlE($badgeClass) ?>"><?= htmlE($anchorState) ?></span>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 font-normal leading-relaxed m-0">
                                        <?= htmlE($anchorMessage) ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/student_footer.php'; ?>
</body>
</html>
