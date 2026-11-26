<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap.php';

use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Profile\Presentation\ProfileBridge;

$pdo = DatabaseConnection::getInstance()->getPdo();

$passed=0;$failed=0;$total=0;
function test(string $name,callable $test):void { 
    global $passed,$failed,$total;$total++;
    try{
        $test();
        echo "[PASS] $name\n";$passed++;
    }catch(Throwable $e){
        echo "[FAIL] $name: {$e->getMessage()}\n";$failed++;
    }
}
function assertOk(bool $ok,string $message):void { if(!$ok) throw new RuntimeException($message); }

$pdo->beginTransaction();

try {
    $pdo->exec("INSERT INTO users (id, username, full_name, role, is_active, account_status, password) VALUES 
        (9001, 'SV9001', 'Test Student', 'student', 1, 'active', 'dummy'),
        (9002, 'GV9002', 'Supervisor A', 'lecturer', 1, 'active', 'dummy'),
        (9003, 'GV9003', 'Supervisor B', 'lecturer', 1, 'active', 'dummy'),
        (9004, 'GV9004', 'Unassigned C', 'lecturer', 1, 'active', 'dummy')
    ");

    $pdo->exec("INSERT INTO topics (id, title, type, lecturer_id, description) VALUES 
        (8001, 'Topic A', 'thesis', 9002, 'dummy'),
        (8002, 'Topic B', 'thesis', 9003, 'dummy')
    ");
    
    $pdo->exec("INSERT INTO registrations (id, topic_id, student_id, lecturer_id, status, registration_date) VALUES 
        (7001, 8001, 9001, 9002, 'completed', '2025-01-01 00:00:00')
    ");
    
    $pdo->exec("INSERT INTO registrations (id, topic_id, student_id, lecturer_id, status, registration_date) VALUES 
        (7002, 8002, 9001, 9003, 'in_progress', '2026-01-01 00:00:00')
    ");
    
    test('P01 CASE A - Supervisor A isolated to Topic A', function() {
        $result = ProfileBridge::getElectronicAcademicProfile(9002, 'lecturer', 9001);
        assertOk($result->isSuccess(), 'Must allow access for assigned supervisor');
        $model = $result->getData()->toArray();
        $topicTitle = $model['sections']['thesis']['topic_title'] ?? null;
        assertOk($topicTitle === 'Topic A', "Supervisor A saw: $topicTitle, expected Topic A");
    });
    
    test('P01 CASE B - Supervisor B isolated to Topic B', function() {
        $result = ProfileBridge::getElectronicAcademicProfile(9003, 'lecturer', 9001);
        assertOk($result->isSuccess(), 'Must allow access for assigned supervisor');
        $model = $result->getData()->toArray();
        $topicTitle = $model['sections']['thesis']['topic_title'] ?? null;
        assertOk($topicTitle === 'Topic B', "Supervisor B saw: $topicTitle, expected Topic B");
    });

    test('P01 CASE C - Unassigned lecturer C is denied', function() {
        $result = ProfileBridge::getElectronicAcademicProfile(9004, 'lecturer', 9001);
        assertOk($result->isFailure(), 'Must deny unassigned lecturer');
        assertOk($result->getErrorCode() === 'FORBIDDEN', 'Must be FORBIDDEN');
    });

} finally {
    $pdo->rollBack();
}

echo "\nSQL PROFILE SCOPE: $passed/$total PASS, $failed FAIL\n";
exit($failed===0?0:1);
