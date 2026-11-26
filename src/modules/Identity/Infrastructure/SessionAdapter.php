<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Infrastructure;

use SmartThesis\Modules\Identity\Domain\SessionPortInterface;
use SmartThesis\Modules\Identity\Domain\UserIdentity;

final class SessionAdapter implements SessionPortInterface
{
    public function login(UserIdentity $identity, ?string $authMethod = 'password'): void { SessionManager::login($identity, $authMethod); }
    public function logout(): void { SessionManager::logout(); }
    public function isLoggedIn(): bool { return SessionManager::isLoggedIn(); }
    public function getUserId(): ?int { return SessionManager::getUserId(); }
    public function getUsername(): ?string { return SessionManager::getUsername(); }
    public function getRole(): ?string { return SessionManager::getRole(); }
    public function getFullName(): string { return SessionManager::getFullName(); }
    public function get(string $key, mixed $default = null): mixed { return SessionManager::get($key, $default); }
    public function set(string $key, mixed $value): void { SessionManager::set($key, $value); }
}
