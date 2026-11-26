<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Infrastructure\Integration;

use SmartThesis\Modules\Evaluation\Domain\PostFinalizationTrustPortInterface;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;

/** Lazy composition of unchanged TR02I services; no Presentation dependency or Core mutations. */
final class PostFinalizationTrustAdapter implements PostFinalizationTrustPortInterface
{
    public function finalize(int $registrationId): array
    {
        $canonicalizer = new Rfc8785Canonicalizer();
        $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        if ($db->inTransaction()) {
            throw new \LogicException('Trust requires a committed academic fact');
        }
        $referenceKey = getenv('TRUST_CREDENTIAL_REFERENCE_KEY') ?: '';
        $secretKey = getenv('TRUST_SIGNER_PRIVATE_KEY') ?: (getenv('TRUST_ED25519_SECRET_KEY_HEX') ?: '');
        $publicKey = getenv('TRUST_SIGNER_PUBLIC_KEY') ?: (getenv('TRUST_ED25519_PUBLIC_KEY_HEX') ?: '');
        if (strlen($referenceKey) < 32 || $secretKey === '' || $publicKey === '') {
            return ['success' => false, 'status' => 'ISSUANCE_UNAVAILABLE'];
        }
        $signer = new ConfiguredEd25519CredentialSigner($secretKey, $publicKey);

        $factReader = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlFinalizedAcademicFactReader($db, $referenceKey);

        $issuerId = getenv('TRUST_ISSUER_ID') ?: 'urn:smart-thesis:issuer:ctut';
        $issueCredential = new \SmartThesis\Modules\Trust\Application\IssueCredential(
            $factReader,
            $canonicalizer,
            $signer,
            $issuerId
        );

        $verifyCredential = new \SmartThesis\Modules\Trust\Application\VerifyCredential(
            $canonicalizer,
            $signer,
            $issuerId
        );

        $tsaProvider = \SmartThesis\Modules\Trust\Infrastructure\Timestamp\FailoverRfc3161Provider::fromEnvironment();

        $timestampCredential = new \SmartThesis\Modules\Trust\Application\TimestampCredential(
            $verifyCredential,
            $canonicalizer,
            $tsaProvider
        );

        $tsaRepo = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlTsaRecordRepository($db);

        $service = new \SmartThesis\Modules\Trust\Application\FinalizeTrustIssuanceService(
            $issueCredential,
            $timestampCredential,
            $tsaRepo,
            $verifyCredential
        );

        return $service->execute($registrationId);
    }
}
