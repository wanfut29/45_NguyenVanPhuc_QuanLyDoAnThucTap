<?php

declare(strict_types=1);

/**
 * ST-SDAE V1.1 — Gate-04 Physical Artifact Validator (`tools/sdae/validators/validate_pdf_zip.php`)
 *
 * Runs inside `st-twin-web-20261102` (CLI only).
 * Verifies:
 *   1. 100% of physical files referenced in the target `st_cert_*` database exist under `/twin-storage/`
 *      (or `/var/www/src/uploads/`), with zero broken links.
 *   2. Policy B compliance on `weekly_reports` and `enterprise_weekly_reports`:
 *      100% of rows with `file_path IS NOT NULL` resolve to valid physical PDFs (`missing_pdf_count == 0`).
 *   3. SHA-256 and byte-size consistency against `artifacts_manifest.json` (when provided).
 *   4. `Smalot\PdfParser\Parser` + `Normalizer::FORM_C` verification on physical PDFs:
 *      - PDF-TYPE-01 (Outline): >= 3 pages, >= 1,800 NFC chars
 *      - PDF-TYPE-02 (Weekly Checkpoint): >= 2 pages, >= 1,300 NFC chars
 *      - PDF-TYPE-03 (Thesis Final Report): >= 6 pages, >= 4,200 NFC chars
 *      - PDF-TYPE-04 (Internship Report): >= 4 pages, >= 2,600 NFC chars
 *      - PDF-TYPE-05 (Supporting / Certificate / Resolution / NCKH): >= 1 page, >= 800 NFC chars
 *      - Paragraph uniqueness U_para == 1.00, lexical diversity MATTR_100 >= 0.52,
 *        Shannon entropy H(D) >= 6.0 bits/word, 0 occurrences of "Lorem ipsum" or mojibake.
 *   5. `ZipSubmissionValidator` verification on all `.zip` submission archives:
 *      - Valid ZIP structure, embedded PDF + source code, total source <= 256 KB,
 *        0 `.java` or `.cs` files.
 *   6. `users.avatar_url` verification (`<= 512` chars, valid `data:image/svg+xml;base64,...` or existing file).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

ini_set('memory_limit', '2048M');
set_time_limit(0);

require_once '/var/www/src/vendor/autoload.php';

use Smalot\PdfParser\Parser as PdfParser;
use SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator;
use SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter;

/**
 * Parse CLI flags:
 *   --db <st_cert_...>
 *   --blueprint <path>
 *   --manifest <path>
 *   --storage-root <dir>
 *   --out <json_report_path>
 */
function parseArgs(array $argv): array
{
    $args = [
        'db' => getenv('DB_NAME') ?: '',
        'blueprint' => '',
        'manifest' => '',
        'storage_root' => '',
        'out' => '',
    ];
    for ($i = 1; $i < count($argv); $i++) {
        $arg = $argv[$i];
        if ($arg === '--db' && isset($argv[$i + 1])) {
            $args['db'] = $argv[++$i];
        } elseif ($arg === '--blueprint' && isset($argv[$i + 1])) {
            $args['blueprint'] = $argv[++$i];
        } elseif ($arg === '--manifest' && isset($argv[$i + 1])) {
            $args['manifest'] = $argv[++$i];
        } elseif ($arg === '--storage-root' && isset($argv[$i + 1])) {
            $args['storage_root'] = $argv[++$i];
        } elseif ($arg === '--out' && isset($argv[$i + 1])) {
            $args['out'] = $argv[++$i];
        }
    }
    return $args;
}

/**
 * Resolve a DB artifact reference (`local://...`, `/uploads/...`, `sdae_...`) to `[rel_path, abs_path]`.
 */
function resolveArtifactPath(string $rawRef, string $storageRoot): array
{
    $ref = trim($rawRef);
    if (str_starts_with($ref, 'local://')) {
        $ref = substr($ref, 8);
    } elseif (str_starts_with($ref, '/twin-storage/')) {
        $ref = substr($ref, 14);
    } elseif (str_starts_with($ref, '/var/www/src/uploads/')) {
        $ref = substr($ref, 21);
    } elseif (str_starts_with($ref, '/uploads/')) {
        $ref = substr($ref, 9);
    }
    $relPath = ltrim($ref, '/');

    $candidates = [
        rtrim($storageRoot, '/') . '/' . $relPath,
        '/twin-storage/' . $relPath,
        '/var/www/src/uploads/' . $relPath,
    ];
    if (str_starts_with($rawRef, '/')) {
        $candidates[] = $rawRef;
    }

    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            return [$relPath, $candidate];
        }
    }

    return [$relPath, rtrim($storageRoot, '/') . '/' . $relPath];
}

