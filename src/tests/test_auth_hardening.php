<?php

declare(strict_types=1);

/**
 * M7.1C — Authentication, recovery, and enterprise verification hardening.
 */

ob_start();
require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Identity\Application\AuthenticateUser;
use SmartThesis\Modules\Identity\Application\EnterpriseRegistrationGuard;
use SmartThesis\Modules\Identity\Application\GetCurrentUser;
use SmartThesis\Modules\Identity\Application\PasswordRecoveryService;
use SmartThesis\Modules\Identity\Domain\PasswordResetRepositoryInterface;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\User;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\UserRepositoryInterface;
use SmartThesis\Modules\Identity\Infrastructure\SessionManager;
use SmartThesis\Modules\Identity\Infrastructure\SessionAdapter;
use SmartThesis\Shared\Infrastructure\Security\PasswordHasher;
use SmartThesis\Shared\Infrastructure\Security\PasswordHasherAdapter;
use SmartThesis\Shared\Infrastructure\Security\RateLimiter;

$passed = 0;
$failed = 0;
$total = 0;

function authIt(string $description, callable $test): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $test();
        echo "  [PASS] {$description}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$description}: {$e->getMessage()}\n";
        $failed++;
    }
}

function authAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function authSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' expected=' . var_export($expected, true)
            . ' actual=' . var_export($actual, true));
    }
}

function isolatedLimiter(?callable $clock = null): array
{
    $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'm71c_' . bin2hex(random_bytes(8));
    return [new RateLimiter($directory, $clock), $directory];
}

function removeLimiterDirectory(string $directory): void
{
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($directory);
}

final class InMemoryPasswordResetRepository implements PasswordResetRepositoryInterface
{
    public array $rows = [];
    public array $users = [];
    public ?string $lastStoredToken = null;
    public bool $failPasswordUpdate = false;
    private int $nextId = 1;
    private ?array $snapshot = null;

    public function beginTransaction(): bool
    {
        if ($this->snapshot !== null) {
            return false;
        }
        $this->snapshot = [$this->rows, $this->users, $this->nextId];
        return true;
    }

    public function commit(): bool
    {
        $this->snapshot = null;
        return true;
    }

    public function rollBack(): bool
    {
        if ($this->snapshot !== null) {
            [$this->rows, $this->users, $this->nextId] = $this->snapshot;
            $this->snapshot = null;
        }
        return true;
    }

    public function create(string $email, string $tokenHash, string $expiresAt): int
    {
        $this->lastStoredToken = $tokenHash;
        $this->rows[] = [
            'id' => $this->nextId++,
            'email' => $email,
            'token' => $tokenHash,
            'expires_at' => $expiresAt,
        ];
        return 1;
    }

    public function findValid(string $tokenHash, string $now): ?array
    {
        foreach (array_reverse($this->rows) as $row) {
            if (hash_equals($row['token'], $tokenHash) && $row['expires_at'] > $now) {
                return $row;
            }
        }
        return null;
    }

    public function findValidForUpdate(string $tokenHash, string $now): ?array
    {
        return $this->findValid($tokenHash, $now);
    }

    public function deleteById(int $id): int
    {
        foreach ($this->rows as $index => $row) {
            if ($row['id'] === $id) {
                array_splice($this->rows, $index, 1);
                return 1;
            }
        }
        return 0;
    }

    public function deleteByEmail(string $email): int
    {
        $before = count($this->rows);
        $this->rows = array_values(array_filter(
            $this->rows,
            static fn(array $row): bool => $row['email'] !== $email
        ));
        return $before - count($this->rows);
    }

    public function findRecoverableUserByEmail(string $email): ?array
    {
        return $this->users[$email] ?? null;
    }

    public function updatePassword(int $userId, string $passwordHash): int
    {
        if ($this->failPasswordUpdate) {
            return 0;
        }
        foreach ($this->users as &$user) {
            if ((int)$user['id'] === $userId) {
                $user['password'] = $passwordHash;
                return 1;
            }
        }
        return 0;
    }
}

final class InMemoryUserRepository implements UserRepositoryInterface
{
    public bool $enterpriseVerified = false;
    public int $lastLoginUpdates = 0;
    /** @var array<string, User> */
    public array $users = [];

    public function findById(int $id): ?User
    {
        foreach ($this->users as $user) {
            if ($user->getId() === $id) {
                return $user;
            }
        }
        return null;
    }

