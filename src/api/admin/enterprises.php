<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../classes/CsrfManager.php';

header('Content-Type: application/json; charset=utf-8');

function validateEnterpriseWebsite(string $url): ?string
{
    if ($url === '') {
        return '';
    }
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : null;
}

function validateEnterprisePhone(string $phone): bool
{
    return $phone === '' || preg_match('/^[0-9+\-\.\s()]{7,20}$/', $phone) === 1;
}

function enterpriseSelectQuery(): string
{
    return "
        SELECT
            e.*,
            rep_u.id AS rep_account_id,
            rep_u.username AS rep_account_username,
            rep_u.full_name AS rep_account_name,
            rep_u.email AS rep_account_email,
            rep_u.phone AS rep_account_phone,
            (SELECT COUNT(*) FROM enterprise_topics et WHERE et.enterprise_id = e.id AND et.audit_status = 'approved') AS approved_topics_count,
            (SELECT COUNT(*) FROM enterprise_internships ei WHERE ei.enterprise_id = e.id AND ei.status IN ('ongoing', 'approved')) AS active_interns_count
        FROM enterprises e
        LEFT JOIN enterprise_memberships em
            ON em.id = (
                SELECT em_sub.id
                FROM enterprise_memberships em_sub
                JOIN users u_sub ON u_sub.id = em_sub.account_id
                WHERE em_sub.enterprise_id = e.id
                  AND em_sub.status = 'active'
                  AND u_sub.is_deleted = 0
                  AND u_sub.deleted_at IS NULL
                ORDER BY em_sub.id ASC
                LIMIT 1
            )
        LEFT JOIN users rep_u ON rep_u.id = em.account_id
    ";
}

function resolveEnterpriseLicenseUrl(?string $licensePath): ?string
{
    if (!is_string($licensePath) || trim($licensePath) === '') {
        return null;
    }
    static $docService = null;
    static $docServiceUnavailable = false;
    if ($docServiceUnavailable) {
        return null;
    }
    try {
        if ($docService === null) {
            require_once __DIR__ . '/../../services/DocumentService.php';
            $docService = new DocumentService();
        }
        return $docService->getCdnUrl($licensePath);
    } catch (Throwable $e) {
        $docServiceUnavailable = true;
        error_log('[Enterprises API License URL] ' . $e->getMessage());
        return null;
    }
}

function enrichEnterpriseRow(array $row): array
{
    $repName = trim((string)($row['representative_name'] ?? ''));
    $accName = trim((string)($row['rep_account_name'] ?? ''));
    $repPhone = trim((string)($row['rep_phone'] ?? ''));
    $accPhone = trim((string)($row['rep_account_phone'] ?? ''));

    $row['id'] = (int)$row['id'];
    $row['is_verified'] = (int)($row['is_verified'] ?? 0);
    $row['max_letters'] = (int)($row['max_letters'] ?? 5);
    $row['rep_account_id'] = isset($row['rep_account_id']) && $row['rep_account_id'] !== null ? (int)$row['rep_account_id'] : null;
    $row['approved_topics_count'] = (int)($row['approved_topics_count'] ?? 0);
    $row['active_interns_count'] = (int)($row['active_interns_count'] ?? 0);

    if ($repName !== '') {
        $row['effective_representative_name'] = $repName;
        $row['representative_source'] = 'ENTERPRISE_RECORD';
    } elseif ($accName !== '') {
        $row['effective_representative_name'] = $accName;
        $row['representative_source'] = 'REPRESENTATIVE_ACCOUNT';
    } else {
        $row['effective_representative_name'] = '';
        $row['representative_source'] = 'UNSET';
    }

    $row['effective_rep_phone'] = $repPhone !== '' ? $repPhone : $accPhone;
    $row['license_url'] = resolveEnterpriseLicenseUrl($row['license_path'] ?? null);

    return $row;
}

function enterpriseRowById(int $id): ?array
{
    $row = fetchOne(enterpriseSelectQuery() . ' WHERE e.id = ?', [$id]);
    return $row ? enrichEnterpriseRow($row) : null;
}

function notifyEnterpriseRepresentatives(int $enterpriseId, string $type, string $title, string $message, string $link): void
{
    require_once __DIR__ . '/../../services/NotificationService.php';
    $accounts = fetchAll(
        "SELECT em.account_id
         FROM enterprise_memberships em
         JOIN users u ON u.id = em.account_id
         WHERE em.enterprise_id = ?
           AND em.status = 'active'
           AND u.is_active = 1
           AND u.is_deleted = 0
           AND u.deleted_at IS NULL",
        [$enterpriseId]
    );
    foreach ($accounts as $acc) {
        $accountId = (int)($acc['account_id'] ?? 0);
        if ($accountId > 0) {
            NotificationService::send($accountId, $type, $title, $message, $link);
        }
    }
}

