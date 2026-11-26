<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\GradingPolicyResolver;
use SmartThesis\Modules\Evaluation\Domain\OfficialGradePersistenceInterface;
use SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369;
use SmartThesis\Modules\Evaluation\Domain\UnifiedGradingContract as Contract;
use SmartThesis\Modules\Evaluation\Domain\UnifiedGradingRepository;

final class UnifiedGradingWorkflow
{
    private const DRAFT_ACTIONS = ['save_draft', 'rebind_draft'];
    private const OFFICIAL_ACTIONS = ['compute', 'submit_score', 'finalize', 'official_export', 'unlock'];

    public function __construct(
        private readonly UnifiedGradingRepository $repo,
        private readonly GradingPolicyResolver $policies = new GradingPolicyResolver()
    ) {}

    private function context(int $registration, int $actor, bool $lock, string $action = ''): array
    {
        if ($registration <= 0 || $actor <= 0) {
            throw new \DomainException('OBJECT_SCOPE_DENIED');
        }
        $ctx = $this->repo->context($registration, $actor, $lock);
        if (!$ctx) {
            if ($action === 'unlock' && method_exists($this->repo, 'unlockContext')) {
                $unlockCtx = $this->repo->unlockContext($registration, $actor);
                if ($unlockCtx !== null) {
                    $unlockCtx['policy'] = $this->policies->resolve($unlockCtx['scope']);
                    $unlockCtx['binding'] = '';
                    return $unlockCtx;
                }
            }
            throw new \DomainException('OBJECT_SCOPE_DENIED');
        }
        if (($ctx['role'] ?? null) !== 'lecturer' || empty($ctx['assignment'])) {
            throw new \DomainException('OBJECT_SCOPE_DENIED');
        }
        $ctx['policy'] = $this->policies->resolve($ctx['scope']);
        $ctx['binding'] = Contract::fingerprint([
            'registration' => $registration,
            'actor' => $actor,
            'scope' => $ctx['scope'],
            'assignment' => $ctx['assignment'],
            'policy' => $ctx['policy'],
            'contract' => Contract::VERSION,
            'template' => 'NEUTRAL_DRAFT_V1',
        ]);

        return $ctx;
    }

    public function view(int $registration, int $actor): array
    {
        $view = $this->repo->transaction(function () use ($registration, $actor): array {
            try {
                $ctx = $this->context($registration, $actor, true);
                $history = $this->repo->history($registration, $actor);
                $last = $history ? $history[array_key_last($history)] : null;
                $matches = $last && hash_equals($ctx['binding'], $last['content']['binding']);
                $policyApproved = ($ctx['policy']['status'] ?? '') === 'POLICY_APPROVED';
                $total = $matches ? ($last['content']['total'] ?? null) : null;
                $scores = $matches ? ($last['content']['scores'] ?? null) : null;
                $workflowState = $ctx['locked']
                    ? 'LOCKED'
                    : ($matches ? (string) ($last['content']['workflow_state'] ?? 'DRAFT') : 'DRAFT');
                $ctx['can_request_unlock'] = (bool)($ctx['can_request_unlock'] ?? $ctx['locked']);

                return [
                    'registration_id' => $registration,
                    'context' => $ctx,
                    'record_version' => $last['version'] ?? 0,
                    'history_count' => count($history),
                    'scope_changed' => $last !== null && !$matches,
                    'draft' => $matches ? ($last['content']['draft'] ?? null) : null,
                    'scores' => $scores,
                    'total' => $total,
                    'workflow_state' => $workflowState,
                    'official_grading_enabled' => $policyApproved,
                    'public_projection' => ($ctx['locked'] && $total !== null && $policyApproved)
                        ? ['final_score' => $total, 'policy_version' => $ctx['policy']['version']]
                        : null,
                ];
            } catch (\DomainException $e) {
                $this->repo->audit($registration, $actor, 'GRADING_DENIED', ['code' => $e->getMessage()]);
                return ['error' => $e->getMessage()];
            }
        });

        if (isset($view['error'])) {
            throw new \DomainException($view['error']);
        }

        return $view;
    }

