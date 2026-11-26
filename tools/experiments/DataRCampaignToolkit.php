<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/services/DataRedactionService.php';
require_once __DIR__ . '/retrieval_runner.php';

/**
 * DataRCampaignToolkit — Technical infrastructure for DATA-R acquisition, anonymization,
 * double-blind 3-rater annotation aggregation, and verified qrels evaluation.
 *
 * Strictly enforces Rule 15 / Rule 16: never generates synthetic ground-truth labels
 * and refuses evaluation unless expert-annotated verified qrels are supplied.
 */
final class DataRCampaignToolkit
{
    private DataRedactionService $redactor;

    public function __construct(?DataRedactionService $redactor = null)
    {
        $this->redactor = $redactor ?? new DataRedactionService();
    }

    /**
     * Filters, de-duplicates, temporally splits, and PII-scrubs raw archive records into
     * double-blind annotation packets for 3 independent raters.
     *
     * @param array<int, array<string, mixed>> $rawRecords
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function prepareCampaignPackage(array $rawRecords, array $config, string $hmacPepper): array
    {
        if (strlen($hmacPepper) < 32) {
            throw new InvalidArgumentException('HMAC_PEPPER_MIN_32_BYTES_REQUIRED');
        }

        $corpusStart = (string)($config['corpus_start'] ?? '2021-09-01');
        $corpusEnd = (string)($config['corpus_end'] ?? '2023-06-30');
        $queryStart = (string)($config['query_start'] ?? '2023-09-01');
        $queryEnd = (string)($config['query_end'] ?? '2024-06-30');
        $minWords = max(1, (int)($config['min_abstract_words'] ?? 50));
        $allowedStatuses = $config['allowed_statuses'] ?? ['approved', 'completed'];
        $annotators = $config['annotators'] ?? ['ANN-01', 'ANN-02', 'ANN-03'];
        $maxPairsPerQuery = isset($config['max_pairs_per_query']) ? max(1, (int)$config['max_pairs_per_query']) : 0;
        $seed = (string)($config['shuffle_seed'] ?? 'SMARTTHESIS-DATAR-V1');

        $seenContentHashes = [];
        $corpus = [];
        $queries = [];
        $excluded = [
            'status' => 0,
            'abstract_short' => 0,
            'duplicate' => 0,
            'outside_temporal_window' => 0,
        ];

        foreach ($rawRecords as $rec) {
            $status = strtolower(trim((string)($rec['status'] ?? '')));
            if (!in_array($status, $allowedStatuses, true)) {
                $excluded['status']++;
                continue;
            }

            $rawTitle = trim((string)($rec['title'] ?? ''));
            $rawAbstract = trim((string)($rec['abstract'] ?? ($rec['description'] ?? '')));
            if ($rawTitle === '' || $this->countWords($rawAbstract) < $minWords) {
                $excluded['abstract_short']++;
                continue;
            }

            $dedupKey = hash('sha256', mb_strtolower($rawTitle, 'UTF-8') . '|' . mb_strtolower($rawAbstract, 'UTF-8'));
            if (isset($seenContentHashes[$dedupKey])) {
                $excluded['duplicate']++;
                continue;
            }
            $seenContentHashes[$dedupKey] = true;

            $date = substr(trim((string)($rec['approved_at'] ?? ($rec['created_at'] ?? ''))), 0, 10);
            if ($date === '' || strlen($date) !== 10) {
                $excluded['outside_temporal_window']++;
                continue;
            }

            $split = null;
            if ($date >= $corpusStart && $date <= $corpusEnd) {
                $split = 'corpus';
            } elseif ($date >= $queryStart && $date <= $queryEnd) {
                $split = 'query';
            } else {
                $excluded['outside_temporal_window']++;
                continue;
            }

            $namesToMask = [];
            foreach (['student_name', 'supervisor_name', 'lecturer_name'] as $nameField) {
                if (!empty($rec[$nameField]) && is_string($rec[$nameField])) {
                    $namesToMask[] = $rec[$nameField];
                }
            }

            $cleanTitle = $this->scrubText($rawTitle, $namesToMask);
            $cleanAbstract = $this->scrubText($rawAbstract, $namesToMask);
            $rawId = (string)($rec['id'] ?? $dedupKey);
            $anonTopicId = ($split === 'query' ? 'Q-' : 'D-') . substr(hash_hmac('sha256', $split . ':' . $rawId, $hmacPepper), 0, 16);
            $anonSupervisor = isset($rec['lecturer_id'])
                ? 'LEC-' . substr(hash_hmac('sha256', 'lec:' . (string)$rec['lecturer_id'], $hmacPepper), 0, 12)
                : null;

            $item = [
                'anon_id' => $anonTopicId,
                'split' => $split,
                'title' => $cleanTitle,
                'abstract' => $cleanAbstract,
                'department' => trim((string)($rec['department'] ?? '')),
                'track' => trim((string)($rec['type'] ?? 'thesis')),
                'supervisor_pseudonym' => $anonSupervisor,
                'period' => substr($date, 0, 7),
                'content_hash' => hash('sha256', $cleanTitle . '|' . $cleanAbstract),
            ];

            if ($split === 'corpus') {
                $corpus[$anonTopicId] = $item;
            } else {
                $queries[$anonTopicId] = $item;
            }
        }

        $temporalOverlap = array_intersect(array_keys($corpus), array_keys($queries));
        $pairs = [];
        $corpusList = array_values($corpus);

        foreach ($queries as $qId => $query) {
            $orderedCorpus = $corpusList;
            usort($orderedCorpus, static function (array $a, array $b) use ($seed, $qId): int {
                $ha = hash('sha256', $seed . '|' . $qId . '|' . $a['anon_id']);
                $hb = hash('sha256', $seed . '|' . $qId . '|' . $b['anon_id']);
                return $ha <=> $hb;
            });

            if ($maxPairsPerQuery > 0) {
                $orderedCorpus = array_slice($orderedCorpus, 0, $maxPairsPerQuery);
            }

            foreach ($orderedCorpus as $doc) {
                $pairId = 'PAIR-' . substr(hash('sha256', $qId . '|' . $doc['anon_id']), 0, 16);
                foreach ($annotators as $annotatorId) {
                    $pairs[] = [
                        'pair_id' => $pairId,
                        'query_id' => $qId,
                        'candidate_id' => $doc['anon_id'],
                        'query_title' => $query['title'],
                        'query_abstract' => $query['abstract'],
                        'candidate_title' => $doc['title'],
                        'candidate_abstract' => $doc['abstract'],
                        'annotator_id' => $annotatorId,
                        'relevance_grade' => null,
                        'status' => 'AWAITING_EXPERT_ANNOTATION',
                    ];
                }
            }
        }

        return [
            'dataset_id' => (string)($config['dataset_id'] ?? 'SMARTTHESIS-DATAR-ACAD-2026-01'),
            'anonymization_version' => 'PII-VAULT-V2',
            'split_protocol' => 'TEMPORAL_CHRONOLOGICAL',
            'corpus_count' => count($corpus),
            'query_count' => count($queries),
            'unique_pair_count' => $maxPairsPerQuery > 0
                ? count($queries) * min(count($corpusList), $maxPairsPerQuery)
                : count($queries) * count($corpusList),
            'blank_rating_tasks' => count($pairs),
            'temporal_leakage_count' => count($temporalOverlap),
            'excluded_counts' => $excluded,
            'corpus' => array_values($corpus),
            'queries' => array_values($queries),
            'annotation_tasks' => $pairs,
        ];
    }

    /**
     * Validates expert judgments, computes observed Fleiss' Kappa & pairwise Cohen's Weighted Kappa,
     * and applies GOLD_SET_PROTOCOL consensus / adjudication rules without dropping disagreements.
     *
     * @param array<int, array<string, mixed>> $ratings
     * @return array<string, mixed>
     */
    public function validateAndAggregateAnnotations(array $ratings): array
    {
        if ($ratings === []) {
            throw new InvalidArgumentException('EMPTY_ANNOTATIONS');
        }

        $forbiddenKeys = ['student_id', 'student_name', 'email', 'phone', 'gpa', 'grades', 'score', 'grade_scores'];
        $byPair = [];
        $byAnnotator = [];
        $seenPairRater = [];

        foreach ($ratings as $idx => $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException("INVALID_RATING_ROW_{$idx}");
            }
            foreach ($forbiddenKeys as $badKey) {
                if (array_key_exists($badKey, $row)) {
                    throw new InvalidArgumentException("FORBIDDEN_PII_FIELD:{$badKey}");
                }
            }

            $pairId = trim((string)($row['pair_id'] ?? ''));
            $queryId = trim((string)($row['query_id'] ?? ''));
            $candidateId = trim((string)($row['candidate_id'] ?? ''));
            $annotatorId = trim((string)($row['annotator_id'] ?? ''));
            $grade = $row['relevance_grade'] ?? null;

            if ($pairId === '' || $queryId === '' || $candidateId === '' || $annotatorId === '') {
                throw new InvalidArgumentException("MISSING_ANNOTATION_IDENTITY_{$idx}");
            }
            if (!is_int($grade) || $grade < 0 || $grade > 3) {
                throw new InvalidArgumentException("INVALID_RELEVANCE_GRADE_{$idx}");
            }

            $uniqueKey = $pairId . '|' . $annotatorId;
            if (isset($seenPairRater[$uniqueKey])) {
                throw new InvalidArgumentException("DUPLICATE_ANNOTATOR_JUDGMENT:{$uniqueKey}");
            }
            $seenPairRater[$uniqueKey] = true;

            $byPair[$pairId]['query_id'] = $queryId;
            $byPair[$pairId]['candidate_id'] = $candidateId;
            $byPair[$pairId]['grades'][$annotatorId] = $grade;
            $byAnnotator[$annotatorId][$pairId] = $grade;
        }

