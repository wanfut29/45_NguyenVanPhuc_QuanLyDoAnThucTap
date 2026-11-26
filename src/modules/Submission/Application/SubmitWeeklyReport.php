<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use Exception;
use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\WeeklyReport;
use SmartThesis\Modules\Submission\Domain\WeeklyReportRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\WeeklyReportStatus;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Shared\Domain\StoragePortInterface;

/**
 * SubmitWeeklyReport — Use Case: Sinh viên nộp hoặc cập nhật báo cáo tiến độ tuần (1 đến 15).
 *
 * TUÂN THỦ CÁC BẤT BIẾN NGHIỆP VỤ:
 * - INV-SUB-01: Chỉ sinh viên có hồ sơ đăng ký hợp lệ và ở trạng thái 'approved' mới được nộp.
 * - IDOR Protection: Sinh viên chỉ được nộp báo cáo cho chính hồ sơ của mình.
 * - Idempotency: Nếu sinh viên nộp lại trong cùng một tuần, hệ thống cập nhật bản ghi cũ thay vì tạo trùng lặp.
 * - Tuần nộp phải nằm trong khoảng từ 1 đến 15.
 */
class SubmitWeeklyReport
{
    private WeeklyReportRepositoryInterface $reportRepo;
    private StoragePortInterface $storage;
    private SubmissionTransactionInterface $db;
    private RegistrationGatewayInterface $registrationGateway;

    public function __construct(
        WeeklyReportRepositoryInterface $reportRepo,
        StoragePortInterface $storage,
        SubmissionTransactionInterface $db,
        RegistrationGatewayInterface $registrationGateway
    ) {
        $this->reportRepo = $reportRepo;
        $this->storage    = $storage;
        $this->db         = $db;
        $this->registrationGateway = $registrationGateway;
    }

    /**
     * @param int        $studentId       ID sinh viên thực hiện (Tác nhân)
     * @param int        $registrationId  ID hồ sơ đăng ký đề tài
     * @param int        $weekNumber      Số tuần báo cáo (1 đến 15)
     * @param string     $reportPaper     Báo cáo tài liệu / bài viết
     * @param string     $reportProduct   Báo cáo sản phẩm / tiến độ code
     * @param array|null $fileData        Thông tin tệp đính kèm (nếu có)
     */
    public function execute(
        int $studentId,
        int $registrationId,
        int $weekNumber,
        string $reportPaper,
        string $reportProduct,
        ?array $fileData = null
    ): Result {
        if ($studentId <= 0 || $registrationId <= 0) {
            return Result::failure("Mã sinh viên hoặc mã đăng ký không hợp lệ.");
        }

        if ($weekNumber < 1 || $weekNumber > 15) {
            return Result::failure("Số tuần báo cáo không hợp lệ: {$weekNumber}. Phải từ 1 đến 15.");
        }

        // 1. Kiểm tra quyền sở hữu hồ sơ và trạng thái đăng ký (Cross-Module Contract & IDOR Protection)
        $registration = $this->registrationGateway->getRegistrationById($registrationId);
        if (!$registration) {
            return Result::failure("Không tìm thấy hồ sơ đăng ký đề tài.");
        }

        if ($registration->getStudentId() !== $studentId) {
            return Result::failure("Hành vi bị từ chối: Bạn không sở hữu hồ sơ đăng ký này (IDOR Protection).");
        }

        if (!$registration->isEligibleForActiveSubmissionWork()) {
            return Result::failure("Hồ sơ đăng ký chưa được phê duyệt chính thức. Không thể nộp báo cáo tuần (INV-SUB-01).");
        }
        if ($registration->isFinalized()) {
            return Result::failure("Hồ sơ đã hoàn tất hoặc chốt điểm; không thể nộp hoặc cập nhật báo cáo tuần.");
        }
        $deadlineError = $this->registrationGateway->checkSubmissionDeadline($registrationId, 'weekly_report', $registration->getTopicType(), $registration->getSectionId());
        if ($deadlineError !== null) {
            return Result::failure($deadlineError, 'DEADLINE_EXCEEDED');
        }

        // 2. Xử lý tệp đính kèm nếu có
        $filePath = null;
        if (!empty($fileData['tmp_name'])) {
            $fileName = $fileData['name'] ?? 'report_file';
            $tmpPath = (string)$fileData['tmp_name'];

            if (!class_exists(\UploadSecurityValidator::class, false)) {
                $validatorFile = dirname(__DIR__, 3) . '/services/UploadSecurityValidator.php';
                if (is_file($validatorFile)) {
                    require_once $validatorFile;
                }
            }
            if (class_exists(\UploadSecurityValidator::class)) {
                $normalizedFile = array_key_exists('error', $fileData)
                    ? $fileData
                    : ($fileData + ['error' => UPLOAD_ERR_OK]);
                $validation = \UploadSecurityValidator::validateFile(
                    $normalizedFile,
                    ['pdf', 'doc', 'docx', 'zip', 'rar'],
                    [
                        'application/pdf',
                        'application/x-pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/zip',
                        'application/x-zip-compressed',
                        'application/x-rar-compressed',
                        'application/vnd.rar',
                        'application/x-rar',
                        'application/CDFV2',
                        'application/octet-stream',
                    ],
                    50 * 1024 * 1024
                );
                if (empty($validation['ok'])) {
                    return Result::failure((string)($validation['error'] ?? 'Tệp báo cáo tuần không hợp lệ.'));
                }
            } else {
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedExts = ['pdf', 'doc', 'docx', 'zip', 'rar'];
                if (!in_array($ext, $allowedExts, true)) {
                    return Result::failure("Định dạng tệp không được hỗ trợ. Chỉ chấp nhận: " . implode(', ', $allowedExts));
                }
                if (!is_file($tmpPath) || filesize($tmpPath) > 50 * 1024 * 1024) {
                    return Result::failure("Dung lượng tệp báo cáo không được vượt quá 50MB.");
                }
            }

            try {
                $safeFileName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $fileName);
                $storageRelPath = "reports/W{$weekNumber}_SV{$studentId}_" . bin2hex(random_bytes(16)) . "_{$safeFileName}";
                if (method_exists($this->storage, 'storeFromPath')) {
                    $filePath = $this->storage->storeFromPath($storageRelPath, $tmpPath);
                } else {
                    $fileContent = file_get_contents($tmpPath);
                    if ($fileContent === false) {
                        return Result::failure("Không thể đọc nội dung tệp báo cáo.");
                    }
                    $filePath = $this->storage->store($storageRelPath, $fileContent);
                }
            } catch (\Throwable $e) {
                return Result::failure("Lỗi khi lưu trữ tệp báo cáo: " . $e->getMessage());
            }
        }

