<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

/**
 * UserRepositoryInterface — Cổng giao tiếp lưu trữ và truy vấn thực thể User.
 *
 * Tách biệt hoàn toàn Domain khỏi cơ sở dữ liệu vật lý (MySQL/PDO).
 */
interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByUsername(string $username): ?User;

    public function findByEmail(string $email): ?User;

    public function findByGoogleId(string $googleId): ?User;

    public function findIdentityById(int $id): ?UserIdentity;

    public function findIdentityByUsername(string $username): ?UserIdentity;

    public function isEnterpriseVerified(int $userId): bool;

    public function save(User $user): bool;

    public function updateLastLogin(int $userId): void;

    public function updateGoogleIdAndAvatar(int $userId, string $googleId, ?string $avatarUrl): void;
}
