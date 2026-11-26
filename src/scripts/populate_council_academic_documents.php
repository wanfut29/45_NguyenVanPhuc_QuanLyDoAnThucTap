<?php

declare(strict_types=1);

require_once __DIR__ . '/cli_guard.php';
require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Academic\Application\AcademicDocumentWorkflow;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentPolicy;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentTemplateCatalog as Catalog;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicDocumentRepository;
use SmartThesis\Modules\Academic\Presentation\AcademicDocumentBridge;
use SmartThesis\Modules\Academic\Presentation\AcademicDocumentRenderer;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$keyringPath = '/twin-storage/academic_keyring.json';
if (!is_file($keyringPath) || !is_readable($keyringPath)) {
    fwrite(STDERR, "Missing keyring at {$keyringPath}\n");
    exit(1);
}

putenv('ACADEMIC_DOCUMENT_SIGNING_KEYRING=' . $keyringPath);
$_ENV['ACADEMIC_DOCUMENT_SIGNING_KEYRING'] = $keyringPath;

$pdo = DatabaseConnection::getInstance()->getPdo();
$canonicalizer = new Rfc8785Canonicalizer();
$pdfParser = new \Smalot\PdfParser\Parser();

// 1. Expand keyring cleanly while preserving all existing keys
$ring = json_decode((string)file_get_contents($keyringPath), true, 64, JSON_THROW_ON_ERROR);
$allTemplates = array_keys(Catalog::all());
$allSlots = ['delegated', 'student', 'supervisor', 'examiner', 'assessor', 'chair', 'secretary', 'enterprise'];
$targetRegs = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18];
$targetRounds = [1, 2, 3];

$staffAndLecturers = [2, 3, 4, 6, 7, 8, 9, 10, 11, 12, 13, 14];
$studentsAndEnterprises = [18, 20, 25, 27, 29, 31, 33, 35, 36, 41, 62];
$ringChanged = false;

foreach (array_merge($staffAndLecturers, $studentsAndEnterprises) as $aid) {
    $kStr = (string)$aid;
    if (!isset($ring['keys'][$kStr])) {
        $kp = sodium_crypto_sign_keypair();
        $ring['keys'][$kStr] = [
            'classification' => 'OPERATOR_CONFIGURED_APPLICATION_KEY',
            'delegation_reference' => 'CTUT-CNTT-DEMO-DELEGATION-2026',
            'private_hex' => bin2hex(sodium_crypto_sign_secretkey($kp)),
            'public_hex' => bin2hex(sodium_crypto_sign_publickey($kp)),
            'allowed_templates' => $allTemplates,
            'allowed_slots' => $allSlots,
            'scopes' => [
                'round_id' => $targetRounds,
                'registration_id' => $targetRegs,
            ],
        ];
        $ringChanged = true;
    } else {
        foreach ($targetRounds as $rid) {
            if (!in_array($rid, $ring['keys'][$kStr]['scopes']['round_id'] ?? [], true)) {
                $ring['keys'][$kStr]['scopes']['round_id'][] = $rid;
                $ringChanged = true;
            }
        }
        foreach ($targetRegs as $regId) {
            if (!in_array($regId, $ring['keys'][$kStr]['scopes']['registration_id'] ?? [], true)) {
                $ring['keys'][$kStr]['scopes']['registration_id'][] = $regId;
                $ringChanged = true;
            }
        }
        foreach ($allTemplates as $tplCode) {
            if (!in_array($tplCode, $ring['keys'][$kStr]['allowed_templates'] ?? [], true)) {
                $ring['keys'][$kStr]['allowed_templates'][] = $tplCode;
                $ringChanged = true;
            }
        }
        foreach ($allSlots as $sl) {
            if (!in_array($sl, $ring['keys'][$kStr]['allowed_slots'] ?? [], true)) {
                $ring['keys'][$kStr]['allowed_slots'][] = $sl;
                $ringChanged = true;
            }
        }
    }
}

