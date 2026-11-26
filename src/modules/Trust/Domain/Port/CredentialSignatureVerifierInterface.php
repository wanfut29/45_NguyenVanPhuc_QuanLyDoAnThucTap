<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Port;

interface CredentialSignatureVerifierInterface
{
    public function verifySignature(
        string $payload,
        string $signature,
        string $algorithm,
        string $keyId
    ): bool;

    public function getVerificationAlgorithm(): string;

    public function getVerificationKeyId(): string;
}
