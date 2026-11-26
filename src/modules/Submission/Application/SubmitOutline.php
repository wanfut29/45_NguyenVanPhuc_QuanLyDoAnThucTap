<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use Exception;
use InvalidArgumentException;
use SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface;
use SmartThesis\Modules\Submission\Domain\Outline;
use SmartThesis\Modules\Submission\Domain\OutlineStatus;
use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Shared\Domain\StoragePortInterface;

/**
 * SubmitOutline — Use Case: Sinh viên nộp đề cương nghiên cứu (Proposal/Outline).
 *
 * TUÂN THỦ CÁC BẤT BIẾN NGHIỆP VỤ:
 * - INV-SUB-01: Chỉ hồ sơ đăng ký ở trạng thái 'approved' mới được phép nộp đề cương.
 * - INV-SUB-02: Không thể nộp lại khi đề cương đã được phê duyệt (approved).
 * - INV-SUB-05: Tự động kiểm tra trùng lặp và tính liêm chính trước khi chấp nhận.
 * - IDOR Protection: Sinh viên chỉ được nộp cho hồ sơ chính chủ của mình.
 */
class SubmitOutline
{
    private SubmissionRepositoryInterface $submissionRepo;
    private IntegrityScannerInterface $integrityScanner;
    private StoragePortInterface $storage;
    private SubmissionTransactionInterface $db;

    public function __construct(
        SubmissionRepositoryInterface $submissionRepo,
        IntegrityScannerInterface $integrityScanner,
        StoragePortInterface $storage,
        SubmissionTransactionInterface $db,
        private readonly RegistrationGatewayInterface $registrationGateway
    ) {
        $this->submissionRepo   = $submissionRepo;
        $this->integrityScanner = $integrityScanner;
        $this->storage          = $storage;
        $this->db               = $db;
    }

    /**
     * @param int   $studentId  ID sinh viên thực hiện (Tác nhân)
     * @param array $fileData   Mảng thông tin tệp tải lên từ $_FILES
     */
    public function execute(int $studentId, array $fileData, ?string $expectedVersion = null, string $address = '127.0.0.1', ?\SmartThesis\Modules\Submission\Domain\StoredArtifactReaderInterface $reader = null, ?int $targetRegistrationId = null): Result
    {
        if ($this->submissionRepo instanceof \SmartThesis\Modules\Submission\Domain\OutlineReceiptRepositoryInterface) {
            return $this->atomicReceipt($studentId,$fileData,$expectedVersion,$address,$reader,$targetRegistrationId);
        }
        if ($studentId <= 0) {
            return Result::failure("Mã sinh viên không hợp lệ.");
        }

        // 1. Kiểm tra hồ sơ đăng ký active của sinh viên (Cross-Module Contract với Registration M5)
        $registration = $this->registrationGateway->getActiveRegistrationByStudentId($studentId, $targetRegistrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy hồ sơ đăng ký đề tài hợp lệ của sinh viên.");
        }

        // INV-SUB-01: Bắt buộc đăng ký phải ở trạng thái approved và chưa chốt điểm
        if (!$registration->isApproved() || $registration->isFinalized()) {
            return Result::failure("Hồ sơ đăng ký đề tài chưa được phê duyệt hoặc đã hoàn tất/chốt điểm. Không thể nộp đề cương (INV-SUB-01).");
        }
        if (!$registration->requiresOutline()) {
            return Result::failure("Hồ sơ thuộc học phần/loại hình không yêu cầu nộp đề cương.");
        }

        $regId = $registration->getId();
        $deadlineError = $this->registrationGateway->checkSubmissionDeadline($regId, 'outline', $registration->getTopicType(), $registration->getSectionId());
        if ($deadlineError !== null) {
            return Result::failure($deadlineError, 'DEADLINE_EXCEEDED');
        }

        // 2. INV-SUB-02: Kiểm tra trạng thái đề cương hiện tại
        $existingOutline = $this->submissionRepo->findOutlineByRegistrationId($regId);
        if ($existingOutline && $existingOutline->isApproved()) {
            return Result::failure("Đề cương đã được phê duyệt chính thức, không thể nộp lại (INV-SUB-02).");
        }

        // 3. Kiểm tra tính hợp lệ của tệp tải lên
        if (empty($fileData['tmp_name']) || (!is_uploaded_file($fileData['tmp_name']) && !file_exists($fileData['tmp_name']))) {
            return Result::failure("Tệp đề cương không hợp lệ hoặc chưa được chọn.");
        }

        $fileName = (string)($fileData['name'] ?? 'outline.pdf');
        $tmpPath = (string)$fileData['tmp_name'];

        $uploadValidation = $this->validateOutlineUpload($fileData);
        if (!$uploadValidation['ok']) {
            return Result::failure((string)($uploadValidation['error'] ?? 'Tệp đề cương không hợp lệ.'));
        }

        // 4. Lưu trữ tệp thông qua StorageInterface (Abstraction — Không hardcode Google Drive)
        try {
            $fileContent = file_get_contents($tmpPath);
            if ($fileContent === false) {
                return Result::failure("Không thể đọc nội dung tệp đề cương.");
            }

            $safeFileName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $fileName);
            $storagePath = "outlines/reg_{$regId}_" . bin2hex(random_bytes(16)) . "_{$safeFileName}";
            $storedPointer = $this->storage->store($storagePath, $fileContent);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi khi lưu trữ tệp đề cương: " . $e->getMessage());
        }

