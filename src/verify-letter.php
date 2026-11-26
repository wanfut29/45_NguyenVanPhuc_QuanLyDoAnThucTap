<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/services/DocumentVerificationReference.php';

use App\Services\DocumentVerificationReference;

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$hasQuery = $_GET !== [];
$rawToken = $_GET['token'] ?? null;
$normalizedToken = null;
$valid = false;
$issuedAtFormatted = null;
$batchNumber = null;
$lookupState = 'IDLE'; // IDLE | ISSUED | LOST | CANCELED | NOT_FOUND | ONBOARDING_TOKEN | INVALID_FORMAT | SERVICE_UNAVAILABLE

if ($hasQuery) {
    if (isset($_GET['id']) || isset($_GET['hash']) || !is_string($rawToken)) {
        http_response_code(400);
        $lookupState = 'INVALID_FORMAT';
    } else {
        $candidate = trim($rawToken);
        if (
            $candidate !== ''
            && strlen($candidate) <= 400
            && !preg_match('/[\x00-\x20\x7f<>"\'\\\\]/', $candidate)
            && preg_match('~(?:^|/)(?:verify-letter\.php)\?token=([0-9a-fA-F]{64})\z~D', $candidate, $urlMatch) === 1
        ) {
            $candidate = strtolower($urlMatch[1]);
        } elseif (preg_match('/\A[0-9a-fA-F]{64}\z/D', $candidate) === 1) {
            $candidate = strtolower($candidate);
        }

        if (!DocumentVerificationReference::validPublicToken($candidate)) {
            http_response_code(400);
            $lookupState = (preg_match('/\A[0-9a-fA-F]{32}\z/D', $candidate) === 1)
                ? 'ONBOARDING_TOKEN'
                : 'INVALID_FORMAT';
        } else {
            $normalizedToken = $candidate;
            try {
                require_once __DIR__ . '/config/db.php';
                // Public digest cannot be used as the internship onboarding bearer.
                $stmt = $conn->prepare(
                    "SELECT status, issued_at, batch_number
                     FROM introduction_letters
                     WHERE SHA2(CONCAT(?, qr_token), 256) = ?
                       AND qr_token REGEXP '^[0-9a-f]{32}$'
                     LIMIT 2"
                );
                $stmt->execute([DocumentVerificationReference::DOMAIN, $normalizedToken]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $valid = count($rows) === 1
                    && ($rows[0]['status'] ?? '') === 'issued'
                    && !empty($rows[0]['issued_at']);

                if ($valid) {
                    $lookupState = 'ISSUED';
                    $ts = strtotime((string)$rows[0]['issued_at']);
                    if ($ts !== false && $ts > 0) {
                        $issuedAtFormatted = date('d/m/Y H:i', $ts);
                    }
                    if (!empty($rows[0]['batch_number'])) {
                        $batchNumber = trim((string)$rows[0]['batch_number']);
                    }
                } else {
                    http_response_code(404);
                    $rowStatus = count($rows) === 1 ? (string)($rows[0]['status'] ?? '') : '';
                    $lookupState = match ($rowStatus) {
                        'lost' => 'LOST',
                        'canceled' => 'CANCELED',
                        default => 'NOT_FOUND',
                    };
                }
            } catch (Throwable) {
                http_response_code(503);
                $lookupState = 'SERVICE_UNAVAILABLE';
            }
        }
    }
}

$statusMessage = match ($lookupState) {
    'ISSUED' => 'Bản ghi Nhà trường xác nhận giấy giới thiệu đang ở trạng thái đã phát hành và có hiệu lực.',
    'LOST' => 'Giấy giới thiệu tương ứng với mã tra cứu này đã được báo mất và thu hồi hiệu lực sử dụng.',
    'CANCELED' => 'Giấy giới thiệu tương ứng với mã tra cứu này đã bị hủy hiệu lực.',
    'ONBOARDING_TOKEN' => 'Mã 32 ký tự vừa nhập là mã tiếp nhận dành riêng cho Doanh nghiệp (quét tại /verify_qr.php), không phải mã tham chiếu công khai 64 ký tự.',
    'INVALID_FORMAT' => 'Mã tham chiếu không đúng định dạng chuẩn (yêu cầu chuỗi băm công khai gồm đúng 64 ký tự thập lục phân 0–9, a–f).',
    'SERVICE_UNAVAILABLE' => 'Dịch vụ đối chiếu cơ sở dữ liệu tạm thời gián đoạn. Vui lòng thử lại sau ít phút.',
    default => 'Không xác nhận được giấy giới thiệu đang có hiệu lực khớp với mã tham chiếu đã nhập.',
};

$tokenPreview = $normalizedToken !== null
    ? substr($normalizedToken, 0, 12) . '…' . substr($normalizedToken, -12)
    : null;
?><!doctype html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tra cứu giấy giới thiệu · Smart-Thesis</title>
<style>
:root{
    color-scheme:light dark;
    --bg:#f8f9fb;
    --card:#ffffff;
    --subtle:#f1f4f9;
    --border:rgba(15,23,42,.08);
    --border-strong:#e2e8f0;
    --ink:#0f172a;
    --ink-2:#475569;
    --muted:#64748b;
    --accent:#1d4ed8;
    --accent-hover:#1e40af;
    --accent-soft:#eff6ff;
    --accent-border:#bfdbfe;
    --ok:#15803d;
    --ok-soft:#ecfdf5;
    --ok-border:#a7f3d0;
    --bad:#be123c;
    --bad-soft:#fff1f2;
    --bad-border:#fecdd3;
}
@media (prefers-color-scheme: dark){
    :root{
        --bg:#0f1117;
        --card:#151922;
        --subtle:#1d2330;
        --border:rgba(241,245,249,.08);
        --border-strong:#262e3d;
        --ink:#f1f5f9;
        --ink-2:#cbd5e1;
        --muted:#94a3b8;
        --accent:#60a5fa;
        --accent-hover:#3b82f6;
        --accent-soft:rgba(29,78,216,.18);
        --accent-border:rgba(96,165,250,.32);
        --ok:#6ee7b7;
        --ok-soft:rgba(16,185,129,.14);
        --ok-border:rgba(52,211,153,.32);
        --bad:#fda4af;
        --bad-soft:rgba(190,18,60,.16);
        --bad-border:rgba(251,113,133,.32);
    }
}
*{box-sizing:border-box}
body{
    margin:0;
    min-height:100vh;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    padding:28px 16px;
    background:var(--bg);
    color:var(--ink);
    font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;
    font-size:14px;
    line-height:1.6;
    -webkit-font-smoothing:antialiased;
}
.shell{
    width:100%;
    max-width:640px;
    display:flex;
    flex-direction:column;
    gap:12px;
}
.topbar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    padding:10px 14px;
    background:var(--card);
    border:1px solid var(--border-strong);
    border-radius:12px;
}
.back-link{
    display:inline-flex;
    align-items:center;
    gap:6px;
    color:var(--ink);
    text-decoration:none;
    font-size:13px;
    font-weight:600;
}
.back-link:hover{color:var(--accent)}
.top-chip{
    display:inline-flex;
    align-items:center;
    padding:3px 9px;
    border-radius:6px;
    background:var(--subtle);
    border:1px solid var(--border-strong);
    color:var(--muted);
    font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
    font-size:11px;
    font-weight:600;
    font-variant-numeric:tabular-nums;
}
.sheet{
    width:100%;
    background:var(--card);
    border:1px solid var(--border-strong);
    border-radius:16px;
    box-shadow:0 2px 10px rgba(15,23,42,.04);
    overflow:hidden;
}
.sheet-head{
    padding:20px 24px;
    border-bottom:1px solid var(--border-strong);
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:16px;
    background:var(--subtle);
}
.brand{
    display:flex;
    align-items:flex-start;
    gap:13px;
    min-width:0;
}
.brand-icon{
    width:42px;
    height:42px;
    border-radius:10px;
    background:var(--accent-soft);
    border:1px solid var(--accent-border);
    color:var(--accent);
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
    margin-top:2px;
}
.kicker{
    margin:0;
    font-size:12px;
    font-weight:600;
    color:var(--accent);
}
h1{
    margin:2px 0 4px;
    font-size:20px;
    font-weight:600;
    letter-spacing:-0.02em;
    line-height:1.25;
    color:var(--ink);
}
.subtitle{
    margin:0;
    font-size:13px;
    color:var(--ink-2);
}
.sheet-body{
    padding:24px;
    display:flex;
    flex-direction:column;
    gap:16px;
}
.lookup-card{
    padding:16px;
    border-radius:12px;
    border:1px solid var(--border-strong);
    background:var(--subtle);
}
.lookup-label{
    display:block;
    font-size:13px;
    font-weight:600;
    color:var(--ink);
    margin-bottom:8px;
}
.lookup-row{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}
.lookup-input{
    flex:1 1 280px;
    min-width:0;
    height:42px;
    padding:0 13px;
    border-radius:8px;
    border:1px solid var(--border-strong);
    background:var(--card);
    color:var(--ink);
    font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
    font-size:13px;
    outline:none;
    transition:border-color 140ms cubic-bezier(.22,1,.36,1);
}
.lookup-input:focus{
    border-color:var(--accent);
}
.lookup-btn{
    height:42px;
    padding:0 18px;
    border-radius:8px;
    border:1px solid #1d4ed8;
    background:#1d4ed8;
    color:#ffffff;
    font-size:13px;
    font-weight:600;
    cursor:pointer;
    white-space:nowrap;
    transition:background-color 140ms cubic-bezier(.22,1,.36,1),border-color 140ms cubic-bezier(.22,1,.36,1);
}
.lookup-btn:hover{
    background:#1e40af;
    border-color:#1e40af;
}
.lookup-hint{
    margin:8px 0 0;
    font-size:12px;
    color:var(--muted);
}
.idle-panel{
    padding:16px;
    border-radius:12px;
    border:1px solid var(--accent-border);
    background:var(--accent-soft);
}
.idle-badge{
    display:inline-flex;
    align-items:center;
    padding:3px 9px;
    border-radius:6px;
    background:var(--card);
    border:1px solid var(--accent-border);
    color:var(--accent);
    font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
    font-size:11px;
    font-weight:600;
    margin-bottom:8px;
}
.idle-title{
    margin:0 0 4px;
    font-size:14px;
    font-weight:600;
    color:var(--ink);
}
.idle-desc{
    margin:0;
    font-size:13px;
    color:var(--ink-2);
}
.status-panel{
    padding:16px;
    border-radius:12px;
    border:1px solid var(--bad-border);
    background:var(--bad-soft);
}
.status-panel.is-valid{
    border-color:var(--ok-border);
    background:var(--ok-soft);
}
.status-row{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    margin-bottom:8px;
}
[data-document-status]{
    margin:0;
    display:inline-flex;
    align-items:center;
    padding:3px 10px;
    border-radius:6px;
    font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
    font-size:12px;
    font-weight:600;
    font-variant-numeric:tabular-nums;
    letter-spacing:0.02em;
    color:var(--bad);
    background:var(--card);
    border:1px solid var(--bad-border);
}
.status-panel.is-valid [data-document-status]{
    color:var(--ok);
    border-color:var(--ok-border);
}
.status-desc{
    margin:0;
    color:var(--ink);
    font-weight:500;
    font-size:14px;
}
.meta-list{
    margin:0;
    padding:0;
    border:1px solid var(--border-strong);
    border-radius:12px;
    background:var(--subtle);
    overflow:hidden;
}
.meta-item{
    padding:11px 16px;
    border-bottom:1px solid var(--border-strong);
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}
.meta-item:last-child{border-bottom:0}
.meta-label{
    font-size:12px;
    font-weight:500;
    color:var(--muted);
}
.meta-val{
    font-size:12px;
    font-weight:600;
    font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
    font-variant-numeric:tabular-nums;
    color:var(--ink);
}
.meta-link{
    font-size:12px;
    font-weight:600;
    color:var(--accent);
    text-decoration:none;
}
.meta-link:hover{text-decoration:underline}
.notice-box{
    padding:14px 16px;
    border-radius:12px;
    border:1px solid var(--border-strong);
    background:var(--card);
}
.notice-box p{
    margin:0 0 6px;
    font-size:13px;
    color:var(--ink-2);
}
.notice-box p:last-child{margin-bottom:0}
[data-chain-status]{
    margin:0;
    display:inline-flex;
    align-items:center;
    padding:4px 10px;
    border-radius:6px;
    background:var(--subtle);
    border:1px solid var(--border-strong);
    color:var(--muted);
    font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
    font-size:12px;
    font-weight:500;
    font-variant-numeric:tabular-nums;
}
.sheet-foot{
    padding:14px 24px;
    border-top:1px solid var(--border-strong);
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
}
@media (max-width: 520px){
    .sheet-head,.sheet-body{padding:18px 16px}
    .sheet-foot{padding:12px 16px}
    .lookup-btn{width:100%}
}
</style>
</head>
<body>
<div class="shell">
    <nav class="topbar" aria-label="Điều hướng công khai">
        <a class="back-link" href="index.php">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            <span>Trang chủ Smart-Thesis</span>
        </a>
        <span class="top-chip">Zero-PII · Public Lookup</span>
    </nav>

    <main class="sheet">
        <header class="sheet-head">
            <div class="brand">
                <div class="brand-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </div>
                <div>
                    <p class="kicker">CTUT · Smart-Thesis</p>
                    <h1>Tra cứu giấy giới thiệu thực tập</h1>
                    <p class="subtitle">Đối chiếu trực tiếp trạng thái hiệu lực văn bản giới thiệu thực tập từ cơ sở dữ liệu Khoa Công nghệ thông tin.</p>
                </div>
            </div>
        </header>

        <div class="sheet-body">
            <form class="lookup-card" method="get" action="verify-letter.php">
                <label class="lookup-label" for="tokenInput">Mã tham chiếu xác minh công khai (64 ký tự hex)</label>
                <div class="lookup-row">
                    <input
                        id="tokenInput"
                        class="lookup-input"
                        type="text"
                        name="token"
                        value="<?= $normalizedToken !== null ? htmlspecialchars($normalizedToken, ENT_QUOTES, 'UTF-8') : '' ?>"
                        placeholder="Nhập mã SHA-256 64 ký tự hex hoặc dán liên kết QR..."
                        autocomplete="off"
                        spellcheck="false"
                        required
                    >
                    <button class="lookup-btn" type="submit">Tra cứu hiệu lực</button>
                </div>
                <p class="lookup-hint">
                    Lấy mã tại chân trang bản PDF Giấy giới thiệu chính thức (quét mã QR) hoặc mục <strong>Giấy giới thiệu thực tập</strong> trên Cổng Sinh viên.
                </p>
            </form>

            <?php if ($hasQuery): ?>
                <section class="status-panel<?= $valid ? ' is-valid' : '' ?>" aria-label="Trạng thái phát hành">
                    <div class="status-row">
                        <p data-document-status><?= $valid ? 'ISSUED' : 'NOT_VERIFIED' ?></p>
                        <?php if ($issuedAtFormatted !== null): ?>
                            <span class="meta-val">Phát hành: <?= htmlspecialchars($issuedAtFormatted, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="status-desc"><?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?></p>
                </section>
            <?php else: ?>
                <section class="idle-panel" aria-label="Hướng dẫn tra cứu">
                    <span class="idle-badge">AWAITING_TOKEN</span>
                    <p class="idle-title">Nhập mã tham chiếu hoặc quét mã QR trên văn bản để kiểm chứng</p>
                    <p class="idle-desc">
                        Hệ thống kiểm tra văn bản có đang ở trạng thái <strong>Đã phát hành (ISSUED)</strong> hay đã bị báo mất / thu hồi mà không hiển thị họ tên, MSSV hay đơn vị thực tập.
                    </p>
                </section>
            <?php endif; ?>

            <div class="meta-list">
                <?php if ($tokenPreview !== null): ?>
                    <div class="meta-item">
                        <span class="meta-label">Mã tham chiếu đối chiếu</span>
                        <span class="meta-val"><?= htmlspecialchars($tokenPreview, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($valid && $batchNumber !== null): ?>
                    <div class="meta-item">
                        <span class="meta-label">Đợt phát hành</span>
                        <span class="meta-val"><?= htmlspecialchars($batchNumber, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>
                <div class="meta-item">
                    <span class="meta-label">Phạm vi công khai</span>
                    <span class="meta-val">KHÔNG HIỂN THỊ PII</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Xác nhận tiếp nhận thực tập (dành cho Doanh nghiệp)</span>
                    <a class="meta-link" href="enterprise_login.php">Cổng Doanh nghiệp B2B →</a>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Kiểm chứng bằng chứng học thuật Merkle (e-Profile)</span>
                    <a class="meta-link" href="verify-e-profile.php">Trình kiểm tra Merkle JSON →</a>
                </div>
            </div>

            <section class="notice-box" aria-label="Giới hạn xác minh">
                <p>Trang này không công khai thông tin sinh viên, tên doanh nghiệp hoặc nội dung hồ sơ học thuật.</p>
                <p>Kết quả chỉ phản ánh trạng thái phát hành hành chính của giấy giới thiệu; không thay thế chứng nhận hoàn tất học thuật, phiếu tiếp nhận thực tập (BM12) hoặc chữ ký số.</p>
            </section>
        </div>

        <footer class="sheet-foot">
            <span class="meta-label">Trường ĐH Kỹ thuật – Công nghệ Cần Thơ</span>
            <p data-chain-status>Blockchain: NOT_APPLICABLE</p>
        </footer>
    </main>
</div>
</body>
</html>