    public function findByUsername(string $username): ?User
    {
        return $this->users[$username] ?? null;
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->getEmail() === $email) {
                return $user;
            }
        }
        return null;
    }

    public function findByGoogleId(string $googleId): ?User
    {
        return null;
    }

    public function findIdentityById(int $id): ?UserIdentity
    {
        return $this->findById($id)?->toIdentity();
    }

    public function findIdentityByUsername(string $username): ?UserIdentity
    {
        return $this->findByUsername($username)?->toIdentity();
    }

    public function isEnterpriseVerified(int $userId): bool
    {
        return $this->enterpriseVerified;
    }

    public function save(User $user): bool
    {
        $this->users[$user->getUsername()] = $user;
        return true;
    }

    public function updateLastLogin(int $userId): void
    {
        $this->lastLoginUpdates++;
    }

    public function updateGoogleIdAndAvatar(int $userId, string $googleId, ?string $avatarUrl): void
    {
    }
}

function makeRecoveryFixture(int $now = 2_000_000_000): array
{
    $repo = new InMemoryPasswordResetRepository();
    $repo->users['known@example.test'] = [
        'id' => 7,
        'full_name' => 'Known User',
        'email' => 'known@example.test',
        'password' => PasswordHasher::hash('OldPassword!'),
    ];
    [$limiter, $directory] = isolatedLimiter(static fn(): int => $now);
    return [
        new PasswordRecoveryService($repo, $limiter, new PasswordHasherAdapter(), static fn(): int => $now),
        $repo,
        $directory,
    ];
}

function runVerificationTransition(string $role): array
{
    $source = (string)file_get_contents(__DIR__ . '/../api/admin/verify_enterprise.php');
    $source = (string)preg_replace('/^\s*<\?php\s*/', '', $source, 1);
    $source = (string)preg_replace('/^\s*require_once\s+[^;]+;\s*$/m', '', $source);
    $tracePath = tempnam(sys_get_temp_dir(), 'm71c_verify_trace_');
    $runnerPath = tempnam(sys_get_temp_dir(), 'm71c_verify_run_');
    authAssert($tracePath !== false && $runnerPath !== false, 'Unable to allocate verification harness');
    $csrf = bin2hex(random_bytes(32));

    $runner = '<?php
        session_start();
        $_SESSION = ' . var_export(['user_id' => 9, 'role' => $role, '_csrf' => ['csrf_token' => $csrf]], true) . ';
        $_SERVER["REQUEST_METHOD"] = "POST";
        $_POST = ["enterprise_id" => "50", "is_verified" => "1", "csrf_token" => ' . var_export($csrf, true) . '];
        $GLOBALS["m71c_mutations"] = 0;
        $GLOBALS["m71c_trace_path"] = ' . var_export($tracePath, true) . ';
        register_shutdown_function(static function (): void {
            $status = http_response_code();
            file_put_contents($GLOBALS["m71c_trace_path"], json_encode([
                "http_code" => $status === false ? 200 : $status,
                "mutations" => $GLOBALS["m71c_mutations"],
            ]));
        });
        require_once ' . var_export(__DIR__ . '/../shared/Infrastructure/Security/CsrfManager.php', true) . ';
        class_alias(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::class, "CsrfManager");
        function checkRole(string|array $roles): void {
            if (!in_array($_SESSION["role"] ?? "", (array)$roles, true)) {
                http_response_code(403);
                exit;
            }
        }
        require_once ' . var_export(__DIR__ . '/../vendor/autoload.php', true) . ';
        function currentUser(): int { return (int)$_SESSION["user_id"]; }
        class M71CVerifyStatement extends PDOStatement {
            public function __construct(private string $sql) {}
            public function execute(?array $params = null): bool {
                if (str_starts_with($this->sql, "UPDATE enterprises SET is_verified=")) $GLOBALS["m71c_mutations"]++;
                return true;
            }
            public function fetchColumn(int $column = 0): mixed {
                return str_starts_with($this->sql, "SELECT role FROM users") ? $_SESSION["role"] : 50;
            }
        }
        class M71CVerifyConnection extends PDO {
            private bool $transaction = false;
            public function __construct() {}
            public function prepare(string $sql, array $options = []): PDOStatement|false { return new M71CVerifyStatement($sql); }
            public function inTransaction(): bool { return $this->transaction; }
            public function beginTransaction(): bool { $this->transaction = true; return true; }
            public function commit(): bool { $this->transaction = false; return true; }
            public function rollBack(): bool { $this->transaction = false; return true; }
        }
        $conn = new M71CVerifyConnection();
    ' . "\n" . $source;

    try {
        file_put_contents($runnerPath, $runner);
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($runnerPath) . ' 2>&1');
        return json_decode((string)file_get_contents($tracePath), true) ?: [];
    } finally {
        @unlink($runnerPath);
        @unlink($tracePath);
    }
}