    public function execute(int $registration, int $actor, string $action, array $input): array
    {
        return $this->repo->transaction(function () use ($registration, $actor, $action, $input): array {
            try {
                $ctx = $this->context($registration, $actor, true, $action);
                $policyStatus = (string) ($ctx['policy']['status'] ?? 'POLICY_PENDING');

                if (!in_array($action, self::DRAFT_ACTIONS, true)) {
                    if ($policyStatus !== 'POLICY_APPROVED') {
                        throw new \DomainException($policyStatus);
                    }
                    if (!in_array($action, self::OFFICIAL_ACTIONS, true)) {
                        throw new \DomainException('UNSUPPORTED_ACTION');
                    }
                }

                if ($action === 'unlock') {
                    if (!in_array($ctx['role'] ?? '', ['dean', 'admin'], true)
                        || !($this->repo instanceof OfficialGradePersistenceInterface)) {
                        throw new \DomainException($ctx['locked'] ? 'OBJECT_SCOPE_DENIED' : 'RECORD_NOT_LOCKED');
                    }
                    $this->repo->unlockOfficialGrade($registration);
                    $this->repo->audit($registration, $actor, 'GRADING_UNLOCKED', [
                        'role' => $ctx['role'],
                        'remark' => trim((string)($input['remark'] ?? 'Mở khóa bảng điểm theo thẩm quyền')),
                    ]);
                    return [
                        'ok' => true,
                        'code' => 'GRADE_UNLOCKED',
                        'total' => null,
                    ];
                }
                if (!in_array($action, ['compute', 'official_export'], true) && $ctx['locked']) {
                    throw new \DomainException('LOCKED_RECORD_DENIED');
                }

                if ($action === 'compute') {
                    if (array_diff(array_keys($input), ['scores', 'binding', 'record_version', 'request_key'])) {
                        throw new \DomainException('UNKNOWN_FIELD');
                    }
                    $calc = $this->evaluateQd369Scores($ctx, $input['scores'] ?? null);
                    return [
                        'ok' => true,
                        'code' => 'SCORE_COMPUTED',
                        'total' => $calc['final'],
                        'calculation' => $calc,
                    ];
                }

                $history = $this->repo->history($registration, $actor);
                $last = $history ? $history[array_key_last($history)] : null;
                $matchesLast = $last && hash_equals($ctx['binding'], $last['content']['binding']);

                if ($action === 'official_export') {
                    if (!$matchesLast || !is_array($last['content']['scores'] ?? null)) {
                        throw new \DomainException('SCORE_REQUIRED_BEFORE_EXPORT');
                    }
                    return [
                        'ok' => true,
                        'code' => 'OFFICIAL_EXPORT_READY',
                        'total' => $last['content']['total'],
                        'calculation' => $last['content']['scores'],
                    ];
                }

                $allowedKeys = match ($action) {
                    'submit_score' => ['binding', 'record_version', 'request_key', 'draft', 'scores'],
                    'finalize' => ['binding', 'record_version', 'request_key', 'draft', 'discrepancy_resolved'],
                    default => ['binding', 'record_version', 'request_key', 'draft'],
                };
                if (array_diff(array_keys($input), $allowedKeys)) {
                    throw new \DomainException('UNKNOWN_FIELD');
                }

                $key = $input['request_key'] ?? null;
                $binding = $input['binding'] ?? null;
                $version = $input['record_version'] ?? null;
                if (!is_string($key) || !preg_match('/^[a-f0-9]{32,64}$/D', $key)
                    || !is_string($binding) || !preg_match('/^[a-f0-9]{64}$/D', $binding)
                    || !is_int($version) || $version < 0) {
                    throw new \DomainException('INVALID_REQUEST');
                }
                if (!hash_equals($ctx['binding'], $binding)) {
                    throw new \DomainException('SCOPE_CHANGED');
                }
                if ($action === 'finalize' && (!$matchesLast || !is_array($last['content']['scores'] ?? null))) {
                    throw new \DomainException('SCORE_REQUIRED_BEFORE_FINALIZE');
                }
                if (isset($input['draft']) && !is_array($input['draft'])) {
                    throw new \DomainException('INVALID_DRAFT');
                }

                $draft = Contract::draft($input['draft'] ?? []);
                if ($action === 'rebind_draft' && $draft !== ['remark' => '', 'evidence_refs' => []]) {
                    throw new \DomainException('REBIND_MUST_BE_EMPTY');
                }

                $calc = null;
                $extraHash = [];
                if ($action === 'submit_score') {
                    if (!empty($ctx['db_enforced']) && empty($ctx['official_ready'])) {
                        throw new \DomainException('PREREQUISITES_NOT_MET');
                    }
                    $calc = $this->evaluateQd369Scores($ctx, $input['scores'] ?? null, true);
                    $extraHash = $calc;
                } elseif ($action === 'finalize') {
                    $extraHash = ['discrepancy_resolved' => !empty($input['discrepancy_resolved'])];
                }

                $requestHash = Contract::fingerprint(['actor' => $actor, 'object' => $registration, 'key' => $key]);
                $payloadHash = Contract::fingerprint([
                    'action' => $action,
                    'binding' => $binding,
                    'version' => $version,
                    'draft' => $draft,
                    'extra' => $extraHash,
                ]);

                foreach ($history as $record) {
                    if (!hash_equals($record['content']['request_hash'], $requestHash)) {
                        continue;
                    }
                    if (!hash_equals($record['content']['payload_hash'], $payloadHash)) {
                        throw new \DomainException('REPLAY_CONFLICT');
                    }
                    return [
                        'ok' => true,
                        'code' => 'IDEMPOTENT_REPLAY',
                        'record_version' => $record['version'],
                        'total' => $record['content']['total'] ?? null,
                    ];
                }

                if (($last['version'] ?? 0) !== $version) {
                    throw new \DomainException('VERSION_CONFLICT');
                }

                $changed = $last && !hash_equals($last['content']['binding'], $binding);
                if ($changed && $action !== 'rebind_draft') {
                    throw new \DomainException('REBIND_REQUIRED');
                }
                if (!$changed && $action === 'rebind_draft') {
                    throw new \DomainException('REBIND_NOT_REQUIRED');
                }

                if ($action === 'submit_score') {
                    $workflowState = $calc['discrepancy'] ? 'FLAGGED' : 'SCORED';
                    $content = [
                        'contract' => Contract::VERSION,
                        'workflow_state' => $workflowState,
                        'binding' => $binding,
                        'scope' => $ctx['scope'],
                        'policy' => $ctx['policy'],
                        'assignment' => $ctx['assignment'],
                        'draft' => $draft,
                        'scores' => $calc,
                        'total' => $calc['final'],
                        'request_hash' => $requestHash,
                        'payload_hash' => $payloadHash,
                    ];
                    $saved = $this->repo->append($registration, $actor, $ctx['assignment'], $content);
                    if ($this->repo instanceof OfficialGradePersistenceInterface) {
                        $this->repo->persistOfficialGrade($registration, $calc, $draft['remark'], false);
                    }
                    $this->repo->audit($registration, $actor, 'GRADING_SCORE_SUBMITTED', [
                        'record_version' => $saved['version'],
                        'binding' => $binding,
                        'formula_code' => $calc['formula_code'],
                        'discrepancy' => $calc['discrepancy'],
                    ]);

                    return [
                        'ok' => true,
                        'code' => $calc['discrepancy'] ? 'SCORE_FLAGGED_DISCREPANCY' : 'SCORE_SUBMITTED',
                        'record_version' => $saved['version'],
                        'total' => $calc['final'],
                        'calculation' => $calc,
                    ];
                }

                if ($action === 'finalize') {
                    if (!$matchesLast || !is_array($last['content']['scores'] ?? null)) {
                        throw new \DomainException('SCORE_REQUIRED_BEFORE_FINALIZE');
                    }
                    $scores = $last['content']['scores'];
                    if (!empty($ctx['db_enforced'])) {
                        $assessorRole = (string) ($ctx['assessor_role'] ?? '');
                        if (!in_array($assessorRole, ['secretary', 'chair', 'examiner'], true)) {
                            throw new \DomainException('SUPERVISOR_CANNOT_FINALIZE');
                        }
                        if (!empty($scores['discrepancy']) && empty($ctx['discrepancy_approved'])) {
                            throw new \DomainException('DISCREPANCY_APPROVAL_REQUIRED');
                        }
                    }
                    if (!empty($scores['discrepancy']) && empty($input['discrepancy_resolved'])) {
                        throw new \DomainException('DISCREPANCY_RESOLUTION_REQUIRED');
                    }
                    $finalRemark = $draft['remark'] !== '' ? $draft['remark'] : (string) ($last['content']['draft']['remark'] ?? '');
                    $finalRefs = $draft['evidence_refs'] !== [] ? $draft['evidence_refs'] : ($last['content']['draft']['evidence_refs'] ?? []);
                    $content = [
                        'contract' => Contract::VERSION,
                        'workflow_state' => 'FINALIZED',
                        'binding' => $binding,
                        'scope' => $ctx['scope'],
                        'policy' => $ctx['policy'],
                        'assignment' => $ctx['assignment'],
                        'draft' => ['remark' => $finalRemark, 'evidence_refs' => $finalRefs],
                        'scores' => $scores,
                        'total' => $scores['final'],
                        'discrepancy_resolved' => !empty($input['discrepancy_resolved']),
                        'request_hash' => $requestHash,
                        'payload_hash' => $payloadHash,
                    ];
                    $saved = $this->repo->append($registration, $actor, $ctx['assignment'], $content);
                    if ($this->repo instanceof OfficialGradePersistenceInterface) {
                        $this->repo->persistOfficialGrade($registration, $scores, $finalRemark, true);
                    }
                    $this->repo->audit($registration, $actor, 'GRADING_FINALIZED', [
                        'record_version' => $saved['version'],
                        'binding' => $binding,
                        'formula_code' => $scores['formula_code'] ?? null,
                    ]);

                    return [
                        'ok' => true,
                        'code' => 'GRADE_FINALIZED',
                        'record_version' => $saved['version'],
                        'total' => $scores['final'],
                        'calculation' => $scores,
                    ];
                }

                $content = [
                    'contract' => Contract::VERSION,
                    'workflow_state' => 'DRAFT',
                    'binding' => $binding,
                    'scope' => $ctx['scope'],
                    'policy' => $ctx['policy'],
                    'assignment' => $ctx['assignment'],
                    'draft' => $draft,
                    'total' => null,
                    'request_hash' => $requestHash,
                    'payload_hash' => $payloadHash,
                ];
                $saved = $this->repo->append($registration, $actor, $ctx['assignment'], $content);
                $this->repo->audit($registration, $actor, $changed ? 'GRADING_SCOPE_REBOUND' : 'GRADING_DRAFT_SAVED', [
                    'record_version' => $saved['version'],
                    'binding' => $binding,
                ]);

                return [
                    'ok' => true,
                    'code' => 'DRAFT_SAVED',
                    'record_version' => $saved['version'],
                    'total' => null,
                ];
            } catch (\DomainException $e) {
                $this->repo->audit($registration, $actor, 'GRADING_DENIED', ['code' => $e->getMessage()]);
                return ['ok' => false, 'code' => $e->getMessage(), 'total' => null];
            }
        });
    }

