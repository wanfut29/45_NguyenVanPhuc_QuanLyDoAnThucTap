<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/CopyrightService.php';

checkRole('student');
$submissionId = (int)($_GET['id'] ?? 0);
$copyrightService = new CopyrightService();

$cert = $copyrightService->getCertificateData($submissionId);

if (!$cert || $cert['student_id'] !== $_SESSION['username']) {
    http_response_code(403);
    $page_title = 'Truy cập bị từ chối';
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/../includes/student_header.php'; ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 antialiased min-h-dvh flex items-center justify-center px-4 py-12">
    <section class="max-w-md w-full bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-7 sm:p-8 text-center shadow-sm space-y-5">
        <div class="size-11 mx-auto rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center border border-rose-200 dark:border-rose-800">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">lock</span>
        </div>
        <div class="space-y-1.5">
            <h1 class="text-xl font-semibold text-slate-900 dark:text-white m-0">Truy cập bị từ chối</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed m-0 text-pretty">
                Dữ liệu chứng chỉ không tồn tại hoặc bạn không có quyền truy cập vào tài liệu này.
            </p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/student/dashboard.php" class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs no-underline transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                <span>Quay lại bảng điều khiển</span>
            </a>
        </div>
    </section>
</body>
</html>
    <?php
    exit;
}

// Xác thực chữ ký số và tính toàn vẹn của tệp tin nguồn trước khi hiển thị
$verification = $copyrightService->verifyDetailed($submissionId);
$isArtifactValid = ($verification['valid'] === true && $verification['file_hash_match'] === true);
$isSignatureValid = ($isArtifactValid && $verification['signature_verified'] === true);
$verificationStatus = $verification['status'] ?? 'UNVERIFIED';

// Logic đánh giá mức độ trùng lặp từ kết quả quét liêm chính học thuật
$rawPlagScore = $cert['plagiarism_score'] ?? null;
$plagStatus = strtolower((string)($cert['plagiarism_status'] ?? 'pending'));
$submissionStatus = strtolower((string)($cert['submission_status'] ?? 'pending'));

$isScanCompleted = ($plagStatus === 'completed' && $rawPlagScore !== null && is_numeric($rawPlagScore));
$plagScore = null;
if ($isScanCompleted) {
    $num = (float)$rawPlagScore;
    if (is_finite($num) && $num >= 0.0 && $num <= 100.0) {
        $plagScore = $num;
    } else {
        $isScanCompleted = false;
    }
}

