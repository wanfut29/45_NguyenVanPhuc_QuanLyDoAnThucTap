<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * ERP Synchronization Script
 * Pulls large datasets from the ERP API Gateway and populates the local database.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/CoreApiGateway.php';

// Tăng giới hạn thời gian chạy cho dataset lớn
set_time_limit(600); 

$gateway = new CoreApiGateway();

function syncStudents($gateway) {
    echo "--- BẮT ĐẦU ĐỒNG BỘ SINH VIÊN ---\n";
    $batchSize = 500;
    $totalProcessed = 0;
    $targetCount = 2000; // Test với 2000 sinh viên

    for ($offset = 0; $offset < $targetCount; $offset += $batchSize) {
        echo "Đang lấy đợt: Offset $offset...\n";
        try {
            $response = $gateway->getStudentStream($batchSize, $offset);
            if (!$response['success']) break;

            foreach ($response['data'] as $s) {
                // Upsert vào bảng users
                execute("
                    INSERT INTO users (
                        username, password, full_name, email, phone, role, 
                        department, class_name, gpa, credits_accumulated, thesis_eligible, is_active
                    ) VALUES (?, ?, ?, ?, ?, 'student', ?, ?, ?, ?, ?, 1)
                    ON DUPLICATE KEY UPDATE 
                        full_name = VALUES(full_name),
                        email = VALUES(email),
                        gpa = VALUES(gpa),
                        credits_accumulated = VALUES(credits_accumulated),
                        thesis_eligible = VALUES(thesis_eligible)
                ", [
                    $s['student_code'],
                    password_hash('student@123', PASSWORD_DEFAULT),
                    $s['full_name'],
                    $s['email'],
                    $s['phone'],
                    $s['department'],
                    $s['class_name'],
                    $s['gpa'],
                    $s['credits_accumulated'],
                    $s['thesis_eligible'] ? 1 : 0
                ]);
                $totalProcessed++;
            }
            echo "Đã xử lý: $totalProcessed / $targetCount\n";
        } catch (Exception $e) {
            echo "Lỗi tại đợt $offset: " . $e->getMessage() . "\n";
            break;
        }
    }
    echo "--- HOÀN TẤT ĐỒNG BỘ SINH VIÊN ($totalProcessed) ---\n\n";
}

function syncLecturers($gateway) {
    echo "--- BẮT ĐẦU ĐỒNG BỘ GIẢNG VIÊN ---\n";
    $batchSize = 100;
    $totalProcessed = 0;
    $targetCount = 200; // Test với 200 giảng viên

    for ($offset = 0; $offset < $targetCount; $offset += $batchSize) {
        echo "Đang lấy đợt: Offset $offset...\n";
        try {
            $response = $gateway->getLecturerStream($batchSize, $offset);
            if (!$response['success']) break;

            foreach ($response['data'] as $l) {
                // Upsert vào bảng users
                execute("
                    INSERT INTO users (
                        username, password, full_name, email, phone, role, 
                        department, academic_rank, expertise, max_students_quota, is_active
                    ) VALUES (?, ?, ?, ?, ?, 'lecturer', ?, ?, ?, ?, 1)
                    ON DUPLICATE KEY UPDATE 
                        full_name = VALUES(full_name),
                        email = VALUES(email),
                        academic_rank = VALUES(academic_rank),
                        expertise = VALUES(expertise),
                        max_students_quota = VALUES(max_students_quota)
                ", [
                    strtolower(str_replace(' ', '_', $l['full_name'])) . $l['id'],
                    password_hash('lecturer@123', PASSWORD_DEFAULT),
                    $l['full_name'],
                    $l['email'],
                    $l['phone'],
                    $l['department'],
                    $l['academic_rank'],
                    $l['expertise'],
                    $l['max_students']
                ]);
                $totalProcessed++;
            }
            echo "Đã xử lý: $totalProcessed / $targetCount\n";
        } catch (Exception $e) {
            echo "Lỗi tại đợt $offset: " . $e->getMessage() . "\n";
            break;
        }
    }
    echo "--- HOÀN TẤT ĐỒNG BỘ GIẢNG VIÊN ($totalProcessed) ---\n";
}

// Chạy đồng bộ
syncStudents($gateway);
syncLecturers($gateway);
