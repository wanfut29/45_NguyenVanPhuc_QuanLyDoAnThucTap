<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use Exception;
use SmartThesis\Modules\Submission\Domain\FinalSubmission;
use SmartThesis\Modules\Submission\Domain\FinalSubmissionStatus;
use SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface;
use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Shared\Domain\StoragePortInterface;

/**
 * SubmitFinalThesis — Use Case: Sinh viên nộp sản phẩm đồ án tốt nghiệp cuối kỳ (File nén ZIP).
 *
 * TUÂN THỦ CÁC BẤT BIẾN NGHIỆP VỤ:
 * - INV-SUB-01: Hồ sơ đăng ký đề tài phải ở trạng thái 'approved'.
 * - INV-SUB-03: Đề cương nghiên cứu bắt buộc phải được phê duyệt trước ('approved').
 * - INV-SUB-04: Tệp nộp bắt buộc là .ZIP, phải chứa ít nhất một tệp báo cáo (.pdf) và mã nguồn sản phẩm.
 * - INV-SUB-05: Tự động chạy quy trình chứng thực bản quyền và quét tương đồng mã nguồn.
 * - IDOR Protection: Sinh viên chỉ được nộp cho chính hồ sơ của mình.
 * - Transaction Integrity: Toàn bộ quá trình ghi CSDL (submissions, copyright, fingerprints) diễn ra trong một giao dịch nguyên tử.
 */
