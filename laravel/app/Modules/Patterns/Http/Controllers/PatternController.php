<?php

declare(strict_types=1);

namespace App\Modules\Patterns\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Patterns\Models\Pattern;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class PatternController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = Pattern::query();
        foreach (['kind', 'project_id'] as $f) {
            if ($v = $request->string($f)->toString()) {
                $q->where($f, $v);
            }
        }

        return response()->json($q->orderByDesc('confidence')->limit(500)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Pattern::query()->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Pattern::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'kind' => 'nullable|in:frequency,sequence,cluster,correlation',
            'description' => 'nullable|string',
            'signature' => 'nullable|array',
            'matches' => 'nullable|array',
            'confidence' => 'nullable|numeric|min:0|max:1',
            'occurrence_count' => 'nullable|integer|min:0',
            'project_id' => 'nullable|uuid',
        ]);
        $p = Pattern::create($data);
        $this->events->emit('patterns.discovered', ['pattern_id' => $p->id, 'kind' => $p->kind], 'patterns-shard');

        return response()->json($p, 201);
    }

    public function discover(Request $request, \App\Modules\Patterns\Services\PatternDiscovery $discovery): JsonResponse
    {
        $data = $request->validate([
            'project_id' => 'nullable|uuid',
            'limit' => 'nullable|integer|min:1|max:1000',
            'top' => 'nullable|integer|min:1|max:200',
        ]);
        try {
            $stats = $discovery->discoverFromDocuments(
                $data['project_id'] ?? null,
                (int) ($data['limit'] ?? 200),
                (int) ($data['top'] ?? 50),
            );

            return response()->json($stats);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }
}
