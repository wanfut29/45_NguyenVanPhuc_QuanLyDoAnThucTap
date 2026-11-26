<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

interface SessionPortInterface
{
    public function login(UserIdentity $identity, ?string $authMethod = 'password'): void;
    public function logout(): void;
    public function isLoggedIn(): bool;
    public function getUserId(): ?int;
    public function getUsername(): ?string;
    public function getRole(): ?string;
    public function getFullName(): string;
    public function get(string $key, mixed $default = null): mixed;
    public function set(string $key, mixed $value): void;
}
