<?php
declare(strict_types=1);

/** Application policy, independent of any provider adapter or request input. */
final class AiExternalProcessingPolicy
{
    public const PROCESSING_ALLOWED = 'PROCESSING_ALLOWED';
    public const PROCESSING_DENIED = 'PROCESSING_DENIED';
    public const PROCESSING_POLICY_PENDING = 'PROCESSING_POLICY_PENDING';

    /** Only minimized query/topic embedding authorized by operator for AI-CODE-FLOW-01. */
    public const CAPABILITIES = [
        'student_topic_query', 'topic_embedding', 'lecturer_profile_embedding',
        'student_skill_embedding', 'outline_embedding', 'batch_embedding',
        'enterprise_talent_embedding', 'semantic_screening', 'supervisor_embedding',
        'legacy_embedding', 'topic_analysis', 'outline_analysis', 'generative_chat',
    ];

    public static function decision(string $capability): string
    {
        $normalized = trim($capability);
        $operatorPolicyFile = '/tmp/st_ai_operator_policy.json';
        if (
            in_array($normalized, self::CAPABILITIES, true)
            && is_file($operatorPolicyFile)
            && is_readable($operatorPolicyFile)
        ) {
            $raw = @file_get_contents($operatorPolicyFile);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (
                is_array($decoded)
                && isset($decoded[$normalized])
                && in_array($decoded[$normalized], [self::PROCESSING_ALLOWED, self::PROCESSING_DENIED], true)
            ) {
                return $decoded[$normalized];
            }
        }

        if (in_array($normalized, ['student_topic_query', 'topic_embedding'], true)) {
            return self::PROCESSING_ALLOWED;
        }
        if (in_array($normalized, ['topic_analysis', 'outline_analysis', 'generative_chat'], true)) {
            return self::PROCESSING_DENIED;
        }
        return in_array($normalized, self::CAPABILITIES, true)
            ? self::PROCESSING_POLICY_PENDING : self::PROCESSING_DENIED;
    }

    public static function recordDenied(string $event): void
    {
        if (!in_array($event, ['AI_RESOURCE_ACCESS_DENIED', 'AI_EXTERNAL_PROCESSING_DENIED'], true)) {
            return;
        }
        if (function_exists('currentUser') && currentUser() && function_exists('execute')) {
            require_once __DIR__ . '/AuditService.php';
            AuditService::log($event, 'ai_security', 0, null, ['outcome' => 'DENY']);
        }
    }

    public static function requireAllowed(string $capability): void
    {
        $decision = self::decision($capability);
        if ($decision !== self::PROCESSING_ALLOWED) {
            self::recordDenied('AI_EXTERNAL_PROCESSING_DENIED');
            throw new DomainException($decision === self::PROCESSING_POLICY_PENDING
                ? 'EXTERNAL_PROCESSING_NOT_AUTHORIZED' : 'AI_CAPABILITY_UNAVAILABLE_BY_POLICY');
        }
    }
}
