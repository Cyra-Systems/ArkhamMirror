<?php

declare(strict_types=1);

namespace App\Frame\Services;

use App\Frame\Contracts\EventBus as EventBusContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Wildcard pub/sub event bus, persisted to arkham_frame.events.
 *
 * Mirrors packages/arkham-frame/arkham_frame/services/events.py.
 */
final class EventBus implements EventBusContract
{
    /** @var array<string, array{pattern:string, listener:callable}> */
    private array $listeners = [];

    private int $sequence = 0;

    public function emit(string $type, array $payload = [], ?string $source = null): void
    {
        $this->sequence++;
        $row = [
            'event_type' => $type,
            'source' => $source,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'sequence' => $this->sequence,
            'created_at' => now(),
        ];
        DB::table('arkham_frame.events')->insert($row);

        foreach ($this->listeners as $sub) {
            if (Str::is($sub['pattern'], $type)) {
                ($sub['listener'])($type, $payload, (string) $source, $this->sequence);
            }
        }
    }

    public function subscribe(string $pattern, callable $listener): string
    {
        $id = Str::uuid()->toString();
        $this->listeners[$id] = ['pattern' => $pattern, 'listener' => $listener];

        return $id;
    }

    public function unsubscribe(string $subscriptionId): void
    {
        unset($this->listeners[$subscriptionId]);
    }

    public function history(?string $typePattern = null, ?string $source = null, int $limit = 100): array
    {
        $q = DB::table('arkham_frame.events')->orderByDesc('created_at')->limit($limit);
        if ($source !== null) {
            $q->where('source', $source);
        }
        $rows = $q->get();
        $out = [];
        foreach ($rows as $row) {
            $type = (string) $row->event_type;
            if ($typePattern !== null && ! Str::is($typePattern, $type)) {
                continue;
            }
            $out[] = [
                'event_type' => $type,
                'source' => (string) ($row->source ?? ''),
                'payload' => json_decode((string) $row->payload, true) ?: [],
                'sequence' => (int) ($row->sequence ?? 0),
                'created_at' => (string) $row->created_at,
            ];
        }

        return $out;
    }

    public function eventTypes(): array
    {
        $rows = DB::table('arkham_frame.events')->select('event_type')->distinct()->orderBy('event_type')->get();

        return array_map(static fn ($r) => (string) $r->event_type, $rows->all());
    }

    public function sources(): array
    {
        $rows = DB::table('arkham_frame.events')->select('source')->whereNotNull('source')->distinct()->orderBy('source')->get();

        return array_map(static fn ($r) => (string) $r->source, $rows->all());
    }
}
