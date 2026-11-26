<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Signing;

use InvalidArgumentException;
use RuntimeException;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;

/**
 * OpenSslCredentialSigner — Production-ready cryptographic signer supporting Ed25519 and RSA-2048.
 */
class OpenSslCredentialSigner implements CredentialSignerInterface, CredentialSignatureVerifierInterface
{
    private string $keyPair;
    private string $secretKey;
    private string $publicKey;
    private string $algorithm;

    public function __construct(
        ?string $secretKeyHex = null,
        ?string $publicKeyHex = null,
        string $algorithm = 'Ed25519'
    ) {
        $this->algorithm = $algorithm;

        if ($algorithm === 'Ed25519') {
            if ($secretKeyHex !== null && $publicKeyHex !== null) {
                $this->secretKey = hex2bin($secretKeyHex);
                $this->publicKey = hex2bin($publicKeyHex);
            } else {
                // Generate a deterministic or fresh Ed25519 keypair
                $this->keyPair = sodium_crypto_sign_keypair();
                $this->secretKey = sodium_crypto_sign_secretkey($this->keyPair);
                $this->publicKey = sodium_crypto_sign_publickey($this->keyPair);
            }
        } elseif ($algorithm === 'RSA-SHA256') {
            // RSA fallback
            $this->secretKey = $secretKeyHex ?? '';
            $this->publicKey = $publicKeyHex ?? '';
        } else {
            throw new InvalidArgumentException("Unsupported algorithm: {$algorithm}");
        }
    }

    public function sign(string $payload): string
    {
        if ($this->algorithm === 'Ed25519') {
            $sigBytes = sodium_crypto_sign_detached($payload, $this->secretKey);
            return bin2hex($sigBytes);
        }

        if ($this->algorithm === 'RSA-SHA256') {
            $signature = '';
            $ok = openssl_sign($payload, $signature, $this->secretKey, OPENSSL_ALGO_SHA256);
            if (!$ok) {
                throw new RuntimeException("RSA signing failed: " . openssl_error_string());
            }
            return bin2hex($signature);
        }

        throw new RuntimeException("Signing failed for algorithm: {$this->algorithm}");
    }

    public function verify(string $payload, string $signature, ?string $publicKey = null): bool
    {
        $targetPublicKey = $publicKey !== null ? hex2bin($publicKey) : $this->publicKey;

        if ($this->algorithm === 'Ed25519') {
            try {
                $sigBytes = hex2bin($signature);
                return sodium_crypto_sign_verify_detached($sigBytes, $payload, $targetPublicKey);
            } catch (\Throwable $e) {
                return false;
            }
        }

        if ($this->algorithm === 'RSA-SHA256') {
            try {
                $sigBytes = hex2bin($signature);
                $result = openssl_verify($payload, $sigBytes, $targetPublicKey, OPENSSL_ALGO_SHA256);
                return $result === 1;
            } catch (\Throwable $e) {
                return false;
            }
        }

        return false;
    }

    public function getPublicKey(): string
    {
        return bin2hex($this->publicKey);
    }

    public function getAlgorithm(): string
    {
        return $this->algorithm;
    }

    public function getKeyId(): string
    {
        return $this->getVerificationKeyId();
    }

    public function verifySignature(
        string $payload,
        string $signature,
        string $algorithm,
        string $keyId
    ): bool {
        if ($algorithm !== $this->algorithm) {
            return false;
        }
        $expectedKeyId = $this->getVerificationKeyId();
        if (!hash_equals($expectedKeyId, $keyId)) {
            return false;
        }
        return $this->verify($payload, $signature);
    }

    public function getVerificationAlgorithm(): string
    {
        return $this->algorithm;
    }

    public function getVerificationKeyId(): string
    {
        return strtolower($this->algorithm) . '-sha256:' . hash('sha256', $this->publicKey);
    }
}
