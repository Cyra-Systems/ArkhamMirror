<?php

declare(strict_types=1);

namespace App\Modules\Summary\Services;

use App\Frame\Contracts\EventBus;
use App\Frame\Contracts\LlmProvider;
use App\Modules\Summary\Models\Summary;

final class SummaryService
{
    public function __construct(
        private readonly LlmProvider $llm,
        private readonly EventBus $events,
    ) {}

    /**
     * Generate a summary for arbitrary subject text via the configured LLM.
     */
    public function summarize(string $subjectType, string $subjectId, string $text, ?string $projectId = null): Summary
    {
        $messages = [
            ['role' => 'system', 'content' => 'You write concise, faithful summaries in markdown. Cite sources where provided.'],
            ['role' => 'user', 'content' => "Summarize the following:\n\n".$text],
        ];
        $resp = $this->llm->chat($messages, ['temperature' => 0.2]);

        $row = Summary::create([
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'content' => $resp->content,
            'format' => 'markdown',
            'model' => $resp->model,
            'project_id' => $projectId,
        ]);
        $this->events->emit('summary.created', [
            'summary_id' => $row->id,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
        ], 'summary-shard');

        return $row;
    }
}
