<?php

declare(strict_types=1);

namespace App\Modules\Ach\Services;

use App\Frame\Contracts\EventBus;
use App\Modules\Ach\Enums\ConsistencyRating;
use App\Modules\Ach\Enums\EvidenceType;
use App\Modules\Ach\Enums\MatrixStatus;
use App\Modules\Ach\Models\Evidence;
use App\Modules\Ach\Models\Hypothesis;
use App\Modules\Ach\Models\Matrix;
use App\Modules\Ach\Models\Rating;
use Illuminate\Support\Facades\DB;

/**
 * Matrix CRUD + child operations. Mirrors the matrix.py + evidence.py +
 * api.py orchestration in packages/arkham-shard-ach.
 */
final class MatrixService
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    /** @param array<string,mixed> $data */
    public function createMatrix(array $data): Matrix
    {
        $m = Matrix::create([
            'name' => (string) ($data['name'] ?? 'Untitled'),
            'question' => (string) ($data['question'] ?? ''),
            'description' => $data['description'] ?? null,
            'status' => MatrixStatus::tryFrom((string) ($data['status'] ?? 'draft')) ?? MatrixStatus::Draft,
            'author' => $data['author'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ]);
        $this->events->emit('ach.matrix.created', ['matrix_id' => $m->id], 'ach-shard');

        return $m;
    }

    public function deleteMatrix(string $id): bool
    {
        $deleted = (bool) Matrix::query()->where('id', $id)->delete();
        if ($deleted) {
            $this->events->emit('ach.matrix.deleted', ['matrix_id' => $id], 'ach-shard');
        }

        return $deleted;
    }

    /** @param array<string,mixed> $data */
    public function addHypothesis(string $matrixId, array $data): Hypothesis
    {
        $maxIdx = (int) Hypothesis::query()->where('matrix_id', $matrixId)->max('column_index');
        $h = Hypothesis::create([
            'matrix_id' => $matrixId,
            'title' => (string) ($data['title'] ?? 'New hypothesis'),
            'description' => $data['description'] ?? null,
            'column_index' => $maxIdx + 1,
            'author' => $data['author'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        $this->events->emit('ach.hypothesis.added', ['matrix_id' => $matrixId, 'hypothesis_id' => $h->id], 'ach-shard');

        return $h;
    }

    /** @param array<string,mixed> $data */
    public function addEvidence(string $matrixId, array $data): Evidence
    {
        $maxIdx = (int) Evidence::query()->where('matrix_id', $matrixId)->max('row_index');
        $e = Evidence::create([
            'matrix_id' => $matrixId,
            'description' => (string) ($data['description'] ?? 'New evidence'),
            'source' => $data['source'] ?? null,
            'evidence_type' => EvidenceType::tryFrom((string) ($data['evidence_type'] ?? 'fact')) ?? EvidenceType::Fact,
            'credibility' => (float) ($data['credibility'] ?? 1.0),
            'relevance' => (float) ($data['relevance'] ?? 1.0),
            'row_index' => $maxIdx + 1,
            'author' => $data['author'] ?? null,
            'document_ids' => $data['document_ids'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        $this->events->emit('ach.evidence.added', ['matrix_id' => $matrixId, 'evidence_id' => $e->id], 'ach-shard');

        return $e;
    }

    /** @param array<string,mixed> $data */
    public function setRating(string $matrixId, string $hypothesisId, string $evidenceId, array $data): Rating
    {
        $rating = ConsistencyRating::tryFrom((string) ($data['rating'] ?? 'N')) ?? ConsistencyRating::Neutral;

        return DB::transaction(function () use ($matrixId, $hypothesisId, $evidenceId, $rating, $data): Rating {
            $existing = Rating::query()
                ->where('hypothesis_id', $hypothesisId)
                ->where('evidence_id', $evidenceId)
                ->first();
            if ($existing) {
                $existing->update([
                    'rating' => $rating,
                    'confidence' => (float) ($data['confidence'] ?? $existing->confidence ?? 1.0),
                    'notes' => $data['notes'] ?? $existing->notes,
                    'rationale' => $data['rationale'] ?? $existing->rationale,
                ]);

                return $existing->refresh();
            }

            return Rating::create([
                'matrix_id' => $matrixId,
                'hypothesis_id' => $hypothesisId,
                'evidence_id' => $evidenceId,
                'rating' => $rating,
                'confidence' => (float) ($data['confidence'] ?? 1.0),
                'notes' => $data['notes'] ?? null,
                'rationale' => $data['rationale'] ?? null,
            ]);
        });
    }
}
