<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use DomainException;
use InvalidArgumentException;

/**
 * PostDefenseRevision — Thực thể theo dõi quá trình chỉnh sửa và nghiệm thu khóa luận hậu bảo vệ (INV-EVA-05).
 *
 * CSDL: `registrations.post_defense_status`, `registrations.post_defense_file`
 */
class PostDefenseRevision
{
    private int $registrationId;
    private ?string $filePath;
    private PostDefenseStatus $status;

    public function __construct(
        int $registrationId,
        ?string $filePath = null,
        ?PostDefenseStatus $status = null
    ) {
        if ($registrationId <= 0) {
            throw new InvalidArgumentException("Registration ID phải là số nguyên dương hợp lệ.");
        }

        $this->registrationId = $registrationId;
        $this->filePath = $filePath !== null ? trim($filePath) : null;
        $this->status = $status ?? new PostDefenseStatus(PostDefenseStatus::NOT_REQUIRED);
    }

    /**
     * Sinh viên nộp bản chỉnh sửa sau bảo vệ.
     */
    public function submitRevision(string $filePath): void
    {
        $target = new PostDefenseStatus(PostDefenseStatus::SUBMITTED);
        if (!$this->status->canTransitionTo($target)) {
            throw new DomainException(
                "Không thể nộp bản chỉnh sửa khi trạng thái hiện tại là '{$this->status->getValue()}'."
            );
        }

        $trimmedPath = trim($filePath);
        if ($trimmedPath === '') {
            throw new InvalidArgumentException("Đường dẫn tệp chỉnh sửa không được để trống.");
        }

        $this->filePath = $trimmedPath;
        $this->status = $target;
    }

    /**
     * Giáo vụ / Thư ký thẩm định đạt bản chỉnh sửa (INV-EVA-05).
     */
    public function verify(): void
    {
        $target = new PostDefenseStatus(PostDefenseStatus::VERIFIED);
        if (!$this->status->canTransitionTo($target)) {
            throw new DomainException(
                "Chỉ có thể xác nhận bản chỉnh sửa khi sinh viên đã nộp (trạng thái 'submitted'). " .
                "Hiện tại: '{$this->status->getValue()}'."
            );
        }

        if (empty($this->filePath)) {
            throw new DomainException("Không thể thẩm định khi chưa có tệp khóa luận chỉnh sửa.");
        }

        $this->status = $target;
    }

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function getStatus(): PostDefenseStatus
    {
        return $this->status;
    }

    public function isVerified(): bool
    {
        return $this->status->isVerified();
    }

    public function toArray(): array
    {
        return [
            'registration_id' => $this->registrationId,
            'post_defense_file' => $this->filePath,
            'post_defense_status' => $this->status->getValue(),
        ];
    }
}
