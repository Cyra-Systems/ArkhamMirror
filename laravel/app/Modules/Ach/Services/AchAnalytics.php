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
 * ACH diagnosticity + sensitivity analysis.
 */
final class AchAnalytics
{
    public function __construct(
        private readonly AchScorer $scorer,
    ) {}

    /**
     * @return list<array{evidence_id:string, description:string, diagnosticity:float, n_hypotheses:int}>
     */
    public function diagnosticity(Matrix $matrix): array
    {
        return $this->diagnosticityFromCollections(
            $matrix->hypotheses()->orderBy('column_index')->get(),
            $matrix->evidence()->orderBy('row_index')->get(),
            $matrix->ratings()->get(),
        );
    }

    /**
     * @param  Collection<int, Hypothesis>  $hypotheses
     * @param  Collection<int, Evidence>  $evidence
     * @param  Collection<int, Rating>  $ratings
     * @return list<array{evidence_id:string, description:string, diagnosticity:float, n_hypotheses:int}>
     */
    public function diagnosticityFromCollections(Collection $hypotheses, Collection $evidence, Collection $ratings): array
    {
        if ($hypotheses->isEmpty() || $evidence->isEmpty()) {
            return [];
        }
        $rows = [];
        foreach ($evidence as $e) {
            $scores = $this->scoresForEvidence($e, $hypotheses, $ratings);
            $rows[] = [
                'evidence_id' => (string) $e->id,
                'description' => (string) ($e->description ?? ''),
                'diagnosticity' => round($this->variance($scores), 4),
                'n_hypotheses' => count($scores),
            ];
        }
        usort($rows, static fn ($a, $b) => $b['diagnosticity'] <=> $a['diagnosticity']);

        return $rows;
    }

    /**
     * @return list<array{evidence_id:string, description:string, rank_churn:int, leading_change:bool, before:list<array<string,mixed>>, after:list<array<string,mixed>>}>
     */
    public function sensitivity(Matrix $matrix): array
    {
        return $this->sensitivityFromCollections(
            $matrix->hypotheses()->orderBy('column_index')->get(),
            $matrix->evidence()->orderBy('row_index')->get(),
            $matrix->ratings()->get(),
        );
    }

    /**
     * @param  Collection<int, Hypothesis>  $hypotheses
     * @param  Collection<int, Evidence>  $evidence
     * @param  Collection<int, Rating>  $ratings
     * @return list<array{evidence_id:string, description:string, rank_churn:int, leading_change:bool, before:list<array<string,mixed>>, after:list<array<string,mixed>>}>
     */
    public function sensitivityFromCollections(Collection $hypotheses, Collection $evidence, Collection $ratings): array
    {
        if ($hypotheses->isEmpty() || $evidence->isEmpty()) {
            return [];
        }
        $baseline = $this->scorer->scoreFromCollections($hypotheses, $evidence, $ratings);
        $baselineRanks = collect($baseline)->keyBy('hypothesis_id');
        $baseLeading = $baseline[0]['hypothesis_id'] ?? null;

        $rows = [];
        foreach ($evidence as $e) {
            $filteredEvidence = $evidence->filter(fn ($row) => $row->id !== $e->id)->values();
            $filteredRatings = $ratings->filter(fn ($r) => $r->evidence_id !== $e->id)->values();
            $alt = $this->scorer->scoreFromCollections($hypotheses, $filteredEvidence, $filteredRatings);
            $churn = 0;
            foreach ($alt as $s) {
                $beforeRank = $baselineRanks->get($s['hypothesis_id'])['rank'] ?? null;
                if ($beforeRank !== null && $beforeRank !== $s['rank']) {
                    $churn++;
                }
            }
            $rows[] = [
                'evidence_id' => (string) $e->id,
                'description' => (string) ($e->description ?? ''),
                'rank_churn' => $churn,
                'leading_change' => ($alt[0]['hypothesis_id'] ?? null) !== $baseLeading,
                'before' => $baseline,
                'after' => $alt,
            ];
        }
        usort($rows, static fn ($a, $b) => $b['rank_churn'] <=> $a['rank_churn']);

        return $rows;
    }

    /**
     * @param  Collection<int, Hypothesis>  $hypotheses
     * @param  Collection<int, Rating>  $ratings
     * @return list<float>
     */
    private function scoresForEvidence(Evidence $e, Collection $hypotheses, Collection $ratings): array
    {
        $out = [];
        foreach ($hypotheses as $h) {
            $r = $ratings->first(fn (Rating $r) => $r->hypothesis_id === $h->id && $r->evidence_id === $e->id);
            if (! $r || $r->rating === ConsistencyRating::NotApplicable) {
                continue;
            }
            $out[] = $r->rating->score();
        }

        return $out;
    }

    /** @param list<float> $values */
    private function variance(array $values): float
    {
        $n = count($values);
        if ($n < 2) {
            return 0.0;
        }
        $mean = array_sum($values) / $n;
        $sumSq = 0.0;
        foreach ($values as $v) {
            $sumSq += ($v - $mean) ** 2;
        }

        return $sumSq / ($n - 1);
    }
}