/**
 * Compute Moving-Average Type-Token Ratio (MATTR) with window size W.
 */
function computeMattr(array $tokens, int $window = 100): float
{
    $n = count($tokens);
    if ($n === 0) {
        return 0.0;
    }
    if ($n <= $window) {
        return count(array_unique($tokens)) / $n;
    }

    $freq = [];
    $uniqueCount = 0;
    for ($i = 0; $i < $window; $i++) {
        $w = $tokens[$i];
        if (!isset($freq[$w]) || $freq[$w] === 0) {
            $uniqueCount++;
            $freq[$w] = 1;
        } else {
            $freq[$w]++;
        }
    }

    $sumTtr = $uniqueCount / $window;
    $windowsCount = 1;

    for ($i = $window; $i < $n; $i++) {
        $outWord = $tokens[$i - $window];
        $freq[$outWord]--;
        if ($freq[$outWord] === 0) {
            $uniqueCount--;
        }

        $inWord = $tokens[$i];
        if (!isset($freq[$inWord]) || $freq[$inWord] === 0) {
            $uniqueCount++;
            $freq[$inWord] = 1;
        } else {
            $freq[$inWord]++;
        }

        $sumTtr += ($uniqueCount / $window);
        $windowsCount++;
    }

    return $sumTtr / $windowsCount;
}

/**
 * Compute word-level Shannon entropy H(D) in bits/word.
 */
function computeShannonEntropy(array $tokens): float
{
    $n = count($tokens);
    if ($n === 0) {
        return 0.0;
    }
    $counts = array_count_values($tokens);
    $entropy = 0.0;
    foreach ($counts as $c) {
        $p = $c / $n;
        $entropy -= $p * log($p, 2);
    }
    return $entropy;
}

/**
 * Infer PDF-TYPE-01..05 from blueprint job map or relative path / source column.
 */
function inferPdfType(string $relPath, string $sourceCol, array $pdfTypeByRel): string
{
    if (isset($pdfTypeByRel[$relPath])) {
        return $pdfTypeByRel[$relPath];
    }
    $lower = strtolower($relPath . ' ' . $sourceCol);
    if (str_contains($lower, 'outline') || str_contains($lower, 'decuong') || str_contains($lower, 'de_cuong')) {
        return 'PDF-TYPE-01';
    }
    if (str_contains($lower, 'weekly') || str_contains($lower, 'tuan') || str_contains($lower, 'nhatky')) {
        return 'PDF-TYPE-02';
    }
    if (str_contains($lower, 'thesis_final') || str_contains($lower, 'kltn') || str_contains($lower, 'khoaluan') || str_contains($lower, 'post_defense')) {
        return 'PDF-TYPE-03';
    }
    if (str_contains($lower, 'internship_report') || str_contains($lower, 'ttdn') || str_contains($lower, 'thuctap_final')) {
        return 'PDF-TYPE-04';
    }
    return 'PDF-TYPE-05';
}

$args = parseArgs($argv);
$dbName = trim($args['db']);

