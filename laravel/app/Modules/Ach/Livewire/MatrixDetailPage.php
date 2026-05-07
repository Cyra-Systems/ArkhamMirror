<?php

declare(strict_types=1);

namespace App\Modules\Ach\Livewire;

use App\Modules\Ach\Enums\ConsistencyRating;
use App\Modules\Ach\Models\Matrix;
use App\Modules\Ach\Services\AchScorer;
use App\Modules\Ach\Services\MatrixService;
use Livewire\Component;

class MatrixDetailPage extends Component
{
    public string $matrix = '';

    public string $newHypothesis = '';

    public string $newEvidence = '';

    public ?array $scores = null;

    public ?string $critique = null;

    public function mount(string $matrix): void
    {
        $this->matrix = $matrix;
    }

    public function addHypothesis(MatrixService $service): void
    {
        if (trim($this->newHypothesis) === '') {
            return;
        }
        $service->addHypothesis($this->matrix, ['title' => $this->newHypothesis]);
        $this->newHypothesis = '';
    }

    public function addEvidence(MatrixService $service): void
    {
        if (trim($this->newEvidence) === '') {
            return;
        }
        $service->addEvidence($this->matrix, ['description' => $this->newEvidence]);
        $this->newEvidence = '';
    }

    public function setRating(string $hypothesisId, string $evidenceId, string $rating, MatrixService $service): void
    {
        $service->setRating($this->matrix, $hypothesisId, $evidenceId, ['rating' => $rating]);
        $this->scores = null;
    }

    public function calculate(AchScorer $scorer): void
    {
        $matrix = Matrix::query()->findOrFail($this->matrix);
        $this->scores = $scorer->calculate($matrix);
    }

    public function render()
    {
        $matrix = Matrix::query()->with(['hypotheses', 'evidence', 'ratings'])->findOrFail($this->matrix);
        $ratingsByCell = [];
        foreach ($matrix->ratings as $r) {
            $ratingsByCell[$r->hypothesis_id.'|'.$r->evidence_id] = $r->rating;
        }

        return view('ach::matrix-detail', [
            'matrix' => $matrix,
            'ratingsByCell' => $ratingsByCell,
            'ratingOptions' => array_map(fn (ConsistencyRating $r) => $r->value, ConsistencyRating::cases()),
            'scores' => $this->scores,
        ])->layout('layouts.app', ['title' => 'ACH — '.$matrix->name]);
    }
}
