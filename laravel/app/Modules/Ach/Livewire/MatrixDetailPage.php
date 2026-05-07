<?php

declare(strict_types=1);

namespace App\Modules\Ach\Livewire;

use App\Modules\Ach\Enums\ConsistencyRating;
use App\Modules\Ach\Models\Matrix;
use App\Modules\Ach\Models\Premortem;
use App\Modules\Ach\Models\ScenarioTree;
use App\Modules\Ach\Services\AchAiService;
use App\Modules\Ach\Services\AchAnalytics;
use App\Modules\Ach\Services\AchScorer;
use App\Modules\Ach\Services\MatrixService;
use App\Modules\Ach\Services\PremortemService;
use App\Modules\Ach\Services\ScenarioTreeService;
use Livewire\Component;

class MatrixDetailPage extends Component
{
    public string $matrix = '';

    public string $newHypothesis = '';

    public string $newEvidence = '';

    public ?array $scores = null;

    public ?array $diagnosticity = null;

    public ?array $sensitivity = null;

    public ?string $critique = null;

    public ?string $error = null;

    public string $tab = 'matrix';   // matrix | scores | diagnosticity | sensitivity | ai

    public function mount(string $matrix): void
    {
        $this->matrix = $matrix;
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function addHypothesis(MatrixService $service): void
    {
        if (trim($this->newHypothesis) === '') {
            return;
        }
        $service->addHypothesis($this->matrix, ['title' => $this->newHypothesis]);
        $this->newHypothesis = '';
        $this->scores = null;
    }

    public function addEvidence(MatrixService $service): void
    {
        if (trim($this->newEvidence) === '') {
            return;
        }
        $service->addEvidence($this->matrix, ['description' => $this->newEvidence]);
        $this->newEvidence = '';
        $this->scores = null;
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
        $this->tab = 'scores';
    }

    public function calculateDiagnosticity(AchAnalytics $analytics): void
    {
        $matrix = Matrix::query()->findOrFail($this->matrix);
        $this->diagnosticity = $analytics->diagnosticity($matrix);
        $this->tab = 'diagnosticity';
    }

    public function calculateSensitivity(AchAnalytics $analytics): void
    {
        $matrix = Matrix::query()->findOrFail($this->matrix);
        $this->sensitivity = $analytics->sensitivity($matrix);
        $this->tab = 'sensitivity';
    }

    public function devilsAdvocate(AchAiService $ai): void
    {
        try {
            $matrix = Matrix::query()->findOrFail($this->matrix);
            $this->critique = $ai->devilsAdvocate($matrix)['critique'] ?? '';
            $this->error = null;
            $this->tab = 'ai';
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function suggestHypotheses(AchAiService $ai, MatrixService $service): void
    {
        try {
            $matrix = Matrix::query()->findOrFail($this->matrix);
            $resp = $ai->suggestHypotheses($matrix, 3);
            foreach ((array) ($resp['hypotheses'] ?? []) as $h) {
                if (! empty($h['title'])) {
                    $service->addHypothesis($this->matrix, $h);
                }
            }
            $this->error = null;
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function generatePremortem(string $hypothesisId, PremortemService $svc): void
    {
        try {
            $matrix = Matrix::query()->findOrFail($this->matrix);
            $svc->generate($matrix, $hypothesisId);
            $this->error = null;
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function generateScenario(ScenarioTreeService $svc): void
    {
        try {
            $matrix = Matrix::query()->findOrFail($this->matrix);
            $svc->generate($matrix, 2, 3);
            $this->error = null;
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        $matrix = Matrix::query()->with(['hypotheses', 'evidence', 'ratings'])->findOrFail($this->matrix);
        $ratingsByCell = [];
        foreach ($matrix->ratings as $r) {
            $ratingsByCell[$r->hypothesis_id.'|'.$r->evidence_id] = $r->rating;
        }
        $premortems = Premortem::query()->where('matrix_id', $this->matrix)->get();
        $scenarios = ScenarioTree::query()->where('matrix_id', $this->matrix)->orderByDesc('updated_at')->limit(5)->get();

        return view('ach::matrix-detail', [
            'matrix' => $matrix,
            'ratingsByCell' => $ratingsByCell,
            'ratingOptions' => array_map(fn (ConsistencyRating $r) => $r->value, ConsistencyRating::cases()),
            'scores' => $this->scores,
            'diagnosticity' => $this->diagnosticity,
            'sensitivity' => $this->sensitivity,
            'critique' => $this->critique,
            'error' => $this->error,
            'premortems' => $premortems,
            'scenarios' => $scenarios,
            'tab' => $this->tab,
        ])->layout('layouts.app', ['title' => 'ACH — '.$matrix->name]);
    }
}
