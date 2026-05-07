<?php

declare(strict_types=1);

namespace App\Modules\Ach\Services;

use App\Modules\Ach\Enums\ConsistencyRating;
use App\Modules\Ach\Models\Evidence;
use App\Modules\Ach\Models\Hypothesis;
use App\Modules\Ach\Models\Matrix;
use App\Modules\Ach\Models\Rating;
use Illuminate\Support\Collection;

/**
 * Port of packages/arkham-shard-ach/arkham_shard_ach/scoring.py — ACH scoring.
 *
 * The ACH method focuses on disconfirming evidence: the hypothesis with the
 * fewest inconsistencies is preferred. We additionally compute a normalized
 * (0-100) weighted score using credibility × relevance × confidence.
 */
final class AchScorer
{
    /**
     * @return list<array{
     *   hypothesis_id:string,
     *   rank:int,
     *   inconsistency_count:int,
     *   consistency_sum:float,
     *   weighted_score:float,
     *   normalized_score:float,
     *   evidence_count:int
     * }>
     */
    public function calculate(Matrix $matrix): array
    {
        return $this->scoreFromCollections(
            $matrix->hypotheses()->orderBy('column_index')->get(),
            $matrix->evidence()->get(),
            $matrix->ratings()->get(),
        );
    }

    /**
     * Pure scoring function. Easier to unit-test than calculate(), and used
     * internally by calculate() after eager loading.
     *
     * @param  Collection<int, Hypothesis>  $hypotheses
     * @param  Collection<int, Evidence>  $evidence
     * @param  Collection<int, Rating>  $ratings
     * @return list<array{hypothesis_id:string, rank:int, inconsistency_count:int, consistency_sum:float, weighted_score:float, normalized_score:float, evidence_count:int}>
     */
    public function scoreFromCollections(Collection $hypotheses, Collection $evidence, Collection $ratings): array
    {
        if ($hypotheses->isEmpty()) {
            return [];
        }

        $sorted = $hypotheses->sortBy('column_index')->values();
        $evidenceById = $evidence->keyBy('id');

        $scores = [];
        foreach ($sorted as $h) {
            $scores[] = $this->scoreHypothesis($h, $ratings, $evidenceById);
        }

        usort($scores, function (array $a, array $b): int {
            if ($a['inconsistency_count'] !== $b['inconsistency_count']) {
                return $a['inconsistency_count'] <=> $b['inconsistency_count'];
            }

            return $b['weighted_score'] <=> $a['weighted_score'];
        });

        foreach ($scores as $i => &$s) {
            $s['rank'] = $i + 1;
        }
        unset($s);

        return $scores;
    }

    /**
     * @param  Collection<int, Rating>  $ratings
     * @param  Collection<string, Evidence>  $evidenceById
     * @return array{hypothesis_id:string, rank:int, inconsistency_count:int, consistency_sum:float, weighted_score:float, normalized_score:float, evidence_count:int}
     */
    private function scoreHypothesis(Hypothesis $h, Collection $ratings, Collection $evidenceById): array
    {
        $inconsistencyCount = 0;
        $consistencySum = 0.0;
        $weightedSum = 0.0;
        $totalWeight = 0.0;
        $count = 0;

        foreach ($ratings as $r) {
            if ($r->hypothesis_id !== $h->id) {
                continue;
            }
            /** @var ConsistencyRating $rating */
            $rating = $r->rating;
            if ($rating === ConsistencyRating::NotApplicable) {
                continue;
            }
            $count++;

            $evidence = $evidenceById->get($r->evidence_id);
            if (! $evidence) {
                continue;
            }

            $consistencySum += $rating->score();
            if ($rating->isInconsistent()) {
                $inconsistencyCount++;
            }

            $w = ((float) $evidence->credibility) * ((float) $evidence->relevance);
            $weightedSum += $rating->score() * $w * ((float) ($r->confidence ?? 1.0));
            $totalWeight += $w;
        }

        $weighted = $totalWeight > 0 ? $weightedSum / $totalWeight : 0.0;
        $normalized = $totalWeight > 0 ? (($weighted + 2.0) / 4.0) * 100.0 : 50.0;

        return [
            'hypothesis_id' => (string) $h->id,
            'rank' => 0,
            'inconsistency_count' => $inconsistencyCount,
            'consistency_sum' => round($consistencySum, 4),
            'weighted_score' => round($weighted, 4),
            'normalized_score' => round($normalized, 2),
            'evidence_count' => $count,
        ];
    }
}