        $qrels = [];
        $pairDecisions = [];
        $consensusCount = 0;
        $adjudicationCount = 0;

        foreach ($byPair as $pairId => $entry) {
            $grades = array_values($entry['grades']);
            $raterCount = count($grades);
            $counts = array_count_values($grades);
            arsort($counts);

            $topGrades = array_keys($counts);
            $topGrade = (int)$topGrades[0];
            $topFreq = $counts[$topGrade];
            $majorityThreshold = (int)floor($raterCount / 2) + 1;

            $secondFreq = count($topGrades) > 1 ? $counts[$topGrades[1]] : 0;
            if ($raterCount >= 2 && $topFreq >= $majorityThreshold && $topFreq > $secondFreq) {
                $status = 'CONSENSUS';
                $consensusGrade = $topGrade;
                $consensusCount++;
                $qrels[$entry['query_id']][$entry['candidate_id']] = $consensusGrade;
            } else {
                $status = 'ADJUDICATION_REQUIRED';
                $consensusGrade = null;
                $adjudicationCount++;
            }

            $pairDecisions[] = [
                'pair_id' => $pairId,
                'query_id' => $entry['query_id'],
                'candidate_id' => $entry['candidate_id'],
                'rater_count' => $raterCount,
                'raw_grades' => $entry['grades'],
                'consensus_grade' => $consensusGrade,
                'status' => $status,
            ];
        }

