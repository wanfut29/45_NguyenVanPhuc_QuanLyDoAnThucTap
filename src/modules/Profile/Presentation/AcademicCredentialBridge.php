<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Presentation;
use SmartThesis\Modules\Profile\Infrastructure\SqlAcademicCredentialRepository;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
final class AcademicCredentialBridge
{
    /** @var array<string, array<string, mixed>> */
    private static array $integrityCache = [];

    public static function clearCache(): void
    {
        self::$integrityCache = [];
    }

    public static function repository(): SqlAcademicCredentialRepository
    {
        $verifier = null;
        $secret = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX') ?: (getenv('TRUST_SIGNER_PRIVATE_KEY') ?: '')));
        $public = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX') ?: (getenv('TRUST_SIGNER_PUBLIC_KEY') ?: '')));
        if (strlen($secret) === 128 && strlen($public) === 64) {
            try {
                $verifier = new ConfiguredEd25519CredentialSigner($secret, $public);
            } catch (\Throwable) {
                $verifier = null;
            }
        }
        return new SqlAcademicCredentialRepository(
            DatabaseConnection::getInstance()->getPdo(),
            new Rfc8785Canonicalizer(),
            $verifier
        );
    }

    public static function inspectIntegrity(int $credentialId): array
    {
        if ($credentialId > 0) {
            $db = DatabaseConnection::getInstance();
            $fpRow = $db->fetchOne(
                'SELECT ac.status, ac.snapshot_hash, r.status AS reg_status, r.grading_status, g.final_score
                 FROM academic_credentials ac
                 LEFT JOIN registrations r ON r.id = ac.registration_id
                 LEFT JOIN grades g ON g.registration_id = ac.registration_id
                 WHERE ac.id = ? LIMIT 1',
                [$credentialId]
            );
            $pubHex = trim((string)(getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX') ?: (getenv('TRUST_SIGNER_PUBLIC_KEY') ?: '')));
            if ($fpRow) {
                $cacheKey = $credentialId . '|' . ($fpRow['status'] ?? '') . '|' . ($fpRow['snapshot_hash'] ?? '')
                    . '|' . ($fpRow['reg_status'] ?? '') . '|' . ($fpRow['grading_status'] ?? '')
                    . '|' . (string)($fpRow['final_score'] ?? '') . '|' . $pubHex;
                if (isset(self::$integrityCache[$cacheKey])) {
                    return self::$integrityCache[$cacheKey];
                }
                $res = self::repository()->inspectIntegrity($credentialId);
                if (count(self::$integrityCache) > 256) {
                    self::$integrityCache = [];
                }
                return self::$integrityCache[$cacheKey] = $res;
            }
        }
        return self::repository()->inspectIntegrity($credentialId);
    }

    public static function ownerCredentials(int $studentId): array
    {
        $db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        $ids=$db->fetchAll(
            "SELECT r.id
             FROM registrations r
             JOIN topics t ON t.id = r.topic_id
             WHERE r.student_id = ?
               AND r.section_id IS NULL
               AND t.type IN ('thesis', 'internship')
             ORDER BY r.id DESC",
            [$studentId]
        );
        $rows=[];
        foreach ($ids as $row) {
            $c=self::repository()->view($studentId,(int)$row['id']);
            $item=[
                'status'=>$c['status'],
                'version'=>(int)($c['version'] ?? 1),
                'revoked'=>!empty($c['revoked']),
                'revocation'=>$c['revocation'] ?? null,
                'tampered'=>!empty($c['tampered']),
                'integrity'=>$c['integrity'] ?? null,
            ];
            if (isset($c['id']) && (in_array($c['status'],['ISSUED','ACTIVE'],true) || !empty($c['revoked']))) {
                $item['trust']=\SmartThesis\Modules\Trust\Presentation\TrustBridge::verifyIssuedCredential((string)$c['id']);
            }
            $rows[]=$item;
        }
        return $rows;
    }
    public static function change(int $actorId,int $registrationId,string $action): array
    {
        self::clearCache();
        $signer=null;
        if ($action==='issue') {
            $secret=getenv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX');$public=getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX');
            if (!$secret || !$public) throw new \DomainException('CREDENTIAL_SIGNER_UNAVAILABLE');
            $signer=new ConfiguredEd25519CredentialSigner($secret,$public);
        }
        return self::repository()->change($actorId,$registrationId,$action,$signer);
    }
    public static function revoke(int $actorId,int $registrationId,string $reason): array
    {
        self::clearCache();
        return self::repository()->revoke($actorId,$registrationId,$reason);
    }
}
