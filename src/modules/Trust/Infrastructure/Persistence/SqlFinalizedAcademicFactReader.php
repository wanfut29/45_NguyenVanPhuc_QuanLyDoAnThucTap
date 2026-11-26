<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Persistence;

use InvalidArgumentException;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * Data-minimized Academic Core projection for thesis completion credentials.
 *
 * No names, contacts, comments, files, scores, submissions, AI signals, or
 * Project Health output cross this boundary.
 */
final class SqlFinalizedAcademicFactReader implements FinalizedAcademicFactReaderInterface
{
    public function __construct(
        private readonly DatabaseConnection $db,
        private readonly string $referenceKey
    ) {
        if (strlen($this->referenceKey) < 32) {
            throw new InvalidArgumentException(
                'TRUST_CREDENTIAL_REFERENCE_KEY must contain at least 32 characters.'
            );
        }
    }

    public function findEligibleFact(
        string $credentialType,
        string $coreRecordRef
    ): ?FinalizedAcademicFact {
        if (!ctype_digit($coreRecordRef) || (int)$coreRecordRef<=0) return null;
        if ($credentialType===FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL) {
            return (new SqlIssuedAcademicCredentialFactReader($this->db,$this->referenceKey))->findEligibleFact($credentialType,$coreRecordRef);
        }
        $track=match($credentialType) {
            FinalizedAcademicFact::TYPE_THESIS_COMPLETION=>'thesis',
            FinalizedAcademicFact::TYPE_INTERNSHIP_COMPLETION=>'internship',
            default=>null
        };
        if ($track===null) return null;
        $row=$this->db->fetchOne("SELECT id, student_id, status, grading_status
             FROM registrations WHERE id = ? LIMIT 1",[(int)$coreRecordRef]);
        if (!$row || $row['status'] !== 'completed' || $row['grading_status'] !== 'finalized') return null;
        $topic=$this->db->fetchOne('SELECT type FROM topics WHERE id=(SELECT topic_id FROM registrations WHERE id=?)',[(int)$coreRecordRef]);
        if (!$topic || $topic['type']!==$track) return null;
        return new FinalizedAcademicFact(
            $this->opaqueReference('academic-fact','registration:'.$row['id']),
            $this->opaqueReference('subject','student:'.$row['student_id']),$credentialType,
            ['completion_status'=>'COMPLETED','track'=>strtoupper($track)]);
    }

    private function opaqueReference(string $kind, string $internalReference): string
    {
        return 'urn:smart-thesis:' . $kind . ':hmac-sha256:'
            . hash_hmac(
                'sha256',
                'smart-thesis:credential-reference:v1:' . $internalReference,
                $this->referenceKey
            );
    }
}
