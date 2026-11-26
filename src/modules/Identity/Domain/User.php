<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

use DateTimeImmutable;
use SmartThesis\Shared\Domain\BaseEntity;

/**
 * User — Thực thể Domain đại diện cho tài khoản người dùng trong Smart-Thesis.
 */
class User extends BaseEntity
{
    private string $username;
    private string $passwordHash;
    private string $fullName;
    private ?string $email;
    private ?string $phone;
    private Role $role;
    private bool $isActive;
    private string $accountStatus;
    private ?string $googleId;
    private ?string $avatarUrl;

    public function __construct(
        ?int $id,
        string $username,
        string $passwordHash,
        string $fullName,
        Role $role,
        ?string $email = null,
        ?string $phone = null,
        bool $isActive = true,
        string $accountStatus = 'active',
        ?string $googleId = null,
        ?string $avatarUrl = null,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $updatedAt = null
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
        $this->username = $username;
        $this->passwordHash = $passwordHash;
        $this->fullName = $fullName;
        $this->role = $role;
        $this->email = $email;
        $this->phone = $phone;
        $this->isActive = $isActive;
        $this->accountStatus = $accountStatus;
        $this->googleId = $googleId;
        $this->avatarUrl = $avatarUrl;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function setPasswordHash(string $hash): self
    {
        $this->passwordHash = $hash;
        $this->markAsUpdated();
        return $this;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function setFullName(string $name): self
    {
        $this->fullName = $name;
        $this->markAsUpdated();
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function setRole(Role $role): self
    {
        $this->role = $role;
        $this->markAsUpdated();
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function activate(): self
    {
        $this->isActive = true;
        $this->accountStatus = 'active';
        $this->markAsUpdated();
        return $this;
    }

    public function deactivate(): self
    {
        $this->isActive = false;
        $this->accountStatus = 'suspended';
        $this->markAsUpdated();
        return $this;
    }

    public function getAccountStatus(): string
    {
        return $this->accountStatus;
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function setGoogleId(?string $googleId): self
    {
        $this->googleId = $googleId;
        $this->markAsUpdated();
        return $this;
    }

    public function getAvatarUrl(): ?string
    {
        return $this->avatarUrl;
    }

    public function setAvatarUrl(?string $url): self
    {
        $this->avatarUrl = $url;
        $this->markAsUpdated();
        return $this;
    }

    public function toIdentity(): UserIdentity
    {
        if ($this->id === null) {
            throw new \LogicException("Không thể tạo UserIdentity từ User chưa được lưu trữ (chưa có ID).");
        }

        return new UserIdentity(
            $this->id,
            $this->username,
            $this->role,
            $this->fullName,
            $this->email,
            $this->isActive,
            $this->accountStatus
        );
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        return array_merge($data, [
            'username'       => $this->username,
            'full_name'      => $this->fullName,
            'email'          => $this->email,
            'phone'          => $this->phone,
            'role'           => $this->role->getName(),
            'is_active'      => $this->isActive,
            'account_status' => $this->accountStatus,
            'google_id'      => $this->googleId,
            'avatar_url'     => $this->avatarUrl,
        ]);
    }
}
