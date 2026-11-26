<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Infrastructure;

use SmartThesis\Modules\Identity\Domain\LoginThrottlePortInterface;
use SmartThesis\Shared\Domain\RateLimiterInterface;
use SmartThesis\Shared\Infrastructure\Security\RateLimiter;

/**
 * LoginRateLimiter
 * Tracks failed authentication attempts per (IP + identifier), identifier, and IP
 * using the shared RateLimiter backend while persisting short lock markers so
 * subsequent attempts short-circuit before password verification (BUG-REG-037).
 */
final class LoginRateLimiter implements LoginThrottlePortInterface
{
    private const WINDOW_SECONDS = 900;
    private const MAX_PAIR_FAILURES = 5;
    private const MAX_IDENTIFIER_FAILURES = 10;
    private const MAX_IP_FAILURES = 25;

    private string $lockDir;

    public function __construct(
        private readonly RateLimiterInterface $rateLimiter = new RateLimiter(),
        ?string $lockDir = null
    ) {
        $baseDir = $lockDir ?: (defined('BASE_PATH') ? BASE_PATH . '/storage/framework/rate_limits' : dirname(__DIR__, 4) . '/storage/framework/rate_limits');
        $this->lockDir = rtrim($baseDir, '/');
        if (!is_dir($this->lockDir)) {
            @mkdir($this->lockDir, 0775, true);
        }
    }

    public function isBlocked(string $ipAddress, string $identifier): bool
    {
        $now = time();
        foreach ($this->lockKeys($ipAddress, $identifier) as $key) {
            $path = $this->lockFilePath($key);
            if (!is_file($path)) {
                continue;
            }
            $raw = @file_get_contents($path);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded) && isset($decoded['until']) && (int)$decoded['until'] > $now) {
                return true;
            }
            @unlink($path);
        }
        return false;
    }

    public function recordFailure(string $ipAddress, string $identifier): bool
    {
        $ip = $this->normalizeIp($ipAddress);
        $id = $this->normalizeIdentifier($identifier);
        $pairKey = sha1($ip . '|' . $id);
        $idKey = sha1($id);
        $ipKey = sha1($ip);

        $pairAllowed = $this->rateLimiter->attempt('login_fail_pair', $pairKey, self::MAX_PAIR_FAILURES, self::WINDOW_SECONDS);
        $idAllowed = $id === '' ? true : $this->rateLimiter->attempt('login_fail_user', $idKey, self::MAX_IDENTIFIER_FAILURES, self::WINDOW_SECONDS);
        $ipAllowed = $this->rateLimiter->attempt('login_fail_ip', $ipKey, self::MAX_IP_FAILURES, self::WINDOW_SECONDS);

        if (!$pairAllowed) {
            $this->writeLock('pair_' . $pairKey, time() + self::WINDOW_SECONDS);
        }
        if (!$idAllowed && $id !== '') {
            $this->writeLock('user_' . $idKey, time() + self::WINDOW_SECONDS);
        }
        if (!$ipAllowed) {
            $this->writeLock('ip_' . $ipKey, time() + self::WINDOW_SECONDS);
        }

        return $pairAllowed && $idAllowed && $ipAllowed;
    }

    public function clear(string $ipAddress, string $identifier): void
    {
        $ip = $this->normalizeIp($ipAddress);
        $id = $this->normalizeIdentifier($identifier);
        @unlink($this->lockFilePath('pair_' . sha1($ip . '|' . $id)));
        if ($id !== '') {
            @unlink($this->lockFilePath('user_' . sha1($id)));
        }
    }

    /**
     * @return string[]
     */
    private function lockKeys(string $ipAddress, string $identifier): array
    {
        $ip = $this->normalizeIp($ipAddress);
        $id = $this->normalizeIdentifier($identifier);
        $keys = [
            'pair_' . sha1($ip . '|' . $id),
            'ip_' . sha1($ip),
        ];
        if ($id !== '') {
            $keys[] = 'user_' . sha1($id);
        }
        return $keys;
    }

    private function writeLock(string $key, int $until): void
    {
        if (!is_dir($this->lockDir)) {
            @mkdir($this->lockDir, 0775, true);
        }
        @file_put_contents($this->lockFilePath($key), json_encode(['until' => $until]), LOCK_EX);
    }

    private function lockFilePath(string $key): string
    {
        return $this->lockDir . '/auth_lock_' . $key . '.json';
    }

    private function normalizeIp(string $ipAddress): string
    {
        $trimmed = trim($ipAddress);
        return $trimmed !== '' ? $trimmed : 'unknown';
    }

    private function normalizeIdentifier(string $identifier): string
    {
        return mb_strtolower(trim($identifier), 'UTF-8');
    }
}
