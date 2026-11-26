<?php
declare(strict_types=1);

final class GoogleOAuthPolicy
{
    public static function callbackValid(string $callback, string $appUrl, string $environment): bool
    {
        $p = parse_url($callback);
        if (!is_array($p) || isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment'])
            || $callback !== rtrim($appUrl, '/') . '/services/GoogleAuth.php') { return false; }
        return ($p['scheme'] ?? '') === 'https'
            || (($p['scheme'] ?? '') === 'http' && in_array($environment, ['local', 'development', 'test'], true)
                && in_array($p['host'] ?? '', ['127.0.0.1', 'localhost', '::1'], true));
    }

    public static function consumeState(array &$session, mixed $state): bool
    {
        $expected = $session['oauth_state'] ?? null;
        unset($session['oauth_state']);
        return is_string($state) && $state !== '' && is_string($expected)
            && $expected !== '' && hash_equals($expected, $state);
    }

    /** Only a pre-provisioned active school account may link, with no ambiguous identity. */
    public static function accountAllowed(array $user, string $googleId): bool
    {
        return $googleId !== '' && (int)($user['is_active'] ?? 0) === 1
            && (int)($user['is_deleted'] ?? 1) === 0
            && ($user['account_status'] ?? '') !== 'suspended'
            && in_array($user['role'] ?? '', ['student', 'lecturer', 'secretary', 'dean', 'admin', 'it_admin'], true)
            && (empty($user['google_id']) || hash_equals((string)$user['google_id'], $googleId));
    }
}
