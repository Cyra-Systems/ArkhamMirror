<?php

declare(strict_types=1);

namespace App\Modules\Ach\Services;

use App\Frame\Contracts\EventBus;
use App\Frame\Contracts\LlmProvider;
use App\Modules\Ach\Models\Matrix;
use App\Modules\Ach\Models\ScenarioTree;

/**
 * Scenario tree service — generates branching futures off a matrix.
 *
 * Storage shape (nodes JSON):
 *   [{ id: 'r',  parent_id: null, label: 'Root',   probability: 1.0 },
 *    { id: 'b1', parent_id: 'r',  label: 'Branch 1', probability: 0.6 },
 *    ...]
 */
final class ScenarioTreeService
{
    public function __construct(
        private readonly LlmProvider $llm,
        private readonly EventBus $events,
    ) {}

    /** @param array<string,mixed> $data */
    public function create(string $matrixId, array $data): ScenarioTree
    {
        $tree = ScenarioTree::create([
            'matrix_id' => $matrixId,
            'root_label' => (string) ($data['root_label'] ?? 'Root'),
            'nodes' => (array) ($data['nodes'] ?? [['id' => 'r', 'parent_id' => null, 'label' => 'Root', 'probability' => 1.0]]),
            'metadata' => $data['metadata'] ?? null,
            'author' => $data['author'] ?? null,
        ]);
        $this->events->emit('ach.scenario.created', ['matrix_id' => $matrixId, 'tree_id' => $tree->id], 'ach-shard');

        return $tree;
    }

    public function generate(Matrix $matrix, int $depth = 2, int $branching = 3): ScenarioTree
    {
        $messages = [
            ['role' => 'system', 'content' => "You generate branching futures (scenario trees) for an ACH question. Reply with valid JSON only: {\"nodes\": [{\"id\":\"r\",\"parent_id\":null,\"label\":\"...\",\"probability\":1.0}, {\"id\":\"a\",\"parent_id\":\"r\",\"label\":\"...\",\"probability\":0.0..1.0}, ...]}. Branching factor: {$branching}, depth: {$depth}."],
            ['role' => 'user', 'content' => "Question: {$matrix->question}"],
        ];
        $json = $this->llm->extractJson($messages, ['type' => 'object', 'required' => ['nodes']], ['temperature' => 0.5]);

        return $this->create($matrix->id, [
            'root_label' => $matrix->question,
            'nodes' => (array) ($json['nodes'] ?? []),
            'metadata' => ['model' => $this->llm->model(), 'depth' => $depth, 'branching' => $branching],
        ]);
    }
}
