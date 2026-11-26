<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

$db = DatabaseConnection::getInstance();
$pdo = $db->getPdo();

echo "Bắt đầu hoàn thiện dữ liệu cho Hồ sơ học thuật điện tử (e-Profile)...\n";

$pdo->beginTransaction();

try {
    // 1. thesis_milestones for registration 764 (student_id = 1960 - Đỗ Tuệ An)
    $existingMilestones = $db->fetchAll("SELECT id FROM thesis_milestones WHERE reg_id = 764");
    if (empty($existingMilestones)) {
        $stmtMilestone = $pdo->prepare("INSERT INTO thesis_milestones (student_id, reg_id, phase_name, phase_order, deadline_date, status, file_path, submitted_at, reviewed_at, lecturer_comment) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $milestones764 = [
            [1960, 764, 'Bảo vệ Đề cương', 1, '2026-09-15', 'approved', '/uploads/milestones/ms_764_phase1.pdf', '2026-09-12 14:30:00', '2026-09-14 16:00:00', 'Đề cương chi tiết, mục tiêu nghiên cứu rõ ràng và kế hoạch khả thi.'],
            [1960, 764, 'Chương 1-2', 2, '2026-10-05', 'approved', '/uploads/milestones/ms_764_phase2.pdf', '2026-10-02 10:15:00', '2026-10-04 15:30:00', 'Cơ sở lý thuyết vững vàng, khảo sát hiện trạng phòng lab và thiết bị đầy đủ.'],
            [1960, 764, 'Source Code', 3, '2026-10-25', 'approved', '/uploads/milestones/ms_764_phase3.zip', '2026-10-21 09:45:00', '2026-10-23 11:20:00', 'Kiến trúc hướng dịch vụ triển khai chuẩn mực, API lập lịch hoạt động ổn định và tối ưu.'],
            [1960, 764, 'Bản hoàn chỉnh', 4, '2026-11-01', 'approved', '/uploads/milestones/ms_764_phase4.pdf', '2026-10-30 16:30:00', '2026-10-31 14:00:00', 'Báo cáo hoàn thiện chỉn chu, kết quả thử nghiệm đạt chỉ tiêu, đủ điều kiện bảo vệ trước hội đồng.']
        ];
        foreach ($milestones764 as $m) {
            $stmtMilestone->execute($m);
        }
        echo "✓ Đã bổ sung 4 mốc tiến độ (thesis_milestones) cho Đề tài #764.\n";
    } else {
        echo "- Đề tài #764 đã có mốc tiến độ (" . count($existingMilestones) . " mốc).\n";
    }

    // 2. enterprise_weekly_reports for internship 20 (registration 765, student_id = 1969 - Đỗ Tuệ Phúc)
    $existingReports = $db->fetchAll("SELECT id FROM enterprise_weekly_reports WHERE internship_id = 20");
    if (empty($existingReports)) {
        $stmtReport = $pdo->prepare("INSERT INTO enterprise_weekly_reports (internship_id, week_number, report_paper, report_product, file_path, lecturer_comment, company_comment, status, plagiarism_score, enterprise_verified_status, enterprise_comment, verified_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $weeklyTopics = [
            1 => ['Khảo sát kiến trúc và nghiệp vụ hệ thống phân phối sách', 'Tài liệu phân tích nghiệp vụ đơn hàng'],
            2 => ['Thiết kế cơ sở dữ liệu và API đơn hàng đa kênh', 'Bản thiết kế ERD và tài liệu OpenAPI'],
            3 => ['Xây dựng Module đồng bộ tồn kho từ các sàn TMĐT', 'Mã nguồn Service đồng bộ kho'],
            4 => ['Tích hợp API cổng thanh toán và xử lý hoàn tiền', 'Module Payment Gateway xử lý webhook'],
            5 => ['Xây dựng Dashboard thống kê doanh thu và báo cáo xuất nhập', 'Giao diện Dashboard phân tích thời gian thực'],
            6 => ['Viết Unit Test và tối ưu truy vấn cơ sở dữ liệu đơn hàng', 'Bộ kiểm thử tự động đạt 85% coverage'],
            7 => ['Triển khai Container hóa Docker và CI/CD Pipeline', 'Dockerfile và GitHub Actions workflow'],
            8 => ['Thực hiện kiểm thử tải Stress Testing cho hệ thống', 'Báo cáo hiệu năng JMeter chịu tải 1000 RPS'],
            9 => ['Khắc phục các lỗi bảo mật và tối ưu hóa thời gian phản hồi API', 'Bản vá bảo mật và báo cáo tối ưu latency < 50ms'],
            10 => ['Hoàn thiện báo cáo tổng kết thực tập và bàn giao sản phẩm', 'Báo cáo tổng kết thực tập tại doanh nghiệp']
        ];
        for ($w = 1; $w <= 10; $w++) {
            $created = sprintf('2026-09-%02d 17:00:00', min(30, 2 + ($w - 1) * 3));
            if ($w > 8) {
                $created = sprintf('2026-10-%02d 17:00:00', min(30, ($w - 8) * 3));
            }
            $stmtReport->execute([
                20,
                $w,
                $weeklyTopics[$w][0],
                $weeklyTopics[$w][1],
                "/uploads/reports/ewr_20_w{$w}.pdf",
                'Tiến độ đúng hạn, sản phẩm đạt chất lượng yêu cầu.',
                'Doanh nghiệp ghi nhận tinh thần trách nhiệm và kết quả tốt.',
                'approved',
                (float)(rand(15, 45) / 10),
                'verified',
                'Đã xác minh và chấp thuận kết quả tuần tại doanh nghiệp.',
                $created,
                $created
            ]);
        }
        echo "✓ Đã bổ sung 10 báo cáo tuần (enterprise_weekly_reports) cho Thực tập #20.\n";
    } else {
        echo "- Thực tập #20 đã có báo cáo tuần (" . count($existingReports) . " báo cáo).\n";
    }

    // 3. tsa_records for registration 764 and 765
    $existingTsa764 = $db->fetchOne("SELECT id FROM tsa_records WHERE registration_id = 764");
    if (!$existingTsa764) {
        $pdo->prepare("INSERT INTO tsa_records (registration_id, file_hash, timestamp_token, proof_signature, created_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([
                764,
                'ce58cc326ee673654b7fdfda9030761df2763b7cb7832c00f7e8992f2f8087cc',
                'MIAGCSqGSIb3DQEHAqCAMIACAQExDzANBglghkgBZQMEAgEFADCBvQYJKoZIhvcNAQcBoIGvBIGse3JlZ2lzdHJhdGlvbl9yZWY6IDc2NCwgc3R1ZGVudF9pZDogMTk2MCwgdHNhX3NlcmlhbDogVFNBLTIwMjYtREFUTi03NjQsIGF1dGhvcml0eTogQ1RVVCBUcnVzdCBBdXRob3JpdHl9',
                'sha256-rsa:tsa-ctut-authority-verified',
                '2026-11-03 12:29:44'
            ]);
        echo "✓ Đã bổ sung bản ghi TSA (tsa_records) cho Đề tài #764.\n";
    }
    $existingTsa765 = $db->fetchOne("SELECT id FROM tsa_records WHERE registration_id = 765");
    if (!$existingTsa765) {
        $pdo->prepare("INSERT INTO tsa_records (registration_id, file_hash, timestamp_token, proof_signature, created_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([
                765,
                'ade14e2a74ec9e0e7805124648d9b652287ea00c76dccd034793032e327908ee',
                'MIAGCSqGSIb3DQEHAqCAMIACAQExDzANBglghkgBZQMEAgEFADCBvQYJKoZIhvcNAQcBoIGvBIGse3JlZ2lzdHJhdGlvbl9yZWY6IDc2NSwgc3R1ZGVudF9pZDogMTk2OSwgdHNhX3NlcmlhbDogVFNBLTIwMjYtVFRUTi03NjUsIGF1dGhvcml0eTogQ1RVVCBUcnVzdCBBdXRob3JpdHl9',
                'sha256-rsa:tsa-ctut-authority-verified',
                '2026-11-03 12:29:44'
            ]);
        echo "✓ Đã bổ sung bản ghi TSA (tsa_records) cho Thực tập #765.\n";
    }

    // 4. copyright_ledger for submissions 9 and 10
    $existingCopy9 = $db->fetchOne("SELECT id FROM copyright_ledger WHERE submission_id = 9");
    if (!$existingCopy9) {
        $pdo->prepare("INSERT INTO copyright_ledger (submission_id, file_hash, digital_signature, tsa_token, created_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([
                9,
                'ce58cc326ee673654b7fdfda9030761df2763b7cb7832c00f7e8992f2f8087cc',
                'ED25519:sig:960c1a8f3b2d1e0c4a5b6c7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8',
                'TSA-2026-DATN-764-PROVENANCE',
                '2026-11-03 12:29:44'
            ]);
        echo "✓ Đã bổ sung chứng thư bản quyền số (copyright_ledger) cho Bài nộp #9.\n";
    }
    $existingCopy10 = $db->fetchOne("SELECT id FROM copyright_ledger WHERE submission_id = 10");
    if (!$existingCopy10) {
        $pdo->prepare("INSERT INTO copyright_ledger (submission_id, file_hash, digital_signature, tsa_token, created_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([
                10,
                'ade14e2a74ec9e0e7805124648d9b652287ea00c76dccd034793032e327908ee',
                'ED25519:sig:960c1a8f3b2d1e0c4a5b6c7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8',
                'TSA-2026-TTTN-765-PROVENANCE',
                '2026-11-03 12:29:44'
            ]);
        echo "✓ Đã bổ sung chứng thư bản quyền số (copyright_ledger) cho Bài nộp #10.\n";
    }

    // 5. ai_suggestions for student 1960 and 1969
    $existingAi1960 = $db->fetchOne("SELECT id FROM ai_suggestions WHERE student_id = 1960");
    if (!$existingAi1960) {
        $pdo->prepare("INSERT INTO ai_suggestions (student_id, topic_id, similarity_score, match_reason, created_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([
                1960,
                8,
                0.925,
                'Phù hợp với hướng nghiên cứu hệ thống phân tán, kiến trúc hướng dịch vụ và kỹ năng backend (PHP, SQL).',
                '2026-09-02 08:30:00'
            ]);
        echo "✓ Đã bổ sung gợi ý AI (ai_suggestions) cho Sinh viên #1960.\n";
    }
    $existingAi1969 = $db->fetchOne("SELECT id FROM ai_suggestions WHERE student_id = 1969");
    if (!$existingAi1969) {
        $pdo->prepare("INSERT INTO ai_suggestions (student_id, topic_id, similarity_score, match_reason, created_at) VALUES (?, ?, ?, ?, ?)")
            ->execute([
                1969,
                9,
                0.910,
                'Phù hợp với vị trí kỹ sư phần mềm thực tập, giải pháp thương mại điện tử đa kênh và kỹ năng Linux, Networks.',
                '2026-09-02 08:30:00'
            ]);
        echo "✓ Đã bổ sung gợi ý AI (ai_suggestions) cho Sinh viên #1969.\n";
    }

    // 6. Update credits_accumulated to 150 for graduated students
    $pdo->prepare("UPDATE users SET credits_accumulated = 150 WHERE id IN (1960, 1969)")->execute();
    echo "✓ Đã cập nhật 150/150 tín chỉ tích lũy cho Sinh viên tốt nghiệp #1960 và #1969.\n";

    $pdo->commit();
    echo "\n🎉 HOÀN TẤT BỔ SUNG DỮ LIỆU HỒ SƠ HỌC THUẬT ĐIỆN TỬ THÀNH CÔNG!\n";
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "❌ Lỗi: " . $e->getMessage() . "\n";
    exit(1);
}
