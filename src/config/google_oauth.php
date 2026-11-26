<?php

declare(strict_types=1);

/**
 * Google OAuth 2.0 Configuration
 * 
 * SECURITY REMEDIATION (M7.1A - P0-02):
 * - Loaded strictly from environment variables (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET).
 * - Hardcoded credentials removed from git-tracked source.
 * - Fails closed with empty string if unconfigured.
 */

require_once __DIR__ . '/env.php';

use SmartThesis\Shared\Infrastructure\Configuration\Env;

$clientId     = Env::getString('GOOGLE_CLIENT_ID', env('GOOGLE_CLIENT_ID', ''));
$clientSecret = Env::getString('GOOGLE_CLIENT_SECRET', env('GOOGLE_CLIENT_SECRET', ''));
$redirectUri  = Env::getString('GOOGLE_REDIRECT_URI', env('GOOGLE_REDIRECT_URI', rtrim(Env::getString('APP_URL', env('APP_URL', '')), '/') . '/services/GoogleAuth.php'));
$allowedDomain = Env::getString('GOOGLE_ALLOWED_DOMAIN', env('GOOGLE_ALLOWED_DOMAIN', 'ctuet.edu.vn'));

if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', $clientId);
}
if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', $clientSecret);
}
if (!defined('GOOGLE_REDIRECT_URI')) {
    define('GOOGLE_REDIRECT_URI', $redirectUri);
}
if (!defined('GOOGLE_ALLOWED_DOMAIN')) {
    define('GOOGLE_ALLOWED_DOMAIN', $allowedDomain);
}

if (!defined('GOOGLE_AUTH_URL')) {
    define('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth');
}
if (!defined('GOOGLE_TOKEN_URL')) {
    define('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token');
}
if (!defined('GOOGLE_USERINFO_URL')) {
    define('GOOGLE_USERINFO_URL', 'https://www.googleapis.com/oauth2/v2/userinfo');
}
