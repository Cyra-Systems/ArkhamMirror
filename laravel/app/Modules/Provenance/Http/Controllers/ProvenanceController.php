<?php

declare(strict_types=1);

namespace App\Modules\Provenance\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Provenance\Models\LineageEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ProvenanceController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function count(): JsonResponse
    {
        return response()->json(['count' => LineageEvent::query()->count()]);
    }

    public function index(Request $request): JsonResponse
    {
        $q = LineageEvent::query();
        foreach (['subject_type', 'subject_id', 'event_type', 'actor', 'source'] as $f) {
            if ($v = $request->string($f)->toString()) {
                $q->where($f, $v);
            }
        }
        $limit = max(1, min(1000, (int) $request->input('limit', 200)));

        return response()->json($q->orderByDesc('occurred_at')->limit($limit)->get());
    }

    public function lineage(string $subjectType, string $subjectId): JsonResponse
    {
        $events = LineageEvent::query()
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->orderBy('occurred_at')
            ->limit(500)
            ->get();

        return response()->json([
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'events' => $events,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_type' => 'required|string|max:32',
            'subject_id' => 'required|string|max:36',
            'event_type' => 'required|string|max:64',
            'inputs' => 'nullable|array',
            'outputs' => 'nullable|array',
            'actor' => 'nullable|string|max:200',
            'source' => 'nullable|string|max:100',
            'metadata' => 'nullable|array',
            'occurred_at' => 'nullable|date',
        ]);
        $row = LineageEvent::create($data);
        $this->events->emit('provenance.recorded', [
            'subject_type' => $row->subject_type,
            'subject_id' => $row->subject_id,
            'event_type' => $row->event_type,
        ], 'provenance-shard');

        return response()->json($row, 201);
    }
}
