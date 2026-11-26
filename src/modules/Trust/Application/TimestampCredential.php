<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Application;

use InvalidArgumentException;
use SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence;
use SmartThesis\Modules\Trust\Domain\Model\TimestampTarget;
use SmartThesis\Modules\Trust\Domain\Model\TimestampVerificationStatus;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;
use Throwable;

/**
 * Adds optional post-fact RFC 3161 evidence to an already verified TR01 credential.
 *
 * Implements cryptographic target binding (Target V1) and positive projection,
 * ensuring target_version participates in the canonicalized target digest and
 * external timestamp evidence cannot contaminate the timestamped target.
 *
 * TSA failure is isolated from both credential validity and Academic Core state.
 */
final class TimestampCredential
{
    public const TARGET_VERSION = TimestampTarget::TARGET_VERSION_V1;

    public function __construct(
        private readonly VerifyCredential $credentialVerifier,
        private readonly CanonicalizerInterface $canonicalizer,
        private readonly TrustedTimestampPortInterface $timestampProvider
    ) {
    }

    /**
     * Timestamp a credential or explicit target input.
     *
     * @param array $input Untrusted caller array (Target V1 or signed credential)
     * @param string|null $targetVersion Optional explicit target version parameter
     * @return array{success:bool,status:string,trust_state:string,evidence?:array<string,string>,target_version?:string,target_digest?:string}
     */
    public function execute(array $input, ?string $targetVersion = null): array
    {
        try {
            $target = TimestampTarget::fromUntrustedInput($input, $targetVersion);
        } catch (InvalidArgumentException $error) {
            $msg = $error->getMessage();
            $status = 'MALFORMED_TARGET';
            if (str_contains($msg, 'version is required') || str_contains($msg, 'version is missing')) {
                $status = 'MISSING_TARGET_VERSION';
            } elseif (str_contains($msg, 'Unsupported timestamp target version')) {
                $status = 'UNSUPPORTED_TARGET_VERSION';
            } elseif (str_contains($msg, 'mismatch')) {
                $status = 'TARGET_VERSION_MISMATCH';
            }
            return [
                'success' => false,
                'status' => $status,
                'trust_state' => TimestampVerificationStatus::FAILED->value,
            ];
        }

        $credentialVerification = $this->credentialVerifier->verify($target->signedCredential);
        if (!$credentialVerification['valid']) {
            return [
                'success' => false,
                'status' => 'CREDENTIAL_NOT_VERIFIED',
                'trust_state' => TimestampVerificationStatus::NOT_REQUESTED->value,
            ];
        }

        try {
            $targetDigest = $target->computeDigest($this->canonicalizer);
            $evidence = $this->timestampProvider->timestampSha256(
                $targetDigest,
                $target->targetVersion
            );

            return [
                'success' => true,
                'status' => 'RFC3161_VERIFIED',
                'trust_state' => TimestampVerificationStatus::VERIFIED->value,
                'target_version' => $target->targetVersion,
                'target_digest' => $targetDigest,
                'evidence' => $evidence->toArray(),
            ];
        } catch (Throwable) {
            return [
                'success' => false,
                'status' => 'TIMESTAMP_UNAVAILABLE',
                'trust_state' => TimestampVerificationStatus::FAILED->value,
                'target_version' => $target->targetVersion,
                'target_digest' => $targetDigest,
            ];
        }
    }

    /**
     * Verifies that timestamp evidence cryptographically binds to a signed credential target.
     *
     * @param array $targetInput Untrusted target input or signed credential
     * @param array|TimestampEvidence $evidence Timestamp evidence array or instance
     * @param string|null $expectedTargetVersion Optional expected target version
     * @return array{valid:bool,status:string,target_digest?:string}
     */
    public function verify(
        array $targetInput,
        array|TimestampEvidence $evidence,
        ?string $expectedTargetVersion = null
    ): array {
        $evidenceData = $evidence instanceof TimestampEvidence ? $evidence->toArray() : $evidence;
        if (!isset($evidenceData['message_imprint'], $evidenceData['target_version'])) {
            return ['valid' => false, 'status' => 'MALFORMED_EVIDENCE'];
        }

        try {
            $target = TimestampTarget::fromUntrustedInput($targetInput, $expectedTargetVersion);
        } catch (InvalidArgumentException $error) {
            $msg = $error->getMessage();
            $status = 'MALFORMED_TARGET';
            if (str_contains($msg, 'version is required') || str_contains($msg, 'version is missing')) {
                $status = 'MISSING_TARGET_VERSION';
            } elseif (str_contains($msg, 'Unsupported timestamp target version')) {
                $status = 'UNSUPPORTED_TARGET_VERSION';
            } elseif (str_contains($msg, 'does not match') || str_contains($msg, 'mismatch')) {
                $status = 'TARGET_VERSION_MISMATCH';
            }
            return ['valid' => false, 'status' => $status];
        }

        // Verify underlying TR01 credential
        $credentialVerification = $this->credentialVerifier->verify($target->signedCredential);
        if (!$credentialVerification['valid']) {
            return ['valid' => false, 'status' => 'CREDENTIAL_INVALID'];
        }

        // Check target_version match
        if ($evidenceData['target_version'] !== $target->targetVersion) {
            return ['valid' => false, 'status' => 'TARGET_VERSION_MISMATCH'];
        }

        // Compute positive target digest
        $computedDigest = $target->computeDigest($this->canonicalizer);

        // Check message imprint match
        if (!hash_equals(strtolower((string) $evidenceData['message_imprint']), strtolower($computedDigest))) {
            return ['valid' => false, 'status' => 'TARGET_DIGEST_MISMATCH'];
        }

        if (isset($evidenceData['raw_response_base64'])) {
            $rawDer = base64_decode((string)$evidenceData['raw_response_base64'], true);
            if ($rawDer === false || strlen($rawDer) === 0 || strlen($rawDer) > 32768) {
                return ['valid' => false, 'status' => 'TIMESTAMP_TOKEN_INVALID'];
            }
            if (isset($evidenceData['response_token_sha256'])
                && !hash_equals(hash('sha256', $rawDer), (string)$evidenceData['response_token_sha256'])) {
                return ['valid' => false, 'status' => 'TIMESTAMP_TOKEN_INVALID'];
            }
            if (!$this->timestampProvider->verifyResponseDer($rawDer, $computedDigest)) {
                return ['valid' => false, 'status' => 'TIMESTAMP_TOKEN_INVALID'];
            }
        }

        return [
            'valid' => true,
            'status' => 'TIMESTAMP_VERIFIED',
            'target_digest' => $computedDigest,
        ];
    }
}
