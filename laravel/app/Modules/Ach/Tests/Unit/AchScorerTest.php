<?php

declare(strict_types=1);

namespace App\Modules\Ach\Tests\Unit;

use App\Modules\Ach\Enums\ConsistencyRating;
use App\Modules\Ach\Models\Evidence;
use App\Modules\Ach\Models\Hypothesis;
use App\Modules\Ach\Models\Rating;
use App\Modules\Ach\Services\AchScorer;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

final class AchScorerTest extends TestCase
{
    public function test_returns_empty_when_no_hypotheses(): void
    {
        $scorer = new AchScorer;
        $this->assertSame([], $scorer->scoreFromCollections(new Collection, new Collection, new Collection));
    }

    public function test_ranks_least_inconsistent_first(): void
    {
        $h1 = $this->makeHypothesis('h1', 0);
        $h2 = $this->makeHypothesis('h2', 1);
        $e1 = $this->makeEvidence('e1', 1.0, 1.0);
        $e2 = $this->makeEvidence('e2', 1.0, 1.0);
        $e3 = $this->makeEvidence('e3', 1.0, 1.0);

        $r = new Collection([
            $this->makeRating('h1', 'e1', ConsistencyRating::Consistent),
            $this->makeRating('h1', 'e2', ConsistencyRating::HighlyConsistent),
            $this->makeRating('h1', 'e3', ConsistencyRating::Neutral),
            $this->makeRating('h2', 'e1', ConsistencyRating::Inconsistent),
            $this->makeRating('h2', 'e2', ConsistencyRating::HighlyInconsistent),
            $this->makeRating('h2', 'e3', ConsistencyRating::Neutral),
        ]);

        $scores = (new AchScorer)->scoreFromCollections(
            new Collection([$h1, $h2]),
            new Collection([$e1, $e2, $e3]),
            $r,
        );

        $this->assertCount(2, $scores);
        $this->assertSame('h1', $scores[0]['hypothesis_id']);
        $this->assertSame(1, $scores[0]['rank']);
        $this->assertSame(0, $scores[0]['inconsistency_count']);
        $this->assertSame('h2', $scores[1]['hypothesis_id']);
        $this->assertSame(2, $scores[1]['inconsistency_count']);
    }

    public function test_skips_not_applicable_ratings(): void
    {
        $h1 = $this->makeHypothesis('h1', 0);
        $e1 = $this->makeEvidence('e1', 1.0, 1.0);
        $r = new Collection([$this->makeRating('h1', 'e1', ConsistencyRating::NotApplicable)]);
        $scores = (new AchScorer)->scoreFromCollections(
            new Collection([$h1]),
            new Collection([$e1]),
            $r,
        );
        $this->assertSame(0, $scores[0]['evidence_count']);
        $this->assertSame(0, $scores[0]['inconsistency_count']);
    }

    public function test_normalized_score_uses_weights(): void
    {
        $h1 = $this->makeHypothesis('h1', 0);
        $e1 = $this->makeEvidence('e1', 0.1, 1.0);
        $e2 = $this->makeEvidence('e2', 1.0, 1.0);

        $r = new Collection([
            $this->makeRating('h1', 'e1', ConsistencyRating::HighlyInconsistent),
            $this->makeRating('h1', 'e2', ConsistencyRating::HighlyConsistent),
        ]);
        $scores = (new AchScorer)->scoreFromCollections(
            new Collection([$h1]),
            new Collection([$e1, $e2]),
            $r,
        );
        $this->assertGreaterThan(85.0, $scores[0]['normalized_score']);
    }

    public function test_zero_weight_evidence_yields_neutral_score(): void
    {
        $h1 = $this->makeHypothesis('h1', 0);
        $e1 = $this->makeEvidence('e1', 0.0, 0.0); // zero credibility & relevance
        $r = new Collection([$this->makeRating('h1', 'e1', ConsistencyRating::HighlyInconsistent)]);
        $scores = (new AchScorer)->scoreFromCollections(
            new Collection([$h1]),
            new Collection([$e1]),
            $r,
        );
        $this->assertSame(50.0, $scores[0]['normalized_score']);
    }

    private function makeHypothesis(string $id, int $idx): Hypothesis
    {
        $h = new Hypothesis;
        $h->id = $id;
        $h->column_index = $idx;

        return $h;
    }

    private function makeEvidence(string $id, float $cred, float $rel): Evidence
    {
        $e = new Evidence;
        $e->id = $id;
        $e->credibility = $cred;
        $e->relevance = $rel;

        return $e;
    }

    private function makeRating(string $hId, string $eId, ConsistencyRating $rating): Rating
    {
        $r = new Rating;
        $r->hypothesis_id = $hId;
        $r->evidence_id = $eId;
        $r->rating = $rating;
        $r->confidence = 1.0;

        return $r;
    }
}
