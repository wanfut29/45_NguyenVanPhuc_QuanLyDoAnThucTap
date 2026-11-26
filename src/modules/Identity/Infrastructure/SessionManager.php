<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Infrastructure;

use SmartThesis\Modules\Identity\Domain\UserIdentity;

/**
 * SessionManager — Quản lý phiên làm việc tập trung, an toàn cho toàn bộ hệ thống Smart-Thesis.
 *
 * Đảm bảo:
 * - Khởi tạo session an toàn với HttpOnly, SameSite=Lax
 * - Tái tạo session ID khi đăng nhập để chống Session Fixation
 * - Lưu trữ và truy xuất thông tin danh tính người dùng nhất quán
 * - Quản lý thông báo Flash và chuyển hướng sau đăng nhập
 */
class SessionManager
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.use_only_cookies', '1');

            $forwardedProto = isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
                ? strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]))
                : '';
            $forwardedSsl = isset($_SERVER['HTTP_X_FORWARDED_SSL'])
                ? strtolower(trim((string)$_SERVER['HTTP_X_FORWARDED_SSL']))
                : '';
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
                || $forwardedProto === 'https'
                || $forwardedSsl === 'on';

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function regenerate(bool $deleteOldSession = true): bool
    {
        self::start();
        if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE) {
            return @session_regenerate_id($deleteOldSession);
        }
        return false;
    }

    public static function login(UserIdentity $identity, ?string $authMethod = 'password'): void
    {
        self::start();
        self::regenerate(true);

        $_SESSION['user_id']     = $identity->getId();
        $_SESSION['username']    = $identity->getUsername();
        $_SESSION['role']        = $identity->getRoleName();
        $_SESSION['full_name']   = $identity->getFullName();
        $_SESSION['auth_method'] = $authMethod ?? 'password';
        $_SESSION['account_status_checked'] = time();
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (!headers_sent() && ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function isLoggedIn(): bool
    {
        self::start();
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    public static function getUserId(): ?int
    {
        self::start();
        $id = $_SESSION['user_id'] ?? null;
        return $id !== null ? (int)$id : null;
    }

    public static function getUsername(): ?string
    {
        self::start();
        return $_SESSION['username'] ?? null;
    }

    public static function getRole(): ?string
    {
        self::start();
        return $_SESSION['role'] ?? null;
    }

    public static function getFullName(): string
    {
        self::start();
        return $_SESSION['full_name'] ?? 'User';
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function setFlash(string $key, mixed $value): void
    {
        self::start();
        $_SESSION['flash_' . $key] = $value;
    }

    public static function getFlash(string $key): mixed
    {
        self::start();
        $val = $_SESSION['flash_' . $key] ?? null;
        unset($_SESSION['flash_' . $key]);
        return $val;
    }

    public static function hasFlash(string $key): bool
    {
        self::start();
        return isset($_SESSION['flash_' . $key]);
    }

    public static function setRedirectAfterLogin(string $url): void
    {
        self::start();
        $_SESSION['redirect_after_login'] = $url;
    }

    public static function getRedirectAfterLogin(): ?string
    {
        self::start();
        $url = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);
        return $url;
    }
}
