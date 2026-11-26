<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Ddss\Domain;

final class FunnelCalculator
{
    private function metric(int $eligible, int $completed, int $missing = 0): array
    {
        return ['eligible' => $eligible, 'completed' => $completed, 'missing' => $missing, 'rate' => $eligible === 0 ? null : $completed / $eligible];
    }

    private function parseSqlTimestamp(string $stamp, \DateTimeZone $tz): \DateTimeImmutable
    {
        $format = str_contains($stamp, '.') ? '!Y-m-d H:i:s.u' : '!Y-m-d H:i:s';
        $normalizedStamp = preg_replace_callback('/\.([0-9]{1,6})$/', static fn(array $m): string => '.' . str_pad($m[1], 6, '0'), $stamp);
        $parsed = \DateTimeImmutable::createFromFormat($format, (string)$normalizedStamp, $tz);
        if (
            !$parsed
            || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]{1,6})?$/D', $stamp)
            || $parsed->format(str_contains($stamp, '.') ? 'Y-m-d H:i:s.u' : 'Y-m-d H:i:s') !== $normalizedStamp
        ) {
            throw new DdssException('DATA_UNAVAILABLE');
        }
        return $parsed;
    }

    private function parseDate(mixed $value, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        if (!$value) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$value, $tz);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new DdssException('DATA_UNAVAILABLE');
        }
        return $date->setTime(23, 59, 59);
    }

    private function median(array $numbers): float|int|null
    {
        $n = count($numbers);
        if ($n === 0) {
            return null;
        }
        sort($numbers, SORT_NUMERIC);
        $mid = intdiv($n, 2);
        return $n % 2 === 1 ? $numbers[$mid] : ($numbers[$mid - 1] + $numbers[$mid]) / 2.0;
    }

    public function calculate(Snapshot $s, ?WarningPolicy $policy = null): array
    {
        $regs = $s->rows['registrations'];
        $active = array_values(array_filter($regs, static fn(array $r): bool => !in_array($r['status'], ['rejected', 'cancelled'], true)));
        $topics = $s->rows['topics'];
        $intern = array_values(array_filter($active, static fn(array $r): bool => $r['type'] === 'internship'));
        $internStates = [];
        foreach ($s->rows['internships'] as $i) {
            $internStates[(int)$i['registration_id']][] = $i['status'];
        }
        $ic = 0;
        $im = 0;
        foreach ($intern as $r) {
            $states = $internStates[(int)$r['id']] ?? [];
            if (!$states) {
                $im++;
            }
            if (in_array('completed', $states, true)) {
                $ic++;
            }
        }
        $count = static fn(array $rows, callable $predicate): int => count(array_filter($rows, $predicate));
        $gates = [
            'topic_approval' => $this->metric(count($topics), $count($topics, static fn(array $t): bool => $t['approval_status'] === 'approved')),
            'student_topic_matching' => $this->metric(count($regs), $count($regs, static fn(array $r): bool => in_array($r['status'], ['approved', 'in_progress', 'completed'], true))),
            'proposal_submission' => $this->metric(count($active), $count($active, static fn(array $r): bool => $r['outline_status'] === 'approved')),
            'enterprise_internship' => $this->metric(count($intern), $ic, $im) + ['applicability' => 'INTERNSHIP_ONLY'],
            'pre_defense_eligibility' => $this->metric(count($active), $count($active, static fn(array $r): bool => (int)($r['eligible_for_defense'] ?? 0) === 1), $count($active, static fn(array $r): bool => !isset($r['eligible_for_defense']))) + ['meaning' => 'RECORDED_CORE_FLAG_ONLY'],
            'defense_completion' => $this->metric(count($active), $count($active, static fn(array $r): bool => $r['status'] === 'completed' && $r['grading_status'] === 'finalized')),
        ];

        $warnings = [];
        $allPhaseWarnings = 0;
        $byId = [];
        foreach ($active as $r) {
            $byId[(int)$r['id']] = $r;
        }
        $tz = $s->asOf->getTimezone();
        $phaseGroups = [];

        foreach ($s->rows['milestones'] as $m) {
            $regId = (int)$m['reg_id'];
            if (!isset($byId[$regId]) || $byId[$regId]['type'] !== 'thesis') {
                continue;
            }
            $order = (int)($m['phase_order'] ?? 0);
            if ($order < 1) {
                continue;
            }

            $deadline = $this->parseDate($m['deadline_date'] ?? null, $tz);
            $submittedAt = isset($m['submitted_at']) && $m['submitted_at'] !== null
                ? $this->parseSqlTimestamp((string)$m['submitted_at'], $tz)
                : null;
            $reviewedAt = isset($m['reviewed_at']) && $m['reviewed_at'] !== null
                ? $this->parseSqlTimestamp((string)$m['reviewed_at'], $tz)
                : null;

            $phaseCodes = [];
            $evRef = 'thesis_milestones:' . $m['id'];
            if ($deadline === null) {
                $phaseCodes[] = 'DEADLINE_UNAVAILABLE';
            } else {
                if (($m['status'] ?? '') === 'rejected') {
                    $phaseCodes[] = 'PROPOSAL_REVISION_REQUIRED';
                }
                if (in_array($m['status'] ?? '', ['submitted', 'approved'], true) && $submittedAt === null) {
                    $phaseCodes[] = 'SUBMISSION_TIMESTAMP_UNAVAILABLE';
                } elseif ($submittedAt !== null) {
                    if ($submittedAt > $deadline) {
                        $phaseCodes[] = 'SUBMITTED_LATE';
                    }
                } elseif ($s->asOf > $deadline) {
                    $phaseCodes[] = 'OVERDUE';
                } elseif ($policy && $s->asOf >= $deadline->modify('-' . $policy->nearDeadlineDays . ' days')) {
                    $phaseCodes[] = 'NEAR_DEADLINE';
                }
            }

            if ($order === 1) {
                foreach ($phaseCodes as $code) {
                    $warnings[] = ['code' => $code, 'registration_id' => $regId, 'evidence_ref' => $evRef];
                }
            }
            $allPhaseWarnings += count($phaseCodes);

            if (!isset($phaseGroups[$order])) {
                $phaseName = trim((string)($m['phase_name'] ?? ''));
                $phaseGroups[$order] = [
                    'phase_order' => $order,
                    'phase_name' => $phaseName !== '' ? $phaseName : "Giai đoạn {$order}",
                    'total' => 0,
                    'submitted' => 0,
                    'approved' => 0,
                    'rejected' => 0,
                    'overdue' => 0,
                    'submitted_late' => 0,
                    'near_deadline' => 0,
                    'missing_deadline' => 0,
                    'turnarounds' => [],
                    'items' => [],
                ];
            }
            $grp =& $phaseGroups[$order];
            $grp['total']++;
            $st = (string)($m['status'] ?? '');
            if ($submittedAt !== null || in_array($st, ['submitted', 'approved'], true)) {
                $grp['submitted']++;
            }
            if ($st === 'approved') {
                $grp['approved']++;
            }
            if ($st === 'rejected') {
                $grp['rejected']++;
            }
            if (in_array('OVERDUE', $phaseCodes, true)) {
                $grp['overdue']++;
            }
            if (in_array('SUBMITTED_LATE', $phaseCodes, true)) {
                $grp['submitted_late']++;
            }
            if (in_array('NEAR_DEADLINE', $phaseCodes, true)) {
                $grp['near_deadline']++;
            }
            if ($deadline === null) {
                $grp['missing_deadline']++;
            }
            $turnaround = ($submittedAt !== null && $reviewedAt !== null && $reviewedAt >= $submittedAt)
                ? $reviewedAt->getTimestamp() - $submittedAt->getTimestamp()
                : null;
            if ($turnaround !== null) {
                $grp['turnarounds'][] = $turnaround;
            }
            $grp['items'][] = [
                'evidence_ref' => $evRef,
                'registration_id' => $regId,
                'deadline' => $m['deadline_date'] ?? null,
                'submitted_at' => $m['submitted_at'] ?? null,
                'reviewed_at' => $m['reviewed_at'] ?? null,
                'review_turnaround_seconds' => $turnaround,
                'status' => $st,
                'warning_codes' => $phaseCodes,
            ];
            unset($grp);
        }

        ksort($phaseGroups, SORT_NUMERIC);
        $milestonePhases = [];
        foreach ($phaseGroups as $grp) {
            $turnarounds = $grp['turnarounds'];
            unset($grp['turnarounds']);
            $grp['review_turnaround_observed_count'] = count($turnarounds);
            $grp['median_review_turnaround_seconds'] = $this->median($turnarounds);
            $milestonePhases[] = $grp;
        }

        $evidence = [];
        $warningIndex = [];
        foreach ($warnings as $w) {
            $warningIndex[$w['evidence_ref']][] = $w['code'];
        }
        foreach ($gates as $stage => $metric) {
            $refs = match ($stage) {
                'topic_approval' => array_map(static fn(array $t): string => 'topics:' . $t['id'], $topics),
                'enterprise_internship' => array_map(static fn(array $i): string => 'enterprise_internships:' . $i['id'], $s->rows['internships']),
                default => array_map(static fn(array $r): string => 'registrations:' . $r['id'], $stage === 'student_topic_matching' ? $regs : $active),
            };
            $milestones = [];
            if ($stage === 'proposal_submission') {
                foreach ($s->rows['milestones'] as $m) {
                    if (!isset($byId[(int)$m['reg_id']]) || $byId[(int)$m['reg_id']]['type'] !== 'thesis' || (int)$m['phase_order'] !== 1) {
                        continue;
                    }
                    $codes = $warningIndex['thesis_milestones:' . $m['id']] ?? [];
                    $unknown = !$m['deadline_date'] || in_array('SUBMISSION_TIMESTAMP_UNAVAILABLE', $codes, true) || $m['status'] === 'rejected';
                    $milestones[] = [
                        'evidence_ref' => 'thesis_milestones:' . $m['id'],
                        'registration_id' => (int)$m['reg_id'],
                        'deadline_timezone' => $tz->getName(),
                        'deadline' => $m['deadline_date'],
                        'submitted_at' => $m['submitted_at'],
                        'overdue' => $unknown ? null : in_array('OVERDUE', $codes, true),
                        'submitted_late' => in_array('SUBMITTED_LATE', $codes, true),
                        'warning_codes' => $codes,
                        'status' => $m['status'],
                        'duration_seconds' => null,
                        'duration_status' => 'START_EVENT_UNAVAILABLE',
                    ];
                }
            }
            $evidence[$stage] = [
                'status' => $metric['eligible'] === 0 ? 'NO_OBSERVED_COHORT' : ($metric['completed'] === $metric['eligible'] ? 'OBSERVED_COMPLETE' : 'OBSERVED_INCOMPLETE'),
                'uncompleted_observed' => $metric['eligible'] - $metric['completed'],
                'bottleneck_indicator' => $metric['eligible'] > 0 ? 1 - $metric['rate'] : null,
                'bottleneck_basis' => 'UNCOMPLETED_SHARE_NOT_CAUSAL_OR_WAIT_TIME_ESTIMATE',
                'duration_seconds' => null,
                'duration_status' => 'START_END_EVENT_HISTORY_UNAVAILABLE',
                'evidence_refs' => $refs,
                'milestones' => $milestones,
                'deadline_status' => $stage === 'proposal_submission' && array_filter($milestones, static fn(array $m): bool => $m['deadline'] !== null) ? 'PARTIAL_OBSERVED_THESIS_PHASE1_ONLY' : 'UNAVAILABLE',
                'missing_data_status' => $metric['missing'] > 0 ? 'MISSING_RELATED_RECORDS' : 'NO_COMPLETENESS_CLAIM_BEYOND_OBSERVED_ROWS',
            ];
        }

        return [
            'observed_unique_students' => count(array_unique(array_column($regs, 'student_id'))),
            'population_units' => ['topic_approval' => 'TOPIC_RECORDS', 'remaining_gates' => 'REGISTRATION_RECORDS'],
            'stage_evidence' => $evidence,
            'warning_method' => 'TRANSPARENT_DEADLINE_RULES_NOT_ML_PREDICTION',
            'gates' => $gates,
            'sla_warnings' => $warnings,
            'milestone_phases' => $milestonePhases,
            'all_phase_warning_count' => $allPhaseWarnings,
            'warning_policy' => $policy?->sourceRef,
            'limitations' => ['NO_FIRST_ATTEMPT_HISTORY', 'NO_UNIVERSITY_WIDE_UNMATCHED_DENOMINATOR', 'NO_AUTOMATIC_ELIGIBILITY_DECISION'],
        ];
    }
}
