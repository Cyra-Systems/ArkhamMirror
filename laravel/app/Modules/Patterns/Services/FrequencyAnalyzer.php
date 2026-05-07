<?php

declare(strict_types=1);

namespace App\Modules\Patterns\Services;

/**
 * Pure-function corpus frequency / co-occurrence analyzer.
 *
 *  - tokenize: lowercase, alphanumeric runs only, stopword filtered
 *  - frequency: top-K terms by count
 *  - bigrams:   top-K adjacent term pairs
 *  - co-occurrence: top-K term pairs that appear in the same document
 */
final class FrequencyAnalyzer
{
    private const STOPWORDS = [
        'a', 'an', 'the', 'and', 'or', 'but', 'if', 'then', 'else', 'of',
        'to', 'in', 'on', 'at', 'by', 'for', 'with', 'as', 'is', 'are',
        'was', 'were', 'be', 'been', 'being', 'do', 'does', 'did', 'have',
        'has', 'had', 'this', 'that', 'these', 'those', 'it', 'its',
        'from', 'they', 'them', 'their', 'there', 'so', 'such', 'no',
        'not', 'into', 'than', 'when', 'will', 'would', 'could', 'should',
        'may', 'might', 'i', 'we', 'you', 'he', 'she', 'his', 'her', 'our',
    ];

    public function __construct(
        public readonly int $minLength = 3,
    ) {}

    /** @return list<string> */
    public function tokenize(string $text): array
    {
        $text = mb_strtolower($text);
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $text) ?: [];
        $out = [];
        foreach ($tokens as $t) {
            if (mb_strlen($t) < $this->minLength) {
                continue;
            }
            if (in_array($t, self::STOPWORDS, true)) {
                continue;
            }
            $out[] = $t;
        }

        return $out;
    }

    /**
     * @param  list<string>  $documents
     * @return list<array{term:string, count:int}>
     */
    public function frequency(array $documents, int $top = 50): array
    {
        $counts = [];
        foreach ($documents as $doc) {
            foreach ($this->tokenize($doc) as $t) {
                $counts[$t] = ($counts[$t] ?? 0) + 1;
            }
        }
        arsort($counts);
        $out = [];
        foreach (array_slice($counts, 0, $top, true) as $term => $count) {
            $out[] = ['term' => (string) $term, 'count' => (int) $count];
        }

        return $out;
    }

    /**
     * @param  list<string>  $documents
     * @return list<array{bigram:string, count:int}>
     */
    public function bigrams(array $documents, int $top = 50): array
    {
        $counts = [];
        foreach ($documents as $doc) {
            $tokens = $this->tokenize($doc);
            for ($i = 0, $n = count($tokens) - 1; $i < $n; $i++) {
                $key = $tokens[$i].' '.$tokens[$i + 1];
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }
        arsort($counts);
        $out = [];
        foreach (array_slice($counts, 0, $top, true) as $bigram => $count) {
            $out[] = ['bigram' => (string) $bigram, 'count' => (int) $count];
        }

        return $out;
    }

    /**
     * Compute pairwise co-occurrence across documents (a document either
     * contains a term or not — no within-document weighting).
     *
     * @param  list<string>  $documents
     * @return list<array{a:string, b:string, count:int, jaccard:float}>
     */
    public function coOccurrence(array $documents, int $top = 50): array
    {
        $docTerms = [];
        $docCount = [];
        foreach ($documents as $doc) {
            $unique = array_unique($this->tokenize($doc));
            $docTerms[] = $unique;
            foreach ($unique as $t) {
                $docCount[$t] = ($docCount[$t] ?? 0) + 1;
            }
        }
        $pairs = [];
        foreach ($docTerms as $terms) {
            $terms = array_values(array_unique($terms));
            $n = count($terms);
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    [$a, $b] = $terms[$i] < $terms[$j] ? [$terms[$i], $terms[$j]] : [$terms[$j], $terms[$i]];
                    $key = $a.'|'.$b;
                    $pairs[$key] = ($pairs[$key] ?? 0) + 1;
                }
            }
        }
        arsort($pairs);
        $out = [];
        foreach (array_slice($pairs, 0, $top, true) as $key => $count) {
            [$a, $b] = explode('|', (string) $key, 2);
            $union = ($docCount[$a] ?? 0) + ($docCount[$b] ?? 0) - $count;
            $jaccard = $union > 0 ? $count / $union : 0.0;
            $out[] = [
                'a' => $a, 'b' => $b,
                'count' => (int) $count,
                'jaccard' => round($jaccard, 4),
            ];
        }

        return $out;
    }
}
