<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Port;

/**
 * CredentialSignerInterface — Port for cryptographic signing of Verifiable Credentials.
 */
interface CredentialSignerInterface
{
    /**
     * Signs a canonical byte payload using institutional private key.
     */
    public function sign(string $payload): string;

    /**
     * Verifies an external signature against a canonical byte payload.
     */
    public function verify(string $payload, string $signature, ?string $publicKey = null): bool;

    /**
     * Returns the public key or DID representation of the issuer.
     */
    public function getPublicKey(): string;

    /**
     * Returns algorithm identifier (e.g. 'Ed25519', 'RSA-SHA256').
     */
    public function getAlgorithm(): string;
}
