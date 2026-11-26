<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Security;

use SmartThesis\Shared\Domain\PasswordHasherInterface;

final class PasswordHasherAdapter implements PasswordHasherInterface
{
    public function hash(string $plainPassword): string { return PasswordHasher::hash($plainPassword); }
    public function verify(string $plainPassword, string $hash): bool { return PasswordHasher::verify($plainPassword, $hash); }
}
