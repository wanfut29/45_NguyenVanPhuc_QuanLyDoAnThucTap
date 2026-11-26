<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Lexical;

use SmartThesis\Modules\Intelligence\Domain\Port\LexicalSearchIndexInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;

/**
 * TfIdfTopicSearchIndex — Classical TF-IDF Vector Space Index for Academic Topics.
 */
class TfIdfTopicSearchIndex implements LexicalSearchIndexInterface
{
    /**
     * @param TopicIntelligenceView[] $candidates
     * @param string $queryText
     * @param int $limit
     * @return array<int, array{
     *   topic: TopicIntelligenceView,
     *   score: float,
     *   rank: int,
     *   explanation: string,
     *   matched_terms: string[],
     *   matched_fields: string[]
     * }>
     */
    public function search(array $candidates, string $queryText, int $limit = 10): array
    {
        if (empty($candidates) || trim($queryText) === '') {
            return [];
        }

        $queryTokens = $this->tokenize($queryText);
        if (empty($queryTokens)) {
            return [];
        }

        $totalDocs = count($candidates);
        $docTokens = [];
        $titleTokens = [];
        $df = [];

        foreach ($candidates as $topic) {
            $id = $topic->getTopicId();
            $tTokens = $this->tokenize($topic->getTitle());
            $dTokens = $this->tokenize($topic->getDescription());
            $allTokens = array_merge($tTokens, $dTokens);

            $titleTokens[$id] = array_unique($tTokens);
            $docTokens[$id] = $allTokens;

            foreach (array_unique($allTokens) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        // Build vocabulary and smoothed IDF
        $vocabulary = [];
        $idf = [];
        $idx = 0;
        foreach ($df as $term => $cnt) {
            $vocabulary[$term] = $idx++;
            $idf[$term] = log(1.0 + ($totalDocs / (1.0 + (float)$cnt))) + 1.0;
        }

        // Vectorize query
        $qVec = $this->vectorize($queryTokens, $vocabulary, $idf);

        // Vectorize documents and compute cosine similarity
        $scored = [];
        foreach ($candidates as $topic) {
            $id = $topic->getTopicId();
            $dVec = $this->vectorize($docTokens[$id], $vocabulary, $idf);
            $cosSim = $this->cosineSimilarity($qVec, $dVec);

            if ($cosSim > 0.0) {
                $matched = [];
                $matchedFields = [];
                $uniqueDocTokens = array_unique($docTokens[$id]);
                foreach ($queryTokens as $qt) {
                    if (in_array($qt, $uniqueDocTokens, true)) {
                        $matched[] = $qt;
                        if (in_array($qt, $titleTokens[$id], true)) {
                            $matchedFields['title'] = true;
                        }
                        $matchedFields['description'] = true;
                    }
                }

                $fieldsList = array_keys($matchedFields);
                $uniqueMatched = array_values(array_unique($matched));

                $explanation = sprintf(
                    "TF-IDF cosine match (score: %.3f): %d term(s) in %s",
                    $cosSim,
                    count($uniqueMatched),
                    implode(' & ', $fieldsList)
                );

                $scored[] = [
                    'topic'          => $topic,
                    'score'          => round($cosSim, 4),
                    'explanation'    => $explanation,
                    'matched_terms'  => $uniqueMatched,
                    'matched_fields' => $fieldsList,
                ];
            }
        }

        // Deterministic sort: score DESC, topicId DESC
        usort($scored, function (array $a, array $b): int {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }
            return $b['topic']->getTopicId() <=> $a['topic']->getTopicId();
        });

        $results = [];
        $rank = 1;
        foreach (array_slice($scored, 0, $limit) as $item) {
            $item['rank'] = $rank++;
            $results[] = $item;
        }

        return $results;
    }

    private function tokenize(string $text): array
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $lower) ?? '';
        $words = array_values(array_filter(explode(' ', trim($clean)), fn(string $w) => mb_strlen($w) > 0));

        $tokens = $words;
        $count = count($words);
        for ($i = 0; $i < $count - 1; $i++) {
            $tokens[] = $words[$i] . '_' . $words[$i + 1];
        }

        return $tokens;
    }

    /**
     * @param string[] $tokens
     * @param array<string, int> $vocab
     * @param array<string, float> $idf
     * @return array<int, float>
     */
    private function vectorize(array $tokens, array $vocab, array $idf): array
    {
        $counts = array_count_values($tokens);
        $vec = [];
        $sumSq = 0.0;

        foreach ($counts as $t => $cnt) {
            if (isset($vocab[$t])) {
                $idx = $vocab[$t];
                $tf = 1.0 + log((float)$cnt);
                $weight = $tf * ($idf[$t] ?? 1.0);
                $vec[$idx] = $weight;
                $sumSq += $weight * $weight;
            }
        }

        if ($sumSq > 0.0) {
            $norm = sqrt($sumSq);
            foreach ($vec as $k => $val) {
                $vec[$k] = $val / $norm;
            }
        }

        return $vec;
    }

    /**
     * @param array<int, float> $v1
     * @param array<int, float> $v2
     */
    private function cosineSimilarity(array $v1, array $v2): float
    {
        $dot = 0.0;
        foreach ($v1 as $idx => $val) {
            if (isset($v2[$idx])) {
                $dot += $val * $v2[$idx];
            }
        }
        return max(0.0, min(1.0, $dot));
    }
}
