<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Application;

use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Port\TsaRecordRepositoryInterface;
use Throwable;

/**
 * FinalizeTrustIssuanceService — Integrates TR02 foundation into application flow.
 * Issues the credential and attempts to timestamp it.
 * Safely isolates TSA failures so that academic finalization is never rolled back.
 */
final class FinalizeTrustIssuanceService
{
    public function __construct(
        private readonly IssueCredential $issueCredential,
        private readonly TimestampCredential $timestampCredential,
        private readonly TsaRecordRepositoryInterface $tsaRepo,
        private readonly ?VerifyCredential $credentialVerifier = null
    ) {
    }

    public function execute(int $registrationId): array
    {
        if (!$this->tsaRepo->acquireLock($registrationId, 10)) {
            return ['success' => false, 'status' => 'ISSUANCE_UNAVAILABLE'];
        }

        try {
            $issuedAt = gmdate('Y-m-d\TH:i:s\Z');
            $coreRecordRef = (string) $registrationId;

            // 2. Issue the Credential (try thesis track first, fallback to internship completion if not eligible as thesis)
            $issueResult = $this->issueCredential->issue(
                FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
                $coreRecordRef,
                $issuedAt
            );
            if ((!$issueResult['success'] || !isset($issueResult['credential']))
                && ($issueResult['status'] ?? '') === 'NOT_ELIGIBLE_FOR_ISSUANCE') {
                $issueResult = $this->issueCredential->issue(
                    FinalizedAcademicFact::TYPE_INTERNSHIP_COMPLETION,
                    $coreRecordRef,
                    $issuedAt
                );
            }

            if (!$issueResult['success'] || !isset($issueResult['credential'])) {
                // Not eligible or unavailable. We don't throw because we don't want to break the caller.
                return ['success' => false, 'status' => $issueResult['status']];
            }

            $signedCredential = $issueResult['credential'];

            // Eligibility is checked even on a replay: old evidence cannot certify unfinished Core facts.
            if ($this->tsaRepo->existsForRegistration($registrationId)) {
                if ($this->tsaRepo instanceof \SmartThesis\Modules\Trust\Domain\Port\TsaRecordEvidenceReaderInterface) {
                    try {
                        $row = $this->tsaRepo->findRecordForRegistration($registrationId);
                        $stored = json_decode($row['timestamp_token'] ?? '', true, 512, JSON_THROW_ON_ERROR);
                        $credential = $stored['credential'] ?? [];
                        if (!is_array($credential) || !isset($credential['payload']) || !is_array($credential['payload'])) {
                            return ['success'=>false,'status'=>'STORED_EVIDENCE_INVALID'];
                        }
                        foreach (['credential_id','academic_fact_ref','subject_ref','credential_type','academic_claims'] as $field) {
                            if (($credential['payload'][$field] ?? null) !== $signedCredential['payload'][$field]) {
                                return ['success'=>false,'status'=>'STORED_EVIDENCE_BINDING_MISMATCH'];
                            }
                        }
                        if ($this->credentialVerifier === null
                            || !$this->credentialVerifier->verify($credential)['valid']
                            || !hash_equals((string)($credential['envelope']['signature'] ?? ''), (string)($row['proof_signature'] ?? ''))
                            || !$this->timestampCredential->verify($credential, [
                                'message_imprint'=>$row['file_hash'] ?? '',
                                'target_version'=>TimestampCredential::TARGET_VERSION,
                            ], TimestampCredential::TARGET_VERSION)['valid']) {
                            return ['success'=>false,'status'=>'STORED_EVIDENCE_INVALID'];
                        }
                        if (($stored['status'] ?? '') === 'VERIFIED') {
                            $evidence = $stored['evidence'] ?? null;
                            if (!is_array($evidence)
                                || ($evidence['target_version'] ?? '') !== TimestampCredential::TARGET_VERSION
                                || !hash_equals((string)($evidence['message_imprint'] ?? ''), (string)($row['file_hash'] ?? ''))
                                || ($evidence['digest_algorithm'] ?? '') !== 'sha256'
                            ) {
                                return ['success'=>false,'status'=>'STORED_EVIDENCE_INVALID'];
                            }
                            $rawDer = base64_decode((string)($evidence['raw_response_base64'] ?? ''), true);
                            if ($rawDer === false || strlen($rawDer) === 0 || strlen($rawDer) > 32768
                                || !hash_equals(hash('sha256', $rawDer), (string)($evidence['response_token_sha256'] ?? ''))
                            ) {
                                return ['success'=>false,'status'=>'STORED_EVIDENCE_INVALID'];
                            }
                            $verifyRes = $this->timestampCredential->verify($credential, $evidence, TimestampCredential::TARGET_VERSION);
                            if (!$verifyRes['valid']) {
                                return ['success'=>false,'status'=>'STORED_EVIDENCE_INVALID'];
                            }
                        }
                        return ['success'=>true,'status'=>'ALREADY_ISSUED',
                            'timestamp_status'=>$stored['status'] ?? 'UNAVAILABLE','chain'=>'NOT_ANCHORED'];
                    } catch (Throwable) {
                        return ['success'=>false,'status'=>'STORED_EVIDENCE_UNAVAILABLE'];
                    }
                }
                // Compatibility for non-persistent injected repositories; production implements the reader port.
                return ['success'=>true,'status'=>'ALREADY_ISSUED'];
            }

            // 3. Attempt Timestamping (Target V1)
            $timestampResult = $this->timestampCredential->execute($signedCredential, TimestampCredential::TARGET_VERSION);

            // 4. Serialize Evidence & Envelope
            $fileHash = $timestampResult['target_digest'] ?? null;
            if (!is_string($fileHash) || !preg_match('/^[a-f0-9]{64}$/D',$fileHash)) {
                return ['success'=>false,'status'=>'CREDENTIAL_TARGET_UNAVAILABLE'];
            }
            $proofSignature = $signedCredential['envelope']['signature'] ?? '';
            
            $tokenData = [
                'format' => 'TR02I_V1',
                'credential' => $signedCredential,
                'envelope' => $signedCredential['envelope'],
                'status' => $timestampResult['success'] ? 'VERIFIED' : 'UNAVAILABLE',
            ];

            if ($timestampResult['success'] && isset($timestampResult['evidence'])) {
                $tokenData['evidence'] = $timestampResult['evidence'];
            }

            $timestampTokenJson = json_encode($tokenData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            // 5. Persist to DB
            try {
                $this->tsaRepo->saveRecord(
                    $registrationId,
                    $fileHash,
                    $timestampTokenJson,
                    $proofSignature
                );
            } catch (Throwable $e) {
                // Log persistence error? In this context, we fail-open gracefully to not block application.
                return ['success' => false, 'status' => 'DB_PERSISTENCE_FAILED'];
            }

            return [
                'success' => true,
                'status' => $timestampResult['success'] ? 'ISSUED_AND_TIMESTAMPED' : 'ISSUED_TIMESTAMP_UNAVAILABLE'
            ];
        } finally {
            $this->tsaRepo->releaseLock($registrationId);
        }
    }
}
