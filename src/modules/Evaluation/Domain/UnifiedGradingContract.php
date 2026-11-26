<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;
final class UnifiedGradingContract
{
    public const VERSION = 'UNIFIED_NEUTRAL_V1';
    public const KIND = 'UNIFIED_DRAFT';
    public static function canonical(array $value): string
    {
        if (!array_is_list($value)) ksort($value);
        foreach ($value as &$item) {
            if (is_array($item)) $item = json_decode(self::canonical($item), true, 512, JSON_THROW_ON_ERROR);
        }
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
    public static function fingerprint(array $value): string { return hash('sha256', self::canonical($value)); }
    /** Syntax only, not an approved academic maximum. */
    public static function decimal(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,8})?$/D', $value)) {
            throw new \DomainException('INVALID_DECIMAL');
        }
        return $value;
    }
    public static function dictionary(): array
    {
        return [
            'academic.registration.id' => ['positive_integer', false, 'registrations.id', 'PRIVATE'],
            'academic.assessment.type' => ['DATN|KLTN|TTTN|null', true, 'authority required; thesis split unresolved', 'PRIVATE'],
            'grading.policy.version' => ['string|null', true, 'verified resolver; never client', 'PRIVATE'],
            'grading.component.input_score' => ['exact_decimal|null', true, 'future approved rubric only', 'PRIVATE'],
            'grading.component.max_score' => ['exact_decimal|null', true, 'future approved policy only', 'PRIVATE'],
            'grading.marker_score.input_score' => ['exact_decimal|null', true, 'future individual record', 'PRIVATE'],
            'grading.marker_score.scorer_role' => ['string', false, 'server assignment', 'PRIVATE'],
            'grading.finalization.total' => ['exact_decimal|null', true, 'blocked; never default zero', 'PRIVATE'],
            'security.actor.assignment' => ['string', false, 'registration/council/setup relation', 'PRIVATE'],
            'audit.event.code' => ['string', false, 'server; no comment or PII', 'INTERNAL'],
            'export.template.version' => ['string', false, 'NEUTRAL_DRAFT_V1; not school template', 'PRIVATE'],
        ];
    }
    public static function draft(array $input): array
    {
        if (array_diff(array_keys($input), ['remark', 'evidence_refs'])) throw new \DomainException('UNKNOWN_FIELD');
        $remark = $input['remark'] ?? '';
        $refs = $input['evidence_refs'] ?? [];
        if (!is_string($remark) || !mb_check_encoding($remark, 'UTF-8') || mb_strlen($remark) > 20000 ||
            preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $remark)) throw new \DomainException('INVALID_REMARK');
        if (!is_array($refs) || !array_is_list($refs) || count($refs) > 30) throw new \DomainException('INVALID_EVIDENCE');
        foreach ($refs as $ref) {
            if (!is_string($ref) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,119}$/D', $ref)) {
                throw new \DomainException('INVALID_EVIDENCE');
            }
        }
        return ['remark' => trim($remark), 'evidence_refs' => array_values(array_unique($refs))];
    }
}
