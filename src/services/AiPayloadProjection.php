<?php
declare(strict_types=1);
require_once __DIR__ . '/AiProductDisclosureScope.php';
require_once __DIR__ . '/DataRedactionService.php';

/** Minimal projection draft. It is NOT a processing grant or anonymous-data certificate. */
final class AiPayloadProjection
{
    public static function topic(AiProductDisclosureScope $scope, mixed $topicId): array
    {
        $row = $scope->visibleTopic($topicId);
        return self::boundedText($row['title'] . "\n" . $row['description']);
    }

    public static function query(AiProductDisclosureScope $scope, string $query): array
    {
        $scope->requireStudentSelf($scope->actorId());
        return self::boundedText($query);
    }

    public static function selfDeclaredSkills(AiProductDisclosureScope $scope): array
    {
        $row = $scope->selfDeclaredSkills();
        return self::boundedText($row['skills']) + ['epistemic_status' => 'SELF_DECLARED'];
    }

    private static function boundedText(string $text): array
    {
        $text = strip_tags(mb_substr($text, 0, 2000, 'UTF-8'));
        return ['text' => (new DataRedactionService())->redact($text),
            'residual_privacy' => 'FREE_TEXT_NOT_PROVEN_ANONYMOUS'];
    }
}
