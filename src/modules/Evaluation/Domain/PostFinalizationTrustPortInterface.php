<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;

/** Downstream provenance only. Invoke after the academic transaction commits. */
interface PostFinalizationTrustPortInterface
{
    public function finalize(int $registrationId): array;
}
