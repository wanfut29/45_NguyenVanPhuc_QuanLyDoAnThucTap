<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Application;

use SmartThesis\Modules\Identity\Domain\SessionPortInterface;

/**
 * LogoutUser — Use Case xử lý đăng xuất người dùng an toàn, hủy toàn bộ cookie phiên và bộ nhớ session.
 */
class LogoutUser
{
    public function __construct(private readonly SessionPortInterface $session) {}

    public function execute(): void
    {
        $this->session->logout();
    }
}
