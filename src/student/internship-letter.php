<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/LetterService.php';
require_once '../services/NotificationService.php';
require_once '../services/AuditService.php';
require_once '../services/LocalQRGenerator.php';
require_once '../services/DocumentVerificationReference.php';

use App\Services\DocumentVerificationReference;
use App\Services\LetterService;
use App\Services\LocalQRGenerator;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

checkRole('student');
$student_id = (int)currentUser();
$page_title = 'Giấy giới thiệu Thực tập';

$letterService = new LetterService($conn);

// 0. Kiểm tra ngữ cảnh Thực tập của sinh viên (không trả 403 trên GET để hiển thị trạng thái rỗng thân thiện)
$is_intern = fetchOne("
    SELECT id FROM (
        SELECT r.id FROM registrations r JOIN topics t ON r.topic_id = t.id WHERE r.student_id = ? AND r.section_id IS NULL AND t.type = 'internship'
        UNION ALL
        SELECT ta.id FROM topic_applications ta WHERE ta.student_id = ?
    ) combined LIMIT 1
", [$student_id, $student_id]);

// 1. Lấy thông tin đăng ký thực tập hiện tại (Hỗ trợ cả Internal và B2B, bao gồm approved/in_progress/completed)
$reg = null;
if ($is_intern) {
    $reg = fetchOne("
        SELECT * FROM (
            SELECT r.id, t.title, e.id AS enterprise_id, e.name AS enterprise_name, r.approved_at AS sort_date, 'internal' AS source, r.id AS linked_registration_id
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            JOIN internship_placements ip ON r.id = ip.registration_id
            JOIN enterprises e ON ip.enterprise_id = e.id
            WHERE r.student_id = ? AND r.section_id IS NULL AND t.type = 'internship' AND r.status IN ('approved', 'in_progress', 'completed')

            UNION ALL

            SELECT ta.id, et.title, e.id AS enterprise_id, e.name AS enterprise_name, ta.application_date AS sort_date, 'b2b' AS source,
                   (SELECT ei.registration_id
                    FROM enterprise_internships ei
                    WHERE ei.application_id = ta.id AND ei.student_id = ta.student_id AND ei.registration_id IS NOT NULL
                    ORDER BY ei.id DESC LIMIT 1) AS linked_registration_id
            FROM topic_applications ta
            JOIN enterprise_topics et ON ta.topic_id = et.id
            JOIN enterprises e ON et.enterprise_id = e.id
            WHERE ta.student_id = ? AND ta.status = 'accepted'
        ) combined
        ORDER BY sort_date DESC LIMIT 1
    ", [$student_id, $student_id]);
}

// 2. Lấy lịch sử thư giới thiệu của sinh viên
$letters = fetchAll("
    SELECT il.*, e.name AS enterprise_name
    FROM introduction_letters il
    JOIN enterprises e ON il.enterprise_id = e.id
    WHERE il.student_id = ?
    ORDER BY il.created_at DESC, il.id DESC
", [$student_id]);

$activeLetter = null;
$hasOnboardedLetter = false;
foreach ($letters as $letterItem) {
    if (in_array((string)($letterItem['status'] ?? ''), ['pending', 'issued'], true) && $activeLetter === null) {
        $activeLetter = $letterItem;
    }
    if (($letterItem['onboarded_status'] ?? '') === 'onboarded') {
        $hasOnboardedLetter = true;
    }
}

// 3. Xử lý yêu cầu cấp / báo mất / hủy thư
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('Lỗi bảo mật: CSRF token không hợp lệ.');
    }
    if (!$is_intern) {
        setFlash('error', 'Trang Giấy giới thiệu Thực tập chỉ dành cho sinh viên thuộc luồng Thực tập.');
        redirect('internship-letter.php');
    }

    try {
        if (isset($_POST['request_new'])) {
            if (!$reg) {
                throw new Exception('Bạn không có đơn đăng ký thực tập nào được phê duyệt để xin giấy giới thiệu.');
            }
            if ($hasOnboardedLetter) {
                throw new Exception('Bạn đã được doanh nghiệp xác nhận tiếp nhận thực tập, không thể gửi yêu cầu cấp mới.');
            }
            if ($activeLetter !== null) {
                throw new Exception('Bạn đang có một giấy giới thiệu đang chờ xử lý hoặc còn hiệu lực.');
            }

            $regId = ($reg['source'] === 'internal')
                ? (int)$reg['id']
                : (!empty($reg['linked_registration_id']) ? (int)$reg['linked_registration_id'] : null);
            $taId = ($reg['source'] === 'b2b') ? (int)$reg['id'] : null;

            $letterId = $letterService->requestLetter($student_id, (int)$reg['enterprise_id'], $regId, $taId);

            AuditService::log('REQUEST_LETTER', 'introduction_letters', $letterId, null, [
                'enterprise_id' => $reg['enterprise_id'],
                'source' => $reg['source'],
            ]);

            setFlash('success', 'Đã gửi yêu cầu cấp giấy giới thiệu thành công! Vui lòng chờ Giáo vụ phê duyệt.');
        } elseif (isset($_POST['report_lost'])) {
            $letterId = (int)($_POST['letter_id'] ?? 0);
            $ownedLetter = fetchOne("SELECT id, status, onboarded_status FROM introduction_letters WHERE id = ? AND student_id = ?", [$letterId, $student_id]);
            if (!$ownedLetter) {
                throw new Exception('Bạn không có quyền thao tác trên giấy giới thiệu này.');
            }
            if (($ownedLetter['onboarded_status'] ?? '') === 'onboarded') {
                throw new Exception('Giấy giới thiệu đã được doanh nghiệp xác nhận tiếp nhận, không thể báo mất.');
            }
            $reason = trim((string)($_POST['reason'] ?? ''));
            if ($reason === '') {
                throw new Exception('Vui lòng nhập lý do báo mất giấy giới thiệu.');
            }
            $letterService->reportLost($letterId, $reason);

            AuditService::log('REPORT_LOST_LETTER', 'introduction_letters', $letterId, null, ['reason' => $reason]);
            setFlash('warning', 'Đã ghi nhận báo mất giấy giới thiệu.');
        } elseif (isset($_POST['cancel_letter'])) {
            $letterId = (int)($_POST['letter_id'] ?? 0);
            $ownedLetter = fetchOne("SELECT id, status, onboarded_status FROM introduction_letters WHERE id = ? AND student_id = ?", [$letterId, $student_id]);
            if (!$ownedLetter) {
                throw new Exception('Bạn không có quyền thao tác trên giấy giới thiệu này.');
            }
            if (($ownedLetter['onboarded_status'] ?? '') === 'onboarded') {
                throw new Exception('Giấy giới thiệu đã được doanh nghiệp xác nhận tiếp nhận, không thể hủy.');
            }
            $reason = trim((string)($_POST['reason'] ?? ''));
            if ($reason === '') {
                throw new Exception('Vui lòng nhập lý do hủy giấy giới thiệu.');
            }
            $letterService->cancelLetter($letterId, $reason);

            AuditService::log('CANCEL_LETTER', 'introduction_letters', $letterId, null, ['reason' => $reason]);
            setFlash('info', 'Đã hủy giấy giới thiệu thành công.');
        }
        redirect('internship-letter.php');
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
        redirect('internship-letter.php');
    }
}

$basePrefix = (defined('BASE_URL') && BASE_URL !== '') ? rtrim((string)BASE_URL, '/') : '';
$qrOrigin = DocumentVerificationReference::safeOrigin($basePrefix);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php
    $page_title = 'Giấy giới thiệu Thực tập';
    include '../includes/student_header.php';
    ?>
    <title><?= htmlE($page_title) ?> - Smart-Thesis</title>
</head>
<body class="text-slate-800 dark:text-slate-200 antialiased min-h-screen flex flex-col transition-colors duration-300">

    <?php include '../includes/student_navbar.php'; ?>

    <main id="mainContent" class="flex-1 w-full container mx-auto px-4 sm:px-6 py-8 pb-28 md:pb-12 max-w-[1200px]">
        <header class="st-page-head">
            <div class="min-w-0">
                <div class="inline-flex items-center gap-2 px-2.5 py-1 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 rounded-md text-xs font-medium mb-2.5 border border-blue-200 dark:border-blue-800">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">history_edu</span>
                    <span>Dịch vụ hành chính · Thực tập</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight m-0">Giấy giới thiệu thực tập</h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 text-sm sm:text-base font-normal m-0">Quản lý yêu cầu cấp giấy giới thiệu, mã QR tiếp nhận doanh nghiệp và phiếu xác nhận BM12.</p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div class="px-4 py-2.5 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center gap-3.5">
                    <div class="text-right">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 leading-none mb-1 m-0">Cập nhật lúc</p>
                        <p class="text-sm font-mono font-semibold text-slate-900 dark:text-white leading-none tabular-nums m-0"><?= date('H:i d/m/Y') ?></p>
                    </div>
                    <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-500 dark:text-slate-300">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">sync</span>
                    </div>
                </div>
            </div>
        </header>

        <?php if (hasFlash('success')): ?>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400" aria-hidden="true">check_circle</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('warning')): ?>
            <div class="bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-amber-600 dark:text-amber-400" aria-hidden="true">warning</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('warning')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('info')): ?>
            <div class="bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">info</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('info')) ?></span>
            </div>
        <?php endif; ?>
        <?php if (hasFlash('error')): ?>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 rounded-xl p-4 flex items-center gap-3 mb-6 shadow-sm">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400" aria-hidden="true">error</span>
                <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$is_intern): ?>
            <section class="st-empty-dashed max-w-2xl mx-auto my-6" aria-label="Trạng thái không thuộc luồng thực tập">
                <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 flex items-center justify-center mx-auto mb-4">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">description</span>
                </div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white m-0 mb-2">Chỉ áp dụng cho sinh viên luồng Thực tập</h2>
                <p class="text-sm text-slate-600 dark:text-slate-300 max-w-lg mx-auto leading-relaxed m-0 mb-6">
                    Tài khoản của bạn hiện chưa có hồ sơ đăng ký Thực tập tốt nghiệp hoặc Thực tập doanh nghiệp (B2B). Nếu bạn đang thực hiện Khóa luận tốt nghiệp hoặc Đồ án học phần, mục Giấy giới thiệu thực tập không yêu cầu thực hiện.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3">
                    <a href="dashboard.php" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors no-underline">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
                        Quay lại Tổng quan
                    </a>
                    <a href="topics.php" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors no-underline">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">explore</span>
                        Khám phá đề tài
                    </a>
                </div>
            </section>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Sidebar: Request Area -->
                <div class="lg:col-span-4 space-y-6">
                    <?php if ($reg): ?>
                        <div class="st-spotlight-card space-y-5">
                            <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                                <h2 class="text-xs font-semibold text-blue-700 dark:text-blue-400 flex items-center gap-2 m-0">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">business</span>
                                    Đơn vị tiếp nhận
                                </h2>
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-mono font-medium text-slate-700 dark:text-slate-300">
                                    <?= $reg['source'] === 'b2b' ? 'B2B' : 'Nội bộ' ?>
                                </span>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-1 font-medium m-0">Doanh nghiệp</p>
                                    <p class="text-base font-semibold text-slate-900 dark:text-white leading-snug m-0"><?= htmlE($reg['enterprise_name']) ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-1 font-medium m-0">Chương trình / Đề tài</p>
                                    <p class="text-xs font-normal text-slate-600 dark:text-slate-300 leading-relaxed m-0"><?= htmlE($reg['title']) ?></p>
                                </div>
                            </div>

                            <?php if ($hasOnboardedLetter): ?>
                                <div class="p-3.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 flex items-start gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" aria-hidden="true">verified</span>
                                    <div>
                                        <p class="text-xs font-semibold text-emerald-800 dark:text-emerald-200 m-0">Đã xác nhận tiếp nhận thực tập</p>
                                        <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5 m-0">Không thể gửi thêm yêu cầu cấp giấy mới sau khi doanh nghiệp đã tiếp nhận.</p>
                                    </div>
                                </div>
                            <?php elseif ($activeLetter !== null): ?>
                                <div class="p-3.5 rounded-lg bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 flex items-start gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" aria-hidden="true">hourglass_top</span>
                                    <div>
                                        <p class="text-xs font-semibold text-amber-900 dark:text-amber-200 m-0">Đang có giấy giới thiệu hiệu lực</p>
                                        <p class="text-xs text-amber-800 dark:text-amber-300 mt-0.5 m-0">Vui lòng theo dõi hoặc hủy yêu cầu hiện tại trước khi xin cấp giấy mới.</p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <form method="POST" class="m-0">
                                    <?= CsrfManager::getFieldHtml() ?>
                                    <button type="submit" name="request_new" class="w-full min-h-[44px] py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white font-semibold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2 text-xs cursor-pointer border-0">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
                                        Gửi yêu cầu cấp mới
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="bento-card p-6 text-center flex flex-col items-center justify-center border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 rounded-xl shadow-sm">
                            <div class="w-12 h-12 bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 rounded-lg flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-[26px]" aria-hidden="true">lock_person</span>
                            </div>
                            <h2 class="text-base font-semibold text-amber-900 dark:text-amber-200 mb-2 m-0">Chưa đủ điều kiện cấp giấy</h2>
                            <p class="text-xs font-normal text-amber-800 dark:text-amber-300 leading-relaxed mb-5 m-0">Bạn cần có đơn đăng ký thực tập đã được phê duyệt hoặc ứng tuyển B2B được chấp nhận để xin cấp giấy giới thiệu.</p>
                            <a href="topics.php" class="inline-flex items-center gap-1.5 font-semibold text-xs text-amber-800 dark:text-amber-200 hover:underline no-underline">
                                Tìm kiếm đề tài <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_right_alt</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-sm">
                        <h3 class="text-xs font-semibold text-slate-900 dark:text-white mb-5 flex items-center gap-2.5 m-0">
                            <span class="w-2 h-2 rounded-full bg-blue-600"></span> Quy định cấp phát
                        </h3>
                        <ul class="space-y-4 list-none p-0 m-0">
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 font-normal leading-relaxed m-0">Mỗi sinh viên chỉ có tối đa <strong>01 yêu cầu / giấy hiệu lực</strong> tại một thời điểm.</p>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">sync_alt</span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 font-normal leading-relaxed m-0">Sau khi doanh nghiệp xác nhận tiếp nhận, giấy giới thiệu được khóa và không thể hủy hoặc báo mất.</p>
                            </li>
                            <li class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">qr_code_2</span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 font-normal leading-relaxed m-0">Giấy đã cấp phát kèm <strong>mã QR tiếp nhận</strong> và liên kết tra cứu công khai không chứa PII.</p>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- History List -->
                <div class="lg:col-span-8">
                    <div class="bento-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden flex flex-col shadow-sm">
                        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-slate-50 dark:bg-slate-800">
                            <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5 m-0">
                                <span class="material-symbols-outlined text-blue-700 dark:text-blue-400" aria-hidden="true">history</span>
                                Lịch sử yêu cầu
                            </h2>
                            <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400 tabular-nums"><?= count($letters) ?> hồ sơ</span>
                        </div>

                        <div class="p-6">
                            <?php if (empty($letters)): ?>
                                <div class="st-empty-dashed">
                                    <div class="w-14 h-14 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl flex items-center justify-center mx-auto mb-3">
                                        <span class="material-symbols-outlined text-slate-400 dark:text-slate-500 text-[28px]" aria-hidden="true">inventory_2</span>
                                    </div>
                                    <h3 class="text-base font-semibold text-slate-700 dark:text-slate-200 m-0">Chưa có dữ liệu</h3>
                                    <p class="text-sm text-slate-500 dark:text-slate-400 font-normal mt-1 m-0">Bạn chưa gửi yêu cầu cấp giấy giới thiệu nào.</p>
                                </div>
                            <?php else: ?>
                                <div class="space-y-4">
                                    <?php foreach ($letters as $l):
                                        $letterStatus = (string)($l['status'] ?? '');
                                        $isOnboarded = (($l['onboarded_status'] ?? '') === 'onboarded');
                                        $statusData = match ($letterStatus) {
                                            'issued' => ['cls' => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800', 'text' => 'Đã cấp số hiệu', 'icon' => 'verified'],
                                            'pending' => ['cls' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800', 'text' => 'Đang chờ duyệt', 'icon' => 'hourglass_empty'],
                                            'canceled' => ['cls' => 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700', 'text' => 'Đã hủy bỏ', 'icon' => 'cancel'],
                                            'lost' => ['cls' => 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800', 'text' => 'Báo mất giấy', 'icon' => 'report'],
                                            default => ['cls' => 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-300 border-slate-200 dark:border-slate-700', 'text' => $letterStatus, 'icon' => 'info'],
                                        };
                                        $qrBase64 = null;
                                        $verifyHref = null;
                                        $publicDigest = null;
                                        if ($letterStatus === 'issued' && !empty($l['qr_token'])) {
                                            $onboardQrUrl = $qrOrigin . '/verify_qr.php?token=' . rawurlencode((string)$l['qr_token']);
                                            if (!$isOnboarded) {
                                                try {
                                                    $qrBase64 = LocalQRGenerator::generateBase64($onboardQrUrl);
                                                } catch (\Throwable $e) {
                                                    $qrBase64 = null;
                                                }
                                            }
                                            $verifyUrl = DocumentVerificationReference::letterUrl($l);
                                            $publicDigest = DocumentVerificationReference::publicToken($l['qr_token'] ?? null);
                                            if ($verifyUrl !== null) {
                                                $verifyHref = $verifyUrl;
                                            } elseif ($publicDigest !== null) {
                                                $verifyHref = $basePrefix . '/verify-letter.php?token=' . rawurlencode($publicDigest);
                                            }
                                        }
                                    ?>
                                        <article class="p-5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm space-y-4">
                                            <div class="space-y-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="px-2.5 py-1 <?= $statusData['cls'] ?> text-xs font-semibold rounded-md border inline-flex items-center gap-1.5 whitespace-nowrap">
                                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= htmlE($statusData['icon']) ?></span>
                                                            <?= htmlE($statusData['text']) ?>
                                                        </span>
                                                        <?php if ($letterStatus === 'issued'): ?>
                                                            <?php if ($isOnboarded): ?>
                                                                <span class="px-2.5 py-1 bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-xs font-semibold rounded-md inline-flex items-center gap-1.5 whitespace-nowrap">
                                                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">task_alt</span>
                                                                    Đã tiếp nhận<?= !empty($l['onboarded_at']) ? ' · ' . date('d/m/Y', strtotime((string)$l['onboarded_at'])) : '' ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-medium rounded-md inline-flex items-center gap-1.5 whitespace-nowrap">
                                                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">pending</span>
                                                                    Chờ doanh nghiệp tiếp nhận
                                                                </span>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <?php if (!empty($l['batch_number'])): ?>
                                                            <span class="st-stamp whitespace-nowrap">
                                                                <span class="material-symbols-outlined text-[14px] text-blue-700 dark:text-blue-400" aria-hidden="true">inventory</span>
                                                                Đợt: <?= htmlE($l['batch_number']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums font-medium whitespace-nowrap">#<?= str_pad((string)(int)$l['id'], 5, '0', STR_PAD_LEFT) ?></span>
                                                    </div>
                                                </div>

                                                <div>
                                                    <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-1.5 tracking-tight m-0"><?= htmlE($l['enterprise_name']) ?></h3>

                                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums font-medium">
                                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
                                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">calendar_today</span>
                                                            Tạo: <?= date('d/m/Y H:i', strtotime((string)$l['created_at'])) ?>
                                                        </span>
                                                        <?php if (!empty($l['issued_at'])): ?>
                                                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
                                                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">event_available</span>
                                                                Cấp: <?= date('d/m/Y', strtotime((string)$l['issued_at'])) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <?php if (in_array($letterStatus, ['lost', 'canceled'], true) && !empty($l['reason_for_status'])): ?>
                                                    <p class="text-xs text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 m-0">
                                                        <span class="font-semibold">Lý do:</span> <?= htmlE($l['reason_for_status']) ?>
                                                    </p>
                                                <?php endif; ?>

                                                <?php if ($letterStatus === 'issued' && $publicDigest !== null): ?>
                                                    <div class="px-3.5 py-2.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                                        <div class="min-w-0 flex-1">
                                                            <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Mã tra cứu công khai (/verify-letter.php)</span>
                                                            <code class="block text-xs font-mono text-slate-800 dark:text-slate-200 break-all select-all mt-0.5"><?= htmlE($publicDigest) ?></code>
                                                        </div>
                                                        <button type="button" data-copy-digest="<?= htmlE($publicDigest) ?>" class="px-3 py-2 min-h-[44px] bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors inline-flex items-center justify-center gap-1.5 shrink-0 cursor-pointer whitespace-nowrap">
                                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true" data-copy-icon>content_copy</span>
                                                            <span data-copy-label>Sao chép mã</span>
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <?php if ($letterStatus === 'issued'): ?>
                                                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-2.5">
                                                    <a href="../api/download-letter.php?id=<?= (int)$l['id'] ?>" target="_blank" class="px-4 py-2.5 min-h-[44px] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-semibold transition-colors inline-flex items-center justify-center gap-2 shadow-sm no-underline whitespace-nowrap">
                                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
                                                        Tải tệp / In giấy
                                                    </a>
                                                    <?php if ($isOnboarded): ?>
                                                        <a href="../api/download-letter.php?id=<?= (int)$l['id'] ?>&amp;doc=acceptance" target="_blank" class="px-4 py-2.5 min-h-[44px] bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-lg text-xs font-semibold transition-colors inline-flex items-center justify-center gap-2 no-underline whitespace-nowrap">
                                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">assignment_turned_in</span>
                                                            Tải phiếu tiếp nhận (BM12)
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if ($verifyHref !== null): ?>
                                                        <a href="<?= htmlE($verifyHref) ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 min-h-[44px] bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors inline-flex items-center justify-center gap-2 no-underline whitespace-nowrap">
                                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified_user</span>
                                                            Tra cứu công khai
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($letterStatus === 'issued' && !$isOnboarded): ?>
                                                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                                                    <?php if ($qrBase64 !== null): ?>
                                                        <div class="md:col-span-5 flex items-center gap-3.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                                            <img src="<?= htmlE($qrBase64) ?>" alt="Mã QR tiếp nhận doanh nghiệp" class="w-20 h-20 rounded-lg bg-white p-1 border border-slate-200 shrink-0">
                                                            <div class="min-w-0">
                                                                <p class="text-xs font-semibold text-slate-900 dark:text-white m-0">QR tiếp nhận thực tập</p>
                                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 mb-0 leading-relaxed">Xuất trình cho cán bộ doanh nghiệp quét tại <strong>/verify_qr.php</strong> để xác nhận tiếp nhận.</p>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="<?= $qrBase64 !== null ? 'md:col-span-7' : 'md:col-span-12' ?>">
                                                        <form method="POST" class="space-y-2.5 m-0">
                                                            <?= CsrfManager::getFieldHtml() ?>
                                                            <input type="hidden" name="letter_id" value="<?= (int)$l['id'] ?>">
                                                            <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">
                                                                Lý do báo mất hoặc hủy giấy giới thiệu (bắt buộc)
                                                                <input type="text" name="reason" required maxlength="255" placeholder="Nhập lý do (VD: Thất lạc bản cứng, chuyển đơn vị thực tập...)" class="st-stu-control mt-1.5 text-xs">
                                                            </label>
                                                            <div class="grid grid-cols-2 gap-2.5">
                                                                <button type="submit" name="report_lost" value="1" onclick="return confirm('Bạn xác nhận báo mất giấy giới thiệu này?')" class="w-full min-h-[44px] py-2 px-3 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg text-xs font-semibold transition-colors cursor-pointer bg-transparent">
                                                                    Báo mất
                                                                </button>
                                                                <button type="submit" name="cancel_letter" value="1" onclick="return confirm('Xác nhận hủy giấy giới thiệu này?')" class="w-full min-h-[44px] py-2 px-3 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-lg text-xs font-semibold transition-colors cursor-pointer bg-transparent">
                                                                    Hủy bỏ
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            <?php elseif ($letterStatus === 'pending'): ?>
                                                <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                                                    <form method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5 m-0" onsubmit="return confirm('Bạn xác nhận hủy yêu cầu cấp giấy giới thiệu này?')">
                                                        <?= CsrfManager::getFieldHtml() ?>
                                                        <input type="hidden" name="letter_id" value="<?= (int)$l['id'] ?>">
                                                        <label class="flex-1 block text-xs font-medium text-slate-600 dark:text-slate-300">
                                                            Lý do hủy yêu cầu (bắt buộc)
                                                            <input type="text" name="reason" required maxlength="255" placeholder="Nhập lý do hủy yêu cầu đang chờ duyệt..." class="st-stu-control mt-1.5 text-xs">
                                                        </label>
                                                        <button type="submit" name="cancel_letter" value="1" class="min-h-[44px] px-4 py-2 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg text-xs font-semibold transition-colors cursor-pointer bg-transparent shrink-0">
                                                            Hủy yêu cầu
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
    (function () {
        document.addEventListener('click', async function (event) {
            const btn = event.target.closest('[data-copy-digest]');
            if (!btn) return;
            const digest = btn.getAttribute('data-copy-digest') || '';
            if (!digest) return;
            const label = btn.querySelector('[data-copy-label]');
            const icon = btn.querySelector('[data-copy-icon]');
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(digest);
                } else {
                    const tmp = document.createElement('textarea');
                    tmp.value = digest;
                    tmp.style.position = 'fixed';
                    tmp.style.opacity = '0';
                    document.body.appendChild(tmp);
                    tmp.select();
                    document.execCommand('copy');
                    document.body.removeChild(tmp);
                }
                if (label) {
                    const prev = label.textContent;
                    label.textContent = 'Đã sao chép';
                    if (icon) icon.textContent = 'check';
                    setTimeout(function () {
                        label.textContent = prev;
                        if (icon) icon.textContent = 'content_copy';
                    }, 2000);
                }
            } catch (_) {}
        });
    })();
    </script>
    <?php include (file_exists(__DIR__ . '/../includes/student_footer.php') ? __DIR__ . '/../includes/student_footer.php' : __DIR__ . '/../includes/footer.php'); ?>
</body>
</html>
