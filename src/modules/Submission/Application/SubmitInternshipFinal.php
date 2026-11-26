<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use SmartThesis\Modules\Submission\Domain\ArchiveValidatorInterface;
use SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Domain\StoragePortInterface;

/**
 * SubmitInternshipFinal — Use Case: Sinh viên nộp báo cáo thực tập tốt nghiệp cuối kỳ (File nén ZIP).
 *
 * TUÂN THỦ CÁC BẤT BIẾN:
 * - Hỗ trợ cả hai luồng: B2B (enterprise_internships) và Internal (registrations).
 * - Giới hạn tệp nén 50 MiB, chống path traversal và Zip Bomb / symlinks.
 * - Lưu trữ tệp an toàn qua StoragePortInterface với cơ chế bồi hoàn (compensation delete).
 * - Giao dịch nguyên tử: ghi submissions, chứng thực TSA, quét tương đồng mã nguồn, cập nhật trạng thái.
 */
class SubmitInternshipFinal
{
    private const MAX_FILE_SIZE = 50 * 1024 * 1024; // 50 MiB

    public function __construct(
        private readonly SubmissionRepositoryInterface $submissionRepo,
        private readonly IntegrityScannerInterface $integrityScanner,
        private readonly StoragePortInterface $storage,
        private readonly SubmissionTransactionInterface $db,
        private readonly ArchiveValidatorInterface $archiveValidator,
        private readonly ?\SmartThesis\Modules\Submission\Domain\InternshipSubmissionAuthorizationInterface $authorization = null
    ) {
    }

    /**
     * @param int         $studentId      ID của sinh viên thực hiện
     * @param int|null    $internshipId   ID của enterprise_internships (nếu là B2B)
     * @param int|null    $registrationId ID của registrations (nếu là Internal)
     * @param array       $fileData       Dữ liệu tệp từ $_FILES['final_zip']
     * @param string      $note           Ghi chú từ sinh viên
     */
    public function execute(
        int $studentId,
        ?int $internshipId,
        ?int $registrationId,
        array $fileData,
        string $note = ''
    ): Result {
        if ($studentId <= 0 || ($internshipId === null && $registrationId === null)) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        try {
            if ($this->authorization===null) throw new \DomainException('SUBMISSION_AUTHORIZATION_UNAVAILABLE');
            $this->authorization->assertCanSubmit($studentId,$internshipId,$registrationId);
        } catch (\Throwable $e) {return Result::failure('Không có quyền nộp báo cáo hoặc hồ sơ đã khóa.');}

        if (empty($fileData['tmp_name']) || !file_exists($fileData['tmp_name'])) {
            return Result::failure('Tệp báo cáo không hợp lệ hoặc chưa được chọn.');
        }

        $fileTmp = $fileData['tmp_name'];
        $fileName = $fileData['name'] ?? 'internship_final.zip';
        $fileSize = (int)($fileData['size'] ?? 0);

        if ($fileSize > self::MAX_FILE_SIZE) {
            return Result::failure('Dung lượng tệp vượt quá giới hạn 50 MiB cho phép.');
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if ($ext !== 'zip') {
            return Result::failure('Vui lòng nộp hồ sơ thực tập dưới dạng tệp nén .ZIP (Bao gồm Báo cáo PDF và Sản phẩm)');
        }

        // Kiểm tra an toàn cấu trúc ZIP (chống symlinks, directory traversal, Zip Bomb)
        $validation = $this->archiveValidator->validateInternship($fileTmp);
        if ($validation->isFailure()) {
            return $validation;
        }

        // Tên tệp an toàn và chống path traversal
        $safeBase = basename($fileName);
        $safeName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $safeBase);
        $prefix = $internshipId !== null ? "b2b_{$internshipId}" : "reg_{$registrationId}";
        $storagePath = "submissions/internship_{$prefix}_" . bin2hex(random_bytes(16)) . "_{$safeName}";

        // Lưu trữ tệp với cơ chế bồi hoàn
        $storedPointer = null;
        try {
            $content = file_get_contents($fileTmp);
            if ($content === false) {
                return Result::failure('Không thể đọc nội dung tệp báo cáo.');
            }
            $storedPointer = $this->storage->store($storagePath, $content);
        } catch (\Throwable $e) {
            return Result::failure('Lỗi khi lưu trữ tệp báo cáo: ' . $e->getMessage());
        }

        // Giao dịch CSDL nguyên tử
        try {
            $this->db->beginTransaction();
            $this->authorization->assertCanSubmit($studentId,$internshipId,$registrationId,true);

            $submissionId = $this->submissionRepo->saveInternshipSubmission(
                $internshipId,
                $registrationId,
                $storedPointer,
                $safeBase,
                $note
            );

            // TSA Notarization
            $notarizeResult = $this->integrityScanner->notarizeSubmission($submissionId, $fileTmp);
            if ($notarizeResult->isFailure()) {
                throw new \RuntimeException($notarizeResult->getMessage());
            }

            // Quét độ tương đồng mã nguồn (không bắt buộc source code cho hồ sơ thực tập chỉ có PDF)
            $scanResult = $this->integrityScanner->scanCodeSimilarity($submissionId, $fileTmp, false);
            if ($scanResult->isFailure()) {
                throw new \RuntimeException($scanResult->getMessage());
            }

            // Cập nhật trạng thái hoàn thành đợt thực tập
            $this->submissionRepo->updateInternshipStatus($internshipId, $registrationId);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            if ($storedPointer !== null) {
                try {
                    $this->storage->delete($storedPointer);
                } catch (\Throwable $cleanupError) {
                    error_log('[InternshipSubmission cleanup] ' . $cleanupError->getMessage());
                }
            }
            return Result::failure('Lỗi khi xử lý nộp báo cáo thực tập: ' . $e->getMessage());
        }

        // Ghi Audit Log nếu có dịch vụ
        if (class_exists('\AuditService')) {
            \AuditService::log('INTERNSHIP_SUBMISSION', 'submissions', $submissionId, null, [
                'target_id' => $internshipId ?? $registrationId,
                'is_b2b'    => $internshipId !== null,
                'file_name' => $safeBase,
            ]);
        }

        return Result::success([
            'submission_id' => $submissionId,
            'file_path'     => $storedPointer,
            'message'       => 'Báo cáo thực tập của bạn đã được nộp thành công và đang chờ xác thực.',
        ]);
    }
}
