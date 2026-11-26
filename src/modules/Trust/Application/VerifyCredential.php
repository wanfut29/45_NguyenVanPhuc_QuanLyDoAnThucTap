<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Application;

use DateTimeImmutable;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use Throwable;

/**
 * Local verification independent from the original PHP credential object.
 */
final class VerifyCredential
{
    private const PAYLOAD_FIELDS = [
        'academic_claims',
        'academic_fact_ref',
        'academic_fact_type',
        'canonical_payload_version',
        'credential_id',
        'credential_type',
        'issued_at',
        'issuer_id',
        'subject_ref',
        'version',
    ];

    private const ENVELOPE_FIELDS = [
        'algorithm',
        'issuer_id',
        'key_id',
        'payload_hash',
        'payload_version',
        'signature',
        'signed_at',
    ];

    public function __construct(
        private readonly CanonicalizerInterface $canonicalizer,
        private readonly CredentialSignatureVerifierInterface $verifier,
        private readonly string $expectedIssuerId
    ) {
    }

    /** @return array{valid:bool,status:string} */
    public function verify(array $credential): array
    {
        if (!isset($credential['payload'], $credential['envelope'])
            || !is_array($credential['payload'])
            || !is_array($credential['envelope'])) {
            return $this->failure('MALFORMED_CREDENTIAL');
        }

        $payload = $credential['payload'];
        $envelope = $credential['envelope'];
        if (!$this->hasExactFields($payload, self::PAYLOAD_FIELDS)
            || !$this->hasExactFields($envelope, self::ENVELOPE_FIELDS)) {
            return $this->failure('MISSING_OR_UNEXPECTED_FIELD');
        }

        foreach (array_merge(array_values($payload), array_values($envelope)) as $value) {
            if (is_string($value) && trim($value) === '') {
                return $this->failure('MISSING_OR_UNEXPECTED_FIELD');
            }
        }

        if ($payload['canonical_payload_version'] !== IssueCredential::CANONICAL_PAYLOAD_VERSION
            || $envelope['payload_version'] !== IssueCredential::CANONICAL_PAYLOAD_VERSION
            || $envelope['payload_version'] !== $payload['canonical_payload_version']) {
            return $this->failure('UNSUPPORTED_CANONICALIZATION_VERSION');
        }

        if ($envelope['algorithm'] !== $this->verifier->getVerificationAlgorithm()) {
            return $this->failure('UNSUPPORTED_ALGORITHM');
        }

        if ($payload['issuer_id'] !== $this->expectedIssuerId
            || $envelope['issuer_id'] !== $this->expectedIssuerId
            || $payload['issuer_id'] !== $envelope['issuer_id']) {
            return $this->failure('ISSUER_MISMATCH');
        }

        if (!hash_equals($this->verifier->getVerificationKeyId(), (string) $envelope['key_id'])) {
            return $this->failure('WRONG_KEY');
        }

        if (!$this->validPayloadSemantics($payload)
            || $envelope['signed_at'] !== $payload['issued_at']) {
            return $this->failure('UNSUPPORTED_PAYLOAD_SHAPE');
        }

        try {
            $canonicalPayload = $this->canonicalizer->canonicalize($payload);
        } catch (Throwable) {
            return $this->failure('CANONICALIZATION_FAILED');
        }

        $computedHash = hash('sha256', $canonicalPayload);
        if (!hash_equals((string) $envelope['payload_hash'], $computedHash)) {
            return $this->failure('PAYLOAD_TAMPERED');
        }

        $protected = $envelope;
        unset($protected['signature']);

        try {
            $signatureInput = IssueCredential::SIGNATURE_CONTEXT . "\n"
                . $this->canonicalizer->canonicalize([
                    'payload' => $payload,
                    'protected' => $protected,
                ]);
        } catch (Throwable) {
            return $this->failure('CANONICALIZATION_FAILED');
        }

        if (!$this->verifier->verifySignature(
            $signatureInput,
            (string) $envelope['signature'],
            (string) $envelope['algorithm'],
            (string) $envelope['key_id']
        )) {
            return $this->failure('SIGNATURE_INVALID');
        }

        return ['valid' => true, 'status' => 'SIGNATURE_VALID'];
    }

    /** @param string[] $expected */
    private function hasExactFields(array $data, array $expected): bool
    {
        $actual = array_keys($data);
        sort($actual, SORT_STRING);
        $sortedExpected = $expected;
        sort($sortedExpected, SORT_STRING);

        return $actual === $sortedExpected;
    }

    private function validPayloadSemantics(array $payload): bool
    {
        if (!in_array($payload['credential_type'],[FinalizedAcademicFact::TYPE_THESIS_COMPLETION,FinalizedAcademicFact::TYPE_INTERNSHIP_COMPLETION,FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL],true)
            || $payload['academic_fact_type'] !== $payload['credential_type']
            || $payload['version'] !== IssueCredential::CREDENTIAL_VERSION
            || !is_array($payload['academic_claims'])) {
            return false;
        }

        $timestamp = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i:s\Z',
            (string) $payload['issued_at']
        );
        if ($timestamp === false
            || $timestamp->format('Y-m-d\TH:i:s\Z') !== $payload['issued_at']) {
            return false;
        }

        try {
            new FinalizedAcademicFact(
                (string) $payload['academic_fact_ref'],
                (string) $payload['subject_ref'],
                (string) $payload['academic_fact_type'],
                $payload['academic_claims']
            );
        } catch (Throwable) {
            return false;
        }

        $identity = [
            'academic_fact_ref' => $payload['academic_fact_ref'],
            'academic_fact_type' => $payload['academic_fact_type'],
            'canonical_payload_version' => $payload['canonical_payload_version'],
            'issuer_id' => $payload['issuer_id'],
        ];
        $expectedId = 'urn:smart-thesis:credential:sha256:'
            . $this->canonicalizer->hash($identity);

        return hash_equals($expectedId, (string) $payload['credential_id']);
    }

    /** @return array{valid:false,status:string} */
    private function failure(string $status): array
    {
        return ['valid' => false, 'status' => $status];
    }
}
