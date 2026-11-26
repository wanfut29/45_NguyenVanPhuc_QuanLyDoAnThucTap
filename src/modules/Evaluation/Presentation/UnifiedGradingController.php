<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Presentation;

use SmartThesis\Modules\Evaluation\Application\UnifiedGradingWorkflow;

final class UnifiedGradingController
{
    private const BASE_FIELDS = [
        'reg_id',
        'action',
        'csrf_token',
        'binding',
        'record_version',
        'request_key',
        'remark',
        'evidence_refs',
    ];

    private const SCORE_FIELDS = [
        'tp1',
        'tp2',
        'tp3',
        'supervisor',
        'chair',
        'secretary',
        'examiner',
        'at_enterprise',
        'penalty_level',
        'discrepancy_resolved',
    ];

    public function __construct(private readonly UnifiedGradingWorkflow $workflow) {}

    public function save(int $actor, string $method, bool $csrfValid, array $post): array
    {
        if ($actor <= 0) {
            return ['ok' => false, 'code' => 'AUTH_REQUIRED', 'http' => 401];
        }
        $reg = filter_var($post['reg_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        if ($method !== 'POST') {
            return ['ok' => false, 'code' => 'METHOD_NOT_ALLOWED', 'http' => 405];
        }
        if (!$csrfValid) {
            return $this->denied($reg, $actor, 'CSRF_INVALID', 403);
        }

        $action = $post['action'] ?? '';
        if (!is_string($action)) {
            return $this->denied($reg, $actor, 'INVALID_REQUEST', 422);
        }

        $allowedFields = in_array($action, ['compute', 'submit_score', 'finalize'], true)
            ? array_merge(self::BASE_FIELDS, self::SCORE_FIELDS)
            : self::BASE_FIELDS;

        if (array_diff(array_keys($post), $allowedFields)) {
            return $this->denied($reg, $actor, 'UNKNOWN_FIELD', 422);
        }

        $version = filter_var($post['record_version'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $refs = $post['evidence_refs'] ?? '';
        if (!is_string($refs) || strlen($refs) > 4000) {
            return $this->denied($reg, $actor, 'INVALID_EVIDENCE', 422);
        }
        $refsList = trim($refs) === '' ? [] : preg_split('/\R/', trim($refs));

        $input = [
            'binding' => $post['binding'] ?? null,
            'record_version' => $version === false ? null : $version,
            'request_key' => $post['request_key'] ?? null,
            'draft' => [
                'remark' => $post['remark'] ?? '',
                'evidence_refs' => $refsList,
            ],
        ];

        if ($action === 'compute' || $action === 'submit_score') {
            $input['scores'] = [
                'tp1' => $post['tp1'] ?? null,
                'tp2' => $post['tp2'] ?? null,
                'tp3' => $post['tp3'] ?? null,
                'supervisor' => $post['supervisor'] ?? null,
                'chair' => $post['chair'] ?? null,
                'secretary' => $post['secretary'] ?? null,
                'examiner' => $post['examiner'] ?? null,
                'at_enterprise' => !empty($post['at_enterprise']),
                'penalty_level' => (int) ($post['penalty_level'] ?? 0),
            ];
            if ($action === 'compute') {
                unset($input['draft']);
            }
        } elseif ($action === 'finalize' && array_key_exists('discrepancy_resolved', $post)) {
            $input['discrepancy_resolved'] = !empty($post['discrepancy_resolved']);
        }

        $result = $this->workflow->execute($reg, $actor, $action, $input);
        $result['http'] = $result['ok'] ? 200 : match ($result['code']) {
            'OBJECT_SCOPE_DENIED', 'SUPERVISOR_CANNOT_FINALIZE', 'COI_SUPERVISOR_IN_COUNCIL' => 403,
            'VERSION_CONFLICT', 'REPLAY_CONFLICT', 'SCOPE_CHANGED', 'REBIND_REQUIRED', 'LOCKED_RECORD_DENIED' => 409,
            default => 422,
        };

        return $result;
    }

    private function denied(int $reg, int $actor, string $code, int $http): array
    {
        return $this->workflow->deny($reg, $actor, $code) + ['http' => $http];
    }
}
