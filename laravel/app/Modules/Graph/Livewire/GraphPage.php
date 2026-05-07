<?php

declare(strict_types=1);

namespace App\Modules\Graph\Livewire;

use App\Modules\Graph\Models\Edge;
use App\Modules\Graph\Models\Node;
use Livewire\Component;

class GraphPage extends Component
{
    public ?string $projectId = null;

    public ?string $type = null;

    /**
     * @return array{nodes:list<array<string,mixed>>, edges:list<array<string,mixed>>}
     */
    public function getElementsProperty(): array
    {
        try {
            $nodes = Node::query()
                ->when($this->projectId, fn ($q) => $q->where('project_id', $this->projectId))
                ->when($this->type, fn ($q) => $q->where('type', $this->type))
                ->limit(2000)->get();
            $edges = Edge::query()
                ->whereIn('source_id', $nodes->pluck('id'))
                ->whereIn('target_id', $nodes->pluck('id'))
                ->limit(10000)->get();

            return [
                'nodes' => $nodes->map(fn (Node $n) => [
                    'data' => [
                        'id' => (string) $n->id,
                        'label' => (string) $n->label,
                        'type' => (string) $n->type,
                    ],
                ])->values()->all(),
                'edges' => $edges->map(fn (Edge $e) => [
                    'data' => [
                        'id' => (string) $e->id,
                        'source' => (string) $e->source_id,
                        'target' => (string) $e->target_id,
                        'type' => (string) $e->type,
                        'weight' => (float) $e->weight,
                    ],
                ])->values()->all(),
            ];
        } catch (\Throwable) {
            return ['nodes' => [], 'edges' => []];
        }
    }

    public function render()
    {
        return view('graph::page', [
            'elements' => $this->elements,
        ])->layout('layouts.app', ['title' => 'Graph']);
    }
}