        // 3. Kiểm tra tính Idempotency: Đã có báo cáo cho tuần này chưa?

        try {
            $this->db->beginTransaction();
            $this->db->lockRegistration($registrationId);
            $fresh = $this->registrationGateway->getRegistrationById($registrationId);
            if (!$fresh || !$fresh->isEligibleForActiveSubmissionWork() || $fresh->isFinalized() || $fresh->getStudentId() !== $studentId) throw new \DomainException('Registration changed.');
            $existingReport = $this->reportRepo->findByRegistrationAndWeek($registrationId, $weekNumber);
            if ($existingReport) {
                // Giữ nguyên file cũ nếu lần nộp này không đính kèm file mới
                $finalFilePath = ($filePath !== null) ? $filePath : $existingReport->getFilePath();
                $existingReport->updateContent($reportPaper, $reportProduct, $finalFilePath);
                $this->reportRepo->save($existingReport);
                $reportId = $existingReport->getId();
            } else {
                $newReport = WeeklyReport::create(
                    $registrationId,
                    $weekNumber,
                    $reportPaper,
                    $reportProduct,
                    $filePath
                );
                $reportId = $this->reportRepo->save($newReport);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            try {
                if ($filePath !== null && !$this->storage->delete($filePath)) error_log('[Submission cleanup] uploaded artifact deletion failed');
            } catch (\Throwable $cleanupError) { error_log('[Submission cleanup] ' . $cleanupError->getMessage()); }

            return Result::failure("Lỗi CSDL khi nộp báo cáo tuần: " . $e->getMessage());
        }

        // 4. Thông báo cho Giảng viên hướng dẫn
        if (class_exists('\NotificationService')) {
            $actionWord = $existingReport ? 'cập nhật' : 'nộp';
            \NotificationService::send(
                $registration->getLecturerId(),
                'info',
                "Báo cáo tiến độ Tuần {$weekNumber}",
                "Sinh viên vừa {$actionWord} báo cáo tiến độ Tuần {$weekNumber}.",
                'lecturer/submissions.php',
                true
            );
        }

        return Result::success([
            'report_id'       => $reportId,
            'registration_id' => $registrationId,
            'week_number'     => $weekNumber,
            'status'          => WeeklyReportStatus::PENDING,
            'is_update'       => ($existingReport !== null),
            'message'         => "Đã nộp báo cáo Tuần {$weekNumber} thành công!"
        ]);
    }
}
