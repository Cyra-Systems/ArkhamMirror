<?php

declare(strict_types=1);

namespace App\Modules\Contradictions\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Contradictions\Models\Contradiction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ContradictionController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = Contradiction::query();
        foreach (['status', 'project_id'] as $f) {
            if ($v = $request->string($f)->toString()) {
                $q->where($f, $v);
            }
        }

        return response()->json($q->orderByDesc('severity')->limit(500)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Contradiction::query()->where('status', 'open')->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Contradiction::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'claim_a_id' => 'nullable|uuid',
            'claim_b_id' => 'nullable|uuid',
            'description' => 'required|string',
            'severity' => 'nullable|numeric|min:0|max:1',
            'status' => 'nullable|in:open,resolved,dismissed',
            'evidence_ids' => 'nullable|array',
            'project_id' => 'nullable|uuid',
        ]);
        $row = Contradiction::create($data);
        $this->events->emit('contradictions.created', ['contradiction_id' => $row->id], 'contradictions-shard');

        return response()->json($row, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $row = Contradiction::query()->findOrFail($id);
        $row->fill($request->only(['description', 'severity', 'status', 'evidence_ids']))->save();
        $this->events->emit('contradictions.updated', ['contradiction_id' => $row->id], 'contradictions-shard');

        return response()->json($row);
    }
}
