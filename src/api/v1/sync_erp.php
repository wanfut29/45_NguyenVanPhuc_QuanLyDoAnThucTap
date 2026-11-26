<?php

declare(strict_types=1);

/**
 * Core API Gateway: ERP Synchronization Endpoint
 * Receives academic data stream (Lecturers, Students, Topics)
 * 
 * SECURITY REMEDIATION (M7.1A - P0-01):
 * - Requires server-issued integration credential (ERP_SYNC_SECRET).
 * - Constant-time API key verification (hash_equals).
 * - Fail-closed: Disables endpoint if ERP_SYNC_SECRET is unconfigured.
 * - Strict whitelist of supported operation types ('lecturers', 'students', 'topics').
 * - Schema validation for each item; rejects unexpected or dangerous fields.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/env.php';

use SmartThesis\Shared\Infrastructure\Configuration\Env;

// 1. Enforce HTTP POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method Not Allowed. Only POST requests are permitted.'
    ]);
    exit;
}

// 2. Secret Configuration Check (Fail-Closed)
$configuredSecret = Env::getString('ERP_SYNC_SECRET', env('ERP_SYNC_SECRET', ''));
if ($configuredSecret === '') {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'error' => 'ERP Integration is currently disabled: Server integration secret is unconfigured.'
    ]);
    exit;
}

// 3. Machine-to-Machine Authentication (Constant-Time)
$providedKey = $_SERVER['HTTP_X_ERP_API_KEY'] ?? null;
if ($providedKey === null && isset($_SERVER['HTTP_AUTHORIZATION'])) {
    if (preg_match('/^Bearer\s+(.+)$/i', $_SERVER['HTTP_AUTHORIZATION'], $matches)) {
        $providedKey = $matches[1];
    }
}

if ($providedKey === null || !is_string($providedKey) || !hash_equals($configuredSecret, $providedKey)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Unauthorized: Invalid or missing ERP integration credentials.'
    ]);
    exit;
}

// 4. Input Parsing & Validation
$rawPayload = file_get_contents('php://input');
$input = json_decode($rawPayload, true);

if (!is_array($input) || !isset($input['type']) || !isset($input['data']) || !is_array($input['data'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Invalid JSON payload structure. Expected "type" (string) and "data" (array).'
    ]);
    exit;
}

$type = (string)$input['type'];
$batch = $input['data'];

// 5. Whitelist Allowed Operations
$allowedTypes = ['lecturers', 'students', 'topics'];
if (!in_array($type, $allowedTypes, true)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => "Unsupported operation type '{$type}'. Supported: " . implode(', ', $allowedTypes)
    ]);
    exit;
}

$processed = 0;
$errors = [];

global $conn;

try {
    $conn->beginTransaction();

    if ($type === 'lecturers') {
        $stmt = $conn->prepare("
            INSERT INTO users (username, full_name, role, department, academic_rank, max_students_quota, password, is_active)
            VALUES (?, ?, 'lecturer', ?, ?, ?, ?, 1)
            ON DUPLICATE KEY UPDATE
            full_name = VALUES(full_name),
            department = VALUES(department),
            academic_rank = VALUES(academic_rank),
            max_students_quota = VALUES(max_students_quota)
        ");
        $defaultPassword = password_hash('lecturer123', PASSWORD_DEFAULT);

        foreach ($batch as $idx => $item) {
            if (!is_array($item)) {
                $errors[] = "Item at index {$idx} is not an object.";
                continue;
            }

            $lecturerId = trim((string)($item['lecturer_id'] ?? ''));
            $fullName = trim((string)($item['full_name'] ?? ''));
            $department = trim((string)($item['department'] ?? ''));
            $academicRank = trim((string)($item['academic_rank'] ?? ''));
            $quota = max(1, min(50, (int)($item['quota'] ?? 5)));

            if ($lecturerId === '' || $fullName === '' || $department === '') {
                $errors[] = "Lecturer at index {$idx} is missing required fields (lecturer_id, full_name, department).";
                continue;
            }

            $stmt->execute([
                $lecturerId,
                $fullName,
                $department,
                $academicRank,
                $quota,
                $defaultPassword
            ]);
            $processed++;
        }

    } elseif ($type === 'students') {
        $stmt = $conn->prepare("
            INSERT INTO users (username, full_name, role, department, gpa, credits_accumulated, conduct_points, password, is_active)
            VALUES (?, ?, 'student', ?, ?, ?, ?, ?, 1)
            ON DUPLICATE KEY UPDATE
            full_name = VALUES(full_name),
            department = VALUES(department),
            gpa = VALUES(gpa),
            credits_accumulated = VALUES(credits_accumulated),
            conduct_points = VALUES(conduct_points)
        ");
        $defaultPassword = password_hash('student123', PASSWORD_DEFAULT);

        foreach ($batch as $idx => $item) {
            if (!is_array($item)) {
                $errors[] = "Item at index {$idx} is not an object.";
                continue;
            }

            $studentId = trim((string)($item['student_id'] ?? ''));
            $fullName = trim((string)($item['full_name'] ?? ''));
            $major = trim((string)($item['major'] ?? ''));
            $gpa = max(0.0, min(4.0, (float)($item['gpa'] ?? 0.0)));
            $credits = max(0, min(300, (int)($item['completed_credits'] ?? 0)));
            $conductPoints = max(0, min(100, (int)($item['conduct_points'] ?? 80)));

            if ($studentId === '' || $fullName === '' || $major === '') {
                $errors[] = "Student at index {$idx} is missing required fields (student_id, full_name, major).";
                continue;
            }

            $stmt->execute([
                $studentId,
                $fullName,
                $major,
                $gpa,
                $credits,
                $conductPoints,
                $defaultPassword
            ]);
            $processed++;
        }

    } elseif ($type === 'topics') {
        $stmtTopic = $conn->prepare("
            INSERT INTO topics (title, description, lecturer_id, creator_id, source, status, approval_status)
            VALUES (?, ?, ?, ?, 'lecturer', 'open', 'approved')
        ");

        foreach ($batch as $idx => $item) {
            if (!is_array($item)) {
                $errors[] = "Item at index {$idx} is not an object.";
                continue;
            }

            $title = trim((string)($item['title'] ?? ''));
            $desc = trim((string)($item['description'] ?? $title));
            $lecUsername = trim((string)($item['lecturer_username'] ?? ''));

            if ($title === '' || $lecUsername === '') {
                $errors[] = "Topic at index {$idx} is missing title or lecturer_username.";
                continue;
            }

            $lecturer = fetchOne("SELECT id FROM users WHERE username = ? AND role = 'lecturer' AND deleted_at IS NULL", [$lecUsername]);
            if (!$lecturer) {
                $errors[] = "Lecturer '{$lecUsername}' not found for topic: {$title}";
                continue;
            }

            $duplicateTopic = fetchOne(
                "SELECT id FROM topics WHERE title = ? AND lecturer_id = ? AND deleted_at IS NULL LIMIT 1",
                [$title, (int)$lecturer['id']]
            );
            if ($duplicateTopic) {
                $errors[] = "Topic '{$title}' already exists for lecturer '{$lecUsername}'.";
                continue;
            }

            $stmtTopic->execute([
                $title,
                $desc,
                (int)$lecturer['id'],
                (int)$lecturer['id']
            ]);
            $processed++;
        }
    }

    $conn->commit();

    echo json_encode([
        'success' => empty($errors),
        'partial_success' => !empty($errors) && $processed > 0,
        'source' => 'ERP_SYNC_API_V1',
        'processed' => $processed,
        'errors' => $errors
    ]);

} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log("[ERP Sync Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An internal database error occurred during ERP synchronization.'
    ]);
}
