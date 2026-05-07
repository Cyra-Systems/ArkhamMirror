<?php

declare(strict_types=1);

namespace App\Modules\Patterns\Services;

use App\Frame\Contracts\EventBus;
use App\Modules\Documents\Models\Document;
use App\Modules\Patterns\Models\Pattern;

/**
 * Persists patterns discovered by the FrequencyAnalyzer for the configured
 * document set. Stores the top-N as Pattern rows so they're queryable / linkable.
 */
final class PatternDiscovery
{
    public function __construct(
        private readonly FrequencyAnalyzer $analyzer,
        private readonly EventBus $events,
    ) {}

    /**
     * @return array{frequency:int, bigrams:int, cooccurrence:int}
     */
    public function discoverFromDocuments(?string $projectId = null, int $limit = 200, int $top = 50): array
    {
        $q = Document::query()->whereNotNull('extracted_text')->where('extracted_text', '!=', '');
        if ($projectId) {
            $q->where('project_id', $projectId);
        }
        $docs = $q->orderByDesc('updated_at')->limit($limit)->pluck('extracted_text')->all();
        if (! $docs) {
            return ['frequency' => 0, 'bigrams' => 0, 'cooccurrence' => 0];
        }

        $freq = $this->analyzer->frequency($docs, $top);
        $bigrams = $this->analyzer->bigrams($docs, $top);
        $cooc = $this->analyzer->coOccurrence($docs, $top);

        $maxFreq = (int) (collect($freq)->max('count') ?: 1);
        $maxBigram = (int) (collect($bigrams)->max('count') ?: 1);

        $stored = [];
        foreach ($freq as $row) {
            $stored[] = Pattern::create([
                'name' => $row['term'],
                'kind' => 'frequency',
                'description' => "Term '{$row['term']}' appears {$row['count']} times.",
                'signature' => ['term' => $row['term']],
                'matches' => null,
                'confidence' => $row['count'] / max(1, $maxFreq),
                'occurrence_count' => $row['count'],
                'project_id' => $projectId,
            ])->id;
        }
        foreach ($bigrams as $row) {
            Pattern::create([
                'name' => $row['bigram'],
                'kind' => 'sequence',
                'description' => "Phrase '{$row['bigram']}' appears {$row['count']} times.",
                'signature' => ['bigram' => $row['bigram']],
                'matches' => null,
                'confidence' => $row['count'] / max(1, $maxBigram),
                'occurrence_count' => $row['count'],
                'project_id' => $projectId,
            ]);
        }
        foreach ($cooc as $row) {
            Pattern::create([
                'name' => $row['a'].' ↔ '.$row['b'],
                'kind' => 'correlation',
                'description' => "Co-occurrence of '{$row['a']}' and '{$row['b']}' (Jaccard={$row['jaccard']}).",
                'signature' => ['a' => $row['a'], 'b' => $row['b']],
                'matches' => null,
                'confidence' => (float) $row['jaccard'],
                'occurrence_count' => $row['count'],
                'project_id' => $projectId,
            ]);
        }

        $this->events->emit('patterns.discovered.batch', [
            'frequency' => count($freq),
            'bigrams' => count($bigrams),
            'cooccurrence' => count($cooc),
            'project_id' => $projectId,
        ], 'patterns-shard');

        return [
            'frequency' => count($freq),
            'bigrams' => count($bigrams),
            'cooccurrence' => count($cooc),
        ];
    }
}