function csrfRegressionOutput(): array
{
    static $result = null;
    if ($result === null) {
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/test_p1_csrf_matrix.php') . ' 2>&1';
        exec($command, $output, $code);
        $result = [$code, implode("\n", $output)];
    }
    return $result;
}

echo "============================================================\n";
echo "   SMART-THESIS: M7.1C AUTH HARDENING TESTS\n";
echo "============================================================\n\n";

authIt('RESET-01: generated credential carries 256 random bits in 43 base64url characters', function (): void {
    $token = PasswordRecoveryService::generateToken();
    authSame(43, strlen($token), 'Token length mismatch');
    authAssert((bool)preg_match('/^[A-Za-z0-9_-]{43}$/D', $token), 'Token is not unpadded base64url');
    $decoded = base64_decode(strtr($token, '-_', '+/') . '=', true);
    authSame(PasswordRecoveryService::TOKEN_BYTES, strlen((string)$decoded), 'Decoded entropy mismatch');
});

authIt('RESET-02: only SHA-256 token digest is persisted while raw token reaches delivery', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $raw = null;
        $service->requestReset('known@example.test', '10.0.0.1', 'browser-a', function (string $token) use (&$raw): void {
            $raw = $token;
        });
        authAssert(is_string($raw), 'Delivery did not receive credential');
        authSame(hash('sha256', $raw), $repo->lastStoredToken, 'Stored token is not the digest');
        authAssert($repo->lastStoredToken !== $raw, 'Raw credential was persisted');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('RESET-03: valid token is inspectable and atomically changes the password', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $token = '';
        $service->requestReset('known@example.test', '10.0.0.2', 'browser-b', function (string $raw) use (&$token): void {
            $token = $raw;
        });
        authAssert($service->inspectToken($token) !== null, 'Valid token was not found');
        authAssert($service->consumeToken($token, 'NewPassword!23'), 'Valid token was not consumed');
        authAssert(password_verify('NewPassword!23', $repo->users['known@example.test']['password']), 'New password hash is invalid');
        authSame([], $repo->rows, 'Consumed credential was not deleted');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('RESET-04: wrong, malformed, and legacy 8-character tokens are denied', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        authSame(null, $service->inspectToken(str_repeat('B', 43)), 'Wrong token was accepted');
        authSame(null, $service->inspectToken('ABCDEFGH'), 'Legacy token was accepted');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('RESET-05: an expired server-side credential is denied', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $repo->create('known@example.test', hash('sha256', str_repeat('A', 43)), '2000-01-01 00:00:00');
        authSame(null, $service->inspectToken(str_repeat('A', 43)), 'Expired token was accepted');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('RESET-06: a consumed token cannot be reused', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $token = '';
        $service->requestReset('known@example.test', '10.0.0.3', 'browser-c', function (string $raw) use (&$token): void {
            $token = $raw;
        });
        authAssert($service->consumeToken($token, 'FirstPassword!'), 'First consume failed');
        authAssert(!$service->consumeToken($token, 'SecondPassword!'), 'Second consume succeeded');
        authAssert(password_verify('FirstPassword!', $repo->users['known@example.test']['password']), 'Second attempt changed password');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('TRANSACTION-01: failed password update rolls back token deletion and password state', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $token = '';
        $service->requestReset('known@example.test', '10.0.0.4', 'browser-d', function (string $raw) use (&$token): void {
            $token = $raw;
        });
        $oldHash = $repo->users['known@example.test']['password'];
        $repo->failPasswordUpdate = true;
        try {
            $service->consumeToken($token, 'WillNotCommit!');
            throw new RuntimeException('Expected update failure was not raised');
        } catch (RuntimeException $e) {
            authAssert($e->getMessage() !== 'Expected update failure was not raised', $e->getMessage());
        }
        authAssert($service->inspectToken($token) !== null, 'Rollback did not restore token');
        authSame($oldHash, $repo->users['known@example.test']['password'], 'Rollback changed password');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('RESET-07: locked double-consume semantics deny the second consumer', function (): void {
    $source = file_get_contents(__DIR__ . '/../modules/Identity/Infrastructure/SqlPasswordResetRepository.php');
    authAssert(str_contains((string)$source, 'BINARY token = ?'), 'Digest lookup is not byte exact');
    authAssert(str_contains((string)$source, 'FOR UPDATE'), 'Atomic consume lacks a row lock');

    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $token = '';
        $service->requestReset('known@example.test', '10.0.0.6', 'browser-f', function (string $raw) use (&$token): void {
            $token = $raw;
        });
        authAssert($service->consumeToken($token, 'WinnerPassword!'), 'First consumer lost unexpectedly');
        authAssert(!$service->consumeToken($token, 'LoserPassword!'), 'Second consumer reused locked token');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('RESET-08: raw reset credential is absent from application logs', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    $logPath = tempnam(sys_get_temp_dir(), 'm71c_auth_log_');
    authAssert($logPath !== false, 'Unable to allocate log capture');
    $previousLog = ini_get('error_log');
    try {
        ini_set('error_log', $logPath);
        $token = '';
        $service->requestReset('known@example.test', '10.0.0.7', 'browser-g', function (string $raw) use (&$token): void {
            $token = $raw;
        });
        authAssert($token !== '', 'No raw credential generated');
        authAssert(!str_contains((string)file_get_contents($logPath), $token), 'Raw credential appeared in logs');
        foreach (['PasswordRecoveryService.php', '../forgot-password.php', '../reset-password.php'] as $relative) {
            $path = str_starts_with($relative, '../')
                ? __DIR__ . '/' . $relative
                : __DIR__ . '/../modules/Identity/Application/' . $relative;
            $source = (string)file_get_contents($path);
            authAssert(!preg_match('/error_log\([^;]*(rawToken|token)/i', $source), basename($path) . ' logs token material');
        }
    } finally {
        ini_set('error_log', (string)$previousLog);
        @unlink($logPath);
        removeLimiterDirectory($directory);
    }
});

authIt('RESET-09: successful reset stores a password_verify-compatible bcrypt hash', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $token = '';
        $service->requestReset('known@example.test', '10.0.0.8', 'browser-h', function (string $raw) use (&$token): void {
            $token = $raw;
        });
        authAssert($service->consumeToken($token, 'HashedPassword!23'), 'Password update failed');
        $hash = $repo->users['known@example.test']['password'];
        authAssert(str_starts_with($hash, '$2'), 'Password is not bcrypt');
        authAssert(password_verify('HashedPassword!23', $hash), 'Stored hash cannot verify password');
        authAssert($hash !== 'HashedPassword!23', 'Plaintext password was stored');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('RATE-01: repeated reset guesses are throttled by IP, browser, and token digest dimensions', function (): void {
    [$limiter, $directory] = isolatedLimiter(static fn(): int => 2_000_000_000);
    try {
        $repo = new InMemoryPasswordResetRepository();
        $service = new PasswordRecoveryService($repo, $limiter, new PasswordHasherAdapter(), static fn(): int => 2_000_000_000);
        $token = PasswordRecoveryService::generateToken();
        for ($i = 0; $i < 6; $i++) {
            authAssert($service->allowTokenAttempt($token, '10.0.0.5', 'browser-e'), 'Allowed token attempt denied too early');
        }
        authAssert(!$service->allowTokenAttempt($token, '10.0.0.5', 'browser-e'), 'Seventh token guess was not throttled');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('FORGOT-01: a normal known-account reset request is accepted for delivery', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $delivered = false;
        $response = $service->requestReset('known@example.test', '10.0.1.1', 'known-browser', function () use (&$delivered): void {
            $delivered = true;
        });
        authAssert($delivered, 'Normal reset request was not delivered');
        authSame(PasswordRecoveryService::GENERIC_REQUEST_MESSAGE, $response, 'Normal response mismatch');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('FORGOT-02: fourth request for one email is suppressed inside the 15-minute window', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $deliveries = 0;
        for ($i = 0; $i < 4; $i++) {
            $service->requestReset('known@example.test', '10.0.2.' . $i, 'browser-' . $i, function () use (&$deliveries): void {
                $deliveries++;
            });
        }
        authSame(3, $deliveries, 'Email limit did not suppress delivery');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('FORGOT-03: known and unknown accounts receive exactly the same public response', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $known = $service->requestReset('known@example.test', '10.0.1.3', 'known-browser-2', static function (): void {});
        $unknown = $service->requestReset('unknown@example.test', '10.0.1.4', 'unknown-browser-2', static function (): void {});
        authSame($known, $unknown, 'Account enumeration response differs');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('RATE-02: limiter persists only hashed subjects, never raw email or IP data', function (): void {
    [$service, $repo, $directory] = makeRecoveryFixture();
    try {
        $service->requestReset('known@example.test', '203.0.113.25', 'sensitive-browser', static function (): void {});
        foreach (glob($directory . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
            authAssert(!str_contains(basename($file), 'known@example.test'), 'Raw email leaked in filename');
            $contents = (string)file_get_contents($file);
            authAssert(!str_contains($contents, '203.0.113.25'), 'Raw IP leaked in limiter state');
        }
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('REGISTER-01: a normal enterprise registration attempt is allowed', function (): void {
    [$limiter, $directory] = isolatedLimiter(static fn(): int => 2_000_000_000);
    try {
        $guard = new EnterpriseRegistrationGuard($limiter);
        authAssert($guard->allow('10.0.3.1', 'partner@example.test', 'reg-browser-1'), 'First registration denied');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('REGISTER-02: abusive rapid registration is throttled on the third email attempt', function (): void {
    [$limiter, $directory] = isolatedLimiter(static fn(): int => 2_000_000_000);
    try {
        $guard = new EnterpriseRegistrationGuard($limiter);
        authAssert($guard->allow('10.0.3.1', 'partner@example.test', 'reg-browser-1'), 'First registration denied');
        authAssert($guard->allow('10.0.3.2', 'partner@example.test', 'reg-browser-2'), 'Second registration denied');
        authAssert(!$guard->allow('10.0.3.3', 'partner@example.test', 'reg-browser-3'), 'Third registration was not throttled');
    } finally {
        removeLimiterDirectory($directory);
    }
});

authIt('REGISTER-03: registration persists enterprise profiles as unverified and does not create a session', function (): void {
    $source = file_get_contents(__DIR__ . '/../register_enterprise.php');
    authAssert((bool)preg_match('/is_verified\) VALUES \([^;]+, 0\)/s', (string)$source), 'Registration no longer defaults to unverified');
    authAssert(!str_contains((string)$source, 'SessionManager::login'), 'Registration unexpectedly auto-authenticates');
    authAssert(!str_contains((string)$source, 'getMessage()'), 'Registration exposes raw exception text');
});

$passwordHash = PasswordHasher::hash('EnterprisePassword!');
$enterprise = new User(50, 'partner', $passwordHash, 'Partner', new Role(Role::ENTERPRISE), 'partner@example.test');
$student = new User(51, 'student', $passwordHash, 'Student', new Role(Role::STUDENT), 'student@example.test');

authIt('ENT-01: an unverified enterprise is denied before session creation', function () use ($enterprise): void {
    $repo = new InMemoryUserRepository();
    $repo->users['partner'] = $enterprise;
    $repo->enterpriseVerified = false;
    $_SESSION = [];
    $result = (new AuthenticateUser($repo, new SessionAdapter(), new PasswordHasherAdapter()))->execute('partner', 'EnterprisePassword!', [Role::ENTERPRISE]);
    authAssert($result->isFailure(), 'Unverified enterprise authenticated');
    authSame('ENTERPRISE_VERIFICATION_REQUIRED', $result->getErrorCode(), 'Wrong denial reason');
    authAssert(!isset($_SESSION['user_id']), 'Denied enterprise received a session');
    authSame(0, $repo->lastLoginUpdates, 'Denied login updated last-login state');
});

authIt('ENT-02: verified active enterprise authenticates and rotates the session ID', function () use ($enterprise): void {
    $repo = new InMemoryUserRepository();
    $repo->users['partner'] = $enterprise;
    $repo->enterpriseVerified = true;
    SessionManager::start();
    $_SESSION = [];
    $before = session_id();
    $result = (new AuthenticateUser($repo, new SessionAdapter(), new PasswordHasherAdapter()))->execute('partner', 'EnterprisePassword!', [Role::ENTERPRISE]);
    authAssert($result->isSuccess(), 'Verified enterprise was denied');
    authSame(50, SessionManager::getUserId(), 'Authenticated identity not stored');
    authAssert(session_id() !== '' && session_id() !== $before, 'Session ID was not rotated');
});

authIt('ENT-03: student request data cannot perform an enterprise verification transition', function (): void {
    $result = runVerificationTransition(Role::STUDENT);
    authSame(403, $result['http_code'] ?? null, 'Student verification request was not denied');
    authSame(0, $result['mutations'] ?? null, 'Student request changed verification state');
});

authIt('AUTHZ-01: a student cannot authenticate through the enterprise portal', function () use ($student): void {
    $repo = new InMemoryUserRepository();
    $repo->users['student'] = $student;
    $_SESSION = [];
    $result = (new AuthenticateUser($repo, new SessionAdapter(), new PasswordHasherAdapter()))->execute('student', 'EnterprisePassword!', [Role::ENTERPRISE]);
    authAssert($result->isFailure(), 'Student authenticated into enterprise portal');
    authSame('ROLE_NOT_ALLOWED', $result->getErrorCode(), 'Student denial reason mismatch');
});

authIt('ENT-04: an authorized dean can perform the CSRF-protected verification transition', function (): void {
    $result = runVerificationTransition(Role::DEAN);
    authSame(200, $result['http_code'] ?? null, 'Dean verification transition failed');
    authSame(1, $result['mutations'] ?? null, 'Dean transition did not update exactly once');
});

authIt('ENT-05: a sensitive central access check denies a newly unverified enterprise session', function () use ($enterprise): void {
    $repo = new InMemoryUserRepository();
    $repo->users['partner'] = $enterprise;
    $repo->enterpriseVerified = true;
    $_SESSION = [];
    authAssert((new AuthenticateUser($repo, new SessionAdapter(), new PasswordHasherAdapter()))->execute('partner', 'EnterprisePassword!', [Role::ENTERPRISE])->isSuccess(), 'Setup login failed');
    $repo->enterpriseVerified = false;
    authSame(null, (new GetCurrentUser($repo, new SessionAdapter()))->execute(), 'Revoked enterprise session remained valid');
    authAssert(!SessionManager::isLoggedIn(), 'Revoked enterprise session was not cleared');
});

authIt('AUTHZ-02: every active enterprise route is protected by the central enterprise role check', function (): void {
    $routes = array_merge(
        glob(__DIR__ . '/../enterprise/*.php') ?: [],
        glob(__DIR__ . '/../api/enterprise/*.php') ?: []
    );
    authAssert($routes !== [], 'Enterprise route inventory is empty');
    foreach ($routes as $route) {
        $source = (string)file_get_contents($route);
        authAssert(
            str_contains($source, "checkRole('enterprise')")
                || str_contains($source, 'checkRole([\'enterprise\'])')
                || str_contains($source, 'checkRoles([\'enterprise\'])'),
            basename($route) . ' bypasses the central enterprise gate'
        );
    }
});

authIt('AUTHZ-03: verification mutations require privileged roles, CSRF, and a strict binary state', function (): void {
    foreach (['verify_enterprise.php', 'enterprises.php'] as $file) {
        $source = (string)file_get_contents(__DIR__ . '/../api/admin/' . $file);
        authAssert(str_contains($source, 'CsrfManager::validateToken'), $file . ' lacks CSRF validation');
        authAssert(str_contains($source, "'admin'"), $file . ' excludes the admin role');
        authAssert(!preg_match('/checkRole\([^;]*student/', $source), $file . ' permits student verification');
        authAssert(str_contains($source, "[0, 1, '0', '1']"), $file . ' accepts non-binary verification state');
    }
});

authIt('ENT-06: M7.1B2 own-enterprise check-in path still passes', function (): void {
    [$code, $joined] = csrfRegressionOutput();
    authSame(0, $code, 'CSRF regression suite failed');
    authAssert(str_contains($joined, '[PASS] CSRF-33:'), 'Owned enterprise behavior regression missing');
});

authIt('ENT-07: M7.1B2 cross-enterprise check-in remains denied', function (): void {
    [$code, $joined] = csrfRegressionOutput();
    authSame(0, $code, 'CSRF regression suite failed');
    authAssert(str_contains($joined, '[PASS] CSRF-32:'), 'Cross-enterprise denial regression missing');
});

echo "\n============================================================\n";
echo "M7.1C AUTH HARDENING RESULTS: {$passed} PASSED, {$failed} FAILED (Total: {$total})\n";
echo "============================================================\n";

ob_end_flush();
exit($failed > 0 ? 1 : 0);
