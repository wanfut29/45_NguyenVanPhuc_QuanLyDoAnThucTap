<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Port;

use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;

interface FinalizedAcademicFactReaderInterface
{
    /**
     * Returns null unless Academic Core proves the requested record is finalized
     * and eligible for the requested credential type.
     */
    public function findEligibleFact(string $credentialType, string $coreRecordRef): ?FinalizedAcademicFact;
}
