<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Infrastructure;

use SmartThesis\Modules\Identity\Domain\PasswordResetRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlPasswordResetRepository implements PasswordResetRepositoryInterface
{
    public function __construct(private ?DatabaseConnection $db = null)
    {
        $this->db ??= DatabaseConnection::getInstance();
    }

    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->db->commit();
    }

    public function rollBack(): bool
    {
        return $this->db->rollBack();
    }

    public function create(string $email, string $tokenHash, string $expiresAt): int
    {
        return $this->db->execute(
            'INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)',
            [$email, $tokenHash, $expiresAt]
        );
    }

    public function findValid(string $tokenHash, string $now): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, email, expires_at FROM password_resets '
            . 'WHERE BINARY token = ? AND expires_at > ? ORDER BY created_at DESC LIMIT 1',
            [$tokenHash, $now]
        );
    }

    public function findValidForUpdate(string $tokenHash, string $now): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, email, expires_at FROM password_resets '
            . 'WHERE BINARY token = ? AND expires_at > ? ORDER BY created_at DESC LIMIT 1 FOR UPDATE',
            [$tokenHash, $now]
        );
    }

    public function deleteById(int $id): int
    {
        return $this->db->execute('DELETE FROM password_resets WHERE id = ?', [$id]);
    }

    public function deleteByEmail(string $email): int
    {
        return $this->db->execute('DELETE FROM password_resets WHERE email = ?', [$email]);
    }

    public function findRecoverableUserByEmail(string $email): ?array
    {
        return $this->db->fetchOne(
            "SELECT id, full_name, email FROM users
             WHERE email = ? AND is_deleted = 0 AND is_active = 1
               AND account_status <> 'suspended'
             LIMIT 1",
            [$email]
        );
    }

    public function updatePassword(int $userId, string $passwordHash): int
    {
        return $this->db->execute('UPDATE users SET password = ? WHERE id = ?', [$passwordHash, $userId]);
    }
}
