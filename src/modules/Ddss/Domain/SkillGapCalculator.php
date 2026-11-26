<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Ddss\Domain;

final class SkillGapCalculator
{
    private function mapped(array $labels, ReviewedSkillMap $map): array
    {
        $known = [];
        $unknown = [];
        foreach ($labels as $label) {
            $canonical = $map->canonical($label);
            if ($canonical === null) {
                $unknown[] = $label;
            } else {
                $known[] = $canonical;
            }
        }
        $known = array_values(array_unique($known));
        sort($known, SORT_STRING);
        sort($unknown, SORT_STRING);
        return [$known, $unknown];
    }

    public function calculate(Snapshot $s, ReviewedSkillMap $map, ?SkillSimilarityPort $similarity = null): array
    {
        if ($map->facultyId !== $s->scope->facultyId || $map->roundId !== $s->scope->roundId) {
            throw new DdssException('ACCESS_DENIED');
        }
        $allowed = array_fill_keys(array_map('intval', $s->scope->topicIds), true);
        foreach (array_keys($map->topicRequirements) as $id) {
            if (!isset($allowed[$id])) {
                throw new DdssException('ACCESS_DENIED');
            }
        }
        $skills = [];
        foreach ($s->rows['skills'] as $skill) {
            $skills[(int)$skill['user_id']][] = $skill['skill_name'];
        }
        [$enterprise, $enterpriseUnknown] = $this->mapped($map->enterpriseRequirements, $map);
        $results = [];
        $distribution = [];
        $skillDistribution = [];
        $unmappedTopics = 0;
        $groups = [];
        $gapCounts = [];
        $withoutDeclarations = 0;

        foreach ($s->rows['topics'] as $t) {
            $distribution[$t['type']] = ($distribution[$t['type']] ?? 0) + 1;
            if (!isset($map->topicRequirements[(int)$t['id']])) {
                $unmappedTopics++;
                continue;
            }
            [$mapped, $unmapped] = $this->mapped($map->topicRequirements[(int)$t['id']], $map);
            foreach ($mapped as $skill) {
                $skillDistribution[$skill] = ($skillDistribution[$skill] ?? 0) + 1;
            }
            if ($unmapped) {
                $unmappedTopics++;
            } elseif ($mapped) {
                $key = Input::hash($mapped);
                $groups[$key]['skills'] = $mapped;
                $groups[$key]['topic_ids'][] = (int)$t['id'];
            }
        }
        ksort($distribution);
        ksort($skillDistribution);

        $anySemanticDegraded = false;
        $anySemanticMeasured = false;

        foreach ($s->rows['registrations'] as $reg) {
            [$have, $unknown] = $this->mapped($skills[(int)$reg['student_id']] ?? [], $map);
            $requirements = $map->topicRequirements[(int)$reg['topic_id']] ?? null;
            [$required, $unmapped] = $this->mapped($requirements ?? [], $map);
            $observed = isset($skills[(int)$reg['student_id']]);
            $included = !in_array($reg['status'], ['cancelled', 'rejected'], true);
            if ($included && !$observed) {
                $withoutDeclarations++;
            }
            $missing = array_values(array_diff($required, $have));
            $matched = array_values(array_intersect($required, $have));
            if ($included && $observed) {
                foreach ($missing as $label) {
                    $gapCounts[$label] = ($gapCounts[$label] ?? 0) + 1;
                }
            }

            $entry = [
                'evidence_status' => $observed ? 'SELF_DECLARATIONS_OBSERVED' : 'NO_DECLARATIONS_AVAILABLE',
                'included_in_aggregate' => $included,
                'verified_skill_evidence' => 'NOT_AVAILABLE',
                'evidence_ref' => 'user_skills:user:' . $reg['student_id'],
                'requirement_ref' => $map->sourceRef,
                'registration_id' => (int)$reg['id'],
                'source' => 'SELF_DECLARED',
                'matched' => $matched,
                'missing_self_declarations' => $missing,
                'unmapped_self_declarations' => $unknown,
                'unmapped_requirements' => $unmapped,
                'topic_coverage' => $observed && $requirements !== null && $required && !$unmapped ? count($matched) / count($required) : null,
                'partner_requirement_coverage' => $observed && $enterprise && !$enterpriseUnknown ? count(array_intersect($enterprise, $have)) / count($enterprise) : null,
            ];

            if ($similarity !== null && $unknown && $missing) {
                $sim = $similarity->compareLabels($unknown, $missing);
                if (($sim['status'] ?? '') === 'DEGRADED_UNAVAILABLE') {
                    $anySemanticDegraded = true;
                    $entry['advisory_semantic_matches'] = [];
                } else {
                    $anySemanticMeasured = true;
                    $entry['advisory_semantic_matches'] = $sim['matches'] ?? [];
                }
            }

            $results[] = $entry;
        }

        ksort($groups, SORT_STRING);
        ksort($gapCounts, SORT_STRING);
        foreach ($groups as &$group) {
            sort($group['topic_ids'], SORT_NUMERIC);
        }
        unset($group);

        $semanticStatus = 'NOT_CONFIGURED';
        if ($similarity !== null) {
            $semanticStatus = $anySemanticDegraded && !$anySemanticMeasured
                ? 'DEGRADED_UNAVAILABLE'
                : 'ADVISORY_LOCAL_EMBEDDING_MEASURED';
        }

        $out = [
            'aggregate_unit' => 'ACTIVE_REGISTRATION_RECORDS_WITH_OBSERVED_SELF_DECLARATIONS',
            'taxonomy_groups' => array_values($groups),
            'grouping_method' => 'EXACT_CANONICAL_REQUIREMENT_SET_NOT_SEMANTIC_CLUSTERING',
            'aggregate_missing_self_declarations' => $gapCounts,
            'active_registrations_without_declarations' => $withoutDeclarations,
            'alignments' => $results,
            'topic_distribution' => $distribution,
            'topic_skill_distribution' => $skillDistribution,
            'unmapped_topics' => $unmappedTopics,
            'enterprise_unmapped' => $enterpriseUnknown,
            'source_ref' => $map->sourceRef,
            'semantic_similarity' => $semanticStatus,
            'limitations' => ['SELF_REPORT_NOT_VERIFIED_COMPETENCE', 'PARTNER_SAMPLE_NOT_MARKET_DEMAND', 'NO_PROFICIENCY_LEVELS_IN_USER_SKILLS'],
        ];
        if ($similarity !== null) {
            $out['semantic_provider'] = $similarity->providerLabel();
        }
        return $out;
    }
}
