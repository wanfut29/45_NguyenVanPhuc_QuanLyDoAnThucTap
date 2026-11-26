<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Infrastructure\Lexical;

use SmartThesis\Modules\Intelligence\Domain\Port\LexicalSearchIndexInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;

/**
 * Bm25TopicSearchIndex — Deterministic Okapi BM25 Ranking Index for Academic Topics.
 * 
 * Strict Invariants:
 * - Deterministic and 100% reproducible.
 * - Zero network dependencies; zero PII leakage.
 * - Produces normalized scores and explainable matched term signals.
 */
class Bm25TopicSearchIndex implements LexicalSearchIndexInterface
{
    private const STOP_WORDS = [
        // Vietnamese function words, prepositions, conjunctions, particles, pronouns
        'và' => true, 'của' => true, 'là' => true, 'với' => true, 'trong' => true,
        'cho' => true, 'các' => true, 'những' => true, 'một' => true, 'về' => true,
        'từ' => true, 'theo' => true, 'trên' => true, 'tại' => true, 'để' => true,
        'bằng' => true, 'hay' => true, 'hoặc' => true, 'được' => true, 'có' => true,
        'không' => true, 'này' => true, 'đó' => true, 'kia' => true, 'ấy' => true,
        'như' => true, 'khi' => true, 'đã' => true, 'đang' => true, 'sẽ' => true,
        'bị' => true, 'bởi' => true, 'đến' => true, 'vào' => true, 'ra' => true,
        'thì' => true, 'mà' => true, 'ở' => true, 'nhưng' => true, 'cũng' => true,
        'đều' => true, 'vì' => true, 'nên' => true, 'nếu' => true, 'chỉ' => true,
        'hơn' => true, 'nhất' => true, 'rất' => true, 'quá' => true, 'nhiều' => true,
        'ít' => true, 'sự' => true, 'việc' => true, 'người' => true, 'nào' => true,
        'gì' => true, 'sao' => true, 'bao' => true, 'nhiêu' => true, 'tới' => true,
        'qua' => true, 'lại' => true, 'còn' => true, 'rồi' => true, 'vẫn' => true,
        'cùng' => true, 'mỗi' => true, 'mọi' => true, 'tất' => true, 'cả' => true,
        'tôi' => true, 'bạn' => true, 'chúng' => true, 'họ' => true, 'nó' => true,
        // English stopwords
        'the' => true, 'and' => true, 'for' => true, 'with' => true, 'from' => true,
        'that' => true, 'this' => true, 'are' => true, 'was' => true, 'were' => true,
        'have' => true, 'has' => true, 'not' => true, 'but' => true, 'can' => true,
        'into' => true, 'of' => true, 'to' => true, 'in' => true, 'on' => true,
        'at' => true, 'by' => true, 'or' => true, 'as' => true, 'is' => true,
        'a' => true, 'an' => true,
    ];

    private float $k1;
    private float $b;

    public function __construct(float $k1 = 1.2, float $b = 0.75)
    {
        $this->k1 = $k1;
        $this->b = $b;
    }

    /**
     * Ranks a set of pre-authorized candidate topics against a query string.
     * 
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
        $docLengths = [];
        $titleTokens = [];
        $df = [];

        // 1. Tokenize corpus and compute Document Frequencies (DF)
        foreach ($candidates as $topic) {
            $id = $topic->getTopicId();
            $tTokens = $this->tokenize($topic->getTitle());
            $dTokens = $this->tokenize($topic->getDescription());
            $allTokens = array_merge($tTokens, $dTokens);

            $titleTokens[$id] = array_unique($tTokens);
            $docTokens[$id] = $allTokens;
            $docLengths[$id] = count($allTokens);

            foreach (array_unique($allTokens) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        $avgDocLen = array_sum($docLengths) / max(1, $totalDocs);

        // 2. Compute Robertson-Spärck Jones IDF with smoothing
        $idf = [];
        foreach ($queryTokens as $qTerm) {
            $docCount = $df[$qTerm] ?? 0;
            // Standard BM25 smoothed IDF formula
            $idf[$qTerm] = max(0.1, log(1.0 + ($totalDocs - $docCount + 0.5) / ($docCount + 0.5)));
        }

        // 3. Score each document
        $scored = [];
        foreach ($candidates as $topic) {
            $id = $topic->getTopicId();
            $tokens = $docTokens[$id];
            $tCount = array_count_values($tokens);
            $docLen = $docLengths[$id];

            $score = 0.0;
            $matchedTerms = [];
            $matchedFields = [];

            foreach ($queryTokens as $qTerm) {
                if (isset($tCount[$qTerm])) {
                    $tf = (float)$tCount[$qTerm];
                    $titleBoost = in_array($qTerm, $titleTokens[$id], true) ? 1.5 : 1.0;
                    
                    // BM25 term weight
                    $numerator = $tf * ($this->k1 + 1.0);
                    $denominator = $tf + $this->k1 * (1.0 - $this->b + $this->b * ($docLen / $avgDocLen));
                    $termScore = $idf[$qTerm] * ($numerator / max(0.0001, $denominator)) * $titleBoost;
                    
                    $score += $termScore;
                    $matchedTerms[] = $qTerm;

                    if ($titleBoost > 1.0) {
                        $matchedFields['title'] = true;
                    }
                    $matchedFields['description'] = true;
                }
            }

            if ($score > 0.0) {
                // Normalize score monotonically to (0, 1] range: s / (s + 2)
                $normScore = $score / ($score + 2.0);
                $fieldsList = array_keys($matchedFields);
                $uniqueMatched = array_values(array_unique($matchedTerms));
                
                $explanation = sprintf(
                    "BM25 lexical match: %d term(s) [%s] matched in %s",
                    count($uniqueMatched),
                    implode(', ', array_slice($uniqueMatched, 0, 4)),
                    implode(' & ', $fieldsList)
                );

                $scored[] = [
                    'topic'          => $topic,
                    'score'          => round($normScore, 4),
                    'explanation'    => $explanation,
                    'matched_terms'  => $uniqueMatched,
                    'matched_fields' => $fieldsList,
                ];
            }
        }

        // 4. Deterministic sort: score DESC, then topicId DESC
        usort($scored, function (array $a, array $b): int {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }
            return $b['topic']->getTopicId() <=> $a['topic']->getTopicId();
        });

        // 5. Apply limit and assign 1-indexed ranks
        $results = [];
        $rank = 1;
        foreach (array_slice($scored, 0, $limit) as $item) {
            $item['rank'] = $rank++;
            $results[] = $item;
        }

        return $results;
    }

    /**
     * Unicode-aware word and bigram tokenizer for Vietnamese & Latin text.
     * 
     * @return string[]
     */
    public function tokenize(string $text): array
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $lower) ?? '';
        $words = array_values(array_filter(explode(' ', trim($clean)), fn(string $w) => mb_strlen($w) > 0));

        $tokens = array_values(array_filter($words, static fn(string $word): bool => !isset(self::STOP_WORDS[$word])));
        $count = count($words);
        for ($i = 0; $i < $count - 1; $i++) {
            if (!isset(self::STOP_WORDS[$words[$i]]) && !isset(self::STOP_WORDS[$words[$i + 1]])) {
                $tokens[] = $words[$i] . '_' . $words[$i + 1];
            }
        }

        return $tokens;
    }
}
