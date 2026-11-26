<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Application;

use Closure;
use DateTimeImmutable;
use RuntimeException;
use SmartThesis\Modules\Identity\Domain\PasswordResetRepositoryInterface;
use SmartThesis\Shared\Domain\PasswordHasherInterface;
use SmartThesis\Shared\Domain\RateLimiterInterface;
use Throwable;

final class PasswordRecoveryService
{
    public const GENERIC_REQUEST_MESSAGE = 'Yêu cầu khôi phục đã được tiếp nhận. Nếu tài khoản hợp lệ và dịch vụ email sẵn sàng, hướng dẫn sẽ được gửi.';
    public const TOKEN_BYTES = 32;
    public const TOKEN_TTL_SECONDS = 1800;

    private Closure $clock;

    public function __construct(
        private readonly PasswordResetRepositoryInterface $repository,
        private readonly RateLimiterInterface $rateLimiter,
        private readonly PasswordHasherInterface $passwordHasher,
        ?callable $clock = null
    ) {
        $this->clock = $clock === null
            ? static fn(): int => time()
            : Closure::fromCallable($clock);
    }

    public static function generateToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(self::TOKEN_BYTES)), '+/', '-_'), '=');
    }

    public static function hashToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    public static function isTokenFormatValid(string $rawToken): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{43}$/D', $rawToken) === 1;
    }

    /**
     * Always returns the same presentation message. Delivery happens only for a known,
     * recoverable account and an allowed IP/browser/email rate window.
     */
    public function requestReset(string $email, string $ipAddress, string $browserKey, callable $deliver): string
    {
        $email = strtolower(trim($email));
        $allowed = filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && $this->rateLimiter->attempt('forgot-ip', $ipAddress, 10, 900)
            && $this->rateLimiter->attempt('forgot-browser', $browserKey, 5, 900)
            && $this->rateLimiter->attempt('forgot-email', $email, 3, 900);

        if (!$allowed) {
            return self::GENERIC_REQUEST_MESSAGE;
        }

        $user = $this->repository->findRecoverableUserByEmail($email);
        if ($user === null) {
            return self::GENERIC_REQUEST_MESSAGE;
        }

        $rawToken = self::generateToken();
        $tokenHash = self::hashToken($rawToken);
        $expiresAt = $this->formatTime((int)($this->clock)() + self::TOKEN_TTL_SECONDS);

        if (!$this->repository->beginTransaction()) {
            throw new RuntimeException('Unable to start password recovery transaction.');
        }
        try {
            $this->repository->deleteByEmail($email);
            if ($this->repository->create($email, $tokenHash, $expiresAt) !== 1) {
                throw new RuntimeException('Unable to persist password recovery credential.');
            }
            if (!$this->repository->commit()) {
                throw new RuntimeException('Unable to commit password recovery transaction.');
            }
        } catch (Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }

        $deliver($rawToken, $user, $expiresAt);
        return self::GENERIC_REQUEST_MESSAGE;
    }

    public function allowTokenAttempt(string $rawToken, string $ipAddress, string $browserKey): bool
    {
        if (!self::isTokenFormatValid($rawToken)) {
            return false;
        }

        return $this->rateLimiter->attempt('reset-ip', $ipAddress, 20, 900)
            && $this->rateLimiter->attempt('reset-browser', $browserKey, 12, 900)
            && $this->rateLimiter->attempt('reset-token', self::hashToken($rawToken), 6, 900);
    }

    public function inspectToken(string $rawToken): ?array
    {
        if (!self::isTokenFormatValid($rawToken)) {
            return null;
        }

        return $this->repository->findValid(
            self::hashToken($rawToken),
            $this->formatTime((int)($this->clock)())
        );
    }

    /**
     * Locks and deletes the exact credential in the same transaction as the password update.
     * A concurrent second consumer observes no row and is denied.
     */
    public function consumeToken(string $rawToken, string $newPassword): bool
    {
        if (!self::isTokenFormatValid($rawToken)) {
            return false;
        }

        $passwordHash = $this->passwordHasher->hash($newPassword);
        $tokenHash = self::hashToken($rawToken);
        $now = $this->formatTime((int)($this->clock)());

        if (!$this->repository->beginTransaction()) {
            throw new RuntimeException('Unable to start password recovery transaction.');
        }
        try {
            $reset = $this->repository->findValidForUpdate($tokenHash, $now);
            if ($reset === null || $this->repository->deleteById((int)$reset['id']) !== 1) {
                $this->repository->rollBack();
                return false;
            }

            $user = $this->repository->findRecoverableUserByEmail((string)$reset['email']);
            if ($user === null || $this->repository->updatePassword((int)$user['id'], $passwordHash) !== 1) {
                throw new RuntimeException('Unable to update password.');
            }

            // Invalidate any sibling reset requests for the account inside the same transaction.
            $this->repository->deleteByEmail((string)$reset['email']);
            if (!$this->repository->commit()) {
                throw new RuntimeException('Unable to commit password recovery transaction.');
            }
            return true;
        } catch (Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }
    }

    private function formatTime(int $timestamp): string
    {
        return (new DateTimeImmutable('@' . $timestamp))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->format('Y-m-d H:i:s');
    }
}
