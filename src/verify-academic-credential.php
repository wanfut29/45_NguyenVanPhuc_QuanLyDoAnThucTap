<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config/db.php';

use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;

function credentialHtml(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'self'");

try {
    $token = (string)($_GET['token'] ?? '');
    $record = AcademicCredentialBridge::repository()->publicVerify($token);
} catch (\Throwable $e) {
    $record = null;
}

if (!$record) {
    http_response_code(404);
    exit('Không tìm thấy chứng nhận công khai.');
}

$isRevoked = ($record['status'] ?? '') === 'REVOKED';
$trust = \SmartThesis\Modules\Trust\Presentation\TrustBridge::verifyPublicCredential($token);
$isTampered = ($record['status'] ?? '') === 'TAMPERED'
    || !empty($record['tampered'])
    || !empty($trust['tampered'])
    || (($trust['chain'] ?? '') === 'DATA_TAMPERED');
$tamperReasons = array_values(array_unique(array_merge(
    is_array($record['tamper_reasons'] ?? null) ? $record['tamper_reasons'] : [],
    is_array($trust['tamper_reasons'] ?? null) ? $trust['tamper_reasons'] : []
)));
$portableProof = (!$isRevoked && !$isTampered && ($trust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED')
    ? \SmartThesis\Modules\Trust\Presentation\TrustBridge::exportPublicPortableProof($token)
    : null;
$w3cVc2 = (!$isRevoked && !$isTampered && $portableProof !== null)
    ? \SmartThesis\Modules\Trust\Presentation\TrustBridge::exportPublicW3cVc2($token)
    : null;

$requestedDownload = ($_GET['download'] ?? '') === 'proof' || ($_GET['format'] ?? '') === 'json';
if ($requestedDownload) {
    if ($portableProof === null) {
        http_response_code(404);
        exit('Không tìm thấy gói bằng chứng Merkle độc lập cho chứng nhận này.');
    }
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    if (($_GET['download'] ?? '') === 'proof') {
        $safePrefix = substr(preg_replace('/[^a-f0-9]/', '', $token), 0, 12);
        header('Content-Disposition: attachment; filename="smart-thesis-proof-' . $safePrefix . '.json"');
    }
    echo json_encode($portableProof, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

$requestedVc2Download = ($_GET['download'] ?? '') === 'vc2' || ($_GET['format'] ?? '') === 'vc2';
if ($requestedVc2Download) {
    if ($w3cVc2 === null) {
        http_response_code(404);
        exit('Không tìm thấy gói W3C Verifiable Credential 2.0 đã ký cho chứng nhận này.');
    }
    header('Content-Type: application/vc+ld+json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    if (($_GET['download'] ?? '') === 'vc2') {
        $safePrefix = substr(preg_replace('/[^a-f0-9]/', '', $token), 0, 12);
        header('Content-Disposition: attachment; filename="smart-thesis-vc2-' . $safePrefix . '.jsonld"');
    }
    echo json_encode($w3cVc2, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác minh chứng nhận hoàn tất học thuật - Smart-Thesis</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('student-theme') || localStorage.getItem('st-theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                const isDark = saved === 'dark' || (!saved && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="assets/css/fonts.css">
    <link rel="stylesheet" href="assets/css/standalone-cert.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <style>
        :root {
            color-scheme: light;
            --cert-bg: #f8f9fb;
            --cert-sheet: #ffffff;
            --cert-subtle: #f1f4f9;
            --cert-border: #e2e8f0;
            --cert-text: #0f172a;
            --cert-secondary: #475569;
            --cert-muted: #64748b;
            --cert-accent: #1d4ed8;
            --cert-ease: cubic-bezier(0.22, 1, 0.36, 1);
        }
        html.dark {
            color-scheme: dark;
            --cert-bg: #0f1117;
            --cert-sheet: #151922;
            --cert-subtle: #1d2330;
            --cert-border: #262e3d;
            --cert-text: #f1f5f9;
            --cert-secondary: #94a3b8;
            --cert-muted: #64748b;
            --cert-accent: #60a5fa;
        }
        body.cert-body {
            background-color: var(--cert-bg);
            color: var(--cert-text);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
        }
        h1, h2, h3, h4, .font-headline {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
        }
        .cert-sheet {
            background-color: var(--cert-sheet);
            border: 1px solid var(--cert-border);
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        html.dark .cert-sheet {
            box-shadow: none;
        }
        .cert-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.3;
        }
        .cert-status-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .cert-dl-cell {
            border-color: var(--cert-border);
        }
        .cert-focal {
            background-color: #11141c;
            border: 1px solid #262e3d;
            border-radius: 12px;
            color: #f1f5f9;
        }
        .cert-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 38px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 140ms var(--cert-ease), border-color 140ms var(--cert-ease);
        }
        .cert-btn-primary {
            background-color: #1d4ed8;
            border: 1px solid #1d4ed8;
            color: #ffffff;
        }
        .cert-btn-primary:hover {
            background-color: #1e40af;
            border-color: #1e40af;
        }
        .cert-btn-danger {
            background-color: #be123c;
            border: 1px solid rgba(251, 113, 133, 0.35);
            color: #ffffff;
        }
        .cert-btn-danger:hover {
            background-color: #9f1239;
        }
        .cert-btn-ghost {
            background-color: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #f1f5f9;
        }
        .cert-btn-ghost:hover {
            background-color: rgba(255, 255, 255, 0.14);
        }
        html.dark .cert-text-primary { color: #f1f5f9; }
        html.dark .cert-text-secondary { color: #94a3b8; }
        html.dark .cert-border-b { border-color: #262e3d; }
    </style>
</head>
<body class="cert-body min-h-dvh flex flex-col justify-between py-10 sm:py-14 px-4 sm:px-6 lg:px-8 antialiased">

    <main class="max-w-2xl mx-auto w-full space-y-6">
        <header class="text-center space-y-2">
            <p class="text-xs font-medium cert-text-secondary" style="color: var(--cert-muted);">
                Trường Đại học Kỹ thuật – Công nghệ Cần Thơ (CTUT) · Bản ghi học thuật chính thức
            </p>
            <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight font-headline text-balance cert-text-primary" style="color: var(--cert-text);">
                Chứng nhận hoàn tất học thuật
            </h1>
            <p class="text-xs sm:text-sm max-w-lg mx-auto text-pretty cert-text-secondary" style="color: var(--cert-secondary);">
                Cổng xác minh công khai tính toàn vẹn và thẩm quyền cấp chứng nhận tốt nghiệp không chứa dữ liệu cá nhân (Zero-PII).
            </p>
        </header>

        <section class="cert-sheet" aria-label="Thông tin xác minh chứng nhận">
            <?php if ($isRevoked): ?>
            <div class="p-6 sm:p-7 border-b border-rose-200 bg-rose-50/70 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="cert-status-icon bg-rose-100 text-rose-700 border border-rose-200">
                        <svg aria-hidden="true" class="st-icon st-icon-24" viewBox="0 0 24 24"><path d="m14 13-7.5 7.5c-.83.83-2.17.83-3 0 0 0 0 0 0 0a2.12 2.12 0 0 1 0-3L11 10"/><path d="m16 16 6-6"/><path d="m8 8 6-6"/><path d="m9 7 8 8"/><path d="m21 11-8-8"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-rose-700">Chứng nhận không còn hiệu lực</p>
                        <h2 class="text-base sm:text-lg font-semibold text-rose-950 font-headline">
                            Đã thu hồi (REVOKED)
                        </h2>
                        <?php if (!empty($record['revocation_reason']) || !empty($record['revoked_at'])): ?>
                            <p class="text-xs text-rose-800 mt-0.5 tabular-nums">
                                <?php if (!empty($record['revoked_at'])): ?>Thời điểm: <?= htmlspecialchars((string)$record['revoked_at'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                                <?php if (!empty($record['revocation_reason'])): ?> · Lý do: <?= htmlspecialchars((string)$record['revocation_reason'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="cert-badge bg-rose-100 text-rose-800 border border-rose-300 font-mono">
                    <span class="size-1.5 rounded-full bg-rose-600"></span>
                    <span>REVOKED</span>
                </span>
            </div>
            <?php elseif ($isTampered): ?>
            <div class="p-6 sm:p-7 border-b border-rose-200 bg-rose-50/70 flex flex-wrap items-center justify-between gap-4" data-tamper-alert="true">
                <div class="flex items-center gap-3.5">
                    <div class="cert-status-icon bg-rose-100 text-rose-700 border border-rose-300">
                        <svg aria-hidden="true" class="st-icon st-icon-24" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-rose-700">Phát hiện sai lệch toàn vẹn dữ liệu</p>
                        <h2 class="text-base sm:text-lg font-semibold text-rose-950 font-headline">
                            Hồ sơ có dấu hiệu bị chỉnh sửa (DATA_TAMPERED)
                        </h2>
                        <p class="text-xs text-rose-800 mt-0.5">
                            Dữ liệu học vụ hiện tại không khớp với bản ghi đóng băng đã ký số Ed25519 hoặc cam kết Merkle Root trên Sepolia.
                        </p>
                    </div>
                </div>
                <span class="cert-badge bg-rose-100 text-rose-800 border border-rose-300 font-mono">
                    <span class="size-1.5 rounded-full bg-rose-600"></span>
                    <span>DATA_TAMPERED</span>
                </span>
            </div>
            <?php else: ?>
            <div class="p-6 sm:p-7 border-b cert-border-b flex flex-wrap items-center justify-between gap-4" style="border-color: var(--cert-border);">
                <div class="flex items-center gap-3.5">
                    <div class="cert-status-icon bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <svg aria-hidden="true" class="st-icon st-icon-24" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-emerald-700">Xác minh thành công</p>
                        <h2 class="text-base sm:text-lg font-semibold font-headline cert-text-primary" style="color: var(--cert-text);">
                            Hợp lệ &amp; Đang có hiệu lực
                        </h2>
                    </div>
                </div>
                <span class="cert-badge bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono">
                    <span class="size-1.5 rounded-full bg-emerald-600"></span>
                    <span><?= credentialHtml($record['status']) ?></span>
                </span>
            </div>
            <?php endif; ?>

            <dl class="grid grid-cols-1 sm:grid-cols-2 border-b text-sm" style="border-color: var(--cert-border);">
                <div class="p-5 sm:px-7 border-b sm:border-r cert-dl-cell">
                    <dt class="text-xs font-medium mb-1" style="color: var(--cert-muted);">Trạng thái bản ghi</dt>
                    <dd class="font-semibold font-mono <?= ($isRevoked || $isTampered) ? 'text-rose-700' : 'text-emerald-700' ?>"><?= credentialHtml($isTampered && !$isRevoked ? 'DATA_TAMPERED' : $record['status']) ?></dd>
                </div>

                <div class="p-5 sm:px-7 border-b cert-dl-cell">
                    <dt class="text-xs font-medium mb-1" style="color: var(--cert-muted);">Luồng đào tạo</dt>
                    <dd class="font-semibold cert-text-primary" style="color: var(--cert-text);"><?= credentialHtml($record['track']) ?></dd>
                </div>

                <div class="p-5 sm:px-7 border-b sm:border-b-0 sm:border-r cert-dl-cell">
                    <dt class="text-xs font-medium mb-1" style="color: var(--cert-muted);">Phiên bản chứng nhận</dt>
                    <dd class="font-semibold font-mono tabular-nums cert-text-primary" style="color: var(--cert-text);">v<?= (int)$record['version'] ?></dd>
                </div>

                <div class="p-5 sm:px-7 cert-dl-cell">
                    <dt class="text-xs font-medium mb-1" style="color: var(--cert-muted);">Thời điểm phát hành</dt>
                    <dd class="font-semibold font-mono tabular-nums cert-text-primary" style="color: var(--cert-text);"><?= credentialHtml($record['issued_at']) ?></dd>
                </div>
            </dl>

            <div class="p-6 sm:p-7 space-y-5">
                <div class="cert-focal p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-white/10">
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-200">
                            <svg aria-hidden="true" class="st-icon st-icon-18 text-slate-400" viewBox="0 0 24 24"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                            <span>Bảo chứng nguồn gốc (Provenance)</span>
                        </div>
                        <?php if ($isRevoked): ?>
                            <span class="cert-badge font-mono text-[11px] bg-rose-500/20 text-rose-300 border border-rose-400/30">
                                <span class="size-1.5 rounded-full bg-rose-400"></span>
                                REVOKED (Thu hồi)
                            </span>
                        <?php elseif ($isTampered): ?>
                            <span class="cert-badge font-mono text-[11px] bg-rose-500/20 text-rose-300 border border-rose-400/30">
                                <span class="size-1.5 rounded-full bg-rose-400"></span>
                                TAMPER DETECTED
                            </span>
                        <?php elseif (($trust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED'): ?>
                            <span class="cert-badge font-mono text-[11px] bg-emerald-500/15 text-emerald-300 border border-emerald-400/25">
                                <span class="size-1.5 rounded-full bg-emerald-400"></span>
                                ON-CHAIN VERIFIED
                            </span>
                        <?php else: ?>
                            <span class="cert-badge font-mono text-[11px] bg-slate-800 text-slate-300 border border-slate-700">
                                <?= credentialHtml($trust['chain']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="space-y-1">
                        <p class="text-xs text-slate-200 font-mono" data-chain-status>
                            Blockchain: <?= credentialHtml($isRevoked ? 'REVOKED_AUTHORITATIVE' : ($isTampered ? 'DATA_TAMPERED' : $trust['chain'])) ?>
                        </p>
                        <p class="text-xs text-slate-400 leading-relaxed text-pretty">
                            <?php if ($isRevoked): ?>
                                Chứng nhận đã bị cơ quan cấp thu hồi trên sổ cái tổ chức. Quyết định thu hồi vô hiệu hóa giá trị xác thực kể cả khi đã từng neo chuỗi trước đó.
                            <?php elseif ($isTampered): ?>
                                Phát hiện chỉnh sửa dữ liệu sau khi phát hành: hệ thống mật mã từ chối xác thực và tự động thu hồi trạng thái On-Chain để bảo vệ tính liêm chính học thuật (Zero-PII).
                            <?php else: ?>
                                Xác minh từ bản ghi nhà trường; trạng thái ACTIVE không tự khẳng định neo blockchain nếu thiếu bằng chứng chuỗi.
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php if ($isTampered): ?>
                        <div class="p-3.5 rounded-xl bg-slate-950/90 border border-rose-400/30 space-y-2 text-xs">
                            <div class="font-semibold text-rose-300">Mã lỗi kiểm chứng toàn vẹn (Zero-PII):</div>
                            <div class="flex flex-wrap gap-1.5 font-mono text-[11px]">
                                <?php foreach ($tamperReasons as $rCode): ?>
                                    <span class="cert-badge bg-rose-500/20 text-rose-300 border border-rose-400/30"><?= credentialHtml($rCode) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php if (!empty($trust['prior_anchor_tx_hash'])): ?>
                                <div class="pt-2 border-t border-white/10 font-mono text-[11px] space-y-1 text-slate-300">
                                    <div class="font-sans text-rose-300 font-medium">Bản ghi cam kết gốc trên Ethereum Sepolia (Block #<?= number_format((int)($trust['prior_anchor_block'] ?? 0)) ?>) đối chiếu phát hiện sai lệch:</div>
                                    <a rel="noopener noreferrer" target="_blank"
                                       href="https://sepolia.etherscan.io/tx/<?= credentialHtml($trust['prior_anchor_tx_hash']) ?>"
                                       class="text-indigo-300 underline break-all block">
                                        <?= credentialHtml($trust['prior_anchor_tx_hash']) ?>
                                    </a>
                                    <?php if (!empty($trust['prior_anchor_root'])): ?>
                                        <div class="text-slate-400 break-all">Original Root: <?= credentialHtml($trust['prior_anchor_root']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!$isTampered && isset($trust['evidence'])): ?>
                        <div class="pt-3.5 border-t border-white/10 space-y-2.5 text-xs font-mono">
                            <div>
                                <span class="text-slate-400 font-sans text-[11px] block mb-0.5">Giao dịch Ethereum Sepolia</span>
                                <a rel="noopener noreferrer" target="_blank"
                                   href="https://sepolia.etherscan.io/tx/<?= credentialHtml($trust['evidence']['tx_hash']) ?>"
                                   class="text-indigo-300 hover:text-indigo-200 underline underline-offset-2 break-all">
                                    <?= credentialHtml($trust['evidence']['tx_hash']) ?>
                                </a>
                            </div>
                            <?php if (!empty($trust['evidence']['merkle_root'])): ?>
                                <div>
                                    <span class="text-slate-400 font-sans text-[11px] block mb-0.5">Gốc băm Cây Merkle (Zero-PII Root)</span>
                                    <p class="text-slate-300 break-all text-[11px]"><?= credentialHtml($trust['evidence']['merkle_root']) ?></p>
                                </div>
                            <?php endif; ?>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400 font-sans pt-1">
                                <span>Khối: <strong class="text-slate-200 font-mono tabular-nums">#<?= number_format((int)($trust['evidence']['block_number'] ?? 0)) ?></strong></span>
                                <span>Thời điểm: <strong class="text-slate-200 font-mono tabular-nums"><?= credentialHtml($trust['evidence']['block_timestamp'] ?? '') ?></strong></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($portableProof !== null): ?>
                        <div class="pt-4 border-t border-white/10 space-y-3 font-sans">
                            <div>
                                <div class="text-xs font-semibold text-white">Bằng chứng Merkle độc lập (Zero-Server Proof)</div>
                                <p class="text-[11px] text-slate-400 mt-0.5 text-pretty">
                                    Chứa payload đã làm mù (0 PII), đường dẫn cây Merkle và tham số đối chiếu trực tiếp <code class="text-slate-200 font-mono">AcademicAnchor.verifyProof()</code>.
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" id="btn-verify-local-merkle" class="cert-btn cert-btn-primary">
                                    <svg aria-hidden="true" class="st-icon st-icon-16" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                    <span>Kiểm chứng SHA-256 tại trình duyệt</span>
                                </button>
                                <button type="button" id="btn-simulate-tamper-merkle" class="cert-btn cert-btn-danger">
                                    <svg aria-hidden="true" class="st-icon st-icon-16" viewBox="0 0 24 24"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                    <span>Mô phỏng chỉnh sửa 1-bit</span>
                                </button>
                                <a href="?token=<?= rawurlencode($token) ?>&amp;download=proof" class="cert-btn cert-btn-ghost">
                                    <svg aria-hidden="true" class="st-icon st-icon-16" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                    <span>Tải Proof JSON</span>
                                </a>
                                <?php if ($w3cVc2 !== null): ?>
                                    <a href="?token=<?= rawurlencode($token) ?>&amp;download=vc2" class="cert-btn cert-btn-ghost">
                                        <svg aria-hidden="true" class="st-icon st-icon-16" viewBox="0 0 24 24"><rect width="18" height="14" x="3" y="5" rx="2"/><line x1="7" x2="17" y1="10" y2="10"/><line x1="7" x2="13" y1="14" y2="14"/></svg>
                                        <span>Tải W3C VC 2.0 (.jsonld)</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div id="local-merkle-result" role="status" class="hidden p-3.5 rounded-xl bg-slate-950/90 border border-white/10 text-[11px] font-mono text-slate-200 space-y-1 break-all"></div>
                        </div>
                        <script id="portable-proof-data" type="application/json"><?= json_encode($portableProof, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
                        <script>
                        (function () {
                            const btn = document.getElementById('btn-verify-local-merkle');
                            const tamperBtn = document.getElementById('btn-simulate-tamper-merkle');
                            const box = document.getElementById('local-merkle-result');
                            const dataEl = document.getElementById('portable-proof-data');
                            if (!btn || !box || !dataEl || !window.crypto || !window.crypto.subtle) return;

                            function hexToBytes(hex) {
                                const clean = hex.startsWith('0x') ? hex.slice(2) : hex;
                                const out = new Uint8Array(clean.length / 2);
                                for (let i = 0; i < out.length; i++) out[i] = parseInt(clean.substr(i * 2, 2), 16);
                                return out;
                            }
                            function bytesToHex(buf) {
                                return Array.from(new Uint8Array(buf)).map(b => b.toString(16).padStart(2, '0')).join('');
                            }
                            async function sha256Bytes(bytes) {
                                return new Uint8Array(await window.crypto.subtle.digest('SHA-256', bytes));
                            }

                            async function runVerification(tamperMode) {
                                const bundle = JSON.parse(dataEl.textContent);
                                const enc = new TextEncoder();
                                const payloadText = tamperMode
                                    ? bundle.canonical_payload_json.replace('COMPLETED', 'COMPLETFD')
                                    : bundle.canonical_payload_json;
                                const computedLeaf = bytesToHex(await sha256Bytes(enc.encode(payloadText)));
                                let cur = hexToBytes(computedLeaf);
                                for (const step of bundle.merkle.path) {
                                    const sib = hexToBytes(step.sibling);
                                    const combined = new Uint8Array(64);
                                    if (step.direction === 'left') {
                                        combined.set(sib, 0);
                                        combined.set(cur, 32);
                                    } else {
                                        combined.set(cur, 0);
                                        combined.set(sib, 32);
                                    }
                                    cur = await sha256Bytes(combined);
                                }
                                const computedRoot = bytesToHex(cur);
                                const leafOk = computedLeaf === bundle.merkle.leaf_hash;
                                const rootOk = computedRoot === bundle.merkle.root_hash;
                                box.classList.remove('hidden');
                                box.replaceChildren();
                                const header = (leafOk && rootOk)
                                    ? '[PASS] Xác minh WebCrypto độc lập thành công'
                                    : (tamperMode
                                        ? '[FAIL] Phát hiện chỉnh sửa 1-bit — Leaf và Merkle Root không khớp với Root đã neo trên Ethereum Sepolia'
                                        : '[FAIL] Sai lệch hàm băm');
                                const lines = [
                                    header,
                                    'Leaf (SHA-256 payload): 0x' + computedLeaf,
                                    'Expected Leaf Hash:     0x' + bundle.merkle.leaf_hash,
                                    'Computed Merkle Root:   0x' + computedRoot,
                                    'On-Chain Anchor Root:   ' + bundle.merkle.solidity_verify_args.root,
                                    'Smart Contract Call:    AcademicAnchor(' + bundle.blockchain.contract_address + ').verifyProof(root, leaf, [' + bundle.merkle.solidity_verify_args.proof.length + ' sibling(s)], ' + bundle.merkle.leaf_index + ')'
                                ];
                                for (const text of lines) {
                                    const p = document.createElement('p');
                                    p.className = text.startsWith('[PASS]') ? 'text-emerald-400 font-semibold' : (text.startsWith('[FAIL]') ? 'text-rose-400 font-semibold' : 'text-slate-300');
                                    p.textContent = text;
                                    box.appendChild(p);
                                }
                            }

                            btn.addEventListener('click', function () { runVerification(false); });
                            if (tamperBtn) {
                                tamperBtn.addEventListener('click', function () { runVerification(true); });
                            }
                        })();
                        </script>
                    <?php endif; ?>
                </div>

                <div class="pt-1 text-center text-[11px] font-mono break-all" style="color: var(--cert-muted);">
                    Verification Token: <?= credentialHtml($token) ?>
                </div>
            </div>
        </section>

        <footer class="text-center pt-2 text-xs" style="color: var(--cert-muted);">
            Smart-Thesis · Trường Đại học Kỹ thuật – Công nghệ Cần Thơ (CTUT)
        </footer>
    </main>

</body>
</html>