if ($dbName === '' || $dbName === 'smart_thesis' || !preg_match('/^st_cert_[a-z0-9_]+$/', $dbName)) {
    fwrite(STDERR, json_encode([
        'status' => 'FAIL',
        'gate' => 'GATE-04',
        'error' => "Invalid or forbidden target database: '{$dbName}'. Must match ^st_cert_[a-z0-9_]+$.",
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
    exit(1);
}

$storageRoot = $args['storage_root'] !== ''
    ? $args['storage_root']
    : LocalStorageAdapter::resolveBaseDirectory();

$dbHost = getenv('DB_HOST') ?: 'st-twin-mysql';
$dbUser = getenv('DB_USER') ?: 'twin_app';
$dbPass = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (Throwable $e) {
    fwrite(STDERR, json_encode([
        'status' => 'FAIL',
        'gate' => 'GATE-04',
        'error' => 'Database connection failed: ' . $e->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
    exit(1);
}

// Optional blueprint & artifacts_manifest loading
$blueprint = null;
$pdfTypeByRel = [];
$pdfSectionsByRel = [];
if ($args['blueprint'] !== '' && is_file($args['blueprint'])) {
    $bpRaw = file_get_contents($args['blueprint']);
    $blueprint = $bpRaw !== false ? json_decode($bpRaw, true) : null;
    if (is_array($blueprint) && isset($blueprint['pdf_jobs']) && is_array($blueprint['pdf_jobs'])) {
        foreach ($blueprint['pdf_jobs'] as $job) {
            if (!empty($job['rel_path'])) {
                $r = ltrim((string)$job['rel_path'], '/');
                $pdfTypeByRel[$r] = (string)($job['pdf_type'] ?? 'PDF-TYPE-05');
                if (!empty($job['sections']) && is_array($job['sections'])) {
                    $pdfSectionsByRel[$r] = $job['sections'];
                }
            }
        }
    }
}

$manifestEntries = [];
if ($args['manifest'] !== '' && is_file($args['manifest'])) {
    $mfRaw = file_get_contents($args['manifest']);
    $mfData = $mfRaw !== false ? json_decode($mfRaw, true) : null;
    if (is_array($mfData)) {
        if (isset($mfData['artifacts']) && is_array($mfData['artifacts'])) {
            foreach ($mfData['artifacts'] as $k => $entry) {
                $rel = is_array($entry) && isset($entry['rel_path']) ? ltrim((string)$entry['rel_path'], '/') : ltrim((string)$k, '/');
                if (is_array($entry)) {
                    $manifestEntries[$rel] = $entry;
                }
            }
        } elseif (isset($mfData['files']) && is_array($mfData['files'])) {
            foreach ($mfData['files'] as $k => $entry) {
                $rel = is_array($entry) && isset($entry['rel_path']) ? ltrim((string)$entry['rel_path'], '/') : ltrim((string)$k, '/');
                if (is_array($entry)) {
                    $manifestEntries[$rel] = $entry;
                }
            }
        } else {
            foreach ($mfData as $k => $entry) {
                if ($k === 'avatars_svg_data_uri' || !is_array($entry)) {
                    continue;
                }
                if (isset($entry['sha256']) || isset($entry['rel_path'])) {
                    $rel = isset($entry['rel_path']) ? ltrim((string)$entry['rel_path'], '/') : ltrim((string)$k, '/');
                    $manifestEntries[$rel] = $entry;
                }
            }
        }
    }
}

$violations = [];
$pdfFilesToAudit = []; // relPath => ['abs_path' => ..., 'pdf_type' => ..., 'sources' => [...]]
$zipFilesToAudit = []; // relPath => ['abs_path' => ..., 'sources' => [...]]
$pngFilesToAudit = []; // relPath => ['abs_path' => ..., 'sources' => [...]]

$registerFileRef = function (string $rawRef, string $sourceLabel, string $expectedKind = 'auto') use (
    $storageRoot,
    $pdfTypeByRel,
    &$violations,
    &$pdfFilesToAudit,
    &$zipFilesToAudit,
    &$pngFilesToAudit
): ?array {
    $trimmed = trim($rawRef);
    if ($trimmed === '') {
        return null;
    }
    // Skip pure external web links or virtual gdrive tokens if not local paths
    if (preg_match('~^https?://~i', $trimmed)) {
        return null;
    }
    if (str_starts_with($trimmed, 'gdrive://')) {
        $violations[] = "{$sourceLabel}: virtual 'gdrive://' reference forbidden in ST-SDAE physical storage contract ({$trimmed})";
        return null;
    }

    [$relPath, $absPath] = resolveArtifactPath($trimmed, $storageRoot);
    if (!is_file($absPath)) {
        $violations[] = "{$sourceLabel}: physical artifact missing on disk: raw='{$trimmed}', resolved='{$absPath}'";
        return null;
    }

    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
    $kind = $expectedKind !== 'auto' ? $expectedKind : ($ext === 'zip' ? 'zip' : ($ext === 'png' ? 'png' : 'pdf'));

    if ($kind === 'pdf' || $ext === 'pdf') {
        $pType = inferPdfType($relPath, $sourceLabel, $pdfTypeByRel);
        if (!isset($pdfFilesToAudit[$relPath])) {
            $pdfFilesToAudit[$relPath] = [
                'rel_path' => $relPath,
                'abs_path' => $absPath,
                'pdf_type' => $pType,
                'sources' => [$sourceLabel],
            ];
        } else {
            $pdfFilesToAudit[$relPath]['sources'][] = $sourceLabel;
        }
    } elseif ($kind === 'zip' || $ext === 'zip') {
        if (!isset($zipFilesToAudit[$relPath])) {
            $zipFilesToAudit[$relPath] = [
                'rel_path' => $relPath,
                'abs_path' => $absPath,
                'sources' => [$sourceLabel],
            ];
        } else {
            $zipFilesToAudit[$relPath]['sources'][] = $sourceLabel;
        }
    } elseif ($kind === 'png' || $ext === 'png') {
        if (!isset($pngFilesToAudit[$relPath])) {
            $pngFilesToAudit[$relPath] = [
                'rel_path' => $relPath,
                'abs_path' => $absPath,
                'sources' => [$sourceLabel],
            ];
        } else {
            $pngFilesToAudit[$relPath]['sources'][] = $sourceLabel;
        }
    }

    return ['rel_path' => $relPath, 'abs_path' => $absPath];
};

// 1. Audit registrations artifact columns
$regRows = $pdo->query(
    "SELECT id, outline_file, outline_content_hash, resolution_file, tp3_proof_url, post_defense_file FROM registrations ORDER BY id"
)->fetchAll();

$outlineCount = 0;
foreach ($regRows as $r) {
    $rid = (int)$r['id'];
    if ($r['outline_file'] !== null && trim((string)$r['outline_file']) !== '') {
        $outlineCount++;
        $res = $registerFileRef((string)$r['outline_file'], "registrations#{$rid}.outline_file", 'pdf');
        $hash = trim((string)($r['outline_content_hash'] ?? ''));
        if (!preg_match('/^[0-9a-f]{64}$/i', $hash)) {
            $violations[] = "registrations#{$rid}.outline_content_hash invalid 64-hex SHA-256: '{$hash}'";
        } elseif ($res !== null && is_file($res['abs_path'])) {
            $diskSha = hash_file('sha256', $res['abs_path']);
            if ($diskSha !== false && strtolower($hash) !== strtolower($diskSha)) {
                $violations[] = "registrations#{$rid}.outline_content_hash ({$hash}) !== disk sha256 ({$diskSha})";
            }
        }
    }
    foreach (['resolution_file', 'tp3_proof_url', 'post_defense_file'] as $col) {
        if ($r[$col] !== null && trim((string)$r[$col]) !== '') {
            $registerFileRef((string)$r[$col], "registrations#{$rid}.{$col}", 'pdf');
        }
    }
}

// 2. Audit weekly_reports & enterprise_weekly_reports (Policy B: 100% of file_path IS NOT NULL exist and are valid PDFs)
$weeklyRows = $pdo->query("SELECT id, registration_id, week_number, file_path FROM weekly_reports ORDER BY id")->fetchAll();
$weeklyTotal = count($weeklyRows);
$weeklyWithPdf = 0;
$weeklyMissingPdf = 0;

foreach ($weeklyRows as $w) {
    $wid = (int)$w['id'];
    if ($w['file_path'] !== null && trim((string)$w['file_path']) !== '') {
        $weeklyWithPdf++;
        $res = $registerFileRef((string)$w['file_path'], "weekly_reports#{$wid}.file_path", 'pdf');
        if ($res === null) {
            $weeklyMissingPdf++;
        }
    }
}

$entWeeklyRows = $pdo->query("SELECT id, internship_id, week_number, file_path FROM enterprise_weekly_reports ORDER BY id")->fetchAll();
$entWeeklyTotal = count($entWeeklyRows);
$entWeeklyWithPdf = 0;
$entWeeklyMissingPdf = 0;

foreach ($entWeeklyRows as $ew) {
    $ewid = (int)$ew['id'];
    if ($ew['file_path'] !== null && trim((string)$ew['file_path']) !== '') {
        $entWeeklyWithPdf++;
        $res = $registerFileRef((string)$ew['file_path'], "enterprise_weekly_reports#{$ewid}.file_path", 'pdf');
        if ($res === null) {
            $entWeeklyMissingPdf++;
        }
    }
}

// 3. Audit submissions (ZIP / PDF)
$subRows = $pdo->query("SELECT id, registration_id, file_path, file_name FROM submissions ORDER BY id")->fetchAll();
foreach ($subRows as $s) {
    $sid = (int)$s['id'];
    if ($s['file_path'] !== null && trim((string)$s['file_path']) !== '') {
        $registerFileRef((string)$s['file_path'], "submissions#{$sid}.file_path", 'auto');
    } else {
        $violations[] = "submissions#{$sid}.file_path is empty";
    }
}

// 4. Audit other tables referencing physical files
$otherFileQueries = [
    ['table' => 'thesis_milestones', 'col' => 'file_path', 'kind' => 'pdf'],
    ['table' => 'research_achievements', 'col' => 'evidence_url', 'kind' => 'pdf'],
    ['table' => 'exception_requests', 'col' => 'proof_file', 'kind' => 'pdf'],
    ['table' => 'introduction_letters', 'col' => 'acceptance_form_pdf', 'kind' => 'pdf'],
    ['table' => 'enterprises', 'col' => 'license_path', 'kind' => 'pdf'],
    ['table' => 'enterprises', 'col' => 'seal_image_path', 'kind' => 'auto'],
    ['table' => 'grades', 'col' => 'tp3_proof_url', 'kind' => 'pdf'],
    ['table' => 'enterprise_internships', 'col' => 'tp3_proof_url', 'kind' => 'pdf'],
];

foreach ($otherFileQueries as $q) {
    $tbl = $q['table'];
    $col = $q['col'];
    $kind = $q['kind'];
    $rows = $pdo->query("SELECT id, `{$col}` AS ref FROM `{$tbl}` WHERE `{$col}` IS NOT NULL AND `{$col}` <> '' ORDER BY id")->fetchAll();
    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $registerFileRef((string)$row['ref'], "{$tbl}#{$id}.{$col}", $kind);
    }
}

// 5. Audit users.avatar_url
$userRows = $pdo->query("SELECT id, username, avatar_url FROM users ORDER BY id")->fetchAll();
$avatarValidSvgCount = 0;
$avatarValidFileCount = 0;
foreach ($userRows as $u) {
    $uid = (int)$u['id'];
    $av = trim((string)($u['avatar_url'] ?? ''));
    if ($av === '') {
        continue;
    }
    if (strlen($av) > 512) {
        $violations[] = "users#{$uid}.avatar_url exceeds VARCHAR(512) limit (" . strlen($av) . " chars)";
    }
    if (str_starts_with($av, 'data:image/svg+xml;base64,')) {
        $b64 = substr($av, strlen('data:image/svg+xml;base64,'));
        $decoded = base64_decode($b64, true);
        if ($decoded === false || !str_contains($decoded, '<svg')) {
            $violations[] = "users#{$uid}.avatar_url invalid base64 SVG payload";
        } else {
            $avatarValidSvgCount++;
        }
    } elseif (!preg_match('~^https?://~i', $av)) {
        $res = $registerFileRef($av, "users#{$uid}.avatar_url", 'auto');
        if ($res !== null) {
            $avatarValidFileCount++;
        }
    }
}

// 6. Include all manifest entries in physical verification
$manifestVerifiedCount = 0;
foreach ($manifestEntries as $relPath => $meta) {
    [$resolvedRel, $absPath] = resolveArtifactPath($relPath, $storageRoot);
    if (!is_file($absPath)) {
        $violations[] = "artifacts_manifest.json entry missing on disk: '{$relPath}' -> '{$absPath}'";
        continue;
    }
    if (isset($meta['sha256'])) {
        $actualSha = hash_file('sha256', $absPath);
        if ($actualSha === false || strtolower($actualSha) !== strtolower((string)$meta['sha256'])) {
            $violations[] = "artifacts_manifest.json SHA-256 mismatch for '{$relPath}': expected {$meta['sha256']}, got {$actualSha}";
            continue;
        }
    }
    if (isset($meta['bytes'])) {
        $actualBytes = filesize($absPath);
        if ($actualBytes !== (int)$meta['bytes']) {
            $violations[] = "artifacts_manifest.json byte size mismatch for '{$relPath}': expected {$meta['bytes']}, got {$actualBytes}";
            continue;
        }
    }
    $manifestVerifiedCount++;

    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
    $kind = strtolower((string)($meta['kind'] ?? $ext));
    if ($kind === 'pdf' || $ext === 'pdf') {
        if (!isset($pdfFilesToAudit[$resolvedRel])) {
            $pdfFilesToAudit[$resolvedRel] = [
                'rel_path' => $resolvedRel,
                'abs_path' => $absPath,
                'pdf_type' => inferPdfType($resolvedRel, 'manifest', $pdfTypeByRel),
                'sources' => ['artifacts_manifest'],
            ];
        }
    } elseif ($kind === 'zip' || $ext === 'zip') {
        if (!isset($zipFilesToAudit[$resolvedRel])) {
            $zipFilesToAudit[$resolvedRel] = [
                'rel_path' => $resolvedRel,
                'abs_path' => $absPath,
                'sources' => ['artifacts_manifest'],
            ];
        }
    } elseif ($kind === 'png' || $ext === 'png') {
        if (!isset($pngFilesToAudit[$resolvedRel])) {
            $pngFilesToAudit[$resolvedRel] = [
                'rel_path' => $resolvedRel,
                'abs_path' => $absPath,
                'sources' => ['artifacts_manifest'],
            ];
        }
    }
}

// 7. Validate all physical PDF files with Smalot\PdfParser\Parser + Normalizer::FORM_C
$pdfThresholds = [
    'PDF-TYPE-01' => ['min_pages' => 3, 'min_chars' => 1800],
    'PDF-TYPE-02' => ['min_pages' => 2, 'min_chars' => 1300],
    'PDF-TYPE-03' => ['min_pages' => 6, 'min_chars' => 4200],
    'PDF-TYPE-04' => ['min_pages' => 4, 'min_chars' => 2600],
    'PDF-TYPE-05' => ['min_pages' => 1, 'min_chars' => 800],
];

$parser = new PdfParser();
$pdfTypeCounts = [
    'PDF-TYPE-01' => 0,
    'PDF-TYPE-02' => 0,
    'PDF-TYPE-03' => 0,
    'PDF-TYPE-04' => 0,
    'PDF-TYPE-05' => 0,
];
$corpusTokens = [];
$docMattrValues = [];
$docEntropyValues = [];
$docParaUniquenessValues = [];
$loremCount = 0;
$mojibakeCount = 0;
$pdfIndex = 0;

foreach ($pdfFilesToAudit as $relPath => $info) {
    $absPath = $info['abs_path'];
    $pType = $info['pdf_type'];
    if (!isset($pdfThresholds[$pType])) {
        $pType = 'PDF-TYPE-05';
    }
    $pdfTypeCounts[$pType]++;

    $rawBytes = @file_get_contents($absPath);
    if ($rawBytes === false || strlen($rawBytes) < 128) {
        $violations[] = "PDF '{$relPath}' unreadable or empty";
        continue;
    }
    if (!str_starts_with($rawBytes, '%PDF-1.')) {
        $violations[] = "PDF '{$relPath}' missing '%PDF-1.' magic header";
        continue;
    }
    if (!str_contains(substr($rawBytes, -128), '%%EOF')) {
        $violations[] = "PDF '{$relPath}' missing '%%EOF' trailer";
        continue;
    }

    try {
        $pdfObj = $parser->parseContent($rawBytes);
        $pageCount = count($pdfObj->getPages());
        $extractedText = $pdfObj->getText();
    } catch (Throwable $e) {
        $violations[] = "PDF '{$relPath}' failed Smalot\\PdfParser\\Parser: " . $e->getMessage();
        continue;
    }

    $nfcText = Normalizer::normalize($extractedText, Normalizer::FORM_C);
    if (!is_string($nfcText)) {
        $violations[] = "PDF '{$relPath}' failed Normalizer::FORM_C";
        continue;
    }

    if (!Normalizer::isNormalized($nfcText, Normalizer::FORM_C)) {
        $violations[] = "PDF '{$relPath}' text is not valid Unicode NFC";
    }

    $compactText = trim((string)preg_replace('/\s+/u', ' ', $nfcText));
    $nfcCharCount = mb_strlen($compactText, 'UTF-8');

    $minPages = $pdfThresholds[$pType]['min_pages'];
    $minChars = $pdfThresholds[$pType]['min_chars'];

    if ($pageCount < $minPages) {
        $violations[] = "PDF '{$relPath}' ({$pType}) has {$pageCount} pages, expected >= {$minPages}";
    }
    if ($nfcCharCount < $minChars) {
        $violations[] = "PDF '{$relPath}' ({$pType}) has {$nfcCharCount} NFC chars, expected >= {$minChars}";
    }

    if (stripos($nfcText, 'lorem ipsum') !== false) {
        $loremCount++;
        $violations[] = "PDF '{$relPath}' contains forbidden 'Lorem ipsum' placeholder text";
    }
    if (preg_match('/(Ã¡|Ã¢|Ã£|Ã¨|Ã©|Ãª|áº|á»|Æ°|Æ¡|\x{FFFD})/u', $nfcText)) {
        $mojibakeCount++;
        $violations[] = "PDF '{$relPath}' contains UTF-8 mojibake or replacement char";
    }

    // Paragraph uniqueness U_para check
    $paras = [];
    if (isset($pdfSectionsByRel[$relPath])) {
        foreach ($pdfSectionsByRel[$relPath] as $sec) {
            foreach (($sec['paragraphs'] ?? []) as $p) {
                $normP = trim((string)preg_replace('/\s+/u', ' ', (string)$p));
                if (mb_strlen($normP, 'UTF-8') >= 60) {
                    $paras[] = $normP;
                }
            }
        }
    } else {
        $rawBlocks = preg_split('/\n\s*\n/u', trim($nfcText)) ?: [];
        foreach ($rawBlocks as $blk) {
            $normP = trim((string)preg_replace('/\s+/u', ' ', $blk));
            if (mb_strlen($normP, 'UTF-8') >= 100) {
                $paras[] = $normP;
            }
        }
    }

    if (count($paras) > 0) {
        $uPara = count(array_unique($paras)) / count($paras);
        $docParaUniquenessValues[] = $uPara;
        if ($uPara < 1.0) {
            $violations[] = "PDF '{$relPath}' paragraph uniqueness U_para = " . round($uPara, 4) . " < 1.00";
        }
    } else {
        $docParaUniquenessValues[] = 1.0;
    }

    // Lexical diversity & Shannon entropy
    preg_match_all('/[\p{L}\p{N}_]+/u', mb_strtolower($nfcText, 'UTF-8'), $m);
    $tokens = $m[0] ?? [];
    if (count($tokens) > 0) {
        $docMattrValues[] = computeMattr($tokens, 100);
        $docEntropyValues[] = computeShannonEntropy($tokens);
        // Sample tokens into corpus-wide calculation (cap at 500,000 tokens for RAM safety)
        if (count($corpusTokens) < 500000) {
            foreach ($tokens as $tk) {
                $corpusTokens[] = $tk;
            }
        }
    }

    unset($pdfObj, $rawBytes, $extractedText, $nfcText, $tokens);
    $pdfIndex++;
    if ($pdfIndex % 200 === 0) {
        gc_collect_cycles();
    }
}

$corpusMattr100 = count($corpusTokens) > 0 ? computeMattr($corpusTokens, 100) : 0.0;
$corpusEntropy = count($corpusTokens) > 0 ? computeShannonEntropy($corpusTokens) : 0.0;
$meanDocMattr100 = count($docMattrValues) > 0 ? array_sum($docMattrValues) / count($docMattrValues) : 0.0;
$meanDocEntropy = count($docEntropyValues) > 0 ? array_sum($docEntropyValues) / count($docEntropyValues) : 0.0;
$minParaUniqueness = count($docParaUniquenessValues) > 0 ? min($docParaUniquenessValues) : 1.0;

if (count($pdfFilesToAudit) > 0) {
    $effectiveMattr = max($corpusMattr100, $meanDocMattr100);
    $effectiveEntropy = max($corpusEntropy, $meanDocEntropy);
    if ($effectiveMattr < 0.52) {
        $violations[] = "PDF corpus MATTR_100 (" . round($effectiveMattr, 4) . ") < 0.52 threshold";
    }
    if ($effectiveEntropy < 6.0) {
        $violations[] = "PDF corpus Shannon entropy H(D) (" . round($effectiveEntropy, 4) . ") < 6.0 bits/word threshold";
    }
}

// 8. Validate all physical ZIP archives with ZipSubmissionValidator
$zipValidator = new ZipSubmissionValidator();
$zipPassedCount = 0;
$forbiddenCodeExtCount = 0;

foreach ($zipFilesToAudit as $relPath => $info) {
    $absPath = $info['abs_path'];
    $res = $zipValidator->validate($absPath);
    if (!$res->isSuccess()) {
        $violations[] = "ZIP '{$relPath}' failed ZipSubmissionValidator: " . $res->getError();
        continue;
    }

    $za = new ZipArchive();
    if ($za->open($absPath) !== true) {
        $violations[] = "ZIP '{$relPath}' could not be opened by ZipArchive";
        continue;
    }
    for ($i = 0; $i < $za->numFiles; $i++) {
        $st = $za->statIndex($i);
        if (!$st) {
            continue;
        }
        $entryName = (string)$st['name'];
        $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
        if (in_array($ext, ['java', 'cs', 'exe', 'dll', 'so'], true)) {
            $forbiddenCodeExtCount++;
            $violations[] = "ZIP '{$relPath}' contains forbidden entry extension '.{$ext}' ({$entryName})";
        }
    }
    $za->close();
    $zipPassedCount++;
}

// 9. Validate PNG files magic header
$pngPassedCount = 0;
foreach ($pngFilesToAudit as $relPath => $info) {
    $absPath = $info['abs_path'];
    $hdr = @file_get_contents($absPath, false, null, 0, 8);
    if ($hdr !== "\x89PNG\r\n\x1a\n") {
        $violations[] = "PNG '{$relPath}' invalid PNG magic header";
    } else {
        $pngPassedCount++;
    }
}

$status = count($violations) === 0 ? 'PASS' : 'FAIL';

$report = [
    'status' => $status,
    'gate' => 'GATE-04',
    'database' => $dbName,
    'storage_root' => $storageRoot,
    'metrics' => [
        'pdfs_audited' => count($pdfFilesToAudit),
        'pdfs_by_type' => $pdfTypeCounts,
        'zips_audited' => count($zipFilesToAudit),
        'zips_passed_validator' => $zipPassedCount,
        'forbidden_java_cs_entries' => $forbiddenCodeExtCount,
        'pngs_audited' => count($pngFilesToAudit),
        'pngs_passed' => $pngPassedCount,
        'manifest_entries_verified' => $manifestVerifiedCount,
        'registrations_with_outline_pdf' => $outlineCount,
        'policy_b_weekly_reports' => [
            'total_rows' => $weeklyTotal,
            'checkpoint_pdf_rows' => $weeklyWithPdf,
            'logbook_text_only_rows' => $weeklyTotal - $weeklyWithPdf,
            'missing_pdf_count' => $weeklyMissingPdf,
        ],
        'policy_b_enterprise_weekly_reports' => [
            'total_rows' => $entWeeklyTotal,
            'checkpoint_pdf_rows' => $entWeeklyWithPdf,
            'logbook_text_only_rows' => $entWeeklyTotal - $entWeeklyWithPdf,
            'missing_pdf_count' => $entWeeklyMissingPdf,
        ],
        'avatars' => [
            'valid_svg_data_uri_count' => $avatarValidSvgCount,
            'valid_file_avatar_count' => $avatarValidFileCount,
        ],
        'information_theory' => [
            'min_paragraph_uniqueness_u_para' => round($minParaUniqueness, 4),
            'corpus_mattr_100' => round($corpusMattr100, 4),
            'mean_doc_mattr_100' => round($meanDocMattr100, 4),
            'corpus_shannon_entropy_bits' => round($corpusEntropy, 4),
            'mean_doc_shannon_entropy_bits' => round($meanDocEntropy, 4),
            'lorem_ipsum_occurrences' => $loremCount,
            'mojibake_occurrences' => $mojibakeCount,
        ],
    ],
    'violations_count' => count($violations),
    'violations' => array_slice($violations, 0, 50),
];

$jsonOut = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";

if ($args['out'] !== '') {
    $outDir = dirname($args['out']);
    if (!is_dir($outDir)) {
        @mkdir($outDir, 0775, true);
    }
    file_put_contents($args['out'], $jsonOut);
    @chmod($args['out'], 0666);
}

echo $jsonOut;
exit($status === 'PASS' ? 0 : 1);
