<?php

declare(strict_types=1);

namespace App\Modules\Ach\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Ach\Models\Matrix;
use App\Modules\Ach\Services\AchScorer;
use App\Modules\Ach\Services\MatrixService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class MatrixController extends Controller
{
    public function __construct(
        private readonly MatrixService $service,
        private readonly AchScorer $scorer,
        private readonly EventBus $events,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(Matrix::query()->orderByDesc('updated_at')->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Matrix::query()->count()]);
    }

    public function show(string $id): JsonResponse
    {
        $m = Matrix::query()->with(['hypotheses', 'evidence', 'ratings'])->findOrFail($id);

        return response()->json($m);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'question' => 'required|string',
            'description' => 'nullable|string',
            'status' => 'nullable|in:draft,active,completed,archived',
            'author' => 'nullable|string',
            'metadata' => 'nullable|array',
        ]);

        return response()->json($this->service->createMatrix($data), 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $ok = $this->service->deleteMatrix($id);

        return response()->json(['deleted' => $ok], $ok ? 200 : 404);
    }

    public function addHypothesis(Request $request, string $id): JsonResponse
    {
        Matrix::query()->findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'author' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        return response()->json($this->service->addHypothesis($id, $data), 201);
    }

    public function addEvidence(Request $request, string $id): JsonResponse
    {
        Matrix::query()->findOrFail($id);
        $data = $request->validate([
            'description' => 'required|string',
            'source' => 'nullable|string',
            'evidence_type' => 'nullable|in:fact,testimony,document,physical,circumstantial,inference',
            'credibility' => 'nullable|numeric|min:0|max:1',
            'relevance' => 'nullable|numeric|min:0|max:1',
            'author' => 'nullable|string',
            'document_ids' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        return response()->json($this->service->addEvidence($id, $data), 201);
    }

    public function setRating(Request $request, string $id, string $hypothesisId, string $evidenceId): JsonResponse
    {
        Matrix::query()->findOrFail($id);
        $data = $request->validate([
            'rating' => 'required|in:++,+,N,-,--,N/A',
            'confidence' => 'nullable|numeric|min:0|max:1',
            'notes' => 'nullable|string',
            'rationale' => 'nullable|string',
        ]);
        $rating = $this->service->setRating($id, $hypothesisId, $evidenceId, $data);

        return response()->json($rating, 200);
    }

    public function calculateScores(string $id): JsonResponse
    {
        $matrix = Matrix::query()->findOrFail($id);
        $scores = $this->scorer->calculate($matrix);
        $this->events->emit('ach.scores.calculated', ['matrix_id' => $id], 'ach-shard');

        return response()->json([
            'matrix_id' => $id,
            'scores' => $scores,
            'leading' => $scores[0]['hypothesis_id'] ?? null,
        ]);
    }

    public function devilsAdvocate(string $id, \App\Modules\Ach\Services\AchAiService $ai): JsonResponse
    {
        $matrix = Matrix::query()->findOrFail($id);
        try {
            return response()->json($ai->devilsAdvocate($matrix));
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function suggestHypotheses(\Illuminate\Http\Request $request, string $id, \App\Modules\Ach\Services\AchAiService $ai): JsonResponse
    {
        $matrix = Matrix::query()->findOrFail($id);
        try {
            return response()->json($ai->suggestHypotheses($matrix, (int) $request->input('count', 3)));
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }
}
