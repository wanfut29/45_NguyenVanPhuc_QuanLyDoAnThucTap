<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
checkRole('student');

use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;

$actorId = (int)currentUser();
$activeWorkspace = resolveCurrentStudentWorkspace();
$regs = fetchAll("
    SELECT r.id
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    WHERE r.student_id = ?
      AND t.type IN ('thesis', 'internship')
      AND r.section_id IS NULL
    ORDER BY r.id DESC
", [$actorId]);
$courseProjectRegs = fetchAll("
    SELECT r.id, r.status, r.grading_status, t.title AS topic_title, c.course_code, c.course_name, cs.section_code
    FROM registrations r
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN course_sections cs ON r.section_id = cs.id
    LEFT JOIN courses c ON cs.course_id = c.id
    WHERE r.student_id = ?
      AND (t.type = 'course_project' OR r.section_id IS NOT NULL)
      AND r.status != 'cancelled'
    ORDER BY r.id DESC
", [$actorId]);
$isCourseWorkspace = ($activeWorkspace['track_type'] ?? '') === 'course_project';
header('Cache-Control: no-store');

$credLabels = [
    'ACTIVE' => 'ĐANG HIỆU LỰC',
    'ISSUED' => 'ĐÃ CẤP',
    'GRADUATION_CONFIRMED' => 'ĐÃ XÁC NHẬN HOÀN TẤT',
    'BUILDING' => 'ĐANG TỔNG HỢP',
    'NOT_ELIGIBLE' => 'CHƯA ĐỦ ĐIỀU KIỆN',
    'REVOKED' => 'ĐÃ THU HỒI',
];

$page_title = 'Chứng nhận hoàn tất học thuật';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/../includes/student_header.php'; ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 antialiased min-h-dvh flex flex-col transition-colors duration-200">

    <!-- Navbar -->
    <?php include __DIR__ . '/../includes/student_navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 container mx-auto px-4 sm:px-6 py-10 max-w-4xl">
        <!-- Page Header -->
        <header class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-5 pb-6 border-b border-slate-200 dark:border-slate-800">
            <div class="space-y-1.5">
                <p class="text-xs font-semibold text-blue-700 dark:text-blue-400">
                    Hệ thống chứng nhận số · Verifiable Academic Credential
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight text-balance">
                    Chứng nhận hoàn tất học thuật
                </h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed max-w-2xl text-pretty">
                    Hồ sơ riêng biệt với thông tin cá nhân. Trạng thái ACTIVE không khẳng định blockchain đã xác nhận.
                </p>
            </div>

            <div class="flex items-center gap-3 shrink-0 no-print">
                <button type="button" id="printCredentialBtn" class="inline-flex items-center gap-2 h-10 px-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-lg font-semibold text-xs hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
                    <span>In trang</span>
                </button>
            </div>
        </header>

        <?php if ($isCourseWorkspace || !empty($courseProjectRegs)): ?>
            <div class="mb-6 p-5 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-slate-900 dark:text-slate-100 space-y-2 no-print">
                <div class="flex items-center gap-2 font-semibold text-sm">
                    <span class="material-symbols-outlined text-[20px] text-blue-700 dark:text-blue-400" aria-hidden="true">info</span>
                    <span>Phạm vi chứng nhận W3C VC 2.0 &amp; neo chuỗi Ethereum Sepolia</span>
                </div>
                <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed m-0">
                    Chứng nhận hoàn tất học thuật dạng <strong>W3C VC 2.0</strong> và neo chuỗi <strong>Ethereum Sepolia</strong> chỉ áp dụng cho <strong>Khóa luận tốt nghiệp / Thực tập tốt nghiệp</strong>.
                    Đối với <strong>Đồ án học phần tín chỉ</strong>, tính toàn vẹn sản phẩm và kết quả được bảo chứng bằng dấu thời gian <strong>RFC 3161 TSA</strong> và đồng bộ trong <strong>E-Profile</strong>.
                </p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="e-profile.php" class="inline-flex items-center gap-1.5 h-8 px-3.5 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold no-underline transition-colors">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">badge</span>
                        <span>Mở E-Profile (RFC 3161 TSA)</span>
                    </a>
                    <a href="results.php" class="inline-flex items-center gap-1.5 h-8 px-3.5 rounded-lg bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 text-xs font-semibold no-underline hover:bg-blue-50 transition-colors">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">verified</span>
                        <span>Xem kết quả điểm</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Credential Records List -->
        <?php if (empty($regs)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-10 text-center space-y-4 shadow-sm">
                <div class="size-12 mx-auto rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[26px]" aria-hidden="true">school</span>
                </div>
                <div class="space-y-1">
                    <p class="font-semibold text-slate-900 dark:text-white">Chưa có hồ sơ chứng nhận</p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Bạn chưa có đăng ký đề tài nào trong hệ thống.</p>
                </div>
                <div>
                    <a href="dashboard.php" class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs no-underline transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                        <span>Về bảng điều khiển</span>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($regs as $reg): 
                    try {
                        $c = AcademicCredentialBridge::repository()->view($actorId, (int)$reg['id']);
                        $statusText = $credLabels[$c['status']] ?? $c['status'];
                        $snapshot = !empty($c['snapshot']) ? json_decode($c['snapshot'], true) : null;
                        
                        $trust = null;
                        $isRevoked = ($c['status'] ?? '') === 'REVOKED' || !empty($c['revoked']);
                        $isTampered = !$isRevoked && !empty($c['tampered']);
                        if (!empty($c['id']) && !$isRevoked && in_array($c['status'], ['ISSUED', 'ACTIVE'], true)) {
                            try {
                                $trust = \SmartThesis\Modules\Trust\Presentation\TrustBridge::verifyIssuedCredential((string)$c['id']);
                                if (!empty($trust['tampered']) || (($trust['chain'] ?? '') === 'DATA_TAMPERED')) {
                                    $isTampered = true;
                                }
                            } catch (\Throwable) {
                                $trust = null;
                            }
                        }
                        $isChainVerified = !$isRevoked && !$isTampered && ($trust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED';
                        $chainEvidence = $isChainVerified ? ($trust['evidence'] ?? null) : null;

                        $statusTone = match (true) {
                            $isRevoked => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800',
                            $isTampered => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800',
                            ($c['status'] ?? '') === 'ACTIVE' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
                            ($c['status'] ?? '') === 'ISSUED' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
                            default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
                        };
                        $dotTone = match (true) {
                            $isRevoked || $isTampered => 'bg-rose-500',
                            ($c['status'] ?? '') === 'ACTIVE' => 'bg-emerald-500',
                            ($c['status'] ?? '') === 'ISSUED' => 'bg-blue-500',
                            default => 'bg-amber-500',
                        };
                ?>
                    <section class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm space-y-6">
                        <!-- Top Status Strip -->
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md text-xs font-semibold border <?= $statusTone ?>">
                                    <span class="size-2 rounded-full <?= $dotTone ?>"></span>
                                    <span><?= htmlE($isTampered ? 'CẢNH BÁO SAI LỆCH DỮ LIỆU (DATA_TAMPERED)' : ($statusText . ' (' . $c['status'] . ')')) ?></span>
                                </span>
                                <?php if ($snapshot && !empty($snapshot['track'])): ?>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                        <?= htmlE($snapshot['track']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <span class="text-xs font-mono tabular-nums font-medium text-slate-400">Mã ĐK: #<?= (int)$reg['id'] ?></span>
                        </div>

                        <?php if ($snapshot): ?>
                            <!-- Hero Topic & Final Score -->
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-5">
                                <div class="space-y-1.5 min-w-0">
                                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Đề tài tốt nghiệp</span>
                                    <h2 class="text-base sm:text-lg font-semibold text-slate-900 dark:text-white leading-snug text-balance m-0">
                                        <?= htmlE($snapshot['topic_title']) ?>
                                    </h2>
                                </div>

                                <div class="sm:text-right shrink-0 px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
                                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Điểm đã chốt</span>
                                    <span class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums leading-tight">
                                        <?= htmlE($snapshot['final_score']) ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Unified Action Bar -->
                            <?php if ($isRevoked): ?>
                            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 space-y-1.5">
                                <div class="flex items-center gap-2 font-semibold text-sm">
                                    <span class="material-symbols-outlined text-[20px] text-rose-600" aria-hidden="true">gavel</span>
                                    <span>Chứng nhận học thuật đã bị thu hồi (REVOKED)</span>
                                </div>
                                <?php if (!empty($c['revocation']['reason'])): ?>
                                    <p class="text-xs text-rose-800 m-0">Lý do: <?= htmlE($c['revocation']['reason']) ?></p>
                                <?php endif; ?>
                                <p class="text-[11px] text-rose-700 m-0">
                                    Hiệu lực công khai và mọi liên kết chia sẻ đã bị vô hiệu (kể cả trong trường hợp hồ sơ từng neo blockchain trước đó).
                                </p>
                            </div>
                            <?php else: ?>
                            <?php if ($isTampered): ?>
                            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 space-y-1.5" data-tamper-alert="true">
                                <div class="flex items-center gap-2 font-semibold text-sm">
                                    <span class="material-symbols-outlined text-[20px] text-rose-600 select-none" aria-hidden="true">gpp_bad</span>
                                    <span>Cảnh báo toàn vẹn dữ liệu: Hồ sơ học vụ hiện tại bị chỉnh sửa sau phát hành (DATA_TAMPERED)</span>
                                </div>
                                <p class="text-xs text-rose-800 m-0">
                                    Hệ thống mật mã phát hiện sự sai lệch giữa CSDL hiện tại với bản ghi đóng băng đã ký số Ed25519 / Merkle Sepolia. Mọi bằng chứng On-Chain và tệp chứng nhận độc lập tạm thời bị khóa cho tới khi Khoa kiểm tra và cấp lại.
                                </p>
                            </div>
                            <?php endif; ?>
                            <div class="space-y-3 pt-1 no-print">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <a href="completion-certificate.php?reg_id=<?= (int)$reg['id'] ?>"
                                       class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition-colors no-underline">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">workspace_premium</span>
                                        <span>Xem giấy chứng nhận (A4)</span>
                                    </a>

                                    <?php if ($c['status'] === 'ACTIVE' && !empty($c['verification_id'])): ?>
                                        <a href="../verify-academic-credential.php?token=<?= htmlE($c['verification_id']) ?>" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition-colors no-underline">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span>
                                            <span>Xác minh công khai</span>
                                        </a>
                                        <button type="button"
                                                data-copy-verify-url="../verify-academic-credential.php?token=<?= htmlE($c['verification_id']) ?>"
                                                class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs border border-slate-200 dark:border-slate-700 transition-colors cursor-pointer">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">share</span>
                                            <span>Sao chép liên kết xác minh</span>
                                        </button>
                                        <?php if ($isChainVerified): ?>
                                            <a href="../verify-academic-credential.php?token=<?= rawurlencode((string)$c['verification_id']) ?>&amp;download=proof"
                                               class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs border border-slate-200 dark:border-slate-700 transition-colors no-underline">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                                                <span>Tải Proof độc lập (.json)</span>
                                            </a>
                                            <a href="../verify-academic-credential.php?token=<?= rawurlencode((string)$c['verification_id']) ?>&amp;download=vc2"
                                               class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs border border-slate-200 dark:border-slate-700 transition-colors no-underline">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">badge</span>
                                                <span>W3C VC 2.0</span>
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <?php if ($c['status'] === 'ACTIVE' && !empty($c['verification_id'])): ?>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0 text-pretty">
                                        Chia sẻ tự chọn (Opt-in): liên kết công khai chỉ xác nhận trạng thái hợp lệ (Zero-PII), không lộ điểm số, tên đề tài hay hồ sơ cá nhân.
                                    </p>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <?php if ($isChainVerified && $chainEvidence): ?>
                                <div class="p-5 rounded-xl bg-slate-900 text-white border border-slate-800 space-y-4">
                                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-white/10">
                                        <div class="flex items-center gap-2.5">
                                            <div class="size-8 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center shrink-0">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">token</span>
                                            </div>
                                            <div>
                                                <div class="text-xs font-semibold text-emerald-400">
                                                    Bảo chứng chuỗi khối (Ethereum Sepolia)
                                                </div>
                                                <p class="text-[11px] text-slate-400 m-0">Bằng chứng hoàn tất học thuật được xác thực bất biến On-chain</p>
                                            </div>
                                        </div>
                                        <a href="https://sepolia.etherscan.io/tx/<?= htmlE($chainEvidence['tx_hash']) ?>" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-white/10 hover:bg-white/15 text-slate-100 text-xs font-semibold no-underline transition-colors border border-white/15">
                                            <span>Xem trên Etherscan</span>
                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">open_in_new</span>
                                        </a>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs font-mono">
                                        <div class="p-3 rounded-lg bg-white/5 border border-white/5 space-y-1">
                                            <span class="text-[11px] text-slate-400 font-sans font-medium block">Mã giao dịch (Tx Hash)</span>
                                            <span class="text-emerald-300 break-all select-all block text-[11px]"><?= htmlE($chainEvidence['tx_hash']) ?></span>
                                        </div>
                                        <div class="p-3 rounded-lg bg-white/5 border border-white/5 space-y-1">
                                            <span class="text-[11px] text-slate-400 font-sans font-medium block">Gốc băm cây Merkle (Root)</span>
                                            <span class="text-blue-300 break-all select-all block text-[11px]"><?= htmlE($chainEvidence['merkle_root']) ?></span>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400 font-sans">
                                        <span>Khối Block: <strong class="text-white font-mono tabular-nums">#<?= number_format((int)($chainEvidence['block_number'] ?? 0)) ?></strong></span>
                                        <span>Thời điểm: <strong class="text-white font-mono tabular-nums"><?= htmlE($chainEvidence['block_timestamp'] ?? '') ?></strong></span>
                                        <span class="text-emerald-400 inline-flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified_user</span>
                                            Cam kết Zero-PII bảo vệ danh tính
                                        </span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="text-sm text-slate-500 dark:text-slate-400 m-0 text-pretty">
                                Hồ sơ đang trong quy trình thẩm định và chuẩn bị bản snapshot có chữ ký số.
                            </p>
                        <?php endif; ?>
                    </section>
                <?php 
                    } catch (\Throwable $e) {
                ?>
                    <section class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 text-slate-500">
                        <p class="m-0">Chứng nhận hiện chưa khả dụng.</p>
                    </section>
                <?php 
                    } 
                endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="mt-auto py-6 border-t border-slate-200/60 dark:border-slate-800 text-center text-xs text-slate-400">
        © 2026 Smart-Thesis Ecosystem • Trường Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT)
    </footer>

    <script>
    (function () {
        const printBtn = document.getElementById('printCredentialBtn');
        if (printBtn) {
            printBtn.addEventListener('click', function () {
                window.print();
            });
        }
        document.addEventListener('click', async function (event) {
            const btn = event.target.closest('[data-copy-verify-url]');
            if (!btn) return;
            const rawUrl = btn.getAttribute('data-copy-verify-url');
            if (!rawUrl || !navigator.clipboard || !navigator.clipboard.writeText) return;
            const absoluteUrl = new URL(rawUrl, window.location.href).href;
            try {
                await navigator.clipboard.writeText(absoluteUrl);
                const label = btn.querySelector('span:last-child');
                if (label) {
                    const prev = label.textContent;
                    label.textContent = 'Đã sao chép liên kết';
                    setTimeout(function () { label.textContent = prev; }, 2200);
                }
            } catch (_) {}
        });
    })();
    </script>

</body>
</html>