if (!$isArtifactValid) {
    $statusLabel = $verificationStatus === 'FILE_UNAVAILABLE'
        ? 'CHƯA THỂ XÁC MINH TỆP TÀI LIỆU'
        : 'CẢNH BÁO: CHỨNG CHỈ BỊ CAN THIỆP (' . htmlspecialchars($verificationStatus, ENT_QUOTES, 'UTF-8') . ')';
    $themeColor = '#e11d48';
    $scoreDisplay = ($isScanCompleted && $plagScore !== null) ? (number_format($plagScore, 1) . '%') : '--';
} elseif ($isScanCompleted && $plagScore !== null) {
    $isCritical = ($plagScore >= 30.0);
    $isWarning = ($plagScore >= 15.0 && $plagScore < 30.0);
    $statusLabel = $isCritical ? 'VƯỢT NGƯỠNG TRÙNG LẶP (≥30%)' : ($isWarning ? 'CẦN GIẢI TRÌNH (15-30%)' : 'TRONG NGƯỠNG CHO PHÉP (<15%)');
    $themeColor = $isCritical ? '#e11d48' : ($isWarning ? '#f59e0b' : '#065f46');
    $scoreDisplay = number_format($plagScore, 1) . '%';
} else {
    // Pending, scanning, failed, or null score: never award clean badge
    if ($plagStatus === 'scanning') {
        $statusLabel = 'ĐANG XỬ LÝ QUÉT TRÙNG LẶP';
    } elseif ($plagStatus === 'failed') {
        $statusLabel = 'LỖI QUÉT TRÙNG LẶP';
    } else {
        $statusLabel = 'CHƯA CÓ KẾT QUẢ QUÉT';
    }
    $themeColor = '#d97706';
    $scoreDisplay = '--';
}
$page_title = 'Chứng nhận Bản quyền & Liêm chính';
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'self'");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chứng nhận Bản quyền - <?= htmlE($cert['file_hash']) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/standalone-cert.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css">
    <style>
        :root {
            --archival-navy: #1e3a5f;
            --archival-gold: #9a7b3e;
            --archival-ink: #0f172a;
            --archival-muted: #475569;
            --archival-border: #cbd5e1;
        }

        html {
            font-size: 16px;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: var(--archival-ink);
            line-height: 1.5;
            min-height: 100dvh;
            background: #f4f6f9;
        }

        .vn-serif {
            font-family: 'Noto Serif', 'Times New Roman', Georgia, serif;
        }

        .cert-stage {
            width: 100%;
            max-width: 1120px;
            margin: 0 auto;
            container-type: inline-size;
        }

        .cert-paper {
            position: relative;
            background: #ffffff;
            border: 1px solid var(--archival-border);
            box-shadow: 0 20px 50px -16px rgba(15, 23, 42, 0.12), 0 4px 12px -4px rgba(15, 23, 42, 0.05);
            padding: clamp(0.65rem, 1.4cqi, 1.1rem);
            color: var(--archival-ink);
            overflow: hidden;
        }

        @media (min-width: 960px) {
            .cert-paper {
                aspect-ratio: 297 / 210;
                display: flex;
                flex-direction: column;
            }
        }

        .cert-frame-outer {
            position: relative;
            flex: 1 1 auto;
            border: 1.5px solid var(--archival-navy);
            padding: clamp(0.35rem, 0.7cqi, 0.55rem);
            display: flex;
            flex-direction: column;
        }

        .cert-frame-inner {
            position: relative;
            flex: 1 1 auto;
            border: 1px solid rgba(30, 58, 95, 0.18);
            padding: clamp(1.15rem, 2.5cqi, 2.1rem) clamp(1.25rem, 3.1cqi, 2.75rem);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            z-index: 2;
        }

        .vn-header-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.9rem;
            text-align: center;
        }

        @container (min-width: 640px) {
            .vn-header-grid {
                grid-template-columns: 1fr 1fr;
                gap: 1.5rem;
                align-items: start;
            }
        }

        .vn-header-agency {
            font-size: clamp(0.75rem, 0.65rem + 0.48cqi, 0.9rem);
            line-height: 1.4;
        }

        .vn-header-motto {
            font-size: clamp(0.76rem, 0.66rem + 0.48cqi, 0.92rem);
            line-height: 1.4;
        }

        .motto-underline {
            display: inline-block;
            border-bottom: 1.25px solid var(--archival-ink);
            padding-bottom: 0.15rem;
        }

        .agency-rule {
            width: 4.5rem;
            height: 1.5px;
            background: var(--archival-navy);
            margin: 0.35rem auto 0.25rem;
        }

        .cert-gold-rule {
            width: 48px;
            height: 1.5px;
            background: var(--archival-gold);
            margin: 0.45rem auto 0;
        }

        .cert-main-title {
            font-size: clamp(1.55rem, 1.1rem + 2cqi, 2.4rem);
            line-height: 1.16;
            color: var(--archival-navy);
            text-wrap: balance;
            letter-spacing: 0.04em;
        }

        .cert-sub-title {
            font-size: clamp(0.86rem, 0.72rem + 0.62cqi, 1.08rem);
            line-height: 1.32;
            color: #1e293b;
            text-wrap: balance;
            letter-spacing: 0.06em;
        }

        .cert-en-title {
            font-size: clamp(0.66rem, 0.6rem + 0.3cqi, 0.78rem);
            color: var(--archival-muted);
            letter-spacing: 0.14em;
        }

        .student-fullname {
            font-size: clamp(1.28rem, 1rem + 1.35cqi, 1.95rem);
            line-height: 1.24;
            color: var(--archival-ink);
            text-wrap: balance;
        }

        .topic-quote {
            font-size: clamp(0.9rem, 0.8rem + 0.42cqi, 1.06rem);
            line-height: 1.45;
            text-wrap: pretty;
            max-width: 66ch;
            margin: 0 auto;
        }

        .cert-footer-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.1rem;
            align-items: end;
            padding-top: 0.7rem;
            border-top: 1px solid #e2e8f0;
        }

        @container (min-width: 680px) {
            .cert-footer-grid {
                grid-template-columns: 1.05fr 0.9fr 1.05fr;
                gap: 1rem;
            }
        }

        .stamp-svg {
            width: clamp(92px, 12.5cqi, 118px);
            height: clamp(92px, 12.5cqi, 118px);
            transform: rotate(-6deg);
        }

        @page {
            size: A4 landscape;
            margin: 0;
        }

        @media print {
            html, body {
                width: 297mm;
                height: 210mm;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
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
                border: 1px solid #cbd5e1 !important;
                padding: 7mm !important;
                box-sizing: border-box !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .cert-frame-outer {
                height: 100% !important;
                padding: 2mm !important;
                box-sizing: border-box !important;
            }

            .cert-frame-inner {
                height: 100% !important;
                padding: 8mm 12mm !important;
                box-sizing: border-box !important;
            }

            .vn-header-grid {
                grid-template-columns: 1fr 1fr !important;
                gap: 10mm !important;
            }

            .cert-footer-grid {
                grid-template-columns: 1.05fr 0.9fr 1.05fr !important;
                gap: 6mm !important;
            }
        }
    </style>
</head>
<body class="antialiased">

    <!-- Thanh công cụ thao tác (Ẩn khi in) -->
    <header class="no-print sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="<?= BASE_URL ?>/student/submissions.php" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold no-underline transition">
                    <svg aria-hidden="true" class="st-icon st-icon-17" viewBox="0 0 24 24"><line x1="19" x2="5" y1="12" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    <span>Quay lại bài nộp</span>
                </a>
                <a href="<?= BASE_URL ?>/student/dashboard.php" class="hidden sm:inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold no-underline transition">
                    <svg aria-hidden="true" class="st-icon st-icon-17" viewBox="0 0 24 24"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                    <span>Bảng điều khiển</span>
                </a>
            </div>

            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-2 h-9 px-4 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold cursor-pointer transition">
                <svg aria-hidden="true" class="st-icon st-icon-17" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                <span>In / Lưu PDF (A4 ngang)</span>
            </button>
        </div>
    </header>

    <!-- Khung Giấy chứng nhận -->
    <main class="print-shell py-6 sm:py-10 px-3 sm:px-6">
        <div class="cert-stage">
            <article class="cert-paper" aria-label="Chứng nhận Quyền tác giả và Liêm chính học thuật">
                <div class="cert-frame-outer">
                    <div class="cert-frame-inner">
                        <!-- 1. Header -->
                        <header class="vn-header-grid vn-serif">
                            <div class="vn-header-agency">
                                <p class="m-0 font-semibold uppercase tracking-wide text-slate-800">
                                    TRƯỜNG ĐẠI HỌC KỸ THUẬT - CÔNG NGHỆ CẦN THƠ
                                </p>
                                <p class="m-0 font-bold uppercase tracking-wider text-[#1e3a5f]">
                                    KHOA CÔNG NGHỆ THÔNG TIN
                                </p>
                                <div class="agency-rule" aria-hidden="true"></div>
                                <p class="m-0 text-[0.74rem] font-sans font-semibold text-slate-500">
                                    Mã hồ sơ: <span class="text-slate-900 tabular-nums">#SUB-<?= (int)$submissionId ?></span>
                                </p>
                            </div>

                            <div class="vn-header-motto">
                                <p class="m-0 font-bold uppercase tracking-wide text-slate-900">
                                    CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM
                                </p>
                                <p class="m-0 font-bold text-slate-900">
                                    <span class="motto-underline">Độc lập - Tự do - Hạnh phúc</span>
                                </p>
                            </div>
                        </header>

                        <!-- 2. Main Body -->
                        <section class="text-center my-3 space-y-2.5">
                            <div>
                                <h1 class="vn-serif cert-main-title font-extrabold uppercase m-0">CHỨNG NHẬN</h1>
                                <h2 class="vn-serif cert-sub-title font-bold uppercase mt-1 mb-0.5">
                                    QUYỀN TÁC GIẢ &amp; LIÊM CHÍNH HỌC THUẬT
                                </h2>
                                <p class="cert-en-title font-semibold uppercase m-0">
                                    CERTIFICATE OF AUTHORSHIP &amp; ACADEMIC INTEGRITY
                                </p>
                                <div class="cert-gold-rule" aria-hidden="true"></div>
                            </div>

                            <p class="vn-serif italic text-[0.86rem] sm:text-[0.94rem] text-slate-600 m-0">
                                Hệ thống Quản lý Đồ án Tốt nghiệp (Smart-Thesis) xác nhận bản ghi nộp bài của:
                            </p>

                            <div>
                                <p class="vn-serif student-fullname font-bold uppercase m-0 tracking-wide">
                                    <?= htmlE($cert['author_name']) ?>
                                </p>
                                <p class="text-[0.84rem] text-slate-600 mt-1 m-0">
                                    Mã số sinh viên: <strong class="text-slate-900 tabular-nums"><?= htmlE($cert['student_id']) ?></strong>
                                </p>
                            </div>

                            <div>
                                <p class="text-[0.8rem] font-medium text-slate-500 m-0 mb-0.5">Đề tài đồ án / khóa luận</p>
                                <blockquote class="vn-serif topic-quote font-bold text-slate-900 italic">
                                    “<?= htmlE($cert['topic_title']) ?>”
                                </blockquote>
                            </div>

                            <!-- 3. Flat Hairline Verification Metrics Band -->
                            <div class="pt-1.5">
                                <div class="grid grid-cols-1 md:grid-cols-3 border-y border-slate-200 divide-y md:divide-y-0 md:divide-x divide-slate-200 text-left max-w-4xl mx-auto">
                                    <div class="py-3 md:pr-4">
                                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1 m-0">Mã định danh (SHA-256)</p>
                                        <p class="text-[11px] font-mono break-all text-slate-700 leading-snug m-0"><?= htmlE($cert['file_hash']) ?></p>
                                    </div>
                                    <div class="py-3 md:px-4 text-left md:text-center">
                                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1 m-0">Tỷ lệ tương đồng</p>
                                        <p class="text-2xl sm:text-3xl font-extrabold tabular-nums leading-tight m-0" style="color: <?= $themeColor ?>">
                                            <?= htmlE($scoreDisplay) ?>
                                        </p>
                                        <p class="text-[10px] font-bold uppercase mt-1 m-0" style="color: <?= $themeColor ?>"><?= htmlE($statusLabel) ?></p>
                                    </div>
                                    <div class="py-3 md:pl-4 text-left md:text-right">
                                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1 m-0">Thời gian xác thực</p>
                                        <p class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums m-0"><?= date('H:i:s', strtotime($cert['submitted_at'])) ?></p>
                                        <p class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums m-0"><?= date('d/m/Y', strtotime($cert['submitted_at'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 4. Footer Grid + Integrity Statement -->
                        <div class="space-y-2.5">
                            <footer class="cert-footer-grid">
                                <div class="flex flex-col items-center sm:items-start text-center sm:text-left">
                                    <div class="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50/70 max-w-[14rem]">
                                        <p class="text-[11px] text-slate-700 font-medium m-0">QR xác minh chưa khả dụng (NOT_SUPPORTED)</p>
                                    </div>
                                    <p class="text-[10px] font-semibold text-slate-500 mt-1.5 uppercase tracking-wider m-0">
                                        CHƯA CÓ THAM CHIẾU XÁC MINH CÔNG KHAI
                                    </p>
                                </div>

                                <div class="flex justify-center items-center">
                                    <svg class="stamp-svg" viewBox="0 0 180 180" aria-label="Con dấu Khoa Công nghệ Thông tin CTUT">
                                        <defs>
                                            <path id="cpStampTopArc" d="M 38,122 A 61,61 0 1,1 142,122" />
                                            <path id="cpStampBottomArc" d="M 34,116 A 64,64 0 0,0 146,116" />
                                        </defs>
                                        <circle cx="90" cy="90" r="82" fill="none" stroke="rgba(185, 28, 28, 0.84)" stroke-width="3"/>
                                        <circle cx="90" cy="90" r="76" fill="none" stroke="rgba(185, 28, 28, 0.84)" stroke-width="1"/>
                                        <circle cx="90" cy="90" r="44" fill="none" stroke="rgba(185, 28, 28, 0.84)" stroke-width="1.2"/>
                                        <text fill="rgba(185, 28, 28, 0.88)" font-family="'Noto Serif', 'Times New Roman', serif" font-size="7.7" font-weight="700" letter-spacing="0.35">
                                            <textPath href="#cpStampTopArc" startOffset="50%" text-anchor="middle">
                                                TRƯỜNG ĐH KỸ THUẬT - CÔNG NGHỆ CẦN THƠ
                                            </textPath>
                                        </text>
                                        <text fill="rgba(185, 28, 28, 0.88)" font-family="'Noto Serif', 'Times New Roman', serif" font-size="7.5" font-weight="700" letter-spacing="0.6">
                                            <textPath href="#cpStampBottomArc" startOffset="50%" text-anchor="middle">
                                                ★ XÁC THỰC BẢN QUYỀN ★
                                            </textPath>
                                        </text>
                                        <g fill="rgba(185, 28, 28, 0.88)" font-family="'Noto Serif', 'Times New Roman', serif" text-anchor="middle" font-weight="700">
                                            <text x="90" y="81" font-size="9.5">KHOA</text>
                                            <text x="90" y="95" font-size="10">CÔNG NGHỆ</text>
                                            <text x="90" y="109" font-size="10">THÔNG TIN</text>
                                        </g>
                                    </svg>
                                </div>

                                <div class="vn-serif text-center">
                                    <p class="text-[0.8rem] italic text-slate-600 m-0 mb-2">
                                        Cần Thơ, ngày <?= date('d', strtotime($cert['submitted_at'])) ?> tháng <?= date('m', strtotime($cert['submitted_at'])) ?> năm <?= date('Y', strtotime($cert['submitted_at'])) ?>
                                    </p>
                                    <p class="text-xs font-bold text-slate-900 uppercase tracking-wide m-0">HỆ THỐNG XÁC THỰC SỐ</p>
                                    <p class="text-[10px] font-sans font-semibold text-slate-500 mt-0.5 uppercase tracking-wider m-0">THESIS-GATEWAY VERIFIED</p>
                                </div>
                            </footer>

                            <div class="pt-2 border-t border-slate-100 text-center">
                                <p class="text-[10px] <?= $isSignatureValid ? 'text-slate-500' : 'text-rose-700 font-bold' ?> font-medium leading-relaxed m-0">
                                    <?= htmlE(match (true) {
                                        $verificationStatus === 'FILE_UNAVAILABLE' => 'Tệp tài liệu hiện không khả dụng; chưa thể xác minh nội dung hoặc chữ ký của bản ghi này.',
                                        $isSignatureValid => 'Đã xác minh mã băm SHA-256 của tệp và chữ ký HMAC-SHA256 của bản ghi (VERIFIED).',
                                        $isArtifactValid => 'Tệp khớp mã băm SHA-256; chữ ký của bản ghi cũ chưa được xác minh.',
                                        default => 'Không xác minh được tính toàn vẹn của tài liệu (Trạng thái: ' . $verificationStatus . ').',
                                    }) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        </div>
    </main>

</body>
</html>

