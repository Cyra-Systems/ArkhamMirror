<?php

declare(strict_types=1);

namespace App\Modules\Anomalies\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Anomalies\Models\Anomaly;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class AnomalyController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = Anomaly::query();
        foreach (['type', 'status', 'project_id'] as $f) {
            if ($v = $request->string($f)->toString()) {
                $q->where($f, $v);
            }
        }

        return response()->json($q->orderByDesc('score')->limit(500)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Anomaly::query()->where('status', 'open')->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Anomaly::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|string|max:64',
            'score' => 'nullable|numeric|min:0|max:1',
            'description' => 'required|string',
            'subject' => 'nullable|array',
            'evidence_ids' => 'nullable|array',
            'status' => 'nullable|in:open,reviewed,dismissed',
            'project_id' => 'nullable|uuid',
        ]);
        $a = Anomaly::create($data);
        $this->events->emit('anomalies.detected', ['anomaly_id' => $a->id, 'type' => $a->type], 'anomalies-shard');

        return response()->json($a, 201);
    }
}
