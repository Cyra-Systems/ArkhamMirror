<?php

declare(strict_types=1);

namespace App\Modules\Ach\Services;

use App\Frame\Contracts\LlmProvider;
use App\Modules\Ach\Models\Matrix;

/**
 * AI-powered ACH helpers — devil's-advocate critique and hypothesis/evidence
 * suggestions. Mirrors arkham_shard_ach.llm.
 */
final class AchAiService
{
    public function __construct(
        private readonly LlmProvider $llm,
    ) {}

    /** @return array{critique:string, model:string} */
    public function devilsAdvocate(Matrix $matrix): array
    {
        $hypotheses = $matrix->hypotheses()->orderBy('column_index')->get();
        $evidence = $matrix->evidence()->orderBy('row_index')->get();

        $hList = $hypotheses->map(fn ($h) => '- '.$h->title.($h->description ? ': '.$h->description : ''))->implode("\n");
        $eList = $evidence->map(fn ($e) => '- ['.$e->evidence_type->value.'] '.$e->description)->implode("\n");

        $messages = [
            ['role' => 'system', 'content' => "You are a rigorous intelligence analyst applying ACH (Heuer). Critique the matrix below as a devil's advocate. Identify hidden assumptions, missing alternative hypotheses, and disconfirming evidence the analyst should consider. Be concise (≤ 400 words)."],
            ['role' => 'user', 'content' => "Question: {$matrix->question}\n\nHypotheses:\n{$hList}\n\nEvidence:\n{$eList}"],
        ];
        $resp = $this->llm->chat($messages, ['temperature' => 0.5]);

        return ['critique' => $resp->content, 'model' => $resp->model];
    }

    /** @return array{hypotheses:list<array{title:string, description:string}>} */
    public function suggestHypotheses(Matrix $matrix, int $count = 3): array
    {
        $messages = [
            ['role' => 'system', 'content' => 'You generate plausible competing hypotheses for an ACH analysis. Reply with valid JSON only: {"hypotheses": [{"title": "...", "description": "..."}]}.'],
            ['role' => 'user', 'content' => "Question: {$matrix->question}\n\nGenerate {$count} mutually exclusive hypotheses."],
        ];
        $json = $this->llm->extractJson($messages, ['type' => 'object', 'required' => ['hypotheses']], ['temperature' => 0.5]);
        $hypotheses = [];
        foreach ((array) ($json['hypotheses'] ?? []) as $h) {
            if (! is_array($h)) {
                continue;
            }
            $hypotheses[] = [
                'title' => (string) ($h['title'] ?? ''),
                'description' => (string) ($h['description'] ?? ''),
            ];
        }

        return ['hypotheses' => $hypotheses];
    }
}
