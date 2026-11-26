<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Domain;

use DateTimeImmutable;

/**
 * BaseEntity — Lớp cơ sở cho toàn bộ Entity trong kiến trúc Domain-Driven Design của Smart-Thesis.
 *
 * Quản lý định danh (ID), thời gian tạo/cập nhật và quy tắc so sánh thực thể theo ID.
 */
abstract class BaseEntity
{
    protected ?int $id = null;
    protected ?DateTimeImmutable $createdAt = null;
    protected ?DateTimeImmutable $updatedAt = null;

    public function __construct(?int $id = null, ?DateTimeImmutable $createdAt = null, ?DateTimeImmutable $updatedAt = null)
    {
        $this->id = $id;
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function markAsUpdated(): self
    {
        $this->updatedAt = new DateTimeImmutable();
        return $this;
    }

    public function isPersisted(): bool
    {
        return $this->id !== null && $this->id > 0;
    }

    /**
     * So sánh hai thực thể: Hai thực thể được coi là bằng nhau nếu cùng kiểu (class) và cùng ID (đã persist).
     */
    public function equals(?BaseEntity $other): bool
    {
        if ($other === null) {
            return false;
        }

        if (get_class($this) !== get_class($other)) {
            return false;
        }

        if (!$this->isPersisted() || !$other->isPersisted()) {
            return false;
        }

        return $this->getId() === $other->getId();
    }

    /**
     * Chuyển đổi trạng thái thực thể thành mảng dữ liệu.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }
}
