<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Livewire;

use App\Frame\Frame;
use App\Modules\Documents\Models\Document;
use Livewire\Component;

class HomePage extends Component
{
    public function render()
    {
        $shards = app(\App\Frame\ShardManager::class)->manifests();
        $byCategory = collect($shards)->groupBy(fn ($m) => $m['navigation']['category'] ?? 'Other');

        return view('dashboard::home', [
            'shards' => $byCategory,
            'frame_version' => app(Frame::class)->version(),
            'doc_count' => $this->safeCount(fn () => Document::query()->count()),
        ])->layout('layouts.app', ['title' => 'Home']);
    }

    private function safeCount(\Closure $fn): int
    {
        try {
            return (int) $fn();
        } catch (\Throwable) {
            return 0;
        }
    }
}
