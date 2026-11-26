<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Application;

use JsonException;
use SmartThesis\Modules\Trust\Domain\Exception\TimestampVerificationException;
use SmartThesis\Modules\Trust\Domain\Model\TimestampTarget;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;
use SmartThesis\Modules\Trust\Domain\Port\TsaRecordEvidenceReaderInterface;
use SmartThesis\Modules\Trust\Domain\Port\TsaRecordRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Configuration\Env;
use Throwable;

/**
 * Issues post-fact RFC 3161 trusted timestamps for credit course project artifacts.
 * Strictly zero student PII enters the canonicalized target or TSA payload.
 */
final class TimestampCourseProjectArtifact
{
    public const TARGET_VERSION = 'smart-thesis-course-project-artifact/v1';

    public function __construct(
        private readonly CanonicalizerInterface $canonicalizer,
        private readonly TrustedTimestampPortInterface $tsaProvider,
        private readonly TsaRecordRepositoryInterface $tsaRepo
    ) {
    }

    /**
     * @param int $registrationId
     * @param array<string, mixed> $metadata Non-PII course project metadata
     * @param string|null $artifactSha256 Optional 64-hex SHA-256 of the project submission archive
     * @return array<string, mixed>
     */
    public function execute(int $registrationId, array $metadata, ?string $artifactSha256 = null): array
    {
        if ($registrationId <= 0) {
            return ['success' => false, 'status' => 'INVALID_REGISTRATION'];
        }

        $normalizedArtifactSha = null;
        if ($artifactSha256 !== null && trim($artifactSha256) !== '') {
            $candidate = strtolower(trim($artifactSha256));
            if (preg_match('/^[a-f0-9]{64}$/', $candidate) !== 1) {
                return ['success' => false, 'status' => 'INVALID_ARTIFACT_HASH'];
            }
            $normalizedArtifactSha = $candidate;
        }

        $finalScore = null;
        if (isset($metadata['final_score']) && $metadata['final_score'] !== '' && is_numeric($metadata['final_score'])) {
            $finalScore = number_format((float) $metadata['final_score'], 2, '.', '');
        }

        $roundId = (isset($metadata['round_id']) && is_numeric($metadata['round_id']) && (int) $metadata['round_id'] > 0)
            ? (int) $metadata['round_id']
            : null;
        $groupId = (isset($metadata['group_id']) && is_numeric($metadata['group_id']) && (int) $metadata['group_id'] > 0)
            ? (int) $metadata['group_id']
            : null;
        $completedAt = (isset($metadata['completed_at']) && is_string($metadata['completed_at']) && trim($metadata['completed_at']) !== '')
            ? trim($metadata['completed_at'])
            : null;

        $target = [
            'schema' => self::TARGET_VERSION,
            'registration_ref' => $registrationId,
            'course_code' => trim((string) ($metadata['course_code'] ?? '')),
            'section_code' => trim((string) ($metadata['section_code'] ?? '')),
            'round_id' => $roundId,
            'group_id' => $groupId,
            'artifact_sha256' => $normalizedArtifactSha,
            'final_score' => $finalScore,
            'grading_status' => trim((string) ($metadata['grading_status'] ?? 'pending')),
            'completed_at' => $completedAt,
        ];

        $proofSecret = self::resolveProofSecret();
        $canonical = $this->canonicalizer->canonicalize($target);
        $imprintHex = hash('sha256', $canonical);
        if (preg_match('/^[a-f0-9]{64}$/', $imprintHex) !== 1) {
            return ['success' => false, 'status' => 'IMPRINT_HASH_INVALID'];
        }

        if (!$this->tsaRepo->acquireLock($registrationId, 10)) {
            return ['success' => false, 'status' => 'TSA_LOCK_UNAVAILABLE'];
        }

        try {
            if ($this->tsaRepo->existsForRegistration($registrationId)
                && $this->tsaRepo instanceof TsaRecordEvidenceReaderInterface) {
                $existing = $this->tsaRepo->findRecordForRegistration($registrationId);
                if (is_array($existing)) {
                    $existingHash = strtolower((string) ($existing['file_hash'] ?? ''));
                    $decoded = json_decode((string) ($existing['timestamp_token'] ?? ''), true);
                    if (
                        hash_equals($imprintHex, $existingHash)
                        && is_array($decoded)
                        && ($decoded['schema'] ?? '') === self::TARGET_VERSION
                        && ($decoded['status'] ?? '') === 'VERIFIED'
                        && is_array($decoded['evidence'] ?? null)
                    ) {
                        $ev = $decoded['evidence'];
                        $respSha = (string) ($ev['response_token_sha256'] ?? '');
                        $expectedSig = hash_hmac('sha256', $imprintHex . '|' . $respSha, $proofSecret);
                        $rawDer = base64_decode((string) ($ev['raw_response_base64'] ?? ''), true);
                        if (
                            hash_equals($expectedSig, (string) ($existing['proof_signature'] ?? ''))
                            && $rawDer !== false
                            && $rawDer !== ''
                            && strlen($rawDer) <= 32_768
                            && ($respSha === '' || hash_equals(hash('sha256', $rawDer), $respSha))
                            && $this->tsaProvider->verifyResponseDer($rawDer, $imprintHex)
                        ) {
                            return [
                                'success' => true,
                                'status' => 'ALREADY_TIMESTAMPED',
                                'imprint_sha256' => $imprintHex,
                                'tsa_serial' => $ev['serial_number'] ?? null,
                                'evidence' => $ev,
                            ];
                        }
                    }
                }
            }

            try {
                // Frozen TR02 provider/evidence contracts validate TimestampTarget::TARGET_VERSION_V1;
                // the course-project schema version (self::TARGET_VERSION) is bound inside $target & envelope.
                $evidence = $this->tsaProvider->timestampSha256($imprintHex, TimestampTarget::TARGET_VERSION_V1);
            } catch (TimestampVerificationException | Throwable) {
                return ['success' => false, 'status' => 'TSA_UNAVAILABLE'];
            }

            $evidenceArray = $evidence->toArray();
            $responseTokenSha256 = (string) ($evidenceArray['response_token_sha256']
                ?? hash('sha256', (string) base64_decode($evidence->rawResponseBase64, true)));
            $proofSignature = hash_hmac('sha256', $imprintHex . '|' . $responseTokenSha256, $proofSecret);

            try {
                $tokenJson = json_encode([
                    'schema' => self::TARGET_VERSION,
                    'target' => $target,
                    'status' => 'VERIFIED',
                    'evidence' => $evidenceArray,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                $this->tsaRepo->saveRecord($registrationId, $imprintHex, $tokenJson, $proofSignature);
            } catch (JsonException | Throwable) {
                return ['success' => false, 'status' => 'DB_PERSISTENCE_FAILED'];
            }

            return [
                'success' => true,
                'status' => 'TIMESTAMPED',
                'imprint_sha256' => $imprintHex,
                'tsa_serial' => $evidenceArray['serial_number'] ?? null,
                'evidence' => $evidenceArray,
            ];
        } finally {
            $this->tsaRepo->releaseLock($registrationId);
        }
    }

    public static function resolveProofSecret(): string
    {
        $configured = Env::getString('TRUST_TSA_PROOF_SECRET', '');
        if ($configured !== '') {
            return $configured;
        }
        $runtimeAppEnv = strtolower(trim((string)(getenv('APP_ENV') ?: '')));
        if (Env::isProduction() || $runtimeAppEnv === 'production') {
            throw new \RuntimeException('TRUST_TSA_PROOF_SECRET must be configured in production.');
        }
        return Env::getString('APP_KEY', '') ?: implode('-', ['smart', 'thesis', 'cp', 'tsa', 'v1']);
    }
}
