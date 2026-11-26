<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
$status='NOT_AVAILABLE';$chainStatus='NOT_ANCHORED';$chainEvidence=null;$proofWorkload=null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST') {
    try {
        $text=$_POST['proof'] ?? '';
        if (!is_string($text) || strlen($text)>12000) throw new InvalidArgumentException('Invalid proof');
        $p=json_decode($text,true,32,JSON_THROW_ON_ERROR);
        $proof=new MerkleProof($p['leaf_hash'] ?? '',$p['root_hash'] ?? '',$p['path'] ?? [],$p['leaf_index'] ?? -1);
        $status=$proof->verify()?'LOCALLY_VALID_PROOF_UNTRUSTED_ROOT':'INVALID_PROOF';
        if ($proof->verify()) {
            try {
                $directory=getenv('TRUST_ANCHOR_EVIDENCE_DIR')?:'';
                $repo=$directory!==''?new \SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository($directory):null;
                $chain=$repo?new \SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter($repo):null;
                $verified=(new \SmartThesis\Modules\Trust\Application\VerifyAcademicProof($chain,$repo))->execute($proof);
                $chainStatus=$verified['chain'];$chainEvidence=$verified['evidence']??null;$proofWorkload=$verified['workload']??null;
                if ($verified['local']==='FACT_HASH_MISMATCH') $status='FACT_HASH_MISMATCH';
                elseif ($chainStatus==='CHAIN_ANCHOR_VERIFIED') $status='LOCAL_PROOF_VALID';
            } catch (Throwable) {$chainStatus='CHAIN_UNAVAILABLE';}
        }
    } catch (Throwable) { http_response_code(400); $status='INVALID_PROOF'; }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Kiểm tra proof học thuật | Smart-Thesis</title>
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
    <link rel="stylesheet" href="assets/css/student-theme.css">
    <link rel="stylesheet" href="assets/css/e-profile.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <style>
        body.ep-verify-body {
            background-color: var(--ep-desk-bg, #f8f9fb);
            color: var(--ep-text-body, #0f172a);
            margin: 0;
        }
        .ep-verify-sheet {
            background: var(--ep-sheet-bg, #ffffff);
            border: 1px solid var(--ep-border, #e2e8f0);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        html.dark .ep-verify-sheet {
            box-shadow: none;
        }
        .ep-verify-card {
            border-radius: 12px;
            border: 1px solid var(--ep-border, #e2e8f0);
            background: var(--ep-sheet-bg, #ffffff);
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: none;
        }
        .ep-verify-card h2 {
            font-weight: 600;
            font-size: 16px;
        }
        .ep-verify-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 8px;
            border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
            font-weight: 500;
            background: var(--ep-surface-subtle, #f1f4f9);
            border: 1px solid var(--ep-border, #e2e8f0);
            color: var(--ep-text-heading, #0f172a);
        }
        .ep-verify-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 42px;
            padding: 0 18px;
            border-radius: 8px;
            border: 1px solid #1d4ed8;
            background: #1d4ed8;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 12px;
            transition: background-color 140ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .ep-verify-btn:hover {
            background: #1e40af;
            border-color: #1e40af;
        }
        .ep-proof-input {
            border-radius: 8px;
            margin-top: 8px;
        }
        .ep-heading h1 {
            font-weight: 600;
            font-size: 28px;
        }
    </style>
</head>
<body class="ep-verify-body">
    <a href="#mainContent" class="st-skip-link">Chuyển đến nội dung chính</a>
    <main id="mainContent" tabindex="-1" class="ep-page">
        <nav aria-label="Điều hướng công khai" class="ep-internal-nav" style="width:100%;margin:0 0 16px;border-radius:12px;">
            <a href="index.php" style="text-decoration:none;color:inherit;font-weight:600;">← Trang chủ Smart-Thesis</a>
            <span style="font-size:13px;font-weight:500;">Xác minh proof học thuật công khai</span>
        </nav>

        <div class="ep-verify-sheet">
            <header class="ep-heading" style="padding-top:0;">
                <p class="ep-eyebrow">Kiểm tra tính toàn vẹn</p>
                <h1>Kiểm tra proof học thuật</h1>
                <p>Trang này chỉ kiểm tra cấu trúc Merkle Proof và đối chiếu cam kết Sepolia, không cung cấp danh bạ hay hồ sơ sinh viên công khai.</p>
            </header>

            <section class="ep-card ep-verify-card">
                <h2>Trạng thái xác minh</h2>
                <p style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span>Proof cục bộ:</span>
                    <span class="ep-verify-badge" data-proof-status><?= htmlspecialchars($status,ENT_QUOTES,'UTF-8') ?></span>
                </p>
                <p>Proof local hợp lệ chỉ xác nhận phép tính Merkle. Trạng thái Sepolia được kiểm tra riêng bên dưới; không thay thế xác minh nguồn phát hành, danh tính hoặc hiệu lực chứng thư.</p>
                <p>Chứng thư công khai: <span class="ep-verify-badge">NOT_AVAILABLE</span></p>
                <p style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span>Xác thực Sepolia:</span>
                    <span class="ep-verify-badge" data-chain-status><?= htmlspecialchars($chainStatus,ENT_QUOTES,'UTF-8') ?></span>
                </p>
                <?php if ($proofWorkload==='SYNTHETIC_FINALIZED_FIXTURE'): ?>
                    <p style="margin-top:10px;padding:10px 12px;border-radius:8px;border:1px solid var(--ep-border);background:var(--ep-surface-subtle);font-size:13px;">DEMO SYNTHETIC — bằng chứng thử nghiệm, không phải hồ sơ học thuật thật.</p>
                <?php endif; ?>
                <?php if ($chainEvidence): ?>
                    <div style="margin-top:12px;padding:12px;border-radius:8px;border:1px solid var(--ep-border);background:var(--ep-surface-subtle);font-size:13px;">
                        <p style="margin-top:0;">Mạng: <span class="ep-verify-badge">Ethereum Sepolia (11155111)</span>. Cam kết root đã xác minh; không thay thế quyết định học thuật hoặc xác nhận danh tính người nộp proof.</p>
                        <p>Transaction: <a rel="noopener noreferrer" href="https://sepolia.etherscan.io/tx/<?= htmlspecialchars($chainEvidence['tx_hash'],ENT_QUOTES,'UTF-8') ?>" style="font-family:ui-monospace,monospace;word-break:break-all;color:var(--ep-primary);"><?= htmlspecialchars($chainEvidence['tx_hash'],ENT_QUOTES,'UTF-8') ?></a></p>
                        <p>Contract: <span style="font-family:ui-monospace,monospace;word-break:break-all;"><?= htmlspecialchars($chainEvidence['contract_address'],ENT_QUOTES,'UTF-8') ?></span></p>
                        <p style="margin-bottom:0;">BLOCKCHAIN_TIMESTAMP: <span style="font-family:ui-monospace,monospace;"><?= htmlspecialchars($chainEvidence['block_timestamp'],ENT_QUOTES,'UTF-8') ?></span></p>
                    </div>
                <?php endif; ?>
            </section>

            <form method="post" class="ep-card ep-verify-card" style="margin-bottom:0;">
                <label for="proof" style="display:block;font-size:14px;font-weight:600;color:var(--ep-text-heading);">Proof Merkle (chỉ gồm hash, vị trí lá và đường dẫn proof)</label>
                <textarea id="proof" name="proof" maxlength="12000" class="ep-proof-input" placeholder='{"leaf_hash":"...","root_hash":"...","path":[...],"leaf_index":0}' required></textarea>
                <p style="font-size:12.5px;color:var(--ep-text-muted);margin-top:8px;">Không nhập tên, MSSV, email, GPA hoặc tài liệu học thuật vào biểu mẫu công khai.</p>
                <button type="submit" class="ep-button ep-verify-btn">Kiểm tra proof và anchor</button>
            </form>
        </div>
    </main>
</body>
</html>