    public function deny(int $registration, int $actor, string $code): array
    {
        return $this->repo->transaction(function () use ($registration, $actor, $code): array {
            $this->repo->audit($registration, $actor, 'GRADING_DENIED', ['code' => $code]);
            return ['ok' => false, 'code' => $code, 'total' => null];
        });
    }

    public function export(int $registration, int $actor, bool $official = false): array
    {
        if (!$official) {
            return ['ok' => true, 'code' => 'DRAFT_NOT_OFFICIAL', 'view' => $this->view($registration, $actor)];
        }

        $view = $this->view($registration, $actor);
        $policyStatus = (string) ($view['context']['policy']['status'] ?? 'POLICY_PENDING');
        if ($policyStatus !== 'POLICY_APPROVED') {
            return ['ok' => false, 'code' => $policyStatus, 'total' => null];
        }
        if (($view['total'] ?? null) === null) {
            return ['ok' => false, 'code' => 'SCORE_REQUIRED_BEFORE_EXPORT', 'total' => null];
        }

        return ['ok' => true, 'code' => 'OFFICIAL_EXPORT_READY', 'view' => $view];
    }

    /**
     * @return array<string, mixed>
     */
    private function evaluateQd369Scores(array $ctx, mixed $rawScores, bool $requireVerifiedEnterprise = false): array
    {
        if (!is_array($rawScores)) {
            throw new \DomainException('INVALID_SCORES_PAYLOAD');
        }

        $scope = $ctx['scope'] ?? [];
        $isInternship = (($scope['source_type'] ?? '') === 'internship')
            || (($scope['assessment_type'] ?? '') === 'TTTN');
        $atEnterprise = !empty($rawScores['at_enterprise']);

        $tp1Raw = $rawScores['tp1'] ?? null;
        $tp1 = ($tp1Raw !== null && $tp1Raw !== '')
            ? OfficialGradingPolicyQd369::score($tp1Raw)
            : null;
        if (!empty($ctx['db_enforced'])) {
            $lockedEntTp1 = $ctx['locked_enterprise_tp1'] ?? null;
            if ($lockedEntTp1 !== null) {
                $tp1 = OfficialGradingPolicyQd369::score($lockedEntTp1);
                $atEnterprise = true;
            } elseif ($atEnterprise) {
                if ($requireVerifiedEnterprise) {
                    throw new \DomainException('PREREQUISITES_NOT_MET');
                }
                $tp1 = null;
            } else {
                $tp1 = null;
            }
        }
        $tp2 = OfficialGradingPolicyQd369::score($rawScores['tp2'] ?? null);
        $tp3 = OfficialGradingPolicyQd369::score($rawScores['tp3'] ?? null);

        $assessors = [
            'supervisor' => $rawScores['supervisor'] ?? null,
            'examiner' => $rawScores['examiner'] ?? null,
        ];
        if (!$isInternship) {
            $assessors['chair'] = $rawScores['chair'] ?? null;
            $assessors['secretary'] = $rawScores['secretary'] ?? null;
        }

        $penaltyLevel = (int) ($rawScores['penalty_level'] ?? 0);
        $disciplinaryFailure = !empty($rawScores['disciplinary_failure']);

        return OfficialGradingPolicyQd369::calculate(
            $isInternship,
            $atEnterprise,
            $tp1,
            $tp2,
            $tp3,
            $assessors,
            $penaltyLevel,
            $disciplinaryFailure
        );
    }
}
