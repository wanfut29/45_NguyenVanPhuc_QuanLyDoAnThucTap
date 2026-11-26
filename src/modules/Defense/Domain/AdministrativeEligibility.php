<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

use DomainException;
use InvalidArgumentException;

/**
 * AdministrativeEligibility — Cổng thẩm định điều kiện bảo vệ đồ án tốt nghiệp về mặt hành chính (Administrative Eligibility Gate).
 *
 * Thực thi bất biến INV-DEF-01:
 * Cờ eligible_for_defense = 1 CHỈ ĐƯỢC PHÉP BẬT khi và chỉ khi thỏa mãn đồng thời:
 * 1. Bản nộp cuối kỳ đã được GVHD phê duyệt chuyên môn (final_submission_status = 'approved' từ Submission Module).
 * 2. Bản mềm đồ án đã được giáo vụ xác nhận hợp lệ (final_soft_copy_status = 'verified').
 * 3. Sinh viên đã nộp đủ tối thiểu số lượng bản in đóng quyển quy định (mặc định: 2 cuốn theo quy định hành chính kế thừa).
 */
class AdministrativeEligibility
{
    /**
     * Số lượng bản in đóng quyển tối thiểu quy định theo quy tắc học vụ hiện hành (LOW-03: Legacy Business Rule).
     */
    public const REQUIRED_HARD_COPY_MINIMUM = 2;
    public const MIN_HARD_COPIES = self::REQUIRED_HARD_COPY_MINIMUM;

    private int $registrationId;
    private AdministrativeSoftCopyStatus $softCopyStatus;
    private int $hardCopyCount;
    private bool $eligibleForDefense;
    private SecretaryReviewStatus $secretaryReviewStatus;
    private ?string $resolutionFile;
    private ?int $studentId;

    public function __construct(
        int $registrationId,
        AdministrativeSoftCopyStatus $softCopyStatus,
        int $hardCopyCount,
        bool $eligibleForDefense,
        SecretaryReviewStatus $secretaryReviewStatus,
        ?string $resolutionFile = null,
        ?int $studentId = null
    ) {
        if ($registrationId <= 0) {
            throw new InvalidArgumentException("ID đăng ký không hợp lệ: {$registrationId}");
        }
        if ($hardCopyCount < 0) {
            throw new InvalidArgumentException("Số lượng bản in không thể âm: {$hardCopyCount}");
        }

        $this->registrationId = $registrationId;
        $this->softCopyStatus = $softCopyStatus;
        $this->hardCopyCount = $hardCopyCount;
        $this->eligibleForDefense = $eligibleForDefense;
        $this->secretaryReviewStatus = $secretaryReviewStatus;
        $this->resolutionFile = $resolutionFile;
        $this->studentId = $studentId;
    }

    public static function createDefault(int $registrationId, ?int $studentId = null): self
    {
        return new self(
            $registrationId,
            AdministrativeSoftCopyStatus::PENDING,
            0,
            false,
            SecretaryReviewStatus::PENDING,
            null,
            $studentId
        );
    }

    /**
     * Kiểm tra xem các tiêu chí hành chính và chuyên môn có thỏa mãn INV-DEF-01 hay không.
     */
    public function satisfiesEligibilityCriteria(bool $isFinalSubmissionApproved): bool
    {
        return $isFinalSubmissionApproved
            && $this->softCopyStatus->isVerified()
            && $this->hardCopyCount >= self::MIN_HARD_COPIES;
    }

    /**
     * Nâng cấp trạng thái hồ sơ lên Đủ điều kiện bảo vệ (INV-DEF-01).
     *
     * @param bool $isFinalSubmissionApproved Kết quả tra cứu từ SubmissionBridge
     * @throws DomainException Nếu không thỏa mãn đầy đủ 3 điều kiện tiên quyết
     */
    public function elevate(bool $isFinalSubmissionApproved): void
    {
        if (!$isFinalSubmissionApproved) {
            throw new DomainException("Hồ sơ chưa hoàn thành chuyên môn: Bản nộp cuối kỳ chưa được GVHD phê duyệt.");
        }
        if (!$this->softCopyStatus->isVerified()) {
            throw new DomainException("Bản mềm đồ án chưa được Giáo vụ xác nhận hợp lệ.");
        }
        if ($this->hardCopyCount < self::MIN_HARD_COPIES) {
            throw new DomainException(
                "Số lượng bản in đóng quyển chưa đủ tối thiểu " . self::MIN_HARD_COPIES . " cuốn (hiện có: {$this->hardCopyCount})."
            );
        }

        $this->eligibleForDefense = true;
        $this->secretaryReviewStatus = SecretaryReviewStatus::APPROVED;
    }

    /**
     * Hạ cấp trạng thái nếu bất kỳ điều kiện nào bị hủy hoặc không còn đáp ứng.
     */
    public function demote(): void
    {
        $this->eligibleForDefense = false;
        $this->secretaryReviewStatus = SecretaryReviewStatus::PENDING;
    }

    /**
     * Cập nhật trạng thái bản mềm và tự động đồng bộ cờ điều kiện.
     */
    public function updateSoftCopyStatus(AdministrativeSoftCopyStatus $newStatus, bool $isFinalSubmissionApproved): void
    {
        $this->softCopyStatus = $newStatus;
        $this->syncEligibility($isFinalSubmissionApproved);
    }

    /**
     * Cập nhật số lượng bản cứng và tự động đồng bộ cờ điều kiện.
     */
    public function updateHardCopyCount(int $newCount, bool $isFinalSubmissionApproved): void
    {
        if ($newCount < 0) {
            throw new InvalidArgumentException("Số lượng bản in không thể âm: {$newCount}");
        }
        $this->hardCopyCount = $newCount;
        $this->syncEligibility($isFinalSubmissionApproved);
    }

    /**
     * Đồng bộ cờ eligible_for_defense và secretary_review_status dựa trên trạng thái hiện hành.
     */
    public function syncEligibility(bool $isFinalSubmissionApproved): void
    {
        if ($this->satisfiesEligibilityCriteria($isFinalSubmissionApproved)) {
            $this->eligibleForDefense = true;
            $this->secretaryReviewStatus = SecretaryReviewStatus::APPROVED;
        } else {
            $this->eligibleForDefense = false;
            $this->secretaryReviewStatus = SecretaryReviewStatus::PENDING;
        }
    }

    public function setResolutionFile(?string $file): void
    {
        $this->resolutionFile = $file;
    }

    // Getters
    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getSoftCopyStatus(): AdministrativeSoftCopyStatus
    {
        return $this->softCopyStatus;
    }

    public function getHardCopyCount(): int
    {
        return $this->hardCopyCount;
    }

    public function isEligibleForDefense(): bool
    {
        return $this->eligibleForDefense;
    }

    public function getSecretaryReviewStatus(): SecretaryReviewStatus
    {
        return $this->secretaryReviewStatus;
    }

    public function getResolutionFile(): ?string
    {
        return $this->resolutionFile;
    }

    public function getStudentId(): ?int
    {
        return $this->studentId;
    }
}
