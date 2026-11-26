<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;
use JsonException;

final readonly class TimestampEvidence
{
    public const EVIDENCE_VERSION = 'smart-thesis-rfc3161-evidence/v1';
    private const MAX_STORAGE_ENVELOPE_BYTES = 60_000;

    public function __construct(
        public string $targetVersion,
        public string $digestAlgorithm,
        public string $messageImprint,
        public string $nonce,
        public string $pkiStatus,
        public string $policyOid,
        public string $genTime,
        public string $tsaSubject,
        public string $signerCertificateSha256,
        public string $rawResponseBase64,
        public string $opensslVersion,
        public TimestampVerificationStatus $verificationStatus
    ) {
        if ($this->verificationStatus !== TimestampVerificationStatus::VERIFIED) {
            throw new InvalidArgumentException('TimestampEvidence can only represent verified evidence.');
        }
        if ($this->digestAlgorithm !== 'sha256'
            || preg_match('/^[a-f0-9]{64}$/', $this->messageImprint) !== 1) {
            throw new InvalidArgumentException('Timestamp evidence requires a SHA-256 message imprint.');
        }
        if (!in_array($this->pkiStatus, ['granted', 'grantedWithMods'], true)) {
            throw new InvalidArgumentException('Timestamp evidence requires a successful PKI status.');
        }
        if ($this->targetVersion === '' || $this->nonce === '' || $this->genTime === ''
            || $this->tsaSubject === '' || $this->rawResponseBase64 === '') {
            throw new InvalidArgumentException('Timestamp evidence metadata is incomplete.');
        }
        if ($this->targetVersion !== TimestampTarget::TARGET_VERSION_V1) {
            throw new InvalidArgumentException('Unsupported timestamp target version: ' . $this->targetVersion);
        }
        if (preg_match('/^[A-F0-9]{64}$/', $this->signerCertificateSha256) !== 1) {
            throw new InvalidArgumentException('Signer certificate fingerprint must be SHA-256 hex.');
        }
        if (base64_decode($this->rawResponseBase64, true) === false) {
            throw new InvalidArgumentException('Timestamp response is not valid Base64.');
        }
    }

    /** @return array<string,string> */
    public function toArray(): array
    {
        return [
            'evidence_version' => self::EVIDENCE_VERSION,
            'target_version' => $this->targetVersion,
            'digest_algorithm' => $this->digestAlgorithm,
            'message_imprint' => $this->messageImprint,
            'nonce' => $this->nonce,
            'pki_status' => $this->pkiStatus,
            'policy_oid' => $this->policyOid,
            'gen_time' => $this->genTime,
            'tsa_subject' => $this->tsaSubject,
            'signer_certificate_sha256' => $this->signerCertificateSha256,
            'response_token_sha256' => hash('sha256', base64_decode($this->rawResponseBase64, true)),
            'raw_response_base64' => $this->rawResponseBase64,
            'openssl_version' => $this->opensslVersion,
            'verification_status' => $this->verificationStatus->value,
        ];
    }

    public function toStorageEnvelope(): string
    {
        try {
            $json = json_encode(
                $this->toArray(),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $error) {
            throw new InvalidArgumentException('Timestamp evidence cannot be encoded.', 0, $error);
        }

        if (strlen($json) > self::MAX_STORAGE_ENVELOPE_BYTES) {
            throw new InvalidArgumentException('Timestamp evidence exceeds the canonical TEXT storage limit.');
        }

        return $json;
    }
}