class SubmitFinalThesis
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
        private \SmartThesis\Modules\Submission\Domain\ArchiveValidatorInterface $archiveValidator,
        private readonly RegistrationGatewayInterface $registrationGateway
    ) {
        $this->submissionRepo   = $submissionRepo;
        $this->integrityScanner = $integrityScanner;
        $this->storage          = $storage;
        $this->db               = $db;
    }

    /**
     * @param int         $studentId       ID của sinh viên thực hiện (Tác nhân)
     * @param int         $registrationId  ID của hồ sơ đăng ký đề tài
     * @param array       $zipFileData     Thông tin tệp tải lên từ $_FILES
     * @param string|null $note            Ghi chú từ sinh viên
     */
    public function execute(
        int $studentId,
        int $registrationId,
        array $zipFileData,
        ?string $note = null
    ): Result {
        if ($studentId <= 0 || $registrationId <= 0) {
            return Result::failure("Mã sinh viên hoặc mã đăng ký không hợp lệ.");
        }

        // 1. Kiểm tra hồ sơ đăng ký và quyền sở hữu (IDOR Protection & INV-SUB-01)
        $registration = $this->registrationGateway->getRegistrationById($registrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy hồ sơ đăng ký đề tài.");
        }

        if ($registration->getStudentId() !== $studentId) {
            return Result::failure("Hành vi bị từ chối: Bạn không sở hữu hồ sơ đăng ký này (IDOR Protection).");
        }

        if ($registration->isFinalized()) {
            return Result::failure("Hồ sơ đã hoàn tất hoặc chốt điểm; không thể nộp sản phẩm cuối kỳ.");
        }
        if (!$registration->isEligibleForActiveSubmissionWork()) {
            return Result::failure("Hồ sơ đăng ký chưa được phê duyệt chính thức (INV-SUB-01).");
        }
        $deadlineError = $this->registrationGateway->checkSubmissionDeadline($registrationId, 'final_thesis', $registration->getTopicType(), $registration->getSectionId());
        if ($deadlineError !== null) {
            return Result::failure($deadlineError, 'DEADLINE_EXCEEDED');
        }

        // 2. INV-SUB-03: Kiểm tra điều kiện tiên quyết — Đề cương phải được duyệt (khi bắt buộc)
        if ($registration->requiresOutline()) {
            $outline = $this->submissionRepo->findOutlineByRegistrationId($registrationId);
            if (!$outline || !$outline->isApproved()) {
                return Result::failure("Bạn cần được Giảng viên phê duyệt Đề cương trước khi nộp Đồ án cuối kỳ (INV-SUB-03).");
            }
        }

        // 3. Kiểm tra định dạng tệp ZIP
        if (empty($zipFileData['tmp_name']) || !file_exists($zipFileData['tmp_name'])) {
            return Result::failure("Tệp đồ án không hợp lệ hoặc chưa được chọn.");
        }

        $fileName = $zipFileData['name'] ?? 'final_project.zip';
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if ($ext !== 'zip') {
            return Result::failure("Vui lòng nộp sản phẩm phần mềm (source code) dưới dạng tệp nén .ZIP");
        }

        $tmpPath = $zipFileData['tmp_name'];

        // 4. INV-SUB-04: Xác thực cấu trúc tệp ZIP (Báo cáo PDF + Mã nguồn)
        $validation = $this->archiveValidator->validate($tmpPath);
        if ($validation->isFailure()) return $validation;

        // 5. Lưu trữ tệp ZIP thông qua StorageInterface
        try {
            $fileContent = file_get_contents($tmpPath);
            if ($fileContent === false) {
                return Result::failure("Không thể đọc nội dung tệp ZIP.");
            }

            $safeFileName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $fileName);
            $storageRelPath = "submissions/final_reg_{$registrationId}_" . bin2hex(random_bytes(16)) . "_{$safeFileName}";
            $storedPointer = $this->storage->store($storageRelPath, $fileContent);
        } catch (\Throwable $e) {
            return Result::failure("Lỗi khi lưu trữ tệp sản phẩm đồ án: " . $e->getMessage());
        }

        // 6. Giao dịch nguyên tử nhiều bảng (Transaction Boundary)
        try {
            $this->db->beginTransaction();
            $this->db->lockRegistration($registrationId);
            $freshRegistration = $this->registrationGateway->getRegistrationById($registrationId);
            if (!$freshRegistration || $freshRegistration->isFinalized() || !$freshRegistration->isEligibleForActiveSubmissionWork() ||
                $freshRegistration->getStudentId() !== $studentId) throw new \DomainException('Registration state or actor relationship changed.');

            if ($freshRegistration->requiresOutline()) {
                $currentOutline = $this->submissionRepo->findOutlineByRegistrationId($registrationId);
                if (!$currentOutline || !$currentOutline->isApproved()) throw new \DomainException('Outline no longer approved.');
            }
            $latest = $this->submissionRepo->findLatestFinalSubmissionByRegistrationId($registrationId);
            if ($latest && $latest->isApproved()) throw new \DomainException('Final submission already approved.');
            if ($latest && $latest->getStatus()->isPending() && $latest->getCopyrightHash() === hash_file('sha256', $tmpPath)) {
                $this->db->commit();
                try { if (!$this->storage->delete($storedPointer)) error_log('[Submission cleanup] retry artifact deletion failed'); }
                catch (\Throwable $e) { error_log('[Submission cleanup] ' . $e->getMessage()); }
                return Result::success(['submission_id'=>$latest->getId(), 'message'=>'Bản nộp này đã được ghi nhận.', 'is_retry'=>true]);
            }
            // A. Khởi tạo và lưu FinalSubmission
            $submission = FinalSubmission::createSubmitted(
                $registrationId,
                $storedPointer,
                $fileName,
                $note
            );
            $submissionId = $this->submissionRepo->saveFinalSubmission($submission);

            // B. Chứng thực bản quyền số (TSA Notarization)
            $notarizeResult = $this->integrityScanner->notarizeSubmission($submissionId, $tmpPath);
            if ($notarizeResult->isFailure()) throw new \RuntimeException($notarizeResult->getMessage());
            $notarizeData = $notarizeResult->getData();
            $copyrightHash = $notarizeData['hash'] ?? hash_file('sha256', $tmpPath);
            $signature = $notarizeData['signature'] ?? null;

            // C. Quét tương đồng mã nguồn (AST Winnowing)
            $scanResult = $this->integrityScanner->scanCodeSimilarity($submissionId, $tmpPath);
            if ($scanResult->isFailure()) throw new \RuntimeException($scanResult->getMessage());
            $codeAssessment = $scanResult->getData()['assessment'];

            // D. Gắn thông tin liêm chính vào thực thể FinalSubmission và cập nhật
            $submission->attachIntegrity(
                $copyrightHash,
                $signature,
                $codeAssessment->getScore(),
                $codeAssessment->getStatus(),
                $codeAssessment->getReport()
            );

            // Cập nhật CSDL
            $this->submissionRepo->saveFinalIntegrity($submission);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            try {
                if ($storedPointer !== null && !$this->storage->delete($storedPointer)) error_log('[Submission cleanup] uploaded artifact deletion failed');
            } catch (\Throwable $cleanupError) { error_log('[Submission cleanup] ' . $cleanupError->getMessage()); }

            return Result::failure("Lỗi CSDL khi nộp sản phẩm đồ án (Giao dịch đã được rollback): " . $e->getMessage());
        }

        // 7. Ghi Audit Log & Gửi thông báo cho Giảng viên
        if (class_exists('\AuditService')) {
            \AuditService::log('FINAL_SUBMISSION', 'submissions', $submissionId, null, [
                'registration_id' => $registrationId,
                'file_name'       => $fileName,
                'file_path'       => $storedPointer,
                'copyright_hash'  => $copyrightHash,
                'similarity'      => $codeAssessment->getScore(),
            ]);
        }

        if (class_exists('\NotificationService')) {
            \NotificationService::send(
                $registration->getLecturerId(),
                'success',
                'Sinh viên nộp Đồ án cuối kỳ',
                "Sinh viên đã nộp sản phẩm đồ án cuối kỳ và đang chờ bạn phê duyệt.",
                'lecturer/students.php',
                true
            );
        }

        return Result::success([
            'submission_id'   => $submissionId,
            'registration_id' => $registrationId,
            'file_path'       => $storedPointer,
            'status'          => FinalSubmissionStatus::SUBMITTED,
            'similarity'      => $codeAssessment->getScore(),
            'message'         => 'Đồ án của bạn đã được nộp thành công! Hệ thống đã ghi nhận bản quyền và kiểm tra tính liêm chính.'
        ]);
    }
}
