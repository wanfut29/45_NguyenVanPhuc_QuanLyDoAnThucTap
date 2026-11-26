<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

/**
 * LoginPortalPolicy — Minimalist unified login & post-authentication routing policy.
 *
 * Routes all internal roles through /login.php (and enterprise partners via /login.php or /enterprise_login.php)
 * without requiring manual subsystem tab selection, then dispatches each authenticated user to their
 * role-specific workspace or validated return_to URL.
 */
final class LoginPortalPolicy
{
    public static function loginPathForRole(?string $role, string $baseUrl = ''): string
    {
        $base = rtrim($baseUrl, '/');
        if ($role !== null && strtolower(trim($role)) === Role::ENTERPRISE) {
            return $base . '/enterprise_login.php';
        }
        return $base . '/login.php';
    }

    public static function loginPathForRequestUri(string $requestUri, string $baseUrl = ''): string
    {
        $base = rtrim($baseUrl, '/');
        $logicalPath = self::stripBasePath((string)(parse_url($requestUri, PHP_URL_PATH) ?? ''), $base);

        if (str_starts_with($logicalPath, '/enterprise/') || str_starts_with($logicalPath, '/api/enterprise/')) {
            return $base . '/enterprise_login.php';
        }

        return $base . '/login.php';
    }

    public static function defaultDashboardForRole(?string $role, string $baseUrl = ''): ?string
    {
        if ($role === null) {
            return null;
        }
        $base = rtrim($baseUrl, '/');
        return match (strtolower(trim($role))) {
            Role::STUDENT    => $base . '/student/dashboard.php',
            Role::LECTURER   => $base . '/lecturer/dashboard.php',
            Role::DEAN       => $base . '/dean/dashboard.php',
            Role::SECRETARY  => $base . '/admin/dashboard_sec.php',
            Role::ADMIN,
            Role::IT_ADMIN   => $base . '/admin/dashboard.php',
            Role::ENTERPRISE => $base . '/enterprise/dashboard.php',
            default          => null,
        };
    }

    /**
     * Validate whether an unauthenticated GET request URI is safe to remember for post-login restoration.
     */
    public static function capturableRequestUri(string $requestUri, string $baseUrl = ''): ?string
    {
        $candidate = trim($requestUri);
        if ($candidate === '' || str_starts_with($candidate, '//')) {
            return null;
        }
        if (preg_match('/[\r\n\0]/', $candidate) === 1) {
            return null;
        }
        if (!str_starts_with($candidate, '/')) {
            return null;
        }

        $parsed = parse_url($candidate);
        if (!is_array($parsed) || isset($parsed['scheme']) || isset($parsed['host'])) {
            return null;
        }

        $path = (string)($parsed['path'] ?? '');
        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
            return null;
        }

        $base = rtrim($baseUrl, '/');
        $logicalPath = self::stripBasePath($path, $base);

        $excludedExact = [
            '/',
            '/index.php',
            '/login.php',
            '/enterprise_login.php',
            '/logout.php',
            '/forgot-password.php',
            '/reset-password.php',
            '/register_enterprise.php',
            '/services/GoogleAuth.php',
        ];
        if (in_array($logicalPath, $excludedExact, true)) {
            return null;
        }
        if (str_starts_with($logicalPath, '/api/') || str_starts_with($logicalPath, '/ajax/')) {
            return null;
        }

        $query = isset($parsed['query']) && $parsed['query'] !== '' ? ('?' . $parsed['query']) : '';
        return $base . $logicalPath . $query;
    }

    /**
     * Sanitize and authorize a stored return_to URL against the authenticated user's role.
     */
    public static function sanitizeReturnPath(?string $rawUrl, ?string $role, string $baseUrl = ''): ?string
    {
        if ($rawUrl === null || $role === null) {
            return null;
        }
        $normalized = self::capturableRequestUri($rawUrl, $baseUrl);
        if ($normalized === null) {
            return null;
        }

        $base = rtrim($baseUrl, '/');
        $logicalPath = self::stripBasePath((string)(parse_url($normalized, PHP_URL_PATH) ?? ''), $base);
        $sharedAuthenticated = ['/academic-documents.php', '/download.php'];

        $roleKey = strtolower(trim($role));
        $allowedPrefixes = match ($roleKey) {
            Role::STUDENT    => ['/student/'],
            Role::LECTURER   => ['/lecturer/'],
            Role::DEAN       => ['/dean/', '/admin/'],
            Role::SECRETARY,
            Role::ADMIN,
            Role::IT_ADMIN   => ['/admin/'],
            Role::ENTERPRISE => ['/enterprise/'],
            default          => [],
        };

        if (in_array($logicalPath, $sharedAuthenticated, true)) {
            if ($roleKey === Role::ENTERPRISE && $logicalPath === '/academic-documents.php') {
                return null;
            }
            return $normalized;
        }

        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($logicalPath, $prefix)) {
                return $normalized;
            }
        }

        return null;
    }

    public static function roleMismatchMessage(string $actualRole): string
    {
        if (strtolower(trim($actualRole)) === Role::ENTERPRISE) {
            return 'Tài khoản doanh nghiệp vui lòng đăng nhập tại Cổng Doanh nghiệp (enterprise_login.php).';
        }
        return 'Tài khoản của bạn không có quyền truy cập vào cổng này!';
    }

    private static function stripBasePath(string $path, string $base): string
    {
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $stripped = substr($path, strlen($base));
            return $stripped !== '' ? $stripped : '/';
        }
        return $path !== '' ? $path : '/';
    }
}
