<?php

declare(strict_types=1);

namespace App\Modules\Ach\Tests\Unit;

use App\Modules\Ach\Enums\ConsistencyRating;
use App\Modules\Ach\Models\Evidence;
use App\Modules\Ach\Models\Hypothesis;
use App\Modules\Ach\Models\Rating;
use App\Modules\Ach\Services\AchAnalytics;
use App\Modules\Ach\Services\AchScorer;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

final class AchAnalyticsTest extends TestCase
{
    public function test_diagnosticity_scores_uniform_evidence_lower_than_split_evidence(): void
    {
        $h1 = $this->h('h1', 0);
        $h2 = $this->h('h2', 1);
        $eUnif = $this->e('e1');
        $eSplit = $this->e('e2');

        $r = new Collection([
            $this->r('h1', 'e1', ConsistencyRating::Consistent),
            $this->r('h2', 'e1', ConsistencyRating::Consistent),
            $this->r('h1', 'e2', ConsistencyRating::HighlyConsistent),
            $this->r('h2', 'e2', ConsistencyRating::HighlyInconsistent),
        ]);

        $diag = (new AchAnalytics(new AchScorer))->diagnosticityFromCollections(
            new Collection([$h1, $h2]),
            new Collection([$eUnif, $eSplit]),
            $r,
        );

        $this->assertSame('e2', $diag[0]['evidence_id']);
        $this->assertSame('e1', $diag[1]['evidence_id']);
        $this->assertGreaterThan($diag[1]['diagnosticity'], $diag[0]['diagnosticity']);
    }

    public function test_sensitivity_flags_critical_evidence(): void
    {
        // Three hypotheses; e1 is decisive — removing it flips the leader.
        $h1 = $this->h('h1', 0);
        $h2 = $this->h('h2', 1);
        $h3 = $this->h('h3', 2);
        $e1 = $this->e('e1');
        $e2 = $this->e('e2');
        $e3 = $this->e('e3');

        $r = new Collection([
            // h3 leads in the baseline because it has zero inconsistencies and
            // strong support on e3.
            $this->r('h1', 'e1', ConsistencyRating::HighlyConsistent),
            $this->r('h2', 'e1', ConsistencyRating::Inconsistent),
            $this->r('h3', 'e1', ConsistencyRating::Neutral),
            $this->r('h1', 'e2', ConsistencyRating::Inconsistent),
            $this->r('h2', 'e2', ConsistencyRating::HighlyConsistent),
            $this->r('h3', 'e2', ConsistencyRating::Neutral),
            $this->r('h1', 'e3', ConsistencyRating::Neutral),
            $this->r('h2', 'e3', ConsistencyRating::Neutral),
            $this->r('h3', 'e3', ConsistencyRating::HighlyConsistent),
        ]);

        $sens = (new AchAnalytics(new AchScorer))->sensitivityFromCollections(
            new Collection([$h1, $h2, $h3]),
            new Collection([$e1, $e2, $e3]),
            $r,
        );

        // Sensitivity rows are sorted desc by rank_churn, so the most
        // critical evidence comes first.
        $this->assertNotEmpty($sens);
        $top = $sens[0];
        $this->assertGreaterThan(0, $top['rank_churn']);
    }

    public function test_returns_empty_when_no_inputs(): void
    {
        $a = new AchAnalytics(new AchScorer);
        $this->assertSame([], $a->diagnosticityFromCollections(new Collection, new Collection, new Collection));
        $this->assertSame([], $a->sensitivityFromCollections(new Collection, new Collection, new Collection));
    }

    private function h(string $id, int $idx): Hypothesis
    {
        $h = new Hypothesis;
        $h->id = $id;
        $h->column_index = $idx;

        return $h;
    }

    private function e(string $id): Evidence
    {
        $e = new Evidence;
        $e->id = $id;
        $e->credibility = 1.0;
        $e->relevance = 1.0;
        $e->row_index = 0;
        $e->description = 'Evidence '.$id;

        return $e;
    }

    private function r(string $hId, string $eId, ConsistencyRating $rating): Rating
    {
        $r = new Rating;
        $r->hypothesis_id = $hId;
        $r->evidence_id = $eId;
        $r->rating = $rating;
        $r->confidence = 1.0;

        return $r;
    }
}