        // 5. Quét tính liêm chính và trùng lặp đề cương
        try {
            $scan = $this->integrityScanner->scanOutline($regId, $tmpPath);
        } catch (\Throwable $e) {
            $scan = Result::failure('Integrity scanner failed.', 'INTEGRITY_FAILED');
        }
        if ($scan->isFailure()) {
            try { if (!$this->storage->delete($storedPointer)) error_log('[Submission cleanup] outline deletion failed'); }
            catch (\Throwable $e) { error_log('[Submission cleanup] ' . $e->getMessage()); }
            return $scan;
        }
        $pending = ($scan->getData()['status'] ?? '') === 'pending';
        $assessment = $scan->getData()['assessment'] ?? null;
        if ($pending && !$this->submissionRepo instanceof \SmartThesis\Modules\Submission\Domain\OutlineCheckStateRepositoryInterface) {
            try { $this->storage->delete($storedPointer); } catch (\Throwable $ignored) {}
            return Result::failure('Pending storage unavailable; no receipt recorded.', 'INTEGRITY_UNAVAILABLE');
        }
        $contentHash = $scan->getData()['hash'] ?? hash_file('sha256', $tmpPath);

        // 6. Ghi nhận giao dịch vào CSDL (Transaction Boundary)
        try {
            $this->db->beginTransaction();
            $this->db->lockRegistration($regId);
            $freshRegistration = $this->registrationGateway->getRegistrationById($regId);
            if (!$freshRegistration || !$freshRegistration->isApproved() || $freshRegistration->isFinalized() || !$freshRegistration->requiresOutline() ||
                $freshRegistration->getStudentId() !== $studentId) throw new \DomainException('Registration state or actor relationship changed.');

            $existingOutline = $this->submissionRepo->findOutlineByRegistrationId($regId);
            if ($existingOutline && $existingOutline->isApproved()) throw new \DomainException('Outline already approved.');
            $ownerResult = $this->registrationGateway->recordGuidanceFeedback($regId, $studentId, null);
            if ($ownerResult->isFailure()) throw new \RuntimeException($ownerResult->getMessage());
            if ($existingOutline) {
                $existingOutline->resubmit($storedPointer, $contentHash, $scan->getData()['vector'] ?? null);
                $this->submissionRepo->saveOutline($existingOutline);
            } else {
                $newOutline = Outline::createSubmitted($regId, $storedPointer, $contentHash, $scan->getData()['vector'] ?? null);
                $this->submissionRepo->saveOutline($newOutline);
            }

            // Ghi nhận kết quả liêm chính vào 3 cột downstream của registrations
            if ($pending) {
                $this->submissionRepo->recordPendingOutlineCheck($regId, $scan->getData()['report']);
            } else {
                $this->submissionRepo->updateRegistrationPlagiarismResult(
                    $regId, $assessment->getScore(), $assessment->getStatus()->getValue(), $assessment->getReport()
                );
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            try {
                if ($storedPointer !== null && !$this->storage->delete($storedPointer)) error_log('[Submission cleanup] uploaded artifact deletion failed');
            } catch (\Throwable $cleanupError) { error_log('[Submission cleanup] ' . $cleanupError->getMessage()); }

            return Result::failure("Lỗi cơ sở dữ liệu khi nộp đề cương: " . $e->getMessage());
        }

        // 7. Ghi Audit Log nếu có dịch vụ AuditService
        if (class_exists('\AuditService')) {
            \AuditService::log('SUBMIT_OUTLINE', 'registrations', $regId, null, [
                'outline_file'   => $storedPointer,
                'outline_status' => $pending ? OutlineStatus::PENDING : OutlineStatus::SUBMITTED,
                'content_hash'   => $contentHash,
                'similarity'     => $assessment?->getScore(),
            ]);
        }

        return Result::success([
            'registration_id' => $regId,
            'file_path'       => $storedPointer,
            'status'          => $pending ? OutlineStatus::PENDING : OutlineStatus::SUBMITTED,
            'similarity'      => $assessment?->getScore(),
            'plagiarism'      => $pending ? 'pending' : $assessment->getStatus()->getValue(),
            'check_state'     => $pending ? 'INTEGRITY_PENDING' : 'LOCAL_CHECK_COMPLETED',
            'advisory_state'  => 'DISABLED_LEGACY_GENERATIVE',
            'message'         => $pending ? 'File received. Integrity pending; approval and progression blocked.' : 'Local check recorded; academic review required.'
        ]);
    }
    private function atomicReceipt(int $studentId,array $fileData,?string $expectedVersion,string $address,?\SmartThesis\Modules\Submission\Domain\StoredArtifactReaderInterface $reader,?int $targetRegistrationId = null): Result
    {
        $repo=$this->submissionRepo;$pointer=null;$kept=false;$locked=false;$started=false;$hash=null;$regId=0;
        try {
            if($studentId<=0||$reader===null)throw new \DomainException('OBJECT_SCOPE_DENIED');
            $reg=$this->registrationGateway->getActiveRegistrationByStudentId($studentId, $targetRegistrationId);
            if(!$reg||!$reg->isApproved()||$reg->isFinalized()||$reg->getStudentId()!==$studentId)throw new \DomainException('OBJECT_SCOPE_DENIED');
            if(!$reg->requiresOutline())throw new \DomainException('OUTLINE_NOT_REQUIRED');
            $regId=$reg->getId();
            if($this->registrationGateway->checkSubmissionDeadline($regId,'outline',$reg->getTopicType(),$reg->getSectionId())!==null)throw new \DomainException('DEADLINE_EXCEEDED');
            $before=$repo->findOutlineByRegistrationId($regId);
            if($before?->isApproved())throw new \DomainException('OUTLINE_ALREADY_APPROVED');
            $expectedVersion ??= $repo->version($regId);
            if(!preg_match('/^[a-f0-9]{64}$/D',$expectedVersion))throw new \DomainException('INVALID_RECEIPT_INTENT');
            $tmp=(string)($fileData['tmp_name']??'');$name=(string)($fileData['name']??'outline.pdf');$ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
            if(!in_array($ext,['pdf','doc','docx'],true)||!is_file($tmp)||!is_readable($tmp)||filesize($tmp)>50*1024*1024)throw new \DomainException('INVALID_OUTLINE_FILE');
            $uploadValidation = $this->validateOutlineUpload($fileData);
            if (!$uploadValidation['ok']) {
                throw new \DomainException('INVALID_OUTLINE_FILE');
            }
            $bytes=file_get_contents($tmp);if($bytes===false)throw new \DomainException('INVALID_OUTLINE_FILE');$raw=hash('sha256',$bytes);
            $pointer=$this->storage->store('outlines/reg_'.$regId.'_'.bin2hex(random_bytes(16)).'.'.$ext,$bytes);
            $scan=$reader->withLocalCopy($pointer,fn($p)=>$this->integrityScanner->scanOutline($regId,$p));
            if($scan->isFailure())throw new \DomainException('INTEGRITY_FAILED');$hash=$scan->getData()['hash']??null;
            if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))throw new \DomainException('INTEGRITY_FAILED');
            $repo->acquireContentLock($hash);$locked=true;
            $this->db->beginTransaction();$started=true;$this->db->lockRegistration($regId);
            $fresh=$this->registrationGateway->getRegistrationById($regId);
            if(!$fresh||!$fresh->isApproved()||$fresh->isFinalized()||!$fresh->requiresOutline()||$fresh->getStudentId()!==$studentId)throw new \DomainException('OBJECT_SCOPE_DENIED');
            $current=$repo->findOutlineByRegistrationId($regId);
            if($current?->isApproved())throw new \DomainException('OUTLINE_ALREADY_APPROVED');
            $version=$repo->version($regId);$receipt=$repo->receipt($regId);
            if($current && $receipt!==null && hash_equals((string)$receipt['revision'],$version) && hash_equals((string)$receipt['raw_digest'],$raw)
                && (hash_equals($version,$expectedVersion)||hash_equals((string)$receipt['parent_revision'],$expectedVersion))) {
                $this->db->rollBack();$started=false;
                return Result::success(['registration_id'=>$regId,'file_path'=>$current->getFilePath(),'status'=>$current->getStatus()->getValue(),
                    'similarity'=>null,'plagiarism'=>$receipt['integrity'],'code'=>'IDEMPOTENT_REPLAY','revision'=>$version,
                    'message'=>'Existing receipt returned; no new approval or integrity clearance.']);
            }
            if(!hash_equals($version,$expectedVersion))throw new \DomainException('VERSION_CONFLICT');
            $scan=$reader->withLocalCopy($pointer,fn($p)=>$this->integrityScanner->scanOutline($regId,$p));
            if($scan->isFailure()||($scan->getData()['hash']??'')!==$hash)throw new \DomainException('INTEGRITY_FAILED');
            $data=$scan->getData();$pending=($data['status']??'')==='pending';$assessment=$data['assessment']??null;
            $owner=$this->registrationGateway->recordGuidanceFeedback($regId,$studentId,null);
            if($owner->isFailure())throw new \DomainException('OBJECT_SCOPE_DENIED');
            if($current){$current->resubmit($pointer,$hash,null);$repo->saveOutline($current);}
            else $repo->saveOutline(Outline::createSubmitted($regId,$pointer,$hash,null));
            if($pending)$repo->recordPendingOutlineCheck($regId,$data['report']);
            elseif($assessment!==null)$repo->updateRegistrationPlagiarismResult($regId,$assessment->getScore(),$assessment->getStatus()->getValue(),$assessment->getReport());
            else throw new \DomainException('INTEGRITY_FAILED');
            $saved=$repo->findOutlineByRegistrationId($regId);$newVersion=$repo->version($regId);
            $repo->saveReceipt($regId,['raw_digest'=>$raw,'normalized_digest'=>$hash,'parent_revision'=>$version,'revision'=>$newVersion,
                'pointer'=>$pointer,'integrity'=>$pending?'pending':$assessment->getStatus()->getValue()],$studentId,$address);
            if(!$this->db->commit())throw new \RuntimeException('RECEIPT_COMMIT_FAILED');$started=false;$kept=true;
            return Result::success(['registration_id'=>$regId,'file_path'=>$pointer,'status'=>$pending?'pending':'submitted',
                'similarity'=>$pending?null:$assessment->getScore(),'plagiarism'=>$pending?'pending':$assessment->getStatus()->getValue(),
                'check_state'=>$pending?'INTEGRITY_PENDING':'LOCAL_DUPLICATE_CHECK_FAILED','code'=>'RECEIPT_SAVED','revision'=>$newVersion,
                'message'=>$pending?'File received. Integrity pending; approval and progression blocked.':'Local duplicate flagged; academic review required, no approval granted.']);
        } catch(\Throwable $e) {
            if($started){$this->db->rollBack();$started=false;}
            $code=$e instanceof \DomainException?$e->getMessage():'RECEIPT_WRITE_FAILED';
            if($e instanceof \PDOException && $e->getCode()==='40001')$code='VERSION_CONFLICT';
            error_log('[Outline receipt] '.$code);return Result::failure('Outline receipt not committed: '.$code,$code);
        } finally {
            if($pointer!==null&&!$kept){
                try{if(!$this->storage->delete($pointer))throw new \RuntimeException('STAGING_DELETE_FAILED');}
                catch(\Throwable $e){error_log('[OUTLINE_CLEANUP_FAILED] '.json_encode(['registration'=>$regId,'pointer'=>$pointer]));
                    try{$repo->cleanupFailed($regId,$studentId,$pointer,$address);}catch(\Throwable $auditFailure){error_log('[OUTLINE_CLEANUP_AUDIT_FAILED] '.$auditFailure->getMessage());}}
            }
            if($locked){try{$repo->releaseContentLock($hash);}catch(\Throwable $e){error_log('[CONTENT_LOCK_RELEASE_FAILED] '.$e->getMessage());}}
        }
    }

    /** @return array{ok: bool, error: ?string} */
    private function validateOutlineUpload(array $fileData): array
    {
        if (!class_exists(\UploadSecurityValidator::class, false)) {
            $validatorFile = dirname(__DIR__, 3) . '/services/UploadSecurityValidator.php';
            if (is_file($validatorFile)) {
                require_once $validatorFile;
            }
        }
        $normalized = array_key_exists('error', $fileData) ? $fileData : ($fileData + ['error' => UPLOAD_ERR_OK]);
        if (!isset($normalized['name'])) {
            $normalized['name'] = 'outline.pdf';
        }
        if (class_exists(\UploadSecurityValidator::class)) {
            return \UploadSecurityValidator::validateFile(
                $normalized,
                ['pdf', 'doc', 'docx'],
                [
                    'application/pdf',
                    'application/x-pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/CDFV2',
                    'application/octet-stream',
                ],
                50 * 1024 * 1024
            );
        }

        $tmpPath = (string)($normalized['tmp_name'] ?? '');
        $ext = strtolower(pathinfo((string)$normalized['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx'], true) || !is_file($tmpPath) || filesize($tmpPath) > 50 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Tệp đề cương không hợp lệ hoặc vượt quá 50MB.'];
        }
        return ['ok' => true, 'error' => null];
    }
}
