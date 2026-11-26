<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Port;

interface TsaRecordRepositoryInterface
{
    /**
     * @param int $registrationId
     * @param string $fileHash (target_digest)
     * @param string $timestampToken (JSON containing envelope + evidence)
     * @param string $proofSignature (Hex signature)
     */
    public function saveRecord(
        int $registrationId,
        string $fileHash,
        string $timestampToken,
        string $proofSignature
    ): void;

    /**
     * Checks if a TSA record already exists for the given registration.
     */
    public function existsForRegistration(int $registrationId): bool;

    /**
     * Acquire a cross-process advisory lock for the given registration.
     */
    public function acquireLock(int $registrationId, int $timeoutSeconds = 10): bool;

    /**
     * Release the cross-process advisory lock.
     */
    public function releaseLock(int $registrationId): void;
}
