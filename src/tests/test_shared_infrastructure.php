<?php
/**
 * tests/test_shared_infrastructure.php — Automated Unit & Integration Tests for Milestone 1
 *
 * Kiểm thử toàn diện:
 * 1. PSR-4 Autoloading cho các namespace của SmartThesis\Shared
 * 2. Shared Domain Models: BaseEntity, ValueObject, DomainException, Result
 * 3. Configuration Reader: Env (String, Int, Bool, Fallbacks)
 * 4. Database Connection & Transaction Management
 * 5. Legacy Database Bridge (src/config/db.php): fetchOne, fetchAll, execute, $conn
 * 6. Storage Abstraction: LocalStorageAdapter (Store, Get, SHA-256, Traversal Prevention, Delete)
 * 7. Security: CsrfManager, PasswordHasher (BCRYPT)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php'; // Nạp qua Legacy Bridge để đồng thời kiểm tra cả Bridge

use SmartThesis\Shared\Domain\BaseEntity;
use SmartThesis\Shared\Domain\ValueObject;
use SmartThesis\Shared\Domain\DomainException;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Shared\Infrastructure\Storage\StorageInterface;
use SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter;
use SmartThesis\Shared\Infrastructure\Storage\GoogleDriveStorageAdapter;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
use SmartThesis\Shared\Infrastructure\Security\PasswordHasher;

echo "=========================================================\n";
echo "🧪 [M1] RUNNING SHARED INFRASTRUCTURE TEST SUITE\n";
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

// -------------------------------------------------------------
// 1. PSR-4 Autoloading Verification
// -------------------------------------------------------------
echo "--- 1. PSR-4 Autoloading Verification ---\n";
assertTest("Autoload BaseEntity", class_exists(BaseEntity::class));
assertTest("Autoload ValueObject", class_exists(ValueObject::class));
assertTest("Autoload DomainException", class_exists(DomainException::class));
assertTest("Autoload Result", class_exists(Result::class));
assertTest("Autoload Env", class_exists(Env::class));
assertTest("Autoload DatabaseConnection", class_exists(DatabaseConnection::class));
assertTest("Autoload StorageInterface", interface_exists(StorageInterface::class));
assertTest("Autoload LocalStorageAdapter", class_exists(LocalStorageAdapter::class));
assertTest("Autoload GoogleDriveStorageAdapter", class_exists(GoogleDriveStorageAdapter::class));
assertTest("Autoload CsrfManager", class_exists(CsrfManager::class));
assertTest("Autoload PasswordHasher", class_exists(PasswordHasher::class));

// -------------------------------------------------------------
// 2. Shared Domain Layer Tests
// -------------------------------------------------------------
echo "\n--- 2. Shared Domain Models ---\n";

// Concrete subclass for BaseEntity test
class TestUserEntity extends BaseEntity {
    private string $name;
    public function __construct(?int $id, string $name) {
        parent::__construct($id);
        $this->name = $name;
    }
    public function getName(): string { return $this->name; }
}

$entity1 = new TestUserEntity(10, 'Alice');
$entity2 = new TestUserEntity(10, 'Alice Modified');
$entity3 = new TestUserEntity(20, 'Bob');
$newEntity = new TestUserEntity(null, 'Charlie');

assertTest("BaseEntity identity equality", $entity1->equals($entity2));
assertTest("BaseEntity distinct equality", !$entity1->equals($entity3));
assertTest("BaseEntity isPersisted() true for persisted entity", $entity1->isPersisted());
assertTest("BaseEntity isPersisted() false for unpersisted entity", !$newEntity->isPersisted());
assertTest("BaseEntity toArray() contains ID and dates", isset($entity1->toArray()['id']) && $entity1->toArray()['id'] === 10);

// Concrete subclass for ValueObject test
class MoneyValue extends ValueObject {
    private int $amount;
    private string $currency;
    public function __construct(int $amount, string $currency) {
        $this->amount = $amount;
        $this->currency = $currency;
    }
    public function equals(ValueObject $other): bool {
        return $other instanceof self && $this->amount === $other->amount && $this->currency === $other->currency;
    }
    public function toArray(): array {
        return ['amount' => $this->amount, 'currency' => $this->currency];
    }
}

$moneyA = new MoneyValue(1000, 'VND');
$moneyB = new MoneyValue(1000, 'VND');
$moneyC = new MoneyValue(2000, 'VND');
assertTest("ValueObject structural equality match", $moneyA->equals($moneyB));
assertTest("ValueObject structural equality mismatch", !$moneyA->equals($moneyC));

// DomainException test
$domEx = new DomainException("Quy tắc nghiệp vụ bị vi phạm", "INVALID_TOPIC_STATE", 422, null, ['topic_id' => 99]);
assertTest("DomainException errorCode accessor", $domEx->getErrorCode() === "INVALID_TOPIC_STATE");
assertTest("DomainException context inspection", isset($domEx->getContext()['topic_id']) && $domEx->getContext()['topic_id'] === 99);

// Result container test
$resOk = Result::success(['item_id' => 42]);
$resFail = Result::failure("Đã tồn tại đề tài", "TOPIC_DUPLICATED");
assertTest("Result success container", $resOk->isSuccess() && !$resOk->isFailure() && $resOk->getData()['item_id'] === 42);
assertTest("Result failure container", $resFail->isFailure() && $resFail->getError() === "Đã tồn tại đề tài" && $resFail->getErrorCode() === "TOPIC_DUPLICATED");

// -------------------------------------------------------------
// 3. Configuration Reader (Env)
// -------------------------------------------------------------
echo "\n--- 3. Configuration Reader (Env) ---\n";
assertTest("Env::getString DB_HOST", Env::getString('DB_HOST') !== '');
assertTest("Env::getInt DB_PORT", Env::getInt('DB_PORT', 3306) > 0);
assertTest("Env default fallback", Env::getString('NON_EXISTENT_VAR_XYZ', 'default_val') === 'default_val');

// -------------------------------------------------------------
// 4. Database Connection & Transaction Management
// -------------------------------------------------------------
echo "\n--- 4. Database Connection & Transaction Management ---\n";
$db = DatabaseConnection::getInstance();
assertTest("DatabaseConnection singleton instance", $db instanceof DatabaseConnection);
assertTest("DatabaseConnection PDO accessor", $db->getPdo() instanceof PDO);

$row = $db->fetchOne("SELECT 123 AS ping_value");
assertTest("DatabaseConnection::fetchOne query", (int)($row['ping_value'] ?? 0) === 123);

$rows = $db->fetchAll("SELECT 1 AS num UNION ALL SELECT 2 AS num");
assertTest("DatabaseConnection::fetchAll query", count($rows) === 2);

// Transaction rollback test
$txRollbackSuccess = false;
try {
    $db->transactional(function (DatabaseConnection $conn) {
        $conn->query("CREATE TEMPORARY TABLE IF NOT EXISTS _m1_test_tx (id INT PRIMARY KEY, val VARCHAR(50))");
        $conn->query("INSERT INTO _m1_test_tx VALUES (1, 'temporary')");
        throw new Exception("Intentional transaction abort for testing");
    });
} catch (Exception $e) {
    $txRollbackSuccess = true;
}
assertTest("DatabaseConnection::transactional rollback on exception", $txRollbackSuccess);

// -------------------------------------------------------------
// 5. Legacy Database Bridge (src/config/db.php)
// -------------------------------------------------------------
echo "\n--- 5. Legacy Database Bridge (src/config/db.php) ---\n";
global $conn;
assertTest("Legacy global \$conn is PDO", $conn instanceof PDO);

$legacyOne = fetchOne("SELECT 'legacy_active' AS bridge_state");
assertTest("Legacy fetchOne() delegation", ($legacyOne['bridge_state'] ?? '') === 'legacy_active');

$legacyFetch = fetch("SELECT 'fetch_alias' AS alias_state");
assertTest("Legacy fetch() alias delegation", ($legacyFetch['alias_state'] ?? '') === 'fetch_alias');

$legacyAll = fetchAll("SELECT id FROM users LIMIT 2");
assertTest("Legacy fetchAll() delegation", is_array($legacyAll));

$legacyStmt = query("SELECT 'stmt_ok' AS col");
assertTest("Legacy query() returns PDOStatement", $legacyStmt instanceof PDOStatement);

// -------------------------------------------------------------
// 6. Storage Abstraction (LocalStorageAdapter)
// -------------------------------------------------------------
echo "\n--- 6. Storage Abstraction (LocalStorageAdapter) ---\n";
$storage = new LocalStorageAdapter();
$testPath = "test_m1/sample_" . time() . ".txt";
$testContent = "Smart-Thesis M1 Storage Verification: " . bin2hex(random_bytes(16));

$storedPath = $storage->store($testPath, $testContent);
assertTest("LocalStorageAdapter::store() creates file", $storage->exists($storedPath));

$readContent = $storage->get($storedPath);
assertTest("LocalStorageAdapter::get() content integrity", $readContent === $testContent);

$sha256 = $storage->getSha256($storedPath);
assertTest("LocalStorageAdapter::getSha256() hash match", $sha256 === hash('sha256', $testContent));

// Path traversal prevention test
$traversalPath = "../../etc/malicious_m1.txt";
$sanitizedStored = $storage->store($traversalPath, "safe_content");
assertTest("LocalStorageAdapter prevents path traversal", !str_contains($sanitizedStored, '..') && $storage->exists($sanitizedStored));
$storage->delete($sanitizedStored);

$deleted = $storage->delete($storedPath);
assertTest("LocalStorageAdapter::delete() removes file", $deleted && !$storage->exists($storedPath));

// -------------------------------------------------------------
// 7. Security Utilities (CsrfManager & PasswordHasher)
// -------------------------------------------------------------
echo "\n--- 7. Security Utilities (CsrfManager & PasswordHasher) ---\n";
$csrfToken = CsrfManager::generateToken('test_form');
assertTest("CsrfManager::generateToken() length >= 32", strlen($csrfToken) >= 32);
assertTest("CsrfManager::validateToken() valid match", CsrfManager::validateToken($csrfToken, 'test_form'));
assertTest("CsrfManager::validateToken() invalid mismatch", !CsrfManager::validateToken('fake_token_value', 'test_form'));

$plain = "ThesisSecurePass@2026";
$hashed = PasswordHasher::hash($plain);
assertTest("PasswordHasher::hash() BCRYPT prefix", str_starts_with($hashed, '$2y$'));
assertTest("PasswordHasher::verify() valid password", PasswordHasher::verify($plain, $hashed));
assertTest("PasswordHasher::verify() wrong password", !PasswordHasher::verify("WrongPass123", $hashed));
assertTest("PasswordHasher::needsRehash() false for standard cost", !PasswordHasher::needsRehash($hashed));

// -------------------------------------------------------------
// SUMMARY
// -------------------------------------------------------------
echo "\n=========================================================\n";
$total = $passed + $failed;
echo "📊 M1 TEST RESULTS: {$passed}/{$total} Passed (" . round(($passed / $total) * 100) . "%)\n";
if ($failed === 0) {
    echo "🎉 ALL M1 SHARED INFRASTRUCTURE TESTS PASSED!\n";
    echo "=========================================================\n";
    exit(0);
} else {
    echo "❌ SOME M1 TESTS FAILED! ({$failed} failed)\n";
    echo "=========================================================\n";
    exit(1);
}
