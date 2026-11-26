<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Profile\Infrastructure;

use RuntimeException;
use SmartThesis\Modules\Profile\Domain\ProfileMerkleRuntimePortInterface;
use SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\ChainEvidencePortInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialVerifier;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use Throwable;

/**
 * Infrastructure adapter backing ProfileMerkleSnapshotService with MySQL, filesystem, and Sepolia bindings.
 */
final class DefaultProfileMerkleRuntime implements ProfileMerkleRuntimePortInterface
{
    /** @var array<string, array<string, mixed>> */
    private static array $integrityCache = [];

    public static function clearCache(): void
    {
        self::$integrityCache = [];
    }

    public function createCanonicalizer(): CanonicalizerInterface
    {
        return new Rfc8785Canonicalizer();
    }

    public function createEvidenceRepository(string $directory): AnchorEvidenceRepositoryInterface
    {
        return new FileAnchorEvidenceRepository($directory);
    }

    public function createChainAdapter(AnchorEvidenceRepositoryInterface $repository): ChainEvidencePortInterface
    {
        return new SepoliaBlockchainAdapter($repository);
    }

    public function resolveSigner(): CredentialSignerInterface
    {
        $secret = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX')
            ?: (getenv('TRUST_SIGNER_PRIVATE_KEY')
            ?: (getenv('TRUST_ED25519_SECRET_KEY_HEX') ?: ''))));
        $public = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX')
            ?: (getenv('TRUST_SIGNER_PUBLIC_KEY')
            ?: (getenv('TRUST_ED25519_PUBLIC_KEY_HEX') ?: ''))));

        if (strlen($secret) !== 128 || strlen($public) !== 64) {
            throw new RuntimeException('ED25519_SIGNER_UNAVAILABLE');
        }

        return new ConfiguredEd25519CredentialSigner($secret, $public);
    }

    public function resolveVerifier(): ?CredentialSignatureVerifierInterface
    {
        $public = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX')
            ?: (getenv('TRUST_SIGNER_PUBLIC_KEY')
            ?: (getenv('TRUST_ED25519_PUBLIC_KEY_HEX') ?: ''))));

        if (preg_match('/^[a-f0-9]{64}$/iD', $public) !== 1) {
            return null;
        }

        try {
            return new ConfiguredEd25519CredentialVerifier($public);
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed>|null */
    public function resolveGraduationCredential(int $studentId, ?array $credentialsOverride): ?array
    {
        if (is_array($credentialsOverride)) {
            foreach ($credentialsOverride as $c) {
                if (is_array($c) && isset($c['id']) && array_key_exists('snapshot_hash', $c)) {
                    return $c;
                }
            }
        }

        try {
            $db = DatabaseConnection::getInstance();
            $row = $db->fetchOne(
                "SELECT ac.id, ac.registration_id, ac.version, ac.status, ac.snapshot_hash
                 FROM academic_credentials ac
                 JOIN registrations r ON r.id = ac.registration_id
                 JOIN topics t ON t.id = r.topic_id
                 WHERE r.student_id = ?
                   AND r.section_id IS NULL
                   AND t.type IN ('thesis', 'internship')
                 ORDER BY r.id DESC, ac.version DESC, ac.id DESC
                 LIMIT 1",
                [$studentId]
            );
            if (!$row) {
                return null;
            }

            $credId = (int)$row['id'];
            $revRow = $db->fetchOne(
                'SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1',
                ['cred_revoked_' . $credId]
            );
            if ($revRow && !empty($revRow['setting_value'])) {
                $decoded = json_decode((string)$revRow['setting_value'], true);
                if (is_array($decoded) && !empty($decoded['revoked_at'])) {
                    return [
                        'id' => $credId,
                        'status' => 'REVOKED',
                        'revoked' => true,
                        'revocation' => $decoded,
                        'snapshot_hash' => (string)($row['snapshot_hash'] ?? ''),
                        'tampered' => false,
                    ];
                }
            }

            $tampered = false;
            if (is_array($credentialsOverride)) {
                foreach ($credentialsOverride as $c) {
                    if (is_array($c) && !empty($c['tampered'])) {
                        $tampered = true;
                        break;
                    }
                }
            }
            if (!$tampered && in_array((string)$row['status'], ['ISSUED', 'ACTIVE'], true)) {
                $integrity = $this->inspectCredentialIntegrity($credId);
                $tampered = !empty($integrity['tampered']);
            }

            return [
                'id' => $credId,
                'registration_id' => (int)$row['registration_id'],
                'version' => (int)$row['version'],
                'status' => (string)$row['status'],
                'snapshot_hash' => (string)($row['snapshot_hash'] ?? ''),
                'revoked' => false,
                'tampered' => $tampered,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    public function hasPostAnchorCoreMutation(int $studentId, string $issuedAtUtc): bool
    {
        if ($studentId <= 0 || $issuedAtUtc === '') {
            return false;
        }
        $ts = strtotime($issuedAtUtc);
        if ($ts === false) {
            return false;
        }
        $utcCutoff = gmdate('Y-m-d H:i:s', $ts);
        try {
            $db = DatabaseConnection::getInstance();
            $row = $db->fetchOne(
                "SELECT a.id
                 FROM academic_assessment_records a
                 JOIN registrations r ON r.id = a.registration_id
                 WHERE r.student_id = ?
                   AND a.kind IN ('UNLOCK_APPROVAL', 'FINAL_RESULT')
                   AND a.submitted_at > ?
                 LIMIT 1",
                [$studentId, $utcCutoff]
            );
            return $row !== null;
        } catch (Throwable) {
            return false;
        }
    }

    /** @return array<string, mixed> */
    private function inspectCredentialIntegrity(int $credentialId): array
    {
        $db = DatabaseConnection::getInstance();
        $pubHex = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX') ?: (getenv('TRUST_SIGNER_PUBLIC_KEY') ?: '')));
        if ($credentialId > 0) {
            $fpRow = $db->fetchOne(
                'SELECT ac.status, ac.snapshot_hash, r.status AS reg_status, r.grading_status, g.final_score
                 FROM academic_credentials ac
                 LEFT JOIN registrations r ON r.id = ac.registration_id
                 LEFT JOIN grades g ON g.registration_id = ac.registration_id
                 WHERE ac.id = ? LIMIT 1',
                [$credentialId]
            );
            if ($fpRow) {
                $cacheKey = $credentialId . '|' . ($fpRow['status'] ?? '') . '|' . ($fpRow['snapshot_hash'] ?? '')
                    . '|' . ($fpRow['reg_status'] ?? '') . '|' . ($fpRow['grading_status'] ?? '')
                    . '|' . (string)($fpRow['final_score'] ?? '') . '|' . $pubHex;
                if (isset(self::$integrityCache[$cacheKey])) {
                    return self::$integrityCache[$cacheKey];
                }
                $res = $this->createCredentialRepository($db)->inspectIntegrity($credentialId);
                if (count(self::$integrityCache) > 256) {
                    self::$integrityCache = [];
                }
                return self::$integrityCache[$cacheKey] = $res;
            }
        }

        return $this->createCredentialRepository($db)->inspectIntegrity($credentialId);
    }

    private function createCredentialRepository(DatabaseConnection $db): SqlAcademicCredentialRepository
    {
        $verifier = null;
        $secret = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX') ?: (getenv('TRUST_SIGNER_PRIVATE_KEY') ?: '')));
        $public = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX') ?: (getenv('TRUST_SIGNER_PUBLIC_KEY') ?: '')));
        if (strlen($secret) === 128 && strlen($public) === 64) {
            try {
                $verifier = new ConfiguredEd25519CredentialSigner($secret, $public);
            } catch (Throwable) {
                $verifier = null;
            }
        } elseif (preg_match('/^[a-f0-9]{64}$/iD', $public) === 1) {
            try {
                $verifier = new ConfiguredEd25519CredentialVerifier($public);
            } catch (Throwable) {
                $verifier = null;
            }
        }

        return new SqlAcademicCredentialRepository(
            $db->getPdo(),
            new Rfc8785Canonicalizer(),
            $verifier
        );
    }
}
