<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Infrastructure\Signing;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;

/** Public-key-only verification; never generates or requires an issuer private key. */
final readonly class ConfiguredEd25519CredentialVerifier implements CredentialSignatureVerifierInterface
{
    private string $publicKey;
    private string $keyId;
    public function __construct(string $publicKeyHex)
    {
        if (!extension_loaded('sodium') || !preg_match('/^[a-f0-9]{64}$/iD',$publicKeyHex)) {
            throw new \InvalidArgumentException('A configured Ed25519 public key is required.');
        }
        $this->publicKey=hex2bin($publicKeyHex);
        $this->keyId='ed25519-sha256:'.hash('sha256',$this->publicKey);
    }
    public function getVerificationAlgorithm(): string { return 'Ed25519'; }
    public function getVerificationKeyId(): string { return $this->keyId; }
    public function verifySignature(string $payload,string $signature,string $algorithm,string $keyId): bool
    {
        if ($algorithm!==$this->getVerificationAlgorithm() || !hash_equals($this->keyId,$keyId)
            || !preg_match('/^[a-f0-9]{128}$/iD',$signature)) return false;
        try { return sodium_crypto_sign_verify_detached(hex2bin($signature),$payload,$this->publicKey); }
        catch (\Throwable) { return false; }
    }
}
