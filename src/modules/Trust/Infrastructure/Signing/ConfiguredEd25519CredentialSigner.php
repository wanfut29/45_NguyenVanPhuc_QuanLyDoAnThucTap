<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Signing;

use InvalidArgumentException;
use RuntimeException;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use Throwable;

/**
 * Ed25519 adapter with caller-supplied stable key material.
 *
 * Private keys must be loaded by the composition root from a secret manager or
 * protected environment configuration. This adapter never generates keys.
 */
final class ConfiguredEd25519CredentialSigner implements CredentialSignerInterface, CredentialSignatureVerifierInterface
{
    public const ALGORITHM = 'Ed25519';

    private string $secretKey;
    private string $publicKey;
    private string $keyId;

    public function __construct(string $secretKeyHex, string $publicKeyHex)
    {
        if (!extension_loaded('sodium')) {
            throw new RuntimeException('The sodium extension is required for Ed25519 credentials.');
        }

        $this->secretKey = $this->decodeHexKey(
            $secretKeyHex,
            SODIUM_CRYPTO_SIGN_SECRETKEYBYTES,
            'private'
        );
        $this->publicKey = $this->decodeHexKey(
            $publicKeyHex,
            SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES,
            'public'
        );

        $derivedPublicKey = sodium_crypto_sign_publickey_from_secretkey($this->secretKey);
        if (!hash_equals($derivedPublicKey, $this->publicKey)) {
            throw new InvalidArgumentException('Configured Ed25519 public and private keys do not match.');
        }

        $this->keyId = 'ed25519-sha256:' . hash('sha256', $this->publicKey);
    }

    public function sign(string $payload): string
    {
        $signature = sodium_crypto_sign_detached($payload, $this->secretKey);
        return bin2hex($signature);
    }

    public function verify(string $payload, string $signature, ?string $publicKey = null): bool
    {
        try {
            $targetKey = $publicKey === null
                ? $this->publicKey
                : $this->decodeHexKey($publicKey, SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES, 'public');
            $signatureBytes = $this->decodeHexKey(
                $signature,
                SODIUM_CRYPTO_SIGN_BYTES,
                'signature'
            );

            return sodium_crypto_sign_verify_detached($signatureBytes, $payload, $targetKey);
        } catch (Throwable) {
            return false;
        }
    }

    public function verifySignature(
        string $payload,
        string $signature,
        string $algorithm,
        string $keyId
    ): bool {
        return $algorithm === self::ALGORITHM
            && hash_equals($this->keyId, $keyId)
            && $this->verify($payload, $signature);
    }

    public function getPublicKey(): string
    {
        return bin2hex($this->publicKey);
    }

    public function getAlgorithm(): string
    {
        return self::ALGORITHM;
    }

    public function getKeyId(): string
    {
        return $this->keyId;
    }

    public function getVerificationAlgorithm(): string
    {
        return self::ALGORITHM;
    }

    public function getVerificationKeyId(): string
    {
        return $this->keyId;
    }

    private function decodeHexKey(string $hex, int $expectedBytes, string $label): string
    {
        if ($hex === '' || strlen($hex) !== $expectedBytes * 2 || !ctype_xdigit($hex)) {
            throw new InvalidArgumentException(
                'Invalid Ed25519 ' . $label . ' key encoding or length.'
            );
        }

        $decoded = hex2bin($hex);
        if ($decoded === false || strlen($decoded) !== $expectedBytes) {
            throw new InvalidArgumentException('Invalid Ed25519 ' . $label . ' key.');
        }

        return $decoded;
    }
}
