<?php

declare(strict_types=1);

namespace App\Modules\Entities\Http\Controllers;

use App\Frame\Contracts\EventBus;
use App\Modules\Entities\Models\Entity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class EntityController extends Controller
{
    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = Entity::query();
        if ($type = $request->string('type')->toString()) {
            $q->where('type', $type);
        }
        if ($projectId = $request->string('project_id')->toString()) {
            $q->where('project_id', $projectId);
        }
        if ($search = $request->string('q')->toString()) {
            $q->where('canonical_name', 'ilike', '%'.$search.'%');
        }

        return response()->json($q->orderByDesc('mention_count')->limit(500)->get());
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => Entity::query()->count()]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Entity::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'canonical_name' => 'required|string|max:255',
            'type' => 'nullable|in:person,organization,location,event,product,other',
            'aliases' => 'nullable|array',
            'attributes' => 'nullable|array',
            'document_ids' => 'nullable|array',
            'project_id' => 'nullable|uuid',
        ]);
        $e = Entity::create($data);
        $this->events->emit('entities.created', ['entity_id' => $e->id], 'entities-shard');

        return response()->json($e, 201);
    }

    public function merge(Request $request, string $id): JsonResponse
    {
        $primary = Entity::query()->findOrFail($id);
        $request->validate(['merge_ids' => 'required|array|min:1']);
        $merged = 0;
        foreach ((array) $request->input('merge_ids') as $otherId) {
            $other = Entity::query()->find($otherId);
            if (! $other || $other->id === $primary->id) {
                continue;
            }
            $primary->aliases = array_values(array_unique(array_merge(
                (array) ($primary->aliases ?? []),
                [$other->canonical_name],
                (array) ($other->aliases ?? []),
            )));
            $primary->document_ids = array_values(array_unique(array_merge(
                (array) ($primary->document_ids ?? []),
                (array) ($other->document_ids ?? []),
            )));
            $primary->mention_count = (int) $primary->mention_count + (int) $other->mention_count;
            $other->delete();
            $merged++;
        }
        $primary->save();
        $this->events->emit('entities.merged', ['entity_id' => $primary->id, 'merged_count' => $merged], 'entities-shard');

        return response()->json($primary);
    }

    public function extract(Request $request, \App\Modules\Entities\Services\EntityExtractor $extractor): JsonResponse
    {
        $data = $request->validate([
            'text' => 'required|string',
            'project_id' => 'nullable|uuid',
            'document_id' => 'nullable|uuid',
        ]);
        try {
            $entities = $extractor->extractFromText(
                (string) $data['text'],
                $data['project_id'] ?? null,
                $data['document_id'] ?? null,
            );

            return response()->json(['count' => count($entities), 'entities' => $entities]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }
}