function logEnterpriseAudit(int $actorId, string $action, int $enterpriseId, ?array $oldVal, ?array $newVal): void
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    execute(
        "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, ip_address)
         VALUES (?, ?, 'enterprises', ?, ?, ?, ?)",
        [
            $actorId,
            $action,
            $enterpriseId,
            $oldVal !== null ? json_encode($oldVal, JSON_UNESCAPED_UNICODE) : null,
            $newVal !== null ? json_encode($newVal, JSON_UNESCAPED_UNICODE) : null,
            substr($ip, 0, 45),
        ]
    );
}

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit;
}

if (!hasRole(['dean', 'secretary', 'it_admin', 'admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkRole(['dean', 'secretary', 'it_admin', 'admin']);

    $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!CsrfManager::validateToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'CSRF token validation failed.']);
        exit;
    }

    $actorId = (int)(currentUser() ?? 0);

    try {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Mã doanh nghiệp không hợp lệ.']);
                exit;
            }
            $existing = fetchOne("SELECT * FROM enterprises WHERE id = ?", [$id]);
            if (!$existing) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ doanh nghiệp.']);
                exit;
            }

            $name = trim((string)($_POST['name'] ?? ''));
            $full_name_vn = trim((string)($_POST['full_name_vn'] ?? ''));
            $tax_code = trim((string)($_POST['tax_code'] ?? ''));
            $website_url = trim((string)($_POST['website_url'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $representative_name = trim((string)($_POST['representative_name'] ?? ''));
            $rep_position = trim((string)($_POST['rep_position'] ?? ''));
            $rep_phone = trim((string)($_POST['rep_phone'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $maxLettersRaw = trim((string)($_POST['max_letters'] ?? ''));

            if ($name === '' || mb_strlen($name, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Tên doanh nghiệp không được để trống (tối đa 255 ký tự).']);
                exit;
            }
            if (mb_strlen($full_name_vn, 'UTF-8') > 255 || mb_strlen($representative_name, 'UTF-8') > 255 || mb_strlen($rep_position, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Trường pháp nhân hoặc thông tin người đại diện vượt quá 255 ký tự.']);
                exit;
            }
            if ($tax_code === '' || mb_strlen($tax_code, 'UTF-8') > 50) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Mã số thuế không hợp lệ (1–50 ký tự).']);
                exit;
            }
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Email doanh nghiệp không hợp lệ.']);
                exit;
            }
            $validatedWebsite = validateEnterpriseWebsite($website_url);
            if ($validatedWebsite === null || mb_strlen($validatedWebsite, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Website phải là URL http:// hoặc https:// hợp lệ.']);
                exit;
            }
            if (!validateEnterprisePhone($rep_phone)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Số điện thoại liên hệ không hợp lệ (7–20 ký tự số).']);
                exit;
            }

            $max_letters = (int)($existing['max_letters'] ?? 5);
            if ($maxLettersRaw !== '') {
                if (filter_var($maxLettersRaw, FILTER_VALIDATE_INT) === false || (int)$maxLettersRaw < 1 || (int)$maxLettersRaw > 100) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Hạn mức giấy giới thiệu phải là số nguyên từ 1 đến 100.']);
                    exit;
                }
                $max_letters = (int)$maxLettersRaw;
            }

            $dup = fetchOne(
                "SELECT id FROM enterprises WHERE id <> ? AND (email = ? OR tax_code = ?) LIMIT 1",
                [$id, $email, $tax_code]
            );
            if ($dup) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Email hoặc Mã số thuế đã thuộc về doanh nghiệp khác.']);
                exit;
            }

            execute(
                "UPDATE enterprises
                 SET name = ?, full_name_vn = ?, tax_code = ?, website_url = ?, email = ?,
                     representative_name = ?, rep_position = ?, rep_phone = ?, address = ?, max_letters = ?
                 WHERE id = ?",
                [
                    $name,
                    $full_name_vn !== '' ? $full_name_vn : null,
                    $tax_code,
                    $validatedWebsite !== '' ? $validatedWebsite : null,
                    $email,
                    $representative_name !== '' ? $representative_name : null,
                    $rep_position !== '' ? $rep_position : null,
                    $rep_phone !== '' ? $rep_phone : null,
                    $address !== '' ? $address : null,
                    $max_letters,
                    $id,
                ]
            );

            $oldAudit = [
                'name' => $existing['name'] ?? null,
                'full_name_vn' => $existing['full_name_vn'] ?? null,
                'tax_code' => $existing['tax_code'] ?? null,
                'website_url' => $existing['website_url'] ?? null,
                'email' => $existing['email'] ?? null,
                'representative_name' => $existing['representative_name'] ?? null,
                'rep_position' => $existing['rep_position'] ?? null,
                'rep_phone' => $existing['rep_phone'] ?? null,
                'address' => $existing['address'] ?? null,
                'max_letters' => (int)($existing['max_letters'] ?? 5),
            ];
            $newAudit = [
                'name' => $name,
                'full_name_vn' => $full_name_vn !== '' ? $full_name_vn : null,
                'tax_code' => $tax_code,
                'website_url' => $validatedWebsite !== '' ? $validatedWebsite : null,
                'email' => $email,
                'representative_name' => $representative_name !== '' ? $representative_name : null,
                'rep_position' => $rep_position !== '' ? $rep_position : null,
                'rep_phone' => $rep_phone !== '' ? $rep_phone : null,
                'address' => $address !== '' ? $address : null,
                'max_letters' => $max_letters,
            ];
            logEnterpriseAudit($actorId, 'ENTERPRISE_UPDATE', $id, $oldAudit, $newAudit);

            echo json_encode([
                'success' => true,
                'message' => 'Cập nhật thông tin doanh nghiệp thành công!',
                'enterprise' => enterpriseRowById($id),
            ]);
            exit;
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Mã doanh nghiệp không hợp lệ.']);
                exit;
            }
            $existing = fetchOne("SELECT id, status FROM enterprises WHERE id = ?", [$id]);
            if (!$existing) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy doanh nghiệp.']);
                exit;
            }
            execute("UPDATE enterprises SET status = 'inactive' WHERE id = ?", [$id]);
            logEnterpriseAudit($actorId, 'ENTERPRISE_SUSPEND', $id, ['status' => $existing['status']], ['status' => 'inactive']);
            notifyEnterpriseRepresentatives(
                $id,
                'warning',
                'Tạm ngưng hợp tác doanh nghiệp',
                'Hồ sơ doanh nghiệp của bạn đã được chuyển sang trạng thái tạm ngưng. Vui lòng liên hệ Giáo vụ khoa nếu cần hỗ trợ.',
                'enterprise/profile.php'
            );
            echo json_encode(['success' => true, 'message' => 'Đã đình chỉ hoạt động doanh nghiệp thành công!']);
            exit;
        }

        if ($action === 'restore') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Mã doanh nghiệp không hợp lệ.']);
                exit;
            }
            $existing = fetchOne("SELECT id, status FROM enterprises WHERE id = ?", [$id]);
            if (!$existing) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy doanh nghiệp.']);
                exit;
            }
            execute("UPDATE enterprises SET status = 'active' WHERE id = ?", [$id]);
            logEnterpriseAudit($actorId, 'ENTERPRISE_RESTORE', $id, ['status' => $existing['status']], ['status' => 'active']);
            notifyEnterpriseRepresentatives(
                $id,
                'success',
                'Kích hoạt lại hồ sơ doanh nghiệp',
                'Hồ sơ đối tác doanh nghiệp của bạn đã được kích hoạt hoạt động trở lại trên hệ thống.',
                'enterprise/profile.php'
            );
            echo json_encode([
                'success' => true,
                'message' => 'Đã kích hoạt lại đối tác thành công!',
                'enterprise' => enterpriseRowById($id),
            ]);
            exit;
        }

        if ($action === 'toggle_verify') {
            $id = (int)($_POST['id'] ?? 0);
            $statusInput = $_POST['is_verified'] ?? null;
            if ($id < 1 || !in_array($statusInput, [0, 1, '0', '1'], true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Dữ liệu xác minh không hợp lệ.']);
                exit;
            }
            $status = (int)$statusInput;
            $conn->beginTransaction();
            try {
                $actorStmt = $conn->prepare("SELECT role FROM users WHERE id = ? AND is_active = 1 AND account_status = 'active' AND deleted_at IS NULL AND is_deleted = 0 FOR UPDATE");
                $actorStmt->execute([$actorId]);
                $actorRole = $actorStmt->fetchColumn();
                if (!in_array($actorRole, ['admin', 'dean', 'secretary', 'it_admin'], true)) {
                    $conn->rollBack();
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Tài khoản quản trị không đủ quyền xác minh doanh nghiệp.']);
                    exit;
                }

                $entStmt = $conn->prepare("SELECT id, is_verified, status FROM enterprises WHERE id = ? FOR UPDATE");
                $entStmt->execute([$id]);
                $existing = $entStmt->fetch(PDO::FETCH_ASSOC);
                if (!$existing) {
                    $conn->rollBack();
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Không tìm thấy doanh nghiệp.']);
                    exit;
                }

                if ($status === 1) {
                    $updStmt = $conn->prepare("UPDATE enterprises SET is_verified = 1, status = 'active' WHERE id = ?");
                    $updStmt->execute([$id]);
                } else {
                    $updStmt = $conn->prepare("UPDATE enterprises SET is_verified = ? WHERE id = ?");
                    $updStmt->execute([$status, $id]);
                }

                logEnterpriseAudit(
                    $actorId,
                    'ENTERPRISE_VERIFY',
                    $id,
                    ['is_verified' => (int)$existing['is_verified'], 'status' => (string)$existing['status']],
                    ['is_verified' => $status, 'status' => $status === 1 ? 'active' : (string)$existing['status']]
                );
                $conn->commit();
            } catch (Throwable $txErr) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                throw $txErr;
            }

            if ($status === 1) {
                notifyEnterpriseRepresentatives(
                    $id,
                    'success',
                    '🎉 Tài khoản đã được xác minh',
                    'Chúc mừng! Tài khoản doanh nghiệp của bạn đã được xác minh. Bạn có thể bắt đầu đăng đề tài ngay bây giờ.',
                    'enterprise/topics.php'
                );
            } else {
                notifyEnterpriseRepresentatives(
                    $id,
                    'warning',
                    '⚠️ Thu hồi quyền xác minh',
                    'Tài khoản của bạn đã bị tạm đình chỉ trạng thái xác minh. Vui lòng liên hệ Giáo vụ khoa để biết thêm chi tiết.',
                    'enterprise/profile.php'
                );
            }

            echo json_encode(['success' => true, 'message' => 'Cập nhật trạng thái xác minh thành công!']);
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Thao tác không hợp lệ.']);
        exit;
    } catch (Throwable $e) {
        error_log("[Enterprises API Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi cập nhật trạng thái doanh nghiệp.']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'list') {
    checkRole(['dean', 'secretary', 'it_admin', 'admin']);

    try {
        $search = trim((string)($_GET['q'] ?? ''));
        $filter = (string)($_GET['filter'] ?? 'all');
        if (!in_array($filter, ['all', 'verified', 'pending', 'inactive'], true)) {
            $filter = 'all';
        }
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 12;
        $offset = ($page - 1) * $limit;

        $where = [];
        $params = [];

        if ($filter === 'inactive') {
            $where[] = "e.status = 'inactive'";
        } else {
            $where[] = "e.status = 'active'";
            if ($filter === 'verified') {
                $where[] = "e.is_verified = 1";
            } elseif ($filter === 'pending') {
                $where[] = "e.is_verified = 0";
            }
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(
                e.name LIKE ?
                OR e.full_name_vn LIKE ?
                OR e.tax_code LIKE ?
                OR e.email LIKE ?
                OR e.representative_name LIKE ?
                OR e.rep_phone LIKE ?
                OR e.address LIKE ?
                OR EXISTS (
                    SELECT 1
                    FROM enterprise_memberships em2
                    JOIN users u2 ON u2.id = em2.account_id
                    WHERE em2.enterprise_id = e.id
                      AND em2.status = 'active'
                      AND (u2.full_name LIKE ? OR u2.username LIKE ? OR u2.email LIKE ?)
                )
            )";
            $params = array_merge($params, array_fill(0, 10, $like));
        }

        $where_sql = 'WHERE ' . implode(' AND ', $where);

        $total = (int)(fetchOne("SELECT COUNT(*) AS total FROM enterprises e $where_sql", $params)['total'] ?? 0);
        $rawEnterprises = fetchAll(
            enterpriseSelectQuery() . " $where_sql ORDER BY e.is_verified ASC, e.created_at DESC, e.id DESC LIMIT $limit OFFSET $offset",
            $params
        );
        $enterprises = array_map('enrichEnterpriseRow', $rawEnterprises);

        $countsRow = fetchOne("
            SELECT
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS all_cnt,
                SUM(CASE WHEN status = 'active' AND is_verified = 0 THEN 1 ELSE 0 END) AS pending_cnt,
                SUM(CASE WHEN status = 'active' AND is_verified = 1 THEN 1 ELSE 0 END) AS verified_cnt,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS inactive_cnt
            FROM enterprises
        ");

        echo json_encode([
            'enterprises' => $enterprises,
            'total' => $total,
            'total_pages' => max(1, (int)ceil($total / $limit)),
            'current_page' => $page,
            'counts' => [
                'all' => (int)($countsRow['all_cnt'] ?? 0),
                'pending' => (int)($countsRow['pending_cnt'] ?? 0),
                'verified' => (int)($countsRow['verified_cnt'] ?? 0),
                'inactive' => (int)($countsRow['inactive_cnt'] ?? 0),
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Throwable $e) {
        error_log("[Enterprises API List Error] " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi tải danh sách doanh nghiệp.']);
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Yêu cầu không hợp lệ.']);
