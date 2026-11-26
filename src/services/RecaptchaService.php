<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/GoogleIntegrationHttp.php';

/** reCAPTCHA v3 login contract. Test transport injection is never selected by configuration. */
final class RecaptchaService
{
    public function __construct(
        private readonly string $environment,
        private readonly string $mode,
        private readonly string $siteKey,
        private readonly string $secretKey,
        private readonly string $hostname,
        private readonly ?Closure $transport = null
    ) {}

    public static function fromEnvironment(): self
    {
        $host = parse_url((string)env('APP_URL', ''), PHP_URL_HOST);
        return new self((string)env('APP_ENV', 'production'), (string)env('RECAPTCHA_MODE', 'required'),
            (string)env('RECAPTCHA_SITE_KEY', ''), (string)env('RECAPTCHA_SECRET_KEY', ''),
            is_string($host) ? $host : '');
    }

    public function isIsolated(): bool
    {
        return $this->mode === 'isolated' && in_array($this->environment, ['local', 'development', 'test'], true);
    }

    public function usesRemoteScript(): bool
    {
        return !$this->isIsolated() && $this->mode === 'required'
            && $this->siteKey !== '' && $this->secretKey !== '' && $this->hostname !== '';
    }

    public function siteKey(): string { return $this->siteKey; }

    public function verify(string $token): bool
    {
        if ($this->isIsolated()) { return true; }
        if (!$this->usesRemoteScript() || trim($token) === '' || strlen($token) > 4096) { return false; }
        try {
            $payload = ['secret' => $this->secretKey, 'response' => $token];
            $result = $this->transport !== null ? ($this->transport)($payload)
                : GoogleIntegrationHttp::request('https://www.google.com/recaptcha/api/siteverify', 'POST', $payload);
            if (!is_array($result)) { return false; }
            $score = $result['score'] ?? null;
            $timestamp = isset($result['challenge_ts']) && is_string($result['challenge_ts'])
                ? strtotime($result['challenge_ts']) : false;
            return ($result['success'] ?? false) === true
                && ($result['action'] ?? null) === 'login'
                && ($result['hostname'] ?? null) === $this->hostname
                && (is_int($score) || is_float($score)) && is_finite((float)$score)
                && $score >= 0.5 && $score <= 1.0
                && $timestamp !== false && $timestamp <= time() + 30 && $timestamp >= time() - 120;
        } catch (Throwable $e) { return false; }
    }
}
