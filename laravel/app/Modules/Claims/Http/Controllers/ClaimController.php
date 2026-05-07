<?php

declare(strict_types=1);

namespace App\Modules\Claims\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Claims\Models\Claim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ClaimController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = Claim::query();
        foreach (['type', 'status', 'project_id', 'source_document_id'] as $field) {
            if ($val = $request->string($field)->toString()) {
                $q->where($field, $val);
            }
        }

        return response()->json($q->orderByDesc('updated_at')->limit(500)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Claim::query()->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Claim::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => 'required|string',
            'type' => 'nullable|in:factual,opinion,prediction,causal',
            'confidence' => 'nullable|numeric|min:0|max:1',
            'entities' => 'nullable|array',
            'document_ids' => 'nullable|array',
            'source_document_id' => 'nullable|uuid',
            'project_id' => 'nullable|uuid',
            'author' => 'nullable|string',
            'status' => 'nullable|in:open,verified,refuted,inconclusive',
        ]);
        $c = Claim::create($data);
        $this->events->emit('claims.extracted', ['claim_id' => $c->id], 'claims-shard');

        return response()->json($c, 201);
    }
}
