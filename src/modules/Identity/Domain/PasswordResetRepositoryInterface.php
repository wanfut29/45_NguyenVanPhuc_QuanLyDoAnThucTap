<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

interface PasswordResetRepositoryInterface
{
    public function beginTransaction(): bool;

    public function commit(): bool;

    public function rollBack(): bool;

    public function create(string $email, string $tokenHash, string $expiresAt): int;

    public function findValid(string $tokenHash, string $now): ?array;

    public function findValidForUpdate(string $tokenHash, string $now): ?array;

    public function deleteById(int $id): int;

    public function deleteByEmail(string $email): int;

    public function findRecoverableUserByEmail(string $email): ?array;

    public function updatePassword(int $userId, string $passwordHash): int;
}
