<?php

declare(strict_types=1);

namespace App\Modules\Entities\Services;

use App\Frame\Contracts\EventBus;
use App\Frame\Contracts\LlmProvider;
use App\Modules\Entities\Models\Entity;
use Illuminate\Support\Str;

/**
 * LLM-driven NER. Asks the configured LLM to extract entities from text and
 * upserts them into arkham_entities, deduplicating by canonical_name+type+
 * project_id.
 */
final class EntityExtractor
{
    public function __construct(
        private readonly LlmProvider $llm,
        private readonly EventBus $events,
    ) {}

    /**
     * @return list<Entity>
     */
    public function extractFromText(string $text, ?string $projectId = null, ?string $documentId = null): array
    {
        if (trim($text) === '') {
            return [];
        }
        $messages = [
            ['role' => 'system', 'content' => 'You extract named entities from text. Reply with valid JSON only: {"entities": [{"canonical_name":"...","type":"person|organization|location|event|product|other","aliases":["..."],"attributes":{}}]}.'],
            ['role' => 'user', 'content' => mb_substr($text, 0, 8000)],
        ];
        $json = $this->llm->extractJson($messages, ['type' => 'object', 'required' => ['entities']], ['temperature' => 0.0]);

        $created = [];
        foreach ((array) ($json['entities'] ?? []) as $row) {
            if (! is_array($row) || empty($row['canonical_name'])) {
                continue;
            }
            $name = (string) $row['canonical_name'];
            $type = (string) ($row['type'] ?? 'other');
            $aliases = array_values(array_map('strval', (array) ($row['aliases'] ?? [])));

            $existing = Entity::query()
                ->where('canonical_name', $name)
                ->where('type', $type)
                ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
                ->first();

            if ($existing) {
                $existing->aliases = array_values(array_unique(array_merge((array) ($existing->aliases ?? []), $aliases)));
                if ($documentId) {
                    $existing->document_ids = array_values(array_unique(array_merge((array) ($existing->document_ids ?? []), [$documentId])));
                }
                $existing->mention_count = (int) $existing->mention_count + 1;
                $existing->last_mention_at = now();
                $existing->save();
                $created[] = $existing;
            } else {
                $created[] = Entity::create([
                    'canonical_name' => $name,
                    'type' => $type,
                    'aliases' => $aliases,
                    'attributes' => (array) ($row['attributes'] ?? []),
                    'document_ids' => $documentId ? [$documentId] : [],
                    'mention_count' => 1,
                    'project_id' => $projectId,
                    'first_mention_at' => now(),
                    'last_mention_at' => now(),
                ]);
            }
        }

        $this->events->emit('entities.extracted', [
            'count' => count($created),
            'document_id' => $documentId,
            'project_id' => $projectId,
        ], 'entities-shard');

        return $created;
    }
}
