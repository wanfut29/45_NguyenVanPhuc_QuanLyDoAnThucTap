<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Persistence;

use SmartThesis\Modules\Trust\Domain\Port\TsaRecordRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use Throwable;

final class SqlTsaRecordRepository implements TsaRecordRepositoryInterface, \SmartThesis\Modules\Trust\Domain\Port\TsaRecordEvidenceReaderInterface
{
    public const LOCK_PREFIX = 'st:tr02i:';
    public const MAX_LOCK_LENGTH = 64;

    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function saveRecord(
        int $registrationId,
        string $fileHash,
        string $timestampToken,
        string $proofSignature
    ): void {
        $sql = "INSERT INTO tsa_records (registration_id, file_hash, timestamp_token, proof_signature) 
                VALUES (?, ?, ?, ?)";
        
        $this->db->execute($sql, [
            $registrationId,
            $fileHash,
            $timestampToken,
            $proofSignature
        ]);
    }

    public function existsForRegistration(int $registrationId): bool
    {
        $sql = "SELECT id FROM tsa_records WHERE registration_id = ? LIMIT 1";
        $row = $this->db->fetchOne($sql, [$registrationId]);
        return $row !== null;
    }

    public function findRecordForRegistration(int $registrationId): ?array
    {
        return $this->db->fetchOne(
            'SELECT file_hash,timestamp_token,proof_signature FROM tsa_records WHERE registration_id=? ORDER BY id DESC LIMIT 1',
            [$registrationId]
        );
    }

    /**
     * Resolves the deterministic, bounded, database-namespaced advisory lock identifier.
     * Fails closed (returns null) if the connection has no active database or query fails.
     */
    public function getLockName(int $registrationId): ?string
    {
        if ($registrationId <= 0) {
            return null;
        }

        try {
            $row = $this->db->fetchOne("SELECT DATABASE() AS db_name");
            $dbName = is_array($row) && isset($row['db_name']) && is_string($row['db_name']) ? trim($row['db_name']) : '';
            if ($dbName === '') {
                return null;
            }

            $semanticInput = 'smart-thesis:' . $dbName . ':tr02i:' . $registrationId;
            $lockName = self::LOCK_PREFIX . substr(hash('sha256', $semanticInput), 0, 48);

            if (strlen($lockName) > self::MAX_LOCK_LENGTH) {
                return null;
            }

            return $lockName;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Acquire a cross-process advisory lock for the given registration.
     * Fail closed on lock timeout, lock error, or namespace resolution failure.
     */
    public function acquireLock(int $registrationId, int $timeoutSeconds = 10): bool
    {
        $lockName = $this->getLockName($registrationId);
        if ($lockName === null || $lockName === '') {
            return false;
        }

        try {
            $row = $this->db->fetchOne("SELECT GET_LOCK(?, ?) as is_locked", [$lockName, $timeoutSeconds]);
            return isset($row['is_locked']) && (int)$row['is_locked'] === 1;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Release the cross-process advisory lock.
     */
    public function releaseLock(int $registrationId): void
    {
        $lockName = $this->getLockName($registrationId);
        if ($lockName === null || $lockName === '') {
            return;
        }

        try {
            $this->db->fetchOne("SELECT RELEASE_LOCK(?)", [$lockName]);
        } catch (Throwable) {
            // Ignore release errors on connection drops / cleanups
        }
    }

    /**
     * Returns MySQL connection ID for session identity verification.
     */
    public function getConnectionId(): int
    {
        try {
            $row = $this->db->fetchOne("SELECT CONNECTION_ID() as conn_id");
            return isset($row['conn_id']) ? (int)$row['conn_id'] : 0;
        } catch (Throwable) {
            return 0;
        }
    }
}
