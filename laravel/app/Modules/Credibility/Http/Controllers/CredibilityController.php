<?php

declare(strict_types=1);

namespace App\Modules\Credibility\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Credibility\Models\CredibilitySource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class CredibilityController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(CredibilitySource::query()->orderByDesc('score')->limit(500)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => CredibilitySource::query()->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(CredibilitySource::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'nullable|string|max:255',
            'type' => 'nullable|in:web,book,journal,government,corporate,personal,other',
            'score' => 'nullable|numeric|min:0|max:1',
            'factors' => 'nullable|array',
            'rationale' => 'nullable|string',
        ]);
        $s = CredibilitySource::create($data);
        $this->events->emit('credibility.scored', ['source_id' => $s->id, 'score' => $s->score], 'credibility-shard');

        return response()->json($s, 201);
    }
}
