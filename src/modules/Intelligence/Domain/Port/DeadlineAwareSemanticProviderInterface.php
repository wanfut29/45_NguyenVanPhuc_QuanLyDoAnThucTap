<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Intelligence\Domain\Port;

/** Absolute monotonic deadline (hrtime seconds), shared by query, documents and retries. */
interface DeadlineAwareSemanticProviderInterface extends SemanticProviderPortInterface
{
    public function setInferenceDeadline(?float $deadline): void;
}
