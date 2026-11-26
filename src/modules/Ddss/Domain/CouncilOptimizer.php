<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Ddss\Domain;

/** Bounded deterministic feasibility search. No claim of globally optimal assignment. */
final class CouncilOptimizer
{
    public const ALGORITHM_VERSION = '1.1.0';

    public function recommend(Snapshot $s, CouncilPolicy $policy, array $registrationIds, bool $optimizeBalance = false, string $balanceTrack = 'council'): array
    {
        if (!in_array($balanceTrack, ['council', 'supervision'], true)) {
            throw new DdssException('INVALID_INPUT');
        }
        if ($policy->policyProvenance !== null && ($policy->policyProvenance['snapshot_id'] ?? null) !== $s->id) {
            throw new DdssException('POLICY_REVALIDATION_REQUIRED');
        }

        $hasExpertise = $policy->expertiseScores !== [];
        $hasSchedule = $policy->registrationSlots !== [] || $policy->lecturerBusySlots !== [];

        $hardConstraints = [
            'REVIEWED_ROLE_ELIGIBILITY',
            'ACTIVE_CANDIDATE',
            'EXACT_RANK',
            'CONFIGURED_SUPERVISOR_EXCLUSION',
            'UNIQUE_MEMBER',
            'SHARED_ADDITIONAL_CAPACITY',
        ];
        if ($policy->registrationSlots !== []) {
            $hardConstraints[] = 'SCHEDULE_SLOT_NO_DOUBLE_BOOKING';
        }

        $softConstraints = [
            ['criterion' => 'BALANCE_ADDITIONAL_ASSIGNMENTS', 'method' => 'CANDIDATE_ORDER', 'optimality' => 'NOT_PROVEN'],
        ];
        if ($optimizeBalance) {
            $softConstraints[] = [
                'criterion' => 'BALANCE_EXISTING_PLUS_ADDITIONAL_COUNCIL_COUNTS',
                'method' => 'BOUNDED_SINGLE_MOVE_DESCENT',
                'optimality' => 'GLOBAL_NOT_PROVEN',
            ];
        }
        if ($hasExpertise) {
            $softConstraints[] = [
                'criterion' => 'MAXIMIZE_REVIEWED_EXPERTISE_ALIGNMENT',
                'method' => 'DETERMINISTIC_TIE_BREAK',
                'optimality' => 'NOT_PROVEN',
            ];
        }

        $constraints = [
            'algorithm_version' => self::ALGORITHM_VERSION,
            'hard_constraints' => $hardConstraints,
            'soft_constraints' => $softConstraints,
        ];

        $ids = Input::ids($registrationIds);
        if (count($ids) > 50) {
            throw new DdssException('INVALID_INPUT');
        }
        $regs = [];
        foreach ($s->rows['registrations'] as $r) {
            $regs[(int)$r['id']] = $r;
        }
        $lecturers = [];
        foreach ($s->rows['lecturers'] as $l) {
            $lecturers[(int)$l['id']] = $l;
        }

        $busyLookup = [];
        foreach ($policy->lecturerBusySlots as $lid => $slots) {
            foreach ($slots as $slot) {
                $busyLookup[$lid][$slot] = true;
            }
        }

        $roles = $policy->roles;
        ksort($roles, SORT_STRING);
        $tasks = [];
        $violations = [];
        $relationshipChecks = [];
        $regViolations = [];

        foreach ($ids as $id) {
            if (!isset($regs[$id])) {
                throw new DdssException('ACCESS_DENIED');
            }
            $relation = $policy->relationshipEvidence[$id] ?? [];
            $verified = ($relation['verified'] ?? null) === true
                && ($relation['student_id'] ?? null) === (int)$regs[$id]['student_id']
                && ($relation['supervisor_id'] ?? null) === (int)$regs[$id]['lecturer_id']
                && is_string($relation['source_reference'] ?? null)
                && trim($relation['source_reference']) !== ''
                && in_array($relation['status'] ?? null, ['CLEAR', 'CONFLICT'], true);
            $relationshipChecks[$id] = $verified ? $relation['status'] : 'NOT_VERIFIABLE';
            if ($relationshipChecks[$id] === 'CONFLICT') {
                $violations[] = ['registration_id' => $id, 'code' => 'SUPERVISOR_STUDENT_KINSHIP_CONFLICT'];
                $regViolations[$id][] = 'SUPERVISOR_STUDENT_KINSHIP_CONFLICT';
            }

            if (in_array($regs[$id]['status'], ['cancelled', 'rejected'], true)) {
                $violations[] = ['registration_id' => $id, 'code' => 'INELIGIBLE_REGISTRATION'];
                $regViolations[$id][] = 'INELIGIBLE_REGISTRATION';
            }

            $slot = $policy->registrationSlots[$id] ?? null;

            foreach ($roles as $role => $rule) {
                $preSlotCandidates = [];
                $candidates = [];
                foreach (Input::ids($rule['eligible_ids']) as $lid) {
                    $l = $lecturers[$lid] ?? null;
                    if (
                        !$l
                        || (int)$l['is_active'] !== 1
                        || $l['account_status'] !== 'active'
                        || !in_array($l['academic_rank'], $rule['ranks'], true)
                        || ($policy->maxAdditional[$lid] ?? 0) < 1
                    ) {
                        continue;
                    }
                    if (in_array($role, $policy->forbiddenSupervisorRoles, true) && $lid === (int)$regs[$id]['lecturer_id']) {
                        continue;
                    }
                    $preSlotCandidates[] = $lid;
                    if ($slot !== null && isset($busyLookup[$lid][$slot])) {
                        continue;
                    }
                    $candidates[] = $lid;
                }
                if (!$candidates) {
                    if ($slot !== null && $preSlotCandidates) {
                        $violations[] = ['registration_id' => $id, 'role' => $role, 'code' => 'SCHEDULE_CONFLICT_NO_CANDIDATE', 'slot' => $slot];
                        $regViolations[$id][] = 'SCHEDULE_CONFLICT_NO_CANDIDATE';
                    } else {
                        $violations[] = ['registration_id' => $id, 'role' => $role, 'code' => 'NO_ELIGIBLE_CANDIDATE'];
                        $regViolations[$id][] = 'NO_ELIGIBLE_CANDIDATE';
                    }
                }
                $tasks[] = ['registration_id' => $id, 'role' => $role, 'slot' => $slot, 'candidates' => $candidates];
            }
        }

        // Necessary capacity certificates; they prove infeasibility without claiming a complete Hall test.
        $pool = [];
        $rolePools = [];
        $roleNeeds = [];
        foreach ($tasks as $task) {
            $role = $task['role'];
            $roleNeeds[$role] = ($roleNeeds[$role] ?? 0) + 1;
            foreach ($task['candidates'] as $lid) {
                $pool[$lid] = true;
                $rolePools[$role][$lid] = true;
            }
        }
        $available = array_sum(array_intersect_key($policy->maxAdditional, $pool));
        if ($available < count($tasks)) {
            $violations[] = ['code' => 'SHARED_CAPACITY_DEFICIT', 'requested_slots' => count($tasks), 'available_slots' => $available];
        }
        $bottleneckRoles = [];
        foreach ($roleNeeds as $role => $need) {
            $capacity = array_sum(array_intersect_key($policy->maxAdditional, $rolePools[$role] ?? []));
            if ($capacity < $need) {
                $violations[] = ['code' => 'ROLE_CAPACITY_DEFICIT', 'role' => $role, 'requested_slots' => $need, 'available_slots' => $capacity];
                $bottleneckRoles[] = ['role' => $role, 'requested_slots' => $need, 'available_slots' => $capacity, 'deficit' => $need - $capacity];
            }
        }

        $constraints['policy_provenance'] = $policy->policyProvenance;
        $constraints['relationship_checks'] = $relationshipChecks;
        $constraints['coi_status'] = in_array('CONFLICT', $relationshipChecks, true)
            ? 'CONFLICT'
            : (in_array('NOT_VERIFIABLE', $relationshipChecks, true) ? 'NOT_VERIFIABLE' : 'CONFIGURED_CHECKS_PASSED');
        $constraints['assurance_scope'] = 'CONFIGURED_RULES_ONLY_NOT_COI_FREE_CERTIFICATION';

        if ($violations) {
            return [
                'recommendations' => [],
                'feasible' => false,
                'violations' => $violations,
                'partial_diagnostics' => $this->buildPartialDiagnostics($ids, $tasks, $regViolations, $bottleneckRoles, $policy),
                'search_complete' => true,
                'policy_ref' => $policy->sourceRef,
            ] + $constraints;
        }

        $used = [];
        $assigned = [];
        $slotUsed = [];
        $nodes = 0;
        $truncated = false;

        $search = function (int $index) use (&$search, &$used, &$assigned, &$slotUsed, &$nodes, &$truncated, $tasks, $policy, $hasExpertise): bool {
            if ($index === count($tasks)) {
                return true;
            }
            $task = $tasks[$index];
            $rid = $task['registration_id'];
            $role = $task['role'];
            $slot = $task['slot'];
            $candidates = $task['candidates'];

            if ($hasExpertise) {
                $scores = $policy->expertiseScores[$rid] ?? [];
                usort($candidates, static fn(int $a, int $b): int => [($used[$a] ?? 0), -($scores[$a] ?? 0.0), $a] <=> [($used[$b] ?? 0), -($scores[$b] ?? 0.0), $b]);
            } else {
                usort($candidates, static fn(int $a, int $b): int => [($used[$a] ?? 0), $a] <=> [($used[$b] ?? 0), $b]);
            }

            foreach ($candidates as $lid) {
                if (
                    ($used[$lid] ?? 0) >= ($policy->maxAdditional[$lid] ?? 0)
                    || in_array($lid, $assigned[$rid] ?? [], true)
                    || ($slot !== null && isset($slotUsed[$lid][$slot]))
                ) {
                    continue;
                }
                if (++$nodes > $policy->searchLimit) {
                    $truncated = true;
                    return false;
                }
                $assigned[$rid][$role] = $lid;
                $used[$lid] = ($used[$lid] ?? 0) + 1;
                if ($slot !== null) {
                    $slotUsed[$lid][$slot] = true;
                }
                if ($search($index + 1)) {
                    return true;
                }
                unset($assigned[$rid][$role]);
                $used[$lid]--;
                if ($slot !== null) {
                    unset($slotUsed[$lid][$slot]);
                }
                if ($truncated) {
                    return false;
                }
            }
            return false;
        };

        $ok = $search(0);
        $out = [];
        $balance = null;

        if ($ok) {
            $existing = array_fill_keys(array_keys($lecturers), 0);
            $seen = [];
            if ($balanceTrack === 'council') {
                foreach ($s->rows['councils'] as $member) {
                    $lid = (int)$member['lecturer_id'];
                    $key = $member['id'] . ':' . $lid;
                    if (isset($existing[$lid]) && !isset($seen[$key])) {
                        $existing[$lid]++;
                        $seen[$key] = true;
                    }
                }
            } else {
                foreach ($s->rows['registrations'] as $registration) {
                    $lid = (int)$registration['lecturer_id'];
                    if (isset($existing[$lid]) && in_array($registration['status'], ['approved', 'in_progress'], true) && !in_array((int)$registration['id'], $ids, true)) {
                        $existing[$lid]++;
                    }
                }
            }

            $loads = $existing;
            foreach ($used as $lid => $n) {
                $loads[$lid] += $n;
            }
            $before = AssignmentMetrics::summarize($loads);
            $baselineExp = $hasExpertise ? $this->averageExpertise($tasks, $assigned, $policy->expertiseScores) : null;
            $checks = 0;
            $moves = 0;
            $complete = true;

            if ($optimizeBalance) {
                do {
                    $best = null;
                    $bestDelta = 0;
                    $bestExpGain = 0.0;
                    foreach ($tasks as $task) {
                        $rid = $task['registration_id'];
                        $role = $task['role'];
                        $slot = $task['slot'];
                        $from = $assigned[$rid][$role];
                        $scores = $policy->expertiseScores[$rid] ?? [];
                        foreach ($task['candidates'] as $to) {
                            if (++$checks > $policy->searchLimit) {
                                $complete = false;
                                break 2;
                            }
                            if (
                                $to === $from
                                || ($used[$to] ?? 0) >= ($policy->maxAdditional[$to] ?? 0)
                                || in_array($to, $assigned[$rid], true)
                                || ($slot !== null && isset($slotUsed[$to][$slot]))
                            ) {
                                continue;
                            }
                            $delta = 2 * ($loads[$to] - $loads[$from] + 1);
                            $expGain = $hasExpertise ? (($scores[$to] ?? 0.0) - ($scores[$from] ?? 0.0)) : 0.0;
                            $improves = $delta < $bestDelta || ($delta === $bestDelta && ($delta < 0 ? ($hasExpertise && $expGain > $bestExpGain + 1.0e-9) : ($hasExpertise && $delta === 0 && $expGain > $bestExpGain + 1.0e-9)));
                            if ($delta < 0 && ($best === null || $delta < $bestDelta || ($delta === $bestDelta && $hasExpertise && $expGain > $bestExpGain + 1.0e-9))) {
                                $bestDelta = $delta;
                                $bestExpGain = $expGain;
                                $best = [$rid, $role, $slot, $from, $to];
                            } elseif ($hasExpertise && $bestDelta === 0 && $delta === 0 && $expGain > $bestExpGain + 1.0e-9) {
                                $bestDelta = 0;
                                $bestExpGain = $expGain;
                                $best = [$rid, $role, $slot, $from, $to];
                            }
                        }
                    }
                    if (!$complete || $best === null) {
                        break;
                    }
                    [$rid, $role, $slot, $from, $to] = $best;
                    $assigned[$rid][$role] = $to;
                    $used[$from]--;
                    $used[$to] = ($used[$to] ?? 0) + 1;
                    $loads[$from]--;
                    $loads[$to]++;
                    if ($slot !== null) {
                        unset($slotUsed[$from][$slot]);
                        $slotUsed[$to][$slot] = true;
                    }
                    $moves++;
                } while (true);
            }

            $proposedExp = $hasExpertise ? $this->averageExpertise($tasks, $assigned, $policy->expertiseScores) : null;
            $balance = [
                'enabled' => $optimizeBalance,
                'objective' => 'MIN_SUM_SQUARED_EXISTING_PLUS_PROPOSED_' . strtoupper($balanceTrack) . '_COUNTS',
                'load_unit' => $balanceTrack,
                'baseline' => $before,
                'proposed' => AssignmentMetrics::summarize($loads),
                'moves' => $moves,
                'evaluated_moves' => $checks,
                'local_search_complete' => $optimizeBalance ? $complete : null,
                'optimality' => 'GLOBAL_NOT_PROVEN',
                'expertise_similarity' => $hasExpertise ? 'REVIEWED_EXPERTISE_SCORED' : 'NOT_CONFIGURED',
                'scheduling' => $hasSchedule ? 'SLOT_CONFLICT_CHECKED' : 'NOT_CONFIGURED',
            ];
            if ($hasExpertise) {
                $balance['baseline_avg_expertise'] = $baselineExp;
                $balance['proposed_avg_expertise'] = $proposedExp;
            }
        }

        if ($ok) {
            foreach ($ids as $id) {
                $out[] = ['registration_id' => $id, 'assignments' => $assigned[$id] ?? []];
            }
        }

        $result = [
            'recommendations' => $out,
            'feasible' => $ok ? true : ($truncated ? null : false),
            'violations' => $ok ? [] : [['code' => $truncated ? 'SEARCH_LIMIT_REACHED' : 'CONSTRAINTS_UNSATISFIABLE']],
            'balance_evaluation' => $balance,
            'search_complete' => !$truncated,
            'searched_nodes' => $nodes,
            'policy_ref' => $policy->sourceRef,
            'explanation' => 'Reviewed role eligibility, supervisor exclusions, unique members and additional capacities; optional bounded strict-improvement balancing of existing plus proposed council counts, not a global optimality guarantee.',
        ] + $constraints;

        if (!$ok && !$truncated) {
            $result['partial_diagnostics'] = $this->buildPartialDiagnostics($ids, $tasks, $regViolations, $bottleneckRoles, $policy);
        }

        return $result;
    }

