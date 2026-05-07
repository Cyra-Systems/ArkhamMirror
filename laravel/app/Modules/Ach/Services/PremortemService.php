<?php

declare(strict_types=1);

namespace App\Modules\Ach\Services;

use App\Frame\Contracts\EventBus;
use App\Frame\Contracts\LlmProvider;
use App\Modules\Ach\Models\Matrix;
use App\Modules\Ach\Models\Premortem;

/**
 * Premortem service — generates failure-mode analysis for a hypothesis,
 * either via LLM or a manual seed.
 */
final class PremortemService
{
    public function __construct(
        private readonly LlmProvider $llm,
        private readonly EventBus $events,
    ) {}

    /** @param array<string,mixed> $data */
    public function create(string $matrixId, string $hypothesisId, array $data): Premortem
    {
        $p = Premortem::create([
            'matrix_id' => $matrixId,
            'hypothesis_id' => $hypothesisId,
            'imagined_outcome' => (string) ($data['imagined_outcome'] ?? ''),
            'failure_modes' => (array) ($data['failure_modes'] ?? []),
            'rationale' => $data['rationale'] ?? null,
            'author' => $data['author'] ?? null,
        ]);
        $this->events->emit('ach.premortem.created', [
            'matrix_id' => $matrixId,
            'hypothesis_id' => $hypothesisId,
            'premortem_id' => $p->id,
        ], 'ach-shard');

        return $p;
    }

    /**
     * Ask the LLM to generate a premortem (imagined failure outcome + ranked
     * failure modes) for the given hypothesis. Returns a saved Premortem row.
     */
    public function generate(Matrix $matrix, string $hypothesisId): Premortem
    {
        $hypothesis = $matrix->hypotheses()->find($hypothesisId);
        if (! $hypothesis) {
            throw new \InvalidArgumentException('Hypothesis not found');
        }
        $messages = [
            ['role' => 'system', 'content' => 'You run premortem analyses for analytical hypotheses. Imagine the hypothesis turns out to be wrong. Reply with valid JSON only: {"imagined_outcome": "...", "failure_modes": [{"title":"...","likelihood":0..1,"impact":0..1,"mitigation":"..."}]}.'],
            ['role' => 'user', 'content' => "Question: {$matrix->question}\n\nHypothesis being premortemed: {$hypothesis->title}".($hypothesis->description ? "\n\n".$hypothesis->description : '')],
        ];
        $json = $this->llm->extractJson($messages, ['type' => 'object', 'required' => ['imagined_outcome', 'failure_modes']], ['temperature' => 0.5]);

        return $this->create($matrix->id, $hypothesisId, [
            'imagined_outcome' => (string) ($json['imagined_outcome'] ?? ''),
            'failure_modes' => (array) ($json['failure_modes'] ?? []),
            'rationale' => 'AI-generated premortem ('.$this->llm->model().')',
        ]);
    }
}
