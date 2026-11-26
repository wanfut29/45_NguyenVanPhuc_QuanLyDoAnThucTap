<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

use DomainException;
use InvalidArgumentException;

/**
 * DefenseSession — Phiên bảo vệ đồ án tốt nghiệp của sinh viên (Aggregate Root).
 *
 * Đại diện cho 1 bản ghi trong bảng defenses và các thành viên tương ứng trong defense_council_members.
 *
 * THỰC THI CÁC BẤT BIẾN NGHIỆP VỤ MIỀN:
 * - INV-DEF-02: Giảng viên hướng dẫn tuyệt đối không được ngồi hội đồng của chính sinh viên mình.
 * - INV-DEF-03: Hội đồng phải có tối thiểu 3 thành viên và không trùng lặp vai trò.
 * - INV-DEF-05: Lịch bảo vệ chỉ có hiệu lực khi Trưởng khoa (Dean) ký số phê duyệt.
 */
class DefenseSession
{
    public const MINIMUM_COUNCIL_MEMBERS = 3;

    private ?int $id;
    private ?int $councilId;
    private int $registrationId;
    private string $defenseDate; // Y-m-d H:i:s
    private string $location;
    private DefenseStatus $status;
    private ?string $deletedAt;
    private DeanApprovalStatus $deanApprovalStatus;
    private ?string $deanSignatureToken;
    private ?string $approvedAt;
    private ?string $startTime;
    private ?string $endTime;

    /** @var CouncilMember[] */
    private array $members = [];

    public function __construct(
        ?int $id,
        ?int $councilId,
        int $registrationId,
        string $defenseDate,
        string $location,
        DefenseStatus $status = DefenseStatus::SCHEDULED,
        ?string $deletedAt = null,
        DeanApprovalStatus $deanApprovalStatus = DeanApprovalStatus::PENDING,
        ?string $deanSignatureToken = null,
        ?string $approvedAt = null,
        ?string $startTime = null,
        ?string $endTime = null,
        array $members = []
    ) {
        if ($registrationId <= 0) {
            throw new InvalidArgumentException("ID đăng ký không hợp lệ: {$registrationId}");
        }
        if (trim($location) === '') {
            throw new InvalidArgumentException("Địa điểm/phòng bảo vệ không được để trống.");
        }

        $this->id = $id;
        $this->councilId = $councilId;
        $this->registrationId = $registrationId;
        $this->defenseDate = $defenseDate;
        $this->location = $location;
        $this->status = $status;
        $this->deletedAt = $deletedAt;
        $this->deanApprovalStatus = $deanApprovalStatus;
        $this->deanSignatureToken = $deanSignatureToken;
        $this->approvedAt = $approvedAt;
        $this->startTime = $startTime;
        $this->endTime = $endTime;

        foreach ($members as $member) {
            $this->addMember($member);
        }
    }

    /**
     * Thêm thành viên hội đồng và kiểm tra ràng buộc không kiêm nhiệm (INV-DEF-03).
     */
    public function addMember(CouncilMember $member): void
    {
        foreach ($this->members as $existing) {
            if ($existing->getLecturerId() === $member->getLecturerId()) {
                throw new DomainException(
                    "Vi phạm quy chế INV-DEF-03: Giảng viên ID {$member->getLecturerId()} không thể kiêm nhiệm nhiều vai trò trong cùng một phiên bảo vệ."
                );
            }
        }

        if ($this->id !== null) {
            $member->setDefenseId($this->id);
        }
        $this->members[] = $member;
    }

    /**
     * Xác thực bất biến INV-DEF-02: Giảng viên hướng dẫn không được ngồi hội đồng của chính sinh viên mình.
     */
    public function assertSupervisorExcluded(int $supervisorId): void
    {
        if ($supervisorId <= 0) {
            return;
        }

        foreach ($this->members as $m) {
            if ($m->getLecturerId() === $supervisorId) {
                throw new DomainException(
                    "Vi phạm quy chế INV-DEF-02: Giảng viên hướng dẫn (ID {$supervisorId}) tuyệt đối không được phép tham gia Hội đồng bảo vệ của chính sinh viên mình."
                );
            }
        }
    }

    /**
     * Xác thực bất biến INV-DEF-03: Tối thiểu 3 thành viên hội đồng.
     */
    public function assertValidCouncilComposition(): void
    {
        if (count($this->members) < self::MINIMUM_COUNCIL_MEMBERS) {
            throw new DomainException(
                "Vi phạm quy chế INV-DEF-03: Hội đồng bảo vệ phải có tối thiểu " . self::MINIMUM_COUNCIL_MEMBERS . " thành viên (hiện có: " . count($this->members) . ")."
            );
        }
    }

