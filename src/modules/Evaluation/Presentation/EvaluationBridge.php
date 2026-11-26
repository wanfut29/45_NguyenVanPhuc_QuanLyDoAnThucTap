<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Presentation;

use SmartThesis\Modules\Evaluation\Application\ApproveGradeUnlock;
use SmartThesis\Modules\Evaluation\Application\ApplyDisciplinaryFailure;
use SmartThesis\Modules\Evaluation\Application\AuthorizeEvaluationFileDownload;
use SmartThesis\Modules\Evaluation\Application\CompleteProjectEvaluation;
use SmartThesis\Modules\Evaluation\Application\FinalizeGrade;
use SmartThesis\Modules\Evaluation\Application\GradeAuthorization;
use SmartThesis\Modules\Evaluation\Application\RecordGrade;
use SmartThesis\Modules\Evaluation\Application\RequestGradeUnlock;
use SmartThesis\Modules\Evaluation\Application\ResolveGradeAppeal;
use SmartThesis\Modules\Evaluation\Application\ReviewTp3Proof;
use SmartThesis\Modules\Evaluation\Application\SubmitGradeAppeal;
use SmartThesis\Modules\Evaluation\Application\SubmitPostDefenseRevision;
use SmartThesis\Modules\Evaluation\Application\SubmitTp3Proof;
use SmartThesis\Modules\Evaluation\Application\SignEnterpriseEvaluation;
use SmartThesis\Modules\Evaluation\Application\VerifyEnterpriseEvaluation;
use SmartThesis\Modules\Evaluation\Application\VerifyPostDefenseRevision;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseStatus;
use SmartThesis\Modules\Evaluation\Infrastructure\DefenseCouncilGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\RegistrationCompletionGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlEvaluationTransaction;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlEnterpriseEvaluationRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeAppealRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeActorGateway;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlPostDefenseRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlTp3Repository;
use SmartThesis\Modules\Trust\Infrastructure\Integration\PostFinalizationTrustAdapter;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * EvaluationBridge — Public Facade của phân hệ Đánh giá, Phúc khảo và Hậu bảo vệ (Evaluation Bounded Context).
 *
 * Điểm vào duy nhất cho tầng Presentation (save_grading.php, grading_form.php, appeals.php, unlock_requests.php, v.v.)
 * và các Module khác (Dashboard, Export Reports) tương tác với Evaluation.
 */
class EvaluationBridge
{
    private static function enterpriseEvaluationRepo(): SqlEnterpriseEvaluationRepository { return new SqlEnterpriseEvaluationRepository(DatabaseConnection::getInstance()); }

    public static function signEnterpriseEvaluation(int $internshipId, int $enterpriseId, array $criteriaScores, string $signingSecret): Result
    { return (new SignEnterpriseEvaluation(self::enterpriseEvaluationRepo()))->execute($internshipId, $enterpriseId, $criteriaScores, $signingSecret); }
    public static function verifyEnterpriseEvaluation(int $internshipId, string $signingSecret): Result
    { return (new VerifyEnterpriseEvaluation(self::enterpriseEvaluationRepo()))->execute($internshipId, $signingSecret); }
    public static function getEnterpriseInternshipOwner(int $internshipId): ?int { return self::enterpriseEvaluationRepo()->getOwnerId($internshipId); }
    public static function isEnterpriseEvaluationLocked(int $internshipId): bool
    { $row = self::enterpriseEvaluationRepo()->findSigned($internshipId); return (bool)($row['is_locked'] ?? false); }