    private function averageExpertise(array $tasks, array $assigned, array $expertiseScores): ?float
    {
        if (!$tasks) {
            return null;
        }
        $sum = 0.0;
        $count = 0;
        foreach ($tasks as $task) {
            $rid = $task['registration_id'];
            $role = $task['role'];
            $lid = $assigned[$rid][$role] ?? null;
            if ($lid === null) {
                continue;
            }
            $sum += (float)($expertiseScores[$rid][$lid] ?? 0.0);
            $count++;
        }
        return $count > 0 ? $sum / $count : null;
    }

    private function buildPartialDiagnostics(array $ids, array $tasks, array $regViolations, array $bottleneckRoles, CouncilPolicy $policy): array
    {
        $tasksByReg = [];
        foreach ($tasks as $task) {
            $tasksByReg[$task['registration_id']][] = $task;
        }
        $individuallyFeasible = [];
        $blocked = [];

        foreach ($ids as $rid) {
            $codes = array_values(array_unique($regViolations[$rid] ?? []));
            sort($codes, SORT_STRING);
            if ($codes) {
                $blocked[] = ['registration_id' => $rid, 'codes' => $codes];
                continue;
            }
            $regTasks = $tasksByReg[$rid] ?? [];
            $okOne = $this->isSingleRegistrationFeasible($regTasks, $policy->maxAdditional);
            if ($okOne) {
                $individuallyFeasible[] = $rid;
            } else {
                $blocked[] = ['registration_id' => $rid, 'codes' => ['NO_DISTINCT_ELIGIBLE_COMBINATION']];
            }
        }

        sort($individuallyFeasible, SORT_NUMERIC);
        usort($bottleneckRoles, static fn(array $a, array $b): int => strcmp((string)$a['role'], (string)$b['role']));

        return [
            'individually_feasible_ids' => $individuallyFeasible,
            'blocked_registrations' => $blocked,
            'bottleneck_roles' => $bottleneckRoles,
        ];
    }

    private function isSingleRegistrationFeasible(array $regTasks, array $maxAdditional): bool
    {
        $assigned = [];
        $nodes = 0;
        $solve = function (int $idx) use (&$solve, &$assigned, &$nodes, $regTasks, $maxAdditional): bool {
            if ($idx === count($regTasks)) {
                return true;
            }
            foreach ($regTasks[$idx]['candidates'] as $lid) {
                if (($maxAdditional[$lid] ?? 0) < 1 || in_array($lid, $assigned, true)) {
                    continue;
                }
                if (++$nodes > 2000) {
                    return false;
                }
                $assigned[$idx] = $lid;
                if ($solve($idx + 1)) {
                    return true;
                }
                unset($assigned[$idx]);
            }
            return false;
        };
        return $solve(0);
    }
}