if ($ringChanged) {
    file_put_contents($keyringPath, json_encode($ring, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
    @chmod($keyringPath, 0600);
    @chown($keyringPath, 'www-data');
    @chgrp($keyringPath, 'www-data');
}

$wf = AcademicDocumentBridge::workflow();
$deanId = 3;
$secretaryId = 4;

// 2. Re-render & re-sign existing documents so frozen PDFs match Vietnamese templates and BM25 timestamps are coherent
$existingStmt = $pdo->query("SELECT id, content FROM documents WHERE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(content), content, '{}'), '$.schema')) = '" . AcademicDocumentPolicy::SCHEMA . "' ORDER BY id");
$refreshedCount = 0;
foreach ($existingStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $docId = (int)$row['id'];
    $doc = json_decode((string)$row['content'], true, 128, JSON_THROW_ON_ERROR);
    $tplCode = (string)($doc['payload']['template']['code'] ?? '');
    if (!in_array($tplCode, ['BM12', 'BM14', 'BM15', 'BM16', 'BM18', 'BM21', 'BM25'], true)) {
        continue;
    }
    if (($doc['status'] ?? '') !== 'SIGNED_APP_DOCUMENT' || empty($doc['frozen']) || empty($doc['signatures'])) {
        continue;
    }
    $payloadMutated = false;
    if ($tplCode === 'BM25') {
        $pres = (string)($doc['payload']['fields']['presentation'] ?? '');
        $fixedPres = str_replace(['.. Tóm tắt', '. . Tóm tắt'], '. Tóm tắt', $pres);
        if ($fixedPres !== $pres) {
            $doc['payload']['fields']['presentation'] = $fixedPres;
            $payloadMutated = true;
        }
        $openStr = (string)($doc['payload']['fields']['opening_time'] ?? '');
        $closeStr = (string)($doc['payload']['fields']['closing_time'] ?? '');
        if (preg_match('/^(\d{2}:\d{2}) ngày (\d{2}\/\d{2}\/\d{4}) tại ([^\(]+)/u', $openStr, $om)) {
            $openDt = DateTimeImmutable::createFromFormat('d/m/Y H:i', $om[2] . ' ' . $om[1]);
            if ($openDt !== false && (str_contains($closeStr, '. ngày') || str_starts_with($closeStr, '11 giờ 15 phút'))) {
                $closeDt = $openDt->modify('+45 minutes');
                $locTrim = trim($om[3]);
                $newClose = sprintf('%s giờ %s phút ngày %s tại %s.', $closeDt->format('H'), $closeDt->format('i'), $om[2], $locTrim);
                if ($newClose !== $closeStr) {
                    $doc['payload']['fields']['closing_time'] = $newClose;
                    $payloadMutated = true;
                }
            }
        }
    }
    $newPayloadHash = hash('sha256', $canonicalizer->canonicalize($doc['payload']));
    $existingPdfBytes = base64_decode((string)($doc['frozen']['pdf_base64'] ?? ''), true);
    $needsPdfRefresh = $payloadMutated
        || !is_string($existingPdfBytes)
        || !str_starts_with($existingPdfBytes, '%PDF-')
        || !hash_equals((string)$doc['frozen']['payload_hash'], $newPayloadHash)
        || !hash_equals((string)$doc['frozen']['pdf_hash'], hash('sha256', $existingPdfBytes));
    if (!$needsPdfRefresh) {
        try {
            $parsedText = $pdfParser->parseContent($existingPdfBytes)->getText();
            if (preg_match('/\b(approved|pending|submitted|in_progress|completed|rejected|cancelled|revision_required|scheduled|ongoing)\b/i', $parsedText)) {
                $needsPdfRefresh = true;
            }
        } catch (\Throwable) {
            $needsPdfRefresh = true;
        }
    }
    if (!$needsPdfRefresh) {
        continue;
    }
    $newPdf = AcademicDocumentRenderer::pdf($doc);
    $newPdfHash = hash('sha256', $newPdf);
    $doc['frozen']['pdf_hash'] = $newPdfHash;
    $doc['frozen']['pdf_base64'] = base64_encode($newPdf);
    $doc['frozen']['payload_hash'] = $newPayloadHash;

    $newSigs = [];
    foreach ($doc['signatures'] as $sig) {
        $assertion = $sig['assertion'];
        $assertion['pdf_hash'] = $newPdfHash;
        $assertion['payload_hash'] = $newPayloadHash;
        $keyInfo = AcademicDocumentBridge::signer(
            (int)$assertion['actor_id'],
            $tplCode,
            $doc['payload']['scope'],
            (string)$sig['slot']
        );
        $canonical = $canonicalizer->canonicalize($assertion);
        $signature = $keyInfo['signer']->sign($canonical);
        $newSigs[] = [
            'assertion' => $assertion,
            'slot' => $sig['slot'],
            'public_key' => $keyInfo['signer']->getPublicKey(),
            'signature' => $signature,
            'algorithm' => 'Ed25519',
        ];
    }
    $doc['signatures'] = $newSigs;
    $upd = $pdo->prepare('UPDATE documents SET content = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
    $upd->execute([json_encode($doc, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $docId]);
    $refreshedCount++;
}

// 3. Ensure round-level documents exist for Round 1 and Round 3
$roundTemplates = [
    1 => [
        'semester_label' => 'HK1 năm học 2025-2026',
        'BM12' => [
            'creator' => $deanId,
            'signer' => $deanId,
            'fields' => [
                'decision_reference' => 'Quyết định số 064/QĐ-ĐHKTCN-CNTT ngày 10/01/2026 của Khoa Công nghệ thông tin về việc xét duyệt danh mục đề tài ĐATN/KLTN và chuyên đề TTTN đợt HK1 năm học 2025-2026 (bao gồm các đề tài bảo vệ tại Hội đồng Tiểu ban 01).',
            ],
        ],
        'BM14' => [
            'creator' => $secretaryId,
            'signer' => $deanId,
            'fields' => [
                'decision_reference' => 'Thông báo số 072/TB-CNTT ngày 14/01/2026 của Khoa Công nghệ thông tin xác nhận danh sách sinh viên đủ điều kiện học vụ thực hiện ĐATN/KLTN và TTTN đợt HK1 năm học 2025-2026.',
            ],
        ],
        'BM15' => [
            'creator' => $secretaryId,
            'signer' => $secretaryId,
            'fields' => [
                'notes' => 'Danh sách tổng hợp sinh viên Khoa Công nghệ thông tin đăng ký đề tài chính thức đợt HK1 năm học 2025-2026 trên hệ thống Smart-Thesis (đã đối soát học phần tiên quyết và định mức hướng dẫn giảng viên).',
            ],
        ],
        'BM16' => [
            'creator' => $deanId,
            'signer' => $deanId,
            'fields' => [
                'decision_reference' => 'Quyết định số 085/QĐ-ĐHKTCN-CNTT ngày 20/01/2026 về việc giao đề tài chính thức và phân công cán bộ hướng dẫn ĐATN/KLTN, TTTN đợt HK1 năm học 2025-2026.',
            ],
        ],
        'BM21' => [
            'creator' => $deanId,
            'signer' => $deanId,
            'fields' => [
                'decision_reference' => 'Quyết định số 215/QĐ-ĐHKTCN-CNTT ngày 10/09/2026 về việc thành lập Ban chấm ĐATN/KLTN và phân công phản biện TTTN đợt HK1 (2025-2026) — Hội đồng Bảo vệ Khóa luận CNTT - Tiểu ban 01 (họp ngày 28/09/2026 tại cụm phòng CNTT-P201..P205).',
            ],
        ],
    ],
    3 => [
        'semester_label' => 'HK1 năm học 2026-2027',
        'BM12' => [
            'creator' => $deanId,
            'signer' => $deanId,
            'fields' => [
                'decision_reference' => 'Quyết định số 312/QĐ-ĐHKTCN-CNTT ngày 05/08/2026 của Khoa Công nghệ thông tin về việc xét duyệt danh mục đề tài ĐATN/KLTN và chuyên đề TTTN đợt HK1 năm học 2026-2027 (bao gồm các đề tài bảo vệ tại Hội đồng Tiểu ban 03).',
            ],
        ],
        'BM14' => [
            'creator' => $secretaryId,
            'signer' => $deanId,
            'fields' => [
                'decision_reference' => 'Thông báo số 318/TB-CNTT ngày 10/08/2026 của Khoa Công nghệ thông tin xác nhận danh sách sinh viên đủ điều kiện học vụ thực hiện ĐATN/KLTN và TTTN đợt HK1 năm học 2026-2027.',
            ],
        ],
        'BM15' => [
            'creator' => $secretaryId,
            'signer' => $secretaryId,
            'fields' => [
                'notes' => 'Danh sách tổng hợp sinh viên Khoa Công nghệ thông tin đăng ký đề tài chính thức đợt HK1 năm học 2026-2027 trên hệ thống Smart-Thesis (bao gồm các hồ sơ đã hoàn thành bảo vệ Tiểu ban 03 và các hồ sơ đã duyệt đề cương).',
            ],
        ],
        'BM16' => [
            'creator' => $deanId,
            'signer' => $deanId,
            'fields' => [
                'decision_reference' => 'Quyết định số 325/QĐ-ĐHKTCN-CNTT ngày 18/08/2026 về việc giao đề tài chính thức và phân công cán bộ hướng dẫn ĐATN/KLTN, TTTN đợt HK1 năm học 2026-2027.',
            ],
        ],
        'BM21' => [
            'creator' => $deanId,
            'signer' => $deanId,
            'fields' => [
                'decision_reference' => 'Quyết định số 356/QĐ-ĐHKTCN-CNTT ngày 18/09/2026 về việc thành lập Ban chấm ĐATN/KLTN và phân công phản biện TTTN đợt HK1 (2026-2027) — Hội đồng Bảo vệ Khóa luận CNTT - Tiểu ban 03 (họp ngày 28/09/2026 tại cụm phòng CNTT-P201..P205).',
            ],
        ],
    ],
];

$createdRoundDocs = 0;
foreach ($roundTemplates as $roundId => $tplMap) {
    $existingRound = $wf->listing($deanId, ['round_id' => $roundId]);
    $existingCodes = [];
    foreach ($existingRound as $d) {
        if (($d['app_status'] ?? '') === 'SIGNED_APP_DOCUMENT') {
            $existingCodes[(string)$d['template_code']] = (int)$d['id'];
        }
    }
    foreach (['BM12', 'BM14', 'BM15', 'BM16', 'BM21'] as $code) {
        if (isset($existingCodes[$code])) {
            continue;
        }
        $spec = $tplMap[$code];
        $reqCreate = hash('sha256', "council-round-{$roundId}-create-{$code}-v1");
        $doc = $wf->create($spec['creator'], $code, ['round_id' => $roundId], $spec['fields'], $reqCreate);
        $reqSign = hash('sha256', "council-round-{$roundId}-sign-{$code}-delegated-v1");
        $wf->sign($spec['signer'], (int)$doc['id'], (int)$doc['revision'], 'delegated', $reqSign);
        $createdRoundDocs++;
    }
}

// 4. Populate full signed documents for Council 1 (5 regs) and Council 3 (4 regs)
$councilRegsSql = "
    SELECT r.id AS reg_id, r.round_id, r.student_id, r.lecturer_id AS supervisor_id,
           u.username AS student_code, u.full_name AS student_name, u.class_name, u.department,
           sup.full_name AS supervisor_name,
           t.title AS topic_title, t.type AS track,
           d.id AS defense_id, d.council_id, d.defense_date, d.location, dc.council_name,
           g.tp1_score, g.tp2_score, g.tp3_score, g.tp4_score, g.supervisor_score, g.examiner_score, g.council_score, g.final_score
    FROM defenses d
    JOIN defense_councils dc ON dc.id = d.council_id
    JOIN registrations r ON r.id = d.registration_id
    JOIN users u ON u.id = r.student_id
    JOIN users sup ON sup.id = r.lecturer_id
    JOIN topics t ON t.id = r.topic_id
    JOIN grades g ON g.registration_id = r.id
    WHERE d.deleted_at IS NULL AND d.council_id IN (1, 3)
    ORDER BY d.council_id ASC, r.id ASC
";
$councilRegs = $pdo->query($councilRegsSql)->fetchAll(PDO::FETCH_ASSOC);

$createdRegDocs = 0;

foreach ($councilRegs as $row) {
    $regId = (int)$row['reg_id'];
    $roundId = (int)$row['round_id'];
    $councilId = (int)$row['council_id'];
    $studentId = (int)$row['student_id'];
    $supervisorId = (int)$row['supervisor_id'];
    $track = (string)$row['track'];
    $studentName = (string)$row['student_name'];
    $studentCode = (string)$row['student_code'];
    $supervisorName = (string)$row['supervisor_name'];
    $topicTitle = (string)$row['topic_title'];
    $councilName = (string)$row['council_name'];
    $location = (string)($row['location'] ?: 'Phòng Hội đồng CNTT');
    $defenseDateStr = !empty($row['defense_date']) ? date('d/m/Y', strtotime((string)$row['defense_date'])) : '28/09/2026';
    $defenseTimeStr = !empty($row['defense_date']) ? date('H:i', strtotime((string)$row['defense_date'])) : '08:00';
    $semLabel = $roundId === 1 ? 'HK1 (2025-2026)' : 'HK1 (2026-2027)';
    $decisionRef = $councilId === 1 ? '215/QĐ-ĐHKTCN-CNTT' : '356/QĐ-ĐHKTCN-CNTT';
    $subPanelLabel = $councilId === 1 ? 'Tiểu ban 01' : 'Tiểu ban 03';

    $ctx = $wf->context($deanId, ['registration_id' => $regId]);
    $slots = $ctx['slots'];

    // Fetch assessor and minutes records from academic_assessment_records
    $aarRows = $pdo->prepare("SELECT actor_id, kind, assessor_role, content FROM academic_assessment_records WHERE registration_id = ? ORDER BY id DESC");
    $aarRows->execute([$regId]);
    $assessors = [];
    $minutesContent = null;
    foreach ($aarRows->fetchAll(PDO::FETCH_ASSOC) as $aar) {
        $decodedAar = json_decode((string)$aar['content'], true) ?: [];
        if ($aar['kind'] === 'ASSESSOR' && !isset($assessors[(string)$aar['assessor_role']])) {
            $assessors[(string)$aar['assessor_role']] = [
                'actor_id' => (int)$aar['actor_id'],
                'score' => $decodedAar['score'] ?? null,
                'content' => $decodedAar,
            ];
        } elseif ($aar['kind'] === 'MINUTES' && $minutesContent === null) {
            $minutesContent = $decodedAar;
        }
    }

    // Fetch member display names
    $memberNamesStmt = $pdo->prepare("SELECT m.council_role, m.lecturer_id, u.full_name FROM defense_council_members m JOIN users u ON u.id = m.lecturer_id WHERE m.defense_id = ?");
    $memberNamesStmt->execute([(int)$row['defense_id']]);
    $memberNames = [];
    foreach ($memberNamesStmt->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
        $memberNames[(string)$mRow['council_role']] = (string)$mRow['full_name'];
    }
    $chairName = $memberNames['Chủ tịch'] ?? '';
    $secretaryName = $memberNames['Thư ký'] ?? '';
    $examinerName = $memberNames['Phản biện'] ?? '';

    // Fetch weekly report max week
    $wrStmt = $pdo->prepare("SELECT COUNT(*) FROM weekly_reports WHERE registration_id = ?");
    $wrStmt->execute([$regId]);
    $wrCount = max(1, (int)$wrStmt->fetchColumn());

    $existingList = $wf->listing($deanId, ['registration_id' => $regId]);
    $existingByCode = [];
    $existingBm24Actors = [];
    foreach ($existingList as $ed) {
        if (($ed['app_status'] ?? '') !== 'SIGNED_APP_DOCUMENT') {
            continue;
        }
        $code = (string)$ed['template_code'];
        if ($code === 'BM24') {
            $fullDoc = $wf->view($deanId, (int)$ed['id']);
            $existingBm24Actors[] = (int)($fullDoc['payload']['created_by'] ?? 0);
        } else {
            $existingByCode[$code] = (int)$ed['id'];
        }
    }

    $supAar = $assessors['supervisor']['content'] ?? [];
    $supFields = $supAar['form_fields'] ?? [];
    $examAar = $assessors['examiner']['content'] ?? [];
    $examFields = $examAar['form_fields'] ?? [];

    $forms = [];

    // Common BM18
    $forms['BM18'] = [
        'key' => 'BM18',
        'creator' => $studentId,
        'signers' => [
            ['slot' => 'student', 'actor' => $studentId],
            ['slot' => 'supervisor', 'actor' => $supervisorId],
        ],
        'fields' => [
            'reporting_period' => sprintf('Tổng kết tiến độ toàn đợt %s (Tuần 01 – Tuần %02d)', $semLabel, $wrCount),
            'completed_work' => sprintf('Hoàn thành 100%% nội dung đề cương được duyệt của đề tài "%s": phân tích yêu cầu nghiệp vụ, thiết kế kiến trúc và cơ sở dữ liệu chuẩn hóa, cài đặt mã nguồn thực nghiệm, kiểm thử tích hợp và hoàn thiện quyển thuyết minh.', $topicTitle),
            'remaining_work' => sprintf('Đã hoàn tất toàn bộ hạng mục cốt lõi và nộp gói hồ sơ cuối kỳ (.zip/.pdf) đúng thời hạn trước phiên họp Hội đồng %s.', $subPanelLabel),
            'next_plan' => sprintf('Chuẩn bị bài báo cáo tóm tắt (15 phút) và kịch bản demo trực tiếp phục vụ buổi bảo vệ ngày %s tại %s.', $defenseDateStr, $location),
        ],
    ];

    // Common BM22
    $supRemark = trim((string)($supAar['remark'] ?? 'Sinh viên chủ động nghiên cứu, hoàn thành tốt quyển báo cáo và sản phẩm thực nghiệm.'));
    $forms['BM22'] = [
        'key' => 'BM22',
        'creator' => $supervisorId,
        'signers' => [['slot' => 'supervisor', 'actor' => $supervisorId]],
        'fields' => [
            'presentation' => (string)($supFields['appearance'] ?? 'Thuyết minh trình bày rõ ràng, mạch lạc, tuân thủ đúng quy định thể thức văn bản học thuật của Trường Đại học Kỹ thuật - Công nghệ Cần Thơ.'),
            'drawings' => (string)($supFields['drawings'] ?? 'Hệ thống sơ đồ Use Case, Activity, Sequence và lược đồ ERD thống nhất với mã nguồn thực tế.'),
            'achievements' => sprintf('Sinh viên %s (%s) hoàn thành đầy đủ mục tiêu đề cương đề tài "%s". %s', $studentName, $studentCode, $topicTitle, (string)($supFields['achieved'] ?? $supRemark)),
            'limitations' => (string)($supFields['limitations'] ?? 'Có thể mở rộng thêm quy mô kịch bản kiểm thử tải đồng thời khi triển khai thực tế.'),
            'attitude' => sprintf('Chấp hành nghiêm túc kế hoạch báo cáo %02d/%02d tuần với CBHD (%s), chủ động nghiên cứu và trung thực trong số liệu thực nghiệm.', $wrCount, $wrCount, $supervisorName),
            'conclusion' => (string)($supFields['conclusion'] ?? sprintf('Đề tài đáp ứng đầy đủ yêu cầu học thuật của Khoa Công nghệ thông tin; thống nhất đề nghị cho phép sinh viên %s (%s) bảo vệ trước %s (Điểm CBHD: %.2f/10).', $studentName, $studentCode, $councilName, (float)$row['supervisor_score'])),
        ],
    ];

    if ($track === 'internship') {
        $eiStmt = $pdo->prepare("
            SELECT ei.id, ei.enterprise_id, ei.start_date, ei.end_date, e.name AS enterprise_name,
                   (SELECT em.account_id FROM enterprise_memberships em WHERE em.enterprise_id = ei.enterprise_id AND em.status = 'active' ORDER BY em.id LIMIT 1) AS ent_account_id
            FROM enterprise_internships ei
            JOIN enterprises e ON e.id = ei.enterprise_id
            WHERE ei.registration_id = ? AND ei.student_id = ?
            LIMIT 1
        ");
        $eiStmt->execute([$regId, $studentId]);
        $ei = $eiStmt->fetch(PDO::FETCH_ASSOC);
        if (!$ei) {
            throw new RuntimeException("Missing enterprise_internship for reg {$regId}");
        }
        $entActorId = (int)$ei['ent_account_id'];
        $entName = (string)$ei['enterprise_name'];
        $entStart = (string)($ei['start_date'] ?: '2026-07-01');
        $entEnd = (string)($ei['end_date'] ?: '2026-10-05');

        $eeStmt = $pdo->prepare("SELECT * FROM enterprise_evaluations WHERE internship_id = ? LIMIT 1");
        $eeStmt->execute([(int)$ei['id']]);
        $ee = $eeStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $forms['BM11'] = [
            'key' => 'BM11',
            'creator' => $secretaryId,
            'signers' => [['slot' => 'delegated', 'actor' => $deanId]],
            'fields' => [
                'purpose' => sprintf('Liên hệ tiếp nhận thực tập tốt nghiệp đợt %s và thu thập số liệu thực tế phục vụ chuyên đề "%s" của sinh viên %s (%s).', $semLabel, $topicTitle, $studentName, $studentCode),
                'recipient' => sprintf('Ban Giám đốc & Phòng Kỹ thuật — %s', $entName),
                'valid_until' => sprintf('Từ ngày %s đến ngày %s (theo kế hoạch đào tạo đợt %s).', $entStart, $entEnd, $semLabel),
            ],
        ];

        $forms['BM23B'] = [
            'key' => 'BM23B',
            'creator' => (int)$slots['examiner'],
            'signers' => [['slot' => 'examiner', 'actor' => (int)$slots['examiner']]],
            'fields' => [
                'presentation' => (string)($examFields['appearance'] ?? sprintf('Báo cáo thực tập tốt nghiệp của sinh viên %s (%s) trình bày đúng mẫu quy định CTUT, có nhật ký công việc tuần và xác nhận đầy đủ từ %s.', $studentName, $studentCode, $entName)),
                'content_review' => sprintf('Nội dung chuyên đề "%s" bám sát quy trình thực tế tại doanh nghiệp. %s', $topicTitle, (string)($examAar['remark'] ?? ($examFields['achieved'] ?? ''))),
                'limitations' => (string)($examFields['limitations'] ?? 'Có thể bổ sung thêm biểu đồ đối sánh hiệu năng trước và sau tối ưu tại đơn vị tiếp nhận.'),
                'conclusion' => (string)($examFields['conclusion'] ?? sprintf('Hồ sơ thực tập tốt nghiệp hợp lệ, đạt yêu cầu đánh giá tại %s ngày %s (Điểm phản biện: %.2f/10).', $subPanelLabel, $defenseDateStr, (float)$row['examiner_score'])),
            ],
        ];

        $bm26aFields = [
            'attendance' => sprintf('Sinh viên đi thực tập đầy đủ các buổi theo lịch phân công từ %s đến %s, tuân thủ nghiêm giờ giấc làm việc của đơn vị (vắng 00 buổi không phép).', $entStart, $entEnd),
            'attitude' => 'Chấp hành tốt nội quy bảo mật thông tin dự án, tác phong chuyên nghiệp, cầu thị và lễ phép với cán bộ hướng dẫn tại doanh nghiệp.',
            'soft_skills' => 'Phối hợp làm việc nhóm hiệu quả theo mô hình Agile/Scrum, chủ động báo cáo tiến độ và trao đổi giải pháp kỹ thuật rõ ràng.',
            'professional_knowledge' => 'Nắm vững kiến thức nền tảng Công nghệ thông tin, tiếp cận nhanh quy trình kiểm soát mã nguồn, kiểm thử và triển khai ứng dụng thực tế.',
            'comment' => (string)($ee['comment'] ?? sprintf('Sinh viên %s (%s) hoàn thành tốt nhiệm vụ thực tập theo quy trình tại %s (Điểm đơn vị đề xuất: %.2f/10).', $studentName, $studentCode, $entName, (float)($ee['total_score'] ?? $row['tp1_score']))),
        ];
        for ($cIdx = 1; $cIdx <= 13; $cIdx++) {
            $rawCrit = (float)($ee['criteria_' . $cIdx] ?? 9.0);
            $bm26aFields['criterion_' . $cIdx] = $rawCrit >= 8.5 ? 'GIOI' : ($rawCrit >= 7.0 ? 'KHA' : ($rawCrit >= 4.0 ? 'TRUNG_BINH' : 'KEM'));
        }

        $forms['BM26A'] = [
            'key' => 'BM26A',
            'creator' => $entActorId,
            'signers' => [['slot' => 'enterprise', 'actor' => $entActorId]],
            'fields' => $bm26aFields,
        ];

        $forms['BM26B'] = [
            'key' => 'BM26B',
            'creator' => $secretaryId,
            'signers' => [['slot' => 'delegated', 'actor' => $deanId]],
            'fields' => [
                'source_evaluation' => sprintf('Phiếu đánh giá thực tập 13 tiêu chí (BM 2.6a) do đại diện %s ký xác nhận điện tử cho sinh viên %s (%s), điểm TP1 = %.2f/10.', $entName, $studentName, $studentCode, (float)$row['tp1_score']),
                'conversion_basis' => sprintf('Áp dụng quy tắc quy đổi điểm đánh giá của cơ quan/doanh nghiệp theo Quyết định số 369/QĐ-ĐHKTCN (03/04/2025) đối với học phần Thực tập tốt nghiệp (tỷ trọng 20%% TP1 trong công thức CT2; điểm tổng kết chốt sổ = %.2f/10).', (float)$row['final_score']),
                'conversion_review' => sprintf('Đã đối soát hợp lệ chữ ký xác nhận của đơn vị tiếp nhận, nhật ký thực tập tuần và phạm vi thời gian thực tập; đủ căn cứ đưa vào tổng hợp kết quả tại %s.', $subPanelLabel),
            ],
        ];
    } else {
        // Thesis: BM23A, BM24 (x3), BM25
        $forms['BM23A'] = [
            'key' => 'BM23A',
            'creator' => (int)$slots['examiner'],
            'signers' => [['slot' => 'examiner', 'actor' => (int)$slots['examiner']]],
            'fields' => [
                'presentation' => (string)($examFields['appearance'] ?? 'Bố cục thuyết minh khóa luận hợp lý gồm đầy đủ mở đầu, cơ sở lý thuyết, phân tích thiết kế, thực nghiệm và kết luận; danh mục tài liệu tham khảo trích dẫn nghiêm túc.'),
                'drawings' => (string)($examFields['drawings'] ?? 'Các sơ đồ thiết kế hệ thống và lược đồ CSDL rõ nét, phản ánh chính xác luồng xử lý của ứng dụng.'),
                'content_review' => sprintf('Đề tài "%s" giải quyết tốt bài toán đặt ra, có kiểm chứng thực nghiệm rõ ràng. %s', $topicTitle, (string)($examAar['remark'] ?? ($examFields['achieved'] ?? ''))),
                'limitations' => (string)($examFields['limitations'] ?? 'Phần phân tích một số kịch bản biên có thể trình bày chi tiết hơn trong bản lưu chiểu.'),
                'questions' => implode("\n", array_filter([
                    isset($examFields['question1']) ? '1. ' . $examFields['question1'] : '1. Trình bày cơ chế bảo đảm toàn vẹn giao dịch và an toàn dữ liệu trong mô-đun trung tâm của đề tài?',
                    isset($examFields['question2']) ? '2. ' . $examFields['question2'] : '2. Phân tích phương án kiểm chứng tính đúng đắn và giới hạn mở rộng của giải pháp đề xuất?',
                ])),
                'conclusion' => (string)($examFields['conclusion'] ?? sprintf('Khóa luận đạt yêu cầu bảo vệ chính thức trước %s ngày %s (Điểm phản biện: %.2f/10).', $councilName, $defenseDateStr, (float)$row['examiner_score'])),
            ],
        ];

        foreach (['chair' => 'Trưởng ban chấm', 'examiner' => 'Cán bộ phản biện', 'secretary' => 'Thư ký ban chấm'] as $roleKey => $roleTitleVi) {
            $memberId = (int)$slots[$roleKey];
            if (in_array($memberId, $existingBm24Actors, true)) {
                continue;
            }
            $mAar = $assessors[$roleKey]['content'] ?? [];
            $mFields = $mAar['form_fields'] ?? [];
            $mName = match ($roleKey) {
                'chair' => $chairName,
                'examiner' => $examinerName,
                'secretary' => $secretaryName,
            };
            $mScore = $assessors[$roleKey]['score'] ?? '';
            $forms['BM24_' . $roleKey] = [
                'template' => 'BM24',
                'key' => 'BM24_' . $roleKey,
                'creator' => $memberId,
                'signers' => [['slot' => 'assessor', 'actor' => $memberId]],
                'fields' => [
                    'presentation' => (string)($mFields['appearance'] ?? sprintf('Quyển báo cáo của sinh viên %s (%s) trình bày sạch đẹp, đúng chuẩn quy định học vụ CTUT; cấu trúc logic từ đặt vấn đề đến thực nghiệm.', $studentName, $studentCode)),
                    'content_review' => sprintf('Giải quyết trọn vẹn mục tiêu đề tài "%s". Đánh giá của %s (%s, điểm: %s): %s', $topicTitle, $roleTitleVi, $mName, $mScore !== null && $mScore !== '' ? (string)$mScore : 'đạt', (string)($mAar['remark'] ?? ($mFields['achieved'] ?? 'Đáp ứng chuẩn đầu ra học phần.'))),
                    'oral_presentation' => sprintf('Trình bày tự tin trong khung thời gian quy định tại %s, slide trực quan, thao tác demo hệ thống mạch lạc.', $location),
                    'answers' => 'Nắm vững bản chất kiến trúc và mã nguồn do mình thực hiện, trả lời đúng trọng tâm các câu hỏi chất vấn của thành viên Hội đồng.',
                ],
            ];
        }

        $bm25Raw = $minutesContent['bm25_fields'] ?? [];
        $presDuration = rtrim((string)($bm25Raw['presentation_duration'] ?? '20 phút'), '. ');
        $openTs = strtotime((string)($row['defense_date'] ?? '2026-09-28 08:00:00')) ?: strtotime('2026-09-28 08:00:00');
        $closeTs = $openTs + 45 * 60;
        $closingTimeStr = sprintf('%s giờ %s phút ngày %s tại %s.', date('H', $closeTs), date('i', $closeTs), $defenseDateStr, $location);
        $forms['BM25'] = [
            'key' => 'BM25',
            'creator' => (int)$slots['secretary'],
            'signers' => [
                ['slot' => 'secretary', 'actor' => (int)$slots['secretary']],
                ['slot' => 'chair', 'actor' => (int)$slots['chair']],
            ],
            'fields' => [
                'opening_time' => sprintf('%s ngày %s tại %s (%s)', $defenseTimeStr, $defenseDateStr, $location, $councilName),
                'attendance' => sprintf('Có mặt đầy đủ 03/03 thành viên Ban chấm theo Quyết định số %s: Trưởng ban %s, Phản biện %s, Thư ký %s; vắng 00 thành viên. Sinh viên %s (%s) có mặt đúng giờ.', $decisionRef, $chairName, $examinerName, $secretaryName, $studentName, $studentCode),
                'presentation' => sprintf('Sinh viên %s (%s) trình bày tóm tắt nội dung và demo thực nghiệm đề tài "%s" trong %s. Tóm tắt nhận xét CBHD (%s) và CBPB (%s): %s', $studentName, $studentCode, $topicTitle, $presDuration, $supervisorName, $examinerName, (string)($bm25Raw['review_comments'] ?? 'Giảng viên hướng dẫn và Giảng viên phản biện công bố bản nhận xét chi tiết; đánh giá cao tính hoàn thiện của đề tài.')),
                'questions_answers' => (string)($bm25Raw['discussion'] ?? 'Hội đồng đặt 03 câu hỏi chuyên sâu về kiến trúc, toàn vẹn giao dịch và thực nghiệm; sinh viên trả lời đầy đủ, rõ ràng và chính xác.'),
                'limitations' => (string)($supFields['limitations'] ?? 'Cần rà soát thống nhất một số thuật ngữ chuyên ngành trong bảng chú giải từ viết tắt trước khi nộp lưu chiểu thư viện.'),
                'required_changes' => (string)($bm25Raw['corrections'] ?? 'Không yêu cầu chỉnh sửa cấu trúc cốt lõi; sinh viên nộp lưu chiểu bản in hoàn chỉnh và gói mã nguồn theo quy định của Khoa.'),
                'resolution' => sprintf('%s — Quyết nghị: %s (Điểm tổng kết chốt sổ: %.2f/10)', (string)($bm25Raw['deliberation'] ?? 'Ban chấm hội ý kín, đối chiếu bảng điểm thành phần TP1, TP2 và các phiếu chấm cá nhân BM 2.2, BM 2.3a, BM 2.4; thống nhất điểm tổng kết khóa luận.'), (string)($bm25Raw['resolution'] ?? 'Thông qua'), (float)$row['final_score']),
                'closing_time' => $closingTimeStr,
            ],
        ];
    }

    // Common BM32
    $forms['BM32'] = [
        'key' => 'BM32',
        'creator' => $studentId,
        'signers' => [
            ['slot' => 'student', 'actor' => $studentId],
            ['slot' => 'supervisor', 'actor' => $supervisorId],
        ],
        'fields' => [],
    ];

    foreach ($forms as $fKey => $spec) {
        $tplCode = (string)($spec['template'] ?? $fKey);
        if ($tplCode !== 'BM24' && isset($existingByCode[$tplCode])) {
            continue;
        }
        $reqCreate = hash('sha256', "council-{$councilId}-reg-{$regId}-create-{$fKey}-v1");
        $doc = $wf->create((int)$spec['creator'], $tplCode, ['registration_id' => $regId], $spec['fields'], $reqCreate);
        $docId = (int)$doc['id'];
        $rev = (int)$doc['revision'];
        foreach ($spec['signers'] as $idx => $sg) {
            $reqSign = hash('sha256', "council-{$councilId}-reg-{$regId}-sign-{$fKey}-{$sg['slot']}-{$idx}-v1");
            $doc = $wf->sign((int)$sg['actor'], $docId, $rev, (string)$sg['slot'], $reqSign);
            $rev = (int)$doc['revision'];
        }
        $createdRegDocs++;
    }
}

// 5. Verify every single document across Round 1..3 and Council 1..3 (regs 1..18)
$verifyTotal = 0;
$verifyPass = 0;
$verifyFail = [];
foreach ($targetRounds as $rid) {
    foreach ($wf->listing($deanId, ['round_id' => $rid]) as $d) {
        $verifyTotal++;
        $v = $wf->verify($deanId, (int)$d['id']);
        $pdf = $wf->download($deanId, (int)$d['id']);
        if ($v['status'] === 'LOCAL_APPLICATION_SIGNATURE_VALID' && $v['all_slots_signed'] && str_starts_with($pdf, '%PDF-')) {
            $verifyPass++;
        } else {
            $verifyFail[] = "round {$rid} doc {$d['id']} ({$d['template_code']})";
        }
    }
}
foreach ($targetRegs as $regId) {
    foreach ($wf->listing($deanId, ['registration_id' => $regId]) as $d) {
        $verifyTotal++;
        $v = $wf->verify($deanId, (int)$d['id']);
        $pdf = $wf->download($deanId, (int)$d['id']);
        if ($v['status'] === 'LOCAL_APPLICATION_SIGNATURE_VALID' && $v['all_slots_signed'] && str_starts_with($pdf, '%PDF-')) {
            $verifyPass++;
        } else {
            $verifyFail[] = "reg {$regId} doc {$d['id']} ({$d['template_code']})";
        }
    }
}

echo json_encode([
    'keyring_updated' => $ringChanged,
    'refreshed_existing_pdfs' => $refreshedCount,
    'created_round_docs' => $createdRoundDocs,
    'created_council_reg_docs' => $createdRegDocs,
    'verified_pass' => $verifyPass,
    'verified_total' => $verifyTotal,
    'failures' => $verifyFail,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

exit($verifyFail ? 1 : 0);