    /**
     * Separates administrative lock state from genuine cryptographic PKI verification.
     * Returns pki_verified = true ONLY when a detached Ed25519 cryptographic signature verifies successfully.
     *
     * @param array<string,mixed> $row
     * @return array{is_locked:bool,lock_label:string,pki_status:string,pki_verified:bool,pki_label:string,digest_preview:string}
     */
    public static function inspectEnterpriseEvaluationStatus(array $row): array
    {
        $isLocked = !empty($row['is_locked']);
        $lockLabel = $isLocked ? 'Đã khóa phiếu' : 'Chưa khóa phiếu';

        $rawSig = trim((string)($row['digital_signature'] ?? ''));
        $rawHash = trim((string)($row['digital_signature_hash'] ?? ''));

        if ($rawSig === '' && $rawHash === '') {
            return [
                'is_locked'      => $isLocked,
                'lock_label'     => $lockLabel,
                'pki_status'     => 'NOT_SIGNED',
                'pki_verified'   => false,
                'pki_label'      => 'Chưa ký số PKI',
                'digest_preview' => '',
            ];
        }

        // Check if structured Ed25519 cryptographic envelope is stored
        $decoded = $rawSig !== '' ? json_decode($rawSig, true) : null;
        if (is_array($decoded) && (($decoded['alg'] ?? '') === 'Ed25519') && isset($decoded['payload'], $decoded['sig'])) {
            $pubHex = trim((string)(getenv('TRUST_SIGNER_PUBLIC_KEY')
                ?: (getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX') ?: '')));
            $secHex = trim((string)(getenv('TRUST_SIGNER_PRIVATE_KEY')
                ?: (getenv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX') ?: '')));
            if (strlen($pubHex) === 64 && strlen($secHex) === 128 && is_array($decoded['payload'])) {
                try {
                    $canon = (new \SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer())
                        ->canonicalize($decoded['payload']);
                    $signer = new \SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner($secHex, $pubHex);
                    $expectedScore = isset($row['score']) && $row['score'] !== null ? round((float)$row['score'], 2) : null;
                    $payloadScore = isset($decoded['payload']['score']) ? round((float)$decoded['payload']['score'], 2) : null;
                    $sigOk = $signer->verifySignature(
                        "smart-thesis-enterprise-eval/v1\n" . $canon,
                        (string)$decoded['sig'],
                        'Ed25519',
                        (string)(!empty($decoded['key_id']) ? $decoded['key_id'] : $signer->getVerificationKeyId())
                    );
                    if ($sigOk && ($expectedScore === null || $payloadScore === $expectedScore)) {
                        return [
                            'is_locked'      => $isLocked,
                            'lock_label'     => $lockLabel,
                            'pki_status'     => 'VERIFIED',
                            'pki_verified'   => true,
                            'pki_label'      => 'Đã xác minh chữ ký số mật mã (Ed25519)',
                            'digest_preview' => substr((string)$decoded['sig'], 0, 24) . '...',
                        ];
                    }
                } catch (\Throwable) {
                    // Fall through to INVALID
                }
            }
            return [
                'is_locked'      => $isLocked,
                'lock_label'     => $lockLabel,
                'pki_status'     => 'INVALID',
                'pki_verified'   => false,
                'pki_label'      => 'Chữ ký số PKI không hợp lệ hoặc sai lệch dữ liệu',
                'digest_preview' => substr((string)($decoded['sig'] ?? $rawSig), 0, 24) . '...',
            ];
        }

        // Check keyed HMAC-SHA256 enterprise evaluation signature via EnterpriseEvaluationSignature::verify()
        $hmacCandidates = [];
        if (is_array($decoded) && (($decoded['alg'] ?? '') === 'HMAC-SHA256') && !empty($decoded['sig'])) {
            $hmacCandidates[] = trim((string)$decoded['sig']);
        }
        if ($rawHash !== '') {
            $hmacCandidates[] = $rawHash;
        }
        if ($rawSig !== '' && !is_array($decoded)) {
            $hmacCandidates[] = $rawSig;
        }
        $studentCode = trim((string)($row['student_code'] ?? ($decoded['student_code'] ?? '')));
        $signedAt = trim((string)($row['signed_at'] ?? ($decoded['at'] ?? ($decoded['signed_at'] ?? ''))));
        $totalVal = $row['score'] ?? $row['total_score'] ?? ($decoded['total'] ?? null);
        $scoresRaw = $row['scores'] ?? ($decoded['scores'] ?? []);
        if (is_string($scoresRaw)) {
            $parsedScores = json_decode($scoresRaw, true);
            $scoresRaw = is_array($parsedScores) ? $parsedScores : [];
        }
        if (!is_array($scoresRaw)) {
            $scoresRaw = [];
        }
        if ($scoresRaw === []) {
            $criteriaScores = [];
            $hasAllCriteria = true;
            for ($idx = 1; $idx <= 13; $idx++) {
                if (!isset($row['criteria_' . $idx]) || !is_numeric($row['criteria_' . $idx])) {
                    $hasAllCriteria = false;
                    break;
                }
                $criteriaScores[] = (float)$row['criteria_' . $idx];
            }
            if ($hasAllCriteria) {
                $scoresRaw = $criteriaScores;
            }
        }
        $candidateSecrets = array_values(array_unique(array_filter([
            isset($row['signing_secret']) ? trim((string)$row['signing_secret']) : '',
            trim((string)(getenv('ENTERPRISE_EVALUATION_SIGNING_SECRET') ?: '')),
            defined('SECRET_SALT') && is_string(SECRET_SALT) ? trim(SECRET_SALT) : '',
            trim((string)(getenv('SECRET_SALT') ?: '')),
            'ST_EVAL_RECEIPT_HMAC_FALLBACK',
            trim((string)(getenv('TRUST_CREDENTIAL_REFERENCE_KEY') ?: '')),
            trim((string)(getenv('APP_KEY') ?: '')),
        ], static fn(string $s): bool => $s !== '')));

        $verifiedHmacSig = null;
        if ($studentCode !== '' && $signedAt !== '' && is_numeric($totalVal)
            && class_exists(\SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::class)) {
            $scoreArgSets = $scoresRaw !== [] ? [$scoresRaw, []] : [[]];
            $totalFloat = (float)$totalVal;
            foreach ($hmacCandidates as $candidateSig) {
                if (preg_match('/^[a-f0-9]{64}$/i', $candidateSig) !== 1) {
                    continue;
                }
                foreach ($candidateSecrets as $secret) {
                    foreach ($scoreArgSets as $scoreArgs) {
                        try {
                            if (\SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::verify(
                                $candidateSig,
                                $studentCode,
                                $totalFloat,
                                $signedAt,
                                $secret,
                                $scoreArgs
                            )) {
                                $verifiedHmacSig = $candidateSig;
                                break 3;
                            }
                        } catch (\Throwable) {
                            // Continue candidate check
                        }
                    }
                }
            }
        }
        if ($verifiedHmacSig !== null) {
            return [
                'is_locked'      => $isLocked,
                'lock_label'     => $lockLabel,
                'hmac_verified'  => true,
                'pki_status'     => 'VERIFIED_HMAC',
                'pki_verified'   => false,
                'pki_label'      => 'Đã xác thực chữ ký HMAC-SHA256 doanh nghiệp',
                'digest_preview' => substr($verifiedHmacSig, 0, 24) . '...',
            ];
        }

        // Legacy HMAC / opaque digest present, but without verified cryptographic key
        $previewSource = $rawHash !== '' ? $rawHash : $rawSig;
        return [
            'is_locked'      => $isLocked,
            'lock_label'     => $lockLabel,
            'pki_status'     => 'UNVERIFIED_DIGEST',
            'pki_verified'   => false,
            'pki_label'      => 'Có mã băm lưu trữ — chưa xác minh mật mã PKI',
            'digest_preview' => substr($previewSource, 0, 24) . '...',
        ];
    }

    private static function assessmentWorkflow(): \SmartThesis\Modules\Evaluation\Application\AcademicAssessmentWorkflow
    {
        return new \SmartThesis\Modules\Evaluation\Application\AcademicAssessmentWorkflow(
            new \SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository(DatabaseConnection::getInstance()),
            new \SmartThesis\Modules\Evaluation\Infrastructure\SqlAssessmentDocumentMetadataRepository(DatabaseConnection::getInstance())
        );
    }
    private static function unifiedWorkflow(): \SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow
    {
        return new \SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow(
            new \SmartThesis\Modules\Evaluation\Infrastructure\SqlUnifiedGradingRepository(DatabaseConnection::getInstance())
        );
    }

    private static function courseProjectWorkflow(): \SmartThesis\Modules\Evaluation\Application\CourseProjectAssessmentWorkflow
    {
        return new \SmartThesis\Modules\Evaluation\Application\CourseProjectAssessmentWorkflow(
            new \SmartThesis\Modules\Evaluation\Infrastructure\SqlCourseProjectAssessmentRepository(DatabaseConnection::getInstance())
        );
    }

    public static function isCourseProjectRegistration(int $registrationId): bool
    {
        if ($registrationId <= 0) {
            return false;
        }
        $row = DatabaseConnection::getInstance()->fetchOne(
            'SELECT r.section_id, t.type FROM registrations r JOIN topics t ON t.id = r.topic_id WHERE r.id = ? LIMIT 1',
            [$registrationId]
        );
        if (!$row) {
            return false;
        }
        return $row['section_id'] !== null || ($row['type'] ?? '') === 'course_project';
    }

    public static function getCourseSectionGradingRoster(int $sectionId, int $actorId, array $actorRoles): Result
    {
        return self::courseProjectWorkflow()->viewSectionRoster($sectionId, $actorId, $actorRoles);
    }

    public static function getCourseProjectAssessmentView(int $registrationId, int $actorId, array $actorRoles): Result
    {
        return self::courseProjectWorkflow()->viewRegistrationAssessment($registrationId, $actorId, $actorRoles);
    }

    public static function saveCourseProjectGrade(int $actorId, array $actorRoles, int $registrationId, array $payload): Result
    {
        $result = self::courseProjectWorkflow()->saveScores($actorId, $actorRoles, $registrationId, $payload);
        if ($result->isSuccess()) {
            $data = $result->getData() ?? [];
            if (!empty($data['finalized'])) {
                $tsaResults = [];
                $members = is_array($data['members'] ?? null) && $data['members'] !== []
                    ? $data['members']
                    : [['registration_id' => $registrationId]];
                foreach ($members as $member) {
                    $memberRegId = (int) ($member['registration_id'] ?? 0);
                    if ($memberRegId <= 0) {
                        continue;
                    }
                    try {
                        $tsaResults[$memberRegId] = \SmartThesis\Modules\Trust\Presentation\TrustBridge::timestampCourseProjectArtifact($memberRegId);
                    } catch (\Throwable) {
                        $tsaResults[$memberRegId] = ['success' => false, 'status' => 'TSA_UNAVAILABLE'];
                    }
                }
                $data['tsa'] = $tsaResults;
                return Result::success($data);
            }
        }
        return $result;
    }
    public static function unifiedGradingView(int $registration, int $actor): array
    { return self::unifiedWorkflow()->view($registration, $actor); }
    public static function unifiedGradingController(): UnifiedGradingController
    { return new UnifiedGradingController(self::unifiedWorkflow()); }
    public static function unifiedGradingExport(int $registration, int $actor, bool $official = false): array
    { return self::unifiedWorkflow()->export($registration, $actor, $official); }

    public static function assessmentView(int $registrationId, int $actorId, array $roles): array
    {
        return self::assessmentWorkflow()->view($registrationId, $actorId, $roles);
    }
    public static function assessmentAction(int $registrationId, int $actorId, array $roles, string $action, array $data): Result
    {
        if ($action === 'bind_period') {
            return (new \SmartThesis\Modules\Evaluation\Application\BindDefenseAcademicPeriod(
                new \SmartThesis\Modules\Defense\Infrastructure\SqlAcademicPeriodRepository(DatabaseConnection::getInstance())
            ))->execute($registrationId, (int) ($data['round_id'] ?? 0), $actorId, $roles, (string) ($data['remark'] ?? ''));
        }
        if (in_array($action, ['save_draft', 'rebind_draft', 'submit_score', 'compute'], true)) {
            $result = self::unifiedWorkflow()->execute($registrationId, $actorId, $action, $data);
            return $result['ok'] ? Result::success($result) : Result::failure($result['code']);
        }

        return self::assessmentWorkflow()->execute($registrationId, $actorId, $roles, $action, $data);
    }

    public static function assignedInternshipAssessments(int $actorId, array $roles): array
    { return self::assessmentWorkflow()->assignedInternships($actorId,$roles); }

    public static function assessmentDocument(int $registrationId, int $actorId, array $roles, string $kind='MINUTES', int $recordId=0, string $form=''): array
    {
        return (new \SmartThesis\Modules\Evaluation\Application\AssessmentDocumentQuery(
            self::assessmentWorkflow(),
            new \SmartThesis\Modules\Evaluation\Infrastructure\SqlAssessmentDocumentMetadataRepository(DatabaseConnection::getInstance())
        ))->execute($registrationId, $actorId, $roles, $kind, $recordId, $form);
    }


    public static function assessmentPeriodChoices(int $registration,int $actor,array $roles): array
    {
        $view=self::assessmentView($registration,$actor,$roles);
        if($view['role']!=='dean')throw new \DomainException('Không có quyền xác lập kỳ học.');
        return (new \SmartThesis\Modules\Evaluation\Infrastructure\SqlAssessmentDocumentMetadataRepository(DatabaseConnection::getInstance()))->periods();
    }
    public static function assessmentUnlockRequests(int $actor,array $roles,bool $history=false): array
    {
        $repo=new \SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository(DatabaseConnection::getInstance());$role=$repo->activeRole($actor);
        if(!in_array($role,['dean','secretary','admin'],true)||!in_array($role,$roles,true))throw new \DomainException('Không có quyền xem yêu cầu mở khóa.');
        return $repo->unlockRequests($history);
    }
    public static function publishedAssessmentForStudent(int $registrationId, int $studentId): ?array
    { return self::assessmentWorkflow()->publishedForStudent($registrationId,$studentId); }

    private static function gradeRepo(): SqlGradeRepository
    {
        return new SqlGradeRepository(DatabaseConnection::getInstance());
    }

    private static function appealRepo(): SqlGradeAppealRepository
    {
        return new SqlGradeAppealRepository(DatabaseConnection::getInstance());
    }

    private static function postDefenseRepo(): SqlPostDefenseRepository
    {
        return new SqlPostDefenseRepository(DatabaseConnection::getInstance());
    }

    private static function tp3Repo(): SqlTp3Repository
    {
        return new SqlTp3Repository(DatabaseConnection::getInstance());
    }

    private static function transaction(): SqlEvaluationTransaction
    {
        return new SqlEvaluationTransaction(DatabaseConnection::getInstance());
    }

    private static function defenseCouncil(): DefenseCouncilGateway
    {
        return new DefenseCouncilGateway();
    }

    private static function registrationCompletion(): RegistrationCompletionGateway
    {
        return new RegistrationCompletionGateway();
    }

    // =========================================================================
    // MUTATION METHODS — Use Cases
    // =========================================================================

    /**
     * Ghi nhận điểm số thành phần và điểm tổng kết của hội đồng (DEBT-M6-02, INV-EVA-01..04).
     */
    private static function gradeAuthorization(): GradeAuthorization
    {
        return new GradeAuthorization(
            self::gradeRepo(),
            self::defenseCouncil(),
            new SqlGradeActorGateway(DatabaseConnection::getInstance())
        );
    }

    public static function canViewGrade(int $registrationId, int $actorId, array $actorRoles): bool
    {
        return self::gradeAuthorization()
            ->canView($registrationId, $actorId, $actorRoles);
    }

    public static function canRecordGrade(int $registrationId, int $actorId, array $actorRoles): bool
    {
        return self::gradeAuthorization()
            ->canRecord($registrationId, $actorId, $actorRoles);
    }

    public static function recordGrade(
        int $registrationId,
        int $actorLecturerId,
        array $actorRoles,
        float $tp1,
        float $tp2,
        float $tp3,
        float $supervisor,
        float $s1,
        float $s2,
        float $s3,
        string $remark = ''
    ): Result {
        return Result::failure('Bảng điểm nhập gộp đã ngừng áp dụng. Hãy nộp phiếu riêng và duyệt biên bản theo quy định.');
    }

    /**
     * Chốt sổ bảng điểm (INV-EVA-04).
     */
    public static function finalizeGrade(int $registrationId, int $actorId, array $actorRoles): Result
    {
        return self::assessmentAction($registrationId,$actorId,$actorRoles,'finalize',[]);
    }

    /**
     * Giảng viên yêu cầu mở khóa bảng điểm.
     */
    public static function requestGradeUnlock(int $registrationId, int $actorLecturerId, string $reason): Result
    {
        return self::assessmentAction($registrationId,$actorLecturerId,['lecturer'],'request_unlock',['remark'=>$reason]);
    }

    /**
     * Trưởng khoa / Quản trị viên phê duyệt mở khóa bảng điểm.
     */
    public static function approveGradeUnlock(int $registrationId, int $actorId, array $actorRoles, int $requestId=0, string $reason=''): Result
    {
        return self::assessmentAction($registrationId,$actorId,$actorRoles,'approve_unlock',['record_id'=>$requestId,'remark'=>$reason]);
    }

    /**
     * Trưởng khoa từ chối yêu cầu mở khóa bảng điểm.
     */
    public static function rejectGradeUnlock(int $registrationId, int $actorId, array $actorRoles, int $requestId, string $reason): Result
    {
        return self::assessmentAction($registrationId, $actorId, $actorRoles, 'reject_unlock', ['record_id' => $requestId, 'remark' => $reason]);
    }

    /**
     * Sinh viên nộp đơn phúc khảo / khiếu nại điểm số.
     */
    public static function submitGradeAppeal(int $registrationId, int $actorStudentId, string $reason): Result
    {
        return (new SubmitGradeAppeal(self::appealRepo(), self::gradeRepo(), self::transaction()))
            ->execute($registrationId, $actorStudentId, $reason);
    }

    /**
     * Trưởng khoa giải quyết đơn khiếu nại.
     */
    public static function resolveGradeAppeal(
        int $appealId,
        int $actorId,
        array $actorRoles,
        string $status,
        string $deanComment
    ): Result {
        return (new ResolveGradeAppeal(self::appealRepo(), self::gradeRepo(), self::transaction()))
            ->execute($appealId, $actorId, $actorRoles, $status, $deanComment);
    }

    /**
     * Sinh viên nộp bản khóa luận chỉnh sửa hậu bảo vệ.
     */
    public static function submitPostDefenseRevision(int $registrationId, int $actorStudentId, string $filePath): Result
    {
        return (new SubmitPostDefenseRevision(self::postDefenseRepo(), self::gradeRepo(), self::transaction()))
            ->execute($registrationId, $actorStudentId, $filePath);
    }

    /**
     * Giáo vụ / Thư ký thẩm định bản chỉnh sửa hậu bảo vệ (INV-EVA-05).
     */
    public static function verifyPostDefenseRevision(int $registrationId, int $actorId, array $actorRoles): Result
    {
        return (new VerifyPostDefenseRevision(self::postDefenseRepo(), self::gradeRepo(), self::appealRepo(), self::transaction(), self::defenseCouncil(), self::registrationCompletion(), new PostFinalizationTrustAdapter(), new SqlGradeActorGateway(DatabaseConnection::getInstance())))
            ->execute($registrationId, $actorId, $actorRoles, PostDefenseStatus::VERIFIED);
    }

    /**
     * Ghi nhận điểm 0 do kỷ luật cho sinh viên (MED-04).
     */
    public static function applyDisciplinaryFailure(int $registrationId, int $actorId, array $actorRoles, string $reason): Result
    {
        return Result::failure('Đường ghi điểm kỷ luật trực tiếp đã ngừng áp dụng. Trưởng khoa cần ghi quyết định có căn cứ trong hồ sơ chấm; điểm chỉ được chốt qua biên bản.');
    }

    /**
     * Sinh viên nộp minh chứng thành tích khoa học (TP3).
     */
    public static function submitTp3Proof(int $registrationId, int $actorStudentId, string $filePath, string $type = 'traditional'): Result
    {
        return (new SubmitTp3Proof(self::tp3Repo(), self::transaction()))
            ->execute($registrationId, $actorStudentId, $filePath, $type);
    }

    /**
     * Cán bộ học vụ / GVHD xét duyệt minh chứng thành tích khoa học (TP3) — không mở khóa điểm chính thức.
     *
     * @param array<int, string> $actorRoles
     */
    public static function reviewTp3Proof(int $registrationId, int $actorId, array $actorRoles, string $decision, string $type = 'traditional'): Result
    {
        return (new ReviewTp3Proof(self::tp3Repo(), self::transaction()))
            ->execute($registrationId, $actorId, $actorRoles, $decision, $type);
    }

    /**
     * Điều phối quy trình xét duyệt hoàn tất đề tài.
     */
    public static function completeProjectEvaluation(int $registrationId, int $actorId, array $actorRoles): Result
    {
        return (new CompleteProjectEvaluation(self::gradeRepo(), self::postDefenseRepo(), self::appealRepo(), self::transaction(), self::defenseCouncil(), self::registrationCompletion(), new PostFinalizationTrustAdapter(), new SqlGradeActorGateway(DatabaseConnection::getInstance())))
            ->execute($registrationId, $actorId, $actorRoles);
    }

    /**
     * Chuyển đổi trạng thái hậu bảo vệ (cho trang quản trị administration.php).
     */
    public static function togglePostDefenseStatus(int $registrationId, int $actorId, array $actorRoles, string $currentStatus): Result
    {
        $target = match ($currentStatus) {
            'not_required' => PostDefenseStatus::PENDING,
            'verified' => PostDefenseStatus::SUBMITTED,
            default => PostDefenseStatus::VERIFIED,
        };
        return (new VerifyPostDefenseRevision(self::postDefenseRepo(), self::gradeRepo(), self::appealRepo(), self::transaction(), self::defenseCouncil(), self::registrationCompletion(), new PostFinalizationTrustAdapter(), new SqlGradeActorGateway(DatabaseConnection::getInstance())))
            ->execute($registrationId, $actorId, $actorRoles, $target);
    }

    /**
     * Xác thực phân quyền tải tệp hậu bảo vệ (Fail-Closed).
     */
    public static function authorizeFileDownload(int $registrationId, int $actorId, array $actorRoles, string $fileType = 'post_defense'): Result
    {
        return (new AuthorizeEvaluationFileDownload(self::gradeRepo(), self::defenseCouncil()))
            ->execute($registrationId, $actorId, $actorRoles, $fileType);
    }

    // =========================================================================
    // QUERY METHODS — Hợp đồng M6 Architecture Contract (Mục 6.4)
    // =========================================================================

    /**
     * Lấy điểm tổng kết của một đề tài.
     */
    public static function getFinalGrade(int $registrationId): ?array
    {
        $grade = self::gradeRepo()->findByRegistrationId($registrationId);
        return $grade ? $grade->toArray() : null;
    }

    /**
     * Kiểm tra điểm số của đề tài đã chốt sổ chính thức hay chưa.
     */
    public static function isGradeFinalized(int $registrationId): bool
    {
        $grade = self::gradeRepo()->findByRegistrationId($registrationId);
        return $grade !== null && $grade->getGradingStatus()->isFinalized();
    }

    /**
     * Lấy chi tiết bảng điểm kèm metadata.
     */
    public static function getGradeDetails(int $registrationId): ?array
    {
        $grade = self::gradeRepo()->findByRegistrationId($registrationId);
        if (!$grade) {
            return null;
        }
        $meta = self::gradeRepo()->getRegistrationEvaluationMetadata($registrationId);
        return [
            'grade' => $grade->toArray(),
            'meta' => $meta,
        ];
    }

    /**
     * Lấy danh sách đơn khiếu nại đang chờ xử lý.
     */
    public static function getPendingAppeals(): array
    {
        return self::appealRepo()->listPendingAppeals();
    }

    /**
     * Lấy đơn khiếu nại mới nhất của sinh viên cho đề tài.
     */
    public static function getStudentLatestAppeal(int $registrationId, int $studentId): ?array
    {
        $appeal = self::appealRepo()->findLatestByRegistrationId($registrationId, $studentId);
        return $appeal ? $appeal->toArray() : null;
    }

    /**
     * Kiểm tra sinh viên còn đủ điều kiện gửi đơn khiếu nại cho phiên bản chốt điểm hiện hành hay không (M02).
     */
    public static function canStudentAppeal(int $registrationId, int $studentId): bool
    {
        if ($registrationId <= 0 || $studentId <= 0) {
            return false;
        }
        $gradeRepo = self::gradeRepo();
        $meta = $gradeRepo->getRegistrationEvaluationMetadata($registrationId);
        if (!$meta || (int)$meta['student_id'] !== $studentId) {
            return false;
        }
        $grade = $gradeRepo->findByRegistrationId($registrationId);
        if (!$grade || $grade->getFinalScore() === null || !$grade->getGradingStatus()->isFinalized()) {
            return false;
        }
        if (self::appealRepo()->findPendingByRegistrationId($registrationId) !== null) {
            return false;
        }
        return !$gradeRepo->hasAppealForCurrentFinalization($registrationId);
    }

    /**
     * Lấy thông tin chỉnh sửa hậu bảo vệ.
     */
    public static function getPostDefenseInfo(int $registrationId): ?array
    {
        $revision = self::postDefenseRepo()->findByRegistrationId($registrationId);
        return $revision ? $revision->toArray() : null;
    }
}