    /**
     * Trưởng khoa (Dean) thực hiện ký số phê duyệt phiên bảo vệ (INV-DEF-05).
     */
    public function approveByDean(string $signatureToken): void
    {
        if ($this->deletedAt !== null || $this->status === DefenseStatus::CANCELLED) {
            throw new DomainException("Phiên bảo vệ đã được hủy.");
        }
        if ($this->status->isCompleted()) {
            throw new DomainException("Không thể phê duyệt phiên bảo vệ đã hoàn thành.");
        }
        if (trim($signatureToken) === '') {
            throw new DomainException("Mã chữ ký số phê duyệt của Trưởng khoa không thể để trống.");
        }

        $this->deanApprovalStatus = DeanApprovalStatus::APPROVED;
        $this->deanSignatureToken = $signatureToken;
        $this->approvedAt = date('Y-m-d H:i:s');
    }

    /**
     * Trưởng khoa (Dean) từ chối phê duyệt hội đồng bảo vệ.
     */
    public function rejectByDean(): void
    {
        if ($this->deletedAt !== null || $this->status === DefenseStatus::CANCELLED) {
            throw new DomainException("Phiên bảo vệ đã được hủy.");
        }
        if ($this->status->isCompleted()) {
            throw new DomainException("Không thể từ chối phiên bảo vệ đã hoàn thành.");
        }

        $this->deanApprovalStatus = DeanApprovalStatus::REJECTED;
        $this->deanSignatureToken = null;
        $this->approvedAt = null;
    }

    /**
     * Hoàn thành phiên bảo vệ.
     */
    public function complete(): void
    {
        if ($this->deletedAt !== null || $this->status === DefenseStatus::CANCELLED) {
            throw new DomainException("Không thể hoàn thành phiên bảo vệ đã bị hủy.");
        }
        if (!$this->deanApprovalStatus->isApproved()) {
            throw new DomainException("Không thể hoàn thành phiên bảo vệ chưa được Trưởng khoa ký duyệt chính thức.");
        }
        $this->status = DefenseStatus::COMPLETED;
    }

    /**
     * Kiểm tra phiên bảo vệ có thể bị thay thế khi lập lịch lại hay không (chỉ khi đã bị Trưởng khoa từ chối).
     */
    public function canBeSuperseded(): bool
    {
        return $this->deletedAt === null
            && !$this->status->isCancelled()
            && !$this->status->isCompleted()
            && $this->deanApprovalStatus->isRejected();
    }

    /**
     * Đánh dấu hủy phiên bảo vệ bị từ chối để nhường chỗ cho phiên lập lịch mới.
     */
    public function supersede(): void
    {
        if (!$this->canBeSuperseded()) {
            throw new DomainException("Chỉ có thể thay thế phiên bảo vệ đã bị Trưởng khoa từ chối và chưa hoàn thành/hủy.");
        }
        $this->status = DefenseStatus::CANCELLED;
        $this->deletedAt = date('Y-m-d H:i:s');
    }

    /**
     * Hủy phiên bảo vệ.
     */
    public function cancel(): void
    {
        if ($this->status->isCompleted()) {
            throw new DomainException("Không thể hủy phiên bảo vệ đã hoàn thành.");
        }
        if ($this->deanApprovalStatus->isApproved()) {
            throw new DomainException("Không thể hủy phiên bảo vệ đã được Trưởng khoa phê duyệt.");
        }
        if ($this->deletedAt !== null || $this->status === DefenseStatus::CANCELLED) {
            throw new DomainException("Phiên bảo vệ đã được hủy trước đó.");
        }
        $this->status = DefenseStatus::CANCELLED;
        $this->deletedAt = date('Y-m-d H:i:s');
    }

    // Getters & Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
        foreach ($this->members as $member) {
            $member->setDefenseId($id);
        }
    }

    public function getCouncilId(): ?int
    {
        return $this->councilId;
    }

    public function setCouncilId(?int $councilId): void
    {
        $this->councilId = $councilId;
    }

    public function getRegistrationId(): int
    {
        return $this->registrationId;
    }

    public function getDefenseDate(): string
    {
        return $this->defenseDate;
    }

    public function setDefenseDate(string $defenseDate): void
    {
        $this->defenseDate = $defenseDate;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function setLocation(string $location): void
    {
        $this->location = $location;
    }

    public function getStatus(): DefenseStatus
    {
        return $this->status;
    }

    public function getDeletedAt(): ?string
    {
        return $this->deletedAt;
    }

    public function getDeanApprovalStatus(): DeanApprovalStatus
    {
        return $this->deanApprovalStatus;
    }

    public function getDeanSignatureToken(): ?string
    {
        return $this->deanSignatureToken;
    }

    public function getApprovedAt(): ?string
    {
        return $this->approvedAt;
    }

    public function getStartTime(): ?string
    {
        return $this->startTime;
    }

    public function getEndTime(): ?string
    {
        return $this->endTime;
    }

    /**
     * @return CouncilMember[]
     */
    public function getMembers(): array
    {
        return $this->members;
    }

    /**
     * Thay thế toàn bộ thành viên hội đồng.
     *
     * @param CouncilMember[] $members
     */
    public function setMembers(array $members): void
    {
        $this->members = [];
        foreach ($members as $member) {
            $this->addMember($member);
        }
    }
}
