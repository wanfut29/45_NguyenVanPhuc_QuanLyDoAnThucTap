<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Domain\Port;

/** Read-only persisted issuance evidence; no Academic Core mutation. */
interface TsaRecordEvidenceReaderInterface
{
    /** @return array{file_hash:string,timestamp_token:string,proof_signature:string}|null */
    public function findRecordForRegistration(int $registrationId): ?array;
}
