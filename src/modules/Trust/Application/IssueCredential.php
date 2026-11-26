<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Application;

use DateTimeImmutable;
use InvalidArgumentException;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use Throwable;

/**
 * Issues an issuer-authenticated integrity credential for a finalized Core fact.
 *
 * The use case is read-only with respect to Academic Core. Any read or signing
 * failure affects only credential issuance.
 */
final class IssueCredential
{
    public const CANONICAL_PAYLOAD_VERSION = 'smart-thesis-credential/v1';
    public const CREDENTIAL_VERSION = '1.0';
    public const SIGNATURE_CONTEXT = 'smart-thesis-credential-signature/v1';

    public function __construct(
        private readonly FinalizedAcademicFactReaderInterface $factReader,
        private readonly CanonicalizerInterface $canonicalizer,
        private readonly CredentialSignerInterface&CredentialSignatureVerifierInterface $signer,
        private readonly string $issuerId
    ) {
        if (trim($this->issuerId) === '') {
            throw new InvalidArgumentException('Credential issuer ID is required.');
        }
    }

    /**
     * @return array{
     *   success:bool,
     *   status:string,
     *   credential?:array{payload:array<string,mixed>,envelope:array<string,string>}
     * }
     */
    public function issue(string $credentialType, string $coreRecordRef, string $issuedAt): array
    {
        try {
            $this->assertUtcTimestamp($issuedAt);
            $fact = $this->factReader->findEligibleFact($credentialType, $coreRecordRef);
        } catch (Throwable) {
            return ['success' => false, 'status' => 'ISSUANCE_UNAVAILABLE'];
        }

        if ($fact === null) {
            return ['success' => false, 'status' => 'NOT_ELIGIBLE_FOR_ISSUANCE'];
        }

        try {
            $payload = $this->buildPayload($fact, $credentialType, $issuedAt);
            $canonicalPayload = $this->canonicalizer->canonicalize($payload);
            $protected = [
                'algorithm' => $this->signer->getAlgorithm(),
                'issuer_id' => $this->issuerId,
                'key_id' => $this->signer->getVerificationKeyId(),
                'payload_hash' => hash('sha256', $canonicalPayload),
                'payload_version' => self::CANONICAL_PAYLOAD_VERSION,
                'signed_at' => $issuedAt,
            ];
            $signatureInput = self::SIGNATURE_CONTEXT . "\n"
                . $this->canonicalizer->canonicalize([
                    'payload' => $payload,
                    'protected' => $protected,
                ]);
            $envelope = $protected;
            $envelope['signature'] = $this->signer->sign($signatureInput);

            return [
                'success' => true,
                'status' => 'ISSUED',
                'credential' => [
                    'payload' => $payload,
                    'envelope' => $envelope,
                ],
            ];
        } catch (Throwable) {
            return ['success' => false, 'status' => 'ISSUANCE_UNAVAILABLE'];
        }
    }

    /** @return array<string,mixed> */
    private function buildPayload(
        FinalizedAcademicFact $fact,
        string $credentialType,
        string $issuedAt
    ): array {
        $identity = [
            'academic_fact_ref' => $fact->academicFactRef,
            'academic_fact_type' => $fact->academicFactType,
            'canonical_payload_version' => self::CANONICAL_PAYLOAD_VERSION,
            'issuer_id' => $this->issuerId,
        ];
        $credentialId = 'urn:smart-thesis:credential:sha256:'
            . $this->canonicalizer->hash($identity);

        return [
            'academic_claims' => $fact->credentialClaims(),
            'academic_fact_ref' => $fact->academicFactRef,
            'academic_fact_type' => $fact->academicFactType,
            'canonical_payload_version' => self::CANONICAL_PAYLOAD_VERSION,
            'credential_id' => $credentialId,
            'credential_type' => $credentialType,
            'issued_at' => $issuedAt,
            'issuer_id' => $this->issuerId,
            'subject_ref' => $fact->subjectRef,
            'version' => self::CREDENTIAL_VERSION,
        ];
    }

    private function assertUtcTimestamp(string $timestamp): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $timestamp);
        if ($parsed === false || $parsed->format('Y-m-d\TH:i:s\Z') !== $timestamp) {
            throw new InvalidArgumentException('issued_at must be an explicit UTC RFC3339 timestamp.');
        }
    }
}
