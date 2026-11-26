<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

use InvalidArgumentException;

/**
 * DefenseCouncil — Hội đồng bảo vệ đồ án (nhóm phiên bảo vệ theo ca/ngày/phòng).
 *
 * Đại diện cho 1 bản ghi trong bảng defense_councils.
 */
class DefenseCouncil
{
    private ?int $id;
    private string $councilName;
    private string $programType; // standard, high_quality
    private string $defenseDate; // Y-m-d
    private ?string $session; // morning, afternoon or Sáng, Chiều
    private string $timeSlot;
    private string $room;
    private DefenseStatus $status;

    public function __construct(
        ?int $id,
        string $councilName,
        string $programType,
        string $defenseDate,
        ?string $session,
        string $timeSlot,
        string $room,
        DefenseStatus $status = DefenseStatus::SCHEDULED
    ) {
        if (trim($councilName) === '') {
            throw new InvalidArgumentException("Tên hội đồng không được để trống.");
        }
        if (trim($room) === '') {
            throw new InvalidArgumentException("Phòng bảo vệ không được để trống.");
        }

        $this->id = $id;
        $this->councilName = $councilName;
        $this->programType = $programType;
        $this->defenseDate = $defenseDate;
        $this->session = $session;
        $this->timeSlot = $timeSlot;
        $this->room = $room;
        $this->status = $status;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getCouncilName(): string
    {
        return $this->councilName;
    }

    public function getProgramType(): string
    {
        return $this->programType;
    }

    public function getDefenseDate(): string
    {
        return $this->defenseDate;
    }

    public function getSession(): ?string
    {
        return $this->session;
    }

    public function getTimeSlot(): string
    {
        return $this->timeSlot;
    }

    public function getRoom(): string
    {
        return $this->room;
    }

    public function getStatus(): DefenseStatus
    {
        return $this->status;
    }

    public function complete(): void
    {
        $this->status = DefenseStatus::COMPLETED;
    }

    public function cancel(): void
    {
        $this->status = DefenseStatus::CANCELLED;
    }
}
