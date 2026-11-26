<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;
/** Ledger presence describes provenance, never institutional approval. */
final class AssessmentRecordClassification
{
    private const ACADEMIC_KINDS = ['MINUTES','FINAL_RESULT','ASSESSOR','TP1','TP2'];
    public static function isAcademic(array $record): bool
    {
        return in_array($record['policy_version'] ?? null, [
            RegulationAssessmentPolicy::VERSION,
            OfficialGradingPolicyQd369::VERSION,
        ], true)
            && in_array($record['kind'] ?? null, self::ACADEMIC_KINDS, true)
            && in_array($record['state'] ?? null, ['SUBMITTED','APPROVED'], true);
    }
    /** Prepared SQL fragment; alias is an internal identifier, not request input. */
    public static function academicPredicate(string $alias = 'a'): array
    {
        self::alias($alias);
        return ['sql' => $alias.".kind IN ('MINUTES','FINAL_RESULT','ASSESSOR','TP1','TP2') AND ".$alias.".policy_version IN (?,?) AND ".$alias.".state IN ('SUBMITTED','APPROVED')",
            'params' => [RegulationAssessmentPolicy::VERSION, OfficialGradingPolicyQd369::VERSION]];
    }
    public static function neutralPredicate(string $alias = 'a'): array
    {
        self::alias($alias);
        return ['sql' => $alias.".kind='UNIFIED_DRAFT' AND ".$alias.".policy_version=? AND ".$alias.".state='SUBMITTED' AND JSON_UNQUOTE(JSON_EXTRACT(".$alias.".content,'$.workflow_state'))='DRAFT' AND JSON_TYPE(JSON_EXTRACT(".$alias.".content,'$.total'))='NULL'",
            'params' => [UnifiedGradingContract::VERSION]];
    }
    public static function label(int $academicCount, int $neutralCount): string
    {
        if ($academicCount > 0 && $neutralCount > 0) return 'Historical assessment records; neutral draft - policy pending';
        if ($academicCount > 0) return 'Historical assessment records - authority not inferred';
        if ($neutralCount > 0) return 'Neutral draft - policy pending';
        return 'No supported grading/minutes record';
    }
    private static function alias(string $value): void
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $value)) throw new \InvalidArgumentException('INVALID_SQL_ALIAS');
    }
}
