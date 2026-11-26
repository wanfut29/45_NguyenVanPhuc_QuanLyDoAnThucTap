<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Infrastructure;

use DateTimeImmutable;
use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\User;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Identity\Domain\UserRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlUserRepository — Triển khai UserRepositoryInterface truy vấn trên bảng `users` hiện tại của MySQL.
 */
class SqlUserRepository implements UserRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    private function mapRowToUser(array $row): User
    {
        $createdAt = !empty($row['created_at']) ? new DateTimeImmutable($row['created_at']) : null;
        $updatedAt = !empty($row['updated_at']) ? new DateTimeImmutable($row['updated_at']) : null;

        return new User(
            (int)$row['id'],
            (string)$row['username'],
            (string)$row['password'],
            (string)($row['full_name'] ?? 'User'),
            new Role((string)$row['role']),
            $row['email'] ?? null,
            $row['phone'] ?? null,
            (bool)($row['is_active'] ?? true),
            (string)($row['account_status'] ?? 'active'),
            $row['google_id'] ?? null,
            $row['avatar_url'] ?? null,
            $createdAt,
            $updatedAt
        );
    }

    private function mapRowToIdentity(array $row): UserIdentity
    {
        return new UserIdentity(
            (int)$row['id'],
            (string)$row['username'],
            new Role((string)$row['role']),
            (string)($row['full_name'] ?? 'User'),
            $row['email'] ?? null,
            (bool)($row['is_active'] ?? true),
            (string)($row['account_status'] ?? 'active')
        );
    }

    public function findById(int $id): ?User
    {
        $row = $this->db->fetchOne("SELECT * FROM users WHERE id = ? LIMIT 1", [$id]);
        return $row ? $this->mapRowToUser($row) : null;
    }

    public function findByUsername(string $username): ?User
    {
        $row = $this->db->fetchOne("SELECT * FROM users WHERE username = ? AND COALESCE(is_deleted, 0) = 0 AND deleted_at IS NULL LIMIT 1", [trim($username)]);
        return $row ? $this->mapRowToUser($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->db->fetchOne("SELECT * FROM users WHERE LOWER(email) = LOWER(?) AND COALESCE(is_deleted, 0) = 0 AND deleted_at IS NULL LIMIT 1", [trim($email)]);
        return $row ? $this->mapRowToUser($row) : null;
    }

    public function findByGoogleId(string $googleId): ?User
    {
        $row = $this->db->fetchOne("SELECT * FROM users WHERE google_id = ? AND COALESCE(is_deleted, 0) = 0 AND deleted_at IS NULL LIMIT 1", [trim($googleId)]);
        return $row ? $this->mapRowToUser($row) : null;
    }

    public function findIdentityById(int $id): ?UserIdentity
    {
        $row = $this->db->fetchOne(
            "SELECT id, username, role, full_name, email, is_active, account_status FROM users WHERE id = ? AND COALESCE(is_deleted, 0) = 0 AND deleted_at IS NULL LIMIT 1",
            [$id]
        );
        return $row ? $this->mapRowToIdentity($row) : null;
    }

    public function findIdentityByUsername(string $username): ?UserIdentity
    {
        $row = $this->db->fetchOne(
            "SELECT id, username, role, full_name, email, is_active, account_status FROM users WHERE username = ? AND COALESCE(is_deleted, 0) = 0 AND deleted_at IS NULL LIMIT 1",
            [trim($username)]
        );
        return $row ? $this->mapRowToIdentity($row) : null;
    }

    public function isEnterpriseVerified(int $userId): bool
    {
        try {
            $context=(new SqlEnterpriseAuthority($this->db->getPdo()))->resolve($userId);
            return $this->db->fetchOne("SELECT 1 FROM enterprises WHERE id=? AND is_verified=1 AND status='active'",[$context->enterpriseId])!==null;
        } catch (\Throwable $e) {return false;}

    }

    public function save(User $user): bool
    {
        $normalizedEmail = trim((string)($user->getEmail() ?? ''));
        if ($normalizedEmail !== '') {
            $dup = $user->isPersisted()
                ? $this->db->fetchOne(
                    "SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? AND COALESCE(is_deleted, 0) = 0 AND deleted_at IS NULL LIMIT 1",
                    [$normalizedEmail, $user->getId()]
                )
                : $this->db->fetchOne(
                    "SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND COALESCE(is_deleted, 0) = 0 AND deleted_at IS NULL LIMIT 1",
                    [$normalizedEmail]
                );
            if ($dup !== null) {
                return false;
            }
        }

        if ($user->isPersisted()) {
            $sql = "UPDATE users SET 
                        username = ?, 
                        password = ?, 
                        full_name = ?, 
                        email = ?, 
                        phone = ?, 
                        role = ?, 
                        is_active = ?, 
                        account_status = ?, 
                        google_id = ?, 
                        avatar_url = ? 
                    WHERE id = ?";
            $params = [
                $user->getUsername(),
                $user->getPasswordHash(),
                $user->getFullName(),
                $user->getEmail(),
                $user->getPhone(),
                $user->getRole()->getName(),
                $user->isActive() ? 1 : 0,
                $user->getAccountStatus(),
                $user->getGoogleId(),
                $user->getAvatarUrl(),
                $user->getId(),
            ];
            $this->db->execute($sql, $params);
            return true;
        }

        $sql = "INSERT INTO users (username, password, full_name, email, phone, role, is_active, account_status, google_id, avatar_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [
            $user->getUsername(),
            $user->getPasswordHash(),
            $user->getFullName(),
            $user->getEmail(),
            $user->getPhone(),
            $user->getRole()->getName(),
            $user->isActive() ? 1 : 0,
            $user->getAccountStatus(),
            $user->getGoogleId(),
            $user->getAvatarUrl(),
        ];
        $this->db->execute($sql, $params);
        $newId = $this->db->lastInsertId();
        if ($newId > 0) {
            $user->setId($newId);
            return true;
        }
        return false;
    }

    public function updateLastLogin(int $userId): void
    {
        $this->db->execute("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$userId]);
    }

    public function updateGoogleIdAndAvatar(int $userId, string $googleId, ?string $avatarUrl): void
    {
        $this->db->execute(
            "UPDATE users SET google_id = ?, avatar_url = COALESCE(?, avatar_url) WHERE id = ?",
            [$googleId, $avatarUrl, $userId]
        );
    }
}