        $fleiss = $this->computeFleissKappa($byPair);
        $pairwiseWeighted = $this->computePairwiseWeightedKappa($byAnnotator);

        return [
            'data_class' => 'EXPERT_ANNOTATED_DATA_R',
            'label_version' => 'RUBRIC-4LEVEL-V1',
            'total_pairs' => count($byPair),
            'total_judgments' => count($ratings),
            'consensus_pairs' => $consensusCount,
            'pending_adjudications' => $adjudicationCount,
            'fleiss_kappa' => $fleiss,
            'pairwise_weighted_kappa' => $pairwiseWeighted,
            'pair_decisions' => $pairDecisions,
            'qrels' => $qrels,
        ];
    }

    /**
     * Evaluates ranked retrieval lists against verified EXPERT_ANNOTATED_DATA_R qrels.
     *
     * @param array<string, mixed> $qrelsPayload
     * @param array<string, array<string, array<int, string>>> $rankingsBySystem
     * @return array<string, mixed>
     */
    public function evaluateVerifiedQrels(
        array $qrelsPayload,
        array $rankingsBySystem,
        int $k = 5,
        int $relevantThreshold = 2
    ): array {
        if ($k <= 0) {
            throw new InvalidArgumentException('K_MUST_BE_POSITIVE');
        }
        if (
            ($qrelsPayload['data_class'] ?? '') !== 'EXPERT_ANNOTATED_DATA_R'
            || ((int)($qrelsPayload['pending_adjudications'] ?? 1)) > 0
            || empty($qrelsPayload['qrels'])
            || !is_array($qrelsPayload['qrels'])
        ) {
            throw new DomainException('DATA_R_LABELS_NOT_VERIFIED');
        }

        $qrels = $qrelsPayload['qrels'];
        $results = [];

        foreach ($rankingsBySystem as $systemName => $queryRankings) {
            $sumP = 0.0;
            $sumR = 0.0;
            $sumNdcg = 0.0;
            $sumMrr = 0.0;
            $nQueries = 0;

            foreach ($qrels as $queryId => $docGrades) {
                if (!is_array($docGrades) || $docGrades === []) {
                    continue;
                }
                $ranked = array_values(array_unique(array_map('strval', $queryRankings[$queryId] ?? [])));
                $binaryQrels = [];
                foreach ($docGrades as $docId => $grade) {
                    $binaryQrels[(string)$docId] = ((int)$grade >= $relevantThreshold) ? 1 : 0;
                }

                $sumP += compute_precision_at_k($ranked, $binaryQrels, $k);
                $sumR += compute_recall_at_k($ranked, $binaryQrels, $k);
                $sumMrr += compute_mrr($ranked, $binaryQrels);
                $sumNdcg += compute_ndcg($ranked, $docGrades, $k);
                $nQueries++;
            }

            if ($nQueries === 0) {
                throw new DomainException('DATA_R_LABELS_NOT_VERIFIED');
            }

            $results[$systemName] = [
                'k' => $k,
                'relevant_threshold' => $relevantThreshold,
                'query_count' => $nQueries,
                'precision_at_k' => round($sumP / $nQueries, 6),
                'recall_at_k' => round($sumR / $nQueries, 6),
                'ndcg_at_k' => round($sumNdcg / $nQueries, 6),
                'mrr' => round($sumMrr / $nQueries, 6),
            ];
        }

        return [
            'evidence_class' => 'E4_VERIFIED_DATA_R',
            'k' => $k,
            'relevant_threshold' => $relevantThreshold,
            'systems' => $results,
        ];
    }

    private function countWords(string $text): int
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if ($clean === '') {
            return 0;
        }
        return count(explode(' ', $clean));
    }

    /** @param array<int, string> $names */
    private function scrubText(string $text, array $names): string
    {
        $clean = $this->redactor->redact(strip_tags($text));
        if ($names !== []) {
            $clean = $this->redactor->redactNames($clean, $names);
        }
        return trim(preg_replace('/\s+/u', ' ', $clean) ?? '');
    }

    /** @param array<string, array<string, mixed>> $byPair */
    private function computeFleissKappa(array $byPair): ?float
    {
        $countsByPanelSize = [];
        foreach ($byPair as $entry) {
            $m = count($entry['grades']);
            if ($m >= 2) {
                $countsByPanelSize[$m][] = array_values($entry['grades']);
            }
        }
        if ($countsByPanelSize === []) {
            return null;
        }

        // Select the largest consistent rater panel size (e.g., m = 3 for all completed triplets)
        $sizes = array_keys($countsByPanelSize);
        usort($sizes, static fn(int $a, int $b): int => count($countsByPanelSize[$b]) <=> count($countsByPanelSize[$a]) ?: $b <=> $a);
        $m = $sizes[0];
        $items = $countsByPanelSize[$m];
        $nItems = count($items);
        if ($nItems === 0 || $m < 2) {
            return null;
        }

        $categoryTotals = [0 => 0, 1 => 0, 2 => 0, 3 => 0];
        $sumPi = 0.0;

        foreach ($items as $grades) {
            $freq = [0 => 0, 1 => 0, 2 => 0, 3 => 0];
            foreach ($grades as $g) {
                $freq[$g]++;
                $categoryTotals[$g]++;
            }
            $pairMatches = 0.0;
            foreach ($freq as $count) {
                $pairMatches += $count * ($count - 1);
            }
            $sumPi += $pairMatches / ($m * ($m - 1));
        }

        $pBar = $sumPi / $nItems;
        $totalRatings = $nItems * $m;
        $pBarE = 0.0;
        foreach ($categoryTotals as $tot) {
            $pj = $tot / $totalRatings;
            $pBarE += $pj * $pj;
        }

        if ((1.0 - $pBarE) <= 1e-12) {
            return null;
        }

        return round(($pBar - $pBarE) / (1.0 - $pBarE), 6);
    }

    /**
     * @param array<string, array<string, int>> $byAnnotator
     * @return array<string, ?float>
     */
    private function computePairwiseWeightedKappa(array $byAnnotator): array
    {
        $annotators = array_keys($byAnnotator);
        sort($annotators);
        $out = [];
        $count = count($annotators);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $annotators[$i];
                $b = $annotators[$j];
                $shared = array_intersect_key($byAnnotator[$a], $byAnnotator[$b]);
                $n = count($shared);
                $label = "{$a}_vs_{$b}";
                if ($n === 0) {
                    $out[$label] = null;
                    continue;
                }

                $obs = array_fill(0, 4, array_fill(0, 4, 0));
                $margA = array_fill(0, 4, 0);
                $margB = array_fill(0, 4, 0);
                foreach (array_keys($shared) as $pairId) {
                    $ga = $byAnnotator[$a][$pairId];
                    $gb = $byAnnotator[$b][$pairId];
                    $obs[$ga][$gb]++;
                    $margA[$ga]++;
                    $margB[$gb]++;
                }

                $po = 0.0;
                $pe = 0.0;
                for ($r = 0; $r < 4; $r++) {
                    for ($c = 0; $c < 4; $c++) {
                        $w = 1.0 - (abs($r - $c) / 3.0);
                        $po += $w * ($obs[$r][$c] / $n);
                        $pe += $w * (($margA[$r] / $n) * ($margB[$c] / $n));
                    }
                }

                $out[$label] = (1.0 - $pe) <= 1e-12 ? null : round(($po - $pe) / (1.0 - $pe), 6);
            }
        }

        return $out;
    }
}
