<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Security;

/**
 * PasswordHasher — Tiện ích băm và xác thực mật khẩu an toàn theo thuật toán BCRYPT.
 */
class PasswordHasher
{
    private const DEFAULT_COST = 10;

    /**
     * Băm mật khẩu người dùng sử dụng BCRYPT.
     */
    public static function hash(string $plainPassword, int $cost = self::DEFAULT_COST): string
    {
        return password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => $cost]);
    }

    /**
     * Xác thực mật khẩu văn bản thô với chuỗi băm lưu trong CSDL.
     */
    public static function verify(string $plainPassword, string $hash): bool
    {
        return password_verify($plainPassword, $hash);
    }

    /**
     * Kiểm tra chuỗi băm có cần nâng cấp thuật toán hoặc chi phí tính toán (cost) không.
     */
    public static function needsRehash(string $hash, int $cost = self::DEFAULT_COST): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => $cost]);
    }
}
