<?php

declare(strict_types=1);

namespace App\Modules\Graph\Http\Controllers;

use App\Modules\Graph\Models\Edge;
use App\Modules\Graph\Models\Node;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class GraphController extends Controller
{
    public function count(): JsonResponse
    {
        return response()->json([
            'nodes' => Node::query()->count(),
            'edges' => Edge::query()->count(),
        ]);
    }

    /**
     * Cytoscape.js-compatible payload: { elements: { nodes: [...], edges: [...] } }
     */
    public function elements(Request $request): JsonResponse
    {
        $projectId = $request->string('project_id')->toString() ?: null;
        $type = $request->string('type')->toString() ?: null;

        $nodes = Node::query()
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->limit(2000)
            ->get();
        $edges = Edge::query()
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->whereIn('source_id', $nodes->pluck('id'))
            ->whereIn('target_id', $nodes->pluck('id'))
            ->limit(10000)
            ->get();

        return response()->json([
            'elements' => [
                'nodes' => $nodes->map(fn (Node $n) => [
                    'data' => [
                        'id' => (string) $n->id,
                        'label' => (string) $n->label,
                        'type' => (string) $n->type,
                        'attributes' => $n->attributes,
                    ],
                ])->all(),
                'edges' => $edges->map(fn (Edge $e) => [
                    'data' => [
                        'id' => (string) $e->id,
                        'source' => (string) $e->source_id,
                        'target' => (string) $e->target_id,
                        'type' => (string) $e->type,
                        'weight' => (float) $e->weight,
                    ],
                ])->all(),
            ],
        ]);
    }

    public function storeNode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label' => 'required|string|max:255',
            'type' => 'required|string|max:64',
            'attributes' => 'nullable|array',
            'project_id' => 'nullable|uuid',
        ]);

        return response()->json(Node::create($data), 201);
    }

    public function storeEdge(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source_id' => 'required|uuid',
            'target_id' => 'required|uuid',
            'type' => 'required|string|max:64',
            'weight' => 'nullable|numeric',
            'attributes' => 'nullable|array',
            'project_id' => 'nullable|uuid',
        ]);

        return response()->json(Edge::create($data), 201);
    }

    public function neighbors(string $nodeId): JsonResponse
    {
        $out = Edge::query()->where('source_id', $nodeId)->limit(500)->get();
        $in = Edge::query()->where('target_id', $nodeId)->limit(500)->get();
        $neighborIds = $out->pluck('target_id')->merge($in->pluck('source_id'))->unique()->values();
        $nodes = Node::query()->whereIn('id', $neighborIds)->get();

        return response()->json([
            'node_id' => $nodeId,
            'nodes' => $nodes,
            'edges_out' => $out,
            'edges_in' => $in,
        ]);
    }
}
