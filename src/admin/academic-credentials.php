<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/CsrfManager.php';

checkRole(['admin', 'dean', 'secretary']);

use SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge;
use SmartThesis\Modules\Profile\Domain\CredentialLifecyclePolicy;

$actorId = (int)currentUser();
$actorRole = currentRole();

$message = '';
$messageType = 'info';
$selectedId = (int)($_POST['registration_id'] ?? $_GET['registration_id'] ?? 0);

// --- 1. HANDLE LIFECYCLE POST MUTATION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!CsrfManager::validateToken($token)) {
        http_response_code(403);
        exit('CSRF_REQUIRED');
    }

    $action = (string)($_POST['action'] ?? '');
    $allowedActions = ['initialize', 'build', 'confirm', 'issue', 'activate', 'anchor_blockchain', 'revoke', 'reissue'];

    if (!in_array($action, $allowedActions, true)) {
        http_response_code(400);
        $message = 'Thao tác vòng đời không hợp lệ.';
        $messageType = 'error';
    } elseif ($selectedId <= 0) {
        http_response_code(400);
        $message = 'Mã đăng ký đề tài không hợp lệ.';
        $messageType = 'error';
    } elseif ($action === 'revoke') {
        $revokeReason = trim((string)($_POST['reason'] ?? ''));
        try {
            $revoked = AcademicCredentialBridge::revoke($actorId, $selectedId, $revokeReason);
            $message = 'Đã thu hồi chứng nhận học thuật (v' . (int)($revoked['version'] ?? 1) . ') và đồng bộ Bitstring Status List / nhật ký kiểm toán.';
            $messageType = 'success';
        } catch (\DomainException $e) {
            $code = $e->getMessage();
            http_response_code($code === 'CREDENTIAL_REVOCATION_AUTHORITY_REQUIRED' ? 403 : 409);
            $revErrMap = [
                'CREDENTIAL_REVOCATION_AUTHORITY_REQUIRED' => 'Thao tác bị từ chối: Chỉ Quản trị viên (Admin) hoặc Trưởng khoa (Dean) mới có thẩm quyền thu hồi chứng nhận đã cấp.',
                'REVOCATION_REASON_REQUIRED'               => 'Vui lòng nhập lý do thu hồi chứng nhận hợp lệ.',
                'CREDENTIAL_ALREADY_REVOKED'               => 'Chứng nhận này đã bị thu hồi trước đó.',
                'INVALID_CREDENTIAL_TRANSITION'            => 'Chỉ có thể thu hồi chứng nhận ở trạng thái ĐÃ CẤP (ISSUED) hoặc ĐANG HIỆU LỰC (ACTIVE).',
                'CREDENTIAL_ACCESS_DENIED'                 => 'Không tìm thấy bản ghi chứng nhận để thu hồi.',
            ];
            $message = $revErrMap[$code] ?? ('Không thể thu hồi chứng nhận (' . $code . ').');
            $messageType = 'error';
        } catch (\Throwable $e) {
            http_response_code(409);
            $message = 'Lỗi hệ thống khi thu hồi chứng nhận: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'anchor_blockchain') {
        if (!CredentialLifecyclePolicy::mayAnchor((string)$actorRole)) {
            http_response_code(403);
            $message = 'Thao tác bị từ chối: Chỉ Quản trị viên (Admin) hoặc Trưởng khoa (Dean) mới có thẩm quyền ký và neo chuỗi khối chứng nhận.';
            $messageType = 'error';
        } else {
            try {
                $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
                $credRow = $db->fetchOne(
                    "SELECT ac.id, ac.status, r.section_id, t.type
                     FROM academic_credentials ac
                     JOIN registrations r ON r.id = ac.registration_id
                     JOIN topics t ON t.id = r.topic_id
                     WHERE ac.registration_id = ?
                     ORDER BY ac.version DESC LIMIT 1",
                    [$selectedId]
                );
                $credId = (int)($credRow['id'] ?? 0);
                $credStatus = (string)($credRow['status'] ?? '');

                if ($credRow && (!empty($credRow['section_id']) || !in_array($credRow['type'] ?? '', ['thesis', 'internship'], true))) {
                    http_response_code(409);
                    $message = 'Đồ án học phần tín chỉ không cấp W3C VC / neo Sepolia; phân hệ này chỉ sử dụng dấu thời gian RFC 3161 TSA và E-Profile đa học kỳ.';
                    $messageType = 'error';
                } elseif ($credId <= 0 || !in_array($credStatus, ['ISSUED', 'ACTIVE'], true)) {
                    http_response_code(400);
                    $message = 'Chỉ có thể ký và phát hành giao dịch chuỗi khối cho chứng nhận đã ký số (ISSUED) hoặc đã kích hoạt (ACTIVE).';
                    $messageType = 'error';
                } else {
                    $integrityCheck = AcademicCredentialBridge::inspectIntegrity($credId);
                    if (!empty($integrityCheck['tampered'])) {
                        http_response_code(409);
                        $message = 'Từ chối neo chuỗi khối: Phát hiện dữ liệu hồ sơ sinh viên không khớp với bản ghi đã ký số Ed25519 (' . implode(', ', $integrityCheck['reasons'] ?? []) . '). Vui lòng xử lý thu hồi hoặc khôi phục dữ liệu gốc trước khi neo.';
                        $messageType = 'error';
                    } else {
                        $existingTrust = \SmartThesis\Modules\Trust\Presentation\TrustBridge::verifyIssuedCredential((string)$credId);
                    if (($existingTrust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED') {
                        $txHash = $existingTrust['evidence']['tx_hash'] ?? '';
                        $blockNum = $existingTrust['evidence']['block_number'] ?? '';
                        $message = 'Chứng nhận học thuật đã được bảo chứng an toàn trên mạng Ethereum Sepolia! Mã giao dịch: ' . $txHash . ' (Block #' . $blockNum . ').';
                        $messageType = 'success';
                    } else {
                        $evidenceDir = getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: '';
                        $nextBatch = 101;
                        if (is_dir($evidenceDir)) {
                            $files = glob($evidenceDir . '/batch-*.json');
                            foreach ($files as $f) {
                                if (preg_match('/batch-(\d+)\.json$/', $f, $m)) {
                                    $nextBatch = max($nextBatch, ((int)$m[1]) + 1);
                                }
                            }
                        }

                        $cliScript = dirname(__DIR__) . '/scripts/trust/anchor_finalized.php';
                        $cmd = 'php ' . escapeshellarg($cliScript) . ' --operation=anchor --batch-id=' . (int)$nextBatch . ' --credential-ids=' . (int)$credId . ' 2>&1';
                        $output = shell_exec($cmd);
                        $json = json_decode((string)$output, true);

                        if (is_array($json) && ($json['anchor']['status'] ?? '') === 'VERIFIED_ON_CHAIN') {
                            $txHash = $json['anchor']['tx_hash'] ?? '';
                            $message = 'Ký số và phát hành giao dịch chuỗi khối thành công lên mạng Ethereum Sepolia! Mã giao dịch (Tx Hash): ' . $txHash;
                            $messageType = 'success';
                        } elseif (is_array($json) && ($json['error'] ?? '') === 'ANCHOR_CONFLICT') {
                            $retryTrust = \SmartThesis\Modules\Trust\Presentation\TrustBridge::verifyIssuedCredential((string)$credId);
                            if (($retryTrust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED') {
                                $txHash = $retryTrust['evidence']['tx_hash'] ?? '';
                                $message = 'Hồ sơ học thuật đã được bảo chứng trên chuỗi khối Sepolia (Tx Hash: ' . $txHash . ').';
                                $messageType = 'success';
                            } else {
                                $message = 'Xảy ra xung đột lô neo chuỗi khối (ANCHOR_CONFLICT). Vui lòng thử lại với lô mới.';
                                $messageType = 'error';
                            }
                        } else {
                            $err = $json['error'] ?? 'Lỗi không xác định khi phát hành giao dịch chuỗi khối.';
                            $message = 'Không thể phát hành giao dịch chuỗi khối: ' . $err;
                            $messageType = 'error';
                        }
                    }
                    }
                }
            } catch (\Throwable $e) {
                http_response_code(409);
                $message = 'Lỗi xử lý neo chuỗi khối: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } else {
        try {
            $credential = AcademicCredentialBridge::change($actorId, $selectedId, $action);
            $newStatus = $credential['status'] ?? '';
            
            $statusLabels = [
                'initialize' => 'Đã khởi tạo bản ghi chứng nhận học thuật.',
                'build' => 'Đã chuyển hồ sơ sang trạng thái Tổng hợp dữ liệu (BUILDING).',
                'confirm' => 'Đã thẩm định và xác nhận hoàn tất học thuật đủ điều kiện tốt nghiệp (GRADUATION_CONFIRMED).',
                'issue' => 'Đã ký số mật mã Ed25519 và phát hành chứng nhận học thuật thành công (ISSUED).',
                'activate' => 'Đã kích hoạt tra cứu công khai trên Cổng xác minh học thuật (ACTIVE).',
                'reissue' => 'Đã khởi tạo phiên bản chứng nhận mới (v' . (int)($credential['version'] ?? 1) . ') sau thu hồi (BUILDING).',
            ];
            $message = $statusLabels[$action] ?? ('Cập nhật trạng thái thành công: ' . $newStatus);
            $messageType = 'success';
        } catch (\DomainException $e) {
            $code = $e->getMessage();
            http_response_code(in_array($code, ['ACADEMIC_CREDENTIAL_AUTHORITY_REQUIRED', 'CREDENTIAL_REVOCATION_AUTHORITY_REQUIRED'], true) ? 403 : 409);
            $errorMap = [
                'COURSE_PROJECT_VC_FORBIDDEN' => 'Đồ án học phần tín chỉ không cấp W3C VC / neo Sepolia; phân hệ này chỉ sử dụng dấu thời gian RFC 3161 TSA và E-Profile đa học kỳ.',
                'ACADEMIC_CREDENTIAL_AUTHORITY_REQUIRED' => 'Thao tác bị từ chối: Chỉ Quản trị viên, Trưởng khoa hoặc Giáo vụ mới có thẩm quyền quản lý chứng nhận.',
                'CREDENTIAL_REVOCATION_AUTHORITY_REQUIRED' => 'Thao tác bị từ chối: Chỉ Quản trị viên hoặc Trưởng khoa mới có thẩm quyền cấp lại sau thu hồi.',
                'CREDENTIAL_REVOKED' => 'Chứng nhận hiện tại đã bị thu hồi (REVOKED). Vui lòng dùng thao tác Tái cấp phiên bản mới nếu có quyết định đính chính.',
                'NOT_ELIGIBLE' => 'Sinh viên chưa đủ điều kiện để khởi tạo tổng hợp hồ sơ (đăng ký phải ở trạng thái được duyệt, đang thực hiện hoặc đã hoàn thành).',
                'FINALIZED_ACADEMIC_COMPLETION_REQUIRED' => 'Chưa thỏa mãn toàn bộ điều kiện hoàn tất học thuật: Đề tài phải có trạng thái hoàn tất (completed), điểm số đã chốt (finalized) >= 5.0, bản lưu chiểu nộp đầy đủ và được duyệt (approved), thủ tục hậu đồng hợp lệ và không có đơn phúc khảo đang mở.',
                'CREDENTIAL_SIGNER_UNAVAILABLE' => 'Hệ thống ký số Ed25519 tạm thời không khả dụng. Vui lòng kiểm tra cấu hình khóa ký của Nhà trường.',
                'SIGNATURE_SELF_CHECK_FAILED' => 'Tự kiểm tra chữ ký số Ed25519 thất bại. Vui lòng kiểm tra cặp khóa bí mật/công khai.',
                'INVALID_CREDENTIAL_TRANSITION' => 'Chuyển đổi trạng thái không hợp lệ theo quy trình vòng đời chứng nhận học thuật.',
                'BUILD_CREDENTIAL_FIRST' => 'Cần khởi tạo và tổng hợp hồ sơ trước khi thực hiện bước xác nhận hoặc ký số.',
                'CREDENTIAL_ACCESS_DENIED' => 'Không tìm thấy hồ sơ hoặc bạn không có quyền truy cập hồ sơ này.'
            ];
            $message = $errorMap[$code] ?? ('Không thể chuyển trạng thái chứng nhận (' . $code . '). Kiểm tra điều kiện hoàn tất và cấu hình chữ ký.');
            $messageType = 'error';
        } catch (\Throwable $e) {
            http_response_code(409);
            $message = 'Lỗi hệ thống: Không thể xử lý chứng nhận học thuật. ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// --- 2. FETCH CANDIDATE REGISTRATIONS & CREDENTIALS (SQL PAGINATION + BATCHED REVOCATION) ---
$credPage = max(1, (int)($_GET['page'] ?? 1));
$credLimitParam = (string)($_GET['limit'] ?? '20');
$allowedLimits = ['15' => 15, '20' => 20, '50' => 50, 'all' => 200];
if (!isset($allowedLimits[$credLimitParam])) {
    $credLimitParam = '20';
}
$credLimit = $allowedLimits[$credLimitParam];
$credSegment = (string)($_GET['segment'] ?? 'all');
if (!in_array($credSegment, ['all', 'ELIGIBLE_ONLY', 'ACTIVE', 'ISSUED', 'ON_CHAIN', 'TAMPERED', 'PIPELINE'], true)) {
    $credSegment = 'all';
}
$credTrack = in_array($_GET['track'] ?? 'all', ['all', 'thesis', 'internship'], true)
    ? (string)$_GET['track']
    : 'all';
$credSearch = trim((string)($_GET['q'] ?? ''));

$revokedMap = [];
$revStmt = $conn->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'cred_revoked_%'");
if ($revStmt) {
    foreach ($revStmt->fetchAll(PDO::FETCH_ASSOC) as $revRow) {
        $cid = (int)substr((string)$revRow['setting_key'], strlen('cred_revoked_'));
        $decoded = json_decode((string)($revRow['setting_value'] ?? ''), true);
        if ($cid > 0 && is_array($decoded) && !empty($decoded['revoked_at'])) {
            $revokedMap[$cid] = $decoded;
        }
    }
}
$revokedIds = array_keys($revokedMap);
$notRevokedSql = '';
if (!empty($revokedIds)) {
    $revPlaceholders = implode(',', array_map('intval', $revokedIds));
    $notRevokedSql = " AND (ac.id IS NULL OR ac.id NOT IN ({$revPlaceholders}))";
}

$baseFrom = "
    FROM registrations r
    JOIN users s ON r.student_id = s.id
    JOIN topics t ON r.topic_id = t.id
    LEFT JOIN users l ON r.lecturer_id = l.id
    LEFT JOIN grades g ON g.registration_id = r.id
    LEFT JOIN academic_credentials ac ON ac.id = (
        SELECT ac2.id FROM academic_credentials ac2 WHERE ac2.registration_id = r.id ORDER BY ac2.version DESC LIMIT 1
    )
    LEFT JOIN enterprise_internships ei ON ei.registration_id = r.id
";
$baseWhere = "
    WHERE (r.status IN ('completed', 'in_progress', 'approved') OR ac.id IS NOT NULL)
      AND r.section_id IS NULL
      AND t.type IN ('thesis', 'internship')
";

// Lightweight global KPI summary (no snapshot/signature JSON blobs, zero N+1 DB/crypto calls)
$kpiSql = "
    SELECT
        r.id AS registration_id,
        r.status AS reg_status,
        r.grading_status,
        r.final_submission_status,
        r.post_defense_status,
        t.type AS topic_type,
        g.final_score,
        ac.id AS credential_id,
        ac.status AS credential_status,
        (SELECT COUNT(*) FROM grade_appeals ga WHERE ga.registration_id = r.id AND ga.status = 'pending') AS pending_appeals,
        ei.status AS internship_status,
        ei.grading_status AS internship_grading_status,
        ei.is_locked AS internship_is_locked
    {$baseFrom}
    {$baseWhere}
";
$kpiRows = $conn->query($kpiSql)->fetchAll(PDO::FETCH_ASSOC);
$stats = [
    'eligible' => 0,
    'pipeline' => 0,
    'issued' => 0,
    'active' => 0,
    'anchored' => 0,
    'tampered' => 0,
    'total' => count($kpiRows),
];
foreach ($kpiRows as $kRow) {
    $factData = [
        'id' => (int)$kRow['registration_id'],
        'status' => $kRow['reg_status'],
        'grading_status' => $kRow['grading_status'],
        'final_score' => $kRow['final_score'],
        'final_submission_status' => $kRow['final_submission_status'],
        'post_defense_status' => $kRow['post_defense_status'],
        'type' => $kRow['topic_type'],
    ];
    if (CredentialLifecyclePolicy::eligible($factData)
        && (int)$kRow['pending_appeals'] === 0
        && ($kRow['topic_type'] !== 'internship' || empty($kRow['internship_status']) || ($kRow['internship_status'] === 'completed' && $kRow['internship_grading_status'] === 'finalized' && (bool)$kRow['internship_is_locked']))) {
        $stats['eligible']++;
    }
    $kCid = (int)($kRow['credential_id'] ?? 0);
    $kStatus = ($kCid > 0 && isset($revokedMap[$kCid])) ? 'REVOKED' : ($kRow['credential_status'] ?? 'NOT_ELIGIBLE');
    if (in_array($kStatus, ['BUILDING', 'GRADUATION_CONFIRMED'], true)) {
        $stats['pipeline']++;
    } elseif ($kStatus === 'ISSUED') {
        $stats['issued']++;
    } elseif ($kStatus === 'ACTIVE') {
        $stats['active']++;
    }
}

$filterClauses = [];
$filterParams = [];
if ($credTrack !== 'all') {
    $filterClauses[] = "t.type = ?";
    $filterParams[] = $credTrack;
}
if ($credSearch !== '') {
    $like = '%' . $credSearch . '%';
    $cleanNum = ltrim($credSearch, '#');
    $filterClauses[] = "(s.full_name LIKE ? OR s.username LIKE ? OR t.title LIKE ? OR COALESCE(ac.verification_id, '') LIKE ? OR CAST(r.id AS CHAR) = ?)";
    array_push($filterParams, $like, $like, $like, $like, $cleanNum);
}
if ($credSegment === 'ACTIVE') {
    $filterClauses[] = "ac.status = 'ACTIVE'" . $notRevokedSql;
} elseif ($credSegment === 'ISSUED') {
    $filterClauses[] = "ac.status = 'ISSUED'" . $notRevokedSql;
} elseif ($credSegment === 'PIPELINE') {
    $filterClauses[] = "ac.status IN ('BUILDING', 'GRADUATION_CONFIRMED')" . $notRevokedSql;
} elseif ($credSegment === 'ON_CHAIN' || $credSegment === 'TAMPERED') {
    $filterClauses[] = "ac.status IN ('ISSUED', 'ACTIVE')" . $notRevokedSql;
} elseif ($credSegment === 'ELIGIBLE_ONLY') {
    $filterClauses[] = "r.status = 'completed' AND r.grading_status = 'finalized' AND g.final_score >= 5.0 AND r.final_submission_status = 'approved' AND r.post_defense_status IN ('not_required', 'verified') AND (SELECT COUNT(*) FROM grade_appeals ga WHERE ga.registration_id = r.id AND ga.status = 'pending') = 0 AND (t.type <> 'internship' OR ei.status IS NULL OR (ei.status = 'completed' AND ei.grading_status = 'finalized' AND ei.is_locked = 1))";
}
$whereFiltered = $baseWhere . (!empty($filterClauses) ? ' AND ' . implode(' AND ', $filterClauses) : '');

$countStmt = $conn->prepare("SELECT COUNT(*) {$baseFrom} {$whereFiltered}");
$countStmt->execute($filterParams);
$totalFilteredRows = (int)$countStmt->fetchColumn();
$totalCredPages = max(1, (int)ceil($totalFilteredRows / $credLimit));
if ($credPage > $totalCredPages) {
    $credPage = $totalCredPages;
}
$credOffset = ($credPage - 1) * $credLimit;

$sql = "
    SELECT
        r.id AS registration_id,
        r.status AS reg_status,
        r.grading_status,
        r.final_submission_status,
        r.post_defense_status,
        r.registration_date,
        s.id AS student_id,
        s.full_name AS student_name,
        s.username AS mssv,
        s.department AS student_department,
        s.class_name,
        l.id AS lecturer_id,
        l.full_name AS lecturer_name,
        t.id AS topic_id,
        t.title AS topic_title,
        t.type AS topic_type,
        g.final_score,
        ac.id AS credential_id,
        ac.version AS credential_version,
        ac.status AS credential_status,
        ac.confirmed_by,
        ac.confirmed_at,
        ac.issued_by,
        ac.issued_at,
        ac.activated_by,
        ac.activated_at,
        ac.verification_id,
        ac.snapshot_hash,
        (SELECT COUNT(*) FROM grade_appeals ga WHERE ga.registration_id = r.id AND ga.status = 'pending') AS pending_appeals,
        ei.status AS internship_status,
        ei.grading_status AS internship_grading_status,
        ei.is_locked AS internship_is_locked
    {$baseFrom}
    {$whereFiltered}
    ORDER BY
        CASE
            WHEN ac.status = 'ACTIVE' THEN 1
            WHEN ac.status = 'ISSUED' THEN 2
            WHEN ac.status = 'GRADUATION_CONFIRMED' THEN 3
            WHEN ac.status = 'BUILDING' THEN 4
            WHEN r.status = 'completed' AND r.grading_status = 'finalized' THEN 5
            ELSE 6
        END,
        r.id DESC
    LIMIT {$credLimit} OFFSET {$credOffset}
";

$stmt = $conn->prepare($sql);
$stmt->execute($filterParams);
$allRegistrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$enrichCredentialRow = static function (array &$row) use ($revokedMap, &$stats): void {
    $factData = [
        'id' => (int)$row['registration_id'],
        'status' => $row['reg_status'],
        'grading_status' => $row['grading_status'],
        'final_score' => $row['final_score'],
        'final_submission_status' => $row['final_submission_status'],
        'post_defense_status' => $row['post_defense_status'],
        'type' => $row['topic_type'],
    ];

    $row['is_eligible'] = CredentialLifecyclePolicy::eligible($factData)
        && (int)$row['pending_appeals'] === 0
        && ($row['topic_type'] !== 'internship' || empty($row['internship_status']) || ($row['internship_status'] === 'completed' && $row['internship_grading_status'] === 'finalized' && (bool)$row['internship_is_locked']));

    $rawCredStatus = $row['credential_status'] ?? 'NOT_ELIGIBLE';
    $cid = (int)($row['credential_id'] ?? 0);
    $revInfo = $cid > 0 ? ($revokedMap[$cid] ?? null) : null;
    $row['revocation'] = $revInfo;
    if ($revInfo !== null) {
        $row['credential_status'] = 'REVOKED';
    }

    $row['trust'] = null;
    $row['is_tampered'] = false;
    if ($cid > 0 && in_array($rawCredStatus, ['ISSUED', 'ACTIVE'], true) && $revInfo === null) {
        try {
            $row['trust'] = \SmartThesis\Modules\Trust\Presentation\TrustBridge::verifyIssuedCredential((string)$cid);
            if (!empty($row['trust']['tampered']) || (($row['trust']['chain'] ?? '') === 'DATA_TAMPERED')) {
                $row['is_tampered'] = true;
                $stats['tampered']++;
            } elseif (($row['trust']['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED') {
                $stats['anchored']++;
            }
        } catch (\Throwable) {
            $row['trust'] = null;
        }
    }
};

foreach ($allRegistrations as &$row) {
    $enrichCredentialRow($row);
}
unset($row);

// Fetch selected candidate directly (with snapshot/signature JSON) so any page works
$selectedCandidate = null;
if ($selectedId > 0) {
    $selStmt = $conn->prepare("
        SELECT
            r.id AS registration_id,
            r.status AS reg_status,
            r.grading_status,
            r.final_submission_status,
            r.post_defense_status,
            r.registration_date,
            s.id AS student_id,
            s.full_name AS student_name,
            s.username AS mssv,
            s.department AS student_department,
            s.class_name,
            l.id AS lecturer_id,
            l.full_name AS lecturer_name,
            t.id AS topic_id,
            t.title AS topic_title,
            t.type AS topic_type,
            g.final_score,
            ac.id AS credential_id,
            ac.version AS credential_version,
            ac.status AS credential_status,
            ac.confirmed_by,
            ac.confirmed_at,
            ac.issued_by,
            ac.issued_at,
            ac.activated_by,
            ac.activated_at,
            ac.verification_id,
            ac.snapshot,
            ac.snapshot_hash,
            ac.signature,
            (SELECT COUNT(*) FROM grade_appeals ga WHERE ga.registration_id = r.id AND ga.status = 'pending') AS pending_appeals,
            ei.status AS internship_status,
            ei.grading_status AS internship_grading_status,
            ei.is_locked AS internship_is_locked
        {$baseFrom}
        {$baseWhere} AND r.id = ?
        LIMIT 1
    ");
    $selStmt->execute([$selectedId]);
    $candRow = $selStmt->fetch(PDO::FETCH_ASSOC);
    if ($candRow) {
        $dummyStats = ['anchored' => 0, 'tampered' => 0];
        $factData = [
            'id' => (int)$candRow['registration_id'],
            'status' => $candRow['reg_status'],
            'grading_status' => $candRow['grading_status'],
            'final_score' => $candRow['final_score'],
            'final_submission_status' => $candRow['final_submission_status'],
            'post_defense_status' => $candRow['post_defense_status'],
            'type' => $candRow['topic_type'],
        ];
        $candRow['is_eligible'] = CredentialLifecyclePolicy::eligible($factData)
            && (int)$candRow['pending_appeals'] === 0
            && ($candRow['topic_type'] !== 'internship' || empty($candRow['internship_status']) || ($candRow['internship_status'] === 'completed' && $candRow['internship_grading_status'] === 'finalized' && (bool)$candRow['internship_is_locked']));
        $selCid = (int)($candRow['credential_id'] ?? 0);
        $selRev = $selCid > 0 ? ($revokedMap[$selCid] ?? null) : null;
        $candRow['revocation'] = $selRev;
        if ($selRev !== null) {
            $candRow['credential_status'] = 'REVOKED';
        }
        $candRow['trust'] = null;
        $candRow['is_tampered'] = false;
        $selectedCandidate = $candRow;
    }
}

$page_title = "Quản lý Cấp Chứng nhận Học thuật - Smart-Thesis";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-4 pb-12 min-w-0 animate-entrance">

    <!-- 1. COMPACT COMMAND HEADER WITH INLINE ID LOOKUP -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-2.5 pb-2.5 border-b border-slate-200 dark:border-slate-800">
        <div class="min-w-0">
            <div class="inline-flex items-center gap-1.5 text-xs font-medium text-primary dark:text-blue-400 mb-0.5">
                <span class="material-symbols-outlined text-[15px]">verified</span>
                <span>Học vụ số · Ed25519 &amp; Ethereum Sepolia</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Cấp chứng nhận học thuật
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-0.5 text-xs sm:text-sm font-normal mb-0">
                Thẩm định hoàn tất học thuật, ký số Ed25519 và neo bằng chứng Merkle Root Sepolia (Authoritative Core).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <form method="get" class="inline-flex items-center gap-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg p-1 shadow-sm">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 text-xs font-medium tabular-nums">#</span>
                    <input type="number" name="registration_id" min="1" aria-label="Tra cứu nhanh theo mã đăng ký" placeholder="Mã ĐK..." value="<?= $selectedId > 0 ? (int)$selectedId : '' ?>" required
                           class="w-28 sm:w-32 pl-6 pr-2 py-1.5 bg-slate-50 dark:bg-slate-800 border-0 rounded-lg text-xs font-mono font-medium text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 tabular-nums">
                </div>
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-xs transition-colors border-none cursor-pointer flex-none">
                    <span class="material-symbols-outlined text-[16px]">search</span>
                    <span>Mở</span>
                </button>
                <?php if ($selectedId > 0): ?>
                    <a href="academic-credentials.php" aria-label="Đóng hồ sơ đang chọn" title="Đóng hồ sơ đang chọn" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center no-underline">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </a>
                <?php endif; ?>
            </form>

            <button type="button" onclick="window.exportToCSV()" class="inline-flex items-center justify-center gap-1.5 min-h-[2.375rem] flex-none px-3.5 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-lg font-medium text-xs hover:bg-slate-50 transition-colors shadow-sm cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-slate-500">download</span>
                <span>Xuất CSV</span>
            </button>

            <a href="<?= BASE_URL ?>/academic-documents.php" class="inline-flex items-center justify-center gap-1.5 min-h-[2.375rem] flex-none px-3.5 py-2 bg-blue-50 dark:bg-blue-950/50 border border-blue-200 dark:border-blue-800 text-primary dark:text-blue-300 rounded-lg font-medium text-xs hover:bg-slate-100 transition-colors no-underline shadow-sm">
                <span class="material-symbols-outlined text-[16px]">article</span>
                <span>Văn bản</span>
            </a>
        </div>
    </div>

    <!-- Alert / Toast Banner -->
    <?php if ($message !== ''): ?>
        <div class="p-3.5 rounded-xl border flex items-start gap-3 transition-colors shadow-sm <?= $messageType === 'success' ? 'bg-emerald-50/90 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300' : 'bg-rose-50/90 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300' ?>">
            <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5"><?= $messageType === 'success' ? 'check_circle' : 'error' ?></span>
            <div class="flex-1 text-xs sm:text-sm font-medium leading-relaxed">
                <?= htmlE($message) ?>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Đóng thông báo" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 bg-transparent border-none cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    <?php endif; ?>

    <!-- 2. COLLAPSIBLE LEGAL BOUNDARY STRIP -->
    <details class="group/legal rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 px-3.5 py-2.5 shadow-sm">
        <summary class="flex items-center justify-between gap-3 cursor-pointer list-none text-xs text-amber-900 dark:text-amber-200">
            <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-[17px] text-amber-700 dark:text-amber-400 shrink-0">gavel</span>
                <span class="font-semibold text-amber-950 dark:text-amber-200 shrink-0">Nguyên tắc pháp lý:</span>
                <span class="font-normal truncate">Bản ghi điện tử hoàn tất học thuật (Frozen Record), không thay thế văn bằng tốt nghiệp chính quy của Nhà trường.</span>
            </div>
            <span class="inline-flex items-center gap-1 text-xs font-medium text-amber-800 dark:text-amber-300 shrink-0">
                <span>Chi tiết</span>
                <span class="material-symbols-outlined text-[16px] group-open/legal:rotate-180 transition-transform">expand_more</span>
            </span>
        </summary>
        <p class="mt-2 pt-2 border-t border-amber-200/70 dark:border-amber-800/60 text-xs text-amber-900/90 dark:text-amber-200/90 leading-relaxed font-normal">
            Chứng nhận hoàn tất học thuật chỉ xác nhận sự kiện hoàn tất học thuật đã được thẩm định chính thức trong hệ thống; <strong>không thay thế văn bằng tốt nghiệp chính quy hoặc quyết định công nhận tốt nghiệp của Hội đồng &amp; Ban Giám hiệu Nhà trường</strong>. Trạng thái <code>ACTIVE</code> trên Cổng tra cứu xác nhận tính toàn vẹn dữ liệu tại thời điểm cấp, độc lập với giao dịch neo chuỗi khối (Post-Fact Provenance).
        </p>
    </details>

    <!-- 3. COMPACT BENTO KPI GRID (CLICK-TO-FILTER) -->
    <?php $anchorPct = $stats['total'] > 0 ? min(100, (int)round(($stats['anchored'] / max(1, $stats['eligible'])) * 100)) : 0; ?>
    <div class="st-kpi-grid st-kpi-grid-4 !mb-0">
        <!-- CARD 1: NORTH STAR DARK FOCAL -->
        <button type="button" onclick="window.setSegmentFilter('ON_CHAIN')" class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl text-left w-full appearance-none cursor-pointer shadow-sm">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-blue-300">Chuỗi khối Sepolia</span>
                <span class="st-kpi-icon rounded-lg bg-white/10 text-blue-300 border border-white/10">
                    <span class="material-symbols-outlined">token</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-white tabular-nums"><?= number_format($stats['anchored']) ?></span>
                <span class="text-xs font-medium text-emerald-400">On-chain</span>
            </div>
            <div class="space-y-1 w-full">
                <div class="w-full bg-slate-800 rounded-md h-1.5 overflow-hidden">
                    <div class="bg-primary h-1.5 rounded-md" style="width: <?= (int)$anchorPct ?>%"></div>
                </div>
                <div class="flex items-center justify-between text-xs text-slate-300 font-normal tabular-nums gap-2">
                    <span><?= number_format($stats['active']) ?> ACTIVE</span>
                    <?php if ($stats['tampered'] > 0): ?>
                        <span class="text-rose-400 font-medium"><?= number_format($stats['tampered']) ?> cảnh báo</span>
                    <?php else: ?>
                        <span class="text-emerald-400 font-medium"><?= (int)$anchorPct ?>% đủ ĐK</span>
                    <?php endif; ?>
                </div>
            </div>
        </button>

        <!-- CARD 2: ELIGIBLE CANDIDATES -->
        <button type="button" onclick="window.setSegmentFilter('ELIGIBLE_ONLY')" class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-left w-full appearance-none cursor-pointer hover:border-emerald-300 transition-colors shadow-sm">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-slate-500">Đủ điều kiện cấp</span>
                <span class="st-kpi-icon rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
                    <span class="material-symbols-outlined">verified_user</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-slate-900 dark:text-white tabular-nums"><?= number_format($stats['eligible']) ?></span>
                <span class="text-xs text-slate-400 font-medium">sinh viên</span>
            </div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hoàn tất, điểm &ge; 5.0 &amp; lưu chiểu</p>
        </button>

        <!-- CARD 3: PIPELINE -->
        <button type="button" onclick="window.setSegmentFilter('PIPELINE')" class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-left w-full appearance-none cursor-pointer hover:border-amber-300 transition-colors shadow-sm">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-slate-500">Tiến trình xử lý</span>
                <span class="st-kpi-icon rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400">
                    <span class="material-symbols-outlined">pending_actions</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-slate-900 dark:text-white tabular-nums"><?= number_format($stats['pipeline']) ?></span>
                <span class="text-xs text-slate-400 font-medium">hồ sơ</span>
            </div>
            <p class="st-kpi-sub text-amber-700 dark:text-amber-400 font-medium">
                <?= $stats['pipeline'] > 0 ? 'BUILDING / chờ CONFIRMED' : 'Không có hồ sơ tồn đọng' ?>
            </p>
        </button>

        <!-- CARD 4: TOTAL CANDIDATES -->
        <button type="button" onclick="window.setSegmentFilter('all')" class="st-kpi-card bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-left w-full appearance-none cursor-pointer hover:border-primary transition-colors shadow-sm">
            <div class="st-kpi-head w-full">
                <span class="st-kpi-label text-slate-500">Tổng ứng viên</span>
                <span class="st-kpi-icon rounded-lg bg-blue-50 dark:bg-blue-950/60 text-primary dark:text-blue-400">
                    <span class="material-symbols-outlined">groups</span>
                </span>
            </div>
            <div class="st-kpi-metric-row">
                <span class="st-kpi-value text-slate-900 dark:text-white tabular-nums"><?= number_format($stats['total']) ?></span>
                <span class="text-xs text-slate-400 font-medium">sinh viên</span>
            </div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">
                Đã phát hành: <strong class="text-slate-800 dark:text-slate-200 font-semibold tabular-nums"><?= number_format($stats['active'] + $stats['issued']) ?></strong> chứng nhận
            </p>
        </button>
    </div>

    <!-- 4. ACTIVE MANAGEMENT PANEL (WHEN CANDIDATE SELECTED) -->
    <?php if ($selectedCandidate !== null):
        $cStatus = $selectedCandidate['credential_status'] ?? 'NOT_ELIGIBLE';
        $snapshotData = !empty($selectedCandidate['snapshot']) ? json_decode($selectedCandidate['snapshot'], true) : null;
        $signatureData = !empty($selectedCandidate['signature']) ? json_decode($selectedCandidate['signature'], true) : null;

        $candTrust = null;
        if (!empty($selectedCandidate['credential_id']) && in_array($cStatus, ['ISSUED', 'ACTIVE'], true)) {
            try {
                $candTrust = \SmartThesis\Modules\Trust\Presentation\TrustBridge::verifyIssuedCredential((string)$selectedCandidate['credential_id']);
            } catch (\Throwable) {
                $candTrust = null;
            }
        }
        $isTamperedCand = !empty($selectedCandidate['is_tampered']) || !empty($candTrust['tampered']) || (($candTrust['chain'] ?? '') === 'DATA_TAMPERED');
        $tamperReasonsCand = is_array($candTrust['tamper_reasons'] ?? null) ? $candTrust['tamper_reasons'] : [];
        $tamperDriftsCand = is_array($candTrust['tamper_drifts'] ?? null) ? $candTrust['tamper_drifts'] : [];
        $priorAnchorEvidence = is_array($candTrust['prior_anchor_evidence'] ?? null) ? $candTrust['prior_anchor_evidence'] : null;
        $isAnchored = !$isTamperedCand && ($candTrust['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED';
        $anchorEvidence = $isAnchored ? ($candTrust['evidence'] ?? null) : null;

        $r1 = $selectedCandidate['reg_status'] === 'completed';
        $finalScore = (float)($selectedCandidate['final_score'] ?? 0);
        $r2 = $selectedCandidate['grading_status'] === 'finalized' && $finalScore >= 5.0;
        $r3 = $selectedCandidate['final_submission_status'] === 'approved';
        $r4 = in_array($selectedCandidate['post_defense_status'] ?? '', ['not_required', 'verified'], true);
        $r5 = (int)$selectedCandidate['pending_appeals'] === 0;
        $isInternship = $selectedCandidate['topic_type'] === 'internship';
        $r6 = !$isInternship || empty($selectedCandidate['internship_status']) || ($selectedCandidate['internship_status'] === 'completed' && $selectedCandidate['internship_grading_status'] === 'finalized' && (bool)$selectedCandidate['internship_is_locked']);
        $passCount = ($r1 ? 1 : 0) + ($r2 ? 1 : 0) + ($r3 ? 1 : 0) + ($r4 ? 1 : 0) + ($r5 ? 1 : 0) + ($r6 ? 1 : 0);
    ?>
        <section id="credentialManagementSection" aria-label="Bảng điều khiển hồ sơ chứng nhận đã chọn" class="st-no-compact bg-slate-900 text-white rounded-xl p-5 sm:p-6 shadow-sm border border-slate-800 space-y-5">
            <!-- Panel Header -->
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-4 border-b border-slate-800">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/15 text-blue-200 font-mono font-semibold text-sm tabular-nums whitespace-nowrap shrink-0 mt-0.5">
                        #<?= (int)$selectedCandidate['registration_id'] ?>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl sm:text-2xl font-semibold text-white tracking-tight font-headline m-0">
                                <?= htmlE($selectedCandidate['student_name']) ?>
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-medium bg-white/10 text-blue-200 border border-white/10 tabular-nums">
                                <?= htmlE($selectedCandidate['mssv']) ?>
                            </span>
                            <?php if (!empty($selectedCandidate['class_name'])): ?>
                                <span class="text-xs text-slate-400 font-normal"><?= htmlE($selectedCandidate['class_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 font-normal leading-relaxed break-words mb-0">
                            <?= htmlE($selectedCandidate['topic_title']) ?>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <?php if ($isTamperedCand): ?>
                        <span class="px-2.5 py-1 rounded-md text-xs font-semibold font-mono bg-rose-500/25 text-rose-200 border border-rose-400/40" data-tamper-alert="true">
                            DATA_TAMPERED
                        </span>
                    <?php endif; ?>
                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold font-mono <?= match($cStatus) {
                        'ACTIVE' => 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30',
                        'ISSUED' => 'bg-blue-500/20 text-blue-300 border border-blue-400/30',
                        'GRADUATION_CONFIRMED' => 'bg-blue-500/20 text-blue-200 border border-blue-400/30',
                        'BUILDING' => 'bg-amber-500/20 text-amber-300 border border-amber-400/30',
                        'REVOKED' => 'bg-rose-500/25 text-rose-200 border border-rose-400/40',
                        default => 'bg-slate-500/20 text-slate-300 border border-slate-400/30'
                    } ?>">
                        <?= htmlE($cStatus) ?>
                    </span>
                    <a href="academic-credentials.php" aria-label="Đóng bảng thao tác" title="Đóng bảng thao tác" class="w-9 h-9 rounded-lg bg-white/5 hover:bg-white/15 text-slate-300 hover:text-white flex items-center justify-center transition-colors no-underline">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </a>
                </div>
            </div>

            <?php if ($isTamperedCand): ?>
                <div class="p-4 sm:p-5 rounded-xl bg-rose-950/70 border border-rose-500/40 text-rose-100 space-y-3" data-tamper-detail="true">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-sm font-semibold text-rose-200">
                            <span class="material-symbols-outlined text-[20px] text-rose-400 select-none" aria-hidden="true">gpp_bad</span>
                            <span>Cảnh báo toàn vẹn mật mã: Phát hiện hồ sơ sinh viên bị chỉnh sửa sau khi ký số</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach ($tamperReasonsCand as $rc): ?>
                                <span class="px-2 py-0.5 rounded-md bg-rose-500/25 border border-rose-400/35 font-mono text-xs font-medium text-rose-200"><?= htmlE($rc) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if (!empty($tamperDriftsCand)): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <?php
                            $driftLabels = [
                                'final_score' => 'Điểm tổng kết chốt sổ',
                                'topic_title' => 'Tên đề tài',
                                'track' => 'Luồng đào tạo',
                                'academic_status' => 'Trạng thái học vụ',
                            ];
                            foreach ($tamperDriftsCand as $fieldKey => $diff): ?>
                                <div class="p-3 rounded-lg bg-black/40 border border-rose-400/25 space-y-1">
                                    <div class="text-xs font-medium text-rose-300"><?= htmlE($driftLabels[$fieldKey] ?? $fieldKey) ?></div>
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="text-slate-400">Gốc đã ký Ed25519:</span>
                                        <strong class="text-emerald-300 font-mono break-all"><?= htmlE($diff['frozen'] ?? 'NULL') ?></strong>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="text-slate-400">CSDL hiện tại:</span>
                                        <strong class="text-rose-300 font-mono break-all"><?= htmlE($diff['live'] ?? 'NULL') ?></strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($priorAnchorEvidence && !empty($priorAnchorEvidence['tx_hash'])): ?>
                        <div class="p-3 rounded-xl bg-black/35 border border-white/10 text-[11px] font-mono space-y-1">
                            <div class="font-sans font-bold text-indigo-300 flex items-center justify-between gap-2">
                                <span>Bằng chứng Ethereum Sepolia Gốc (Lô #<?= (int)($priorAnchorEvidence['batch_id'] ?? 0) ?> • Block #<?= number_format((int)($priorAnchorEvidence['block_number'] ?? 0)) ?>) đối chiếu phát hiện sai lệch:</span>
                                <a href="https://sepolia.etherscan.io/tx/<?= htmlE($priorAnchorEvidence['tx_hash']) ?>" target="_blank" rel="noopener noreferrer" class="text-indigo-300 hover:text-white inline-flex items-center gap-0.5 no-underline shrink-0">
                                    Etherscan <span class="material-symbols-outlined text-[13px]">open_in_new</span>
                                </a>
                            </div>
                            <div class="text-slate-300 break-all">TX: <?= htmlE($priorAnchorEvidence['tx_hash']) ?></div>
                        </div>
                    <?php endif; ?>

                    <p class="text-[11px] text-rose-200/90 leading-relaxed m-0">
                        <strong>Khuyến nghị xử lý:</strong> Nếu đây là điều chỉnh điểm/tên đề tài hợp lệ theo quyết định của Hội đồng, Admin/Trưởng khoa hãy thực hiện <strong>Thu hồi (Revoke)</strong> phiên bản hiện tại bên dưới và <strong>Tái cấp phiên bản mới</strong>. Nếu là can thiệp CSDL trái phép, đối chiếu nhật ký <code>audit_logs</code> và khôi phục bản ghi gốc đúng theo bản snapshot đã ký.
                    </p>
                </div>
            <?php endif; ?>

            <!-- 5-Step Compact Stepper (No label truncation) -->
            <div class="relative z-10">
                <?php
                $steps = [
                    ['key' => 'NOT_ELIGIBLE', 'name' => '1. Khởi tạo', 'desc' => 'Đăng ký hợp lệ'],
                    ['key' => 'BUILDING', 'name' => '2. Tổng hợp', 'desc' => 'Đóng băng dữ liệu'],
                    ['key' => 'GRADUATION_CONFIRMED', 'name' => '3. Thẩm định', 'desc' => 'Xác nhận hoàn tất'],
                    ['key' => 'ISSUED', 'name' => '4. Ký Ed25519', 'desc' => 'Bản snapshot ký số'],
                    ['key' => 'ACTIVE', 'name' => '5. Kích hoạt', 'desc' => 'Tra cứu công khai'],
                ];
                $stepOrder = ['NOT_ELIGIBLE' => 1, 'BUILDING' => 2, 'GRADUATION_CONFIRMED' => 3, 'ISSUED' => 4, 'ACTIVE' => 5];
                $currentStepNum = $stepOrder[$cStatus] ?? 1;
                ?>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                    <?php foreach ($steps as $index => $s):
                        $stepIndex = $index + 1;
                        $isDone = $stepIndex < $currentStepNum;
                        $isCurrent = $stepIndex === $currentStepNum;
                    ?>
                        <div class="p-3 rounded-xl border transition-all <?= $isCurrent ? 'bg-indigo-600/30 border-indigo-400 text-white' : ($isDone ? 'bg-emerald-950/30 border-emerald-500/30 text-emerald-300' : 'bg-white/5 border-white/10 text-slate-400') ?>">
                            <div class="flex items-center gap-2 mb-0.5">
                                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0 <?= $isCurrent ? 'bg-white text-indigo-900' : ($isDone ? 'bg-emerald-500 text-white' : 'bg-white/10 text-slate-300') ?>">
                                    <?= $isDone ? '✓' : (int)$stepIndex ?>
                                </span>
                                <span class="text-xs font-bold leading-tight"><?= htmlE($s['name']) ?></span>
                            </div>
                            <p class="text-[11px] opacity-80 pl-7"><?= htmlE($s['desc']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2-Column Split: Authoritative Checklist (Left) + Action & Provenance (Right) -->
            <div class="relative z-10 grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                <!-- Left: 6 Authoritative Invariants -->
                <div class="xl:col-span-7 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-xs font-semibold text-blue-300 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">fact_check</span>
                            <span>Tiêu chí thẩm định (Authoritative Invariants)</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-medium tabular-nums <?= $passCount === 6 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-amber-500/20 text-amber-300 border border-amber-400/30' ?>">
                            <?= (int)$passCount ?>/6 tiêu chí đạt
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <div class="p-3 rounded-lg bg-white/5 border border-white/10 flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[18px] mt-0.5 <?= $r1 ? 'text-emerald-400' : 'text-rose-400' ?>"><?= $r1 ? 'check_circle' : 'cancel' ?></span>
                            <div class="min-w-0">
                                <div class="font-medium text-white">Trạng thái đề tài: <span class="font-mono uppercase"><?= htmlE($selectedCandidate['reg_status']) ?></span></div>
                                <div class="text-xs text-slate-400 mt-0.5">Yêu cầu: <code class="px-1.5 py-0.5 rounded bg-white/10 text-blue-200 font-mono text-[11px]">completed</code></div>
                            </div>
                        </div>

                        <div class="p-3 rounded-lg bg-white/5 border border-white/10 flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[18px] mt-0.5 <?= $r2 ? 'text-emerald-400' : 'text-rose-400' ?>"><?= $r2 ? 'check_circle' : 'cancel' ?></span>
                            <div class="min-w-0">
                                <div class="font-medium text-white">Điểm chốt: <span class="text-blue-300 font-semibold tabular-nums"><?= number_format($finalScore, 2) ?></span> (<?= htmlE($selectedCandidate['grading_status'] ?? 'pending') ?>)</div>
                                <div class="text-xs text-slate-400 mt-0.5">Yêu cầu: <code class="px-1.5 py-0.5 rounded bg-white/10 text-blue-200 font-mono text-[11px]">finalized</code> và &ge; 5.0</div>
                            </div>
                        </div>

                        <div class="p-3 rounded-lg bg-white/5 border border-white/10 flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[18px] mt-0.5 <?= $r3 ? 'text-emerald-400' : 'text-rose-400' ?>"><?= $r3 ? 'check_circle' : 'cancel' ?></span>
                            <div class="min-w-0">
                                <div class="font-medium text-white">Bản lưu chiểu: <span class="font-mono uppercase"><?= htmlE($selectedCandidate['final_submission_status'] ?? 'none') ?></span></div>
                                <div class="text-xs text-slate-400 mt-0.5">Yêu cầu: <code class="px-1.5 py-0.5 rounded bg-white/10 text-blue-200 font-mono text-[11px]">approved</code></div>
                            </div>
                        </div>

                        <div class="p-3 rounded-lg bg-white/5 border border-white/10 flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[18px] mt-0.5 <?= $r4 ? 'text-emerald-400' : 'text-rose-400' ?>"><?= $r4 ? 'check_circle' : 'cancel' ?></span>
                            <div class="min-w-0">
                                <div class="font-medium text-white">Hậu hội đồng: <span class="font-mono uppercase"><?= htmlE($selectedCandidate['post_defense_status'] ?? 'not_required') ?></span></div>
                                <div class="text-xs text-slate-400 mt-0.5">Yêu cầu: <code class="px-1.5 py-0.5 rounded bg-white/10 text-blue-200 font-mono text-[11px]">verified</code> / <code class="px-1.5 py-0.5 rounded bg-white/10 text-blue-200 font-mono text-[11px]">not_required</code></div>
                            </div>
                        </div>

                        <div class="p-3 rounded-lg bg-white/5 border border-white/10 flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[18px] mt-0.5 <?= $r5 ? 'text-emerald-400' : 'text-rose-400' ?>"><?= $r5 ? 'check_circle' : 'cancel' ?></span>
                            <div class="min-w-0">
                                <div class="font-medium text-white">Đơn phúc khảo: <?= (int)$selectedCandidate['pending_appeals'] ?> đang chờ</div>
                                <div class="text-xs text-slate-400 mt-0.5">Yêu cầu: Không còn đơn đang mở</div>
                            </div>
                        </div>

                        <div class="p-3 rounded-lg bg-white/5 border border-white/10 flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[18px] mt-0.5 <?= $r6 ? 'text-emerald-400' : 'text-rose-400' ?>"><?= $r6 ? 'check_circle' : 'cancel' ?></span>
                            <div class="min-w-0">
                                <div class="font-medium text-white">Loại hình: <span><?= $isInternship ? 'Thực tập DN' : 'Khóa luận TN' ?></span></div>
                                <div class="text-xs text-slate-400 mt-0.5"><?= $isInternship ? 'Hoàn tất & đã khóa điểm doanh nghiệp' : 'Hồ sơ khóa luận chính quy' ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Unified Lifecycle Action & Blockchain Panel -->
                <div class="xl:col-span-5 bg-black/40 border border-slate-800 rounded-xl p-4 space-y-4">
                    <div>
                        <div class="text-xs font-semibold text-blue-300">Thao tác vòng đời chứng nhận</div>
                        <p class="text-xs font-normal text-slate-200 mt-1">
                            <?= match($cStatus) {
                                'NOT_ELIGIBLE' => 'Bước 2: Tổng hợp và đóng băng hồ sơ học thuật (BUILD).',
                                'BUILDING' => 'Bước 3: Thẩm định và xác nhận hoàn tất tốt nghiệp (CONFIRM).',
                                'GRADUATION_CONFIRMED' => 'Bước 4: Ký số Ed25519 và sinh mã tra cứu công khai (ISSUE).',
                                'ISSUED' => 'Bước 5: Kích hoạt tra cứu công khai trên cổng xác minh (ACTIVATE).',
                                'ACTIVE' => 'Chứng nhận đang có hiệu lực công khai trên Cổng xác minh.',
                                'REVOKED' => 'Chứng nhận đã bị thu hồi (REVOKED) và mất hiệu lực tra cứu công khai.',
                                default => 'Khởi tạo hồ sơ chứng nhận.'
                            } ?>
                        </p>
                    </div>

                    <?php if ($cStatus === 'REVOKED' && !empty($selectedCandidate['revocation'])): ?>
                        <div class="p-3.5 rounded-xl bg-rose-500/15 border border-rose-400/30 text-xs text-rose-100 space-y-1">
                            <div class="font-bold text-rose-200 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px]">gavel</span>
                                Đã thu hồi lúc <?= htmlE($selectedCandidate['revocation']['revoked_at'] ?? '') ?>
                            </div>
                            <p class="m-0 text-rose-100/90">Lý do: <?= htmlE($selectedCandidate['revocation']['reason'] ?? '') ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="flex flex-wrap items-center gap-2">
                        <?php if ($cStatus === 'NOT_ELIGIBLE'): ?>
                            <form method="post" class="inline">
                                <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="registration_id" value="<?= (int)$selectedCandidate['registration_id'] ?>">
                                <input type="hidden" name="action" value="build">
                                <button type="submit" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold text-xs shadow-md transition-all flex items-center gap-1.5 border-none cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">build</span>
                                    Tổng hợp hồ sơ (Build)
                                </button>
                            </form>
                        <?php elseif ($cStatus === 'BUILDING'): ?>
                            <form method="post" class="inline">
                                <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="registration_id" value="<?= (int)$selectedCandidate['registration_id'] ?>">
                                <input type="hidden" name="action" value="confirm">
                                <button type="submit" <?= !$selectedCandidate['is_eligible'] ? 'disabled' : '' ?> class="px-4 py-2.5 <?= $selectedCandidate['is_eligible'] ? 'bg-indigo-600 hover:bg-indigo-500 text-white shadow-md cursor-pointer' : 'bg-slate-800 text-slate-500 cursor-not-allowed opacity-60' ?> rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 border-none">
                                    <span class="material-symbols-outlined text-[16px]">verified</span>
                                    Xác nhận hoàn tất (Confirm)
                                </button>
                            </form>
                        <?php elseif ($cStatus === 'GRADUATION_CONFIRMED'): ?>
                            <form method="post" class="inline">
                                <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="registration_id" value="<?= (int)$selectedCandidate['registration_id'] ?>">
                                <input type="hidden" name="action" value="issue">
                                <button type="submit" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl font-bold text-xs shadow-md transition-all flex items-center gap-1.5 border-none cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">key</span>
                                    Ký số Ed25519 (Issue)
                                </button>
                            </form>
                        <?php elseif ($cStatus === 'ISSUED'): ?>
                            <form method="post" class="inline">
                                <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="registration_id" value="<?= (int)$selectedCandidate['registration_id'] ?>">
                                <input type="hidden" name="action" value="activate">
                                <button type="submit" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold text-xs shadow-md transition-all flex items-center gap-1.5 border-none cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">lock_open</span>
                                    Kích hoạt công khai (Activate)
                                </button>
                            </form>
                        <?php elseif ($cStatus === 'ACTIVE'): ?>
                            <a href="<?= BASE_URL ?>/verify-academic-credential.php?token=<?= htmlE($selectedCandidate['verification_id']) ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold text-xs shadow-md transition-all flex items-center gap-1.5 no-underline">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                                Tra cứu công khai
                            </a>
                            <button type="button" data-copy-token="<?= htmlE($selectedCandidate['verification_id']) ?>" onclick="window.copyToken(this.getAttribute('data-copy-token'))" class="px-3.5 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 border-none cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">content_copy</span>
                                Sao chép Token
                            </button>
                        <?php elseif ($cStatus === 'REVOKED' && CredentialLifecyclePolicy::mayRevoke($actorRole)): ?>
                            <a href="<?= BASE_URL ?>/verify-academic-credential.php?token=<?= htmlE($selectedCandidate['verification_id']) ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 bg-rose-600/30 hover:bg-rose-600/50 text-rose-100 rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 no-underline border border-rose-400/30">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                                Kiểm tra cổng công khai (REVOKED)
                            </a>
                            <form method="post" class="inline">
                                <?= CsrfManager::getFieldHtml() ?>
                                <input type="hidden" name="registration_id" value="<?= (int)$selectedCandidate['registration_id'] ?>">
                                <input type="hidden" name="action" value="reissue">
                                <button type="submit" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold text-xs shadow-md transition-all flex items-center gap-1.5 border-none cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">autorenew</span>
                                    Tái cấp phiên bản mới (v<?= (int)$selectedCandidate['credential_version'] + 1 ?>)
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <?php if (in_array($cStatus, ['ISSUED', 'ACTIVE'], true) && CredentialLifecyclePolicy::mayRevoke($actorRole)): ?>
                        <form method="post" class="pt-3 border-t border-white/10 space-y-2" onsubmit="return confirm('Xác nhận THU HỒI chứng nhận này? Hành động sẽ ghi audit log và vô hiệu hóa tra cứu công khai.');">
                            <?= CsrfManager::getFieldHtml() ?>
                            <input type="hidden" name="registration_id" value="<?= (int)$selectedCandidate['registration_id'] ?>">
                            <input type="hidden" name="action" value="revoke">
                            <div class="text-xs font-semibold text-rose-300">Thu hồi chứng nhận (Admin / Trưởng khoa)</div>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" id="cred-revoke-reason" name="reason" aria-label="Lý do thu hồi chứng nhận" required placeholder="Nhập lý do thu hồi (VD: Đính chính điểm học vụ)..." class="flex-1 min-h-[2.5rem] px-3 py-2 rounded-lg bg-white/10 border border-white/15 text-xs text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-400/40">
                                <button type="submit" class="px-3.5 py-2 min-h-[2.5rem] bg-rose-600 hover:bg-rose-500 text-white rounded-lg font-medium text-xs shadow-sm transition-colors flex items-center justify-center gap-1.5 border-none cursor-pointer shrink-0">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">block</span>
                                    Thu hồi (Revoke)
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <?php if ($cStatus === 'ACTIVE' || $cStatus === 'ISSUED'): ?>
                        <div class="pt-3 border-t border-white/10 space-y-3">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px] select-none <?= $isTamperedCand ? 'text-rose-400' : ($isAnchored ? 'text-emerald-400' : 'text-amber-300') ?>" aria-hidden="true"><?= $isTamperedCand ? 'gpp_bad' : ($isAnchored ? 'token' : 'link_off') ?></span>
                                    <span class="text-xs font-semibold text-white">Ethereum Sepolia (ID: 11155111)</span>
                                </div>
                                <?php if ($isTamperedCand): ?>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-rose-500/25 text-rose-200 border border-rose-400/40">Khóa neo — bị chỉnh sửa</span>
                                <?php elseif ($isAnchored): ?>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">Đã xác thực On-chain</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-500/20 text-amber-300 border border-amber-400/30">Chưa neo On-chain</span>
                                <?php endif; ?>
                            </div>

                            <?php if ($isTamperedCand): ?>
                                <p class="text-xs text-rose-200/90 leading-relaxed font-sans">
                                    Không thể xác thực On-Chain hoặc phát hành giao dịch mới cho hồ sơ đang có sai lệch dữ liệu so với bản ký số Ed25519 gốc.
                                </p>
                            <?php elseif ($isAnchored && $anchorEvidence): ?>
                                <div class="space-y-2 text-[11px] font-mono">
                                    <div class="p-2.5 rounded-lg bg-white/5 border border-white/10">
                                        <div class="flex items-center justify-between text-blue-300 font-sans font-medium mb-1">
                                            <span>Tx Hash</span>
                                            <div class="flex items-center gap-2">
                                                <a href="https://sepolia.etherscan.io/tx/<?= htmlE($anchorEvidence['tx_hash']) ?>" target="_blank" rel="noopener noreferrer" class="text-blue-300 hover:text-white inline-flex items-center gap-0.5 no-underline">
                                                    Etherscan <span class="material-symbols-outlined text-[13px]">open_in_new</span>
                                                </a>
                                                <button type="button" data-copy-token="<?= htmlE($anchorEvidence['tx_hash']) ?>" onclick="window.copyToken(this.getAttribute('data-copy-token'))" aria-label="Sao chép Tx Hash" class="text-slate-400 hover:text-white bg-transparent border-none cursor-pointer p-0">
                                                    <span class="material-symbols-outlined text-[14px]">content_copy</span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="text-emerald-300 break-all select-all"><?= htmlE($anchorEvidence['tx_hash']) ?></div>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-white/5 border border-white/10">
                                        <div class="flex items-center justify-between text-blue-300 font-sans font-medium mb-1">
                                            <span>Merkle Root (Lô #<?= (int)($anchorEvidence['batch_id'] ?? 0) ?> · Block #<?= number_format((int)($anchorEvidence['block_number'] ?? 0)) ?>)</span>
                                            <button type="button" data-copy-token="<?= htmlE($anchorEvidence['merkle_root']) ?>" onclick="window.copyToken(this.getAttribute('data-copy-token'))" aria-label="Sao chép Merkle Root" class="text-slate-400 hover:text-white bg-transparent border-none cursor-pointer p-0">
                                                <span class="material-symbols-outlined text-[14px]">content_copy</span>
                                            </button>
                                        </div>
                                        <div class="text-slate-300 break-all select-all"><?= htmlE($anchorEvidence['merkle_root']) ?></div>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-400 font-sans text-xs px-1">
                                        <span>Gas: <strong class="text-white font-mono"><?= number_format((int)($anchorEvidence['gas_used'] ?? 0)) ?></strong> (<?= htmlE($anchorEvidence['actual_fee_eth'] ?? '0') ?> ETH)</span>
                                        <span class="font-mono"><?= htmlE($anchorEvidence['block_timestamp'] ?? '') ?></span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-xs text-amber-200/90 leading-relaxed font-sans">
                                    Hồ sơ đã có chữ ký số Ed25519 nhưng chưa neo lên Sepolia. Hệ thống chỉ ghi nhận băm mật mã ẩn danh (Zero-PII) theo chuẩn RFC 8785.
                                </p>
                            <?php endif; ?>

                            <?php if ($cStatus === 'ACTIVE' && !$isTamperedCand && CredentialLifecyclePolicy::mayAnchor((string)$actorRole)): ?>
                                <form method="post" class="inline-block">
                                    <?= CsrfManager::getFieldHtml() ?>
                                    <input type="hidden" name="registration_id" value="<?= (int)$selectedCandidate['registration_id'] ?>">
                                    <input type="hidden" name="action" value="anchor_blockchain">
                                    <?php if (!$isAnchored): ?>
                                        <button type="submit" class="px-4 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg font-medium text-xs shadow-sm transition-colors flex items-center gap-1.5 border-none cursor-pointer">
                                            <span class="material-symbols-outlined text-[16px]">token</span>
                                            Ký &amp; neo chuỗi khối (Sepolia)
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="px-3.5 py-2 bg-white/10 hover:bg-white/20 text-blue-200 rounded-lg font-medium text-xs transition-colors flex items-center gap-1.5 border-none cursor-pointer">
                                            <span class="material-symbols-outlined text-[15px]">sync</span>
                                            Xác thực lại On-chain
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php elseif ($cStatus === 'ACTIVE'): ?>
                                <p class="text-[11px] text-slate-400 font-sans">
                                    Chỉ Quản trị viên (Admin) hoặc Trưởng khoa (Dean) mới có quyền phát hành giao dịch neo chuỗi khối Sepolia.
                                </p>
                            <?php endif; ?>

                            <div class="flex items-start gap-2 text-[11px] text-slate-400 font-sans pt-1">
                                <span class="material-symbols-outlined text-[15px] text-emerald-400 shrink-0 mt-0.5">shield</span>
                                <span><strong class="text-slate-300">Zero-PII:</strong> Chỉ ghi nhận URN băm mật mã HMAC-SHA256 lên hợp đồng thông minh, không đưa PII lên chuỗi khối.</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Collapsible Canonical Cryptographic Envelope -->
            <?php if (!empty($selectedCandidate['verification_id']) || !empty($selectedCandidate['snapshot'])): ?>
                <div class="relative z-10 pt-3 border-t border-slate-800">
                    <details class="group/crypto">
                        <summary class="text-xs font-semibold text-blue-300 cursor-pointer flex items-center justify-between list-none">
                            <span class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[17px]">fingerprint</span>
                                Bằng chứng Mật mã &amp; Canonical Snapshot (RFC 8785)
                            </span>
                            <span class="material-symbols-outlined text-[18px] group-open/crypto:rotate-180 transition-transform">expand_more</span>
                        </summary>
                        <div class="mt-3 p-4 rounded-xl bg-black/50 border border-white/10 text-xs font-mono space-y-3">
                            <?php if (!empty($selectedCandidate['verification_id'])): ?>
                                <div>
                                    <div class="text-slate-400 font-bold mb-1 font-sans">Verification Token:</div>
                                    <div class="p-2 rounded-xl bg-white/5 text-emerald-300 break-all select-all flex items-center justify-between gap-2">
                                        <span><?= htmlE($selectedCandidate['verification_id']) ?></span>
                                        <button type="button" data-copy-token="<?= htmlE($selectedCandidate['verification_id']) ?>" onclick="window.copyToken(this.getAttribute('data-copy-token'))" aria-label="Sao chép Verification Token" class="text-slate-400 hover:text-white shrink-0 bg-transparent border-none cursor-pointer">
                                            <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($selectedCandidate['snapshot_hash'])): ?>
                                <div>
                                    <div class="text-slate-400 font-bold mb-1 font-sans">Snapshot SHA-256 Digest:</div>
                                    <div class="p-2 rounded-xl bg-white/5 text-indigo-300 break-all select-all"><?= htmlE($selectedCandidate['snapshot_hash']) ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($signatureData): ?>
                                <div>
                                    <div class="text-slate-400 font-bold mb-1 font-sans">Chữ ký số (<?= htmlE($signatureData['algorithm'] ?? 'Ed25519') ?> • Key: <?= htmlE($signatureData['key_id'] ?? 'default') ?>):</div>
                                    <div class="p-2 rounded-xl bg-white/5 text-slate-300 break-all select-all text-[11px]"><?= htmlE($signatureData['signature'] ?? '') ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($snapshotData): ?>
                                <div>
                                    <div class="text-slate-400 font-bold mb-1 font-sans">Canonical Snapshot JSON:</div>
                                    <pre class="p-3 rounded-xl bg-slate-950 text-slate-300 overflow-x-auto text-[11px] leading-relaxed"><?= htmlE(json_encode($snapshotData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                </div>
                            <?php endif; ?>
                        </div>
                    </details>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- 5. COMPACT STICKY CONTROL TOOLBAR -->
    <div class="sticky top-4 z-40 bg-white dark:bg-slate-900 p-3 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col xl:flex-row flex-wrap items-stretch xl:items-center justify-between gap-3 min-w-0 max-w-full">
        <!-- Segmented Control -->
        <div class="flex flex-wrap items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800/70 rounded-lg border border-slate-200/80 dark:border-slate-700/50 w-full xl:w-auto max-w-full">
            <button type="button" onclick="window.setSegmentFilter('all')" id="seg-all" class="seg-btn px-3 py-1.5 rounded-lg text-xs font-medium <?= $credSegment === 'all' ? 'text-slate-900 dark:text-white bg-white dark:bg-slate-700 shadow-sm font-semibold' : 'text-slate-500 bg-transparent' ?> hover:text-slate-900 dark:hover:text-white transition-colors whitespace-nowrap border-none cursor-pointer">
                Tất cả (<?= (int)$stats['total'] ?>)
            </button>
            <button type="button" onclick="window.setSegmentFilter('ELIGIBLE_ONLY')" id="seg-ELIGIBLE_ONLY" class="seg-btn px-3 py-1.5 rounded-lg text-xs font-medium <?= $credSegment === 'ELIGIBLE_ONLY' ? 'text-slate-900 dark:text-white bg-white dark:bg-slate-700 shadow-sm font-semibold' : 'text-slate-500 bg-transparent' ?> hover:text-slate-900 dark:hover:text-white transition-colors whitespace-nowrap border-none cursor-pointer">
                Đủ ĐK (<?= (int)$stats['eligible'] ?>)
            </button>
            <button type="button" onclick="window.setSegmentFilter('ACTIVE')" id="seg-ACTIVE" class="seg-btn px-3 py-1.5 rounded-lg text-xs font-medium <?= $credSegment === 'ACTIVE' ? 'text-slate-900 dark:text-white bg-white dark:bg-slate-700 shadow-sm font-semibold' : 'text-slate-500 bg-transparent' ?> hover:text-slate-900 dark:hover:text-white transition-colors whitespace-nowrap border-none cursor-pointer">
                ACTIVE (<?= (int)$stats['active'] ?>)
            </button>
            <button type="button" onclick="window.setSegmentFilter('ISSUED')" id="seg-ISSUED" class="seg-btn px-3 py-1.5 rounded-lg text-xs font-medium <?= $credSegment === 'ISSUED' ? 'text-slate-900 dark:text-white bg-white dark:bg-slate-700 shadow-sm font-semibold' : 'text-slate-500 bg-transparent' ?> hover:text-slate-900 dark:hover:text-white transition-colors whitespace-nowrap border-none cursor-pointer">
                Đã ký số (<?= (int)$stats['issued'] ?>)
            </button>
            <button type="button" onclick="window.setSegmentFilter('ON_CHAIN')" id="seg-ON_CHAIN" class="seg-btn px-3 py-1.5 rounded-lg text-xs font-medium <?= $credSegment === 'ON_CHAIN' ? 'text-slate-900 dark:text-white bg-white dark:bg-slate-700 shadow-sm font-semibold' : 'text-slate-500 bg-transparent' ?> hover:text-slate-900 dark:hover:text-white transition-colors whitespace-nowrap border-none cursor-pointer">
                On-chain (<?= (int)$stats['anchored'] ?>)
            </button>
            <button type="button" onclick="window.setSegmentFilter('TAMPERED')" id="seg-TAMPERED" class="seg-btn px-3 py-1.5 rounded-lg text-xs font-medium <?= $credSegment === 'TAMPERED' ? 'bg-white dark:bg-slate-700 shadow-sm text-rose-600 font-semibold' : ($stats['tampered'] > 0 ? 'text-rose-600 dark:text-rose-400 bg-transparent' : 'text-slate-500 bg-transparent') ?> hover:text-rose-700 dark:hover:text-rose-300 transition-colors whitespace-nowrap border-none cursor-pointer">
                Cảnh báo toàn vẹn (<?= (int)$stats['tampered'] ?>)
            </button>
            <button type="button" onclick="window.setSegmentFilter('PIPELINE')" id="seg-PIPELINE" class="seg-btn px-3 py-1.5 rounded-lg text-xs font-medium <?= $credSegment === 'PIPELINE' ? 'text-slate-900 dark:text-white bg-white dark:bg-slate-700 shadow-sm font-semibold' : 'text-slate-500 bg-transparent' ?> hover:text-slate-900 dark:hover:text-white transition-colors whitespace-nowrap border-none cursor-pointer">
                Xử lý (<?= (int)$stats['pipeline'] ?>)
            </button>
        </div>

        <input type="hidden" id="statusFilter" value="<?= htmlE($credSegment) ?>">

        <!-- Search, Track & Reset -->
        <div class="flex flex-wrap items-center gap-2 w-full xl:w-auto xl:flex-1 min-w-0 justify-end">
            <div class="relative flex-1 min-w-[190px] xl:max-w-sm">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[17px] pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="tableSearchInput" aria-label="Tìm kiếm sinh viên, MSSV, đề tài hoặc mã đăng ký" value="<?= htmlE($credSearch) ?>" oninput="window.filterTable()" onkeydown="if(event.key==='Enter'){event.preventDefault();window.applyServerFilters(1);}" placeholder="Tìm tên, MSSV, #Mã ĐK, đề tài, token…"
                       class="w-full min-h-[2.375rem] pl-10 pr-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" />
            </div>

            <div class="relative shrink-0">
                <select id="trackFilter" aria-label="Lọc theo loại hình" onchange="window.applyServerFilters(1)" class="appearance-none min-h-[2.375rem] pl-3 pr-8 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors cursor-pointer">
                    <option value="all" <?= $credTrack === 'all' ? 'selected' : '' ?>>Tất cả loại</option>
                    <option value="thesis" <?= $credTrack === 'thesis' ? 'selected' : '' ?>>KLTN</option>
                    <option value="internship" <?= $credTrack === 'internship' ? 'selected' : '' ?>>Thực tập DN</option>
                </select>
                <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">expand_more</span>
            </div>

            <button type="button" onclick="window.resetFilters()" aria-label="Đặt lại bộ lọc" title="Đặt lại bộ lọc" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 hover:text-slate-800 dark:hover:text-slate-200 flex items-center justify-center shrink-0 transition-colors border-none cursor-pointer">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">refresh</span>
            </button>
        </div>
    </div>

    <!-- 6. ZERO-OVERFLOW 6-COLUMN MASTER TABLE + CLIENT-SIDE PAGINATION -->
    <div class="st-no-compact bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto no-scrollbar" id="credentialsTableWrap">
            <table class="w-full min-w-[820px] xl:min-w-0 text-left border-collapse table-fixed" id="credentialsTable">
                <colgroup>
                    <col style="width: 22%;">
                    <col style="width: 27%;">
                    <col style="width: 11%;">
                    <col style="width: 14%;">
                    <col style="width: 11%;">
                    <col style="width: 15%;">
                </colgroup>
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 text-xs font-medium text-slate-500 bg-slate-50 dark:bg-slate-800/40">
                        <th class="py-3 px-4 font-medium">Sinh viên &amp; mã ĐK</th>
                        <th class="py-3 px-3 font-medium">Đề tài &amp; loại hình</th>
                        <th class="py-3 px-3 font-medium">Điểm &amp; ĐK</th>
                        <th class="py-3 px-3 font-medium">Trạng thái &amp; token</th>
                        <th class="py-3 px-3 font-medium">Chuỗi khối</th>
                        <th class="py-3 px-4 text-right font-medium">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-xs">
                    <?php if (empty($allRegistrations)): ?>
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <span class="material-symbols-outlined text-4xl block mx-auto mb-2 text-slate-300 dark:text-slate-600">inbox</span>
                                Không có hồ sơ đăng ký đề tài nào trong hệ thống.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($allRegistrations as $item):
                            $cState = $item['credential_status'] ?? 'NOT_ELIGIBLE';
                            $score = (float)($item['final_score'] ?? 0);
                            $isSelected = $selectedId === (int)$item['registration_id'];
                            $t = $item['trust'] ?? null;
                            $isTamperedRow = !empty($item['is_tampered']);
                            $isChainVerified = !$isTamperedRow && ($t['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED';
                            $txHash = $t['evidence']['tx_hash'] ?? '';
                            $avatarChar = mb_substr(trim((string)($item['student_name'] ?? 'S')), 0, 1, 'UTF-8');
                        ?>
                            <tr class="candidate-row hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors <?= $isSelected ? 'bg-blue-50/60 dark:bg-blue-950/40' : '' ?>"
                                data-filtered="1"
                                data-regid="<?= (int)$item['registration_id'] ?>"
                                data-student="<?= htmlE(mb_strtolower($item['student_name'] . ' ' . $item['mssv'] . ' #' . $item['registration_id'], 'UTF-8')) ?>"
                                data-topic="<?= htmlE(mb_strtolower($item['topic_title'], 'UTF-8')) ?>"
                                data-status="<?= htmlE($cState) ?>"
                                data-track="<?= htmlE($item['topic_type']) ?>"
                                data-eligible="<?= $item['is_eligible'] ? '1' : '0' ?>"
                                data-chain="<?= $isChainVerified ? '1' : '0' ?>"
                                data-tampered="<?= $isTamperedRow ? '1' : '0' ?>"
                                data-token="<?= htmlE($item['verification_id'] ?? '') ?>">

                                <!-- Col 1: Sinh viên & Mã ĐK -->
                                <td class="py-3 px-4 align-top">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-lg bg-slate-900 text-white dark:bg-primary-600 font-semibold flex items-center justify-center text-xs shrink-0">
                                            <?= htmlE($avatarChar) ?>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="font-semibold text-slate-900 dark:text-white leading-snug truncate" title="<?= htmlE($item['student_name']) ?>">
                                                <?= htmlE($item['student_name']) ?>
                                            </div>
                                            <div class="flex items-center flex-wrap gap-1.5 mt-0.5 text-xs text-slate-500 font-mono tabular-nums">
                                                <span class="font-medium text-primary dark:text-blue-400"><?= htmlE($item['mssv']) ?></span>
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-medium">#<?= (int)$item['registration_id'] ?></span>
                                                <?php if (!empty($item['class_name'])): ?>
                                                    <span class="truncate font-sans text-slate-400"><?= htmlE($item['class_name']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Col 2: Đề tài & Loại hình -->
                                <td class="py-3 px-3 align-top">
                                    <div class="font-medium text-slate-800 dark:text-slate-200 line-clamp-2 leading-snug" title="<?= htmlE($item['topic_title']) ?>">
                                        <?= htmlE($item['topic_title']) ?>
                                    </div>
                                    <div class="flex items-center flex-wrap gap-1.5 mt-1">
                                        <?php if ($item['topic_type'] === 'internship'): ?>
                                            <span class="inline-flex items-center gap-0.5 text-xs font-medium px-2 py-0.5 rounded-md bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200">
                                                TTTN
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-0.5 text-xs font-medium px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/60 text-primary dark:text-blue-300 border border-blue-200">
                                                KLTN
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($item['lecturer_name'])): ?>
                                            <span class="text-xs text-slate-400 truncate max-w-[160px]" title="<?= htmlE($item['lecturer_name']) ?>">GV: <?= htmlE($item['lecturer_name']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Col 3: Điểm & ĐK -->
                                <td class="py-3 px-3 align-top">
                                    <div class="flex items-baseline gap-1 tabular-nums">
                                        <?php if ($score > 0): ?>
                                            <span class="text-sm font-semibold <?= $score >= 8.5 ? 'text-emerald-600' : ($score >= 7.0 ? 'text-primary' : ($score >= 5.0 ? 'text-amber-600' : 'text-rose-600')) ?>">
                                                <?= number_format($score, 2) ?>
                                            </span>
                                            <span class="text-xs text-slate-400 font-medium">/10</span>
                                        <?php else: ?>
                                            <span class="text-xs text-slate-400 font-medium">Chưa có</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-1">
                                        <?php if ($item['is_eligible']): ?>
                                            <span class="inline-flex items-center gap-0.5 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md">
                                                <span class="material-symbols-outlined text-[12px]">check_circle</span> Đủ ĐK
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-0.5 text-xs font-medium text-slate-500 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md">
                                                Chưa đủ ĐK
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Col 4: Trạng thái & Mã tra cứu -->
                                <td class="py-3 px-3 align-top">
                                    <div>
                                        <?php if ($isTamperedRow): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium bg-rose-100 text-rose-800 border border-rose-300" data-tamper-badge="true">
                                                <span class="w-1.5 h-1.5 rounded-md bg-rose-600"></span> Bị chỉnh sửa
                                            </span>
                                        <?php elseif ($cState === 'ACTIVE'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-md bg-emerald-500"></span> ACTIVE
                                            </span>
                                        <?php elseif ($cState === 'REVOKED'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-md bg-rose-500"></span> REVOKED
                                            </span>
                                        <?php elseif ($cState === 'ISSUED'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                                Đã ký số
                                            </span>
                                        <?php elseif ($cState === 'GRADUATION_CONFIRMED'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-blue-50 text-primary border border-blue-200">
                                                CONFIRMED
                                            </span>
                                        <?php elseif ($cState === 'BUILDING'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                                BUILDING
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-500">
                                                Chưa cấp
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($item['verification_id'])): ?>
                                        <div class="flex items-center gap-1 mt-1 font-mono text-xs text-slate-500">
                                            <span class="truncate max-w-[95px]" title="<?= htmlE($item['verification_id']) ?>">
                                                <?= htmlE(substr($item['verification_id'], 0, 6)) ?>…<?= htmlE(substr($item['verification_id'], -4)) ?>
                                            </span>
                                            <button type="button" data-copy-token="<?= htmlE($item['verification_id']) ?>" onclick="window.copyToken(this.getAttribute('data-copy-token'))" aria-label="Sao chép mã xác minh" title="Sao chép Token" class="text-slate-400 hover:text-primary p-0.5 bg-transparent border-none cursor-pointer">
                                                <span class="material-symbols-outlined text-[14px]">content_copy</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Col 5: Chuỗi khối -->
                                <td class="py-3 px-3 align-top">
                                    <?php if ($isTamperedRow): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                            DATA_TAMPERED
                                        </span>
                                    <?php elseif ($isChainVerified && !empty($txHash)): ?>
                                        <div class="flex items-center gap-1">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Sepolia
                                            </span>
                                            <a href="https://sepolia.etherscan.io/tx/<?= htmlE($txHash) ?>" target="_blank" rel="noopener noreferrer" aria-label="Xem giao dịch trên Etherscan" title="Xem Etherscan: <?= htmlE($txHash) ?>" class="text-primary hover:text-blue-600 inline-flex items-center">
                                                <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                                            </a>
                                        </div>
                                    <?php elseif ($cState === 'ACTIVE'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                            Chờ neo
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-300 dark:text-slate-600">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Col 6: Thao tác (Always visible) -->
                                <td class="py-3 px-4 align-top text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap">
                                        <a href="academic-credentials.php?registration_id=<?= (int)$item['registration_id'] ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap shrink-0 transition-colors no-underline <?= $isSelected ? 'bg-primary text-white' : 'bg-slate-900 text-white hover:bg-primary' ?>">
                                            <span class="material-symbols-outlined text-[14px]">tune</span>
                                            <span>Quản lý</span>
                                        </a>
                                        <?php if ($cState === 'ACTIVE' && !empty($item['verification_id'])): ?>
                                            <a href="<?= BASE_URL ?>/verify-academic-credential.php?token=<?= htmlE($item['verification_id']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Mở cổng xác minh công khai" title="Xem Cổng xác minh công khai" class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 inline-flex items-center justify-center shrink-0 transition-colors no-underline">
                                                <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="emptyFilterRow" style="display: none;">
                            <td colspan="6" class="py-10 text-center text-slate-500">
                                <span class="material-symbols-outlined text-3xl block mx-auto mb-1 text-slate-300">filter_alt_off</span>
                                <p class="text-xs font-bold text-slate-600">Không tìm thấy hồ sơ khớp bộ lọc hiện tại.</p>
                                <button type="button" onclick="window.resetFilters()" class="mt-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border-none cursor-pointer">
                                    Đặt lại bộ lọc
                                </button>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination & Summary Footer -->
        <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <div class="flex flex-wrap items-center gap-3">
                <span>
                    Hiển thị <strong id="visibleCount" class="text-slate-900 dark:text-white tabular-nums"><?= count($allRegistrations) > 0 ? (($credOffset + 1) . '–' . ($credOffset + count($allRegistrations))) : '0' ?></strong> / <strong id="totalFilteredCount" class="text-slate-900 dark:text-white tabular-nums"><?= (int)$totalFilteredRows ?></strong> hồ sơ (Trang <?= (int)$credPage ?> / <?= (int)$totalCredPages ?>)
                </span>
                <label class="inline-flex items-center gap-1.5 font-medium">
                    <span>Mỗi trang:</span>
                    <select id="credPageSize" aria-label="Số hồ sơ mỗi trang" onchange="window.changeCredPageSize(this.value)" class="px-2 py-1 min-h-[44px] h-9 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <option value="15" <?= $credLimitParam === '15' ? 'selected' : '' ?>>15</option>
                        <option value="20" <?= $credLimitParam === '20' ? 'selected' : '' ?>>20</option>
                        <option value="50" <?= $credLimitParam === '50' ? 'selected' : '' ?>>50</option>
                        <option value="all" <?= $credLimitParam === 'all' ? 'selected' : '' ?>>Tối đa (200)</option>
                    </select>
                </label>
            </div>
            <div id="credPagination" class="flex flex-wrap items-center gap-1">
                <?php if ($totalCredPages > 1): ?>
                    <?php
                    $credQueryBase = array_filter([
                        'limit' => $credLimitParam !== '20' ? $credLimitParam : null,
                        'segment' => $credSegment !== 'all' ? $credSegment : null,
                        'track' => $credTrack !== 'all' ? $credTrack : null,
                        'q' => $credSearch !== '' ? $credSearch : null,
                        'registration_id' => $selectedId > 0 ? $selectedId : null,
                    ], static fn($v) => $v !== null && $v !== '');
                    ?>
                    <?php if ($credPage > 1): ?>
                        <a href="?<?= htmlE(http_build_query(array_merge($credQueryBase, ['page' => $credPage - 1]))) ?>" class="min-w-[44px] min-h-[44px] px-3 rounded-lg text-xs font-bold bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 inline-flex items-center justify-center no-underline" aria-label="Trang trước">&lsaquo;</a>
                    <?php endif; ?>
                    <?php for ($cp = max(1, $credPage - 2); $cp <= min($totalCredPages, $credPage + 2); $cp++): ?>
                        <a href="?<?= htmlE(http_build_query(array_merge($credQueryBase, ['page' => $cp]))) ?>" class="min-w-[44px] min-h-[44px] px-3 rounded-lg text-xs font-bold inline-flex items-center justify-center no-underline <?= $cp === $credPage ? 'bg-slate-900 text-white border border-slate-900' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100' ?>"><?= $cp ?></a>
                    <?php endfor; ?>
                    <?php if ($credPage < $totalCredPages): ?>
                        <a href="?<?= htmlE(http_build_query(array_merge($credQueryBase, ['page' => $credPage + 1]))) ?>" class="min-w-[44px] min-h-[44px] px-3 rounded-lg text-xs font-bold bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 inline-flex items-center justify-center no-underline" aria-label="Trang sau">&rsaquo;</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- Toast Notification Element -->
<div id="copyToast" class="fixed bottom-6 right-6 z-50 transform translate-y-16 opacity-0 transition-all duration-300 pointer-events-none">
    <div class="bg-slate-900 text-white px-4 py-2.5 rounded-xl shadow-md flex items-center gap-2 text-xs font-medium border border-slate-700">
        <span class="material-symbols-outlined text-emerald-400 text-[18px]">check_circle</span>
        <span id="copyToastMessage">Đã sao chép vào bộ nhớ tạm!</span>
    </div>
</div>

<script>
(() => {
    const serverTotalPages = <?= (int)$totalCredPages ?>;
    const serverTotalRows = <?= (int)$totalFilteredRows ?>;
    const serverOffset = <?= (int)$credOffset ?>;
    let currentPage = <?= (int)$credPage ?>;
    let pageSize = <?= (int)$credLimit ?>;

    function buildFilterUrl(targetPage = 1, segmentOverride = null, limitOverride = null) {
        const params = new URLSearchParams(window.location.search);
        const searchEl = document.getElementById('tableSearchInput');
        const statusEl = document.getElementById('statusFilter');
        const trackEl = document.getElementById('trackFilter');
        const sizeEl = document.getElementById('credPageSize');

        const qVal = (searchEl ? searchEl.value : '').trim();
        const segVal = segmentOverride !== null ? segmentOverride : (statusEl ? statusEl.value : 'all');
        const trackVal = trackEl ? trackEl.value : 'all';
        const limVal = limitOverride !== null ? limitOverride : (sizeEl ? sizeEl.value : '20');

        if (qVal) params.set('q', qVal); else params.delete('q');
        if (segVal && segVal !== 'all') params.set('segment', segVal); else params.delete('segment');
        if (trackVal && trackVal !== 'all') params.set('track', trackVal); else params.delete('track');
        if (limVal && limVal !== '20') params.set('limit', limVal); else params.delete('limit');
        if (targetPage > 1) params.set('page', String(targetPage)); else params.delete('page');

        const qs = params.toString();
        return window.location.pathname + (qs ? '?' + qs : '');
    }

    function applyServerFilters(targetPage = 1, segmentOverride = null, limitOverride = null) {
        window.location.href = buildFilterUrl(targetPage, segmentOverride, limitOverride);
    }

    function applyFilterAndPaginate(resetToFirst = false) {
        const searchEl = document.getElementById('tableSearchInput');
        const query = (searchEl ? searchEl.value : '').toLowerCase().trim();
        const rows = Array.from(document.querySelectorAll('.candidate-row'));
        let visibleCount = 0;

        rows.forEach(row => {
            const student = row.getAttribute('data-student') || '';
            const topic = row.getAttribute('data-topic') || '';
            const token = row.getAttribute('data-token') || '';
            const matchSearch = query === '' || student.includes(query) || topic.includes(query) || token.toLowerCase().includes(query);
            row.setAttribute('data-filtered', matchSearch ? '1' : '0');
            row.style.display = matchSearch ? '' : 'none';
            if (matchSearch) visibleCount++;
        });

        const emptyRow = document.getElementById('emptyFilterRow');
        if (emptyRow) emptyRow.style.display = visibleCount === 0 ? '' : 'none';

        const visEl = document.getElementById('visibleCount');
        if (visEl && query !== '') {
            visEl.textContent = visibleCount === 0 ? '0' : `1–${visibleCount}`;
        } else if (visEl) {
            visEl.textContent = rows.length === 0 ? '0' : `${serverOffset + 1}–${serverOffset + rows.length}`;
        }
    }

    function filterTable() {
        applyFilterAndPaginate(false);
    }

    function setSegmentFilter(val) {
        applyServerFilters(1, val);
    }

    function resetFilters() {
        const params = new URLSearchParams(window.location.search);
        const regId = params.get('registration_id');
        window.location.href = window.location.pathname + (regId ? '?registration_id=' + encodeURIComponent(regId) : '');
    }

    function goToCredPage(page) {
        applyServerFilters(Math.max(1, Number(page) || 1));
    }

    function changeCredPageSize(val) {
        applyServerFilters(1, null, val);
    }

    function copyToken(token) {
        if (!token) return;
        navigator.clipboard.writeText(token).then(() => {
            showToast('Đã sao chép mã xác minh công khai!');
        }).catch(() => {
            showToast('Không thể sao chép, vui lòng copy thủ công.');
        });
    }

    function showToast(msg) {
        const toast = document.getElementById('copyToast');
        const msgEl = document.getElementById('copyToastMessage');
        if (!toast || !msgEl) return;
        msgEl.textContent = msg;
        toast.classList.remove('translate-y-16', 'opacity-0');
        setTimeout(() => {
            toast.classList.add('translate-y-16', 'opacity-0');
        }, 2500);
    }

    function exportToCSV() {
        const table = document.getElementById('credentialsTable');
        if (!table) return;
        let csvContent = "\uFEFF";

        const headerCols = table.querySelectorAll('thead th');
        const headers = [];
        for (let i = 0; i < headerCols.length - 1; i++) {
            headers.push('"' + headerCols[i].innerText.replace(/(\r\n|\n|\r)/gm, ' ').trim().replace(/"/g, '""') + '"');
        }
        if (headers.length > 0) csvContent += headers.join(',') + "\r\n";

        document.querySelectorAll('.candidate-row').forEach(row => {
            if (row.getAttribute('data-filtered') === '0') return;
            const cols = row.querySelectorAll('td');
            const rowData = [];
            for (let i = 0; i < cols.length - 1; i++) {
                const text = cols[i].innerText.replace(/(\r\n|\n|\r)/gm, ' ').trim().replace(/"/g, '""');
                rowData.push('"' + text + '"');
            }
            if (rowData.length > 0) csvContent += rowData.join(',') + "\r\n";
        });

        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', `ChungNhanHocThuat_${new Date().toISOString().split('T')[0]}.csv`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    window.filterTable = filterTable;
    window.applyServerFilters = applyServerFilters;
    window.setSegmentFilter = setSegmentFilter;
    window.resetFilters = resetFilters;
    window.goToCredPage = goToCredPage;
    window.changeCredPageSize = changeCredPageSize;
    window.copyToken = copyToken;
    window.exportToCSV = exportToCSV;

    applyFilterAndPaginate(true);
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
