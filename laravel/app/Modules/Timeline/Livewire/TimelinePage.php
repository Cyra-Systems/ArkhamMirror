<?php

declare(strict_types=1);

namespace App\Modules\Timeline\Livewire;

use App\Modules\Timeline\Models\TimelineEvent;
use Livewire\Component;

class TimelinePage extends Component
{
    public ?string $projectId = null;

    public ?string $category = null;

    /**
     * @return list<array<string,mixed>>
     */
    public function getEventsProperty(): array
    {
        try {
            return TimelineEvent::query()
                ->when($this->projectId, fn ($q) => $q->where('project_id', $this->projectId))
                ->when($this->category, fn ($q) => $q->where('category', $this->category))
                ->orderBy('occurred_at')
                ->limit(2000)
                ->get()
                ->map(fn (TimelineEvent $e) => [
                    'id' => (string) $e->id,
                    'title' => (string) $e->title,
                    'occurred_at' => $e->occurred_at?->toIso8601String(),
                    'ended_at' => $e->ended_at?->toIso8601String(),
                    'category' => (string) ($e->category ?? 'event'),
                    'confidence' => (float) ($e->confidence ?? 1.0),
                ])->values()->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function render()
    {
        return view('timeline::page', [
            'events' => $this->events,
        ])->layout('layouts.app', ['title' => 'Timeline']);
    }
}
