<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

use SmartThesis\Shared\Domain\ValueObject;

/**
 * UserIdentity — Đối tượng giá trị bất biến mang thông tin định danh người dùng đã xác thực.
 */
final class UserIdentity extends ValueObject
{
    private int $id;
    private string $username;
    private Role $role;
    private string $fullName;
    private ?string $email;
    private bool $isActive;
    private string $accountStatus;

    public function __construct(
        int $id,
        string $username,
        Role $role,
        string $fullName,
        ?string $email = null,
        bool $isActive = true,
        string $accountStatus = 'active'
    ) {
        $this->id = $id;
        $this->username = $username;
        $this->role = $role;
        $this->fullName = $fullName;
        $this->email = $email;
        $this->isActive = $isActive;
        $this->accountStatus = $accountStatus;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function getRoleName(): string
    {
        return $this->role->getName();
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getAccountStatus(): string
    {
        return $this->accountStatus;
    }

    /**
     * Kiểm tra người dùng có đủ điều kiện đăng nhập và hoạt động trong hệ thống hay không.
     */
    public function isEligibleForLogin(): bool
    {
        return $this->isActive && in_array($this->accountStatus, ['active', 'graduated'], true);
    }

    public function equals(ValueObject $other): bool
    {
        if (!$other instanceof self) {
            return false;
        }
        return $this->id === $other->id && $this->username === $other->username;
    }

    public function toArray(): array
    {
        return [
            'id'             => $this->id,
            'username'       => $this->username,
            'role'           => $this->role->getName(),
            'role_display'   => $this->role->getDisplayName(),
            'full_name'      => $this->fullName,
            'email'          => $this->email,
            'is_active'      => $this->isActive,
            'account_status' => $this->accountStatus,
        ];
    }
}
