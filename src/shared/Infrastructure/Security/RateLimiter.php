<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Security;

use Closure;
use SmartThesis\Shared\Domain\RateLimiterInterface;

/**
 * Process-independent fixed-window limiter backed by small, locked files.
 * Subjects are hashed before persistence; raw IPs, emails, and tokens are not stored.
 */
final class RateLimiter implements RateLimiterInterface
{
    private string $storageDirectory;
    private Closure $clock;

    public function __construct(?string $storageDirectory = null, ?callable $clock = null)
    {
        $this->storageDirectory = $storageDirectory
            ?? rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'smart-thesis-rate-limits';
        $this->clock = $clock === null
            ? static fn(): int => time()
            : Closure::fromCallable($clock);
    }

    /**
     * Records an attempt and returns true when it remains inside the configured limit.
     * Storage failures fail closed so protected public flows cannot silently become unlimited.
     */
    public function attempt(string $scope, string $subject, int $limit, int $windowSeconds): bool
    {
        if ($scope === '' || $subject === '' || $limit < 1 || $windowSeconds < 1) {
            return false;
        }

        if (!is_dir($this->storageDirectory)
            && !@mkdir($this->storageDirectory, 0700, true)
            && !is_dir($this->storageDirectory)
        ) {
            error_log('Rate limiter storage is unavailable.');
            return false;
        }

        $file = $this->storageDirectory . DIRECTORY_SEPARATOR
            . hash('sha256', $scope . "\0" . $subject) . '.json';
        $handle = @fopen($file, 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            error_log('Rate limiter lock is unavailable.');
            return false;
        }

        try {
            rewind($handle);
            $decoded = json_decode((string)stream_get_contents($handle), true);
            $now = (int)($this->clock)();
            $cutoff = $now - $windowSeconds;
            $attempts = array_values(array_filter(
                is_array($decoded) ? $decoded : [],
                static fn(mixed $timestamp): bool => is_int($timestamp) && $timestamp > $cutoff
            ));

            $allowed = count($attempts) < $limit;
            if ($allowed) {
                $attempts[] = $now;
            }

            $payload = json_encode($attempts, JSON_THROW_ON_ERROR);
            rewind($handle);
            if (!ftruncate($handle, 0)
                || fwrite($handle, $payload) !== strlen($payload)
                || !fflush($handle)
            ) {
                return false;
            }
            @chmod($file, 0600);

            return $allowed;
        } catch (\Throwable $e) {
            error_log('Rate limiter persistence failed.');
            return false;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
