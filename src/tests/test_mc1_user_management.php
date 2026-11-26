<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

use SmartThesis\Modules\Identity\Domain\UserManagementPolicy;
use SmartThesis\Modules\Identity\Infrastructure\UserManagementGuard;

$policy = new UserManagementPolicy();
$guard = new UserManagementGuard($policy);
$pdo = $conn;
$passed = 0;
$failed = 0;

function mc1Assert(bool $condition, string $label): void
{
    global $passed, $failed;
    $condition ? $passed++ : $failed++;
    echo ($condition ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
}

function mc1Denied(callable $operation): bool
{
    try {
        $operation();
        return false;
    } catch (DomainException $e) {
        return true;
    }
}

mc1Assert($policy->canManage('secretary'), 'Secretary has USER_MANAGE scope');
mc1Assert(!$policy->canManage('dean'), 'Dean is not a user manager');
mc1Assert($policy->canAssignRole('secretary', 'student'), 'Secretary may assign student');
mc1Assert(!$policy->canAssignRole('secretary', 'admin'), 'Secretary cannot create administrator');
mc1Assert(!$policy->canAssignRole('admin', 'it_admin'), 'Admin cannot create IT administrator');
mc1Assert(!$policy->canAssignRole('admin', 'admin'), 'Admin cannot create peer administrator');
mc1Assert($policy->canAssignRole('it_admin', 'admin'), 'IT admin may assign administrator');
mc1Assert(!$policy->canAssignRole('it_admin', 'invented_role'), 'Unknown role fails closed');
mc1Assert(!$policy->canEdit(1, 'it_admin', 1, 'it_admin', 'admin'), 'Self-demotion denied');
mc1Assert(!$policy->canDisableOrDelete(1, 'it_admin', 1, 'it_admin', 2), 'Self-delete/deactivate denied');
mc1Assert(!$policy->canDisableOrDelete(1, 'it_admin', 2, 'admin', 1), 'Last active privileged account protected');

$pdo->beginTransaction();
try {
    $ids = [];
    foreach (['it_admin', 'admin', 'secretary', 'student'] as $role) {
        $username = 'mc1_guard_' . $role . '_' . bin2hex(random_bytes(5));
        $stmt = $pdo->prepare(
            "INSERT INTO users (username, password, full_name, email, role, is_active, is_deleted, account_status) "
            . "VALUES (?, 'not-a-login', 'MC1 guard fixture', ?, ?, 1, 0, 'active')"
        );
        $stmt->execute([$username, $username . '@test.invalid', $role]);
        $ids[$role] = (int)$pdo->lastInsertId();
    }

    $student = $guard->lockTarget($pdo, $ids['secretary'], 'secretary', $ids['student'], 'edit', 'lecturer');
    mc1Assert($student['role'] === 'student', 'DB-backed secretary edit of basic target allowed');
    mc1Assert(mc1Denied(fn() => $guard->lockTarget($pdo, $ids['secretary'], 'secretary', $ids['admin'], 'edit', 'student')),
        'DB-backed secretary cannot demote administrator');
    mc1Assert(mc1Denied(fn() => $guard->lockTarget($pdo, $ids['admin'], 'admin', $ids['it_admin'], 'delete')),
        'DB-backed admin cannot delete IT administrator');
    mc1Assert(mc1Denied(fn() => $guard->lockTarget($pdo, $ids['it_admin'], 'it_admin', $ids['it_admin'], 'toggle')),
        'DB-backed IT admin cannot self-deactivate');
    mc1Assert(mc1Denied(fn() => $guard->lockTarget($pdo, $ids['student'], 'it_admin', $ids['admin'], 'reset')),
        'DB-backed actor role spoof rejected');
    mc1Assert(mc1Denied(fn() => $guard->lockTarget($pdo, $ids['it_admin'], 'it_admin', $ids['admin'], 'edit', 'invented_role')),
        'DB-backed unknown target role rejected');
    $stillActive = $pdo->prepare('SELECT role, is_active, is_deleted FROM users WHERE id = ?');
    $stillActive->execute([$ids['admin']]);
    $row = $stillActive->fetch(PDO::FETCH_ASSOC);
    mc1Assert($row['role'] === 'admin' && (int)$row['is_active'] === 1 && (int)$row['is_deleted'] === 0,
        'Denied mutations leave protected DB row unchanged');
} finally {
    $pdo->rollBack();
}

echo "MC-1 USER MANAGEMENT: {$passed} PASS, {$failed} FAIL" . PHP_EOL;
exit($failed === 0 ? 0 : 1);