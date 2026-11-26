<?php
/**
 * get_template.php
 * API xử lý nạp mẫu biên bản và tự động điền dữ liệu thực tế từ hệ thống.
 */
ob_start(); // Bắt đầu buffer để chặn mọi output rác
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers/RoundHelper.php';

header('Content-Type: application/json');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    if (ob_get_length()) ob_clean();
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$template_id = isset($_GET['template_id']) ? (int)$_GET['template_id'] : 0;
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$current_user_id = (int)(currentUser() ?? 0);
$current_role = (string)(currentRole() ?? '');

if ($current_user_id <= 0) {
    http_response_code(401);
    if (ob_get_length()) ob_clean();
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

if ($template_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid Template ID']);
    exit;
}

try {
    $managementRoles = ['admin', 'dean', 'secretary', 'staff', 'academic_staff'];
    $canReadContext = in_array($current_role, $managementRoles, true);

    if ($student_id <= 0 && $current_role === 'lecturer') {
        $canReadContext = true;
    } elseif ($student_id > 0 && $current_role === 'student') {
        $canReadContext = ($student_id === (int)$current_user_id);
    } elseif ($student_id > 0 && $current_role === 'lecturer') {
        $relationship = fetchOne("
            SELECT r.id
            FROM registrations r
            LEFT JOIN defenses d ON d.registration_id = r.id
            LEFT JOIN defense_council_members dcm
                ON dcm.defense_id = d.id AND dcm.lecturer_id = ?
            WHERE r.student_id = ?
              AND (r.lecturer_id = ? OR dcm.lecturer_id IS NOT NULL)
            LIMIT 1
        ", [$current_user_id, $student_id, $current_user_id]);
        $canReadContext = (bool)$relationship;
    }

    if (!$canReadContext) {
        http_response_code(403);
        if (ob_get_length()) ob_clean();
        echo json_encode(['status' => 'error', 'message' => 'Forbidden.']);
        exit;
    }

    // 1. Lấy dữ liệu Template từ Database
    $stmt = $conn->prepare("SELECT html_content FROM document_templates WHERE id = ?");
    $stmt->execute([$template_id]);
    $template = $stmt->fetch();

    if (!$template) {
        if (ob_get_length()) ob_clean();
        echo json_encode(['status' => 'error', 'message' => 'Template không tồn tại.']);
        exit;
    }

    $html = $template['html_content'];

    // 2. Lấy dữ liệu thực tế của Sinh viên & Đồ án
    $context_data = [
        '{{ngay_hien_tai}}' => date('d/m/Y'),
        '{{ten_sinh_vien}}' => '...',
        '{{ma_so_sinh_vien}}' => '...',
        '{{khoa_sinh_vien}}' => '...',
        '{{nganh_hoc}}' => '...',
        '{{ten_de_tai}}' => '...',
        '{{diem_tp2_tong}}' => '0',
        '{{diem_supervisor_tong}}' => '0',
        '{{diem_cbpb_tong}}' => '0',
        '{{check_do_an}}' => '&#9744;',
        '{{check_khoa_luan}}' => '&#9744;',
        '{{ten_can_bo_phan_bien}}' => '.......................................',
        '{{ten_can_bo_cham_thi}}' => '.......................................',
        '{{check_role_truong_ban}}' => '&#9744;',
        '{{check_role_phan_bien}}' => '&#9744;',
        '{{check_role_thu_ky}}' => '&#9744;',
        '{{diem_bc_tong}}' => '0',
        '{{council_rows}}' => '',
        '{{so_luong_thanh_vien}}' => '0',
        '{{ten_truong_ban}}' => '................',
        '{{ten_thu_ky}}' => '................',
        '{{diem_final_so}}' => '0',
        '{{diem_final_chu}}' => '................'
    ];

    if ($current_user_id > 0) {
        $u = fetchOne("SELECT full_name FROM users WHERE id = ?", [$current_user_id]);
        if ($u) $context_data['{{ten_can_bo_phan_bien}}'] = $u['full_name'];
    }

    if ($student_id > 0) {
        // Tách nhỏ truy vấn để tối ưu tốc độ và tránh deadlock/slow join
        $stmtS = $conn->prepare("
            SELECT u.full_name, u.username, u.class_name, u.department,
                   r.id as reg_id, r.topic_id, r.lecturer_id, t.type as project_type
            FROM users u
            LEFT JOIN registrations r ON u.id = r.student_id
            LEFT JOIN topics t ON r.topic_id = t.id
            WHERE u.id = ?
            ORDER BY r.id DESC LIMIT 1
        ");
        $stmtS->execute([$student_id]);
        $data = $stmtS->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            $context_data['{{ten_sinh_vien}}'] = $data['full_name'];
            $context_data['{{ma_so_sinh_vien}}'] = $data['username'];
            $context_data['{{khoa_sinh_vien}}'] = $data['class_name'] ?: '................';
            $context_data['{{nganh_hoc}}'] = $data['department'] ?: '................';

            if ($data['project_type'] === 'Đồ án') {
                $context_data['{{check_do_an}}'] = '&#9745;'; // Checked box
            } else if ($data['project_type'] === 'Khóa luận') {
                $context_data['{{check_khoa_luan}}'] = '&#9745;';
            }

            // Lấy tên đề tài
            if ($data['topic_id']) {
                $t = fetchOne("SELECT title FROM topics WHERE id = ?", [$data['topic_id']]);
                $context_data['{{ten_de_tai}}'] = $t['title'] ?? '................';
            }

            // Lấy tên giảng viên
            if ($data['lecturer_id']) {
                $l = fetchOne("SELECT full_name FROM users WHERE id = ?", [$data['lecturer_id']]);
                $context_data['{{ten_giang_vien}}'] = $l['full_name'] ?? '................';
            }

            // Lấy thông tin đợt
            $rr = getCurrentRound();
            if ($rr) {
                $roundLabel = $rr['name'] ?? ($rr['round_name'] ?? ('HK' . ($rr['semester'] ?? '') . ' (' . ($rr['academic_year'] ?? '') . ')'));
                $context_data['{{ten_dot}}'] = (string)$roundLabel;
                $context_data['{{nam_hoc}}'] = (string)($rr['year'] ?? ($rr['academic_year'] ?? ''));
                $context_data['{{hoc_ky}}'] = (string)($rr['semester'] ?? '');
            }

            // Lấy điểm từ bảng chuẩn grades & academic_assessment_records (MAP-ERR-06 Remediation)
            if ($data['reg_id']) {
                $g = fetchOne(
                    "SELECT tp1_score, tp2_score, tp3_score, tp4_score, supervisor_score, examiner_score, council_score, final_score, council_remark FROM grades WHERE registration_id = ?",
                    [$data['reg_id']]
                );
                if ($g) {
                    $context_data['{{diem_tp2_tong}}'] = $g['tp2_score'] ?: '0';
                    $context_data['{{diem_supervisor_tong}}'] = $g['supervisor_score'] ?: '0';

                    $assessRows = fetchAll(
                        "SELECT kind, assessor_role, content FROM academic_assessment_records WHERE registration_id = ? ORDER BY version DESC, id DESC",
                        [$data['reg_id']]
                    );
                    $details = [];
                    foreach ($assessRows as $ar) {
                        $decoded = is_string($ar['content'] ?? null) ? json_decode($ar['content'], true) : null;
                        if (is_array($decoded)) {
                            if (isset($decoded['form_fields']) && is_array($decoded['form_fields'])) {
                                $details = array_merge($decoded['form_fields'], $details);
                            }
                            $details = array_merge($decoded, $details);
                        }
                    }

                    if (!empty($details)) {
                        // BM 2.2
                        $context_data['{{diem_tp2_1}}'] = (string)($details['tp2_1'] ?? '...');
                        $context_data['{{diem_tp2_2}}'] = (string)($details['tp2_2'] ?? '...');
                        $context_data['{{diem_tp2_3}}'] = (string)($details['tp2_3'] ?? '...');
                        $context_data['{{diem_sup_1}}'] = (string)($details['sup_1'] ?? '...');
                        $context_data['{{diem_sup_2}}'] = (string)($details['sup_2'] ?? '...');

                        // BM 2.3
                        $context_data['{{diem_cbpb_1}}'] = (string)($details['cbpb_1'] ?? '...');
                        $context_data['{{diem_cbpb_2}}'] = (string)($details['cbpb_2'] ?? '...');
                        $context_data['{{diem_cbpb_tong}}'] = (string)($details['cbpb_tong'] ?? ($g['examiner_score'] ?? '0'));

                        // BM 2.4
                        $context_data['{{diem_bc_1_1}}'] = (string)($details['bc_1_1'] ?? '...');
                        $context_data['{{diem_bc_1_2}}'] = (string)($details['bc_1_2'] ?? '...');
                        $context_data['{{diem_bc_2_1}}'] = (string)($details['bc_2_1'] ?? '...');
                        $context_data['{{diem_bc_2_2}}'] = (string)($details['bc_2_2'] ?? '...');
                        $context_data['{{diem_bc_tong}}'] = (string)($details['bc_tong'] ?? ($g['council_score'] ?? '0'));
                    }
                }

                // Kiểm tra vai trò trong Ban chấm (CBPB, Trưởng ban, Thư ký)
                if ($current_user_id > 0) {
                    $stmtC = $conn->prepare("
                        SELECT dcm.council_role, u.full_name as lecturer_name, dcm.lecturer_id
                        FROM defense_council_members dcm
                        JOIN defenses d ON dcm.defense_id = d.id
                        JOIN users u ON dcm.lecturer_id = u.id
                        WHERE d.registration_id = ?
                    ");
                    $stmtC->execute([$data['reg_id']]);
                    $council_members = $stmtC->fetchAll(PDO::FETCH_ASSOC);

                    $rows_html = "";
                    $idx = 1;
                    $tb_name = "";
                    $tk_name = "";

                    foreach ($council_members as $member) {
                        $role = $member['council_role'];
                        $name = $member['lecturer_name'];
                        $m_id = $member['lecturer_id'];
                        
                        if (mb_stripos($role, 'Trưởng') !== false) $tb_name = $name;
                        if (mb_stripos($role, 'Thư ký') !== false) $tk_name = $name;

                        // Checkbox cho BM 2.4 nếu là người đang đăng nhập
                        if ($m_id == $current_user_id) {
                            $context_data['{{ten_can_bo_cham_thi}}'] = $name;
                            $context_data['{{check_role_truong_ban}}'] = (mb_stripos($role, 'Trưởng') !== false) ? '&#9745;' : '&#9744;';
                            $context_data['{{check_role_phan_bien}}'] = (mb_stripos($role, 'Phản biện') !== false) ? '&#9745;' : '&#9744;';
                            $context_data['{{check_role_thu_ky}}'] = (mb_stripos($role, 'Thư ký') !== false) ? '&#9745;' : '&#9744;';
                        }

                        $safeName = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
                        $safeRole = htmlspecialchars((string)$role, ENT_QUOTES, 'UTF-8');
                        $rows_html .= "<tr>
                            <td style='border: 1px solid black; padding: 5px;'>$idx</td>
                            <td style='border: 1px solid black; padding: 5px; text-align: left;'>$safeName</td>
                            <td style='border: 1px solid black; padding: 5px;'>$safeRole</td>
                            <td style='border: 1px solid black; padding: 5px;'>X</td>
                        </tr>";
                        $idx++;
                    }

                    $context_data['{{council_rows}}'] = $rows_html;
                    $context_data['{{so_luong_thanh_vien}}'] = count($council_members);
                    $context_data['{{ten_truong_ban}}'] = $tb_name ?: '................';
                    $context_data['{{ten_thu_ky}}'] = $tk_name ?: '................';

                    // Điểm tổng kết cuối cùng
                    if ($g) {
                        $f_score = (float)($g['final_score'] ?? 0);
                        $context_data['{{diem_final_so}}'] = number_format($f_score, 1);
                        
                        // Chuyển điểm số sang chữ (Tiếng Việt)
                        $score_words = [
                            '0' => 'Không', '1' => 'Một', '2' => 'Hai', '3' => 'Ba', '4' => 'Bốn', 
                            '5' => 'Năm', '6' => 'Sáu', '7' => 'Bảy', '8' => 'Tám', '9' => 'Chín', '10' => 'Mười'
                        ];
                        $int_part = (int)floor($f_score);
                        $dec_part = (int)round(($f_score - $int_part) * 10);
                        if ($dec_part >= 10) {
                            $int_part++;
                            $dec_part = 0;
                        }
                        
                        $text = ($score_words[(string)$int_part] ?? '') . ($dec_part > 0 ? ' phẩy ' . ($score_words[(string)$dec_part] ?? '') : '');
                        $context_data['{{diem_final_chu}}'] = $text ?: '................';
                    }
                }
            }
        }
    }

    // 3. Thực hiện thay thế các thẻ biến (Placeholders)
    $final_html = str_replace(
        array_keys($context_data), 
        array_values($context_data), 
        $html
    );

    // Xóa mọi output thừa (như Warning/Notice) trước khi trả về JSON
    if (ob_get_length()) ob_clean();

    // 4. Trả về kết quả
    echo json_encode([
        'status' => 'success',
        'html' => $final_html
    ]);

} catch (PDOException $e) {
    error_log('[get_template] ' . $e->getMessage());
    http_response_code(500);
    if (ob_get_length()) ob_clean();
    echo json_encode(['status' => 'error', 'message' => 'Database error.']);
} catch (Throwable $e) {
    error_log('[get_template] ' . $e->getMessage());
    http_response_code(500);
    if (ob_get_length()) ob_clean();
    echo json_encode(['status' => 'error', 'message' => 'System error.']);
}
