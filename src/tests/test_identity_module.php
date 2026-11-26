<?php
/**
 * tests/test_identity_module.php — Comprehensive Unit & Integration Tests for Milestone 2: Identity & Access Module
 *
 * Kiểm thử toàn diện:
 * 1. PSR-4 Autoloading cho các lớp trong SmartThesis\Modules\Identity
 * 2. Domain Models: Role, UserIdentity, User
 * 3. Repository: SqlUserRepository (Truy vấn CSDL thực tế)
 * 4. Application Use Cases:
 *    - AuthenticateUser (Success, Wrong Password, User Not Found, Suspended Account, Role Constraint)
 *    - GetCurrentUser (Logged-in Identity, Session retrieval)
 *    - AuthorizeAction (hasRole, can, Admin wildcard)
 *    - LogoutUser (Session destruction)
 * 5. SessionManager (Login, Regeneration, Flash message lifecycle, Logout)
 * 6. Legacy Adapter Bridge (src/includes/auth.php compatibility)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php'; // Nạp Legacy Bridge để đồng thời kiểm tra cả Bridge

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\User;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\UserRepositoryInterface;
use SmartThesis\Modules\Identity\Infrastructure\SqlUserRepository;
use SmartThesis\Modules\Identity\Infrastructure\SessionManager;
use SmartThesis\Modules\Identity\Infrastructure\SessionAdapter;
use SmartThesis\Modules\Identity\Application\AuthenticateUser;
use SmartThesis\Modules\Identity\Application\GetCurrentUser;
use SmartThesis\Modules\Identity\Application\AuthorizeAction;
use SmartThesis\Modules\Identity\Application\LogoutUser;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Shared\Infrastructure\Security\PasswordHasher;
use SmartThesis\Shared\Infrastructure\Security\PasswordHasherAdapter;

echo "=========================================================\n";
echo "🧪 [M2] RUNNING IDENTITY & ACCESS MODULE TEST SUITE\n";
echo "=========================================================\n\n";

$passed = 0;
$failed = 0;

function assertTest(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        echo "  ✅ [PASS] {$name}\n";
        $passed++;
    } else {
        echo "  ❌ [FAIL] {$name} " . ($detail ? "({$detail})" : "") . "\n";
        $failed++;
    }
}

$db = DatabaseConnection::getInstance();
$repo = new SqlUserRepository($db);

// -------------------------------------------------------------
// 1. PSR-4 Autoloading Verification
// -------------------------------------------------------------
echo "--- 1. PSR-4 Autoloading Verification ---\n";
assertTest("Autoload Role", class_exists(Role::class));
assertTest("Autoload UserIdentity", class_exists(UserIdentity::class));
assertTest("Autoload User", class_exists(User::class));
assertTest("Autoload UserRepositoryInterface", interface_exists(UserRepositoryInterface::class));
assertTest("Autoload SqlUserRepository", class_exists(SqlUserRepository::class));
assertTest("Autoload SessionManager", class_exists(SessionManager::class));
assertTest("Autoload AuthenticateUser", class_exists(AuthenticateUser::class));
assertTest("Autoload GetCurrentUser", class_exists(GetCurrentUser::class));
assertTest("Autoload AuthorizeAction", class_exists(AuthorizeAction::class));
assertTest("Autoload LogoutUser", class_exists(LogoutUser::class));
assertTest("Autoload IdentityBridge", class_exists(IdentityBridge::class));

// -------------------------------------------------------------
// 2. Domain Models (Role, UserIdentity, User)
// -------------------------------------------------------------
echo "\n--- 2. Domain Models ---\n";

$roleStudent = new Role(Role::STUDENT);
$roleAdmin = new Role(Role::ADMIN);
$roleLecturer = new Role(Role::LECTURER);

assertTest("Role name accessor", $roleStudent->getName() === 'student');
assertTest("Role display name", $roleStudent->getDisplayName() === 'Sinh viên');
assertTest("Role hasPermission specific", $roleStudent->hasPermission('TOPIC_REGISTER'));
assertTest("Role hasPermission negative", !$roleStudent->hasPermission('TOPIC_APPROVE'));
assertTest("Role Admin wildcard permission", $roleAdmin->hasPermission('ANY_RANDOM_PERMISSION'));
assertTest("Role structural equality match", $roleStudent->equals(new Role('student')));
assertTest("Role structural equality mismatch", !$roleStudent->equals($roleLecturer));

$identity = new UserIdentity(999, 'test_user', $roleStudent, 'Nguyễn Văn Test', 'test@example.com', true, 'active');
assertTest("UserIdentity accessors", $identity->getId() === 999 && $identity->getUsername() === 'test_user');
assertTest("UserIdentity isEligibleForLogin active", $identity->isEligibleForLogin());

$inactiveIdentity = new UserIdentity(998, 'suspended_user', $roleStudent, 'Suspended User', null, false, 'suspended');
assertTest("UserIdentity isEligibleForLogin suspended", !$inactiveIdentity->isEligibleForLogin());

// -------------------------------------------------------------
// 3. Database Persistence & Repository (Real DB Integration)
// -------------------------------------------------------------
echo "\n--- 3. Database Persistence & SqlUserRepository ---\n";

// Tạo tài khoản kiểm thử chuyên biệt
$testUsername = "m2_test_user_" . time();
$testPassword = "TestPassword@2026";
$testHash = PasswordHasher::hash($testPassword);
$testEmail = "{$testUsername}@smartthesis.test";

$testUser = new User(
    null,
    $testUsername,
    $testHash,
    "M2 Test User",
    new Role(Role::STUDENT),
    $testEmail,
    '0901234567',
    true,
    'active'
);

$saved = $repo->save($testUser);
assertTest("SqlUserRepository::save() new user", $saved && $testUser->isPersisted());
$testUserId = $testUser->getId();

// Tìm kiếm theo ID & Username
$foundUser = $repo->findById($testUserId);
assertTest("SqlUserRepository::findById()", $foundUser !== null && $foundUser->getUsername() === $testUsername);

$foundByUname = $repo->findByUsername($testUsername);
assertTest("SqlUserRepository::findByUsername()", $foundByUname !== null && $foundByUname->getId() === $testUserId);

$foundIdentity = $repo->findIdentityByUsername($testUsername);
assertTest("SqlUserRepository::findIdentityByUsername()", $foundIdentity !== null && $foundIdentity->getRoleName() === 'student');

// -------------------------------------------------------------
// 4. Application Use Cases
// -------------------------------------------------------------
echo "\n--- 4. Application Use Cases ---\n";

$sessionAdapter = new SessionAdapter();
$authUseCase = new AuthenticateUser($repo, $sessionAdapter, new PasswordHasherAdapter());

// 4a. Authenticate Success
$authResult = $authUseCase->execute($testUsername, $testPassword);
assertTest("AuthenticateUser::execute() success", $authResult->isSuccess());
assertTest("AuthenticateUser returns UserIdentity", $authResult->getData() instanceof UserIdentity);
assertTest("SessionManager::isLoggedIn() true after login", SessionManager::isLoggedIn());
assertTest("SessionManager::getUserId() matches test user", SessionManager::getUserId() === $testUserId);

// 4b. Authenticate Failure: Wrong Password
$failPassResult = $authUseCase->execute($testUsername, "WrongPassword123");
assertTest("AuthenticateUser::execute() invalid password", $failPassResult->isFailure() && $failPassResult->getErrorCode() === 'INVALID_CREDENTIALS');

// 4c. Authenticate Failure: Non-existent User
$failUserResult = $authUseCase->execute("non_existent_xyz_" . time(), "SomePass123");
assertTest("AuthenticateUser::execute() user not found", $failUserResult->isFailure() && $failUserResult->getErrorCode() === 'USER_NOT_FOUND');

// 4d. Authenticate Failure: Role Constraint (Chỉ cho phép Lecturer nhưng đăng nhập bằng Student)
$failRoleResult = $authUseCase->execute($testUsername, $testPassword, [Role::LECTURER]);
assertTest("AuthenticateUser::execute() role restriction", $failRoleResult->isFailure() && $failRoleResult->getErrorCode() === 'ROLE_NOT_ALLOWED');

// 4e. Authenticate Failure: Suspended Account
$testUser->deactivate();
$repo->save($testUser);
$failSuspended = $authUseCase->execute($testUsername, $testPassword);
assertTest("AuthenticateUser::execute() suspended account", $failSuspended->isFailure() && $failSuspended->getErrorCode() === 'ACCOUNT_SUSPENDED');

// Kích hoạt lại tài khoản để tiếp tục test
$testUser->activate();
$repo->save($testUser);
$authUseCase->execute($testUsername, $testPassword); // Login lại

// 4f. AuthorizeAction Use Case
$authorizer = new AuthorizeAction($sessionAdapter);
assertTest("AuthorizeAction::hasRole('student') true", $authorizer->hasRole(Role::STUDENT));
assertTest("AuthorizeAction::hasRole('lecturer') false", !$authorizer->hasRole(Role::LECTURER));
assertTest("AuthorizeAction::can('TOPIC_REGISTER') true", $authorizer->can('TOPIC_REGISTER'));
assertTest("AuthorizeAction::can('REPORT_EXPORT') false", !$authorizer->can('REPORT_EXPORT'));

// 4g. GetCurrentUser Use Case
$getCurrentUser = new GetCurrentUser($repo, $sessionAdapter);
$currentIdentity = $getCurrentUser->execute();
assertTest("GetCurrentUser::execute() returns identity", $currentIdentity !== null && $currentIdentity->getId() === $testUserId);

// 4h. LogoutUser Use Case
$logoutUseCase = new LogoutUser($sessionAdapter);
$logoutUseCase->execute();
assertTest("LogoutUser::execute() clears session", !SessionManager::isLoggedIn() && SessionManager::getUserId() === null);

// -------------------------------------------------------------
// 5. SessionManager & Flash Messaging
// -------------------------------------------------------------
echo "\n--- 5. SessionManager & Flash Messages ---\n";

SessionManager::setFlash('success', 'Thao tác thành công!');
assertTest("SessionManager::hasFlash() true", SessionManager::hasFlash('success'));
$flashMsg = SessionManager::getFlash('success');
assertTest("SessionManager::getFlash() retrieves message", $flashMsg === 'Thao tác thành công!');
assertTest("SessionManager flash message cleared after read", !SessionManager::hasFlash('success'));

// -------------------------------------------------------------
// 6. Legacy Adapter Bridge (src/includes/auth.php)
// -------------------------------------------------------------
echo "\n--- 6. Legacy Adapter Bridge (src/includes/auth.php) ---\n";

// Login lại qua IdentityBridge
$loginRes = IdentityBridge::authenticate($testUsername, $testPassword);
assertTest("IdentityBridge::authenticate()", $loginRes->isSuccess());

// Kiểm tra các hàm legacy toàn cục
assertTest("Legacy isLoggedIn() true", isLoggedIn());
assertTest("Legacy currentUser() matches ID", currentUser() === $testUserId);
assertTest("Legacy currentRole() matches role", currentRole() === 'student');
assertTest("Legacy currentName() matches name", currentName() === 'M2 Test User');
assertTest("Legacy hasRole('student') true", hasRole('student'));
assertTest("Legacy hasRole('admin') false", !hasRole('admin'));
assertTest("Legacy can('TOPIC_REGISTER') true", can('TOPIC_REGISTER'));
assertTest("Legacy hasPermission('TOPIC_REGISTER') alias", hasPermission('TOPIC_REGISTER'));

setFlash('info', 'Thông báo thử nghiệm Legacy');
assertTest("Legacy hasFlash('info') true", hasFlash('info'));
assertTest("Legacy getFlash('info') matches", getFlash('info') === 'Thông báo thử nghiệm Legacy');
assertTest("Legacy getFlash('info') cleared", !hasFlash('info'));

assertTest("Legacy ROLES constant defined", defined('ROLES') && isset(ROLES['student']));
assertTest("Legacy ROLE_PERMISSIONS constant defined", defined('ROLE_PERMISSIONS') && isset(ROLE_PERMISSIONS['student']));

// Đăng xuất qua IdentityBridge
IdentityBridge::logout();
assertTest("Legacy isLoggedIn() false after logout", !isLoggedIn());
assertTest("Legacy currentUser() null after logout", currentUser() === null);

// -------------------------------------------------------------
// DỌN DẸP DỮ LIỆU KIỂM THỬ
// -------------------------------------------------------------
$db->execute("DELETE FROM users WHERE id = ?", [$testUserId]);

// -------------------------------------------------------------
// TỔNG HỢP KẾT QUẢ
// -------------------------------------------------------------
echo "\n=========================================================\n";
$total = $passed + $failed;
echo "📊 M2 TEST RESULTS: {$passed}/{$total} Passed (" . round(($passed / $total) * 100) . "%)\n";
if ($failed === 0) {
    echo "🎉 ALL M2 IDENTITY & ACCESS TESTS PASSED!\n";
    echo "=========================================================\n";
    exit(0);
} else {
    echo "❌ SOME M2 TESTS FAILED! ({$failed} failed)\n";
    echo "=========================================================\n";
    exit(1);
}
